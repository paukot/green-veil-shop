<?php

declare(strict_types=1);

namespace App\Http\Requests\Cart;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class SyncCartRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'items' => ['present', 'array'],
            'items.*.variant_id' => ['required', 'integer', 'min:1'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:999'],
        ];
    }

    /**
     * Unknown or deleted variant IDs are not a validation error: the sync drops them and tells
     * the shopper, since a bag kept in local storage can outlive the catalogue it came from.
     *
     * @return array<int, array{variant_id: int, quantity: int}>
     */
    public function cartItems(): array
    {
        /** @var array<int, array{variant_id: int, quantity: int}> $items */
        $items = $this->validated('items', []);

        return $items;
    }
}
