<?php

namespace App\Providers;

use App\Models\Carrier;
use App\Models\Location;
use App\Models\Shipment;
use App\Models\ShipmentException;
use App\Models\TrackingEvent;
use App\Models\User;
use App\Policies\CarrierPolicy;
use App\Policies\LocationPolicy;
use App\Policies\ShipmentExceptionPolicy;
use App\Policies\ShipmentPolicy;
use App\Policies\TrackingEventPolicy;
use App\Policies\UserPolicy;
use App\Services\DashboardService;
use App\Services\NotificationService;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\View\View as BladeView;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        App::setLocale('id');
        Carbon::setLocale('id');

        $this->configureRateLimiters();

        Gate::policy(User::class, UserPolicy::class);
        Gate::policy(Shipment::class, ShipmentPolicy::class);
        Gate::policy(Carrier::class, CarrierPolicy::class);
        Gate::policy(Location::class, LocationPolicy::class);
        Gate::policy(ShipmentException::class, ShipmentExceptionPolicy::class);
        Gate::policy(TrackingEvent::class, TrackingEventPolicy::class);

        Gate::define('access-admin', fn (User $user): bool => $user->isAdmin());
        Gate::define('access-operator', fn (User $user): bool => $user->isOperator() || $user->isAdmin());
        Gate::define('access-customer', fn (User $user): bool => $user->isCustomer());
        Gate::define('manage-shipments', fn (User $user): bool => $user->isAdmin() || $user->isOperator());
        Gate::define('manage-users', fn (User $user): bool => $user->isAdmin());
        Gate::define('manage-master-data', fn (User $user): bool => $user->isAdmin());
        Gate::define('view-audit-logs', fn (User $user): bool => $user->isAdmin());

        // Invalidate cached dashboard aggregates cleanly after DB transactions commit
        $invalidateDashboard = static function (): void {
            DB::afterCommit(static fn () => DashboardService::invalidateCache());
        };

        foreach ([Shipment::class, ShipmentException::class, Carrier::class, Location::class, User::class] as $modelClass) {
            $modelClass::saved($invalidateDashboard);
            $modelClass::deleted($invalidateDashboard);
        }

        // Inject DB-driven unread counts & recent alerts into the Navbar without raw Blade queries
        View::composer('components.navbar', function (BladeView $view): void {
            $user = auth()->user();
            if (! $user instanceof User) {
                return;
            }

            /** @var NotificationService $notificationService */
            $notificationService = app(NotificationService::class);
            $view->with([
                'unreadCount' => $notificationService->getUnreadCount($user),
                'recentNotifications' => $notificationService->getRecentForUser($user, 8),
            ]);
        });
    }

    protected function configureRateLimiters(): void
    {
        $throttleResponse = static function (string $webMessage, string $apiMessage) {
            return static function (Request $request, array $headers) use ($webMessage, $apiMessage) {
                if ($request->expectsJson() || $request->is('api/*')) {
                    return response()->json([
                        'success' => false,
                        'message' => $apiMessage,
                    ], 429, $headers);
                }

                return response($webMessage, 429, $headers);
            };
        };

        RateLimiter::for('login', function (Request $request) use ($throttleResponse): array {
            $email = mb_strtolower(trim((string) $request->input('email', '')));
            $callback = $throttleResponse(
                'Terlalu banyak percobaan masuk. Silakan tunggu sebentar sebelum mencoba lagi.',
                'Too many login attempts. Please try again later.'
            );

            return [
                Limit::perMinute(5)->by($email.'|'.$request->ip())->response($callback),
                Limit::perMinute(25)->by($request->ip())->response($callback),
            ];
        });

        RateLimiter::for('register', function (Request $request) use ($throttleResponse): Limit {
            return Limit::perMinute(10)
                ->by($request->ip())
                ->response($throttleResponse(
                    'Terlalu banyak percobaan pendaftaran. Silakan tunggu sebentar.',
                    'Too many registration attempts. Please try again later.'
                ));
        });

        RateLimiter::for('password-reset', function (Request $request) use ($throttleResponse): array {
            $email = mb_strtolower(trim((string) $request->input('email', '')));
            $callback = $throttleResponse(
                'Terlalu banyak permintaan reset kata sandi. Silakan tunggu sebentar.',
                'Too many password reset attempts. Please try again later.'
            );

            return [
                Limit::perMinute(5)->by($email.'|'.$request->ip())->response($callback),
                Limit::perMinute(15)->by($request->ip())->response($callback),
            ];
        });

        RateLimiter::for('password-change', function (Request $request) use ($throttleResponse): array {
            $userKey = $request->user()?->id
                ? 'user:'.$request->user()->id.'|'.$request->ip()
                : 'ip:'.$request->ip();
            $callback = $throttleResponse(
                'Terlalu banyak percobaan penggantian kata sandi. Silakan tunggu sebentar sebelum mencoba lagi.',
                'Too many password change attempts. Please try again later.'
            );

            return [
                Limit::perMinute(5)->by($userKey)->response($callback),
                Limit::perMinute(15)->by($request->ip())->response($callback),
            ];
        });

        RateLimiter::for('api-authenticated', function (Request $request) use ($throttleResponse): Limit {
            $key = $request->user()?->id ? 'user:'.$request->user()->id : 'ip:'.$request->ip();

            return Limit::perMinute(120)
                ->by($key)
                ->response($throttleResponse(
                    'Terlalu banyak permintaan API.',
                    'API rate limit exceeded. Please slow down.'
                ));
        });
    }
}
