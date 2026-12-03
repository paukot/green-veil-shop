<?php

declare(strict_types=1);

namespace App\Http\Requests\Account;

use App\Models\CustomerAddress;
use App\Models\User;
use Illuminate\Validation\Validator;

class StoreCustomerAddressRequest extends CustomerAddressRequest
{
    public function authorize(): bool
    {
        return $this->user() instanceof User;
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $v): void {
            /** @var User|null $user */
            $user = $this->user();
            if ($user && ! $user->canAddAddress()) {
                $v->errors()->add(
                    'address_limit',
                    'You have reached the maximum limit of '.CustomerAddress::MAX_PER_USER.' saved shipping addresses.'
                );
            }
        });
    }
}
