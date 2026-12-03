<?php

declare(strict_types=1);

namespace App\Policies;

class PromotionPolicy extends AdminResourcePolicy
{
    protected string $permission = 'promotion';

    protected string $category = 'shop';
}
