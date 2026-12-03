<?php

declare(strict_types=1);

namespace App\Policies;

class DeliveryOptionPolicy extends AdminResourcePolicy
{
    protected string $permission = 'delivery_option';

    protected string $category = 'settings';
}
