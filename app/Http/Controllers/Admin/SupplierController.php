<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\StockMovement;
use App\Models\Supplier;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class SupplierController extends Controller
{
    public function index(Request $request)
    {
        $suppliers = Supplier::query()
            ->withCount('batches as deliveries')
            ->withMax('batches as last_delivery', 'created_at')
            ->when($request->input('show', 'active') === 'active', fn ($q) => $q->where('is_active', true))
            ->when($request->input('show') === 'inactive', fn ($q) => $q->where('is_active', false))
            ->orderBy('name')
            ->get();

        return view('admin.inventory.suppliers.index', compact('suppliers'));
    }

    public function store(Request $request)
    {
        $supplier = Supplier::create($request->validate($this->rules()) + ['is_active' => true]);

        return redirect()->route('admin.inventory.suppliers.show', $supplier)->with('status', "Supplier “{$supplier->name}” added.");
    }

    public function show(Supplier $supplier)
    {
        $deliveries = StockMovement::with('medicine', 'batch', 'user')
            ->whereIn('type', ['receipt', 'opening'])
            ->whereHas('batch', fn ($q) => $q->where('supplier_id', $supplier->id))
            ->latest('id')
            ->paginate(25);

        $totals = StockMovement::query()
            ->join('medicine_batches', 'medicine_batches.id', '=', 'stock_movements.batch_id')
            ->whereIn('stock_movements.type', ['receipt', 'opening'])
            ->where('medicine_batches.supplier_id', $supplier->id)
            ->selectRaw('COUNT(*) n, COUNT(DISTINCT stock_movements.medicine_id) items, SUM(stock_movements.quantity * COALESCE(medicine_batches.unit_cost, 0)) value, MAX(stock_movements.created_at) last')
            ->first();

        return view('admin.inventory.suppliers.show', compact('supplier', 'deliveries', 'totals'));
    }

    public function update(Request $request, Supplier $supplier)
    {
        $supplier->update($request->validate($this->rules($supplier)) + ['is_active' => $request->boolean('is_active')]);
        $supplier->batches()->update(['supplier' => $supplier->name]); // keep batch labels in step after a rename

        return back()->with('status', 'Supplier saved.');
    }

    public function destroy(Supplier $supplier)
    {
        if ($supplier->batches()->exists()) {
            $supplier->update(['is_active' => false]);

            return redirect()->route('admin.inventory.suppliers.index')->with('status', "“{$supplier->name}” has delivery records, so it was deactivated instead of deleted.");
        }

        $supplier->delete();

        return redirect()->route('admin.inventory.suppliers.index')->with('status', "Supplier “{$supplier->name}” deleted.");
    }

    private function rules(?Supplier $supplier = null): array
    {
        return [
            'name' => ['required', 'string', 'max:255', Rule::unique('suppliers', 'name')->ignore($supplier?->id)],
            'contact_person' => ['nullable', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:255'],
            'address' => ['nullable', 'string', 'max:255'],
            'kra_pin' => ['nullable', 'string', 'max:20'],
            'payment_terms' => ['nullable', 'string', 'max:60'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
