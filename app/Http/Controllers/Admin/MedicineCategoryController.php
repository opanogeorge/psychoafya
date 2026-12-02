<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Medicine;
use App\Models\MedicineCategory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class MedicineCategoryController extends Controller
{
    public function index()
    {
        $counts = Medicine::whereNotNull('category')->selectRaw('category, COUNT(*) n')->groupBy('category')->pluck('n', 'category');

        return view('admin.inventory.categories', [
            'categories' => MedicineCategory::orderBy('name')->get()->each(fn ($c) => $c->medicines_count = (int) ($counts[$c->name] ?? 0)),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:60', Rule::unique('medicine_categories', 'name')],
            'description' => ['nullable', 'string', 'max:255'],
        ], ['name.unique' => 'That category already exists.']);

        MedicineCategory::create($data);

        return back()->with('status', "Category “{$data['name']}” added.");
    }

    public function update(Request $request, MedicineCategory $category)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:60', Rule::unique('medicine_categories', 'name')->ignore($category->id)],
            'description' => ['nullable', 'string', 'max:255'],
        ], ['name.unique' => 'Another category already has that name.']);

        DB::transaction(function () use ($category, $data, $request) {
            $old = $category->name;
            $category->update($data + ['is_active' => $request->boolean('is_active')]);
            if ($old !== $category->name) {
                Medicine::where('category', $old)->update(['category' => $category->name]); // keep medicines in step
            }
        });

        return back()->with('status', 'Category saved.');
    }

    public function destroy(MedicineCategory $category)
    {
        $used = Medicine::where('category', $category->name)->count();
        if ($used) {
            $category->update(['is_active' => false]);

            return back()->with('status', "“{$category->name}” is used by {$used} ".\Illuminate\Support\Str::plural('medicine', $used).', so it was hidden instead of deleted.');
        }

        $category->delete();

        return back()->with('status', "Category “{$category->name}” deleted.");
    }
}
