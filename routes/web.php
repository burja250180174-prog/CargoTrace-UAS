<?php

use App\Http\Controllers\Admin\AuditLogController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\SystemSettingController;
use App\Http\Controllers\Admin\UserController as AdminUserController;
use App\Http\Controllers\Auth\ForgotPasswordController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\PasswordSettingsController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\CarrierController;
use App\Http\Controllers\Customer\DashboardController as CustomerDashboardController;
use App\Http\Controllers\DashboardAnalyticsController;
use App\Http\Controllers\DashboardRedirectController;
use App\Http\Controllers\ExceptionController;
use App\Http\Controllers\GeocodeController;
use App\Http\Controllers\LocationController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\Operator\DashboardController as OperatorDashboardController;
use App\Http\Controllers\ShipmentController;
use App\Http\Controllers\ShipmentMapController;
use App\Http\Controllers\ShipmentTrackingController;
use App\Http\Controllers\TrackingEventController;
use App\Http\Controllers\WeatherController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
})->name('home');

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [LoginController::class, 'showLogin'])->name('login');
    Route::post('/login', [LoginController::class, 'login'])->middleware('throttle:login')->name('login.attempt');

    Route::get('/register', [RegisterController::class, 'showRegister'])->name('register');
    Route::post('/register', [RegisterController::class, 'register'])->middleware('throttle:register')->name('register.store');

    Route::get('/forgot-password', [ForgotPasswordController::class, 'showLinkRequestForm'])->name('password.request');
    Route::post('/forgot-password', [ForgotPasswordController::class, 'sendResetLinkEmail'])->middleware('throttle:password-reset')->name('password.email');
    Route::get('/reset-password/{token}', [ForgotPasswordController::class, 'showResetForm'])->name('password.reset');
    Route::post('/reset-password', [ForgotPasswordController::class, 'reset'])->middleware('throttle:password-reset')->name('password.update');
});

Route::middleware(['auth', 'active'])->group(function (): void {
    Route::post('/logout', [LoginController::class, 'logout'])->name('logout');
    Route::get('/dashboard', DashboardRedirectController::class)->name('dashboard');
    Route::get('/dashboard/analytics', DashboardAnalyticsController::class)->name('dashboard.analytics');

    // Account security (available to all authenticated active roles)
    Route::get('/settings/password', [PasswordSettingsController::class, 'edit'])->name('settings.password.edit');
    Route::put('/settings/password', [PasswordSettingsController::class, 'update'])
        ->middleware('throttle:password-change')
        ->name('settings.password.update');

    Route::prefix('admin')
        ->name('admin.')
        ->middleware('role:admin')
        ->group(function (): void {
            Route::get('/dashboard', AdminDashboardController::class)->name('dashboard');
            Route::resource('users', AdminUserController::class)->except(['show']);
            Route::get('/audit-logs', AuditLogController::class)->name('audit-logs.index');
            Route::get('/settings', [SystemSettingController::class, 'edit'])->name('settings.edit');
            Route::put('/settings', [SystemSettingController::class, 'update'])->name('settings.update');
        });

    Route::prefix('operator')
        ->name('operator.')
        ->middleware('role:operator')
        ->group(function (): void {
            Route::get('/dashboard', OperatorDashboardController::class)->name('dashboard');
        });

    Route::prefix('customer')
        ->name('customer.')
        ->middleware('role:customer')
        ->group(function (): void {
            Route::get('/dashboard', CustomerDashboardController::class)->name('dashboard');
        });

    // Core Shipments, Tracking Events, Map, Weather & ETA
    Route::resource('shipments', ShipmentController::class);
    Route::get('/shipments/{shipment}/tracking', [ShipmentTrackingController::class, 'index'])->name('shipments.tracking.index');
    Route::get('/shipments/{shipment}/map', [ShipmentMapController::class, 'show'])->name('shipments.map.show');
    Route::get('/weather', WeatherController::class)->middleware('throttle:30,1')->name('weather.show');

    Route::get('/tracking-events', [TrackingEventController::class, 'index'])->name('tracking-events.index');
    Route::middleware('role:admin,operator')->group(function (): void {
        Route::get('/tracking-events/create', [TrackingEventController::class, 'create'])->name('tracking-events.create');
        Route::post('/tracking-events', [TrackingEventController::class, 'store'])->name('tracking-events.store');
        Route::post('/shipments/{shipment}/tracking', [ShipmentTrackingController::class, 'store'])->name('shipments.tracking.store');
        Route::post('/shipments/{shipment}/eta', [TrackingEventController::class, 'updateEta'])->name('shipments.eta.update');
        Route::post('/shipments/{shipment}/exceptions', [ExceptionController::class, 'store'])->name('shipments.exceptions.store');
        Route::post('/geocode/lookup', GeocodeController::class)->middleware('throttle:20,1')->name('geocode.lookup');
    });
    Route::get('/tracking-events/{trackingEvent}', [TrackingEventController::class, 'show'])->name('tracking-events.show');

    // Exceptions (Customer can view own exceptions; Admin/Operator full management)
    Route::get('/exceptions', [ExceptionController::class, 'index'])->name('exceptions.index');
    Route::get('/shipments/{shipment}/exceptions', [ExceptionController::class, 'forShipment'])->name('shipments.exceptions.index');
    Route::middleware('role:admin,operator')->group(function (): void {
        Route::get('/exceptions/create', [ExceptionController::class, 'create'])->name('exceptions.create');
        Route::post('/exceptions', [ExceptionController::class, 'store'])->name('exceptions.store');
        Route::get('/exceptions/{exception}/edit', [ExceptionController::class, 'edit'])->name('exceptions.edit');
        Route::patch('/exceptions/{exception}', [ExceptionController::class, 'update'])->name('exceptions.update');
    });
    Route::get('/exceptions/{exception}', [ExceptionController::class, 'show'])->name('exceptions.show');

    // Notifications (strictly user-scoped)
    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::get('/notifications/feed', [NotificationController::class, 'feed'])
        ->middleware('throttle:60,1')
        ->name('notifications.feed');
    Route::get('/notifications/{notification}/open', [NotificationController::class, 'open'])->name('notifications.open');
    Route::post('/notifications/read-all', [NotificationController::class, 'markAllRead'])->name('notifications.read-all');
    Route::post('/notifications/{notification}/read', [NotificationController::class, 'markRead'])->name('notifications.read');
    Route::post('/notifications/{notification}/unread', [NotificationController::class, 'markUnread'])->name('notifications.unread');
    Route::delete('/notifications/read', [NotificationController::class, 'destroyRead'])->name('notifications.destroy-read');
    Route::delete('/notifications/{notification}', [NotificationController::class, 'destroy'])->name('notifications.destroy');

    // Carriers & Locations
    Route::middleware('role:admin')->group(function (): void {
        Route::get('/carriers/create', [CarrierController::class, 'create'])->name('carriers.create');
        Route::post('/carriers', [CarrierController::class, 'store'])->name('carriers.store');
        Route::get('/carriers/{carrier}/edit', [CarrierController::class, 'edit'])->name('carriers.edit');
        Route::put('/carriers/{carrier}', [CarrierController::class, 'update'])->name('carriers.update');
        Route::patch('/carriers/{carrier}', [CarrierController::class, 'update']);
        Route::delete('/carriers/{carrier}', [CarrierController::class, 'destroy'])->name('carriers.destroy');

        Route::get('/locations/create', [LocationController::class, 'create'])->name('locations.create');
        Route::post('/locations', [LocationController::class, 'store'])->name('locations.store');
        Route::patch('/locations/{location}/geocode-confirm', [GeocodeController::class, 'confirmLocationCoordinates'])->name('locations.geocode.confirm');
        Route::get('/locations/{location}/edit', [LocationController::class, 'edit'])->name('locations.edit');
        Route::put('/locations/{location}', [LocationController::class, 'update'])->name('locations.update');
        Route::patch('/locations/{location}', [LocationController::class, 'update']);
        Route::delete('/locations/{location}', [LocationController::class, 'destroy'])->name('locations.destroy');
    });

    Route::middleware('role:admin,operator')->group(function (): void {
        Route::get('/carriers', [CarrierController::class, 'index'])->name('carriers.index');
        Route::get('/carriers/{carrier}', [CarrierController::class, 'show'])->name('carriers.show');

        Route::get('/locations', [LocationController::class, 'index'])->name('locations.index');
        Route::get('/locations/{location}', [LocationController::class, 'show'])->name('locations.show');
    });
});
