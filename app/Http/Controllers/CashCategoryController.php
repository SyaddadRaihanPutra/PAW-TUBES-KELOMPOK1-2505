<?php

namespace App\Http\Controllers;

use App\Http\Requests\CashCategoryRequest;
use App\Models\CashCategory;
use Illuminate\Http\Request;

class CashCategoryController extends Controller
{
    public function index(Request $request)
    {
        $query = CashCategory::withCount('transactions')
            ->when($request->search, fn ($q, $s) => $q->where('name', 'like', "%{$s}%"))
            ->when($request->group, fn ($q, $g) => $q->where('group', $g));
        $categories = apply_sort($query, ['name' => 'name', 'group' => 'group'], 'group')->orderBy('name')
            ->paginate(20)->withQueryString();

        return view('cash-categories.index', compact('categories'));
    }

    public function create()
    {
        return $this->formResponse('cash-categories.form', ['category' => new CashCategory], 'Tambah kategori kas', 'Kategori kas');
    }

    public function store(CashCategoryRequest $request)
    {
        CashCategory::create($request->validated() + ['is_system' => false]);

        return $this->successResponse($request, route('cash-categories.index'), 'Kategori kas berhasil ditambahkan.');
    }

    public function edit(CashCategory $cashCategory)
    {
        abort_if($cashCategory->is_system, 403, 'Kategori sistem tidak dapat diubah.');

        return $this->formResponse('cash-categories.form', ['category' => $cashCategory], 'Ubah kategori kas', 'Kategori kas');
    }

    public function update(CashCategoryRequest $request, CashCategory $cashCategory)
    {
        abort_if($cashCategory->is_system, 403, 'Kategori sistem tidak dapat diubah.');
        $cashCategory->update($request->validated());

        return $this->successResponse($request, route('cash-categories.index'), 'Kategori kas berhasil diubah.');
    }

    public function destroy(CashCategory $cashCategory)
    {
        if ($cashCategory->is_system) {
            return back()->with('error', 'Kategori sistem tidak dapat dihapus.');
        }
        if ($cashCategory->transactions()->exists()) {
            return back()->with('error', "Kategori kas \"{$cashCategory->name}\" masih dipakai catatan kas sehingga tidak dapat dihapus.");
        }
        $cashCategory->delete();

        return redirect()->route('cash-categories.index')->with('success', 'Kategori kas berhasil dihapus.');
    }
}
