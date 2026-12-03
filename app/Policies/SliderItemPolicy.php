<?php

declare(strict_types=1);

namespace App\Policies;

class SliderItemPolicy extends AdminResourcePolicy
{
    protected string $permission = 'slider_item';

    protected string $category = 'marketing';
}
