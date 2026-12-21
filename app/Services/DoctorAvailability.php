<?php

namespace App\Services;

use App\Models\ClinicSession;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/** A clinician's own weekly hours and dates off (Clinician portal → Availability). */
class DoctorAvailability
{
    public const DAYS = [1 => 'Mon', 2 => 'Tue', 3 => 'Wed', 4 => 'Thu', 5 => 'Fri', 6 => 'Sat', 7 => 'Sun'];

    /** ['days' => [1..7], 'from' => 'HH:MM', 'to' => 'HH:MM', 'off' => ['Y-m-d', …]] – or null when not set. */
    public static function for(int $doctorId): ?array
    {
        static $cache = [];
        if (array_key_exists($doctorId, $cache)) {
            return $cache[$doctorId];
        }
        $p = DB::table('doctor_profiles')->where('user_id', $doctorId)->first(['available_days', 'available_from', 'available_to']);
        $off = DB::table('doctor_time_off')->where('user_id', $doctorId)->where('date', '>=', today()->toDateString())->orderBy('date')->pluck('date')->map(fn ($d) => substr((string) $d, 0, 10))->all();
        $days = $p?->available_days ? array_map('intval', (array) json_decode($p->available_days, true)) : null;

        if ($days === null && ! $off) {
            return $cache[$doctorId] = null;
        }

        return $cache[$doctorId] = [
            'days' => $days ?? array_keys(self::DAYS),
            'from' => $p?->available_from ? substr($p->available_from, 0, 5) : null,
            'to' => $p?->available_to ? substr($p->available_to, 0, 5) : null,
            'off' => $off,
        ];
    }

    /** Why this clinician can't take this session on this day – or null if fine. */
    public static function problem(int $doctorId, Carbon $day, ClinicSession $session): ?string
    {
        $a = self::for($doctorId);
        if (! $a) {
            return null;
        }
        $name = User::find($doctorId)?->display_name ?? 'This clinician';

        if (in_array($day->toDateString(), $a['off'], true)) {
            return "{$name} is away on ".$day->format('l j F').'. Please choose another day, or “Any available clinician”.';
        }
        if (! in_array($day->isoWeekday(), $a['days'], true)) {
            return "{$name} doesn’t see patients on ".$day->format('l').'s. Please choose another day, or “Any available clinician”.';
        }
        if ($a['from'] && $a['to']) {
            $s = substr((string) $session->start_time, 0, 5);
            $e = substr((string) $session->end_time, 0, 5);
            if (! ($s < $a['to'] && $e > $a['from'])) {
                return "{$name} sees patients {$a['from']}–{$a['to']}, outside the {$session->name} session. Please choose another time, or “Any available clinician”.";
            }
        }

        return null;
    }

    /** Short description, e.g. "Mon–Fri · 08:00–17:00 · away 22 Dec". */
    public static function summary(?array $a): ?string
    {
        if (! $a) {
            return null;
        }
        $days = $a['days'];
        sort($days);
        $consecutive = $days && $days === range($days[0], end($days));
        $dayText = count($days) === 7 ? 'Every day' : ($consecutive && count($days) > 2 ? self::DAYS[$days[0]].'–'.self::DAYS[end($days)] : implode(', ', array_map(fn ($d) => self::DAYS[$d], $days)));
        $off = array_slice($a['off'], 0, 3);

        return $dayText.($a['from'] && $a['to'] ? ' · '.$a['from'].'–'.$a['to'] : '')
            .($off ? ' · away '.implode(', ', array_map(fn ($d) => Carbon::parse($d)->format('j M'), $off)).(count($a['off']) > 3 ? '…' : '') : '');
    }
}
