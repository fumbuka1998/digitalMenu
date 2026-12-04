
# SAOLASERVE
# IMPLEMENTATION ROADMAP, DEVELOPMENT PHASES & SPRINT EXECUTION PLAN

| Document Information | Details |
|---|---|
| Product Name | TamuTap |
| Document Title | Implementation Roadmap, Development Phases & Sprint Execution Plan |
| Document ID | SS-IMP-012 |
| Version | 1.0 |
| Status | Development Planning Baseline |
| Date | 18 November 2026 |
| Prepared For | Saola Company Limited |
| Product Type | Multi-Tenant Digital QR Menu & Live POS SaaS |
| Initial Market | Tanzania |
| Primary Currency | TZS |
| Backend | Laravel |
| Database | MySQL |
| Frontend | Bootstrap 5, JavaScript, jQuery, AJAX |
| Realtime | Laravel Reverb, Laravel Echo, Redis |
| Architecture | Multi-Tenant Modular Monolith |

## 1. DOCUMENT PURPOSE

This document defines how TamuTap will be developed, tested, deployed and prepared for its first commercial pilot.

It converts the requirements and technical architecture into an executable development roadmap.

It establishes:

- Development phases and their objectives.
- Sprint sequencing and estimated durations.
- Module dependencies.
- Developer responsibilities and deliverables.
- Database and API implementation order.
- Testing and security checkpoints.
- Milestones and release gates.
- MVP completion criteria.
- Deployment and pilot preparation activities.

The roadmap is designed to reduce unnecessary rework by implementing foundational components before dependent business modules.

## 2. REFERENCE DOCUMENTS

This document must be used together with:

| Document ID | Document |
|---|---|
| SS-SRS-001 | Software Requirements Specification |
| SS-SATD-002 | System Architecture & Technical Design |
| SS-DDD-003 | Database Design Document |
| SS-API-004 | API Specification Document |
| SS-UIUX-005 | User Interface & User Experience Specification |
| SS-SEC-006 | Security Architecture & Implementation Specification |
| SS-TST-007 | Software Testing & Quality Assurance Plan |
| SS-DEP-008 | Deployment, DevOps & Infrastructure Operations Guide |
| SS-OPS-009 | Operations, Maintenance & Customer Support Manual |
| SS-UAT-010 | User Acceptance Testing & Pilot Deployment Plan |
| SS-BRD-011 | Business Requirements, Commercial Model & Product Roadmap |

Where implementation decisions conflict with approved architecture or requirements, the responsible technical lead must document the conflict and approve the resolution before implementation.

## 3. IMPLEMENTATION PRINCIPLES

### 3.1 Architecture principles

1. Build a modular monolith, not microservices, for the MVP.
2. Use Laravel as the primary backend framework.
3. Use MySQL as the primary transactional database.
4. Use Bootstrap 5 for the frontend.
5. Use jQuery and AJAX for interactive workflows.
6. Use Laravel Reverb and Echo for realtime communication.
7. Use Redis for caching, queues and realtime infrastructure where appropriate.
8. Implement tenant isolation from the beginning.
9. Keep business logic out of controllers.
10. Build reusable services, actions, policies and components.
11. Keep API endpoints versioned under `/api/v1`.
12. Make the application mobile-first and responsive.

### 3.2 Business principles

- Deliver a usable restaurant product before adding advanced features.
- Prioritize order accuracy, operational speed and reliability.
- Keep the public QR menu simple for customers.
- Make POS workflows suitable for busy restaurant environments.
- Ensure the kitchen receives accurate order information.
- Preserve financial transaction history.
- Do not present operational receipts as TRA fiscal receipts.
- Validate commercial assumptions with real restaurants.

### 3.3 Development principles

- Every feature must have acceptance criteria.
- Every important business operation must have automated tests.
- Every tenant-owned query must respect tenant context.
- Every payment operation must protect against duplication.
- Every sprint must produce demonstrable functionality.
- No critical security defect may be ignored before production.

## 4. PROJECT DELIVERY STRATEGY

The recommended delivery strategy is an incremental 14-week MVP implementation.

This is a planning estimate, not a guaranteed delivery date. Actual duration depends on developer availability, integrations, design readiness and testing findings.

### 4.1 High-level phases

| Phase | Name | Estimated Duration |
|---|---|---:|
| 0 | Project preparation and technical setup | 1 week |
| 1 | Application foundation and multi-tenancy | 2 weeks |
| 2 | Restaurant configuration and menu management | 1 week |
| 3 | QR menu and customer ordering | 2 weeks |
| 4 | Order management and POS | 2 weeks |
| 5 | Kitchen display and realtime operations | 1 week |
| 6 | Payments, cashier shifts and receipts | 1 week |
| 7 | Reporting and SaaS subscriptions | 1 week |
| 8 | Integration, security and quality assurance | 1 week |
| 9 | Production deployment and pilot preparation | 1 week |
| **Total** | | **14 weeks** |

Some activities can run in parallel where dependencies permit.

### 4.2 Delivery milestones

| Milestone | Expected Outcome |
|---|---|
| M1 | Development environment and application foundation ready |
| M2 | Tenant isolation and user management working |
| M3 | Restaurant menu and QR generation working |
| M4 | Customers can submit QR orders |
| M5 | Staff can process orders through POS |
| M6 | Kitchen receives and updates orders |
| M7 | Payments and receipts working |
| M8 | Reports and subscription controls working |
| M9 | MVP passes internal testing |
| M10 | Production pilot environment ready |

## 5. DEVELOPMENT ENVIRONMENT

### 5.1 Required development tools

| Tool | Purpose |
|---|---|
| PHP | Backend development |
| Composer | PHP dependency management |
| Laravel | Application framework |
| MySQL | Relational database |
| Redis | Cache, queues and realtime infrastructure |
| Node.js and npm | Frontend asset management |
| Bootstrap 5 | UI framework |
| jQuery | Frontend interactions |
| Git | Version control |
| PHPUnit or Pest | Automated testing |
| Laravel Reverb | Realtime broadcasting |
| Laravel Echo | Browser realtime client |
| Postman or equivalent | API testing |
| Browser developer tools | Frontend debugging |
| Nginx | Production web server |

Versions must be selected based on Laravel compatibility and maintained security support at implementation time.

### 5.2 Environment separation

Maintain separate environments:

1. Local development.
2. Shared development or integration.
3. Staging/UAT.
4. Production.

Never use real production customer credentials or payment secrets in development.

### 5.3 Environment configuration

Maintain environment-specific configuration through environment variables.

Examples:

- Application URL.
- Database credentials.
- Redis credentials.
- Mail settings.
- Queue configuration.
- Reverb configuration.
- Storage configuration.
- Payment provider credentials.
- Application encryption key.

Never commit `.env` files or production secrets to Git.

## 6. GIT AND SOURCE CONTROL STRATEGY

### 6.1 Repository structure

Recommended repository:

`saolaserve`

Suggested branches:

| Branch | Purpose |
|---|---|
| main | Production-ready code |
| develop | Integrated development |
| feature/* | Individual features |
| bugfix/* | Bug fixes |
| hotfix/* | Urgent production fixes |
| release/* | Release preparation |

### 6.2 Branch workflow

1. Create a feature branch from `develop`.
2. Implement the assigned feature.
3. Run relevant automated tests.
4. Review the code.
5. Submit a pull request.
6. Merge into `develop` after approval.
7. Deploy to staging for integration testing.
8. Merge approved release changes into `main`.

### 6.3 Commit naming

Recommended conventions:

- `feat: add tenant registration`
- `feat: implement menu categories`
- `fix: prevent duplicate order submission`
- `security: enforce branch authorization`
- `test: add tenant isolation coverage`
- `refactor: extract order creation action`
- `docs: update API documentation`

## 7. PHASE 0 — PROJECT PREPARATION AND TECHNICAL SETUP

**Duration:** Week 1

### Objective

Prepare the development environment, repository, application skeleton and initial technical standards.

### Sprint 0 tasks

#### 7.1 Project initialization

- [ ] Create the TamuTap Git repository.
- [ ] Initialize the Laravel application.
- [ ] Configure the supported PHP version.
- [ ] Configure MySQL.
- [ ] Configure Redis.
- [ ] Configure frontend asset compilation.
- [ ] Install Bootstrap 5.
- [ ] Configure jQuery.
- [ ] Configure environment files.
- [ ] Configure application timezone and locale strategy.
- [ ] Configure logging.
- [ ] Configure automated testing.
- [ ] Establish code formatting standards.

#### 7.2 Application structure

Create logical application areas:

- Platform administration.
- Tenant administration.
- Restaurant operations.
- Public QR menu.
- POS.
- Kitchen.
- Payments.
- Reporting.
- Subscription management.

Suggested application organization:

`app/`

- `Actions/`
- `Enums/`
- `Events/`
- `Exceptions/`
- `Http/`
  - `Controllers/`
  - `Middleware/`
  - `Requests/`
  - `Resources/`
- `Jobs/`
- `Listeners/`
- `Models/`
- `Notifications/`
- `Policies/`
- `Services/`
- `Support/`

#### 7.3 Initial frontend structure

Create reusable layouts:

- Platform admin layout.
- Restaurant admin layout.
- POS layout.
- Kitchen display layout.
- Public QR menu layout.
- Authentication layout.

#### 7.4 Initial deliverables

- Working Laravel application.
- Configured database connection.
- Git repository.
- Basic authentication scaffolding.
- Initial frontend layouts.
- Test execution working.
- Development documentation.

**Exit criteria:** A developer can clone the repository, configure the environment, run migrations and launch the application locally.

## 8. PHASE 1 — APPLICATION FOUNDATION AND MULTI-TENANCY

**Duration:** Weeks 2–3

### Objective

Build the foundational SaaS structure and ensure each restaurant's data remains isolated.

### Sprint 1 — Tenant and platform foundation

#### 8.1 Platform administration

Implement:

- Platform administrator authentication.
- Platform dashboard shell.
- Tenant listing.
- Tenant creation.
- Tenant status management.
- Basic platform settings.
- Platform audit logging.

#### 8.2 Tenant management

Implement:

- Tenant registration.
- Restaurant profile.
- Business name.
- Business type.
- Contact information.
- Address and location.
- Default currency.
- Timezone.
- Language preferences.
- Tenant status.

#### 8.3 Tenant isolation

Implement:

- Tenant identification middleware.
- Tenant context service.
- Tenant-scoped database queries.
- Tenant-aware policies.
- Tenant-aware background jobs.
- Tenant-aware storage paths.
- Tenant isolation tests.

Tenant context must come from authenticated membership and validated application context. A client-supplied tenant identifier must never grant access by itself.

#### 8.4 Branch management

Implement:

- Create branch.
- Update branch.
- Activate/deactivate branch.
- Branch details.
- Branch-specific settings.
- Assign users to branches.

#### 8.5 Sprint 1 deliverables

- Platform administrator can create a restaurant tenant.
- Tenant owner can access their restaurant workspace.
- Tenant can create branches.
- Tenant data is isolated.
- Automated isolation tests pass.

### Sprint 2 — Staff, authentication and permissions

#### 8.6 Authentication

Implement:

- Login.
- Logout.
- Password reset.
- Password change.
- Session management.
- Login throttling.
- Account status validation.

#### 8.7 User management

Implement:

- Invite staff.
- Create staff accounts.
- Edit staff profiles.
- Activate/deactivate accounts.
- Assign branches.
- Assign roles.
- Revoke access.

#### 8.8 Roles and permissions

Initial roles:

- Platform Super Admin.
- Platform Support.
- Restaurant Owner.
- Restaurant Manager.
- Branch Manager.
- Cashier.
- Waiter.
- Kitchen Staff.
- Bar Staff.
- Inventory Manager.
- Accountant.
- Auditor.

Implement granular permission checks rather than relying only on role names.

#### 8.9 Audit trail

Capture important activities:

- Login attempts.
- User creation.
- Permission changes.
- Tenant changes.
- Branch changes.
- Menu changes.
- Order cancellation.
- Payment recording.
- Refunds.
- Configuration changes.

#### 8.10 Sprint 2 deliverables

- Staff management working.
- Role and permission system working.
- Branch-level access working.
- Authentication security implemented.
- Audit events recorded.

**Phase 1 exit criteria:** Tenant onboarding, branch management, authentication, user management and authorization are functional and tested.

## 9. PHASE 2 — RESTAURANT CONFIGURATION AND MENU MANAGEMENT

**Duration:** Week 4

### Objective

Allow restaurant administrators to configure their restaurant and manage the digital menu.

### Sprint 3 — Restaurant configuration and menu

#### 9.1 Restaurant settings

Implement:

- Restaurant profile.
- Logo upload.
- Cover image.
- Contact details.
- Business hours.
- Currency.
- Tax configuration fields.
- Service charge configuration.
- Default order settings.
- Language preferences.

Tax and service charge settings must be configurable and transparently represented. Do not assume every restaurant uses the same tax treatment.

#### 9.2 Menu categories

Implement:

- Create category.
- Edit category.
- Delete or archive category.
- Category description.
- Category image.
- Category ordering.
- Active/inactive status.

#### 9.3 Menu items

Implement:

- Create item.
- Edit item.
- Item description.
- Item image.
- Item price.
- Availability.
- Category assignment.
- Preparation information.
- Item display order.
- Featured item.
- Item archive.

#### 9.4 Modifier groups

Implement:

- Create modifier group.
- Add modifier options.
- Required/optional configuration.
- Minimum selections.
- Maximum selections.
- Additional option prices.
- Modifier availability.

Examples:

- Size: Small, Medium, Large.
- Add-ons: Cheese, Extra Meat, Extra Sauce.
- Drink options: Water, Juice, Soda.

#### 9.5 Menu validation

The backend must validate:

- Item belongs to the active tenant.
- Modifier group belongs to the correct tenant.
- Selected modifier options are active.
- Required modifier groups are completed.
- Selection limits are respected.
- Prices are calculated by the server.

#### 9.6 Sprint 3 deliverables

- Restaurant can configure its profile.
- Restaurant can manage categories.
- Restaurant can manage menu items.
- Restaurant can configure modifiers.
- Menu is correctly scoped to tenant and branch where applicable.

**Phase 2 exit criteria:** A restaurant can fully configure a basic menu without developer assistance.

## 10. PHASE 3 — QR MENU AND CUSTOMER ORDERING

**Duration:** Weeks 5–6

### Objective

Allow customers to access a restaurant's digital menu through QR codes and submit orders.

### Sprint 4 — Table management and QR generation

#### 10.1 Table management

Implement:

- Create table.
- Edit table.
- Table number or name.
- Seating capacity.
- Branch assignment.
- Table status.
- Table availability.
- Table archive.

#### 10.2 QR code generation

Implement:

- Generate restaurant QR code.
- Generate branch QR code where needed.
- Generate table-specific QR codes.
- Download QR code.
- Print QR code.
- Revoke and regenerate QR code.
- QR token validation.

Use cryptographically secure random public tokens. Do not expose sequential database identifiers as authorization tokens.

#### 10.3 Public QR routing

Example conceptual routes:

- `/menu/{public_token}`
- `/menu/{public_token}/cart`
- `/menu/{public_token}/orders`
- `/track/{public_order_token}`

Public tokens must be validated, revocable and rate-limited.

#### 10.4 Public menu interface

Implement:

- Restaurant branding.
- Restaurant name.
- Menu categories.
- Menu item cards.
- Item details.
- Item images.
- Modifier selection.
- Availability indicators.
- Mobile-responsive layout.
- Language switching.

#### 10.5 Sprint 4 deliverables

- Restaurant can create tables.
- Restaurant can generate table QR codes.
- Customers can scan and view menus.
- Public menu works on mobile browsers.
- Invalid or revoked tokens are rejected.

### Sprint 5 — Customer cart and order submission

#### 10.6 Shopping cart

Implement:

- Add item.
- Remove item.
- Change quantity.
- Select modifiers.
- Add item notes.
- Display subtotal.
- Display applicable charges.
- Display total.

#### 10.7 Order submission

Implement:

- Dine-in orders.
- Takeaway orders.
- Customer name or reference where appropriate.
- Table association.
- Order notes.
- Order item snapshots.
- Order number generation.
- Server-side price calculation.
- Order submission confirmation.

#### 10.8 Customer order tracking

Implement:

- Public order reference.
- Order status.
- Item summary.
- Order submission time.
- Basic progress display.

Do not expose internal staff details or sensitive restaurant information through public tracking endpoints.

#### 10.9 Duplicate order protection

Implement:

- Idempotency keys.
- Duplicate submission detection.
- Transaction-safe order creation.
- Validation of item availability.
- Recalculation of all prices.

#### 10.10 Sprint 5 deliverables

- Customers can add items to cart.
- Customers can submit orders.
- Restaurant staff can retrieve submitted orders.
- Duplicate submissions are controlled.
- Order totals are calculated by the server.

**Phase 3 exit criteria:** A customer can scan a QR code, browse a menu, select items and successfully submit an order.

## 11. PHASE 4 — ORDER MANAGEMENT AND POS

**Duration:** Weeks 7–8

### Objective

Enable restaurant employees to manage incoming orders and process sales through a point-of-sale interface.

### Sprint 6 — Order management

#### 11.1 Order dashboard

Implement:

- New orders.
- Pending orders.
- Confirmed orders.
- Preparing orders.
- Ready orders.
- Served orders.
- Completed orders.
- Cancelled orders.

#### 11.2 Order details

Display:

- Order number.
- Order type.
- Branch.
- Table.
- Items.
- Modifiers.
- Quantities.
- Notes.
- Subtotal.
- Charges.
- Total.
- Payment status.
- Order history.

#### 11.3 Order workflow

Implement controlled transitions:

`Draft → Pending → Confirmed → Preparing → Ready → Served → Completed`

Cancellation must be handled through authorized business rules.

The order state machine must remain separate from the payment state machine.

#### 11.4 Order actions

Implement:

- Accept order.
- Reject order where permitted.
- Update order status.
- Send to kitchen.
- Add permitted order notes.
- Cancel order with reason.
- View order history.

#### 11.5 Sprint 6 deliverables

- Staff can manage incoming orders.
- Order states are validated.
- Unauthorized transitions are rejected.
- Order history is available.
- Order changes are auditable.

### Sprint 7 — Point of Sale

#### 11.6 POS interface

Build a fast, touch-friendly POS interface.

Main layout:

- Category navigation.
- Menu item grid.
- Search.
- Cart panel.
- Quantity controls.
- Modifier selection.
- Customer/order information.
- Payment action.
- Order summary.

#### 11.7 POS workflows

Implement:

- Dine-in order.
- Takeaway order.
- Counter sale.
- Table selection.
- Item selection.
- Modifier selection.
- Quantity changes.
- Item notes.
- Order discounts with permission.
- Order submission.

#### 11.8 POS operational requirements

- Minimize unnecessary page reloads.
- Prevent accidental duplicate clicks.
- Show clear loading states.
- Display errors without losing the cart.
- Support tablet and desktop layouts.
- Make critical actions easy to reach.
- Confirm destructive operations.

#### 11.9 Sprint 7 deliverables

- Cashier can create a POS order.
- Waiter can create an order for a table.
- Staff can submit orders to kitchen.
- POS calculates totals correctly.
- Unauthorized discounts and cancellations are blocked.

**Phase 4 exit criteria:** Restaurant staff can process customer orders through the POS and manage the complete order lifecycle.

## 12. PHASE 5 — KITCHEN DISPLAY AND REALTIME OPERATIONS

**Duration:** Week 9

### Objective

Provide kitchen staff with a live view of orders requiring preparation.

### Sprint 8 — Kitchen Display System

#### 12.1 Kitchen interface

Implement:

- Kitchen dashboard.
- Incoming orders.
- Order number.
- Item details.
- Quantities.
- Modifiers.
- Special instructions.
- Order time.
- Preparation timer.
- Order status.

#### 12.2 Kitchen workflow

Implement:

`Received → Preparing → Ready`

The kitchen should be able to update individual items where item-level preparation is supported.

#### 12.3 Realtime communication

Implement:

- Laravel Reverb.
- Laravel Echo.
- Private tenant channels.
- Branch-specific channels.
- Authorized broadcasting.
- Event dispatching.
- Reconnection handling.
- AJAX fallback.

#### 12.4 Suggested events

- `OrderCreated`
- `OrderConfirmed`
- `OrderSentToKitchen`
- `KitchenItemStarted`
- `KitchenItemReady`
- `OrderReady`
- `OrderCancelled`

#### 12.5 Realtime reliability

MySQL remains the source of truth.

Realtime events must not be treated as the only record of an order. When a client reconnects, it must retrieve current order state from the API.

Use appropriate transaction-aware event dispatching so clients are not notified about transactions that later roll back.

#### 12.6 Sprint 8 deliverables

- Kitchen receives new orders.
- Kitchen staff can update preparation status.
- POS receives relevant updates.
- Realtime channels enforce tenant and branch access.
- AJAX fallback works.
- Reconnection restores current state.

**Phase 5 exit criteria:** A submitted order can move from POS/customer ordering to kitchen preparation and back to the service team.

## 13. PHASE 6 — PAYMENTS, CASHIER SHIFTS AND RECEIPTS

**Duration:** Week 10

### Objective

Provide reliable payment recording and basic financial operations.

### Sprint 9 — Payment and cashier operations

#### 13.1 Payment methods

Initial MVP:

- Cash.
- Manual mobile money recording.
- Bank transfer recording.

Automatic mobile money provider integration should be implemented only after the selected provider's technical, commercial and compliance requirements are verified.

#### 13.2 Payment management

Implement:

- Record payment.
- Partial payment.
- Multiple payments per order.
- Payment method.
- Transaction reference.
- Payment amount.
- Payment timestamp.
- Payment status.
- Payment history.
- Refund recording with authorization.

#### 13.3 Payment states

Maintain a separate payment state machine:

- Unpaid.
- Partially Paid.
- Paid.
- Refund Pending.
- Partially Refunded.
- Refunded.
- Failed.

#### 13.4 Financial integrity

- Use DECIMAL for monetary values.
- Never use floating-point arithmetic for financial calculations.
- Protect payment creation with database transactions.
- Prevent duplicate payment records.
- Do not overwrite original payment history.
- Record refunds as separate financial records.
- Maintain audit history.
- Reconcile order totals against payment records.

#### 13.5 Cashier shifts

Implement:

- Open shift.
- Opening cash amount.
- Cash sales.
- Non-cash sales.
- Cash expenses where authorized.
- Expected cash.
- Actual cash.
- Variance.
- Shift closing.
- Shift history.

#### 13.6 Receipts

Implement:

- Receipt number.
- Restaurant details.
- Branch details.
- Order number.
- Items.
- Quantities.
- Prices.
- Charges.
- Total.
- Payment details.
- Date and time.
- Cashier information.

Support 80mm thermal printing as the initial priority. Keep the layout adaptable to 58mm.

**Important:** These are operational receipts. They must not be presented as TRA fiscal receipts or as proof of fiscal compliance.

#### 13.7 Sprint 9 deliverables

- Payments can be recorded.
- Partial payments are supported.
- Refunds are recorded securely.
- Cashier shifts can be opened and closed.
- Receipt printing works.
- Payment and order totals can be reconciled.

**Phase 6 exit criteria:** A restaurant can complete a sale, record payment, print an operational receipt and close a cashier shift.

## 14. PHASE 7 — REPORTING AND SAAS SUBSCRIPTIONS

**Duration:** Week 11

### Objective

Provide restaurant owners with basic operational reports and establish subscription enforcement.

### Sprint 10 — Reports and subscriptions

#### 14.1 Restaurant reports

Implement:

- Daily sales.
- Weekly sales.
- Monthly sales.
- Orders by status.
- Orders by type.
- Sales by payment method.
- Best-selling items.
- Sales by category.
- Cashier performance.
- Discounts.
- Cancelled orders.
- Refunds.
- Cashier shift summaries.

#### 14.2 Reporting requirements

- Respect tenant context.
- Respect branch permissions.
- Support date filters.
- Support relevant exports.
- Use consistent financial definitions.
- Exclude cancelled and refunded amounts according to documented report rules.
- Prevent unauthorized report access.

#### 14.3 Subscription plans

Implement configurable plans.

Illustrative pricing hypotheses from the commercial plan:

| Plan | Proposed Monthly Price |
|---|---:|
| Free | TZS 0 |
| Starter | TZS 15,000 |
| Growth | TZS 35,000 |
| Business | TZS 65,000 |
| Enterprise | From TZS 120,000 |

These are proposed prices for market validation, not confirmed commercial prices.

#### 14.4 Subscription functionality

Implement:

- Create plan.
- Edit plan.
- Activate/deactivate plan.
- Assign tenant to plan.
- Trial period.
- Subscription start date.
- Renewal date.
- Payment status.
- Grace period.
- Upgrade.
- Downgrade.
- Cancellation.
- Suspension.
- Reactivation.

#### 14.5 Feature limits

Plan limits may control:

- Number of branches.
- Number of staff.
- Number of tables.
- Menu item limits.
- Reporting features.
- Advanced features.
- Support level.

Enforce limits on the backend, not only by hiding frontend buttons.

#### 14.6 Sprint 10 deliverables

- Restaurant reports are available.
- Platform administrator can manage subscription plans.
- Tenant subscription status is visible.
- Subscription restrictions are enforced.
- Billing events are recorded.

**Phase 7 exit criteria:** Owners can access essential reports and the SaaS platform can manage tenant subscriptions.

## 15. PHASE 8 — INTEGRATION, SECURITY AND QUALITY ASSURANCE

**Duration:** Week 12

### Objective

Verify that the complete MVP works as an integrated system and meets the security and quality requirements.

### Sprint 11 — System integration and testing

#### 15.1 Functional integration testing

Test complete workflows:

1. Create a tenant.
2. Create a branch.
3. Invite restaurant staff.
4. Configure restaurant settings.
5. Create categories and menu items.
6. Create tables.
7. Generate QR codes.
8. Scan a QR code.
9. Submit a customer order.
10. Receive the order in the restaurant workspace.
11. Send the order to kitchen.
12. Update preparation status.
13. Complete the order.
14. Record payment.
15. Print the receipt.
16. Review reports.

#### 15.2 Security testing

Verify:

- Tenant isolation.
- Branch authorization.
- Role and permission enforcement.
- Authentication protection.
- Session security.
- CSRF protection.
- XSS protection.
- SQL injection protection.
- IDOR prevention.
- QR token validation.
- File upload validation.
- WebSocket authorization.
- API rate limiting.
- Payment duplicate prevention.
- Audit logging.

#### 15.3 Financial testing

Verify:

- Item totals.
- Modifier prices.
- Discounts.
- Applicable charges.
- Partial payments.
- Multiple payments.
- Refunds.
- Payment status.
- Shift reconciliation.
- Report calculations.

#### 15.4 Performance testing

Measure:

- QR menu loading.
- POS order creation.
- Kitchen event delivery.
- Dashboard loading.
- Report generation.
- Concurrent user activity.

Performance targets from the architecture document should be measured and refined using realistic pilot data.

#### 15.5 Browser and device testing

Test:

- Desktop Chrome.
- Desktop Firefox.
- Safari where available.
- Android Chrome.
- iPhone Safari.
- Tablet browsers.
- Thermal printer workflows.

#### 15.6 Sprint 11 deliverables

- Automated test suite.
- Integration test report.
- Security test report.
- Performance test report.
- Defect register.
- Release candidate.

**Phase 8 exit criteria:** No unresolved critical defects, no unresolved high-severity security defects and all critical business workflows pass.

## 16. PHASE 9 — PRODUCTION DEPLOYMENT AND PILOT PREPARATION

**Duration:** Week 13–14

### Objective

Prepare production infrastructure and validate TamuTap with real restaurants.

### Sprint 12 — Production infrastructure

#### 16.1 Server preparation

Configure:

- Ubuntu LTS VPS.
- Nginx.
- PHP-FPM.
- MySQL.
- Redis.
- Laravel queue workers.
- Laravel Reverb.
- SSL certificates.
- Firewall.
- Secure SSH.
- Application storage.
- Scheduled tasks.
- Monitoring.

#### 16.2 Deployment process

Implement:

- Production environment variables.
- Database migration procedure.
- Asset compilation.
- Queue worker restart.
- Reverb service restart.
- Cache configuration.
- Storage permissions.
- Health checks.
- Deployment logging.

#### 16.3 Backup and recovery

Implement:

- Scheduled database backups.
- Offsite backup storage.
- Backup retention policy.
- Backup verification.
- Restore testing.
- Incident recovery procedure.

A successful backup job is not sufficient proof of recoverability. A restore test must be performed.

#### 16.4 Production readiness

- [ ] HTTPS working.
- [ ] Application error monitoring working.
- [ ] Queue workers running.
- [ ] Realtime service running.
- [ ] Database backups configured.
- [ ] Offsite backups verified.
- [ ] Production secrets secured.
- [ ] Admin accounts secured.
- [ ] Rate limits configured.
- [ ] Monitoring alerts configured.
- [ ] Restore procedure documented.

### Sprint 13 — Pilot onboarding and release

#### 16.5 Pilot restaurant selection

Target five restaurant types:

1. Café.
2. Medium-sized restaurant.
3. Fast-food business.
4. Lounge or bar.
5. Hotel restaurant.

Selection should prioritize businesses willing to test the system and provide structured feedback.

#### 16.6 Restaurant onboarding

For each pilot restaurant:

- Create tenant.
- Create branch.
- Configure business profile.
- Upload logo.
- Add menu categories.
- Add menu items.
- Configure modifiers.
- Create tables.
- Generate QR codes.
- Create staff accounts.
- Assign roles.
- Train restaurant employees.
- Test customer ordering.
- Test POS.
- Test kitchen workflow.
- Test payment recording.
- Test receipt printing.

#### 16.7 Pilot monitoring

Track:

- Orders created.
- Orders completed.
- Failed orders.
- Duplicate orders.
- Payment discrepancies.
- QR menu usage.
- POS usage.
- Kitchen response time.
- System errors.
- Support requests.
- User satisfaction.

#### 16.8 Pilot release deliverables

- Production MVP.
- Onboarded pilot restaurants.
- Training materials.
- Support process.
- Pilot monitoring dashboard.
- Known issues register.
- Pilot evaluation report.

**Phase 9 exit criteria:** Pilot restaurants can use the production application for real operational workflows with documented support and recovery procedures.

## 17. MODULE DEPENDENCY MATRIX

Development must respect module dependencies.

| Module | Depends On |
|---|---|
| Platform administration | Authentication, platform permissions |
| Tenant management | Authentication, tenant foundation |
| Branch management | Tenant management |
| Staff management | Tenant, branch, authentication |
| RBAC | Authentication, users |
| Restaurant settings | Tenant, branch |
| Menu categories | Tenant, branch |
| Menu items | Categories, tenant |
| Modifiers | Menu items, tenant |
| Table management | Tenant, branch |
| QR generation | Tables, public token service |
| Public menu | Restaurant settings, menu |
| Customer cart | Public menu, modifiers |
| Customer orders | Cart, menu, pricing engine |
| Order management | Orders, permissions |
| POS | Menu, tables, orders |
| Kitchen display | Orders, realtime infrastructure |
| Payments | Orders, financial services |
| Cashier shifts | Users, branches, payments |
| Receipts | Orders, payments, restaurant settings |
| Reporting | Orders, payments, shifts |
| Subscriptions | Tenant, plan management |
| Feature enforcement | Subscription, permissions |
| Audit logs | Core application events |

Do not implement dependent features using temporary shortcuts that bypass the underlying module's authorization or data model.

## 18. DEVELOPMENT TASK BREAKDOWN BY MODULE

### 18.1 Authentication module

Backend:
- Authentication controllers.
- Login requests.
- Password reset requests.
- Authentication services.
- User policies.
- Session management.

Frontend:
- Login page.
- Forgot password.
- Reset password.
- Account status messages.

Tests:
- Valid login.
- Invalid login.
- Rate limiting.
- Disabled account.
- Unauthorized access.

### 18.2 Tenant module

Backend:
- Tenant model.
- Tenant migrations.
- Tenant middleware.
- Tenant context service.
- Tenant policies.
- Tenant onboarding actions.

Frontend:
- Tenant registration.
- Tenant profile.
- Tenant settings.
- Tenant dashboard.

Tests:
- Tenant creation.
- Tenant isolation.
- Cross-tenant access rejection.

### 18.3 Menu module

Backend:
- Category models.
- Menu item models.
- Modifier models.
- Menu services.
- Upload validation.
- Menu policies.

Frontend:
- Category management.
- Item management.
- Modifier editor.
- Image upload.
- Menu preview.

Tests:
- Menu creation.
- Price validation.
- Modifier validation.
- Tenant isolation.
- Availability checks.

### 18.4 QR and public menu module

Backend:
- Public token service.
- QR generation service.
- Public menu controllers.
- Public menu resources.
- Public order endpoints.

Frontend:
- QR menu landing page.
- Category navigation.
- Item details.
- Cart.
- Order confirmation.
- Order tracking.

Tests:
- Valid token.
- Invalid token.
- Revoked token.
- Unauthorized data access.
- Order idempotency.

### 18.5 Order module

Backend:
- Order model.
- Order item model.
- Order state machine.
- Order creation action.
- Pricing service.
- Order policies.
- Order events.

Frontend:
- Order dashboard.
- Order details.
- Status controls.
- Order history.

Tests:
- Order creation.
- Pricing integrity.
- State transitions.
- Duplicate submission.
- Cancellation authorization.

### 18.6 POS module

Backend:
- POS endpoints.
- Cart validation.
- Order creation integration.
- Discount authorization.
- Table assignment.

Frontend:
- POS layout.
- Menu grid.
- Cart panel.
- Modifier selection.
- Payment action.

Tests:
- POS order creation.
- Discount restrictions.
- Table validation.
- Order calculation.

### 18.7 Kitchen module

Backend:
- Kitchen ticket service.
- Kitchen status actions.
- Realtime events.
- Broadcasting authorization.

Frontend:
- Kitchen display.
- Order cards.
- Preparation timers.
- Status controls.

Tests:
- Order delivery.
- Status update.
- Realtime authorization.
- Reconnection behavior.

### 18.8 Payment module

Backend:
- Payment model.
- Payment service.
- Payment state machine.
- Refund action.
- Idempotency.
- Audit events.

Frontend:
- Payment modal.
- Payment method selection.
- Payment history.
- Refund interface.

Tests:
- Full payment.
- Partial payment.
- Duplicate payment.
- Refund.
- Reconciliation.

### 18.9 Reporting module

Backend:
- Reporting services.
- Query objects.
- Tenant-scoped aggregation.
- Export jobs where needed.

Frontend:
- Sales dashboard.
- Date filters.
- Report tables.
- Charts.
- Export controls.

Tests:
- Date filters.
- Tenant isolation.
- Branch isolation.
- Financial accuracy.

## 19. DEFINITION OF READY

A development task can enter a sprint when:

- Business purpose is clear.
- Requirements are documented.
- Acceptance criteria are defined.
- Dependencies are identified.
- UI requirements are available where necessary.
- API requirements are understood.
- Database changes are identified.
- Security implications are reviewed.
- The task is sufficiently small to estimate.

## 20. DEFINITION OF DONE

A feature is complete only when:

- [ ] Backend implementation is complete.
- [ ] Frontend implementation is complete where applicable.
- [ ] Validation is implemented.
- [ ] Authorization is implemented.
- [ ] Tenant isolation is verified.
- [ ] Error handling is implemented.
- [ ] Loading and empty states are handled.
- [ ] Relevant automated tests pass.
- [ ] Security requirements are met.
- [ ] Code is reviewed.
- [ ] Documentation is updated.
- [ ] Feature works in the integration environment.
- [ ] Acceptance criteria are satisfied.

A feature is not complete merely because it works on the developer's machine.

## 21. DEVELOPMENT PRIORITY CLASSIFICATION

Use the following priority levels:

| Priority | Meaning | Examples |
|---|---|---|
| P0 | Critical for MVP | Tenant isolation, authentication, order creation |
| P1 | Required for MVP operations | POS, kitchen, payment recording |
| P2 | Important supporting functionality | Reports, subscriptions, exports |
| P3 | Post-MVP enhancement | Advanced analytics, loyalty, inventory |

No P0 security or financial integrity requirement may be deferred to post-MVP.

## 22. MVP SCOPE CONTROL

### 22.1 Included in MVP

- Platform administration.
- Tenant registration.
- Restaurant profile.
- Branch management.
- Staff management.
- Authentication and RBAC.
- Menu categories.
- Menu items.
- Modifiers.
- Table management.
- QR generation.
- Public QR menu.
- Customer cart.
- Customer order submission.
- Order management.
- Dine-in POS.
- Takeaway POS.
- Counter sales.
- Kitchen display.
- Basic realtime updates.
- Cash payment recording.
- Manual mobile money recording.
- Bank transfer recording.
- Partial payment.
- Basic refunds.
- Cashier shifts.
- 80mm operational receipt printing.
- Basic sales reporting.
- Subscription plans.
- Tenant feature limits.
- Audit logging.
- Backup and deployment infrastructure.

### 22.2 Deferred until after MVP

- Advanced inventory management.
- Supplier management.
- Purchase orders.
- Recipe costing.
- Advanced reservations.
- Delivery fleet management.
- Loyalty points.
- Customer CRM.
- WhatsApp automation.
- Native Android application.
- Native iOS application.
- AI sales forecasting.
- Advanced business intelligence.
- Automated mobile money integrations unless separately approved.
- TRA fiscal integration.

### 22.3 Scope change procedure

Any new feature must be evaluated against:

1. Business value.
2. Development effort.
3. Security impact.
4. Database impact.
5. API impact.
6. Testing requirements.
7. Deployment impact.
8. MVP timeline impact.

Approved scope changes must be reflected in the relevant requirements and design documents.

## 23. RISK MANAGEMENT

| Risk | Impact | Mitigation |
|---|---|---|
| Tenant data leakage | Critical | Tenant isolation middleware, policies and automated tests |
| Incorrect order totals | High | Central server-side pricing service |
| Duplicate orders | High | Idempotency and transaction-safe processing |
| Duplicate payments | Critical | Idempotency, reconciliation and transaction controls |
| Realtime failure | Medium | AJAX fallback and API reconciliation |
| Unreliable hosting | High | Monitoring, backups and tested recovery |
| Poor restaurant adoption | High | Pilot feedback and usability improvements |
| Scope expansion | High | MVP scope control |
| Security vulnerabilities | Critical | Security testing and dependency updates |
| Printer incompatibility | Medium | Test with actual thermal printers |
| Payment provider delays | Medium | Start with manual payment recording |
| Inadequate training | Medium | Onboarding guides and practical training |

## 24. PROJECT METRICS

Track implementation progress using:

### 24.1 Development metrics

- Sprint completion rate.
- Open defects.
- Critical defects.
- Test pass rate.
- Code review completion.
- Deployment success rate.
- Failed builds.
- Regression defects.

### 24.2 Product metrics

- Registered tenants.
- Active tenants.
- Active branches.
- Active staff accounts.
- QR menu visits.
- Orders submitted.
- Orders completed.
- POS transactions.
- Payment reconciliation rate.
- Support requests.

### 24.3 Reliability metrics

- Application availability.
- API error rate.
- Failed background jobs.
- Realtime connection failures.
- Database errors.
- Backup success.
- Restore test results.

Targets must be finalized after the first pilot establishes a reliable baseline.

## 25. RELEASE GATES

### Gate 1 — Foundation approval

Required:
- Laravel application working.
- Database configured.
- Authentication working.
- Tenant isolation tests passing.

### Gate 2 — Restaurant configuration approval

Required:
- Tenant and branch management working.
- Staff and permissions working.
- Menu management working.

### Gate 3 — Ordering approval

Required:
- QR generation working.
- Public menu working.
- Customer order submission working.
- Duplicate order protection working.

### Gate 4 — Operations approval

Required:
- Order management working.
- POS working.
- Kitchen display working.
- Realtime security verified.

### Gate 5 — Financial approval

Required:
- Payment recording working.
- Partial payments working.
- Refund handling tested.
- Cashier shifts working.
- Receipt printing working.
- Financial reconciliation verified.

### Gate 6 — MVP release approval

Required:
- Critical tests passing.
- No critical defects.
- No unresolved high-severity security defects.
- Backups verified.
- Production deployment tested.
- UAT approval documented.

### Gate 7 — Pilot approval

Required:
- Pilot restaurants onboarded.
- Staff trained.
- Monitoring active.
- Support process available.
- Feedback collection active.

## 26. POST-MVP DEVELOPMENT ROADMAP

After the first pilot, prioritize features using customer feedback and operational evidence.

### Phase A — Operational improvements

- Better kitchen station management.
- Advanced order handling.
- Improved reporting.
- More receipt templates.
- Customer order history.
- Better staff activity reporting.

### Phase B — Inventory and purchasing

- Inventory items.
- Stock levels.
- Recipes.
- Ingredient consumption.
- Suppliers.
- Purchase orders.
- Stock adjustments.
- Low-stock alerts.
- Cost of goods sold.

### Phase C — Payments and integrations

- Verified mobile money provider integrations.
- Payment webhook handling.
- Automated reconciliation.
- Provider transaction reports.
- Accounting integrations.

### Phase D — Customer engagement

- Customer profiles.
- Loyalty points.
- Promotions.
- Discounts and vouchers.
- WhatsApp notifications.
- Reservations.

### Phase E — Advanced platform capabilities

- Multi-location analytics.
- AI-powered business insights.
- Demand forecasting.
- Native mobile applications.
- Advanced enterprise reporting.
- Fiscal integration after technical and regulatory verification.

## 27. IMPLEMENTATION ACCEPTANCE CRITERIA

The implementation roadmap is considered successfully executed when:

| ID | Acceptance Criteria |
|---|---|
| IMP-001 | Laravel application is configured and operational. |
| IMP-002 | Git repository and branching strategy are established. |
| IMP-003 | Tenant registration is operational. |
| IMP-004 | Tenant isolation is verified through automated tests. |
| IMP-005 | Branch management is operational. |
| IMP-006 | Authentication and password recovery work. |
| IMP-007 | RBAC and permission checks work. |
| IMP-008 | Restaurant profile management works. |
| IMP-009 | Menu category management works. |
| IMP-010 | Menu item and modifier management work. |
| IMP-011 | Table management works. |
| IMP-012 | QR generation and revocation work. |
| IMP-013 | Public QR menu works on mobile devices. |
| IMP-014 | Customer orders can be submitted. |
| IMP-015 | Server-side pricing is enforced. |
| IMP-016 | Duplicate order submissions are controlled. |
| IMP-017 | Staff can manage order states. |
| IMP-018 | POS supports dine-in, takeaway and counter orders. |
| IMP-019 | Kitchen display receives orders. |
| IMP-020 | Realtime communication is tenant-secured. |
| IMP-021 | Payment recording works. |
| IMP-022 | Partial payments and refunds are supported. |
| IMP-023 | Cashier shifts can be opened and closed. |
| IMP-024 | Operational receipt printing works. |
| IMP-025 | Essential restaurant reports are available. |
| IMP-026 | Subscription management is operational. |
| IMP-027 | Tenant feature limits are enforced server-side. |
| IMP-028 | Audit logging is implemented. |
| IMP-029 | Production backup and recovery procedures are verified. |
| IMP-030 | MVP passes UAT and production release gates. |

## 28. OPEN IMPLEMENTATION DECISIONS

The following decisions must be finalized before or during the relevant implementation phases:

1. Final Laravel and PHP versions based on compatibility and security support.
2. Final VPS provider and production server capacity.
3. Final domain and DNS configuration.
4. Whether the first deployment uses a single VPS or separate database/realtime infrastructure.
5. Final payment provider selection and integration access.
6. Final receipt printer models for pilot testing.
7. Final restaurant subscription prices after customer validation.
8. Final tax and service charge configuration requirements.
9. Final email and SMS delivery providers.
10. Final production backup retention period.
11. Final application monitoring solution.
12. Final tenant and branch public URL strategy.
13. Final privacy policy and PDPC compliance requirements.
14. Final production support and escalation arrangements.

These decisions must be recorded rather than silently assumed.

## 29. RECOMMENDED FIRST DEVELOPMENT ACTIONS

Before writing business module code, complete the following sequence:

1. Create the Git repository.
2. Initialize Laravel.
3. Configure MySQL and Redis.
4. Establish the application folder structure.
5. Configure authentication.
6. Implement tenant and branch foundations.
7. Implement tenant isolation tests.
8. Implement roles and permissions.
9. Implement the restaurant dashboard layout.
10. Begin restaurant profile and menu management.

The first major technical milestone is not the QR menu. It is a secure multi-tenant foundation that all other modules can safely depend on.

## 30. FINAL IMPLEMENTATION PRINCIPLES

TamuTap must be developed as a dependable restaurant operations platform, not merely a QR menu website.

The implementation must prioritize:

- Correct tenant isolation.
- Reliable order processing.
- Accurate financial calculations.
- Fast POS workflows.
- Clear kitchen communication.
- Secure payment recording.
- Practical restaurant onboarding.
- Reliable deployment and recovery.
- Maintainable Laravel architecture.
- Measurable customer value.

The MVP should be kept focused. Advanced modules should only be introduced when the core ordering, POS, kitchen and payment workflows are stable and validated by real restaurant usage.

## 31. DOCUMENT APPROVAL

| Role | Name | Signature | Date |
|---|---|---|---|
| Product Owner | __________________ | __________________ | __________ |
| Technical Lead | __________________ | __________________ | __________ |
| Project Manager | __________________ | __________________ | __________ |
| Business Representative | __________________ | __________________ | __________ |

---

**END OF DOCUMENT — SS-IMP-012**

**Next Document:** Document 13 — SS-REL-013: Release Management, Versioning & Change Control Plan.
