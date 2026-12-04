# TamuTap — Current System Documentation

_Last verified: 2026-12-03 from the working tree at `/Applications/XAMPP/xamppfiles/htdocs/myDigMenu`._

This document is the current-state system overview. Older design documents in `docs/` remain useful for requirements and intent, but several contain stale counts and SaolaServe-era naming.

## 1. System snapshot

| Item | Current state |
|---|---|
| Product | TamuTap, a multi-tenant restaurant SaaS |
| Core workflows | QR menu, customer ordering, POS, table sessions, kitchen display, payments, receipts, reports, subscriptions |
| Target market/currency | Tanzania; default currency `TZS`; default timezone `Africa/Dar_es_Salaam` |
| Application | Laravel `13.43.0`, PHP `8.3` |
| Frontend | Blade, Bootstrap/Spark assets, Vite `8`, Tailwind CSS `4`, SweetAlert2, Laravel Echo/Pusher JS |
| Realtime | Reverb/Echo events and channels are implemented; local `.env` currently uses `BROADCAST_CONNECTION=log`, so push is disabled locally. Kitchen board also has AJAX polling fallback |
| Database | MySQL `digmenuDB` in local XAMPP; 64 migrations |
| Routes | 154 application routes plus vendor routes |
| Tests | `php artisan test --compact`: 214 passed, 1,149 assertions |

## 2. Product capabilities

### Platform SaaS administration
- Tenant, subscription plan, subscription, invoice, and credit-note management under `/platform`.
- Platform role guard via `EnsurePlatformAdmin`.
- Billing webhook endpoint at `POST /api/billing/webhooks/subscription`.
- Audit logging for important operational and billing actions.

### Restaurant workspace
- Dashboard, tenant profile, branches, staff memberships, roles, settings, and subscription recovery routes.
- Menu categories, items, modifiers, images, availability, and branch publication.
- Dining tables, QR tokens, and table sessions including open, close, transfer, merge, and move.
- Orders, POS, kitchen board, payments, refunds, receipts, cashier shifts, and reports.
- In-app notification centre for billing and operational notifications.

### Customer-facing flows
- Public QR menu at `/menu/{token}` with rate limiting.
- Session-based cart, checkout, order confirmation, and order tracking at `/track/{tracking}`.
- Server-side pricing snapshots, modifier validation, and idempotent placement.
- Public menu respects branch availability, publication state, and tenant operational status.

## 3. Architecture map

```text
Browser / QR customer
    │
    ├── Public routes (/menu, /track) ── PublicMenu controllers ── Support services
    │
    └── Auth routes ── AuthController ── Platform admin or tenant workspace
                                      │
                                      ├── /platform ── Platform controllers
                                      └── /{tenant} ── ResolveTenantWorkspace
                                                       ── TenantContext / TenantScope
                                                       ── Restaurant controllers
                                                       ── Domain services
                                                       ── Eloquent models

Events / Reverb / Echo ── order and kitchen broadcasts
Billing webhook ── SubscriptionBillingWebhookService
Scheduler ── subscriptions:enforce-lifecycle
```

### Main directories

| Path | Purpose |
|---|---|
| `routes/web.php` | Web routes, model binders, guest/auth, platform, public, and tenant workspace groups |
| `routes/api.php` | Billing webhook and tenant menu API |
| `routes/channels.php` | Authorized broadcast channels for orders and kitchen |
| `app/Http/Controllers/Auth/` | Login, logout, forgot/reset password |
| `app/Http/Controllers/Platform/` | SaaS control centre |
| `app/Http/Controllers/Restaurant/` | Tenant workspace, menu, orders, POS, kitchen, reports, billing, notifications |
| `app/Http/Controllers/PublicMenu/` | QR menu, cart, checkout, confirmation |
| `app/Http/Middleware/` | Workspace resolution and platform admin guard |
| `app/Models/` | 43 Eloquent models |
| `app/Support/` | Domain services for tenancy, menu, orders, kitchen, tables, payments, reports, subscriptions |
| `app/Enums/` | Order, payment, kitchen, session, subscription, tenant, and membership states |
| `resources/views/` | Blade views and layouts |
| `resources/css/app.css` | Tailwind entry point and TamuTap theme tokens |
| `resources/js/` | Laravel bootstrap, Echo client, SweetAlert2 helpers |
| `public/spark-assets/` | Bootstrap/Spark admin assets and themed `main.css` |
| `database/migrations/` | Schema history |
| `database/seeders/` | Permissions, roles, payment methods, plans, and demo tenant |

## 4. Route surface

Representative route groups from `routes/web.php`:

| Group | Prefix/middleware | Representative named routes |
|---|---|---|
| Guest/auth | `/login`, `/forgot-password`, `/reset-password`; `guest` | `login`, `password.request`, `password.email`, `password.reset`, `password.update` |
| Session/account | `auth` | `logout`, `no-workspace` |
| Platform admin | `/platform`; `auth`, `platform.admin` | `platform.dashboard`, `platform.tenants.*`, `platform.subscription-plans.*`, `platform.subscriptions.*` |
| Public QR menu | `/menu/{token}`; `throttle:60,1` | `public.menu.show`, `public.menu.cart`, `public.menu.cart.add`, `public.menu.checkout`, `public.menu.confirmation` |
| Public tracking | `/track/{tracking}`; `throttle:60,1` | `public.track` |
| Tenant workspace | `/{tenant}`; `auth`, `tenant.workspace` | `workspace.dashboard`, `branches.*`, `staff.*`, `tables.*`, `menu.*`, `orders.*`, `pos.*`, `kitchen.*`, `reports.*`, `subscription.*`, `notifications.*` |
| Landing | `/` | `home`: public TamuTap landing page; shows dashboard CTA for authenticated users, sign-in CTA for guests |

API routes from `routes/api.php`:
- `api.billing.webhooks.subscription`
- `api.tenant.branches.menu.show`
- `api.tenant.branches.menu.publish`
- `api.tenant.branches.menu.publications`

## 5. Authentication, tenancy, and authorization

### Authentication
- Custom session auth lives in `app/Http/Controllers/Auth/AuthController.php`.
- Login is throttled; password reset endpoints are throttled separately.
- Non-login-capable users are rejected.
- Successful login records `last_login_at`, sanitizes unsafe intended URLs, and redirects platform admins to `/platform`, other users to their first active tenant slug, or `/no-workspace`.

### Tenant resolution
- `ResolveTenantWorkspace` resolves tenant context only from a verified active membership, never from the URL slug alone.
- Blocked states are handled explicitly: suspended tenant, pending/non-operational tenant, and subscription-blocked workspace.
- Subscription recovery routes, profile, and logout remain reachable when a workspace is subscription-blocked.
- The session branch is revalidated against the tenant.

### Data scoping
- `TenantContext` is request-scoped and holds the current tenant, membership, and branch.
- `TenantScope` is fail-closed: with tenant context it forces `tenant_id`; without context it emits `WHERE 1 = 0`.
- Tenant-owned models use `BelongsToTenant`.
- Route-model binders bypass the global scope where necessary, then verify ownership against the already-resolved tenant.

### Roles and permissions
- Global users relate to tenants through `TenantMembership`.
- Tenant roles are stored through `membership_roles`; platform roles through `role_user`.
- `TenantMembership` resolves permissions from assigned roles and can restrict branches.
- `Gate::before` maps permission slugs such as `orders.view` into Blade `@can` checks.
- Seeded RBAC contains 39 permissions and 12 system roles:
  - platform-super-admin, platform-support, owner, restaurant-administrator, restaurant-manager, branch-manager, cashier, waiter, kitchen-staff, bar-staff, accountant, auditor.

## 6. Domain model highlights

| Domain | Key models |
|---|---|
| Tenancy/access | `Tenant`, `Restaurant`, `Branch`, `TenantMembership`, `Role`, `Permission` |
| Menu | `MenuCategory`, `MenuItem`, `ModifierGroup`, `ModifierOption`, `MenuItemImage`, `BranchMenuAvailability`, `BranchMenuPublication` |
| Tables/QR | `DiningTable`, `QrToken`, `TableSession` |
| Orders | `Order`, `OrderItem`, `OrderItemModifier`, `OrderStatusHistory`, `Coupon` |
| Payments/cash | `Payment`, `Refund`, `Receipt`, `PaymentMethod`, `CashierShift`, `CashMovement`, `NumberSequence` |
| Subscriptions | `SubscriptionPlan`, `SubscriptionPlanVersion`, `Subscription`, `SubscriptionChange`, `SubscriptionTransaction`, `SubscriptionInvoice`, `SubscriptionCreditNote`, `SubscriptionCreditLedgerEntry` |
| Audit | `AuditLog` |

Most domain tables expose a unique 26-character `public_id` through `HasPublicId`. Money fields use `decimal(15,2)` with a `char(3)` currency. Order records store pricing, discount, and payment snapshots so historical orders remain stable when menus change.

## 7. Domain services

| Area | Service/responsibility |
|---|---|
| Tenancy | `TenantContext`, `TenantScope`, `BelongsToTenant`, `HasPublicId` |
| Audit | `Audit/AuditLogger` records actor, before/after values, IP, user agent, and request ID |
| Menu | `Menu/PublicQrResolver`, `PublicMenuBuilder`, `MenuPublicationService` |
| Orders | `Orders/OrderPlacementService`, `OrderWorkflowService`, `DiscountService` |
| Kitchen | `Kitchen/KitchenBoardService`: board query, item status transitions, order auto-progress, broadcasts |
| Tables | `Tables/TableSessionService`: open, close, move, transfer, merge |
| Payments | `Payments/PaymentService`: payment, refund, recalculation |
| Receipts/shifts | `Receipts/ReceiptService`, `Shifts/CashierShiftService` |
| Numbering | `Numbering/NumberSequenceService` |
| Reports | `Reports/ReportService`: summary, daily, items, payments, categories, cashiers, discounts, cancellations, refunds, shifts; CSV/XLSX/PDF exports |
| Settings | `Settings/RestaurantSettings` typed tenant settings access |
| Subscriptions | Plan, lifecycle, invoice, credit-note, credit-ledger, enforcement, webhook, and notification services |

## 8. Frontend and design system

### Styling stack
- Admin views use the Spark Admin Bootstrap theme deployed under `public/spark-assets/`.
- Vite loads `resources/css/app.css` and `resources/js/app.js` in layouts.
- Tailwind CSS 4 is configured CSS-first with `@theme` in `resources/css/app.css`.
- Both systems use the TamuTap palette.

### TamuTap palette

| Token | Hex | Use |
|---|---|---|
| Primary | `#E65100` | Primary actions, highlights, brand marks |
| Primary hover | `#BF360C` | Hover/pressed states |
| Primary soft | `#FFF3E0` | Soft surfaces, selected states |
| Background | `#FFFDF9`, `#FAFAFA` | Page and section backgrounds |
| Text | `#1F2937` | Primary text |
| Muted text | `#6B7280` | Secondary text |
| Success | `#2E7D32` | Paid/complete/success states |
| Success soft | `#E8F5E9` | Success surfaces |
| Border | `#E7E5E4` | Borders and dividers |

The orange palette is deliberate: it reads as food/appetite warmth rather than the heavier blue/grey SaaS look.

### Layouts
- `resources/views/welcome.blade.php`: public TamuTap landing page with hero, product mockup, feature grid, workflow, and CTA sections
- `resources/views/layouts/base.blade.php`
- `resources/views/layouts/platform.blade.php`
- `resources/views/layouts/restaurant.blade.php`
- `resources/views/auth/layout.blade.php`
- `resources/views/public/menu/layout.blade.php`

### Notifications
- `resources/js/notifications.js` provides `ttNotify`, `ttAlert`, `ttConfirm`, and `initFlashNotifications`.
- `resources/views/components/flash-messages.blade.php` converts session flash data into SweetAlert2 notifications.
- Legacy inline Bootstrap `.alert` blocks still exist in some views; they can coexist with the new toast layer until removed.

### Realtime
- Order and kitchen events implement `ShouldBroadcastNow`.
- `routes/channels.php` requires an operational tenant, subscription access, active membership, `orders.view`, and branch scope.
- `resources/js/bootstrap.js` configures Echo.
- The kitchen board at `resources/views/restaurant/kitchen/index.blade.php` uses Echo with AJAX polling fallback and has no manual Refresh button.
- Local `.env` uses `BROADCAST_CONNECTION=log`; set Reverb broadcast config to enable live push locally.

## 9. Database conventions

- 64 migrations under `database/migrations/`.
- Common shape: `id`, unique `char(26) public_id`, `tenant_id`, timestamps, often `softDeletes()`.
- Composite uniqueness such as `unique(['tenant_id', 'id'])` reinforces tenant ownership.
- Tenant tree: `tenants → restaurants → branches`.
- RBAC tables: `roles`, `permissions`, `role_permissions`, `membership_roles`, `role_user`, `membership_branches`.
- Menu tables: `menu_categories`, `menu_items`, `modifier_groups`, `modifier_options`, `menu_item_modifier_groups`, `menu_item_images`, `branch_menu_availability`, `branch_menu_publications`.
- Service tables: `dining_tables`, `qr_tokens` with hashed tokens, `table_sessions`.
- Order tables: `orders`, `order_items`, `order_item_modifiers`, `order_status_histories`, `coupons`.
- Payment tables: `payments`, `refunds`, `receipts`, `payment_methods`, `cashier_shifts`, `cash_movements`, `number_sequences`.
- Billing tables: plan, version, feature, subscription, change, transaction, invoice, credit-note, and credit-ledger tables.
- `audit_logs` is append-only with only `created_at`.
- `notifications` uses UUID primary keys and morphable `notifiable` columns.

## 10. Local development and operations

| Command | Purpose |
|---|---|
| `composer run setup` | Install PHP/JS dependencies, copy `.env`, generate key, migrate, build assets |
| `composer run dev` / `php artisan dev` | Run concurrent dev services: Reverb, server, queue listener, Pail, Vite |
| `php artisan serve` | Run the PHP dev server manually |
| `php artisan migrate:fresh --seed` | Reset local MySQL schema and seed demo data |
| `php artisan db:seed` | Seed permissions, roles, payment methods, plans, and demo tenant |
| `php artisan reverb:start` | Start Reverb for realtime push |
| `php artisan subscriptions:enforce-lifecycle` | Run subscription lifecycle transitions manually; scheduled hourly |
| `npm run dev` / `npm run build` | Vite dev server / production asset build |
| `php artisan test --compact` | Run full PHPUnit suite |
| `vendor/bin/pint --dirty --format agent` | Format changed PHP files |

Tests use SQLite `:memory:` via `phpunit.xml`; local application data uses MySQL `digmenuDB` on `127.0.0.1:3306`.

The working tree has no `.git` directory, so `vendor/bin/pint --dirty --format agent` cannot run here. Format changed PHP files explicitly, for example `vendor/bin/pint routes/web.php tests/Feature/ExampleTest.php --format agent`.

Demo users use password `password`:
- `platform@saolaserve.test`
- `owner@saolabistro.test`
- `manager@saolabistro.test`
- `cashier@saolabistro.test`
- `kitchen@saolabistro.test`

## 11. Verification status

- `php artisan test --compact`: **214 passed, 1,149 assertions**.
- Narrow public-menu regression: **11 passed, 62 assertions**.
- Landing page feature test: **1 passed, 3 assertions**.
- `npm run build`: Vite build completed with 8 modules transformed.
- Public menu Blade parse error at `resources/views/public/menu/layout.blade.php:79` was fixed by giving the inline `@if ... @endif` block valid Blade whitespace/directive boundaries.
- Reports `ONLY_FULL_GROUP_BY` issue was fixed in `app/Support/Reports/ReportService.php` using `MAX(COALESCE(NULLIF(order_items.category_name,''),'Uncategorized'))`.
- Migration fixes covered long MySQL identifier names and MariaDB-generated column syntax.

## 12. Known inconsistencies and maintenance notes

- `README.md` is still stock Laravel and lacks project-specific setup instructions.
- `composer.json` still describes the project as `laravel/laravel`.
- `.env.example` still uses `APP_NAME=Laravel`, SQLite defaults, and `localhost:8000`.
- Active `.env` uses TamuTap, MySQL `digmenuDB`, and the XAMPP public URL.
- Several docs still use SaolaServe in filenames and body text.
- Some older docs report stale counts: 49 migrations, 131 routes, 27 permissions, and 118 tests. Current values are 64 migrations, 154 routes, 39 permissions, and 214 tests.
- `docs/PROJECT_CONTINUATION_STATUS.md` claims Reverb is not installed; that is stale. Reverb/Echo are installed and wired, but local broadcast config currently uses `log`.
- Docs describing the frontend as Bootstrap/jQuery only are stale; the active stack includes Spark Bootstrap, Vite 8, Tailwind 4, SweetAlert2, and Echo.
- `docs/PROJECT_CONTINUATION_STATUS.md` references a TamuTap-named database design document, but the file on disk is `docs/SS-DDD-003-SaolaServe-Database-Design-Document.md`.
- Stray zero-byte root files named from shell redirects (`name('subscription.invoices.pay')`, `name('subscriptions.invoices.download')`, `name('subscriptions.invoices.print')`) should be removed during cleanup.

## 13. Related documentation

- Requirements and model: `docs/business_req_commecial_model_buz_req.md`
- Architecture: `docs/SS-SATD-002-SaolaServe-System-Architecture-Technical-Design.md`
- Database design: `docs/SS-DDD-003-SaolaServe-Database-Design-Document.md`
- API specification: `docs/SS-API-004-SaolaServe-API-Specification-Document.md`
- UI/UX specification: `docs/SS-UIUX-005-SaolaServe-UI-UX-Design-Specification.md`
- Feature status: `docs/FEATURE_STATUS.md`
- Testing plan: `docs/SS-TST-007-SaolaServe-Software-Testing-and-QA-Plan.md`
- Deployment/operations: `docs/SS-DEP-008-SaolaServe-Deployment-DevOps-Infrastructure-Operations-Guide.md`
