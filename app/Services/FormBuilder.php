<?php

namespace App\Services;

use App\Support\ClerkingForms;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Validates and normalises a custom clerking form built in the form builder.
 * Field and option keys stay stable across edits, so answers in existing records keep their meaning.
 */
class FormBuilder
{
    public const TYPES = [
        'text' => 'Short text',
        'textarea' => 'Long text',
        'date' => 'Date',
        'number' => 'Number',
        'radio' => 'Single choice',
        'checks' => 'Tick list (several)',
        'grid' => 'Table (rows × options)',
        'milestones' => 'List of short answers',
        'heading' => 'Sub-heading',
        'note' => 'Guidance note',
        'info' => 'Standard block',
    ];

    public const MAX_SECTIONS = 30;
    public const MAX_FIELDS = 400;

    /** Editor format (choices as lists, so the JS can keep keys stable). */
    public static function toEditor(array $definition): array
    {
        return ['sections' => collect($definition['sections'] ?? [])->map(fn ($s) => [
            'title' => $s['title'] ?? '',
            'component' => $s['component'] ?? '',
            'fields' => collect($s['fields'] ?? [])->map(function ($f) {
                $f = ClerkingForms::field($f);
                foreach (['choices', 'options'] as $k) {
                    $f[$k] = collect($f[$k] ?? [])->map(fn ($label, $key) => ['key' => (string) $key, 'label' => (string) $label])->values()->all();
                }

                return $f;
            })->values()->all(),
        ])->values()->all()];
    }

    /** Clean the editor's JSON into the stored definition. Throws a ValidationException with clear messages. */
    public static function sanitize(array $input): array
    {
        $errors = [];
        $sections = array_values($input['sections'] ?? []);
        $usedKeys = [];
        $usedCols = [];
        $usedComponents = [];
        $total = 0;

        if (! $sections) {
            $errors[] = 'Add at least one section.';
        }
        if (count($sections) > self::MAX_SECTIONS) {
            $errors[] = 'A form can have at most '.self::MAX_SECTIONS.' sections.';
        }

        $out = [];
        foreach (array_slice($sections, 0, self::MAX_SECTIONS) as $si => $sec) {
            $n = $si + 1;
            $title = self::str($sec['title'] ?? '', 120);
            if ($title === '') {
                $errors[] = "Section {$n} needs a title.";
            }
            $component = in_array($sec['component'] ?? '', ['diagnosis', 'plan'], true) ? $sec['component'] : null;
            if ($component && in_array($component, $usedComponents, true)) {
                $errors[] = 'The '.($component === 'diagnosis' ? 'diagnosis (ICD-11)' : 'prescribing & plan').' block can only be added once.';
                $component = null;
            }
            if ($component) {
                $usedComponents[] = $component;
            }

            $fields = [];
            foreach (array_values($sec['fields'] ?? []) as $fi => $f) {
                $where = "Section {$n} (“".($title ?: 'untitled')."”), field ".($fi + 1);
                $type = (string) ($f['type'] ?? '');
                if (! array_key_exists($type, self::TYPES)) {
                    $errors[] = "{$where}: unknown field type.";
                    continue;
                }
                if (++$total > self::MAX_FIELDS) {
                    $errors[] = 'A form can have at most '.self::MAX_FIELDS.' fields.';
                    break 2;
                }

                // Standard blocks
                if ($type === 'info') {
                    $key = (string) ($f['key'] ?? '');
                    if (! array_key_exists($key, ClerkingForms::BLOCKS)) {
                        $errors[] = "{$where}: choose which standard block to show.";
                        continue;
                    }
                    $fields[] = ['type' => 'info', 'key' => $key, 'label' => ClerkingForms::BLOCKS[$key], 'wide' => true];
                    continue;
                }

                $label = self::str($f['label'] ?? '', $type === 'note' ? 1000 : 300);
                if ($label === '') {
                    $errors[] = "{$where}: the ".($type === 'note' ? 'note text' : ($type === 'heading' ? 'sub-heading' : 'question / label')).' is empty.';
                    continue;
                }
                if (in_array($type, ['heading', 'note'], true)) {
                    $fields[] = ['type' => $type, 'label' => $label, 'wide' => true];
                    continue;
                }

                $field = [
                    'type' => $type,
                    'key' => self::uniqueKey($f['key'] ?? null, $label, $usedKeys),
                    'label' => $label,
                ];
                if ($hint = self::str($f['hint'] ?? '', 200)) $field['hint'] = $hint;
                if (! empty($f['wide'])) $field['wide'] = true;
                if (! empty($f['required'])) $field['required'] = true;
                if ($type === 'textarea') $field['rows'] = max(2, min(12, (int) ($f['rows'] ?? 3)));
                if ($type === 'number' && ! empty($f['step'])) $field['step'] = in_array((string) $f['step'], ['1', '0.1', '0.01'], true) ? (string) $f['step'] : null;

                // Link to a standard record field
                $col = (string) ($f['col'] ?? '');
                if ($col !== '') {
                    if (! array_key_exists($col, ClerkingForms::COLUMNS)) {
                        $errors[] = "{$where}: unknown standard field.";
                    } elseif (in_array($col, $usedCols, true)) {
                        $errors[] = "{$where}: “".ClerkingForms::COLUMNS[$col].'” is already linked to another field.';
                    } elseif ($col === 'risk_level' && $type !== 'radio') {
                        $errors[] = "{$where}: “Overall risk” can only be linked to a single-choice field.";
                    } elseif ($col !== 'risk_level' && ! in_array($type, ['text', 'textarea'], true)) {
                        $errors[] = "{$where}: only text fields can be linked to “".ClerkingForms::COLUMNS[$col].'”.';
                    } else {
                        $field['col'] = $col;
                        $usedCols[] = $col;
                    }
                }

                // Choices / rows / options
                if (in_array($type, ['radio', 'checks', 'grid', 'milestones'], true)) {
                    if (($field['col'] ?? null) === 'risk_level') {
                        $field['choices'] = ['low' => 'Low', 'moderate' => 'Moderate', 'high' => 'High'];
                    } else {
                        $field['choices'] = self::choiceList($f['choices'] ?? []);
                        $min = in_array($type, ['radio', 'checks'], true) ? 2 : 1;
                        if (count($field['choices']) < $min) {
                            $errors[] = "{$where}: add at least {$min} ".(in_array($type, ['grid', 'milestones'], true) ? 'row' : 'option').($min > 1 ? 's' : '').'.';
                        }
                        if (count($field['choices']) > 40) {
                            $errors[] = "{$where}: at most 40 options/rows.";
                        }
                    }
                }
                if ($type === 'grid') {
                    $field['options'] = self::choiceList($f['options'] ?? []);
                    if (count($field['options']) < 2 || count($field['options']) > 6) {
                        $errors[] = "{$where}: a table needs 2 to 6 answer columns (e.g. Present / Absent).";
                    }
                    $field['detail'] = self::str($f['detail'] ?? '', 60) ?: 'Details';
                }

                $fields[] = $field;
            }

            $out[] = array_filter(['title' => $title, 'component' => $component, 'fields' => $fields], fn ($v) => $v !== null);
        }

        if ($errors) {
            throw ValidationException::withMessages(['definition' => array_values(array_unique($errors))]);
        }

        return ['sections' => $out];
    }

    private static function str($v, int $max): string
    {
        return is_scalar($v) ? mb_substr(trim((string) $v), 0, $max) : '';
    }

    /** Keep a valid existing key, otherwise make one from the label; always unique in the form. */
    private static function uniqueKey($key, string $label, array &$used): string
    {
        $key = is_string($key) && preg_match('/^[a-z][a-z0-9_]{0,39}$/', $key) ? $key : null;
        if (! $key || in_array($key, $used, true)) {
            $base = Str::limit(Str::snake(Str::slug(Str::words($label, 5, ''), ' ')), 32, '') ?: 'field';
            $base = preg_match('/^[a-z]/', $base) ? $base : 'f_'.$base;
            $key = $base;
            for ($i = 2; in_array($key, $used, true); $i++) {
                $key = $base.'_'.$i;
            }
        }
        $used[] = $key;

        return $key;
    }

    /** [{key,label}] → [key => label], keeping keys stable and unique. */
    private static function choiceList($list): array
    {
        $out = [];
        $used = [];
        foreach ((array) $list as $c) {
            $label = self::str(is_array($c) ? ($c['label'] ?? '') : $c, 200);
            if ($label === '') {
                continue;
            }
            $key = self::uniqueKey(is_array($c) ? ($c['key'] ?? null) : null, $label, $used);
            $out[$key] = $label;
        }

        return $out;
    }

    /** A unique key for a new form, from its name. */
    public static function formKey(string $name): string
    {
        $reserved = array_merge(array_keys(ClerkingForms::types()), ['auto', 'create', 'new']);
        $base = Str::limit(Str::snake(Str::slug($name, ' ')), 30, '') ?: 'form';
        $base = preg_match('/^[a-z]/', $base) ? $base : 'form_'.$base;
        $key = $base;
        for ($i = 2; in_array($key, $reserved, true) || \App\Models\ClerkingForm::where('key', $key)->exists(); $i++) {
            $key = $base.'_'.$i;
        }

        return $key;
    }
}
