<?php

namespace App\Http\Requests\Admin;

use App\Models\LandingPage;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveLandingPageRequest extends FormRequest
{
    /**
     * Section access is checked by AdminAccess.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'type' => ['required', Rule::in([LandingPage::TYPE_PRODUCT, LandingPage::TYPE_DONATION])],
            'product_id' => ['nullable', 'required_if:type,'.LandingPage::TYPE_PRODUCT, 'integer', 'exists:products,id'],
            'title' => ['required', 'string', 'max:150'],
            'headline' => ['required', 'string', 'max:255'],
            'sub_headline' => ['nullable', 'string', 'max:255'],
            'video_url' => ['nullable', 'url:https', 'max:500', 'regex:#^https://(www\.)?(youtube\.com|youtube-nocookie\.com|youtu\.be)/#i'],
            'content' => ['nullable', 'string', 'max:200000'],
            'features' => ['nullable', 'string', 'max:3000'],
            'offer_price' => ['nullable', 'integer', 'min:0', 'max:10000000'],
            'cta_text' => ['nullable', 'string', 'max:60'],
            'goal_amount' => ['nullable', 'integer', 'min:0', 'max:1000000000'],
            'raised_amount' => ['nullable', 'integer', 'min:0', 'max:1000000000'],
            'preset_amounts' => ['nullable', 'string', 'max:120', 'regex:/^[0-9,\s]*$/'],
            'donor_count' => ['nullable', 'integer', 'min:0', 'max:10000000'],
            'is_active' => ['boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'product_id.required_if' => 'Pick the product this page sells.',
            'video_url.regex' => 'Use a YouTube link.',
        ];
    }
}
