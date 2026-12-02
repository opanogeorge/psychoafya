<?php

namespace App\Http\Controllers\Patient;

use App\Http\Controllers\Controller;
use App\Models\SelfScreening;
use App\Services\AiAssistant;
use App\Services\Notifier;
use App\Support\ScreeningTools;
use Illuminate\Http\Request;

class ScreeningController extends Controller
{
    /** Self-assessment tab: wellness check-in with AI or standard summary. */
    public function assessment(Request $request)
    {
        return $this->tab($request, 'assessment');
    }

    /** Screening tab: WHO-5, PHQ-9, GAD-7. */
    public function index(Request $request)
    {
        return $this->tab($request, 'screening');
    }

    private function tab(Request $request, string $section)
    {
        abort_unless(config('psychoafia.screening.enabled'), 404);

        $tools = ScreeningTools::enabledIn($section);
        abort_if($tools === [], 404);

        $history = SelfScreening::where('user_id', $request->user()->id)
            ->whereIn('tool', array_keys(array_filter(ScreeningTools::all(), fn ($t, $k) => ScreeningTools::section($k) === $section, ARRAY_FILTER_USE_BOTH)))
            ->latest()
            ->limit(30)
            ->get();

        return view($section === 'assessment' ? 'patient.screening.assessment' : 'patient.screening.index', [
            'tools' => $tools,
            'history' => $history,
            'lastByTool' => $history->groupBy('tool')->map->first(),
            'otherTabHasTools' => ScreeningTools::enabledIn($section === 'assessment' ? 'screening' : 'assessment') !== [],
        ]);
    }

    public function create(string $tool)
    {
        $definition = $this->tool($tool);

        return view('patient.screening.form', [
            'key' => $tool,
            'tool' => $definition,
            'aiAvailable' => AiAssistant::enabled(),
        ]);
    }

    public function store(Request $request, string $tool)
    {
        $definition = $this->tool($tool);
        $count = count($definition['items']);
        $allowed = implode(',', array_keys($definition['options']));

        $data = $request->validate([
            'answers' => ['required', 'array', 'size:'.$count],
            'answers.*' => ['required', 'integer', 'in:'.$allowed],
            'reflection' => ['nullable', 'string', 'max:1500'],
            'use_ai' => ['nullable', 'boolean'],
        ], [
            'answers.size' => 'Please answer every question.',
            'answers.*.required' => 'Please answer every question.',
        ]);

        $answers = array_map('intval', array_values($data['answers']));
        $score = ScreeningTools::score($tool, $answers);
        $band = ScreeningTools::bandFor($tool, $score);

        $screening = SelfScreening::create([
            'user_id' => $request->user()->id,
            'tool' => $tool,
            'answers' => $answers,
            'score' => $score,
            'band' => $band['code'] ?? 'unknown',
            'reflection' => ! empty($definition['reflection']) ? ($data['reflection'] ?? null) : null,
            'summary' => ScreeningTools::summary($tool, $answers, $score),
            'risk_flag' => ScreeningTools::hasRisk($tool, $answers) || $this->reflectionSuggestsRisk($data['reflection'] ?? null),
        ]);

        // AI summary only if it's switched on AND the patient chose it. Otherwise the standard summary is used.
        $aiNote = null;
        if (AiAssistant::enabled() && $request->boolean('use_ai')) {
            try {
                $screening->update(['ai_summary' => AiAssistant::summarise($screening)]);
            } catch (\Throwable $e) {
                report($e);
                $aiNote = 'The AI summary isn’t available right now, so here is your standard summary.';
            }
        }

        return redirect()->route('patient.screening.show', $screening)->with('status', $aiNote ?? 'Your summary is ready.');
    }

    public function show(Request $request, SelfScreening $screening)
    {
        $this->own($request, $screening);

        $previous = SelfScreening::where('user_id', $screening->user_id)
            ->where('tool', $screening->tool)
            ->where('id', '<', $screening->id)
            ->latest('id')
            ->first();

        return view('patient.screening.show', [
            'screening' => $screening,
            'tool' => ScreeningTools::get($screening->tool),
            'band' => ScreeningTools::bandFor($screening->tool, $screening->score),
            'previous' => $previous,
        ]);
    }

    /** Share with (or stop sharing with) the clinic. */
    public function share(Request $request, SelfScreening $screening)
    {
        $this->own($request, $screening);
        abort_unless(config('psychoafia.screening.allow_share'), 403);

        $screening->update(['shared_at' => $screening->shared_at ? null : now()]);

        return back()->with('status', $screening->shared_at
            ? 'Shared with the clinic. Your clinician can see this result.'
            : 'This result is no longer shared with the clinic.');
    }

    /** "Please contact me" – patient asks the clinic to reach out after a worrying result. */
    public function requestHelp(Request $request, SelfScreening $screening)
    {
        $this->own($request, $screening);

        if (! $screening->help_requested_at) {
            $user = $request->user();
            $screening->update(['help_requested_at' => now(), 'shared_at' => $screening->shared_at ?? now()]);

            Notifier::staff(
                'URGENT: patient asked to be contacted after a self-assessment',
                "{$user->name} ({$user->phone}, {$user->email}) completed the {$screening->tool_name} self-assessment and asked the clinic to contact them.\n"
                .($screening->risk_flag ? "Their answers included thoughts of self-harm. Please call them as soon as possible.\n" : '')
                .'Result: '.$screening->band_label,
                actionUrl: route('admin.patients.show', $user),
                sms: true,
            );
        }

        return back()->with('status', 'Thank you. We’ve let the clinic know and someone will contact you. If you feel unsafe right now, please call one of the emergency numbers on this page.');
    }

    public function destroy(Request $request, SelfScreening $screening)
    {
        $this->own($request, $screening);
        $route = ScreeningTools::sectionRoute($screening->tool);
        $screening->delete();

        return redirect()->route($route)->with('status', 'Result deleted.');
    }

    private function tool(string $key): array
    {
        abort_unless(config('psychoafia.screening.enabled'), 404);
        $tool = ScreeningTools::enabled()[$key] ?? null;
        abort_unless($tool, 404);

        return $tool;
    }

    private function own(Request $request, SelfScreening $screening): void
    {
        abort_unless((int) $screening->user_id === (int) $request->user()->id, 404);
    }

    /** Simple keyword check on the free-text box, so the safety message is shown even without AI. */
    private function reflectionSuggestsRisk(?string $text): bool
    {
        if (blank($text)) {
            return false;
        }

        return (bool) preg_match('/\b(suicid\w*|kill (my ?self|me)|end (it all|my life)|want(ed)? to die|better off dead|self[- ]?harm\w*|hurt(ing)? myself|cut(ting)? myself|kujiua|kujidhuru)\b/iu', $text);
    }
}
