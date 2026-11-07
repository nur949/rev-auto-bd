<?php

namespace App\Http\Controllers\Admin;

use App\Enums\BannerPlacement;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SaveBannerRequest;
use App\Models\Banner;
use App\Models\Category;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;

class BannerController extends Controller
{
    private const UPLOADS = ['image', 'mobile_image'];

    public function index(): View
    {
        $banners = Banner::query()
            ->with('category:id,name')
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get()
            ->groupBy(fn (Banner $banner) => $banner->placement->value);

        return view('admin.banners.index', ['banners' => $banners]);
    }

    public function create(Request $request): View
    {
        $placement = BannerPlacement::tryFrom((string) $request->query('placement')) ?? BannerPlacement::Hero;

        return $this->form(new Banner(['placement' => $placement, 'is_active' => true, 'sort_order' => 0]));
    }

    public function store(SaveBannerRequest $request): RedirectResponse
    {
        DB::transaction(fn () => Banner::create($this->attributes($request)));

        return redirect()->route('admin.banners.index')->with('success', 'Banner added.');
    }

    public function edit(Banner $banner): View
    {
        return $this->form($banner);
    }

    public function update(SaveBannerRequest $request, Banner $banner): RedirectResponse
    {
        $attributes = $this->attributes($request);
        $replaced = array_map(fn (string $field) => $banner->{$field}, array_keys(array_intersect_key($attributes, array_flip(self::UPLOADS))));

        if ($request->boolean('remove_mobile_image') && ! isset($attributes['mobile_image'])) {
            $replaced[] = $banner->mobile_image;
            $attributes['mobile_image'] = null;
        }

        DB::transaction(fn () => $banner->update($attributes));

        array_map($this->deleteFile(...), $replaced);

        return redirect()->route('admin.banners.index')->with('success', 'Banner saved.');
    }

    public function destroy(Banner $banner): RedirectResponse
    {
        DB::transaction(fn () => $banner->delete());

        $this->deleteFile($banner->image);
        $this->deleteFile($banner->mobile_image);

        return redirect()->route('admin.banners.index')->with('success', 'Banner deleted.');
    }

    private function form(Banner $banner): View
    {
        return view('admin.banners.form', [
            'banner' => $banner,
            'categories' => Category::query()->orderBy('sort_order')->orderBy('name')->get(['id', 'parent_id', 'name']),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function attributes(SaveBannerRequest $request): array
    {
        $data = $request->safe()->except([...self::UPLOADS, 'remove_mobile_image']);
        $data['sort_order'] = $data['sort_order'] ?? 0;
        $data['is_active'] = $request->boolean('is_active');

        if ($data['placement'] === BannerPlacement::Hero->value) {
            $data['category_id'] = null;
        }

        foreach (self::UPLOADS as $field) {
            if ($request->hasFile($field)) {
                $data[$field] = 'storage/'.$request->file($field)->store('banners', 'public');
            }
        }

        return $data;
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
