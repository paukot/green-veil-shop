<?php

declare(strict_types=1);

namespace App\Policies;

class ProductPolicy extends AdminResourcePolicy
{
    protected string $permission = 'product';

    protected string $category = 'shop';
}
