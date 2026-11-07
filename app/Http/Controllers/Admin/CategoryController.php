<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SaveCategoryRequest;
use App\Models\Category;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;

class CategoryController extends Controller
{
    private const UPLOADS = ['image', 'banner'];

    public function index(): View
    {
        $categories = Category::query()
            ->select(['id', 'parent_id', 'name', 'slug', 'image', 'icon', 'sort_order', 'is_featured', 'is_active'])
            ->withCount('products')
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        return view('admin.categories.index', ['categories' => $this->tree($categories)]);
    }

    public function create(): View
    {
        return $this->form(new Category(['is_active' => true, 'sort_order' => 0]));
    }

    public function store(SaveCategoryRequest $request): RedirectResponse
    {
        DB::transaction(fn () => Category::create($this->attributes($request)));

        return redirect()->route('admin.categories.index')->with('success', 'Category added.');
    }

    public function edit(Category $category): View
    {
        return $this->form($category);
    }

    public function update(SaveCategoryRequest $request, Category $category): RedirectResponse
    {
        $attributes = $this->attributes($request, $category);
        $replaced = array_map(fn (string $field) => $category->{$field}, array_keys(array_intersect_key($attributes, array_flip(self::UPLOADS))));

        if ($request->boolean('remove_banner') && ! isset($attributes['banner'])) {
            $replaced[] = $category->banner;
            $attributes['banner'] = null;
        }

        DB::transaction(fn () => $category->update($attributes));

        array_map($this->deleteFile(...), $replaced);

        return redirect()->route('admin.categories.index')->with('success', "Saved {$category->name}.");
    }

    public function destroy(Category $category): RedirectResponse
    {
        if ($category->products()->exists()) {
            return back()->with('error', "{$category->name} still has products. Move them to another category first.");
        }

        if ($category->children()->exists()) {
            return back()->with('error', "{$category->name} has sub categories. Move or delete them first.");
        }

        DB::transaction(fn () => $category->delete());

        $this->deleteFile($category->image);
        $this->deleteFile($category->banner);

        return redirect()->route('admin.categories.index')->with('success', "Deleted {$category->name}.");
    }

    private function form(Category $category): View
    {
        $exclude = $category->exists ? $category->descendantIds() : [];

        $parents = Category::query()
            ->whereNotIn('id', $exclude)
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get(['id', 'parent_id', 'name']);

        return view('admin.categories.form', [
            'category' => $category,
            'parents' => $this->tree($parents),
        ]);
    }

    /**
     * Flatten categories into tree order and tag each with its depth for indenting.
     *
     * @param  Collection<int, Category>  $categories
     * @return Collection<int, Category>
     */
    private function tree(Collection $categories): Collection
    {
        $byParent = $categories->groupBy('parent_id');
        $known = $categories->pluck('id')->flip();
        $ordered = collect();

        $walk = function (string $parentId, int $depth) use (&$walk, $byParent, $ordered) {
            foreach ($byParent->get($parentId, []) as $category) {
                $category->setAttribute('depth', $depth);
                $ordered->push($category);
                $walk((string) $category->id, $depth + 1);
            }
        };

        // Roots, plus children whose parent was filtered out of the list, start at depth 0.
        $categories
            ->filter(fn (Category $category) => $category->parent_id === null || ! $known->has($category->parent_id))
            ->each(function (Category $category) use ($walk, $ordered) {
                $category->setAttribute('depth', 0);
                $ordered->push($category);
                $walk((string) $category->id, 1);
            });

        return $ordered;
    }

    /**
     * @return array<string, mixed>
     */
    private function attributes(SaveCategoryRequest $request, ?Category $category = null): array
    {
        $data = $request->safe()->except([...self::UPLOADS, 'remove_banner']);
        $data['slug'] = ($data['slug'] ?? null) ?: ($category?->slug ?? $this->uniqueSlug($data['name']));
        $data['sort_order'] = $data['sort_order'] ?? 0;
        $data['is_active'] = $request->boolean('is_active');
        $data['is_featured'] = $request->boolean('is_featured');

        foreach (self::UPLOADS as $field) {
            if ($request->hasFile($field)) {
                $data[$field] = 'storage/'.$request->file($field)->store('categories', 'public');
            }
        }

        return $data;
    }

    private function uniqueSlug(string $name): string
    {
        $slug = Str::slug($name) ?: 'category';

        return Category::query()->where('slug', $slug)->exists() ? $slug.'-'.Str::lower(Str::random(4)) : $slug;
    }

    /**
     * Seeded images under public/images are never deleted.
     */
    private function deleteFile(?string $path): void
    {
        if ($path && str_starts_with($path, 'storage/') && ! str_contains($path, '..')) {
            Storage::disk('public')->delete(Str::after($path, 'storage/'));
        }
    }
}
