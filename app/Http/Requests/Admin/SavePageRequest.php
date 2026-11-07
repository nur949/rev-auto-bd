<?php

namespace App\Http\Requests\Admin;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SavePageRequest extends FormRequest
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
            'title' => ['required', 'string', 'max:150'],
            'slug' => ['nullable', 'string', 'alpha_dash', 'max:160', Rule::unique('pages')->ignore($this->route('page')?->id)],
            'content' => ['nullable', 'string', 'max:200000'],
            'show_in_footer' => ['boolean'],
            'is_active' => ['boolean'],
        ];
    }
}
