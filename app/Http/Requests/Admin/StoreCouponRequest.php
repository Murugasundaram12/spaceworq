<?php

namespace App\Http\Requests\Admin;

use App\Models\Coupon;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreCouponRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $updates = [];

        if ($this->has('code') && $this->input('code') !== null) {
            $updates['code'] = strtoupper(trim((string) $this->input('code')));
        }

        $startsAt = $this->input('starts_at');
        if (is_string($startsAt) && preg_match('/^\d{4}-\d{2}-\d{2}$/', trim($startsAt)) === 1) {
            $updates['starts_at'] = trim($startsAt) . ' 00:00:00';
        }

        $expiresAt = $this->input('expires_at');
        if (is_string($expiresAt) && preg_match('/^\d{4}-\d{2}-\d{2}$/', trim($expiresAt)) === 1) {
            $updates['expires_at'] = trim($expiresAt) . ' 23:59:59';
        }

        if ($updates !== []) {
            $this->merge($updates);
        }
    }

    public function rules(): array
    {
        $couponId = $this->route('coupon')?->id;

        return [
            'code' => ['required', 'string', 'max:50', Rule::unique('coupons', 'code')->ignore($couponId)],
            'title' => ['required', 'string', 'max:140'],
            'discount_type' => ['required', 'string', 'in:' . Coupon::TYPE_PERCENTAGE . ',' . Coupon::TYPE_FIXED],
            'discount_value' => [
                'required',
                'numeric',
                'gt:0',
                'min:0.01',
                Rule::when($this->input('discount_type') === Coupon::TYPE_PERCENTAGE, ['max:100']),
            ],
            'max_discount_amount' => ['nullable', 'numeric', 'min:0'],
            'min_order_amount' => ['nullable', 'numeric', 'min:0'],
            'applicable_category_code' => ['nullable', 'string', 'max:50', Rule::exists('workspace_categories', 'code')],
            'usage_limit' => ['nullable', 'integer', 'min:1'],
            'per_user_limit' => ['nullable', 'integer', 'min:1'],
            'starts_at' => ['nullable', 'date'],
            'expires_at' => ['nullable', 'date', Rule::when($this->filled('starts_at'), ['after:starts_at'])],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'code.unique' => 'This coupon code is already in use (including archived coupons).',
            'discount_value.gt' => 'Discount value must be greater than 0.',
            'discount_value.max' => 'Percentage discount cannot exceed 100%.',
            'expires_at.after' => 'Expiry date must be after the start date.',
            'applicable_category_code.exists' => 'Selected workspace category does not exist.',
        ];
    }
}
