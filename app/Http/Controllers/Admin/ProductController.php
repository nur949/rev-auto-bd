<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SaveProductRequest;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductImage;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;

class ProductController extends Controller
{
    public const LOW_STOCK = 5;

    private const MAX_OPTIONS = 20;

    /**
     * Storefront section flags with their admin labels.
     *
     * @var array<string, string>
     */
    public const FLAGS = [
        'is_hot_deal' => 'Hot deal',
        'is_flash_sale' => 'Flash sale',
        'is_new_arrival' => 'New arrival',
        'is_best_seller' => 'Best seller',
        'is_premium' => 'Premium',
        'is_wholesale' => 'Wholesale',
        'is_imported' => 'Imported',
        'is_made_in_bd' => 'Made in Bangladesh',
        'is_gift_idea' => 'Gift idea',
    ];

    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q'));
        $stock = in_array($request->query('stock'), ['low', 'out'], true) ? $request->query('stock') : null;
        $status = in_array($request->query('status'), ['active', 'inactive'], true) ? $request->query('status') : null;
        $categoryId = $request->integer('category') ?: null;
        $brandId = $request->integer('brand') ?: null;
        $like = '%'.addcslashes($search, '%_\\').'%';

        $products = Product::query()
            ->select(['id', 'category_id', 'brand_id', 'name', 'sku', 'image', 'regular_price', 'sale_price', 'stock', 'is_featured', 'is_active'])
            ->with(['category:id,name', 'brand:id,name'])
            ->when($search !== '', fn (Builder $query) => $query->where(fn (Builder $q) => $q->where('name', 'like', $like)->orWhere('sku', 'like', $like)))
            ->when($categoryId, fn (Builder $query) => $query->where('category_id', $categoryId))
            ->when($brandId, fn (Builder $query) => $query->where('brand_id', $brandId))
            ->when($stock === 'low', fn (Builder $query) => $query->where('stock', '<=', self::LOW_STOCK))
            ->when($stock === 'out', fn (Builder $query) => $query->where('stock', 0))
            ->when($status, fn (Builder $query) => $query->where('is_active', $status === 'active'))
            ->latest('id')
            ->paginate(25)
            ->withQueryString();

        return view('admin.products.index', [
            'products' => $products,
            'categories' => $this->categoryOptions(),
            'brands' => Brand::query()->orderBy('name')->get(['id', 'name']),
            'filters' => compact('search', 'stock', 'status', 'categoryId', 'brandId'),
        ]);
    }

    public function create(): View
    {
        return $this->form(new Product(['is_active' => true, 'stock' => 0]));
    }

    public function store(SaveProductRequest $request): RedirectResponse
    {
        $product = DB::transaction(function () use ($request) {
            $product = Product::create([
                ...$this->attributes($request),
                'image' => $this->upload($request->file('image')),
            ]);

            $this->syncGallery($request, $product);

            return $product;
        });

        return redirect()->route('admin.products.edit', $product)->with('success', 'Product added.');
    }

    public function edit(Product $product): View
    {
        return $this->form($product->load('images'));
    }

    public function update(SaveProductRequest $request, Product $product): RedirectResponse
    {
        $replaced = DB::transaction(function () use ($request, $product) {
            $attributes = $this->attributes($request, $product);
            $replaced = [];

            if ($request->hasFile('image')) {
                $replaced[] = $product->image;
                $attributes['image'] = $this->upload($request->file('image'));
            }

            $product->update($attributes);

            return [...$replaced, ...$this->syncGallery($request, $product)];
        });

        array_map($this->deleteFile(...), $replaced);

        return redirect()->route('admin.products.edit', $product)->with('success', 'Product saved.');
    }

    public function destroy(Product $product): RedirectResponse
    {
        $files = [$product->image, ...$product->images()->pluck('path')];

        DB::transaction(fn () => $product->delete());

        array_map($this->deleteFile(...), $files);

        return redirect()->route('admin.products.index')->with('success', "Deleted {$product->name}.");
    }

    public function destroyImage(Product $product, ProductImage $image): RedirectResponse
    {
        $image->delete();
        $this->deleteFile($image->path);

        return redirect()->route('admin.products.edit', $product)->with('success', 'Gallery image removed.');
    }

    private function form(Product $product): View
    {
        return view('admin.products.form', [
            'product' => $product,
            'categories' => $this->categoryOptions(),
            'brands' => Brand::query()->orderBy('sort_order')->orderBy('name')->get(['id', 'name']),
            'flags' => self::FLAGS,
            'maxGallery' => SaveProductRequest::MAX_GALLERY,
        ]);
    }

    /**
     * Categories in tree order, each with a depth for indented select options.
     *
     * @return list<array{id: int, name: string, depth: int}>
     */
    private function categoryOptions(): array
    {
        $byParent = Category::query()->orderBy('sort_order')->orderBy('name')->get(['id', 'parent_id', 'name'])->groupBy('parent_id');
        $options = [];

        $walk = function (string $parentId, int $depth) use (&$walk, &$options, $byParent) {
            foreach ($byParent->get($parentId, []) as $category) {
                $options[] = ['id' => $category->id, 'name' => $category->name, 'depth' => $depth];
                $walk((string) $category->id, $depth + 1);
            }
        };
        $walk('', 0);

        return $options;
    }

    /**
     * @return array<string, mixed>
     */
    private function attributes(SaveProductRequest $request, ?Product $product = null): array
    {
        $data = $request->safe()->except(['image', 'gallery', 'remove_images', 'colors', 'sizes']);
        $data['slug'] = ($data['slug'] ?? null) ?: ($product?->slug ?? Str::slug($data['name']).'-'.Str::lower(Str::random(4)));
        $data['colors'] = $this->options($request->safe()->input('colors'));
        $data['sizes'] = $this->options($request->safe()->input('sizes'));
        $data['is_active'] = $request->boolean('is_active');
        $data['is_featured'] = $request->boolean('is_featured');

        foreach (SaveProductRequest::FLAGS as $flag) {
            $data[$flag] = $request->boolean($flag);
        }

        return $data;
    }

    /**
     * "Black, Red, , Black" becomes ["Black", "Red"]. Empty input is stored as null.
     *
     * @return list<string>|null
     */
    private function options(?string $value): ?array
    {
        $items = collect(explode(',', (string) $value))
            ->map(fn (string $item) => trim($item))
            ->filter(fn (string $item) => $item !== '')
            ->unique()
            ->take(self::MAX_OPTIONS)
            ->values()
            ->all();

        return $items ?: null;
    }

    /**
     * Remove requested gallery images and append new uploads.
     *
     * @return list<string> paths of removed files, deleted from disk once the transaction commits
     */
    private function syncGallery(SaveProductRequest $request, Product $product): array
    {
        $removed = [];

        $product->images()
            ->whereIn('id', (array) $request->safe()->input('remove_images', []))
            ->get()
            ->each(function (ProductImage $image) use (&$removed) {
                $removed[] = $image->path;
                $image->delete();
            });

        $position = (int) $product->images()->max('sort_order');

        foreach ($request->file('gallery', []) as $file) {
            $product->images()->create(['path' => $this->upload($file), 'sort_order' => ++$position]);
        }

        return $removed;
    }

    private function upload(UploadedFile $file): string
    {
        return 'storage/'.$file->store('products', 'public');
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
