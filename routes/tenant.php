<?php

use App\Http\Controllers\ActivityController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\EmailVerificationNotificationController;
use App\Http\Controllers\Auth\EmailVerificationPromptController;
use App\Http\Controllers\Auth\PasswordController;
use App\Http\Controllers\Auth\VerifyEmailController;
use App\Http\Controllers\BillingController;
use App\Http\Controllers\Channels\ChannelConnectionController;
use App\Http\Controllers\Channels\ChannelListingController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\Inventory\InventoryAdjustmentController;
use App\Http\Controllers\Inventory\InventoryLedgerController;
use App\Http\Controllers\Inventory\InventoryReservationController;
use App\Http\Controllers\Inventory\InventoryStockController;
use App\Http\Controllers\Inventory\ProductCategoryController;
use App\Http\Controllers\Inventory\ProductController;
use App\Http\Controllers\Inventory\ProductImportController;
use App\Http\Controllers\Inventory\WarehouseController;
use App\Http\Controllers\MemberController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\Orders\OrderCancellationController;
use App\Http\Controllers\Orders\OrderController;
use App\Http\Controllers\Orders\OrderFulfilmentController;
use App\Http\Controllers\Orders\OrderReturnController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\Reports\ChannelReportController;
use App\Http\Controllers\Reports\InventoryReportController;
use App\Http\Controllers\Reports\OrderReportController;
use App\Http\Controllers\Reports\ReconciliationController;
use App\Http\Controllers\Reports\SyncFailureController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\Tenant\LoginController;
use App\Http\Controllers\Webhooks\ChannelWebhookController;
use App\Http\Controllers\WorkspaceController;
use App\Http\Middleware\EnsureTenantIsActive;
use App\Models\ChannelConnection;
use Illuminate\Support\Facades\Route;
use Stancl\Tenancy\Features\UserImpersonation;
use Stancl\Tenancy\Middleware\InitializeTenancyByDomainOrSubdomain;
use Stancl\Tenancy\Middleware\PreventAccessFromCentralDomains;
use Stancl\Tenancy\Middleware\ScopeSessions;

/*
|--------------------------------------------------------------------------
| Tenant routes
|--------------------------------------------------------------------------
|
| Here you can register the tenant routes for your application.
| These routes are loaded by the TenantRouteServiceProvider.
|
| Feel free to customize them however you want. Good luck!
|
*/

Route::middleware([
    'web',
    InitializeTenancyByDomainOrSubdomain::class,
    EnsureTenantIsActive::class,
    PreventAccessFromCentralDomains::class,
    ScopeSessions::class,
])->group(function (): void {

    Route::get('/login/{token}', LoginController::class)
        ->middleware('throttle:6,1')
        ->name('tenant.login');

    Route::get('/impersonate/{token}', function (string $token) {
        return UserImpersonation::makeResponse($token);
    })->middleware('throttle:6,1')->name('tenant.impersonate');

    Route::post('webhooks/{provider}', ChannelWebhookController::class)
        ->where('provider', 'shopify|amazon|website')
        ->middleware('throttle:webhooks')
        ->name('tenant.webhooks.receive');

    Route::get('verify-email/{id}/{hash}', [VerifyEmailController::class, '__invoke'])
        ->middleware(['signed', 'throttle:6,1'])
        ->name('tenant.verification.verify');

    Route::middleware('auth')->group(function (): void {
        Route::get('email/verify', [EmailVerificationPromptController::class, '__invoke'])
            ->name('tenant.verification.notice');
        Route::post('email/verification-notification', [EmailVerificationNotificationController::class, 'store'])
            ->middleware('throttle:6,1')
            ->name('verification.send');
    });

    Route::get('/', [DashboardController::class, 'index'])
        ->middleware(['auth', 'verified:tenant.verification.notice'])
        ->name('tenant.dashboard');

    Route::middleware(['auth', 'verified:tenant.verification.notice'])->prefix('billing')->name('billing.')->group(function (): void {
        Route::get('/', [BillingController::class, 'index'])->name('index');
        Route::get('/subscription', [BillingController::class, 'show'])->name('show');
        Route::get('/plans', [BillingController::class, 'getPlans'])->name('plans');
        Route::post('/checkout/{plan}', [BillingController::class, 'checkout'])->name('checkout');
        Route::post('/change-plan', [BillingController::class, 'changePlan'])->name('change-plan');
        Route::post('/cancel', [BillingController::class, 'cancel'])->name('cancel');
        Route::post('/resume', [BillingController::class, 'resume'])->name('resume');
        Route::post('/portal', [BillingController::class, 'portal'])->name('portal');
    });

    Route::get('api/billing/plans', [BillingController::class, 'getPlans'])
        ->middleware(['auth', 'verified:tenant.verification.notice'])
        ->name('api.billing.plans');

    Route::middleware(['auth', 'verified:tenant.verification.notice', 'tenant.billing'])->group(function (): void {
        Route::get('orders', [OrderController::class, 'index'])
            ->middleware('permission:orders.view')
            ->name('orders.index');
        Route::get('orders/{order}', [OrderController::class, 'show'])
            ->middleware('permission:orders.view')
            ->name('orders.show');
        Route::post('orders/{order}/fulfil', [OrderFulfilmentController::class, 'store'])
            ->middleware('permission:orders.fulfill')
            ->name('orders.fulfil');
        Route::post('orders/{order}/cancel', [OrderCancellationController::class, 'store'])
            ->middleware('permission:orders.manage')
            ->name('orders.cancel');
        Route::post('orders/{order}/returns', [OrderReturnController::class, 'store'])
            ->middleware('permission:orders.manage')
            ->name('orders.returns.store');

        Route::get('channels/listings', [ChannelListingController::class, 'index'])
            ->middleware('permission:channels.view')
            ->name('channels.listings.index');
        Route::post('channels/listings/sync', [ChannelListingController::class, 'sync'])
            ->middleware(['permission:channels.sync', 'throttle:tenant-operations'])
            ->name('channels.listings.sync');
        Route::get('channels/listings/{listing}/edit', [ChannelListingController::class, 'edit'])
            ->middleware('permission:channels.manage')
            ->name('channels.listings.edit');
        Route::put('channels/listings/{listing}', [ChannelListingController::class, 'update'])
            ->middleware('permission:channels.manage')
            ->name('channels.listings.update');

        Route::get('channels/guides/{provider}', [ChannelConnectionController::class, 'guide'])
            ->middleware('permission:channels.view')
            ->whereIn('provider', ChannelConnection::PROVIDERS)
            ->name('channels.documentation.guide');
        Route::get('channels/{channel}/documentation', [ChannelConnectionController::class, 'documentation'])
            ->middleware('permission:channels.view')
            ->name('channels.documentation');
        Route::post('channels/{channel}/import', [ChannelConnectionController::class, 'import'])
            ->middleware(['permission:channels.manage', 'throttle:tenant-operations'])
            ->name('channels.import');
        Route::post('channels/{channel}/deactivate', [ChannelConnectionController::class, 'deactivate'])
            ->middleware('permission:channels.manage')
            ->name('channels.deactivate');
        Route::resource('channels', ChannelConnectionController::class)
            ->except(['show', 'destroy', 'edit', 'update'])
            ->names('channels')
            ->middlewareFor('index', 'permission:channels.view')
            ->middlewareFor(['create', 'store'], 'permission:channels.manage');

        Route::get('reports/sync-failures', [SyncFailureController::class, 'index'])
            ->middleware('permission:reports.view')
            ->name('reports.failures.index');
        Route::post('reports/sync-failures/{outboxEvent}/retry', [SyncFailureController::class, 'retry'])
            ->middleware(['permission:channels.sync', 'throttle:tenant-operations'])
            ->name('reports.failures.retry');

        Route::get('reports/reconciliation', [ReconciliationController::class, 'index'])
            ->middleware('permission:reports.view')
            ->name('reports.reconciliation.index');
        Route::post('reports/reconciliation/run', [ReconciliationController::class, 'run'])
            ->middleware(['permission:channels.sync', 'throttle:tenant-operations'])
            ->name('reports.reconciliation.run');
        Route::post('reports/reconciliation/resolve', [ReconciliationController::class, 'resolve'])
            ->middleware('permission:inventory.manage')
            ->name('reports.reconciliation.resolve');
        Route::post('reports/reconciliation/{item}/resolve', [ReconciliationController::class, 'resolveOne'])
            ->middleware('permission:inventory.manage')
            ->name('reports.reconciliation.items.resolve');

        Route::get('reports/inventory/current', [InventoryReportController::class, 'currentStock'])
            ->middleware('permission:reports.view')
            ->name('reports.inventory.current');
        Route::get('reports/inventory/low-stock', [InventoryReportController::class, 'lowStock'])
            ->middleware('permission:reports.view')
            ->name('reports.inventory.low-stock');
        Route::get('reports/inventory/out-of-stock', [InventoryReportController::class, 'outOfStock'])
            ->middleware('permission:reports.view')
            ->name('reports.inventory.out-of-stock');
        Route::get('reports/stock-summary', [InventoryReportController::class, 'currentStock'])
            ->middleware('permission:reports.view')
            ->name('reports.stock-summary');
        Route::get('reports/inventory-movements', [InventoryReportController::class, 'movements'])
            ->middleware('permission:reports.view')
            ->name('reports.inventory.movements');
        Route::get('reports/orders-by-channel', [OrderReportController::class, 'byChannel'])
            ->middleware('permission:reports.view')
            ->name('reports.orders-by-channel');
        Route::get('reports/channel-status', [ChannelReportController::class, 'status'])
            ->middleware('permission:reports.view')
            ->name('reports.channels');

        Route::get('products', [ProductController::class, 'index'])
            ->middleware('permission:products.view')
            ->name('products.index');
        Route::get('products/create', [ProductController::class, 'create'])
            ->middleware('permission:products.create')
            ->name('products.create');
        Route::post('products', [ProductController::class, 'store'])
            ->middleware('permission:products.create')
            ->name('products.store');
        Route::get('products/{product}/edit', [ProductController::class, 'edit'])
            ->middleware('permission:products.update')
            ->name('products.edit');
        Route::put('products/{product}', [ProductController::class, 'update'])
            ->middleware('permission:products.update')
            ->name('products.update');
        Route::delete('products/{product}', [ProductController::class, 'destroy'])
            ->middleware('permission:products.delete')
            ->name('products.destroy');
        Route::post('products/import', [ProductImportController::class, 'store'])
            ->middleware(['permission:products.create', 'throttle:tenant-operations'])
            ->name('products.import.store');
        Route::get('products/import/template', [ProductImportController::class, 'template'])
            ->middleware('permission:products.create')
            ->name('products.import.template');

        Route::get('categories', [ProductCategoryController::class, 'index'])
            ->middleware('permission:products.view')
            ->name('categories.index');
        Route::get('categories/create', [ProductCategoryController::class, 'create'])
            ->middleware('permission:products.create')
            ->name('categories.create');
        Route::post('categories', [ProductCategoryController::class, 'store'])
            ->middleware('permission:products.create')
            ->name('categories.store');
        Route::get('categories/{category}/edit', [ProductCategoryController::class, 'edit'])
            ->middleware('permission:products.update')
            ->name('categories.edit');
        Route::put('categories/{category}', [ProductCategoryController::class, 'update'])
            ->middleware('permission:products.update')
            ->name('categories.update');
        Route::delete('categories/{category}', [ProductCategoryController::class, 'destroy'])
            ->middleware('permission:products.delete')
            ->name('categories.destroy');

        Route::get('inventory/warehouses', [WarehouseController::class, 'index'])
            ->middleware('permission:warehouses.view')
            ->name('inventory.warehouses.index');
        Route::get('inventory/warehouses/create', [WarehouseController::class, 'create'])
            ->middleware('permission:warehouses.manage')
            ->name('inventory.warehouses.create');
        Route::post('inventory/warehouses', [WarehouseController::class, 'store'])
            ->middleware('permission:warehouses.manage')
            ->name('inventory.warehouses.store');
        Route::get('inventory/warehouses/{warehouse}/edit', [WarehouseController::class, 'edit'])
            ->middleware('permission:warehouses.manage')
            ->name('inventory.warehouses.edit');
        Route::put('inventory/warehouses/{warehouse}', [WarehouseController::class, 'update'])
            ->middleware('permission:warehouses.manage')
            ->name('inventory.warehouses.update');
        Route::delete('inventory/warehouses/{warehouse}', [WarehouseController::class, 'destroy'])
            ->middleware('permission:warehouses.manage')
            ->name('inventory.warehouses.destroy');
        Route::post('inventory/warehouses/{warehouse}/default', [WarehouseController::class, 'makeDefault'])
            ->middleware('permission:warehouses.manage')
            ->name('inventory.warehouses.default');

        Route::get('inventory/stocks', [InventoryStockController::class, 'index'])
            ->middleware('permission:inventory.view_ledger')
            ->name('inventory.stocks.index');

        Route::get('inventory/adjustments/create', [InventoryAdjustmentController::class, 'create'])
            ->middleware('permission:inventory.adjust')
            ->name('inventory.adjustments.create');
        Route::post('inventory/adjustments', [InventoryAdjustmentController::class, 'store'])
            ->middleware(['permission:inventory.adjust', 'throttle:tenant-operations'])
            ->name('inventory.adjustments.store');

        Route::get('inventory/ledger', [InventoryLedgerController::class, 'index'])
            ->middleware('permission:inventory.view_ledger')
            ->name('inventory.ledger.index');

        Route::get('inventory/reservations', [InventoryReservationController::class, 'index'])
            ->middleware('permission:inventory.manage')
            ->name('inventory.reservations.index');
        Route::get('inventory/reservations/create', [InventoryReservationController::class, 'create'])
            ->middleware('permission:inventory.manage')
            ->name('inventory.reservations.create');
        Route::post('inventory/reservations', [InventoryReservationController::class, 'store'])
            ->middleware(['permission:inventory.manage', 'throttle:tenant-operations'])
            ->name('inventory.reservations.store');
        Route::post('inventory/reservations/{reservation}/release', [InventoryReservationController::class, 'release'])
            ->middleware(['permission:inventory.manage', 'throttle:tenant-operations'])
            ->name('inventory.reservations.release');

        Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
        Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
        Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

        Route::put('password', [PasswordController::class, 'update'])->name('password.update');

        Route::get('/activity', [ActivityController::class, 'index'])
            ->middleware('permission:activity-logs.view')
            ->name('tenant.activity.index');

        Route::get('/notifications', [NotificationController::class, 'index'])
            ->name('tenant.notifications.index');
        Route::post('/notifications/{notification}/read', [NotificationController::class, 'markAsRead'])
            ->name('tenant.notifications.read');
        Route::post('/notifications/read-all', [NotificationController::class, 'markAllAsRead'])
            ->name('tenant.notifications.read-all');

        Route::prefix('settings')->as('settings.')->group(function (): void {
            Route::get('workspace', [WorkspaceController::class, 'edit'])
                ->middleware('permission:workspace.view')
                ->name('workspace.edit');
            Route::patch('workspace', [WorkspaceController::class, 'update'])
                ->middleware('permission:workspace.update')
                ->name('workspace.update');

            Route::resource('roles', RoleController::class)
                ->except('show')
                ->names('roles')
                ->middlewareFor('index', 'permission:roles.view')
                ->middlewareFor(['create', 'store'], 'permission:roles.create')
                ->middlewareFor(['edit', 'update'], 'permission:roles.edit')
                ->middlewareFor('destroy', 'permission:roles.delete');

            Route::resource('members', MemberController::class)
                ->except('show')
                ->names('members')
                ->middlewareFor('index', 'permission:users.view')
                ->middlewareFor(['create', 'store'], 'permission:users.create')
                ->middlewareFor(['edit', 'update'], 'permission:users.edit')
                ->middlewareFor('destroy', 'permission:users.delete');
        });
    });

    Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])
        ->middleware('auth')
        ->name('logout');
});
