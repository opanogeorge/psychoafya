<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\ClinicalRecord;
use App\Models\Service;
use App\Support\ClerkingForms;
use Illuminate\Http\Request;

/** Preview the clerking forms (as doctors see them) and print blank copies. Nothing is saved. */
class FormPreviewController extends Controller
{
    public function index(Request $request)
    {
        $services = Service::orderBy('name')->get(['id', 'name', 'clerking_form', 'clerking_forms', 'is_active']);
        $usage = collect(ClerkingForms::types())->keys()->mapWithKeys(fn ($t) => [$t => $services->filter(fn ($s) => $s->offersForm($t))->values()]);
        $auto = $services->filter(fn ($s) => ($s->clerking_form ?: 'auto') === 'auto')->values();

        return view('forms.index', [
            'usage' => $usage,
            'auto' => $auto,
            'counts' => collect(ClerkingForms::types())->keys()->mapWithKeys(fn ($t) => [$t => [
                'sections' => count(ClerkingForms::outline($t)),
                'fields' => collect(ClerkingForms::outline($t))->flatMap(fn ($s) => $s[1])->reject(fn ($f) => in_array(ClerkingForms::field($f)['type'], ['info', 'heading', 'note'], true))->count(),
                'used' => ClinicalRecord::where('form_type', $t)->count(),
            ]]),
            'routePrefix' => $this->prefix($request),
        ]);
    }

    public function show(Request $request, string $type)
    {
        abort_unless(array_key_exists($type, ClerkingForms::types()), 404);

        // An example patient – never saved.
        $sampleAge = \App\Support\ClerkingForms::isChildForm($type) ? 9 : 34;
        $appointment = new Appointment([
            'full_name' => \App\Support\ClerkingForms::isChildForm($type) ? 'Example Child' : 'Example Patient',
            'phone' => '0700 000 000',
            'email' => null,
            'mode' => 'in_person',
            'date_of_birth' => now()->subYears($sampleAge)->subMonths(3)->toDateString(),
            'gender' => 'Female',
            'preferred_date' => today()->toDateString(),
        ]);
        $appointment->reference = 'EXAMPLE';
        $appointment->setRelation('service', null)->setRelation('patient', null)->setRelation('latestTriage', null)->setRelation('doctor', $request->user());

        $record = new ClinicalRecord(['form_type' => $type]);
        $record->setRelation('signer', null);

        if ($request->boolean('print')) {
            return view('forms.print', ['type' => $type, 'outline' => ClerkingForms::outline($type)]);
        }

        return view('forms.preview', [
            'type' => $type,
            'formType' => $type,
            'appointment' => $appointment,
            'record' => $record,
            'routePrefix' => $this->prefix($request),
        ]);
    }

    private function prefix(Request $request): string
    {
        return $request->routeIs('doctor.*') ? 'doctor' : 'admin';
    }
}
