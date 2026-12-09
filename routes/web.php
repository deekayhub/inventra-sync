<?php

use App\Http\Controllers\ActivityController;
use App\Http\Controllers\Admin\ActivityLogController;
use App\Http\Controllers\Admin\BillingSettingsController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\PlanController;
use App\Http\Controllers\Admin\TenantBillingController;
use App\Http\Controllers\Admin\TenantController as AdminTenantController;
use App\Http\Controllers\Admin\TenantImpersonationController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\Webhooks\StripeWebhookController;
use App\Models\Plan;
use Illuminate\Support\Facades\Route;

Route::post('/stripe/webhook', [StripeWebhookController::class, 'handleWebhook'])->name('stripe.webhook');

$centralDomains = array_values(array_filter((array) config('tenancy.central_domains')));
$canonicalDomain = array_shift($centralDomains);

// Register the canonical domain first so named routes always generate its URL.
foreach ([$canonicalDomain, ...$centralDomains] as $domain) {
    Route::domain($domain)->group(function (): void {
        Route::get('/', function () {
            $plans = Plan::query()->where('is_active', true)->orderBy('monthly_price')->get();

            return view('welcome', ['plans' => $plans]);
        })->name('home');

        Route::get('/dashboard', [DashboardController::class, 'index'])
            ->middleware(['auth', 'verified'])
            ->name('dashboard');

        Route::middleware('auth')->group(function () {
            Route::get('/activity', [ActivityController::class, 'index'])->name('activity.index');

            Route::get('/notifications', [NotificationController::class, 'index'])->name('central.notifications.index');
            Route::post('/notifications/{notification}/read', [NotificationController::class, 'markAsRead'])->name('central.notifications.read');
            Route::post('/notifications/read-all', [NotificationController::class, 'markAllAsRead'])->name('central.notifications.read-all');

            Route::get('/profile', [ProfileController::class, 'editCentral'])->name('central.profile.edit');
            Route::patch('/profile', [ProfileController::class, 'update'])->name('central.profile.update');
            Route::delete('/profile', [ProfileController::class, 'destroy'])->name('central.profile.destroy');
        });

        Route::middleware(['auth', 'ensure.super_admin'])
            ->prefix('admin')
            ->as('admin.')
            ->group(function (): void {
                Route::get('dashboard', [AdminDashboardController::class, 'index'])->name('dashboard');

                Route::get('activity-logs', [ActivityLogController::class, 'index'])->name('activity-logs');

                Route::resource('tenants', AdminTenantController::class)->only(['index', 'create', 'store', 'show', 'destroy']);

                Route::get('tenants/{tenant}/impersonate', TenantImpersonationController::class)
                    ->name('tenants.impersonate');

                Route::patch('tenants/{tenant}/toggle-status', [AdminTenantController::class, 'toggleStatus'])
                    ->name('tenants.toggle-status');
                Route::patch('tenants/{tenant}/billing/plan', [TenantBillingController::class, 'updatePlan'])->name('tenants.billing.plan');
                Route::patch('tenants/{tenant}/billing/trial/extend', [TenantBillingController::class, 'extendTrial'])->name('tenants.billing.trial.extend');
                Route::patch('tenants/{tenant}/billing/trial/end', [TenantBillingController::class, 'endTrial'])->name('tenants.billing.trial.end');

                Route::resource('plans', PlanController::class);
                Route::get('billing/settings', [BillingSettingsController::class, 'edit'])->name('billing.settings.edit');
                Route::put('billing/settings', [BillingSettingsController::class, 'update'])->name('billing.settings.update');
            });

        require __DIR__.'/auth.php';
    });
}
