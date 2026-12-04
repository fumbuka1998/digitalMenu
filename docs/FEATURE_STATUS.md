# TamuTap — Feature Status

_Last updated: 2026-11-20 (codebase inspection; MVP state)_

This document summarizes features that are currently implemented/working in the application and items that are partial, missing, or not yet verifiable in the local environment.

## Environment / run status (local)

| Item | Status | Notes |
|---|---|---|
| Laravel app (PHP 8.3 / Laravel 13.x) | Working | App boots; `php artisan serve` works. |
| MySQL (`digmenuDB`, XAMPP) | Working | `php artisan migrate:fresh --seed` completes (49 migrations) after migration-order/FK fixes. `.env` unchanged. |
| Automated tests | Working | `php artisan test --compact`: **118 passed, 655 assertions** (sqlite `:memory:` per `phpunit.xml`). |
| Demo seed data | Working | Platform/tenant/users/branches/menu sample/payment methods/subscription plan data seeded by `db:seed`. |
| Login redirect to `sw.js` | Fixed (app-side) | Login and guest-redirect now ignore unsafe intended URLs (e.g. `sw.js`, static asset paths) and fall back to the user’s default dashboard/workspace. If a browser still has an old service worker registered for the same origin, clear site data/unregister SW in browser devtools. |

**Local access (default):** `http://127.0.0.1:8001` (use your running port)  
**Demo credentials (password `password`):** `platform@saolaserve.test` (`/platform`), `owner@saolaserve.test`/`owner@saolabistro.test` (`/saola-bistro`) — use seeded emails `platform@saolaserve.test`, `owner@saolabistro.test`, `manager@saolabistro.test`, `cashier@saolabistro.test`, `kitchen@saolabistro.test`.

## Working / implemented features (MVP)

### Authentication & access
- **Login/logout/forgot-reset password flows** — Blade auth screens and controllers.
- **Role-based access** — Platform admin area and tenant workspace access with permissions/gates/middleware; workspace membership/tenant resolution.
- **Workspace scoping** — Tenant-aware routing/binding and scoped data access patterns (fail-closed scope with explicit bypass where required for public/platform flows).
- **No-workspace / access states** — Handling for users without active workspace and subscription-blocked workspace recovery routes where implemented.

### Platform admin
- **Tenant/subscription management (MVP)** — Platform subscription views/actions, per-tenant subscription detail, transaction record/update, invoice generate/issue/void/list/detail/print/download (HTML), credit note create/edit-draft/issue/void/show/print/download, and apply available tenant credit to outstanding invoices.
- **Audit-aware operational actions** — Key billing/subscription actions recorded via services/audit logging patterns used in project.

### Restaurant workspace — configuration & menu
- **Dashboard and profile/settings** — Restaurant/tenant settings management (business/contact/tax/service/order/language related settings as implemented).
- **Branches** — Branch CRUD/management foundations.
- **Staff/memberships/roles (MVP)** — Staff/invitation and role/permission assignment foundations within workspace constraints.
- **Menu management** — Categories, items, modifier groups/options CRUD and assignment; validation/ownership checks; availability/pricing fields as implemented.
- **Dining tables & QR codes** — Table CRUD, QR token generation/revocation (hashed tokens), download/print flows, branch/table QR support.

### Public QR menu & customer ordering
- **Public menu browse** — Token-based public menu access (`/menu/{token}`) without staff auth, with operational checks.
- **Cart & checkout** — Session cart add/update/remove/clear and order placement from public QR flow.
- **Order confirmation/tracking** — Confirmation and tracking by tracking token/hash; customer-visible order status (e.g. Pending until staff processes).
- **Server-side pricing/validation** — Order pricing snapshots, modifier validation, idempotency handling in placement flow.

### Order management, POS & kitchen (MVP)
- **Staff order management** — Order listing/detail, status history, and workflow transitions (accept/confirm/prepare/ready/served/complete/cancel/reject as permitted).
- **POS (MVP)** — Branch-aware cart, category/item/modifier selection, dine-in/takeaway/counter flow, table selection, place order and optional send-to-kitchen flow (permission/role dependent).
- **Kitchen Display System (KDS, MVP)** — Branch-aware board, active kitchen-relevant statuses, item details/modifiers/notes/timers, item kitchen-status updates with order sync; data endpoint for polling fallback.
- **Important operational behavior** — Public QR orders are created as **Pending**; they appear on the kitchen board after staff confirms/sends them into kitchen-relevant statuses and when the correct branch is selected.

### Payments, shifts & receipts (Phase 6 MVP)
- **Payment/refund recording** — Payment service flows, order payment/refund actions with validations (e.g. overpayment/over-refund guards).
- **Cashier shifts & cash movements** — Open/close shifts, movement recording, summaries.
- **Receipts (non-fiscal)** — Receipt issuing/viewing/printing support for operational use; numbering utilities in place.

### Subscriptions, billing & reporting (Phase 7 MVP slice)
- **Subscription plans/features/entitlements (seeded MVP)** — Plan/feature data model, plan assignment, limits/feature checks via enforcer/services (with back-compat behavior where no subscription record exists).
- **Subscription lifecycle enforcement (MVP)** — Scheduled/time-based transitions and related hooks (command/scheduler wiring), invoice period hooks/overdue sync behaviors as implemented.
- **Subscription invoices (MVP)** — Invoice schema/numbering/generation/issue/void/sync, tenant and platform views, printable/downloadable HTML export, linked transactions, manual provider-agnostic payment submission (pending verification), overdue/outstanding handling.
- **Subscription credit notes (MVP)** — Draft/issue/void-draft flow, yearly numbering, line-item allocation (proportional/manual-per-line with caps), linked invoice settlement/refund-due handling, platform/tenant views/print/download (HTML).
- **Credit-balance ledger/application (MVP)** — Tenant credit ledger entries, refund-due credit issuance to ledger, apply available credit to outstanding invoices with caps/adjustment transaction + ledger entry; balances/history exposed in billing/invoice UIs.
- **Tenant billing UI** — Subscription page, billing history/transactions/summary, invoice list/detail/pay/apply-credit, credit balance/ledger visibility.
- **Billing notifications (MVP)** — In-app database notifications for billing events (issued/due-soon/overdue/paid/payment-submitted etc., deduped where implemented), notification center/read actions, dashboard/navbar indicators.
- **Billing webhook/reconciliation hook (MVP, generic)** — Token-protected endpoint for idempotent provider-reference transaction handling/settlement sync (provider-specific signatures/integrations not complete).
- **Reports (MVP)** — Essential operational/sales reports with filters and permission gating (including financial sections gated by `reports.financial.view`).
- **Plan lifecycle and proration** — Plan CRUD/versioning, canonical subscription identity, scheduled downgrades applied at period end, adjustment-only proration, and cancellation safeguards.
- **Advanced reporting** — CSV/XLSX/PDF exports, catalogue/report pages, charts, and category/cashier/discount/cancelled/refund/shift reports.
- **Realtime infrastructure** — Reverb/Echo configuration, channel authorization, stable broadcast event names, and KDS push with polling fallback.
- **Operational controls** — Table-session transfer/merge/move/settlement rules, discount approval/reasons/coupons/line discounts, and branch-menu publication with gallery metadata and APIs.

## Partial / limited / requires manual flow

| Area | Status | Details |
|---|---|---|
| QR customer ordering → kitchen visibility | Partial by design | Orders enter as **Pending**; staff must confirm/transition (and be on correct branch in KDS) before items appear as kitchen work. |
| Realtime kitchen/order updates | Implemented | Reverb/Echo private channels, stable event names, immediate broadcasting, and KDS push with polling fallback are wired; runtime requires `reverb:start` plus Vite `VITE_REVERB_*` values. |
| Subscription access enforcement | Partial | Workspace gating and basic limits/features enforced for key flows; broader module/feature enforcement and finer UX/product policies still needed. |
| Billing collection/reconciliation | Partial | Manual/provider-agnostic submission and generic webhook hook exist; provider-specific gateways, signed callbacks, checkout/initiation, and richer reconciliation pending. |
| Credit/refund handling | Partial | Credit notes and credit-balance ledger/application to invoices implemented; **tenant/provider-integrated refund execution/cash-out flows** not implemented. |
| Invoice/credit note export | Partial | Printable and downloadable HTML views exist; report PDF/XLSX exports are implemented. Binary PDF for billing documents remains a separate follow-up. |
| Notifications | Partial | In-app DB notifications implemented; email rollout/templates/config and SMS/push providers, preferences/cadence controls pending. |

## Not working / not implemented yet

| Area | Status | Details |
|---|---|---|
| Binary PDF export (billing docs) | Not implemented | Report PDF/XLSX exports are live; billing-document PDF export remains a separate follow-up. |
| Tenant/provider-integrated refund execution | Not implemented | Refund-due/account-credit payout execution flows and provider integrations pending (product/integration decisions). |
| Provider-specific payment gateway integrations | Not implemented | Online/mobile gateway adapters, signed webhook verification, payment initiation/checkout, richer settlement reconciliation. |
| Broader entitlement enforcement | Not implemented | Many module/feature gates beyond current limits/reports remain. |
| Phase 6 follow-ups | Not implemented | Tenant-configurable payment method UI, POS-embedded capture, richer split-tender UX, thermal/ESC-POS, fiscal/TRA-compliant receipts. |
| Operational/product gaps | Reduced | Table-session lifecycle, POS discount governance/coupons, branch/menu publication, gallery polish and branch-menu APIs are implemented; broader multi-branch switching UX and non-billing notification channels/preferences remain. |
| PWA/mobile app runtime features | Not implemented | No service worker/manifest app shell in `public/`; mobile/PWA spec items not delivered in runtime. |
| Phases 8–9 | Not started/ongoing | Integrations, security hardening, QA, production deployment & pilot.

## Quick verification checklist

- [ ] Login as `owner@saolabistro.test` / `password` → workspace dashboard loads (no redirect to `sw.js`).
- [ ] Public menu: create/generate a table QR in `/{tenant}/tables` → open `/menu/{token}` → place order (shows Pending on tracking).
- [ ] Staff orders: confirm/send pending order in `/{tenant}/orders` → appears in `/{tenant}/kitchen` for the correct branch.
- [ ] Billing: view `/{tenant}/subscription`, `/{tenant}/subscription/billing`, invoices/credit notes/credit application flows per permissions.
- [ ] Automated: `php artisan test --compact` (sqlite `:memory:`).
