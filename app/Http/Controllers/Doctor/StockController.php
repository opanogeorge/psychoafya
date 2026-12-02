<?php

namespace App\Http\Controllers\Doctor;

use App\Http\Controllers\Controller;
use App\Models\Medicine;
use App\Services\Inventory;
use Illuminate\Http\Request;

/** Read-only view of the clinic's medicine stock for prescribers. */
class StockController extends Controller
{
    public function index(Request $request)
    {
        $medicines = Inventory::withAvailable(Medicine::active())
            ->when($request->filled('q'), function ($q) use ($request) {
                $t = '%'.$request->q.'%';
                $q->where(fn ($w) => $w->where('name', 'like', $t)->orWhere('generic_name', 'like', $t));
            })
            ->when($request->filled('category'), fn ($q) => $q->where('category', $request->category))
            ->when($request->boolean('available'), fn ($q) => $q->where('stock_on_hand', '>', 0))
            ->orderBy('category')->orderBy('name')
            ->get();

        return view('doctor.stock.index', [
            'medicines' => $medicines,
            'categories' => collect(\App\Models\MedicineCategory::names()),
        ]);
    }
}
