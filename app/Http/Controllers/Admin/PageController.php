<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SavePageRequest;
use App\Models\Page;
use App\Support\HtmlSanitizer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Str;
use Illuminate\View\View;

class PageController extends Controller
{
    public function index(): View
    {
        $pages = Page::orderBy('title')->paginate(25, ['id', 'title', 'slug', 'show_in_footer', 'is_active', 'updated_at']);

        return view('admin.pages.index', ['pages' => $pages]);
    }

    public function create(): View
    {
        return view('admin.pages.form', ['page' => new Page(['show_in_footer' => true, 'is_active' => true])]);
    }

    public function store(SavePageRequest $request): RedirectResponse
    {
        $page = Page::create($this->attributes($request));

        return redirect()->route('admin.pages.index')->with('success', "Page {$page->title} created.");
    }

    public function edit(Page $page): View
    {
        return view('admin.pages.form', ['page' => $page]);
    }

    public function update(SavePageRequest $request, Page $page): RedirectResponse
    {
        $page->update($this->attributes($request, $page));

        return redirect()->route('admin.pages.index')->with('success', "Page {$page->title} updated.");
    }

    public function destroy(Page $page): RedirectResponse
    {
        $page->delete();

        return redirect()->route('admin.pages.index')->with('success', "Page {$page->title} deleted.");
    }

    /**
     * @return array<string, mixed>
     */
    private function attributes(SavePageRequest $request, ?Page $page = null): array
    {
        $data = $request->validated();

        return [
            'title' => $data['title'],
            'slug' => ($data['slug'] ?? null) ?: ($page?->slug ?? $this->uniqueSlug($data['title'])),
            'content' => HtmlSanitizer::clean($data['content'] ?? null),
            'show_in_footer' => $request->boolean('show_in_footer'),
            'is_active' => $request->boolean('is_active'),
        ];
    }

    private function uniqueSlug(string $title): string
    {
        $base = Str::slug(Str::ascii($title)) ?: 'page';
        $slug = $base;

        for ($n = 2; Page::where('slug', $slug)->exists(); $n++) {
            $slug = $base.'-'.$n;
        }

        return $slug;
    }
}
