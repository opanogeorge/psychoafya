<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\RecordAccessLog;
use App\Models\User;
use App\Services\AccessAudit;
use App\Services\Sms;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;

/** Admin → Audit trail: who accessed which patient's record, day and time. */
class AuditTrailController extends Controller
{
    public function index(Request $request)
    {
        $logs = $this->query($request)->with('user')->paginate(50)->withQueryString();

        return view('admin.audit.index', [
            'logs' => $logs,
            'staff' => User::whereIn('id', RecordAccessLog::select('user_id')->distinct())->orderBy('name')->get(['id', 'name', 'role']),
            'areas' => RecordAccessLog::select('area')->distinct()->orderBy('area')->pluck('area'),
            'today' => RecordAccessLog::where('created_at', '>=', today())->where('is_patient_record', true)->count(),
            'changesToday' => RecordAccessLog::where('created_at', '>=', today())->where('is_patient_record', false)->count(),
            'people' => RecordAccessLog::where('created_at', '>=', today())->distinct('user_id')->count('user_id'),
        ]);
    }

    public function export(Request $request)
    {
        $query = $this->query($request);
        $count = (clone $query)->count();
        $file = 'audit-trail-'.now()->format('Y-m-d-His').'.csv';

        // Exporting the trail is itself recorded.
        AccessAudit::record($request->user(), 'export', 'Audit trail ('.$count.' entries)', [
            'patient_name' => $request->input('patient') ?: null,
        ], $request);

        return response()->streamDownload(function () use ($query) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Date', 'Time', 'Staff / user', 'Role', 'Action', 'Area', 'What was changed', 'Patient', 'Patient phone', 'Reference', 'IP address']);
            $query->chunk(1000, function ($rows) use ($out) {
                foreach ($rows as $l) {
                    fputcsv($out, [
                        $l->created_at->format('Y-m-d'), $l->created_at->format('H:i:s'), $l->user_name, $l->user_role,
                        $l->action_label, $l->area, $l->subject, $l->patient_name, $l->patient_phone, $l->reference, $l->ip_address,
                    ]);
                }
            });
            fclose($out);
        }, $file, ['Content-Type' => 'text/csv']);
    }

    private function query(Request $request): Builder
    {
        $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date'],
            'user' => ['nullable', 'integer'],
            'action' => ['nullable', Rule::in(array_keys(RecordAccessLog::ACTIONS))],
            'patient' => ['nullable', 'string', 'max:100'],
            'patient_id' => ['nullable', 'integer'],
            'appointment' => ['nullable', 'integer'],
        ]);

        $scope = in_array($request->scope, ['patients', 'system'], true) ? $request->scope : 'all';

        return RecordAccessLog::query()
            ->when($scope === 'patients', fn ($q) => $q->where('is_patient_record', true))
            ->when($scope === 'system', fn ($q) => $q->where('is_patient_record', false))
            ->when($request->filled('from'), fn ($q) => $q->where('created_at', '>=', Carbon::parse($request->from)->startOfDay()))
            ->when($request->filled('to'), fn ($q) => $q->where('created_at', '<=', Carbon::parse($request->to)->endOfDay()))
            ->when($request->filled('user'), fn ($q) => $q->where('user_id', $request->integer('user')))
            ->when($request->filled('action'), fn ($q) => $q->where('action', $request->action))
            ->when($request->filled('area'), fn ($q) => $q->where('area', $request->area))
            ->when($request->filled('patient_id'), function ($q) use ($request) {
                // The patient's account, plus visits booked with their phone before they had an account.
                $phone = Sms::normalize(User::find($request->integer('patient_id'))?->phone);
                $q->where(fn ($w) => $w->where('patient_id', $request->integer('patient_id'))->when($phone, fn ($x) => $x->orWhere('patient_phone', $phone)));
            })
            ->when($request->filled('appointment'), fn ($q) => $q->where('appointment_id', $request->integer('appointment')))
            ->when($request->filled('patient'), function ($q) use ($request) {
                $t = trim($request->patient);
                $phone = Sms::normalize($t);
                $q->where(fn ($w) => $w->where('patient_name', 'like', '%'.$t.'%')->orWhere('reference', $t)
                    ->when($phone, fn ($x) => $x->orWhere('patient_phone', $phone)));
            })
            ->latest('created_at')->latest('id');
    }
}
