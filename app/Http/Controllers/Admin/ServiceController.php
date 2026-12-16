<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Service;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class ServiceController extends Controller
{
    public function index()
    {
        $services = Service::withCount('appointments')->ordered()->get();

        return view('admin.services.index', compact('services'));
    }

    public function create()
    {
        return view('admin.services.form', ['service' => new Service(['is_active' => true, 'offers_telehealth' => true, 'icon' => 'heart'])]);
    }

    public function store(Request $request)
    {
        $service = Service::create($this->validated($request));

        return redirect()->route('admin.services.index')->with('status', "“{$service->name}” added.");
    }

    public function edit(Service $service)
    {
        return view('admin.services.form', compact('service'));
    }

    public function update(Request $request, Service $service)
    {
        $service->update($this->validated($request, $service));

        return redirect()->route('admin.services.index')->with('status', "“{$service->name}” updated.");
    }

    public function destroy(Service $service)
    {
        $name = $service->name;
        if ($service->image_path) {
            Storage::disk('public')->delete($service->image_path);
        }
        $service->delete(); // existing appointments keep their record (service_id set to null)

        return redirect()->route('admin.services.index')->with('status', "“{$name}” deleted.");
    }

    private function validated(Request $request, ?Service $service = null): array
    {
        $request->merge(['slug' => Str::slug($request->input('slug') ?: $request->input('name'))]);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'slug' => ['required', 'string', 'max:140', Rule::unique('services', 'slug')->ignore($service?->id)],
            'summary' => ['required', 'string', 'max:300'],
            'description' => ['nullable', 'string', 'max:10000'],
            'icon' => ['required', Rule::in(array_keys(Service::ICONS))],
            'duration_minutes' => ['nullable', 'integer', 'min:5', 'max:480'],
            'clerking_form' => ['required', Rule::in(array_keys(\App\Support\ClerkingForms::serviceChoices()))],
            'clerking_forms' => ['nullable', 'array', 'max:20'],
            'consent_text' => ['nullable', 'string', 'max:20000'],
            'clerking_forms.*' => [Rule::in(array_keys(\App\Support\ClerkingForms::types()))],
            'fee' => ['nullable', 'numeric', 'min:0', 'max:10000000'],
            'fee_note' => ['nullable', 'string', 'max:150'],
            'express_fee' => ['nullable', 'numeric', 'min:0', 'max:10000000'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:3072'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:999'],
        ]);

        unset($data['image']);

        // Several forms: the default is always one of them; "Automatic" keeps the age-based choice.
        $forms = array_values(array_unique($data['clerking_forms'] ?? []));
        if ($data['clerking_form'] !== 'auto' && ! in_array($data['clerking_form'], $forms, true)) {
            array_unshift($forms, $data['clerking_form']);
        }
        if ($data['clerking_form'] === 'auto' && count($forms) === 1) {
            $data['clerking_form'] = $forms[0];   // one form ticked = it is the default
        }
        $data['clerking_forms'] = $forms;

        if ($request->boolean('remove_image') && $service?->image_path) {
            Storage::disk('public')->delete($service->image_path);
            $data['image_path'] = null;
        }

        if ($request->hasFile('image')) {
            if ($service?->image_path) {
                Storage::disk('public')->delete($service->image_path);
            }
            $data['image_path'] = $request->file('image')->store('services', 'public');
        }

        return $data + [
            'is_active' => $request->boolean('is_active'),
            'payment_exempt' => $request->boolean('payment_exempt'),
            'express_available' => $request->boolean('express_available'),
            'offers_telehealth' => $request->boolean('offers_telehealth'),
            'sort_order' => $data['sort_order'] ?? 0,
        ];
    }
}
