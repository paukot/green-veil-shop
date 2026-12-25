<?php

declare(strict_types=1);

namespace App\Providers;

use App\Models\AdminUser;
use App\Models\Order;
use App\Models\Promotion;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Stripe\StripeClient;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(StripeClient::class, function () {
            $secretKey = config('services.stripe.secret') ?: 'sk_test_placeholder';

            return new StripeClient($secretKey);
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureDefaults();
        $this->configureAuthorization();
        $this->configureRateLimiting();
    }

    /**
     * Named rate limiters for storefront endpoints that are cheap to hammer.
     */
    protected function configureRateLimiting(): void
    {
        $byUserOrIp = fn (Request $request): string => (string) ($request->user()?->getAuthIdentifier() ?? $request->ip());

        // Tight, because each attempt probes a promotion code.
        RateLimiter::for('promotions', fn (Request $request): Limit => Limit::perMinute(10)->by($byUserOrIp($request)));

        RateLimiter::for('search', fn (Request $request): Limit => Limit::perMinute(60)->by($byUserOrIp($request)));

        // Cart and favourites sync on every change, so these stay generous.
        RateLimiter::for('cart', fn (Request $request): Limit => Limit::perMinute(120)->by($byUserOrIp($request)));
        RateLimiter::for('favourites', fn (Request $request): Limit => Limit::perMinute(60)->by($byUserOrIp($request)));

        // A bare 429 would show nothing on the sign-up page, so browsers get it as a form error.
        RateLimiter::for('register', fn (Request $request): Limit => Limit::perMinute(5)
            ->by((string) $request->ip())
            ->response(fn (Request $request, array $headers) => throw ValidationException::withMessages([
                'email' => "Too many sign-up attempts. Please try again in {$headers['Retry-After']} seconds.",
            ])->status(429)));

        // LoginRequest already limits attempts per email; this caps one IP spraying many emails.
        RateLimiter::for('login', fn (Request $request): Limit => Limit::perMinute(20)->by((string) $request->ip()));
        // A handful per hour: a customer reviews what they bought, not in bulk.
        RateLimiter::for('reviews', fn (Request $request): Limit => Limit::perHour(10)->by($byUserOrIp($request)));
        RateLimiter::for('checkout-retry', fn (Request $request): Limit => Limit::perMinute(10)->by($byUserOrIp($request)));
    }

    /**
     * Admin abilities resolve through the admin's role, except abilities defined as a gate
     * below, which decide for themselves. Policies are discovered by name
     * (App\Policies\{Model}Policy).
     */
    protected function configureAuthorization(): void
    {
        Gate::before(function (Authenticatable $user, string $ability, array $arguments = []) {
            if ($user instanceof AdminUser && empty($arguments) && ! Gate::has($ability)) {
                return $user->hasPermission($ability);
            }

            return null;
        });

        // Pulse checks the default guard's user, which is the storefront customer in a normal
        // request, but its dashboard belongs to staff with access to the System area, who sign
        // in on the admin guard. The nullable parameter lets the gate run for guests too.
        Gate::define('viewPulse', function (?Authenticatable $defaultGuardUser = null): bool {
            $admin = Auth::guard('admin')->user();

            return $admin instanceof AdminUser && $admin->can('view_pulse');
        });
    }

    /**
     * Configure default behaviors for production-ready applications.
     */
    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        JsonResource::withoutWrapping();

        // Outside production, lazy loading (N+1), writing unfillable attributes and reading
        // columns that were not selected all throw, so they are caught in development and tests.
        Model::shouldBeStrict(! app()->isProduction());

        // Short, stable type names in polymorphic columns (order history actors, notifications),
        // so renaming a class never orphans stored rows.
        Relation::enforceMorphMap([
            'user' => User::class,
            'admin_user' => AdminUser::class,
        ]);

        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );

        Password::defaults(fn (): ?Password => app()->isProduction()
            ? Password::min(12)
                ->mixedCase()
                ->letters()
                ->numbers()
                ->symbols()
                ->uncompromised()
            : null,
        );
    }
}
