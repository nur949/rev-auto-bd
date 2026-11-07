<?php

namespace App\Http\Requests\Admin;

use App\Models\Coupon;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class SaveCouponRequest extends FormRequest
{
    /**
     * Section access is checked by AdminAccess.
     */
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('code'))) {
            $this->merge(['code' => Str::upper(trim($this->input('code')))]);
        }
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $percent = $this->input('type') === Coupon::TYPE_PERCENT;

        return [
            'code' => ['required', 'string', 'alpha_dash', 'max:40', Rule::unique('coupons')->ignore($this->route('coupon')?->id)],
            'type' => ['required', Rule::in([Coupon::TYPE_FIXED, Coupon::TYPE_PERCENT])],
            'value' => ['required', 'integer', 'min:1', $percent ? 'max:100' : 'max:1000000'],
            'min_order' => ['nullable', 'integer', 'min:0', 'max:10000000'],
            'expires_at' => ['nullable', 'date_format:Y-m-d'],
            'is_active' => ['boolean'],
        ];
    }
}
