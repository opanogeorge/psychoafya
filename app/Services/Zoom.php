<?php

namespace App\Services;

use App\Models\Appointment;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

/**
 * Zoom meetings for video appointments, using a Server-to-Server OAuth app
 * (Zoom App Marketplace → Develop → Build App → Server-to-Server OAuth).
 * Scopes needed: meeting:write:meeting:admin, meeting:read:meeting:admin, meeting:update:meeting:admin,
 * meeting:delete:meeting:admin, user:read:user:admin (or the older meeting:write:admin, meeting:read:admin, user:read:admin).
 */
class Zoom
{
    private const API = 'https://api.zoom.us/v2';

    public static function enabled(): bool
    {
        return config('psychoafia.telepsychiatry.provider') === 'zoom' && self::configured();
    }

    public static function configured(): bool
    {
        $z = config('psychoafia.zoom');

        return filled($z['account_id'] ?? null) && filled($z['client_id'] ?? null)
            && filled($z['client_secret'] ?? null) && filled($z['host_user'] ?? null);
    }

    /** Access tokens last 1 hour; cache for 55 minutes. */
    public static function token(): string
    {
        $z = config('psychoafia.zoom');
        $cacheKey = 'zoom.token.'.md5($z['account_id'].$z['client_id']);

        return Cache::remember($cacheKey, now()->addMinutes(55), function () use ($z) {
            $response = Http::asForm()
                ->withBasicAuth($z['client_id'], $z['client_secret'])
                ->timeout(20)
                ->post('https://zoom.us/oauth/token', [
                    'grant_type' => 'account_credentials',
                    'account_id' => $z['account_id'],
                ]);

            if (! $response->successful() || ! $response->json('access_token')) {
                throw new \RuntimeException('Zoom sign-in failed: '.($response->json('reason') ?? $response->json('error') ?? $response->body()));
            }

            return $response->json('access_token');
        });
    }

    public static function forgetToken(): void
    {
        $z = config('psychoafia.zoom');
        Cache::forget('zoom.token.'.md5(($z['account_id'] ?? '').($z['client_id'] ?? '')));
    }

    /**
     * Full check: sign in, look up the host, then create, read and delete a short test meeting
     * so a missing scope shows up now rather than on a patient's first video booking.
     */
    public static function test(): string
    {
        self::forgetToken();
        $host = config('psychoafia.zoom.host_user');

        $step = 'sign in';
        try {
            self::token();
            $step = 'look up the host user (scope user:read:user:admin)';
            $user = self::request('get', '/users/'.rawurlencode($host));
            $step = 'create a meeting (scope meeting:write:meeting:admin)';
            $meeting = self::request('post', '/users/'.rawurlencode($host).'/meetings', [
                'topic' => config('psychoafia.name').' – connection test (safe to delete)',
                'type' => 2,
                'start_time' => now()->addDay()->format('Y-m-d\TH:i:s'),
                'timezone' => config('psychoafia.timezone', config('app.timezone')),
                'duration' => 5,
            ]);
            $step = 'read the meeting (scope meeting:read:meeting:admin)';
            self::request('get', '/meetings/'.$meeting['id']);
            $step = 'delete the test meeting (scope meeting:delete:meeting:admin)';
            self::request('delete', '/meetings/'.$meeting['id']);
        } catch (\Throwable $e) {
            throw new \RuntimeException('Zoom could not '.$step.'. '.$e->getMessage());
        }

        $name = trim(($user['first_name'] ?? '').' '.($user['last_name'] ?? ''));
        $licensed = (int) ($user['type'] ?? 1) >= 2 ? 'licensed' : 'BASIC (free) – meetings stop after 40 minutes';

        return 'Zoom is working. Host: '.$name.' <'.($user['email'] ?? $host).'>, '.$licensed.'. A test meeting was created and deleted.';
    }

    /**
     * Create the meeting for a confirmed video appointment, or update it if it already exists.
     * Saves the links on the appointment. Never throws – errors are stored in meeting_error.
     */
    public static function syncMeeting(Appointment $appointment): bool
    {
        if (! self::enabled() || ! $appointment->isRemote() || ! $appointment->confirmed_for) {
            return false;
        }

        $appointment->loadMissing('service', 'doctor.doctorProfile');
        $duration = $appointment->service?->duration_minutes ?: (int) config('psychoafia.telepsychiatry.default_duration', 45);
        $z = config('psychoafia.zoom');

        $payload = [
            // Keep patient names out of Zoom: topic uses the reference only.
            'topic' => config('psychoafia.name').' – video consultation '.$appointment->reference,
            'type' => 2,
            'start_time' => $appointment->confirmed_for->copy()->format('Y-m-d\TH:i:s'),
            'timezone' => config('psychoafia.timezone', config('app.timezone')),
            'duration' => $duration,
            'agenda' => ($appointment->service?->name ?? 'Consultation').' ('.$appointment->reference.')',
            'settings' => [
                'waiting_room' => (bool) $z['waiting_room'],
                'join_before_host' => (bool) $z['join_before_host'],
                'mute_upon_entry' => (bool) $z['mute_on_entry'],
                'host_video' => true,
                'participant_video' => true,
                'auto_recording' => $z['auto_recording'] ?: 'none',
                'approval_type' => 2,       // no registration
                'meeting_authentication' => false,
            ],
        ];

        if ($z['passcode']) {
            $payload['password'] = $appointment->meeting_password ?: (string) random_int(100000, 999999);
        }

        try {
            if ($appointment->meeting_provider === 'zoom' && $appointment->meeting_id) {
                self::request('patch', '/meetings/'.$appointment->meeting_id, $payload);
                $meeting = self::request('get', '/meetings/'.$appointment->meeting_id);
            } else {
                $host = $appointment->doctor?->doctorProfile?->zoom_user ?: $z['host_user'];
                $meeting = self::request('post', '/users/'.rawurlencode($host).'/meetings', $payload);
            }

            $appointment->forceFill([
                'meeting_provider' => 'zoom',
                'meeting_id' => (string) $meeting['id'],
                'meeting_join_url' => $meeting['join_url'] ?? null,
                'meeting_start_url' => $meeting['start_url'] ?? null,
                'meeting_password' => $meeting['password'] ?? ($payload['password'] ?? null),
                'meeting_error' => null,
            ])->save();

            return true;
        } catch (\Throwable $e) {
            $appointment->forceFill(['meeting_error' => Str::limit($e->getMessage(), 900)])->save();
            report($e);

            return false;
        }
    }

    /**
     * Zoom host "start" links expire after a while, so fetch a fresh one when the clinician clicks Start.
     * Falls back to the stored link (or the join link) if Zoom can't be reached.
     */
    public static function freshStartUrl(Appointment $appointment): ?string
    {
        if ($appointment->meeting_provider === 'zoom' && $appointment->meeting_id && self::configured()) {
            try {
                $meeting = self::request('get', '/meetings/'.$appointment->meeting_id);
                if (! empty($meeting['start_url'])) {
                    $appointment->forceFill(['meeting_start_url' => $meeting['start_url']])->save();

                    return $meeting['start_url'];
                }
            } catch (\Throwable $e) {
                report($e);
            }
        }

        return $appointment->meeting_start_url ?: $appointment->meeting_join_url;
    }

    /* ---------------- In-system consultation room (Meeting SDK, Component View) ---------------- */

    /** The room can be used: Zoom meetings are automatic and the Meeting SDK keys are saved. */
    public static function roomEnabled(): bool
    {
        $z = config('psychoafia.zoom');

        return self::enabled() && (bool) ($z['embed'] ?? true)
            && filled($z['sdk_client_id'] ?? null) && filled($z['sdk_client_secret'] ?? null);
    }

    /** Meeting SDK JWT (HS256, signed with the Meeting SDK app's client secret). role 1 = host, 0 = participant. */
    public static function sdkSignature(string $meetingNumber, int $role): string
    {
        $z = config('psychoafia.zoom');
        $iat = time() - 30;
        $exp = $iat + 60 * 60 * 2;
        $b64 = fn (string $v) => rtrim(strtr(base64_encode($v), '+/', '-_'), '=');

        $header = $b64(json_encode(['alg' => 'HS256', 'typ' => 'JWT']));
        $payload = $b64(json_encode([
            'appKey' => $z['sdk_client_id'],
            'sdkKey' => $z['sdk_client_id'],
            'mn' => ctype_digit($meetingNumber) ? (int) $meetingNumber : $meetingNumber,
            'role' => $role,
            'iat' => $iat,
            'exp' => $exp,
            'tokenExp' => $exp,
            'video_webrtc_mode' => 1,
        ]));

        return $header.'.'.$payload.'.'.$b64(hash_hmac('sha256', $header.'.'.$payload, (string) $z['sdk_client_secret'], true));
    }

    /**
     * The host's Zoom Access Key, needed to START the meeting inside the page.
     * Scope on the Server-to-Server app: user:read:zak:admin.
     */
    public static function hostZak(Appointment $appointment): string
    {
        $host = null;
        try {
            $host = self::request('get', '/meetings/'.$appointment->meeting_id)['host_email'] ?? null;
        } catch (\Throwable $e) {
            report($e);
        }
        $host = $host ?: ($appointment->doctor?->doctorProfile?->zoom_user ?: config('psychoafia.zoom.host_user'));

        $token = self::request('get', '/users/'.rawurlencode($host).'/token', ['type' => 'zak'])['token'] ?? null;
        if (blank($token)) {
            throw new \RuntimeException('Zoom did not return a host key. Add the scope user:read:zak:admin to the Server-to-Server app.');
        }

        return $token;
    }

    /** Delete the Zoom meeting when an appointment is cancelled. */
    public static function deleteMeeting(Appointment $appointment): void
    {
        if ($appointment->meeting_provider !== 'zoom' || ! $appointment->meeting_id || ! self::configured()) {
            return;
        }

        try {
            self::request('delete', '/meetings/'.$appointment->meeting_id);
        } catch (\Throwable $e) {
            report($e); // already deleted in Zoom, etc.
        }

        $appointment->forceFill([
            'meeting_id' => null,
            'meeting_join_url' => null,
            'meeting_start_url' => null,
            'meeting_password' => null,
        ])->save();
    }

    private static function request(string $method, string $path, array $data = []): array
    {
        $response = Http::withToken(self::token())->acceptJson()->timeout(20)->{$method}(self::API.$path, $data);

        if ($response->status() === 401) {
            // Token revoked or scopes changed – try once with a fresh token.
            self::forgetToken();
            $response = Http::withToken(self::token())->acceptJson()->timeout(20)->{$method}(self::API.$path, $data);
        }

        if (! $response->successful()) {
            throw new \RuntimeException('Zoom: '.($response->json('message') ?? 'HTTP '.$response->status()));
        }

        return $response->json() ?? [];
    }
}
