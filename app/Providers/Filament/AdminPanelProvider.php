<?php

declare(strict_types=1);

namespace App\Providers\Filament;

use App\Filament\Pages\Auth\EditProfile;
use App\Filament\Pages\Auth\Login;
use App\Models\AdminUser;
use App\Services\StorageImageService;
use Filament\Auth\MultiFactor\App\AppAuthentication;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Navigation\NavigationGroup;
use Filament\Navigation\NavigationItem;
use Filament\Pages\Dashboard;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ImageColumn;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class AdminPanelProvider extends PanelProvider
{
    /**
     * Every stored image (products, categories, slides, avatars...) lives on the public disk, and
     * one that is missing shows the shop's placeholder instead of a broken image.
     */
    public function boot(): void
    {
        ImageColumn::configureUsing(fn (ImageColumn $column): ImageColumn => $column
            ->disk('public')
            ->defaultImageUrl(asset(StorageImageService::PLACEHOLDER_PATH)));
    }

    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            ->brandName('Green Veil')
            ->authGuard('admin')
            ->authPasswordBroker('admin_users')
            ->login(Login::class)
            ->profile(page: EditProfile::class, isSimple: false)
            ->databaseNotifications()
            ->databaseNotificationsPolling('60s')
            ->multiFactorAuthentication([
                AppAuthentication::make(),
            ])
            ->colors([
                'primary' => Color::Rose,
            ])
            ->navigationGroups([
                NavigationGroup::make('Shop'),
                NavigationGroup::make('Settings')->collapsible(),
            ])
            ->navigationItems([
                // Laravel Pulse: requests, slow queries, jobs, exceptions and server load.
                NavigationItem::make('Pulse')
                    ->url(fn (): string => route('pulse'), shouldOpenInNewTab: true)
                    ->icon(Heroicon::OutlinedPresentationChartLine)
                    ->group('Settings')
                    ->sort(6)
                    ->visible(fn (): bool => AdminUser::current()?->can('view_pulse') ?? false),
            ])
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\Filament\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\Filament\Pages')
            ->pages([
                Dashboard::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\Filament\Widgets')
            ->widgets([
                // AccountWidget::class,
            ])
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                AuthenticateSession::class,
                ShareErrorsFromSession::class,
                PreventRequestForgery::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([
                Authenticate::class,
            ]);
    }
}
