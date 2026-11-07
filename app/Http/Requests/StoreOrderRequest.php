<?php

namespace App\Http\Requests;

use App\Enums\ShippingZone;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreOrderRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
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
            'customer_name' => ['required', 'string', 'max:120'],
            'phone' => ['required', 'string', 'regex:/^(\+?88)?01[3-9]\d{8}$/'],
            'district' => ['required', 'string', Rule::in(ShippingZone::districts())],
            'address' => ['required', 'string', 'max:500'],
            'note' => ['nullable', 'string', 'max:500'],
            'email' => ['nullable', 'email', 'max:120'],
            'coupon_code' => ['nullable', 'string', 'max:40'],
            'landing' => ['nullable', 'string', 'max:160'],
            'items' => ['required', 'array', 'min:1', 'max:50'],
            'items.*.product_id' => ['required', 'integer', 'distinct', 'exists:products,id'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:20'],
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
            'phone.regex' => 'Please enter a valid Bangladeshi mobile number (01XXXXXXXXX).',
            'district.required' => 'Please choose your district.',
            'district.in' => 'Please choose your district from the list.',
            'items.*.product_id.exists' => 'Some products in your cart are no longer available.',
            'items.*.product_id.distinct' => 'The same product is in your cart twice.',
        ];
    }
}
