# TamuTap — Development Progress

> Maintained per `docs/dev_prompt.md` Rule 11 (project continuity).

## Current phase

**Phase 7 — Reporting & SaaS Subscriptions/Billing: IN PROGRESS (MVP slice).**
(Phase 6 complete; platform subscriptions, basic limit enforcement, essential
reports, tenant/platform billing transaction management, subscription
lifecycle enforcement, subscription invoices, subscription credit notes, line-item
snapshots, manual/per-line allocation, paid-invoice refund-due credit handling,
credit-balance ledger/application MVP, and MySQL migrate/seed readiness fixes
implemented.)

Last updated: 2026-11-20 (continued session, MySQL migration-order fix + manual-test readiness).

## Completed features

### Foundation
- Laravel 13.43 application scaffolded; Spark Admin template converted to Blade
  (`public/spark-assets`, layouts `base` / `platform` / `restaurant`).
- Environment: MySQL is the target database (per `.env`); XAMPP MySQL `digmenuDB`
  now supports `php artisan migrate:fresh --seed` (49 migrations) after reordering
  FK-dependent migrations `2026_11_18_000030`–`000041_*` to `180030`–`180041_*` and
  adding short FK names in `2026_11_20_145800_create_subscription_credit_note_items_table.php`
  and `2026_11_20_193127_create_subscription_credit_ledger_entries_table.php`.
  Test suite still runs on sqlite `:memory:` (`phpunit.xml`); migrations remain
  MySQL-compatible.

### Phase 1 — Tenancy, auth, RBAC, platform admin, restaurant workspace (complete)
- `tenants → restaurants → branches` hierarchy with `tenant_memberships` as the
  only source of tenant access (URL slug is never sufficient).
- Fail-closed `TenantScope` global scope; platform reads opt out explicitly.
- `TenantContext` (scoped per request): tenant, membership, branch; validates
  branch assignment on every request.
- Route binders: `{tenant}` resolves by slug for the workspace area and by
  `public_id` for the platform area; `{branch}` and `{membership}` bypass the
  scope but prove ownership of the already-bound tenant (404 on cross-tenant
  access).
- `ResolveTenantWorkspace` middleware: membership check (403), suspended tenant
  (403 view), pending tenant (403 view), branch re-validation from session.
  Custom middleware priority ensures `SubstituteBindings` runs first.
- Workspace URL strategy: `/{tenant-slug}/...`; platform at `/platform`.
- Authentication (login/logout/forgot/reset) with routing to `/platform`,
  `/{tenant-slug}`, or `/no-workspace`; `last_login_at` recorded.
- Permission catalogue: 27 permissions (SS-SRS §19.1); 12 seeded system roles
  (owner = ALL). Platform roles via `role_user`; tenant roles via
  `membership_roles` (pivot carries `tenant_id`). `Gate::before` bridges
  `@can('permission-slug')` to the workspace context.
- `EnsurePlatformAdmin` middleware; `TenantPolicy`; platform tenant CRUD with
  owner provisioning and audit logging.
- Restaurant workspace: dashboard, restaurant profile, branch CRUD, staff
  management (invite/roles/status) with audit logging.
- `AuditLogger` (event, entity, before/after, IP, UA, request id).

### Phase 2 — Restaurant configuration and menu management (complete)
- Restaurant settings page (`/settings`): contact details, business hours
  (per-day), currency (tenant default), tax configuration (enabled/rate/
  inclusive), service charge, default order type, language (en/sw), logo/cover
  upload. Stored via flat `tenant_settings` keys (`RestaurantSettings` wrapper).
  View requires `settings.view`; save requires `settings.manage`.
- Menu categories (`/menu/categories`): CRUD, slug, description, image, display
  order, active/inactive, soft-delete blocked while items exist.
- Menu items (`/menu/items`): CRUD, category assignment, SKU, description,
  image, base price (server-validated; update guarded by `menu.price.manage`),
  currency, preparation time, availability, active/featured flags, display
  order, soft-delete (archive). Modifier groups assigned per item.
- Modifier groups (`/menu/modifiers`): CRUD with inline option management
  (create/update/delete options); selection type (single/multiple), required
  flag, min/max selections (`max >= min` validated), option price adjustments
  and availability.
- Menu validation: all lookups tenant-scoped; category/group/item bindings
  enforce same-tenant ownership (404 on cross-tenant); server-side price and
  limit validation.
- Additional route binders for `{category}`, `{item}`, `{modifier}` (scope-safe
  ownership checks, same pattern as branch/membership).
- Sidebar: live Menu (Categories/Items/Modifiers) and Settings links.

### Phase 3 — QR menu and customer ordering (complete)
- Tables & QR: `dining_tables` and `qr_tokens` (SHA-256 `token_hash`, raw token
  shown once and session-cached for download/print, revocable/expirable/rotating),
  table CRUD and per-table/branch QR generate-revoke-download(SVG)-print flows.
  Branch-scoped QR support via `BranchController`/`QrCodeController`.
- Public QR menu (no auth, rate-limited): `/menu/{token}` browse, session cart
  (`public_cart_*`) add/update/remove/clear, checkout, confirmation; `/track/{tracking}`
  by hashed tracking token (no sensitive staff details). All public/track reads
  bypass `TenantScope` with tenant/branch/table operational checks.
- Ordering domain: `table_sessions`, `orders`, `order_items`,
  `order_item_modifiers`, `order_status_histories`, `branch_menu_availability`
  (per-branch availability/price/time overrides). Enums `TableStatus`,
  `QrTokenStatus`, `OrderStatus`, `PaymentStatus`, `KitchenStatus`.
- Pricing/placement: `PublicQrResolver`, `PublicMenuBuilder` (active menu +
  branch overrides), `OrderPlacementService` (transactional, idempotency-key
  dedupe/lock, server-side price & modifier validation, snapshots, tax/service
  from `RestaurantSettings`, branch order numbers, status history, tracking
  hash). `RestaurantSettings` scope-bypassed for public reads.
- Staff views: workspace Orders index/show (read), Operations sidebar (Tables &
  QR, Orders). `simplesoftwareio/simple-qrcode` added for SVG QR generation.

### Phase 4 — Order management and POS (complete)
- Order workflow: `OrderWorkflowService` with validated state machine
  `Draft → Pending → Confirmed → Preparing → Ready → Served → Completed` and
  controlled `Cancelled`/`Rejected` transitions, per-target permission checks,
  timestamps, `order_status_histories`, and audit logging.
- Staff order management: dashboard with status filters/counts, detailed
  order/line/modifier/payment summary and status history, and action endpoints
  to accept/confirm, send to kitchen, mark ready/served/completed, cancel/reject
  with reason (`POST /{tenant}/orders/{order}/transition`). Tenant-safe order
  access via scope-safe binder.
- POS (Sprint 7 MVP): branch-aware session cart, category/item grid with search,
  modifier selection, quantity controls, dine-in/takeaway/counter with table
  selection, customer/order notes, server-side pricing/validation via
  `OrderPlacementService` (source `pos`/`counter`, `placed_by_user_id`,
  idempotency), optional confirm-and-send-to-kitchen on submit, and cart error
  handling without losing cart. Sidebar POS link enabled.
- `OrderPlacementService` extended for staff/POS placement (source/actor/initial
  status) while preserving QR public flow.

### Phase 5 — Kitchen display and realtime operations (complete, MVP)
- Kitchen Display System: `Restaurant\KitchenController` + `restaurant/kitchen/index`
  board (Received/Preparing/Ready columns), branch-aware, shows order number/type/
  source/table/customer, item details/quantities/modifiers/notes, placement time
  and elapsed timer, per-item Start/Ready actions. Sidebar Kitchen Display enabled.
- Kitchen workflow: item-level `kitchen_status` transitions (`new → preparing → ready`,
  with served/cancelled supported) via `KitchenBoardService`; auto-syncs order
  status on milestones (first item started ⇒ order Preparing, all items ready/served ⇒
  order Ready) through `OrderWorkflowService`. `GET /{tenant}/kitchen/data` provides
  current board state as API source of truth (reconnect/AJAX fallback).
- Realtime foundation: `config/broadcasting.php`, `routes/channels.php` registered
  (bootstrap `withRouting(channels)`), private tenant+branch channels
  `tenant.{tenantId}.branch.{branchId}.kitchen` and `...orders` with membership/
  branch-scope authorization. Transaction-aware broadcast events
  (`ShouldDispatchAfterCommit`): `OrderCreated`, `OrderStatusChanged`,
  `OrderConfirmed`, `OrderSentToKitchen`, `OrderReady`, `OrderCancelled`,
  `KitchenItemStarted`, `KitchenItemReady`, `KitchenItemStatusChanged`.
- Reliability/fallback: MySQL/DB remains source of truth; kitchen UI polls
  `/kitchen/data` (AJAX fallback, 10s) and can be refreshed on reconnect; live
  push requires installing/configuring Reverb/Echo client (not yet added).

### Phase 6 — Payments, cashier shifts, and receipts (complete, MVP)
- Concurrency-safe numbering: `App\Support\Numbering\NumberSequenceService`
  backed by `number_sequences` (row-locked, tenant/branch/type/period scoped)
  used for order, payment, shift, refund, and receipt numbers;
  `OrderPlacementService` refactored to sequence-based order numbering.
- Payment methods: `payment_methods` table and global seed data
  (`PaymentMethodSeeder`, wired in `DatabaseSeeder`) for cash, manual mobile
  money (requires reference), and bank transfer.
- Payments/refunds: `payments` and `refunds` tables, `PaymentService`,
  `PaymentController`, and order UI for recording payments (method/reference/
  amount validation, partial/multiple payments, no overpayment), recording
  refunds (reason, refundable-amount validation, no over-refund), audit
  logging, and automatic recalculation of order `amount_paid`,
  `amount_refunded`, `balance_due`, and `payment_status` (`unpaid`,
  `partially_paid`, `paid`, `partially_refunded`, `refunded`, `failed` as
  applicable). Successful cashier payments attach the user's open branch shift
  when present.
- Cashier shifts: `cashier_shifts` and `cash_movements` tables,
  `CashierShiftService`, `CashierShiftController`, and `restaurant/shifts/index`
  UI for opening/closing shifts, recording cash-in/out/drop movements, and
  shift summaries (opening cash, cash payments, movements, expected/count/
  variance). Sidebar Cashier Shifts link enabled.
- Receipts: `receipts` table, `ReceiptService`, `ReceiptController`, and
  printable operational receipt view with non-fiscal notice (`not a TRA fiscal
  receipt`), item/modifier/totals/payment snapshot, issue/reuse (reprint) per
  order, and order-detail integration.
- Domain/state: expanded `App\Enums\PaymentStatus`; added
  `PaymentTransactionStatus`, `RefundStatus`, `CashierShiftStatus`,
  `CashMovementType`, `ReceiptType`; added models/factories and scope-safe
  `{payment}`/`{shift}` route binders. `resources/views/layouts/base.blade.php`
  supports standalone printable pages via `app` section.

### Phase 7 — Reporting & SaaS subscriptions/billing (in progress, MVP slice)
- Subscription domain/schema: `subscription_plans`, `subscription_features`,
  `plan_features`, `subscriptions`, `subscription_transactions`,
  `subscription_invoice_sequences`, `subscription_invoices`,
  `subscription_invoice_items`, `subscription_credit_note_sequences`,
  `subscription_credit_notes` migrations; enums `SubscriptionStatus`,
  `BillingCycle`, `SubscriptionTransactionStatus`,
  `SubscriptionTransactionType`, `SubscriptionInvoiceStatus`,
  `SubscriptionCreditNoteStatus`; models
  `SubscriptionPlan`, `SubscriptionFeature`, `PlanFeature`, `Subscription`,
  `SubscriptionTransaction`, `SubscriptionInvoice`,
  `SubscriptionInvoiceItem`, `SubscriptionCreditNote`; tenant/invoice subscription relations/helpers.
- Plans/entitlements: `SubscriptionFeatureSeeder` and `SubscriptionPlanSeeder`
  (Free/Starter/Growth/Business, configurable prices/trials/limits such as
  `max_branches`, `max_staff`, `max_menu_items`, module flags) wired in
  `DatabaseSeeder`; demo tenant assigned active Starter subscription when none.
- Platform management: `Platform\SubscriptionController`,
  `App\Support\Subscriptions\SubscriptionService` (current/assign, period/price
  snapshot, expires previous current subscription, transaction recording and
  status updates with audit logging), routes `/platform/subscriptions`
  (index/store/show + transaction record/update), sidebar link, admin view for
  assigning/updating tenant plan/status/cycle/period dates, and per-tenant
  subscription detail view with transaction history/record/update actions.
- Subscription lifecycle enforcement (MVP): `SubscriptionLifecycleService` and
  `subscriptions:enforce-lifecycle` (hourly via `routes/console.php`) perform
  idempotent time-based transitions with audit logging
  (`subscription.lifecycle.transition`): trial expiry → expired, active period
  end → past due with default grace, grace end → suspended, and
  cancel-at-period-end/cancelled period end → expired. Ended billing periods now
  trigger idempotent issued invoice generation/ensure via
  `SubscriptionInvoiceService::ensureForCurrentPeriod()` during enforcement, and
  past-due unpaid invoices are synced to overdue status. Renewal/period
  advancement and dunning reminders remain pending.
- Subscription-aware workspace access (MVP): `ResolveTenantWorkspace` uses
  `SubscriptionService::accessState()` to enforce `SubscriptionStatus::allowsService()`
  for tenants with a subscription, returning `workspace.subscription-blocked`
  (403, data retained) while allowing recovery routes (`subscription.*`,
  `profile.edit/update`, `logout`). Tenants without subscription records remain
  allowed for back-compat.
- Subscription invoices (MVP): `SubscriptionInvoiceService` generates/issues
  invoices from the tenant's current subscription with concurrency-safe yearly
  numbering (`SS-INV-YYYY-######`, `subscription_invoice_sequences`), line-item
  snapshots, draft/issued flow, idempotent current-period ensure/generate, basic
  payment-state sync from succeeded subscription transactions (invoice-attributed,
  legacy-compatible, with overdue detection), and audit logging
  (`subscription.invoice.created`, `subscription.invoice.issued`,
  `subscription.invoice.payment_submitted`). Platform:
  `Platform\SubscriptionInvoiceController` and
  `resources/views/platform/subscriptions/invoices/{index,show,print}.blade.php`
  (`/platform/subscription-invoices`, per-tenant generate/issue/show/void/print, linked
  from tenant subscription detail). Tenant: `Restaurant\SubscriptionInvoiceController`
  and `resources/views/restaurant/subscription/invoices/{index,show,print}.blade.php`
  (`/{tenant}/subscription/invoices`, + print/download) for issued/paid/overdue/void
  invoice visibility, detail, printable view, and manual provider-agnostic payment
  submission (`POST .../invoices/{invoice}/pay`, `subscriptions.manage`) recorded
  as pending until platform verification. Automated period-end invoice generation
  and overdue sync are hooked into lifecycle enforcement.
- Subscription credit notes (MVP): `SubscriptionCreditNoteService` with yearly
  numbering (`SS-CN-YYYY-######`, `subscription_credit_note_sequences`), draft/issue/
  void-draft workflow, creation-time line-item snapshots/allocation against invoice
  items (`subscription_credit_note_items`) — proportional by default or optional
  manual/per-line `item_amounts` at creation with per-line ownership/non-negative/
  remaining caps and summed total (fallback proportional when absent) — platform
  create/issue/void/show/print/download (`Platform\SubscriptionCreditNoteController`,
  `platform.subscriptions.credit-notes.*`, per-line inputs on platform invoice detail),
  tenant issued/void visibility + show/print/download
  (`Restaurant\SubscriptionCreditNoteController`, `restaurant/subscription/credit-notes`),
  invoice linkage/listing from invoice detail, and audit logging
  (`subscription.credit_note.created/issued/voided`). Issuing records a succeeded
  invoice-linked credit adjustment transaction (`payment_provider=credit_note`,
  credit-note/invoice metadata) via `SubscriptionService` so
  `SubscriptionInvoiceService::syncPaymentState()` settles balances/renewal coupling
  consistently. Supports credits against outstanding balance and paid-invoice
  refund/credit-due credit notes (non-balance-affecting adjustment metadata,
  capped to remaining paid amount); issued credit notes are immutable in this MVP.
  Refund-due issuance records `credit_issued` ledger entries.
- Credit-balance ledger/application (MVP): `subscription_credit_ledger_entries`
  migration/model (`SubscriptionCreditLedgerEntry`) and
  `SubscriptionCreditLedgerService` (locked balance-after recording with audit)
  track tenant credit balances. Platform/tenant can apply available credit to
  outstanding invoices via `apply-credit` actions (succeeded invoice-linked
  adjustment `payment_provider=account_credit`, `source=tenant_credit_application`
  + negative `credit_applied` ledger entry) with balance/due caps/validation.
  Platform subscription/invoice and tenant subscription/billing/invoice views
  expose credit balance and ledger history.
  Remaining: binary PDF export package decision and tenant/provider-integrated
  refund execution flows.
- Tenant subscription view: `Restaurant\SubscriptionController` and
  `restaurant/subscription/index` (`GET /{tenant}/subscription`,
  `subscriptions.view`) showing current plan/status/period, usage vs limits,
  and plan entitlements; sidebar link added.
- Tenant billing history (MVP): `GET /{tenant}/subscription/billing`
  (`subscriptions.view`) showing subscription transaction history (type, amount,
  status, provider reference, date) and billing summary totals via
  `Restaurant\SubscriptionController@billing` and
  `resources/views/restaurant/subscription/billing.blade.php`; linked from the
  subscription page and to invoices.
- Basic entitlement enforcement: `App\Support\Subscriptions\SubscriptionEnforcer`
  integrated into branch creation, staff invitation, and menu item creation
  (server-side validation when plan limits reached; tenants without a
  subscription currently unenforced for back-compat). Reports access is gated
  by the `reports` plan feature entitlement (`ReportController`).
- Essential restaurant reports: `Restaurant\ReportController` +
  `restaurant/reports/index` (`GET /{tenant}/reports`, `reports.view`) with
  date/branch filters, gross sales (excl. cancelled/rejected), order
  counts/averages, orders by status/type, top items; financial sections
  (payments by method, refunds, outstanding, recent shifts) require
  `reports.financial.view`.

## Incomplete features

- Realtime push: `laravel/reverb`, Laravel Echo/Pusher client, published Reverb
  config, `.env.example` Reverb/Vite keys, private-channel authorization, stable
  event names, immediate/resilient broadcasting and KDS push-with-polling-fallback
  are in place. Run `php artisan reverb:start` and build Vite with `VITE_REVERB_*`
  values for the deployment environment.
- Phase 6 gaps: tenant-configurable payment method management UI, online/mobile
  payment gateway integrations, payment capture flow embedded in POS, richer
  split-tender UX, thermal printer/ESC-POS integration, and fiscal/TRA receipt
  compliance (current receipts are operational/non-fiscal only).
- Phase 7 gaps (reduced): automated provider/gateway reconciliation and richer
  collection flows, tenant/provider-integrated refund execution flows,
  out-of-band billing channels and configurable notification cadence/schedule/preferences,
  broader renewal-cycle orchestration edge cases, finer-grained subscription status
  UX/policies, and broader entitlement/feature enforcement (beyond reports/limits).
  Plan CRUD/versioning, upgrades/downgrades with adjustment-only proration,
  canonical subscription state plus scheduled-change lifecycle application,
  CSV/XLSX/PDF reporting, category/cashier/discount/cancelled/refund/shift reports,
  and ApexCharts dashboards are now implemented. Transaction
  recording/status-update service, tenant billing history, platform transaction
  management UI, tenant manual invoice payment submission (pending, provider-agnostic),
  idempotent lifecycle expiry/grace enforcement with automated period-end invoice
  generation and overdue sync, MVP subscription invoices (platform/tenant +
  printable/downloadable HTML + pay/apply-credit), MVP subscription credit notes
  (platform/tenant, draft/issue/void-draft/edit, proportional/manual-per-line item
  snapshots, outstanding-balance settlement, paid-invoice refund-due recording),
  MVP credit-balance ledger/application (refund-due issuance + apply credit to
  outstanding invoices with balance/ledger UI), and MVP subscription-aware
  workspace access gating are in place.
- Phase 8 — integrations, security hardening, QA.
- Phase 9 — production deployment & pilot.
- Table sessions now support open/close/transfer/merge/move with explicit statuses
  and paid-and-served settlement rules. Coupons, approval thresholds, reasons and
  line-level discounts are enforced in POS.
- Branch/menu publication workflow, sync status/audit history, gallery metadata and
  branch-menu JSON APIs are in place; remaining branch operations work is broader
  multi-branch switching UX.
- Non-billing/general notifications, out-of-band billing channels/preferences and
  broader Eloquent API resources for other domains remain future work.

## Database tables created (49 migrations, all green)

| Table | Purpose |
|---|---|
| `users` | Accounts (platform + staff) |
| `cache`, `jobs` | Framework tables |
| `tenants` | Tenant root (slug, status, currency, timezone) |
| `restaurants` | Restaurant profile per tenant |
| `branches` | Branches (tenant_id + restaurant_id, code, slug) |
| `tenant_settings`, `branch_settings` | Key/value settings |
| `tenant_memberships` | User ↔ tenant membership (status = access source) |
| `membership_branches` | Branch assignment per membership |
| `roles`, `permissions`, `role_permissions` | RBAC catalogue |
| `membership_roles` | Tenant staff roles (pivot carries tenant_id) |
| `role_user` | Platform roles for users (ADR deviation) |
| `audit_logs` | Audit trail |
| `menu_categories` | Menu sections (tenant-scoped, soft-deletes) |
| `menu_items` | Menu products (tenant/category-scoped, soft-deletes) |
| `modifier_groups` | Choice groups (single/multiple, min/max, required) |
| `modifier_options` | Options within a modifier group (price adjustment) |
| `menu_item_modifier_groups` | Item ↔ modifier group pivot (tenant_id, sort) |
| `dining_tables` | Branch tables (capacity/area/status, soft-deletes) |
| `qr_tokens` | Table/branch QR tokens (hashed, revocable/expirable) |
| `table_sessions` | Table occupancy/session records |
| `orders` | Orders (type/source/status/payment/totals/tracking hash) |
| `order_items` | Order line snapshots (incl. `kitchen_status`) |
| `order_item_modifiers` | Selected modifier snapshots per line |
| `subscription_credit_note_items` | Credited line-item snapshots/allocation per credit note |
| `order_status_histories` | Order status audit/history |
| `branch_menu_availability` | Per-branch item availability/price/time overrides |
| `number_sequences` | Concurrency-safe per-tenant/branch/type/period numbering |
| `payment_methods` | Configurable/global payment methods |
| `cashier_shifts` | Cashier shift lifecycle and cash summary fields |
| `cash_movements` | Cash-in/out/drop movements per shift |
| `payments` | Order payment transactions |
| `refunds` | Payment refunds |
| `receipts` | Issued operational receipt snapshots |
| `subscription_plans` | SaaS subscription plans (pricing, trial, limits metadata) |
| `subscription_features` | Feature/entitlement catalogue for plans |
| `plan_features` | Plan ↔ feature entitlement values |
| `subscriptions` | Tenant subscription records (status, cycle, period, pricing snapshot) |
| `subscription_transactions` | Subscription billing/payment transactions and provider refs |
| `subscription_invoice_sequences` | Yearly concurrency-safe subscription invoice numbering |
| `subscription_invoices` | Subscription invoices (draft/issued/payment state snapshots) |
| `subscription_invoice_items` | Subscription invoice line-item snapshots |
| `notifications` | Laravel database notifications (billing/subscription in-app events) |

## Routes created (131)

- Guest: `/`, `login`, `logout`, `forgot-password`, `reset-password`,
  `no-workspace`.
- API: `POST /api/billing/webhooks/subscription` (token-protected billing reconciliation webhook).
- Platform (`auth` + `platform.admin`): `platform.dashboard`,
  `platform.tenants.*`, `platform.subscriptions.*` (index/store/show + tenant
  transaction record/update), `platform.subscriptions.invoices.*`
  (`/platform/subscription-invoices`, tenant invoice generate/show/issue/void/print).
- Public (rate-limited, no auth): `/menu/{token}` (+ cart/checkout/confirmation),
  `/track/{tracking}`.
- Workspace (`auth` + `tenant.workspace`, prefix `{tenant}`):
  `workspace.dashboard`, `profile.*`, `settings.*`, `branches.*` (+ branch QR),
  `staff.*`, `menu.categories/items/modifiers.*`, `tables.*` (+ table QR),
  `orders.index/show/transition`, `pos.index` + POS cart/checkout,
  `kitchen.index/data` + kitchen item status update,
  `orders.payments.store/refund`, `orders.receipt.issue`, `receipts.show`,
  `shifts.index/open/close/movement`, `subscription.index/billing`,
  `subscription.invoices.index/show/print/download/pay`, `notifications.index/read-all/read`, `reports.index`. (Subscription-gated
  workspace access allows `subscription.*`, profile, and logout during
  non-service states for recovery; tenants without subscriptions remain
  allowed for back-compat.)

## Controllers created

- `Auth/AuthController`
- `Platform/DashboardController`, `Platform/TenantController`, `Platform/SubscriptionController`, `Platform/SubscriptionInvoiceController`, `Platform/SubscriptionCreditNoteController` (+ `TenantPolicy`)
- `PublicMenu/MenuController`, `CartController`, `OrderController`, `TrackController`
- `Restaurant/DashboardController`, `ProfileController`, `BranchController`,
  `StaffController`, `SettingsController`, `MenuCategoryController`,
  `MenuItemController`, `ModifierGroupController`, `DiningTableController`,
  `QrCodeController`, `OrderController`, `PosController`, `KitchenController`,
  `PaymentController`, `CashierShiftController`, `ReceiptController`,
  `ReportController`, `SubscriptionController`, `SubscriptionInvoiceController`,
  `SubscriptionCreditNoteController`, `NotificationController`
- Concern: `Controllers/Concerns/AuthorizesWorkspacePermissions`

## Services / support created

No `app/Services` layer yet. Support classes:

- `App/Support/Tenancy/{TenantContext,TenantScope,BelongsToTenant}`
- `App/Support/Audit/AuditLogger`
- `App/Support/HasPublicId` (26-char ULID route keys)
- `App/Support/Settings/RestaurantSettings`
- `App/Support/Menu/{PublicQrResolver,PublicMenuBuilder}`
- `App/Support/Orders/{OrderPlacementService,OrderWorkflowService}`
- `App/Support/Kitchen/KitchenBoardService`
- `App/Support/Numbering/NumberSequenceService`
- `App/Support/Payments/PaymentService`
- `App/Support/Shifts/CashierShiftService`
- `App/Support/Receipts/ReceiptService`
- `App/Support/Subscriptions/{SubscriptionService,SubscriptionEnforcer,SubscriptionLifecycleService,SubscriptionInvoiceService,SubscriptionCreditNoteService,SubscriptionNotificationService,SubscriptionBillingWebhookService}`
- `App/Notifications/Billing/*` (DB notifications: issued/due-soon/overdue/payment-submitted/paid, deduped)

Console: `App/Console/Commands/EnforceSubscriptionLifecycle` (`subscriptions:enforce-lifecycle`, scheduled hourly in `routes/console.php`).

Middleware: `ResolveTenantWorkspace`, `EnsurePlatformAdmin`,
`RedirectIfAuthenticated`.

## Views created (70 blade files)

- `auth/`: layout, login, forgot-password, reset-password, no-workspace
- `layouts/`: base, platform, restaurant
- `platform/`: dashboard; `tenants/*`, `subscriptions/{index,show}`, `subscriptions/invoices/{index,show,print}`, `subscriptions/credit-notes/{show,print}`
- `public/`: `menu/{layout,show,cart,confirmation}`, `track/show`
- `restaurant/`: dashboard, profile; `branches/*`, `staff/index`,
  `settings/edit`, `menu/{categories,items,modifiers}/*`, `tables/*` (+ qr_print),
  `orders/{index,show}`, `pos/index`, `kitchen/index`, `shifts/index`,
  `reports/index`, `subscription/{index,billing}`, `subscription/invoices/{index,show,print}`, `notifications/index`, `receipts/show`
- `workspace/`: suspended, pending, subscription-blocked

## Tests completed

`php artisan test` — **118/118 passing, 655 assertions** (sqlite `:memory:`).

- `Tests/Feature/Auth/LoginTest` (5)
- `Tests/Feature/Tenancy/WorkspaceIsolationTest` (10)
- `Tests/Feature/Menu/MenuManagementTest` (7), `TableManagementTest` (4)
- `Tests/Feature/PublicMenu/PublicMenuTest` (5): valid/revoked token, server-side
  pricing/unavailable rejection, cart+checkout+idempotency, tracking
- `Tests/Feature/Orders/OrderWorkflowTest` (5): view, full lifecycle, invalid
  transition, role-gated completion, cross-tenant 404
- `Tests/Feature/Pos/PosTest` (4): POS view, create-with-modifiers,
  confirm-and-send-to-kitchen, kitchen-staff forbidden
- `Tests/Feature/Kitchen/KitchenDisplayTest` (3): board/data view, item progress
  with order auto-sync, invalid item transition rejected
- `Tests/Feature/Payments/PaymentProcessingTest` (5): full payment + receipt
  issue/show, partial/multiple payments, overpayment/over-refund rejection,
  unauthorized access, shift open/close/summary with cash payment
- `Tests/Feature/Platform/PlatformSubscriptionTest` (6)
- `Tests/Feature/Reports/ReportsTest` (4)
- `Tests/Feature/Invoices/SubscriptionInvoiceTest` (14)
- `Tests/Feature/Subscriptions/SubscriptionCreditNoteTest` (10), `SubscriptionCreditLedgerTest` (6), `SubscriptionLimitTest` (2), `TenantBillingHistoryTest` (4), `TenantSubscriptionViewTest` (2), `SubscriptionLifecycleEnforcementTest` (8), `SubscriptionWorkspaceAccessTest` (4), `Tests/Feature/Notifications/BillingNotificationTest` (4)
- `Tests/Feature/Api/SubscriptionBillingWebhookTest` (4)
- `Tests/Feature/ExampleTest`, `Tests/Unit/ExampleTest` (2)

Code style: `vendor/bin/pint` clean.

## Known environment notes

- Local MySQL (XAMPP, `digmenuDB`) is usable for dev; `php artisan migrate:fresh --seed` completes successfully. `.env` targets MySQL — do not commit env changes. Automated tests run on sqlite `:memory:` per `phpunit.xml`.
- MySQL migration fixes applied: `2026_11_18_000030`–`000041_*` renamed to `180030`–`180041_*` for FK dependency order; short explicit FK names in credit-note-items/credit-ledger migrations for identifier-length limits.
- `BROADCAST_CONNECTION` defaults to `null`/log; Reverb/Echo packages and keys
  not installed/configured (realtime events/channels implemented, push transport
  pending).
- Demo logins (password `password`): `platform@saolaserve.test`,
  `owner@saolabistro.test`, `manager@saolabistro.test`,
  `cashier@saolabistro.test`, `kitchen@saolabistro.test`; workspace slug
  `saola-bistro`. Manual dev: `php artisan serve` → `http://127.0.0.1:8000`.
