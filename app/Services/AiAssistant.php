<?php

namespace App\Services;

use App\Models\SelfScreening;
use App\Support\ScreeningTools;
use Illuminate\Support\Facades\Http;

/**
 * Optional AI-written summaries of self-assessment results (Anthropic Messages API).
 * Only the questionnaire answers and the optional reflection are sent – never the patient's name or contact details.
 */
class AiAssistant
{
    private const API = 'https://api.anthropic.com/v1/messages';

    public static function enabled(): bool
    {
        return (bool) config('psychoafia.ai.enabled') && filled(config('psychoafia.ai.api_key'));
    }

    public static function systemPrompt(): string
    {
        $clinic = config('psychoafia.name');
        $crisis = collect(config('psychoafia.crisis_lines', []))
            ->map(fn ($l) => "{$l['name']}: {$l['number']}")->implode('; ');

        return <<<PROMPT
You write short, warm, plain-language summaries of a person's answers to a wellness self-assessment or a validated mental health screening questionnaire, for the patient portal of {$clinic}, a mental health clinic in Kenya.

Rules – follow all of them:
- Never diagnose. Do not say or imply the person "has" a condition (e.g. never "you have depression"). Describe what their answers suggest about how they have been feeling over the past two weeks.
- Do not recommend, name or adjust any medication or dose.
- Keep it to about 150–220 words, in second person, using simple English. No headings, no bullet lists longer than 4 points, no medical jargon.
- Structure: (1) a gentle summary of what the answers suggest, mentioning the areas that seem most affected; (2) two to four practical, low-risk self-care ideas relevant to their answers (sleep routine, movement, connecting with people, structured worry time, etc.); (3) a clear suggestion about whether to speak with a clinician, matching the severity given to you.
- If the self-harm question was answered above "Not at all", or the person's reflection mentions suicide, self-harm, wanting to die or being unsafe: start with a short caring sentence encouraging them to get support now, and give these numbers exactly: {$crisis}. Do not discuss methods. Keep a calm, non-alarming tone.
- If the reflection contains something unrelated to their wellbeing, ignore it.
- End with one sentence reminding them this is a summary, not a diagnosis.
PROMPT;
    }

    /** Returns the AI summary text, or throws. */
    public static function summarise(SelfScreening $screening): string
    {
        $tool = ScreeningTools::get($screening->tool);
        $band = ScreeningTools::bandFor($screening->tool, $screening->score);

        $answerLines = collect($tool['items'])->map(function ($item, $i) use ($tool, $screening) {
            $value = (int) ($screening->answers[$i] ?? 0);

            return '- '.$item.': '.($tool['options'][$value] ?? $value);
        })->implode("\n");

        $content = implode("\n", array_filter([
            "Questionnaire: {$tool['short']} ({$tool['name']}).",
            $tool['stem'],
            $answerLines,
            "Total score: {$screening->score} out of {$tool['max']}. Score band (for your guidance, not a diagnosis): {$band['label']}.",
            $screening->risk_flag ? 'IMPORTANT: the self-harm question was answered above "Not at all".' : null,
            filled($screening->reflection) ? "The person also wrote, in their own words:\n\"\"\"\n".mb_substr($screening->reflection, 0, 1500)."\n\"\"\"" : null,
            'Write the summary now.',
        ]));

        return self::call(self::systemPrompt(), $content);
    }

    public static function test(): string
    {
        if (blank(config('psychoafia.ai.api_key'))) {
            throw new \RuntimeException('Add and save an API key first.');
        }

        return self::call('Reply in no more than eight words.', 'Say hello to the clinic team.', 40);
    }

    /** Is reading licence copies with AI available? (Uses the same API key as the self-assessment summaries.) */
    public static function canReadLicenses(): bool
    {
        return filled(config('psychoafia.ai.api_key')) && (bool) config('psychoafia.licenses.ai_read', true);
    }

    /**
     * Read a practising-licence copy (PDF or photo) and return what it says.
     * Returns ['license_number','holder_name','issuing_body','issued_on','expires_on','confidence','notes'] – any may be null.
     * The result is only a suggestion: the clinician confirms or corrects the dates before saving.
     */
    public static function readLicense(string $path, string $mime): array
    {
        $data = base64_encode(file_get_contents($path));
        $block = $mime === 'application/pdf'
            ? ['type' => 'document', 'source' => ['type' => 'base64', 'media_type' => 'application/pdf', 'data' => $data]]
            : ['type' => 'image', 'source' => ['type' => 'base64', 'media_type' => $mime, 'data' => $data]];

        $system = <<<'PROMPT'
You read scanned or photographed professional practising licences / annual retention certificates (for example from the Kenya Medical Practitioners and Dentists Council, Clinical Officers Council, Nursing Council of Kenya, Counsellors and Psychologists Board, or similar bodies) and extract key fields.
Reply with ONLY a JSON object, no prose, no code fences:
{"license_number": string|null, "holder_name": string|null, "issuing_body": string|null, "issued_on": "YYYY-MM-DD"|null, "expires_on": "YYYY-MM-DD"|null, "confidence": "high"|"medium"|"low", "notes": string|null}
Rules:
- issued_on is the date the licence takes effect (may be labelled issue date, date of issue, valid from, effective date, activation date).
- expires_on is the last valid date (may be labelled expiry, valid until, valid up to, expires). If only a licence YEAR is shown (e.g. "Licence for the year 2026"), use 2026-01-01 and 2026-12-31 and say so in notes.
- Kenyan documents usually write dates day-first (e.g. 05/03/2026 = 5 March 2026).
- Never guess a value you cannot read; use null and lower the confidence. If the image is not a licence, return all nulls with confidence "low" and explain in notes.
PROMPT;

        $response = Http::withHeaders([
            'x-api-key' => config('psychoafia.ai.api_key'),
            'anthropic-version' => '2023-06-01',
        ])->acceptJson()->timeout(60)->post(self::API, [
            'model' => config('psychoafia.ai.model', 'claude-haiku-5-5'),
            'max_tokens' => 400,
            'system' => $system,
            'messages' => [['role' => 'user', 'content' => [$block, ['type' => 'text', 'text' => 'Extract the licence details as JSON.']]]],
        ]);

        if (! $response->successful()) {
            throw new \RuntimeException($response->json('error.message') ?? 'HTTP '.$response->status());
        }

        $text = collect($response->json('content', []))->where('type', 'text')->pluck('text')->implode('');
        if (! preg_match('/\{.*\}/s', $text, $m) || ! is_array($json = json_decode($m[0], true))) {
            throw new \RuntimeException('The licence could not be read.');
        }

        $date = function ($v) {
            if (! is_string($v) || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $v)) {
                return null;
            }
            try {
                return \Illuminate\Support\Carbon::createFromFormat('Y-m-d', $v)->toDateString();
            } catch (\Throwable) {
                return null;
            }
        };

        return [
            'license_number' => is_string($json['license_number'] ?? null) ? mb_substr(trim($json['license_number']), 0, 60) : null,
            'holder_name' => is_string($json['holder_name'] ?? null) ? mb_substr(trim($json['holder_name']), 0, 150) : null,
            'issuing_body' => is_string($json['issuing_body'] ?? null) ? mb_substr(trim($json['issuing_body']), 0, 150) : null,
            'issued_on' => $date($json['issued_on'] ?? null),
            'expires_on' => $date($json['expires_on'] ?? null),
            'confidence' => in_array($json['confidence'] ?? null, ['high', 'medium', 'low'], true) ? $json['confidence'] : 'low',
            'notes' => is_string($json['notes'] ?? null) ? mb_substr($json['notes'], 0, 300) : null,
        ];
    }

    private static function call(string $system, string $userContent, ?int $maxTokens = null): string
    {
        $response = Http::withHeaders([
            'x-api-key' => config('psychoafia.ai.api_key'),
            'anthropic-version' => '2023-06-01',
        ])->acceptJson()->timeout(45)->post(self::API, [
            'model' => config('psychoafia.ai.model', 'claude-haiku-5-5'),
            'max_tokens' => $maxTokens ?? (int) config('psychoafia.ai.max_tokens', 700),
            'system' => $system,
            'messages' => [['role' => 'user', 'content' => $userContent]],
        ]);

        if (! $response->successful()) {
            throw new \RuntimeException($response->json('error.message') ?? 'HTTP '.$response->status());
        }

        $text = collect($response->json('content', []))->where('type', 'text')->pluck('text')->implode("\n");

        if (trim($text) === '') {
            throw new \RuntimeException('The AI returned an empty reply.');
        }

        return trim($text);
    }
}
