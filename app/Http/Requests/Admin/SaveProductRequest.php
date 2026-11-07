<?php

namespace App\Http\Requests\Admin;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class SaveProductRequest extends FormRequest
{
    public const MAX_GALLERY = 8;

    /**
     * Merchandising flags that place a product in storefront sections.
     *
     * @var list<string>
     */
    public const FLAGS = [
        'is_hot_deal', 'is_flash_sale', 'is_new_arrival', 'is_best_seller', 'is_premium',
        'is_wholesale', 'is_imported', 'is_made_in_bd', 'is_gift_idea',
    ];

    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return (bool) $this->user()?->canSection('products');
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $productId = $this->route('product')?->id;

        return [
            'name' => ['required', 'string', 'max:255'],
            'subtitle' => ['nullable', 'string', 'max:255'],
            'badge' => ['nullable', 'string', 'max:30'],
            'slug' => ['nullable', 'string', 'max:255', 'alpha_dash', Rule::unique('products')->ignore($productId)],
            'sku' => ['required', 'string', 'max:60', Rule::unique('products')->ignore($productId)],
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'brand_id' => ['nullable', 'integer', 'exists:brands,id'],
            'regular_price' => ['required', 'integer', 'min:1'],
            'sale_price' => ['nullable', 'integer', 'min:1', 'lt:regular_price'],
            'stock' => ['required', 'integer', 'min:0'],
            'short_description' => ['nullable', 'string'],
            'description' => ['nullable', 'string'],
            'video_url' => ['nullable', 'url:http,https', 'max:500'],
            'colors' => ['nullable', 'string', 'max:500'],
            'sizes' => ['nullable', 'string', 'max:500'],
            'is_featured' => ['boolean'],
            'is_active' => ['boolean'],
            ...array_fill_keys(self::FLAGS, ['boolean']),
            'image' => [$productId ? 'nullable' : 'required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'gallery' => ['nullable', 'array', 'max:'.self::MAX_GALLERY],
            'gallery.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'remove_images' => ['nullable', 'array'],
            'remove_images.*' => ['integer'],
        ];
    }

    /**
     * The gallery limit counts the images already saved, minus the ones being removed.
     *
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator) {
                $product = $this->route('product');
                $kept = $product
                    ? $product->images()->whereNotIn('id', (array) $this->input('remove_images', []))->count()
                    : 0;

                if ($kept + count($this->file('gallery', [])) > self::MAX_GALLERY) {
                    $validator->errors()->add('gallery', 'A product can have up to '.self::MAX_GALLERY.' gallery images. Remove some first.');
                }
            },
        ];
    }
}
