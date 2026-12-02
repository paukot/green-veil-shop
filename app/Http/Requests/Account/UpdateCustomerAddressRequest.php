<?php

declare(strict_types=1);

namespace App\Http\Requests\Account;

use App\Models\CustomerAddress;

class UpdateCustomerAddressRequest extends CustomerAddressRequest
{
    public function authorize(): bool
    {
        $address = $this->route('address');

        return $address instanceof CustomerAddress
            && $this->user()?->can('update', $address) === true;
    }
}
