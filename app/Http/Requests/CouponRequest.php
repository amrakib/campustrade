<?php

namespace App\Http\Requests;

use App\Enums\DiscountType;
use App\Models\Coupon;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** F15: the admin's create / edit coupon form. Clear field-level messages (SRS NFR-4). */
class CouponRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->isAdmin();
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'code' => strtoupper(trim((string) $this->input('code'))),
            'min_order_amount' => $this->filled('min_order_amount') ? $this->input('min_order_amount') : 0,
            'is_active' => $this->boolean('is_active'),
        ]);
    }

    public function rules(): array
    {
        /** @var Coupon|null $coupon */
        $coupon = $this->route('coupon');
        $percent = $this->input('discount_type') === 'percent';

        return [
            'code' => ['required', 'string', 'regex:/^[A-Z0-9_-]{3,30}$/', Rule::unique('coupons', 'code')->ignore($coupon?->id)],
            'discount_type' => ['required', Rule::in(array_column(DiscountType::cases(), 'value'))],
            'discount_value' => ['required', 'numeric', $percent ? 'between:1,100' : 'between:1,100000'],
            'max_discount' => ['nullable', 'numeric', 'min:1', 'max:100000'],
            'min_order_amount' => ['required', 'numeric', 'min:0', 'max:1000000'],
            'starts_at' => ['required', 'date'],
            'ends_at' => ['required', 'date', 'after:starts_at'],
            // A limit can never be set below the uses already counted.
            'usage_limit' => ['nullable', 'integer', 'min:'.max(1, (int) $coupon?->used_count)],
            'is_active' => ['boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'code.regex' => 'Use 3 to 30 letters, numbers, hyphens or underscores, with no spaces.',
            'code.unique' => 'There is already a coupon with this code.',
            'discount_value.between' => $this->input('discount_type') === 'percent'
                ? 'A percentage must be between 1 and 100.'
                : 'A fixed discount must be between Tk 1 and Tk 100,000.',
            'ends_at.after' => 'The end must be after the start.',
            'usage_limit.min' => 'The limit cannot be lower than the uses so far.',
        ];
    }
}
