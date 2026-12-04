<?php

use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\Platform\DashboardController as PlatformDashboardController;
use App\Http\Controllers\Platform\SubscriptionController as PlatformSubscriptionController;
use App\Http\Controllers\Platform\SubscriptionCreditNoteController as PlatformSubscriptionCreditNoteController;
use App\Http\Controllers\Platform\SubscriptionInvoiceController as PlatformSubscriptionInvoiceController;
use App\Http\Controllers\Platform\SubscriptionPlanController as PlatformSubscriptionPlanController;
use App\Http\Controllers\Platform\TenantController;
use App\Http\Controllers\PublicMenu\CartController as PublicCartController;
use App\Http\Controllers\PublicMenu\MenuController as PublicMenuController;
use App\Http\Controllers\PublicMenu\OrderController as PublicOrderController;
use App\Http\Controllers\PublicMenu\TrackController as PublicTrackController;
use App\Http\Controllers\Restaurant\BranchController;
use App\Http\Controllers\Restaurant\CashierShiftController;
use App\Http\Controllers\Restaurant\DashboardController as RestaurantDashboardController;
use App\Http\Controllers\Restaurant\DiningTableController;
use App\Http\Controllers\Restaurant\KitchenController;
use App\Http\Controllers\Restaurant\MenuCategoryController;
use App\Http\Controllers\Restaurant\MenuItemController;
use App\Http\Controllers\Restaurant\ModifierGroupController;
use App\Http\Controllers\Restaurant\NotificationController as RestaurantNotificationController;
use App\Http\Controllers\Restaurant\OrderController as RestaurantOrderController;
use App\Http\Controllers\Restaurant\PaymentController;
use App\Http\Controllers\Restaurant\PlanChangeController;
use App\Http\Controllers\Restaurant\PosController;
use App\Http\Controllers\Restaurant\ProfileController;
use App\Http\Controllers\Restaurant\QrCodeController;
use App\Http\Controllers\Restaurant\ReceiptController;
use App\Http\Controllers\Restaurant\ReportController;
use App\Http\Controllers\Restaurant\SettingsController;
use App\Http\Controllers\Restaurant\StaffController;
use App\Http\Controllers\Restaurant\SubscriptionController as RestaurantSubscriptionController;
use App\Http\Controllers\Restaurant\SubscriptionCreditNoteController as RestaurantSubscriptionCreditNoteController;
use App\Http\Controllers\Restaurant\SubscriptionInvoiceController as RestaurantSubscriptionInvoiceController;
use App\Http\Controllers\Restaurant\TableSessionController;
use App\Models\Branch;
use App\Models\CashierShift;
use App\Models\DiningTable;
use App\Models\MenuCategory;
use App\Models\MenuItem;
use App\Models\ModifierGroup;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Restaurant;
use App\Models\SubscriptionCreditNote;
use App\Models\SubscriptionInvoice;
use App\Models\SubscriptionPlan;
use App\Models\TableSession;
use App\Models\Tenant;
use App\Models\TenantMembership;
use App\Support\Reports\ReportService;
use App\Support\Tenancy\TenantScope;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| {tenant} parameter binding
|--------------------------------------------------------------------------
| Workspace routes address the tenant by slug (/{tenant}/...), while the
| platform area addresses it by public_id (/platform/tenants/{tenant}).
| The binder picks the right lookup from the route's middleware stack.
*/

Route::bind('subscription_plan', function (string $value) {
    return SubscriptionPlan::query()
        ->when(is_numeric($value), fn ($q) => $q->where('id', $value), fn ($q) => $q->where('public_id', $value))
        ->firstOrFail();
});

Route::bind('tenant', function (string $value, $route) {
    $isWorkspace = in_array('tenant.workspace', $route->gatherMiddleware(), true);

    return Tenant::query()
        ->when($isWorkspace, fn ($q) => $q->where('slug', $value), fn ($q) => $q->where('public_id', $value))
        ->firstOrFail();
});

/*
| Workspace sub-resources are bound explicitly: SubstituteBindings runs
| before ResolveTenantWorkspace, so the fail-closed TenantScope would hide
| every row. The binder bypasses the scope, then proves the row belongs to
| the already-bound tenant before handing it to the controller.
*/

Route::bind('branch', function (string $value, $route) {
    $tenant = $route->parameter('tenant');
    abort_unless($tenant instanceof Tenant, 404);

    $branch = Branch::withoutGlobalScope(TenantScope::class)
        ->where('public_id', $value)
        ->firstOrFail();

    $restaurantTenantId = Restaurant::withoutGlobalScope(TenantScope::class)
        ->whereKey($branch->restaurant_id)
        ->value('tenant_id');

    abort_unless($restaurantTenantId === $tenant->id, 404);

    return $branch;
});

Route::bind('membership', function (string $value, $route) {
    $tenant = $route->parameter('tenant');
    abort_unless($tenant instanceof Tenant, 404);

    $membership = TenantMembership::withoutGlobalScope(TenantScope::class)
        ->where('public_id', $value)
        ->firstOrFail();

    abort_unless($membership->tenant_id === $tenant->id, 404);

    return $membership;
});

Route::bind('category', function (string $value, $route) {
    $tenant = $route->parameter('tenant');
    abort_unless($tenant instanceof Tenant, 404);

    $category = MenuCategory::withoutGlobalScope(TenantScope::class)
        ->where('public_id', $value)
        ->firstOrFail();

    abort_unless($category->tenant_id === $tenant->id, 404);

    return $category;
});

Route::bind('item', function (string $value, $route) {
    $tenant = $route->parameter('tenant');
    abort_unless($tenant instanceof Tenant, 404);

    $item = MenuItem::withoutGlobalScope(TenantScope::class)
        ->where('public_id', $value)
        ->firstOrFail();

    abort_unless($item->tenant_id === $tenant->id, 404);

    return $item;
});

Route::bind('modifier', function (string $value, $route) {
    $tenant = $route->parameter('tenant');
    abort_unless($tenant instanceof Tenant, 404);

    $group = ModifierGroup::withoutGlobalScope(TenantScope::class)
        ->where('public_id', $value)
        ->firstOrFail();

    abort_unless($group->tenant_id === $tenant->id, 404);

    return $group;
});

Route::bind('table', function (string $value, $route) {
    $tenant = $route->parameter('tenant');
    abort_unless($tenant instanceof Tenant, 404);

    $table = DiningTable::withoutGlobalScope(TenantScope::class)
        ->where('public_id', $value)
        ->firstOrFail();

    abort_unless($table->tenant_id === $tenant->id, 404);

    return $table;
});

Route::bind('session', function (string $value, $route) {
    $tenant = $route->parameter('tenant');
    abort_unless($tenant instanceof Tenant, 404);

    $session = TableSession::withoutGlobalScope(TenantScope::class)
        ->where('public_id', $value)
        ->firstOrFail();

    abort_unless($session->tenant_id === $tenant->id, 404);

    return $session;
});

Route::bind('order', function (string $value, $route) {
    $tenant = $route->parameter('tenant');
    abort_unless($tenant instanceof Tenant, 404);

    $order = Order::withoutGlobalScope(TenantScope::class)
        ->where('public_id', $value)
        ->firstOrFail();

    abort_unless($order->tenant_id === $tenant->id, 404);

    return $order;
});

Route::bind('payment', function (string $value, $route) {
    $tenant = $route->parameter('tenant');
    abort_unless($tenant instanceof Tenant, 404);

    $payment = Payment::withoutGlobalScope(TenantScope::class)
        ->where('public_id', $value)
        ->firstOrFail();

    abort_unless($payment->tenant_id === $tenant->id, 404);

    return $payment;
});

Route::bind('shift', function (string $value, $route) {
    $tenant = $route->parameter('tenant');
    abort_unless($tenant instanceof Tenant, 404);

    $shift = CashierShift::withoutGlobalScope(TenantScope::class)
        ->where('public_id', $value)
        ->firstOrFail();

    abort_unless($shift->tenant_id === $tenant->id, 404);

    return $shift;
});

Route::bind('invoice', function (string $value, $route) {
    $tenant = $route->parameter('tenant');
    if (! $tenant instanceof Tenant) {
        // Platform routes may resolve by id via explicit binding in some contexts; fall back to public_id lookup.
        return SubscriptionInvoice::withoutGlobalScope(TenantScope::class)
            ->where('public_id', $value)
            ->firstOrFail();
    }

    $invoice = SubscriptionInvoice::withoutGlobalScope(TenantScope::class)
        ->where('public_id', $value)
        ->firstOrFail();

    abort_unless($invoice->tenant_id === $tenant->id, 404);

    return $invoice;
});

Route::bind('credit_note', function (string $value, $route) {
    $tenant = $route->parameter('tenant');

    $creditNote = SubscriptionCreditNote::withoutGlobalScope(TenantScope::class)
        ->where('public_id', $value)
        ->firstOrFail();

    if ($tenant instanceof Tenant) {
        abort_unless($creditNote->tenant_id === $tenant->id, 404);
    }

    return $creditNote;
});

/*
|--------------------------------------------------------------------------
| Guest / authentication
|--------------------------------------------------------------------------
*/

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'create'])->name('login');
    Route::post('/login', [AuthController::class, 'store'])->middleware('throttle:10,1');

    Route::get('/forgot-password', [AuthController::class, 'forgotPassword'])
        ->name('password.request');
    Route::post('/forgot-password', [AuthController::class, 'emailResetLink'])
        ->name('password.email')
        ->middleware('throttle:5,1');

    Route::get('/reset-password/{token}', [AuthController::class, 'resetPassword'])
        ->name('password.reset');
    Route::post('/reset-password', [AuthController::class, 'updateResetPassword'])
        ->name('password.update')
        ->middleware('throttle:5,1');
});

Route::post('/logout', [AuthController::class, 'destroy'])
    ->middleware('auth')
    ->name('logout');

Route::get('/no-workspace', fn () => view('auth.no-workspace'))
    ->middleware('auth')
    ->name('no-workspace');

/*
|--------------------------------------------------------------------------
| SaaS platform administration (/platform)
|--------------------------------------------------------------------------
*/

Route::middleware(['auth', 'platform.admin'])->prefix('platform')->name('platform.')->group(function () {
    Route::get('/', [PlatformDashboardController::class, 'index'])->name('dashboard');
    Route::resource('tenants', TenantController::class)->except(['show']);
    Route::resource('subscription-plans', PlatformSubscriptionPlanController::class)->except(['show', 'destroy'])->scoped();
    Route::post('/subscription-plans/{subscription_plan}/toggle-active', [PlatformSubscriptionPlanController::class, 'toggleActive'])->name('subscription-plans.toggle-active');
    Route::get('/subscriptions',
        [PlatformSubscriptionController::class, 'index'])->name('subscriptions.index');
    Route::post('/subscriptions', [PlatformSubscriptionController::class, 'store'])->name('subscriptions.store');
    Route::get('/subscriptions/{tenant}', [PlatformSubscriptionController::class, 'show'])->name('subscriptions.show');
    Route::post('/subscriptions/{tenant}/transactions', [PlatformSubscriptionController::class, 'storeTransaction'])->name('subscriptions.transactions.store');
    Route::patch('/subscriptions/{tenant}/transactions/{transaction}', [PlatformSubscriptionController::class, 'updateTransaction'])->name('subscriptions.transactions.update');
    Route::get('/subscription-invoices', [PlatformSubscriptionInvoiceController::class, 'index'])->name('subscriptions.invoices.index');
    Route::post('/subscriptions/{tenant}/invoices', [PlatformSubscriptionInvoiceController::class, 'store'])->name('subscriptions.invoices.store');
    Route::get('/subscriptions/{tenant}/invoices/{invoice}', [PlatformSubscriptionInvoiceController::class, 'show'])->name('subscriptions.invoices.show');
    Route::post('/subscriptions/{tenant}/invoices/{invoice}/issue', [PlatformSubscriptionInvoiceController::class, 'issue'])->name('subscriptions.invoices.issue');
    Route::post('/subscriptions/{tenant}/invoices/{invoice}/void', [PlatformSubscriptionInvoiceController::class, 'void'])->name('subscriptions.invoices.void');
    Route::post('/subscriptions/{tenant}/invoices/{invoice}/apply-credit', [PlatformSubscriptionInvoiceController::class, 'applyCredit'])->name('subscriptions.invoices.apply-credit');
    Route::get('/subscriptions/{tenant}/invoices/{invoice}/print', [PlatformSubscriptionInvoiceController::class, 'print'])->name('subscriptions.invoices.print');
    Route::get('/subscriptions/{tenant}/invoices/{invoice}/download', [PlatformSubscriptionInvoiceController::class, 'download'])->name('subscriptions.invoices.download');

    Route::post('/subscriptions/{tenant}/invoices/{invoice}/credit-notes', [PlatformSubscriptionCreditNoteController::class, 'store'])->name('subscriptions.credit-notes.store');
    Route::get('/subscriptions/{tenant}/credit-notes/{credit_note}', [PlatformSubscriptionCreditNoteController::class, 'show'])->name('subscriptions.credit-notes.show');
    Route::patch('/subscriptions/{tenant}/credit-notes/{credit_note}', [PlatformSubscriptionCreditNoteController::class, 'update'])->name('subscriptions.credit-notes.update');
    Route::post('/subscriptions/{tenant}/credit-notes/{credit_note}/issue', [PlatformSubscriptionCreditNoteController::class, 'issue'])->name('subscriptions.credit-notes.issue');
    Route::post('/subscriptions/{tenant}/credit-notes/{credit_note}/void', [PlatformSubscriptionCreditNoteController::class, 'void'])->name('subscriptions.credit-notes.void');
    Route::get('/subscriptions/{tenant}/credit-notes/{credit_note}/print', [PlatformSubscriptionCreditNoteController::class, 'print'])->name('subscriptions.credit-notes.print');
    Route::get('/subscriptions/{tenant}/credit-notes/{credit_note}/download', [PlatformSubscriptionCreditNoteController::class, 'download'])->name('subscriptions.credit-notes.download');
});

/*
|--------------------------------------------------------------------------
| Public QR menu and order tracking (no auth, rate limited)
|--------------------------------------------------------------------------
*/

Route::prefix('menu/{token}')->name('public.menu.')->middleware('throttle:60,1')->group(function () {
    Route::get('/', [PublicMenuController::class, 'show'])->name('show');
    Route::get('/cart', [PublicCartController::class, 'index'])->name('cart');
    Route::post('/cart/add', [PublicCartController::class, 'add'])->name('cart.add');
    Route::post('/cart/update', [PublicCartController::class, 'update'])->name('cart.update');
    Route::post('/cart/remove', [PublicCartController::class, 'remove'])->name('cart.remove');
    Route::post('/cart/clear', [PublicCartController::class, 'clear'])->name('cart.clear');
    Route::post('/checkout', [PublicOrderController::class, 'store'])->name('checkout')->middleware('throttle:20,1');
    Route::get('/orders/{tracking}', [PublicOrderController::class, 'confirmation'])->name('confirmation');
});

Route::get('/track/{tracking}', [PublicTrackController::class, 'show'])->name('public.track')->middleware('throttle:60,1');

/*
|--------------------------------------------------------------------------
| Landing
|--------------------------------------------------------------------------
*/

$landingPage = function () {
    $dashboardUrl = null;

    if (auth()->check()) {
        $user = auth()->user();

        if ($user->isPlatformAdmin()) {
            $dashboardUrl = route('platform.dashboard');
        } else {
            $membership = $user->activeMemberships()->with('tenant')->first();
            $dashboardUrl = $membership?->tenant
                ? route('workspace.dashboard', ['tenant' => $membership->tenant->slug])
                : route('no-workspace');
        }
    }

    return view('welcome', [
        'dashboardUrl' => $dashboardUrl,
    ]);
};

Route::get('/', $landingPage)->name('home');
Route::get('/home', $landingPage)->name('home.alias');

/*
|--------------------------------------------------------------------------
| Restaurant workspace (/{tenant}/...) — registered last: {tenant} is greedy
|--------------------------------------------------------------------------
*/

Route::middleware(['auth', 'tenant.workspace'])->prefix('{tenant}')->group(function () {
    Route::get('/', [RestaurantDashboardController::class, 'index'])->name('workspace.dashboard');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');

    Route::resource('branches', BranchController::class)->except(['show']);
    Route::post('/branches/{branch}/qr/generate', [QrCodeController::class, 'generateForBranch'])->name('branches.qr.generate');
    Route::post('/branches/{branch}/qr/revoke', [QrCodeController::class, 'revokeForBranch'])->name('branches.qr.revoke');
    Route::get('/branches/{branch}/qr/download', [QrCodeController::class, 'downloadForBranch'])->name('branches.qr.download');
    Route::get('/branches/{branch}/qr/print', [QrCodeController::class, 'printForBranch'])->name('branches.qr.print');

    Route::get('/staff', [StaffController::class, 'index'])->name('staff.index');
    Route::post('/staff', [StaffController::class, 'store'])->name('staff.store');
    Route::put('/staff/{membership}/roles', [StaffController::class, 'updateRoles'])->name('staff.roles');
    Route::put('/staff/{membership}/status', [StaffController::class, 'updateStatus'])->name('staff.status');

    Route::get('/settings', [SettingsController::class, 'edit'])->name('settings.edit');
    Route::put('/settings', [SettingsController::class, 'update'])->name('settings.update');

    Route::resource('tables', DiningTableController::class)->except(['show']);
    Route::post('/tables/{table}/sessions/open', [TableSessionController::class, 'open'])->name('tables.sessions.open');
    Route::post('/table-sessions/{session}/close', [TableSessionController::class, 'close'])->name('table-sessions.close');
    Route::post('/table-sessions/{session}/transfer', [TableSessionController::class, 'transfer'])->name('table-sessions.transfer');
    Route::post('/table-sessions/{session}/merge', [TableSessionController::class, 'merge'])->name('table-sessions.merge');
    Route::post('/table-sessions/{session}/move', [TableSessionController::class, 'move'])->name('table-sessions.move');
    Route::post('/tables/{table}/qr/generate', [QrCodeController::class, 'generateForTable'])->name('tables.qr.generate');
    Route::post('/tables/{table}/qr/revoke', [QrCodeController::class, 'revokeForTable'])->name('tables.qr.revoke');
    Route::get('/tables/{table}/qr/download', [QrCodeController::class, 'downloadForTable'])->name('tables.qr.download');
    Route::get('/tables/{table}/qr/print', [QrCodeController::class, 'printForTable'])->name('tables.qr.print');

    Route::prefix('menu')->name('menu.')->group(function () {
        Route::resource('categories', MenuCategoryController::class)->except(['show']);
        Route::resource('items', MenuItemController::class)->except(['show']);
        Route::post('/items/{item}/publish', [MenuItemController::class, 'publish'])->name('items.publish');
        Route::post('/items/{item}/gallery/reorder', [MenuItemController::class, 'reorderGallery'])->name('items.gallery.reorder');
        Route::post('/items/{item}/gallery/{image}/primary', [MenuItemController::class, 'setPrimaryImage'])->name('items.gallery.primary');
        Route::resource('modifiers', ModifierGroupController::class)->except(['show']);
    });

    Route::get('/orders', [RestaurantOrderController::class, 'index'])->name('orders.index');
    Route::get('/orders/{order}', [RestaurantOrderController::class, 'show'])->name('orders.show');
    Route::post('/orders/{order}/transition', [RestaurantOrderController::class, 'transition'])->name('orders.transition');
    Route::post('/orders/{order}/payments', [PaymentController::class, 'store'])->name('orders.payments.store');
    Route::post('/orders/{order}/payments/{payment}/refund', [PaymentController::class, 'refund'])->name('orders.payments.refund');
    Route::post('/orders/{order}/receipt', [ReceiptController::class, 'issue'])->name('orders.receipt.issue');
    Route::get('/orders/{order}/receipt', [ReceiptController::class, 'show'])->name('receipts.show');

    Route::get('/shifts', [CashierShiftController::class, 'index'])->name('shifts.index');
    Route::post('/shifts/open', [CashierShiftController::class, 'open'])->name('shifts.open');
    Route::post('/shifts/{shift}/close', [CashierShiftController::class, 'close'])->name('shifts.close');
    Route::post('/shifts/{shift}/movement', [CashierShiftController::class, 'movement'])->name('shifts.movement');

    Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
    Route::get('/reports/catalogue', [ReportController::class, 'catalogue'])->name('reports.catalogue');
    Route::get('/reports/export.csv', [ReportController::class, 'export'])->name('reports.export');
    Route::get('/reports/{report}/export.{format}', [ReportController::class, 'export'])
        ->whereIn('format', ReportService::exportFormats())
        ->name('reports.export.format');
    Route::get('/reports/{report}', [ReportController::class, 'show'])->name('reports.show');
    Route::get('/subscription', [RestaurantSubscriptionController::class, 'index'])->name('subscription.index');
    Route::get('/subscription/billing', [RestaurantSubscriptionController::class, 'billing'])->name('subscription.billing');
    Route::get('/subscription/change-plan', [PlanChangeController::class, 'index'])->name('subscription.change-plan');
    Route::post('/subscription/change-plan/upgrade', [PlanChangeController::class, 'upgrade'])->name('subscription.change-plan.upgrade');
    Route::post('/subscription/change-plan/downgrade', [PlanChangeController::class, 'scheduleDowngrade'])->name('subscription.change-plan.downgrade');
    Route::post('/subscription/change-plan/cancel-downgrade', [PlanChangeController::class, 'cancelScheduledDowngrade'])->name('subscription.change-plan.cancel-downgrade');
    Route::get('/subscription/invoices', [RestaurantSubscriptionInvoiceController::class, 'index'])->name('subscription.invoices.index');
    Route::get('/subscription/invoices/{invoice}', [RestaurantSubscriptionInvoiceController::class, 'show'])->name('subscription.invoices.show');
    Route::get('/subscription/invoices/{invoice}/print', [RestaurantSubscriptionInvoiceController::class, 'print'])->name('subscription.invoices.print');
    Route::get('/subscription/invoices/{invoice}/download', [RestaurantSubscriptionInvoiceController::class, 'download'])->name('subscription.invoices.download');
    Route::post('/subscription/invoices/{invoice}/pay', [RestaurantSubscriptionInvoiceController::class, 'submitPayment'])->name('subscription.invoices.pay');
    Route::post('/subscription/invoices/{invoice}/apply-credit', [RestaurantSubscriptionInvoiceController::class, 'applyCredit'])->name('subscription.invoices.apply-credit');

    Route::get('/subscription/credit-notes', [RestaurantSubscriptionCreditNoteController::class, 'index'])->name('subscription.credit-notes.index');
    Route::get('/subscription/credit-notes/{credit_note}', [RestaurantSubscriptionCreditNoteController::class, 'show'])->name('subscription.credit-notes.show');
    Route::get('/subscription/credit-notes/{credit_note}/print', [RestaurantSubscriptionCreditNoteController::class, 'print'])->name('subscription.credit-notes.print');
    Route::get('/subscription/credit-notes/{credit_note}/download', [RestaurantSubscriptionCreditNoteController::class, 'download'])->name('subscription.credit-notes.download');

    Route::get('/notifications', [RestaurantNotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notifications/read-all', [RestaurantNotificationController::class, 'markAllRead'])->name('notifications.read-all');
    Route::post('/notifications/{notification}/read', [RestaurantNotificationController::class, 'markRead'])->name('notifications.read');

    Route::get('/pos', [PosController::class, 'index'])->name('pos.index');
    Route::post('/pos/cart/add', [PosController::class, 'add'])->name('pos.cart.add');
    Route::post('/pos/cart/update', [PosController::class, 'update'])->name('pos.cart.update');
    Route::post('/pos/cart/remove', [PosController::class, 'remove'])->name('pos.cart.remove');
    Route::post('/pos/cart/clear', [PosController::class, 'clear'])->name('pos.cart.clear');
    Route::post('/pos/checkout', [PosController::class, 'checkout'])->name('pos.checkout');

    Route::get('/kitchen', [KitchenController::class, 'index'])->name('kitchen.index');
    Route::get('/kitchen/data', [KitchenController::class, 'data'])->name('kitchen.data');
    Route::post('/kitchen/items/{orderItem}/status', [KitchenController::class, 'updateItem'])->name('kitchen.items.status');
});
