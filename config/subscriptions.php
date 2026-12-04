<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Invoice due-soon reminders
    |--------------------------------------------------------------------------
    |
    | Controls in-app "invoice due soon" reminders emitted during subscription
    | lifecycle enforcement runs (idempotent/deduped).
    |
    | - Integer: send one reminder when an issued/partially paid invoice with a
    |   balance due is within this many days before its due date (inclusive),
    |   deduped per invoice + due date.
    | - Array: send reminders when days-until-due matches any listed threshold
    |   (e.g. [7, 3, 1]), deduped per invoice + due date + threshold day.
    |
    | Set to 0, null, or [] to disable due-soon reminders.
    |
    */
    'invoice_due_soon_days' => 3,

    /*
    |--------------------------------------------------------------------------
    | Billing notification channels
    |--------------------------------------------------------------------------
    |
    | Channels used for tenant billing/subscription notifications. Default is
    | database-only (in-app). Add "mail" to deliver emails when mail is configured.
    | SMS/push channels require additional providers/integration.
    |
    */
    'notifications' => [
        'channels' => ['database'],
    ],

    /*
    |--------------------------------------------------------------------------
    | Billing webhook (generic provider reconciliation hook)
    |--------------------------------------------------------------------------
    |
    | Token-protected endpoint for provider/payment callbacks to reconcile or
    | record subscription invoice transactions. Disabled by default.
    |
    | Set SUBSCRIPTION_BILLING_WEBHOOK_TOKEN in the environment to enable.
    | Requests must provide the token via the configured header.
    |
    */
    'billing_webhook' => [
        'enabled' => (bool) env('SUBSCRIPTION_BILLING_WEBHOOK_TOKEN'),
        'token' => env('SUBSCRIPTION_BILLING_WEBHOOK_TOKEN'),
        'header' => 'X-Billing-Webhook-Token',
    ],
];
