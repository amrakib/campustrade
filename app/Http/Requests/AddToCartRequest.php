<?php

namespace App\Http\Requests;

use App\Services\CartService;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

/** F6: which listing to add. Whether it may be added is CartService's decision. */
class AddToCartRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'listing_id' => ['required', 'integer', 'exists:listings,id'],
        ];
    }

    public function messages(): array
    {
        return [
            'listing_id.exists' => 'That listing no longer exists.',
        ];
    }

    /** In-place requests get a 422 fragment with the message, never a redirect to a full page. */
    protected function failedValidation(Validator $validator): void
    {
        if ($this->header('X-Fragment') === 'cart') {
            throw new HttpResponseException(response()->view('cart.partials.refused', [
                'message' => $validator->errors()->first(),
                'cartCount' => app(CartService::class)->count($this->user()),
            ], 422));
        }

        parent::failedValidation($validator);
    }
}
