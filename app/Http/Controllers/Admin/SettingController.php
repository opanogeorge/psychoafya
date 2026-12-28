<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\NotificationLog;
use App\Models\Setting;
use App\Services\MailSettings;
use App\Services\Notifier;
use App\Services\Sms;
use App\Services\Zoom;
use App\Services\Mpesa;
use App\Services\AiAssistant;
use App\Support\SettingsRegistry;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class SettingController extends Controller
{
    public function edit(Request $request, ?string $tab = null)
    {
        $allowed = SettingsRegistry::allowedTabs($request->user());
        abort_if($allowed === [], 403);

        // No tab given (or one this user can't open): go to the first one they can.
        if (! $tab || ! isset($allowed[$tab])) {
            abort_if($tab && SettingsRegistry::tab($tab) === null, 404);
            abort_if($tab !== null, 403);

            return redirect()->route('admin.settings.edit', array_key_first($allowed));
        }

        $definition = $allowed[$tab];

        return view('admin.settings.edit', [
            'tab' => $tab,
            'tabs' => $allowed,
            'definition' => $definition,
            'crisisLines' => array_pad(config('psychoafia.crisis_lines', []), 5, ['name' => '', 'number' => '', 'note' => '']),
        ]);
    }

    public function update(Request $request, string $tab)
    {
        $definition = SettingsRegistry::tab($tab);
        abort_unless($definition, 404);
        abort_unless($request->user()->can($definition['permission']), 403);

        $fields = SettingsRegistry::fields($tab);

        // Build validation rules from the registry.
        $rules = [];
        foreach ($fields as $key => $field) {
            $rules[SettingsRegistry::input($key)] = $field['rules'];
        }
        if (! empty($definition['crisis'])) {
            $rules['crisis'] = ['array', 'max:8'];
            $rules['crisis.*.name'] = ['nullable', 'string', 'max:80'];
            $rules['crisis.*.number'] = ['nullable', 'string', 'max:40'];
            $rules['crisis.*.note'] = ['nullable', 'string', 'max:60'];
        }

        $data = $request->validate($rules);

        foreach ($fields as $key => $field) {
            $input = SettingsRegistry::input($key);

            switch ($field['type']) {
                case 'toggle':
                    Setting::put($key, $request->boolean($input));
                    break;

                case 'number':
                    Setting::put($key, isset($data[$input]) ? (int) $data[$input] : null);
                    break;

                case 'secret':
                    // Blank = keep the saved secret; tick "clear" to remove it.
                    if ($request->boolean($input.'__clear')) {
                        Setting::put($key, null);
                    } elseif (filled($data[$input] ?? null)) {
                        Setting::put($key, $data[$input]);
                    }
                    break;

                case 'image':
                    $current = config("psychoafia.{$key}");
                    if ($request->boolean($input.'__remove') && $current) {
                        Storage::disk('public')->delete($current);
                        Setting::put($key, null);
                    }
                    if ($request->hasFile($input)) {
                        if ($current) {
                            Storage::disk('public')->delete($current);
                        }
                        Setting::put($key, $request->file($input)->store('branding', 'public'));
                    }
                    break;

                default:
                    Setting::put($key, $data[$input] ?? '');
            }
        }

        if (! empty($definition['crisis'])) {
            $lines = collect($data['crisis'] ?? [])
                ->filter(fn ($line) => filled($line['name'] ?? null) && filled($line['number'] ?? null))
                ->map(fn ($line) => [
                    'name' => $line['name'],
                    'number' => $line['number'],
                    'tel' => preg_replace('/[^0-9+]/', '', explode('/', $line['number'])[0]),
                    'note' => $line['note'] ?? '',
                ])
                ->values()
                ->all();

            Setting::put('crisis_lines', $lines);
        }

        Setting::flushCache();

        return redirect()->route('admin.settings.edit', $tab)
            ->with('status', $definition['label'].' settings saved.');
    }

    /** Send a test email using the saved SMTP settings. */
    public function testEmail(Request $request)
    {
        $data = $request->validate(['test_email' => ['required', 'email']]);

        MailSettings::apply();

        $ok = Notifier::email(
            $data['test_email'],
            'Test email from '.config('psychoafia.name'),
            "Hello,\n\nThis is a test email from your website. If you can read this, your email settings are working.",
            'test',
        );

        if (! $ok) {
            $error = NotificationLog::where('channel', 'email')->latest('id')->value('error');

            return back()->withInput()->with('test_error', 'Email failed: '.$error);
        }

        return back()->with('status', MailSettings::isLive()
            ? "Test email sent to {$data['test_email']}. Check the inbox (and spam folder)."
            : 'Email sending is switched off, so the test email was written to storage/logs/laravel.log instead.');
    }

    /** Send a test SMS using the saved provider settings. */
    public function testSms(Request $request)
    {
        $data = $request->validate(['test_phone' => ['required', 'string', 'max:30']]);

        $result = Sms::send($data['test_phone'], 'Test SMS from '.config('psychoafia.name').'. Your SMS settings are working.');

        NotificationLog::create([
            'channel' => 'sms',
            'event' => 'test',
            'recipient' => Sms::normalize($data['test_phone']) ?? $data['test_phone'],
            'message' => 'Test SMS',
            'status' => $result['status'],
            'error' => $result['error'],
        ]);

        if (! $result['ok']) {
            return back()->withInput()->with('test_error', 'SMS failed: '.$result['error'].' Response: '.json_encode($result['response']));
        }

        return back()->with('status', $result['status'] === 'logged'
            ? 'Test mode: the SMS was written to the log, not sent.'
            : 'Test SMS sent to '.$data['test_phone'].'.');
    }

    /** Check the Zoom credentials and the default host. */
    public function testZoom()
    {
        if (! Zoom::configured()) {
            return back()->with('test_error', 'Fill in the Account ID, Client ID, Client secret and Default host, then save before testing.');
        }

        try {
            $host = Zoom::test();
        } catch (\Throwable $e) {
            return back()->with('test_error', $e->getMessage().' – check the credentials, that the app is activated, and that it has the meeting and user scopes.');
        }

        return back()->with('status', "Zoom is connected. Meetings will be hosted by {$host}."
            .(config('psychoafia.telepsychiatry.provider') !== 'zoom' ? ' Set “How are video links created?” to Zoom to turn on automatic meetings.' : ''));
    }

    public function testPesapal()
    {
        if (! \App\Services\Pesapal::configured()) {
            return back()->with('test_error', 'Enter and save the Pesapal consumer key and secret first.');
        }

        try {
            return back()->with('status', \App\Services\Pesapal::test());
        } catch (\Throwable $e) {
            return back()->with('test_error', $e->getMessage());
        }
    }

    public function testMpesa()
    {
        if (blank(config('psychoafia.mpesa.consumer_key')) || blank(config('psychoafia.mpesa.consumer_secret'))) {
            return back()->with('test_error', 'Enter and save the consumer key and secret first.');
        }

        try {
            $message = Mpesa::test();
        } catch (\Throwable $e) {
            return back()->with('test_error', $e->getMessage());
        }

        return back()->with('status', $message.(Mpesa::configured() ? '' : ' (Add the shortcode and passkey to send payment requests.)'));
    }

    public function testAi()
    {
        try {
            $reply = AiAssistant::test();
        } catch (\Throwable $e) {
            return back()->with('test_error', 'AI test failed: '.$e->getMessage());
        }

        return back()->with('status', 'AI is connected. Sample reply: “'.$reply.'”');
    }

    public function logs(Request $request)
    {
        $logs = NotificationLog::with('appointment:id,reference')
            ->when($request->filled('channel'), fn ($q) => $q->where('channel', $request->channel))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            ->latest('id')
            ->paginate(30)
            ->withQueryString();

        return view('admin.settings.logs', compact('logs'));
    }
}
