<?php

declare(strict_types=1);

namespace App\Policies;

class BrandPolicy extends AdminResourcePolicy
{
    protected string $permission = 'brand';

    protected string $category = 'shop';
}
