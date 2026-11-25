<?php

namespace App\Http\Controllers;

use App\Http\Requests\CategoryRequest;
use App\Models\Category;
use Illuminate\Http\Request;

class CategoryController extends Controller
{
    public function index(Request $request)
    {
        $query = Category::withCount('products')
            ->when($request->search, fn ($q, $s) => $q->where('name', 'like', "%{$s}%"));
        $categories = apply_sort($query, ['name' => 'name', 'products' => 'products_count'], 'name')
            ->paginate(15)->withQueryString();

        return view('categories.index', compact('categories'));
    }

    public function create()
    {
        return $this->formResponse('categories.form', ['category' => new Category], 'Tambah kategori', 'Kategori produk');
    }

    public function store(CategoryRequest $request)
    {
        Category::create($request->validated());

        return $this->successResponse($request, route('categories.index'), 'Kategori berhasil ditambahkan.');
    }

    public function edit(Category $category)
    {
        return $this->formResponse('categories.form', compact('category'), 'Ubah kategori', 'Kategori produk');
    }

    public function update(CategoryRequest $request, Category $category)
    {
        $category->update($request->validated());

        return $this->successResponse($request, route('categories.index'), 'Kategori berhasil diubah.');
    }

    public function destroy(Category $category)
    {
        if ($category->isUsed()) {
            return back()->with('error', "Kategori \"{$category->name}\" masih dipakai produk sehingga tidak dapat dihapus.");
        }
        $category->delete();

        return redirect()->route('categories.index')->with('success', 'Kategori berhasil dihapus.');
    }
}
