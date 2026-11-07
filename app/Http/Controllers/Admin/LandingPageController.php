<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SaveLandingPageRequest;
use App\Models\LandingPage;
use App\Models\Product;
use App\Support\HtmlSanitizer;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Str;
use Illuminate\View\View;

class LandingPageController extends Controller
{
    public function index(): View
    {
        $pages = LandingPage::with('product:id,name,regular_price,sale_price')
            ->latest()
            ->paginate(20, ['id', 'type', 'product_id', 'title', 'slug', 'offer_price', 'goal_amount', 'raised_amount', 'is_active', 'views', 'created_at']);

        return view('admin.landing.index', ['pages' => $pages]);
    }

    public function create(): View
    {
        return view('admin.landing.form', [
            'page' => new LandingPage(['type' => LandingPage::TYPE_PRODUCT, 'is_active' => true]),
            'products' => $this->products(),
        ]);
    }

    public function store(SaveLandingPageRequest $request): RedirectResponse
    {
        $data = $this->attributes($request);
        $data['slug'] = $this->uniqueSlug($data['title']);

        $page = LandingPage::create($data);

        return redirect()->route('admin.landing.index')->with('success', "Landing page created at /lp/{$page->slug}.");
    }

    public function edit(LandingPage $landing): View
    {
        return view('admin.landing.form', ['page' => $landing, 'products' => $this->products()]);
    }

    public function update(SaveLandingPageRequest $request, LandingPage $landing): RedirectResponse
    {
        $landing->update($this->attributes($request));

        return redirect()->route('admin.landing.index')->with('success', "Landing page {$landing->title} updated.");
    }

    public function destroy(LandingPage $landing): RedirectResponse
    {
        $landing->delete();

        return redirect()->route('admin.landing.index')->with('success', "Landing page {$landing->title} deleted.");
    }

    /**
     * @return array<string, mixed>
     */
    private function attributes(SaveLandingPageRequest $request): array
    {
        $data = $request->validated();
        $donation = $data['type'] === LandingPage::TYPE_DONATION;

        return [
            'type' => $data['type'],
            'product_id' => $data['product_id'] ?? null,
            'title' => $data['title'],
            'headline' => $data['headline'],
            'sub_headline' => $data['sub_headline'] ?? null,
            'video_url' => $data['video_url'] ?? null,
            'content' => HtmlSanitizer::clean($data['content'] ?? null),
            'features' => isset($data['features']) ? trim($data['features']) : null,
            'offer_price' => $donation ? null : ($data['offer_price'] ?? null),
            'cta_text' => $data['cta_text'] ?? null,
            'goal_amount' => $donation ? ($data['goal_amount'] ?? null) : null,
            'raised_amount' => $donation ? ($data['raised_amount'] ?? 0) : 0,
            'preset_amounts' => $donation ? $this->presetAmounts($data['preset_amounts'] ?? null) : null,
            'donor_count' => $donation ? ($data['donor_count'] ?? 0) : 0,
            'is_active' => $request->boolean('is_active'),
        ];
    }

    private function presetAmounts(?string $value): ?string
    {
        $amounts = array_filter(array_map('intval', preg_split('/[\s,]+/', (string) $value)));

        return $amounts ? implode(',', array_unique($amounts)) : null;
    }

    private function uniqueSlug(string $title): string
    {
        $base = Str::slug(Str::ascii($title)) ?: 'offer';
        $slug = $base;

        for ($n = 2; LandingPage::where('slug', $slug)->exists(); $n++) {
            $slug = $base.'-'.$n;
        }

        return $slug;
    }

    /**
     * @return Collection<int, Product>
     */
    private function products(): Collection
    {
        return Product::orderBy('name')->get(['id', 'name', 'regular_price', 'sale_price']);
    }
}
