<?php

namespace App\Http\Controllers;

use App\Services\Notifier;
use App\Services\Sms;
use App\Support\ScreeningTools;
use Illuminate\Http\Request;

/**
 * Free screening for anyone, from the home page – no account needed.
 * Answers are not saved: the result lives only in the visitor's session.
 * Signed-in patients are sent to their portal version so results are kept in their history.
 */
class PublicScreeningController extends Controller
{
    private function enabled(): void
    {
        abort_unless(config('psychoafia.screening.enabled') && config('psychoafia.screening.public', true), 404);
    }

    private function tool(string $key): array
    {
        $tool = ScreeningTools::enabled()[$key] ?? null;
        abort_unless($tool, 404);

        return $tool;
    }

    public function index(Request $request)
    {
        $this->enabled();

        return view('screening.index', ['tools' => ScreeningTools::enabled()]);
    }

    public function show(Request $request, string $tool)
    {
        $this->enabled();
        $definition = $this->tool($tool);
        if ($request->user()?->isPatient()) {
            return redirect()->route('patient.screening.create', $tool);
        }

        return view('screening.form', ['key' => $tool, 'tool' => $definition]);
    }

    public function store(Request $request, string $tool)
    {
        $this->enabled();
        $definition = $this->tool($tool);
        $data = $request->validate([
            'answers' => ['required', 'array', 'size:'.count($definition['items'])],
            'answers.*' => ['required', 'integer', 'in:'.implode(',', array_keys($definition['options']))],
        ], ['answers.size' => 'Please answer every question.', 'answers.*.required' => 'Please answer every question.']);

        $answers = array_map('intval', array_values($data['answers']));
        $score = ScreeningTools::score($tool, $answers);
        session(['public_screening' => [
            'tool' => $tool,
            'score' => $score,
            'band' => ScreeningTools::bandFor($tool, $score),
            'summary' => ScreeningTools::summary($tool, $answers, $score),
            'risk' => ScreeningTools::hasRisk($tool, $answers),
            'at' => now()->toIso8601String(),
        ]]);

        return redirect()->route('screening.public.result', $tool);
    }

    public function result(string $tool)
    {
        $this->enabled();
        $definition = $this->tool($tool);
        $r = session('public_screening');
        if (! $r || $r['tool'] !== $tool) {
            return redirect()->route('screening.public.show', $tool);
        }

        return view('screening.result', ['key' => $tool, 'tool' => $definition, 'r' => $r]);
    }

    /** "Please call me" after a screening – the clinic is alerted by email and SMS. */
    public function callback(Request $request)
    {
        $this->enabled();
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['required', 'string', 'max:30', 'regex:/^[0-9+\s()-]{9,20}$/'],
        ], ['phone.regex' => 'Enter a valid phone number.']);

        $r = session('public_screening');
        $tool = $r ? ScreeningTools::get($r['tool']) : null;
        Notifier::staff(
            ($r['risk'] ?? false) ? 'URGENT: call-back request after screening (risk answers)' : 'Call-back request after free screening',
            "{$data['name']} ({$data['phone']}) asked to be called after the free online screening.\n"
            .($tool ? "Tool: {$tool['short']} – score {$r['score']} / {$tool['max']} (".($r['band']['label'] ?? '—').')' : '')
            .(($r['risk'] ?? false) ? "\n\nSome answers suggested thoughts of self-harm. Please call as soon as possible." : ''),
            sms: true,
        );
        if (Sms::enabled()) {
            Notifier::sms($data['phone'], config('psychoafia.name').': thank you, we have your request and a team member will call you. If you are in danger now, call '.(config('psychoafia.crisis_lines.0.number') ?? '1199').'.', 'screening_callback');
        }
        session()->put('public_screening.callback', true);

        return back()->with('status', 'Thank you, '.$data['name'].'. A member of our team will call you on '.$data['phone'].'.');
    }
}
