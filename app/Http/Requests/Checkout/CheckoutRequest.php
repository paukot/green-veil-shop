<?php

declare(strict_types=1);

namespace App\Http\Requests\Checkout;

use App\Actions\Checkout\CheckoutData;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CheckoutRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $shipping = $this->input('shipping_address');
        if (is_array($shipping) && isset($shipping['country']) && is_string($shipping['country'])) {
            $shipping['country'] = strtoupper(trim($shipping['country']));
            $this->merge(['shipping_address' => $shipping]);
        }

        $billing = $this->input('billing_address');
        if (is_array($billing) && isset($billing['country']) && is_string($billing['country'])) {
            $billing['country'] = strtoupper(trim($billing['country']));
            $this->merge(['billing_address' => $billing]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'customer_name' => ['required', 'string', 'max:255'],
            'customer_email' => ['required', 'string', 'email', 'max:255'],
            'customer_phone' => ['nullable', 'string', 'max:50'],
            'delivery_option_id' => ['required', 'integer', 'exists:delivery_options,id'],
            'payment_option_id' => ['required', 'integer', 'exists:payment_options,id'],
            'shipping_address' => ['required', 'array'],
            'shipping_address.line1' => ['required', 'string', 'max:255'],
            'shipping_address.line2' => ['nullable', 'string', 'max:255'],
            'shipping_address.city' => ['required', 'string', 'max:100'],
            'shipping_address.postal_code' => ['required', 'string', 'max:20'],
            'shipping_address.country' => [
                'required',
                'string',
                'size:2',
                Rule::exists('countries', 'code')
                    ->where('is_active', true)
                    ->where('is_shipping_available', true)
                    ->whereNull('deleted_at'),
            ],
            'billing_same_as_shipping' => ['boolean'],
            'billing_address' => ['nullable', 'array'],
            'billing_address.line1' => ['required_if:billing_same_as_shipping,false', 'nullable', 'string', 'max:255'],
            'billing_address.line2' => ['nullable', 'string', 'max:255'],
            'billing_address.city' => ['required_if:billing_same_as_shipping,false', 'nullable', 'string', 'max:100'],
            'billing_address.postal_code' => ['required_if:billing_same_as_shipping,false', 'nullable', 'string', 'max:20'],
            'billing_address.country' => [
                'required_if:billing_same_as_shipping,false',
                'nullable',
                'string',
                'size:2',
                Rule::exists('countries', 'code')
                    ->where('is_active', true)
                    ->whereNull('deleted_at'),
            ],
            'notes' => ['nullable', 'string', 'max:1000'],
            'selected_address_id' => [
                'nullable',
                'integer',
                Rule::exists('customer_addresses', 'id')
                    ->where('user_id', $this->user() instanceof User ? $this->user()->id : 0),
            ],
            'save_address_to_profile' => ['nullable', 'boolean'],
            'address_label' => ['nullable', 'string', 'max:50'],
        ];
    }

    /**
     * Field names as the checkout form labels them, so messages read "The address line 1
     * field is required." rather than naming the nested input.
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        $address = [
            'line1' => 'address line 1',
            'line2' => 'apartment, suite or unit',
            'city' => 'city',
            'postal_code' => 'postal code',
            'country' => 'country',
        ];

        return [
            'customer_name' => 'full name',
            'customer_email' => 'email',
            'customer_phone' => 'phone',
            'delivery_option_id' => 'delivery method',
            'payment_option_id' => 'payment method',
            ...collect($address)->mapWithKeys(fn (string $label, string $field): array => ["shipping_address.{$field}" => $label])->all(),
            ...collect($address)->mapWithKeys(fn (string $label, string $field): array => ["billing_address.{$field}" => "billing {$label}"])->all(),
        ];
    }

    public function toCheckoutData(): CheckoutData
    {
        /** @var array<string, string|null> $shipping */
        $shipping = $this->validated('shipping_address');
        $billing = $this->boolean('billing_same_as_shipping', true)
            ? $shipping
            : ($this->validated('billing_address') ?? $shipping);

        $user = $this->user();

        return new CheckoutData(
            customerName: (string) $this->validated('customer_name'),
            customerEmail: strtolower(trim((string) $this->validated('customer_email'))),
            customerPhone: $this->validated('customer_phone'),
            deliveryOptionId: (int) $this->validated('delivery_option_id'),
            paymentOptionId: (int) $this->validated('payment_option_id'),
            shippingAddress: $shipping,
            billingAddress: $billing,
            notes: $this->validated('notes'),
            user: $user instanceof User ? $user : null,
            saveAddressToProfile: ! $this->filled('selected_address_id') && $this->boolean('save_address_to_profile'),
            addressLabel: $this->filled('address_label') ? (string) $this->validated('address_label') : null,
        );
    }
}
