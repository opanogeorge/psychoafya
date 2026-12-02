<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Medicine;
use App\Models\MedicineBatch;
use App\Models\StockMovement;
use App\Services\Inventory;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use RuntimeException;

class InventoryController extends Controller
{
    public function index(Request $request)
    {
        $medicines = Inventory::withAvailable(Medicine::query())
            ->withMin(['batches as next_expiry' => fn ($q) => $q->where('quantity', '>', 0)->whereNotNull('expiry_date')], 'expiry_date')
            ->when($request->filled('q'), function ($q) use ($request) {
                $t = '%'.$request->q.'%';
                $q->where(fn ($w) => $w->where('name', 'like', $t)->orWhere('generic_name', 'like', $t)->orWhere('code', 'like', $t));
            })
            ->when($request->filled('category'), fn ($q) => $q->where('category', $request->category))
            ->when($request->input('stock') === 'low', fn ($q) => $q->low())
            ->when($request->input('stock') === 'out', fn ($q) => $q->where('stock_on_hand', '<=', 0))
            ->when($request->input('stock') === 'expiring', fn ($q) => $q->whereHas('batches', fn ($b) => $b->where('quantity', '>', 0)->whereNotNull('expiry_date')->whereDate('expiry_date', '<=', today()->addDays(90))))
            ->when($request->input('status', 'active') === 'active', fn ($q) => $q->where('is_active', true))
            ->when($request->input('status') === 'inactive', fn ($q) => $q->where('is_active', false))
            ->orderBy('name')->orderBy('strength');

        if ($request->input('export') === 'csv') {
            return $this->csv('medicine-stock-'.today()->toDateString().'.csv',
                ['Medicine', 'Strength', 'Form', 'Category', 'Code', 'On hand', 'Usable (unexpired)', 'Unit', 'Reorder level', 'Status', 'Next expiry', 'Unit cost', 'Stock value'],
                $medicines->get()->map(fn (Medicine $m) => [
                    $m->name, $m->strength, Medicine::FORMS[$m->form] ?? $m->form, $m->category, $m->code, $m->stock_on_hand, (int) $m->available,
                    $m->unit_label, $m->reorder_level, Medicine::statusPill($m->stock_status)[0], $m->next_expiry,
                    $m->unit_cost, $m->unit_cost !== null ? round($m->unit_cost * $m->stock_on_hand, 2) : '',
                ]));
        }

        $stats = [
            'items' => Medicine::active()->count(),
            'low' => Medicine::active()->low()->count(),
            'out' => Medicine::active()->where('stock_on_hand', '<=', 0)->count(),
            'expiring' => MedicineBatch::where('quantity', '>', 0)->whereNotNull('expiry_date')->whereBetween('expiry_date', [today(), today()->addDays(90)])->distinct('medicine_id')->count('medicine_id'),
            'expired' => MedicineBatch::where('quantity', '>', 0)->whereDate('expiry_date', '<', today())->sum('quantity'),
            'value' => (float) Medicine::active()->whereNotNull('unit_cost')->selectRaw('SUM(unit_cost * GREATEST(stock_on_hand, 0)) v')->value('v'),
        ];

        return view('admin.inventory.index', [
            'medicines' => $medicines->paginate(30)->withQueryString(),
            'stats' => $stats,
            'categories' => collect(\App\Models\MedicineCategory::names(false)),
        ]);
    }

    public function create()
    {
        return view('admin.inventory.form', ['medicine' => new Medicine(['form' => 'tablet', 'unit' => 'tablet', 'is_active' => true])]);
    }

    public function store(Request $request)
    {
        $data = $request->validate($this->rules() + [
            'opening_quantity' => ['nullable', 'integer', 'min:1', 'max:10000000'],
            'opening_batch' => ['nullable', 'string', 'max:60'],
            'opening_expiry' => ['nullable', 'date'],
            'opening_supplier' => ['nullable', 'string', 'max:255'],
        ]);

        $medicine = Medicine::create($this->medicineData($data, $request));

        if (! empty($data['opening_quantity'])) {
            Inventory::receive($medicine, (int) $data['opening_quantity'], [
                'batch_no' => $data['opening_batch'] ?? null,
                'expiry_date' => $data['opening_expiry'] ?? null,
                'unit_cost' => $data['unit_cost'] ?? null,
                'supplier' => $data['opening_supplier'] ?? null,
            ], $request->user(), 'opening', null, 'Opening stock');
        }

        return redirect()->route('admin.inventory.show', $medicine)->with('status', "{$medicine->display_name} added.");
    }

    public function show(Medicine $medicine)
    {
        $medicine = Inventory::withAvailable(Medicine::whereKey($medicine->id))->firstOrFail();

        return view('admin.inventory.show', [
            'medicine' => $medicine,
            'batches' => $medicine->batches()->orderByRaw('quantity <= 0, expiry_date IS NULL, expiry_date ASC')->get(),
            'movements' => $medicine->movements()->with('user', 'batch', 'appointment')->paginate(25),
            'hasOpening' => $medicine->movements()->where('type', 'opening')->exists(),
        ]);
    }

    public function edit(Medicine $medicine)
    {
        return view('admin.inventory.form', compact('medicine'));
    }

    public function update(Request $request, Medicine $medicine)
    {
        $data = $request->validate($this->rules($medicine));
        $medicine->update($this->medicineData($data, $request));

        return redirect()->route('admin.inventory.show', $medicine)->with('status', 'Medicine updated.');
    }

    /** Delivery received, or opening stock. */
    public function receive(Request $request, Medicine $medicine)
    {
        $data = $request->validate([
            'type' => ['required', Rule::in(['receipt', 'opening'])],
            'quantity' => ['required', 'integer', 'min:1', 'max:10000000'],
            'batch_no' => ['nullable', 'string', 'max:60'],
            'expiry_date' => ['nullable', 'date'],
            'unit_cost' => ['nullable', 'numeric', 'min:0', 'max:10000000'],
            'supplier' => ['nullable', 'string', 'max:255'],
            'reference' => ['nullable', 'string', 'max:120'],
            'reason' => ['nullable', 'string', 'max:255'],
        ], ['quantity.required' => 'Enter how many were received.']);

        if (! empty($data['expiry_date']) && Carbon::parse($data['expiry_date'])->lt(today())) {
            return back()->withErrors(['expiry_date' => 'That batch has already expired – don’t add it to usable stock.'])->withInput();
        }

        Inventory::receive($medicine, (int) $data['quantity'], $data, $request->user(), $data['type'], $data['reference'] ?? null, $data['reason'] ?? null);

        return back()->with('status', number_format($data['quantity']).' '.$medicine->unit_label.' added to stock.');
    }

    public function adjust(Request $request, Medicine $medicine)
    {
        $data = $request->validate([
            'type' => ['required', Rule::in(array_keys(StockMovement::ADJUSTMENTS))],
            'quantity' => ['required', 'integer', 'min:1', 'max:10000000'],
            'batch_id' => ['nullable', Rule::exists('medicine_batches', 'id')->where('medicine_id', $medicine->id)],
            'reason' => ['required', 'string', 'max:255'],
            'reference' => ['nullable', 'string', 'max:120'],
        ], ['reason.required' => 'Say why the stock is being adjusted – it goes in the log.']);

        try {
            Inventory::adjust($medicine, $data['type'], (int) $data['quantity'], $data['batch_id'] ?? null, $data['reason'], $request->user(), $data['reference'] ?? null);
        } catch (RuntimeException $e) {
            return back()->withErrors(['quantity' => $e->getMessage()])->withInput();
        }

        return back()->with('status', 'Stock adjusted: '.StockMovement::ADJUSTMENTS[$data['type']].'.');
    }

    public function reverse(Request $request, StockMovement $movement)
    {
        $data = $request->validate(['reason' => ['required', 'string', 'max:255']]);
        try {
            Inventory::reverse($movement, $data['reason'], $request->user());
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('status', 'Dispense reversed and stock returned.');
    }

    /** All stock movements – the audit log. */
    public function logs(Request $request)
    {
        $from = rescue(fn () => Carbon::parse($request->input('from')), today()->subDays(30), false) ?? today()->subDays(30);
        $to = rescue(fn () => Carbon::parse($request->input('to')), today(), false) ?? today();

        $q = StockMovement::with('medicine', 'user', 'batch', 'appointment')
            ->whereBetween('created_at', [$from->copy()->startOfDay(), $to->copy()->endOfDay()])
            ->when($request->filled('type'), fn ($w) => $w->where('type', $request->input('type')))
            ->when($request->filled('medicine'), fn ($w) => $w->where('medicine_id', $request->input('medicine')))
            ->when($request->filled('user'), fn ($w) => $w->where('user_id', $request->input('user')))
            ->latest('id');

        if ($request->input('export') === 'csv') {
            return $this->csv('stock-log-'.$from->toDateString().'-to-'.$to->toDateString().'.csv',
                ['Date', 'Medicine', 'Type', 'Quantity', 'Balance after', 'Batch', 'Reference', 'Reason', 'By'],
                $q->get()->map(fn (StockMovement $m) => [
                    $m->created_at->format('Y-m-d H:i'), $m->medicine?->display_name, $m->type_label, $m->quantity, $m->balance_after,
                    $m->batch?->label, $m->reference, $m->reason, $m->user?->name,
                ]));
        }

        $totals = (clone $q)->reorder()->selectRaw('type, SUM(quantity) q, COUNT(*) n')->groupBy('type')->get()->keyBy('type');

        return view('admin.inventory.logs', [
            'movements' => $q->paginate(40)->withQueryString(),
            'from' => $from, 'to' => $to, 'totals' => $totals,
            'medicineOptions' => Medicine::orderBy('name')->get(['id', 'name', 'strength']),
            'users' => \App\Models\User::whereIn('id', StockMovement::distinct()->pluck('user_id')->filter())->orderBy('name')->get(['id', 'name']),
            'reversed' => StockMovement::where('reference', 'like', 'reversal:%')->pluck('reference')->map(fn ($r) => (int) substr($r, 9))->all(),
        ]);
    }

    private function rules(?Medicine $medicine = null): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'generic_name' => ['nullable', 'string', 'max:255'],
            'strength' => ['nullable', 'string', 'max:60'],
            'form' => ['required', Rule::in(array_keys(Medicine::FORMS))],
            'unit' => ['required', Rule::in(array_keys(Medicine::UNITS))],
            'category' => ['nullable', 'string', 'max:60'],
            'code' => ['nullable', 'string', 'max:40', Rule::unique('medicines', 'code')->ignore($medicine?->id)],
            'reorder_level' => ['required', 'integer', 'min:0', 'max:10000000'],
            'unit_cost' => ['nullable', 'numeric', 'min:0', 'max:10000000'],
            'unit_price' => ['nullable', 'numeric', 'min:0', 'max:10000000'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }

    private function medicineData(array $data, Request $request): array
    {
        return collect($data)->only(['name', 'generic_name', 'strength', 'form', 'unit', 'category', 'code', 'reorder_level', 'unit_cost', 'unit_price', 'notes'])
            ->put('category', \App\Models\MedicineCategory::ensure($data['category'] ?? null)) // new names are added to the category list
            ->put('is_active', $request->boolean('is_active'))
            ->all();
    }

    private function csv(string $filename, array $head, $rows)
    {
        return response()->streamDownload(function () use ($head, $rows) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, $head);
            foreach ($rows as $r) {
                fputcsv($out, $r);
            }
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv']);
    }
}
