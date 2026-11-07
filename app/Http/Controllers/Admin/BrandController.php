<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SaveBrandRequest;
use App\Models\Brand;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;

class BrandController extends Controller
{
    public function index(): View
    {
        $brands = Brand::query()
            ->select(['id', 'name', 'slug', 'logo', 'sort_order', 'is_active'])
            ->withCount('products')
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        return view('admin.brands.index', ['brands' => $brands]);
    }

    public function create(): View
    {
        return view('admin.brands.form', ['brand' => new Brand(['is_active' => true, 'sort_order' => 0])]);
    }

    public function store(SaveBrandRequest $request): RedirectResponse
    {
        DB::transaction(fn () => Brand::create($this->attributes($request)));

        return redirect()->route('admin.brands.index')->with('success', 'Brand added.');
    }

    public function edit(Brand $brand): View
    {
        return view('admin.brands.form', ['brand' => $brand]);
    }

    public function update(SaveBrandRequest $request, Brand $brand): RedirectResponse
    {
        $attributes = $this->attributes($request, $brand);
        $oldLogo = isset($attributes['logo']) ? $brand->logo : null;

        DB::transaction(fn () => $brand->update($attributes));

        $this->deleteFile($oldLogo);

        return redirect()->route('admin.brands.index')->with('success', "Saved {$brand->name}.");
    }

    public function destroy(Brand $brand): RedirectResponse
    {
        DB::transaction(fn () => $brand->delete());

        $this->deleteFile($brand->logo);

        return redirect()->route('admin.brands.index')->with('success', "Deleted {$brand->name}. Its products are kept without a brand.");
    }

    /**
     * @return array<string, mixed>
     */
    private function attributes(SaveBrandRequest $request, ?Brand $brand = null): array
    {
        $data = $request->safe()->except('logo');
        $data['slug'] = ($data['slug'] ?? null) ?: ($brand?->slug ?? $this->uniqueSlug($data['name']));
        $data['sort_order'] = $data['sort_order'] ?? 0;
        $data['is_active'] = $request->boolean('is_active');

        if ($request->hasFile('logo')) {
            $data['logo'] = 'storage/'.$request->file('logo')->store('brands', 'public');
        }

        return $data;
    }

    private function uniqueSlug(string $name): string
    {
        $slug = Str::slug($name) ?: 'brand';

        return Brand::query()->where('slug', $slug)->exists() ? $slug.'-'.Str::lower(Str::random(4)) : $slug;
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
