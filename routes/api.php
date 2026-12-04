<?php

use App\Http\Controllers\Api\BranchMenuController;
use App\Http\Controllers\Api\SubscriptionBillingWebhookController;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Support\Facades\Route;

Route::post('/billing/webhooks/subscription', [SubscriptionBillingWebhookController::class, 'handle'])
    ->name('api.billing.webhooks.subscription');

Route::prefix('v1/tenant')
    ->middleware(['web', 'auth'])
    ->withoutMiddleware([SubstituteBindings::class])
    ->group(function () {
        Route::get('/branches/{branch}/menu', [BranchMenuController::class, 'show'])
            ->name('api.tenant.branches.menu.show');

        Route::post('/branches/{branch}/menu/publish', [BranchMenuController::class, 'publish'])
            ->name('api.tenant.branches.menu.publish');

        Route::get('/branches/{branch}/menu/publications', [BranchMenuController::class, 'publications'])
            ->name('api.tenant.branches.menu.publications');
    });
