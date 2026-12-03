<?php

declare(strict_types=1);

namespace App\Filament\Pages\Auth;

use Filament\Auth\Pages\Login as BaseLogin;
use Filament\Support\Components\Attributes\Unexposed;
use Illuminate\Contracts\Support\Htmlable;

/**
 * On the portfolio demo the sign-in form comes filled with the public read-only account, so a
 * visitor reaches the back office in one click. Outside demo mode it is Filament's own page.
 */
class Login extends BaseLogin
{
    #[Unexposed]
    public function mount(): void
    {
        parent::mount();

        if (config('demo.enabled')) {
            $this->form->fill([
                'email' => config('demo.demo_admin.email'),
                'password' => config('demo.demo_admin.password'),
                'remember' => false,
            ]);
        }
    }

    #[Unexposed]
    public function getSubheading(): string|Htmlable|null
    {
        if (config('demo.enabled') && blank($this->userUndertakingMultiFactorAuthentication)) {
            return 'Demo: the form holds a read-only admin account that can look around and move orders along.';
        }

        return parent::getSubheading();
    }
}
