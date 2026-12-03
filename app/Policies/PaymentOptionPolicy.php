<?php

declare(strict_types=1);

namespace App\Policies;

class PaymentOptionPolicy extends AdminResourcePolicy
{
    protected string $permission = 'payment_option';

    protected string $category = 'settings';
}
