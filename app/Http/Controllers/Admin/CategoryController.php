<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CategoryController extends Controller
{
    public function index(): View
    {
        return view('admin.categories.index', [
            'categories' => Category::withCount('tickets')->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100', 'unique:categories,name'],
            'description' => ['nullable', 'string', 'max:255'],
        ], [], ['name' => 'nama kategori', 'description' => 'keterangan']);

        Category::create($data);

        return back()->with('success', "Kategori {$data['name']} ditambahkan.");
    }

    public function update(Request $request, Category $category): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100', Rule::unique('categories', 'name')->ignore($category)],
            'description' => ['nullable', 'string', 'max:255'],
            'is_active' => ['boolean'],
        ], [], ['name' => 'nama kategori', 'description' => 'keterangan']);

        $category->update([...$data, 'is_active' => $request->boolean('is_active')]);

        return back()->with('success', "Kategori {$category->name} diperbarui.");
    }
}
