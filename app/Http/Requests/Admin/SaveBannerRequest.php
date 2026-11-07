<?php

namespace App\Http\Requests\Admin;

use App\Enums\BannerPlacement;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveBannerRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return (bool) $this->user()?->canSection('banners');
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $isNew = $this->route('banner') === null;
        $isHero = $this->input('placement', BannerPlacement::Hero->value) === BannerPlacement::Hero->value;

        return [
            'placement' => ['required', Rule::enum(BannerPlacement::class)],
            'category_id' => ['nullable', 'required_if:placement,'.BannerPlacement::Category->value, 'integer', 'exists:categories,id'],
            'title' => ['required', 'string', 'max:160'],
            'link' => ['nullable', 'string', 'max:255', 'regex:#^(/|https?://)#'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
            'is_active' => ['boolean'],
            'remove_mobile_image' => ['boolean'],
            'image' => [$isNew ? 'required' : 'nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096', $isHero ? 'dimensions:min_width=1200' : 'dimensions:min_width=600'],
            'mobile_image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048', 'dimensions:min_width=600'],
        ];
    }

    /**
     * Get custom messages for validator errors.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'category_id.required_if' => 'Pick the category this promo belongs to.',
            'link.regex' => 'The link must start with / or http(s)://.',
            'image.dimensions' => 'The image is too small. Slider images need 1200px width, category promos 600px.',
            'mobile_image.dimensions' => 'The mobile image must be at least 600px wide.',
        ];
    }
}
