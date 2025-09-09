<?php

namespace App\Http\Controllers;

use App\Http\Requests\Category\StoreCategoryRequest;
use App\Models\Category;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Yajra\DataTables\Facades\DataTables;
use Illuminate\Support\Str;

class CategoryController extends Controller
{
    public function index()
    {
        return view('category.index');
    }

    public function getCategories(Request $request)
    {
    $query = Category::query()->select(['id','name','slug','icon','public_id','created_at']);

    return DataTables::of($query)
        // ini opsional: kolom helper icon; aman walau view belum memakainya
        ->addColumn('icon_url', function ($row) {
            if (!$row->icon) return null;
            if (Str::startsWith($row->icon, ['http://','https://'])) {
                return $row->icon;
            }
            return asset('storage/' . ltrim($row->icon, '/'));
        })
        // ini WAJIB supaya cocok dengan view kamu (kolom Actions)
        ->addColumn('action', function ($row) {
            $editUrl = route('category.edit', $row->id);
            $deleteUrl = route('category.destroy', $row->id);
            $csrf = csrf_field();
            $method = method_field('DELETE');
            return <<<HTML
                <a href="{$editUrl}" class="btn btn-sm btn-warning me-1">Edit</a>
                <form action="{$deleteUrl}" method="POST" style="display:inline-block" onsubmit="return confirm('Hapus kategori ini?')">
                    {$csrf}{$method}
                    <button type="submit" class="btn btn-sm btn-danger">Delete</button>
                </form>
            HTML;
        })
        ->rawColumns(['action']) // biar tombol HTML dirender, bukan jadi text
        ->make(true);
    }

    public function create()
    {
        return view('category.create');
    }

    public function store(StoreCategoryRequest $request)
    {
        $data = $request->only(['name','slug']);
        $data['public_id'] = null;

        if ($request->hasFile('icon')) {
            $path = $request->file('icon')->store('categories', 'public');
            $data['icon'] = $path;
        }

        Category::create($data);

        return redirect()->route('category.index')->with('status', 'Category created.');
    }

    public function update(Request $request, string $id)
    {
        $category = Category::findOrFail($id);

        $request->validate([
            'name' => ['required','string','max:255'],
            // 'slug' => ['nullable','string','max:255'],
            'icon' => ['nullable','image','mimes:jpg,jpeg,png,webp,svg','max:4096'],
        ]);

        $category->name = $request->name;
        $category->slug = $request->slug ?: Str::slug($request->name);

        if ($request->hasFile('icon')) {
            if ($category->icon && !Str::startsWith($category->icon, ['http://','https://'])) {
                Storage::disk('public')->delete($category->icon);
            }
            $path = $request->file('icon')->store('categories', 'public');
            $category->icon = $path;
        }

        $category->save();

        return redirect()->route('category.index')->with('success', 'Category updated.');
    }

    public function destroy(string $id)
    {
        $category = Category::findOrFail($id);
        if ($category->icon && !Str::startsWith($category->icon, ['http://','https://'])) {
            Storage::disk('public')->delete($category->icon);
        }
        $category->delete();

        return back()->with('status', 'Category deleted.');
    }

    public function edit(string $id)
{
    $category = Category::findOrFail($id);

    // Siapkan URL icon di controller (hindari pakai Str di Blade)
    $iconUrl = null;
    if ($category->icon) {
        $iconUrl = Str::startsWith($category->icon, ['http://','https://'])
            ? $category->icon
            : asset('storage/' . ltrim($category->icon, '/'));
    }

    return view('category.edit', [
        'category' => $category,
        'iconUrl'  => $iconUrl,
    ]);
}

}
