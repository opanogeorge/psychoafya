<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Workload;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class WorkloadController extends Controller
{
    public function index(Request $request)
    {
        $data = $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
        ]);

        $from = isset($data['from']) ? Carbon::parse($data['from']) : now()->startOfMonth();
        $to = isset($data['to']) ? Carbon::parse($data['to']) : now()->endOfMonth();

        $rows = Workload::report($from, $to);

        if ($request->query('export') === 'csv') {
            $csv = "Clinician,Booked,Clerked,Seen,Seen (express),Transferred in,Transferred out,Cancelled\n";
            foreach ($rows as $r) {
                $csv .= '"'.str_replace('"', '""', $r['doctor']->display_name).'",'
                    ."{$r['assigned']},{$r['clerked']},{$r['seen']},{$r['seen_express']},{$r['transfers_in']},{$r['transfers_out']},{$r['cancelled']}\n";
            }

            return response($csv, 200, [
                'Content-Type' => 'text/csv',
                'Content-Disposition' => 'attachment; filename="clinician-workload-'.$from->toDateString().'-to-'.$to->toDateString().'.csv"',
            ]);
        }

        return view('admin.workload.index', [
            'rows' => $rows,
            'from' => $from,
            'to' => $to,
            'maxSeen' => max(1, (int) $rows->max('seen'), (int) $rows->max('clerked')),
            'totals' => [
                'assigned' => $rows->sum('assigned'),
                'clerked' => $rows->sum('clerked'),
                'seen' => $rows->sum('seen'),
                'transfers' => $rows->sum('transfers_out'),
            ],
        ]);
    }
}
