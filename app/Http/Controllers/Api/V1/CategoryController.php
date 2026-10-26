<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\CategoryResource;
use App\Models\Category;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class CategoryController extends Controller
{
    /**
     * Category tree for menus and the home page.
     */
    public function index(): AnonymousResourceCollection
    {
        $categories = Category::roots()
            ->where('is_active', true)
            ->with(['children' => fn ($query) => $query->where('is_active', true)])
            ->get();

        return CategoryResource::collection($categories);
    }

    /**
     * Single category with its parent and children.
     */
    public function show(Category $category): CategoryResource
    {
        abort_unless($category->is_active, 404);

        return new CategoryResource($category->load([
            'parent',
            'children' => fn ($query) => $query->where('is_active', true),
        ]));
    }
}
