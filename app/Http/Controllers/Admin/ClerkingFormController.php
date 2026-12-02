<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ClerkingForm;
use App\Services\FormBuilder;
use App\Support\ClerkingForms;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Build, edit, duplicate, hide and delete clerking forms. Built-in forms can't be deleted or restructured. */
class ClerkingFormController extends Controller
{
    public function create()
    {
        $starter = ['sections' => [
            ['title' => 'Patient identification', 'component' => '', 'fields' => [
                ['type' => 'info', 'key' => 'demographics'],
            ]],
            ['title' => 'Presenting complaint', 'component' => '', 'fields' => [
                ['type' => 'textarea', 'label' => 'Presenting complaint', 'col' => 'presenting_complaint', 'required' => true, 'wide' => true, 'rows' => 3],
                ['type' => 'textarea', 'label' => 'History of presenting complaint', 'col' => 'history_presenting', 'wide' => true, 'rows' => 5],
            ]],
            ['title' => 'Diagnosis', 'component' => 'diagnosis', 'fields' => []],
            ['title' => 'Management plan', 'component' => 'plan', 'fields' => []],
        ]];

        return $this->builder(new ClerkingForm(['color' => 'emerald', 'is_active' => true]), $starter);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $form = ClerkingForm::create($data + [
            'key' => FormBuilder::formKey($data['name']),
            'is_system' => false,
            'created_by' => $request->user()->id,
            'updated_by' => $request->user()->id,
            'sort_order' => 100 + ClerkingForm::count(),
        ]);
        ClerkingForms::flush();

        return $this->afterSave($request, $form, 'Form created.');
    }

    public function edit(ClerkingForm $form)
    {
        abort_if($form->is_system, 403, 'Built-in forms can’t be edited – duplicate it to make your own version.');

        return $this->builder($form, $form->definition ?? ['sections' => []]);
    }

    public function update(Request $request, ClerkingForm $form)
    {
        abort_if($form->is_system, 403);
        $form->update($this->validated($request) + ['updated_by' => $request->user()->id]);
        ClerkingForms::flush();

        return $this->afterSave($request, $form, 'Form saved.');
    }

    /** Copy any form (built-in included) as a new custom form, then open it in the builder. */
    public function duplicate(Request $request, string $type)
    {
        abort_unless(array_key_exists($type, ClerkingForms::types()), 404);
        [$short] = ClerkingForms::style($type);
        $name = 'Copy of '.(ClerkingForms::types()[$type]);
        $row = ClerkingForms::rows()[$type] ?? null;

        $form = ClerkingForm::create([
            'key' => FormBuilder::formKey($name),
            'name' => mb_substr($name, 0, 120),
            'short_name' => mb_substr('Copy of '.$short, 0, 40),
            'description' => $row?->description,
            'color' => $row && ! $row->is_system ? $row->color : 'slate',
            'definition' => FormBuilder::sanitize(FormBuilder::toEditor(ClerkingForms::toStorable($type))),
            'is_system' => false,
            'is_active' => false, // stays hidden from doctors until you've reviewed it
            'created_by' => $request->user()->id,
            'updated_by' => $request->user()->id,
            'sort_order' => 100 + ClerkingForm::count(),
        ]);
        ClerkingForms::flush();

        return redirect()->route('admin.forms.edit', $form)->with('status', 'Copy created (hidden from doctors until you switch it on). Rename it and make your changes.');
    }

    /** Show / hide a form for doctors and services. */
    public function toggle(Request $request, ClerkingForm $form)
    {
        $activeOthers = collect(ClerkingForms::types(true))->keys()->reject(fn ($k) => $k === $form->key);
        if ($form->is_active && $activeOthers->isEmpty()) {
            return back()->with('error', 'At least one form must stay available.');
        }
        if ($form->is_active && in_array($form->key, ['child', ClerkingForms::adultDefault()], true)) {
            return back()->with('error', 'This form is used automatically by age (Settings → Clinical forms), so it can’t be hidden.');
        }

        $form->update(['is_active' => ! $form->is_active, 'updated_by' => $request->user()->id]);
        ClerkingForms::flush();

        return back()->with('status', $form->name.($form->is_active ? ' is available again.' : ' is now hidden from doctors and services. Existing records still open.'));
    }

    public function destroy(ClerkingForm $form)
    {
        if ($form->is_system) {
            return back()->with('error', 'Built-in forms can’t be deleted. You can hide them instead.');
        }
        if ($used = $form->usageCount()) {
            $form->update(['is_active' => false]);
            ClerkingForms::flush();

            return redirect()->route('admin.forms.index')->with('warning', "“{$form->name}” is used by {$used} patient record(s) or service(s), so it was hidden instead of deleted – those records still open normally.");
        }

        $form->delete();
        ClerkingForms::flush();

        return redirect()->route('admin.forms.index')->with('status', "“{$form->name}” deleted.");
    }

    private function builder(ClerkingForm $form, array $definition)
    {
        return view('forms.builder', [
            'form' => $form,
            'editor' => FormBuilder::toEditor($definition),
            'usage' => $form->exists ? $form->usageCount() : 0,
        ]);
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'short_name' => ['nullable', 'string', 'max:40'],
            'description' => ['nullable', 'string', 'max:255'],
            'color' => ['required', Rule::in(array_keys(ClerkingForms::PALETTE))],
            'definition' => ['required', 'json'],
        ], ['definition.required' => 'The form is empty.']);

        $data['definition'] = FormBuilder::sanitize(json_decode($data['definition'], true) ?: []);
        $data['is_active'] = $request->boolean('is_active');

        return $data;
    }

    private function afterSave(Request $request, ClerkingForm $form, string $message)
    {
        return $request->input('after') === 'preview'
            ? redirect()->route('admin.forms.show', $form->key)->with('status', $message)
            : redirect()->route('admin.forms.edit', $form)->with('status', $message);
    }
}
