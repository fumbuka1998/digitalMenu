
# SS-DEV-030 — Master Development Implementation & Coding Standards

**Product:** TamuTap  
**Document ID:** SS-DEV-030  
**Document Title:** Master Development Implementation & Coding Standards  
**Version:** 1.0  
**Status:** Proposed  
**Prepared:** 18 November 2026  
**Classification:** Engineering Master Specification  
**Related Documents:** SS-SRS-001 through SS-EXT-029

---

# 1. INTRODUCTION

## 1.1 Purpose

This document defines the engineering standards and implementation procedures for developing TamuTap.

It serves as the primary technical reference for:

- Software developers.
- Technical leads.
- Database developers.
- Frontend developers.
- Backend developers.
- QA engineers.
- DevOps engineers.
- AI coding assistants.

It establishes consistent rules for implementation across all TamuTap modules.

## 1.2 Development Objectives

The development team must:

1. Build a secure multi-tenant SaaS platform.
2. Maintain strict tenant and branch isolation.
3. Follow a modular Laravel architecture.
4. Implement reliable restaurant operations.
5. Preserve financial data integrity.
6. Provide a responsive Bootstrap-based interface.
7. Build documented REST APIs.
8. Implement reliable realtime functionality.
9. Maintain automated test coverage.
10. Support future product extensions.
11. Deploy using a maintainable production infrastructure.
12. Avoid unnecessary technical complexity.

## 1.3 Core Engineering Principles

- Security first.
- Tenant isolation by design.
- Thin controllers.
- Reusable business services.
- Server-side validation.
- Database integrity.
- Transaction-safe financial operations.
- Explicit permissions.
- Testable business logic.
- Consistent API contracts.
- Maintainable frontend code.
- Documented architectural decisions.

---

# 2. APPROVED TECHNOLOGY STACK

## 2.1 Backend

| Technology | Purpose |
|---|---|
| PHP | Backend programming language |
| Laravel 13 baseline | Main application framework |
| MySQL 8+ | Relational database |
| Redis | Cache, queues and realtime support |
| Laravel Reverb | WebSocket infrastructure |
| Laravel Echo | Frontend realtime client |
| Laravel Queue | Background processing |
| Composer | PHP dependency management |

Verify the selected Laravel, PHP, database and package versions for compatibility before initializing the project. Pin dependencies through Composer lock files.

## 2.2 Frontend

| Technology | Purpose |
|---|---|
| HTML5 | Page structure |
| CSS3 | Styling |
| Bootstrap 5 | Responsive UI framework |
| JavaScript | Frontend functionality |
| jQuery | DOM and AJAX operations |
| Bootstrap Icons | Interface icons |
| Chart.js | Charts |
| DataTables | Tabular data where useful |

React and Vue are not required for the initial MVP.

## 2.3 Development and Testing

| Tool | Purpose |
|---|---|
| Git | Version control |
| GitHub or GitLab | Repository hosting |
| PHPUnit or Pest | Automated testing |
| Postman | API testing |
| Laravel Pint | PHP formatting |
| PHPStan or Larastan | Static analysis |
| Browser DevTools | Frontend debugging |
| k6 or JMeter | Load testing |

## 2.4 Production Infrastructure

Recommended initial environment:

- Ubuntu LTS.
- Nginx.
- PHP-FPM.
- MySQL.
- Redis.
- Laravel queue workers.
- Laravel Reverb.
- HTTPS.
- Scheduled backups.
- Monitoring and centralized logs.

The initial production environment should be a VPS rather than relying on ordinary shared hosting for the complete realtime and queue architecture.

---

# 3. PROJECT INITIALIZATION

## 3.1 Repository

Recommended repository:

`saolaserve`

## 3.2 Initial Setup

Example commands:

```bash
composer create-project laravel/laravel saolaserve

cd saolaserve

git init

cp .env.example .env

php artisan key:generate

composer install

npm install

npm run build
```

The exact commands must follow the selected Laravel release and its frontend tooling.

## 3.3 Environment Configuration

Configure:

- Application name.
- Application environment.
- Application URL.
- Database connection.
- Redis connection.
- Queue driver.
- Cache driver.
- Session driver.
- Mail provider.
- Reverb configuration.
- File storage.
- Logging.

Never commit production credentials.

## 3.4 Initial Project Validation

Before development begins:

- Verify Laravel installation.
- Verify database connection.
- Verify migrations.
- Verify Redis connection.
- Verify queue processing.
- Verify frontend build.
- Verify automated test execution.
- Verify Git repository.

---

# 4. APPLICATION ARCHITECTURE

## 4.1 Architecture Style

Use a modular monolith.

Do not introduce microservices for the initial product.

Each business module should have clear responsibilities and controlled dependencies.

## 4.2 Suggested Module Structure

```text
app/
|
+-- Modules/
|   |
|   +-- Platform/
|   +-- Tenancy/
|   +-- Branches/
|   +-- Authentication/
|   +-- Users/
|   +-- Roles/
|   +-- Menu/
|   +-- Tables/
|   +-- QR/
|   +-- Orders/
|   +-- POS/
|   +-- Kitchen/
|   +-- Payments/
|   +-- Receipts/
|   +-- Inventory/
|   +-- Procurement/
|   +-- Reservations/
|   +-- Delivery/
|   +-- CRM/
|   +-- Loyalty/
|   +-- Promotions/
|   +-- Subscriptions/
|   +-- Billing/
|   +-- Notifications/
|   +-- Analytics/
|   +-- Support/
|   +-- Integrations/
|   +-- Audit/
|
+-- Http/
+-- Providers/
+-- Console/
+-- Exceptions/
```

The exact directory organization may follow the Laravel application's established conventions.

Do not create empty modules merely to make the directory structure appear complete.

## 4.3 Module Responsibilities

Each module should own its business logic.

Example:

Orders module:

- Order creation.
- Order item validation.
- Pricing calculation.
- Order state transitions.
- Order cancellation.
- Order completion.

Payments module:

- Payment records.
- Payment verification.
- Refunds.
- Payment reconciliation.
- Provider integration.

Inventory module:

- Stock movements.
- Stock balances.
- Stock adjustments.
- Transfers.
- Stock valuation.

## 4.4 Dependency Rules

- Controllers should not directly implement complex business rules.
- Models should not become repositories for all application logic.
- Modules should communicate through explicit services, events or well-defined interfaces.
- External providers should be accessed through adapters.
- Financial operations should use dedicated transactional services.

---

# 5. TENANT AND BRANCH ISOLATION

## 5.1 Core Rule

Every tenant-owned record must belong to a tenant.

Every branch-owned record must also identify its branch.

Recommended fields:

```text
tenant_id
branch_id
```

`branch_id` may be nullable for legitimate tenant-level records.

## 5.2 Tenant Context

Resolve the authenticated tenant through trusted server-side context.

Never trust a tenant ID supplied by a request body as authorization.

## 5.3 Branch Context

Resolve the active branch and validate the user's branch assignment before processing branch-specific requests.

## 5.4 Query Rules

Avoid unscoped tenant-owned queries.

Unsafe example:

```php
$order = Order::find($id);
```

Preferred example:

```php
$order = Order::query()
    ->where('tenant_id', $tenantId)
    ->where('branch_id', $branchId)
    ->findOrFail($id);
```

An approved tenant and branch scoping layer may provide these constraints automatically, but explicit authorization must still be enforced.

## 5.5 Isolation Layers

Implement isolation through:

1. Authentication.
2. Tenant resolution.
3. Branch resolution.
4. Middleware.
5. Eloquent global scopes where appropriate.
6. Policies.
7. Query constraints.
8. Database constraints.
9. API authorization.
10. Automated isolation tests.

Global scopes are not a replacement for authorization.

## 5.6 Cross-Tenant Protection

The system must prevent:

- Cross-tenant order access.
- Cross-tenant payment access.
- Cross-tenant inventory access.
- Cross-tenant user assignment.
- Cross-tenant file access.
- Cross-tenant WebSocket subscriptions.
- Cross-tenant exports.

---

# 6. DATABASE DEVELOPMENT STANDARDS

## 6.1 Database Engine

Use MySQL with InnoDB.

## 6.2 Naming Conventions

Tables:

- snake_case.
- Plural names.
- Clear module-related terminology.

Examples:

- `tenants`
- `branches`
- `orders`
- `order_items`
- `payments`
- `stock_movements`

Columns:

- snake_case.
- Descriptive names.
- Avoid ambiguous abbreviations.

## 6.3 Standard Columns

Where appropriate:

```text
id
tenant_id
branch_id
created_at
updated_at
deleted_at
```

Do not automatically add `deleted_at` to every table.

Financial ledgers, audit records and immutable history should use appropriate append-oriented retention strategies.

## 6.4 Primary Keys

Use the database primary-key strategy approved in SS-DDD-003.

Publicly exposed identifiers should use UUIDs or ULIDs where appropriate.

Internal numeric IDs must not be treated as authorization secrets.

## 6.5 Money Fields

Use DECIMAL.

Example:

```sql
DECIMAL(15,2)
```

Do not use FLOAT or DOUBLE for financial calculations.

## 6.6 Quantity Fields

Use appropriate DECIMAL precision for stock quantities.

Example:

```sql
DECIMAL(15,3)
```

Choose precision based on the relevant measurement unit.

## 6.7 Foreign Keys

Use foreign keys for relational integrity where supported.

Ensure tenant and branch relationships cannot reference unrelated organizational records.

## 6.8 Indexes

Add indexes for:

- tenant_id.
- branch_id.
- status.
- created_at.
- order_number.
- payment_reference.
- frequently searched business fields.

Use composite indexes based on actual query patterns.

## 6.9 JSON Columns

Use JSON for flexible metadata where appropriate.

Do not store the primary relational structure of the application in unrestricted JSON fields.

## 6.10 Database Migrations

- Use Laravel migrations.
- Never manually change production schema without a controlled migration.
- Test migrations before deployment.
- Avoid destructive migrations without backup and recovery planning.
- Document high-risk schema changes.

---

# 7. LARAVEL CODING STANDARDS

## 7.1 General Rules

- Follow PSR-12.
- Use Laravel conventions.
- Use strict and clear method names.
- Keep functions focused.
- Avoid unnecessary abstraction.
- Avoid duplicated business rules.
- Use dependency injection.
- Validate all external input.
- Use typed properties and return types where practical.

## 7.2 Controllers

Controllers should:

1. Receive the request.
2. Validate or invoke a Form Request.
3. Authorize the operation.
4. Call a business service.
5. Return a response.

Example:

```php
public function store(
    StoreOrderRequest $request,
    OrderService $orderService
) {
    $this->authorize('create', Order::class);

    $order = $orderService->create(
        $request->validated()
    );

    return response()->json([
        'success' => true,
        'data' => $order,
    ], 201);
}
```

The example is illustrative; actual tenant and branch context must be obtained through trusted application services.

## 7.3 Form Requests

Use dedicated request classes for complex validation.

Example:

```text
StoreOrderRequest
UpdateMenuItemRequest
CreateBranchRequest
RecordPaymentRequest
TransferStockRequest
```

## 7.4 Services

Use services for business operations.

Examples:

```text
OrderService
PricingService
PaymentService
InventoryService
BranchService
SubscriptionService
ReservationService
```

## 7.5 Actions

Use action classes when a single business operation deserves an independently testable unit.

Examples:

```text
CreateOrderAction
ConfirmPaymentAction
TransferStockAction
CompleteCashierShiftAction
```

Avoid creating excessive classes for trivial operations.

## 7.6 Policies

Use Laravel policies for resource-level authorization.

Examples:

- OrderPolicy.
- PaymentPolicy.
- BranchPolicy.
- InventoryPolicy.
- MenuPolicy.

## 7.7 Events and Listeners

Use events for meaningful business occurrences.

Examples:

- OrderCreated.
- OrderConfirmed.
- PaymentVerified.
- OrderCompleted.
- StockLevelChanged.
- BranchActivated.

Use listeners for secondary operations.

Do not use asynchronous event processing as the only guarantee of a critical financial transaction.

---

# 8. FRONTEND DEVELOPMENT STANDARDS

## 8.1 UI Framework

Use Bootstrap 5.

The interface must be responsive and mobile-first.

## 8.2 JavaScript

Use JavaScript and jQuery/AJAX for interactive operations.

Keep reusable frontend logic in organized files.

Example:

```text
resources/js/
    app.js
    modules/
        orders.js
        pos.js
        kitchen.js
        menu.js
        branches.js
        inventory.js
        reports.js
```

## 8.3 AJAX

Use a consistent AJAX response format.

Example success:

```json
{
  "success": true,
  "message": "Order created successfully.",
  "data": {
    "id": "example-public-id",
    "status": "pending"
  }
}
```

Example validation failure:

```json
{
  "success": false,
  "message": "Validation failed.",
  "errors": {
    "items": [
      "At least one order item is required."
    ]
  }
}
```

Do not expose stack traces or sensitive internal errors.

## 8.4 CSRF

Protect state-changing web requests using Laravel's CSRF protection.

Do not disable CSRF protection globally to make AJAX work.

## 8.5 UI Components

Create reusable components for:

- Modals.
- Forms.
- Data tables.
- Filters.
- Alerts.
- Confirmation dialogs.
- Loading indicators.
- Empty states.
- Status badges.
- Pagination.
- Toast notifications.

## 8.6 UX Requirements

- Display loading states.
- Display validation errors.
- Prevent accidental double submissions.
- Confirm destructive operations.
- Use clear status labels.
- Provide useful empty states.
- Preserve filter state where appropriate.
- Make POS workflows fast and keyboard-friendly.
- Provide mobile-friendly controls.

## 8.7 Accessibility

Use:

- Semantic HTML.
- Proper form labels.
- Keyboard navigation.
- Visible focus states.
- Sufficient contrast.
- Accessible modal behavior.
- Descriptive button labels.

---

# 9. API DEVELOPMENT STANDARDS

## 9.1 API Versioning

Base path:

`/api/v1/`

## 9.2 API Rules

- Use REST conventions.
- Use appropriate HTTP status codes.
- Validate requests.
- Authorize every protected operation.
- Scope records to tenant and branch.
- Paginate collection endpoints.
- Apply rate limits.
- Document request and response formats.
- Support idempotency where necessary.

## 9.3 Example Endpoints

```text
/api/v1/auth/login

/api/v1/tenant/profile

/api/v1/tenant/branches

/api/v1/menu/items

/api/v1/orders

/api/v1/pos/orders

/api/v1/kitchen/tickets

/api/v1/payments

/api/v1/inventory/items

/api/v1/inventory/transfers

/api/v1/reports/sales
```

## 9.4 API Authentication

Use the appropriate authentication method for each client.

Potential methods:

- Laravel session authentication for the first-party web application.
- Sanctum tokens for supported API clients.
- OAuth where an external developer ecosystem later requires it.

Do not issue long-lived unrestricted tokens unnecessarily.

## 9.5 API Documentation

Maintain an API specification using OpenAPI where practical.

Document:

- Endpoint.
- Method.
- Authentication.
- Permissions.
- Parameters.
- Request body.
- Response body.
- Validation errors.
- Status codes.
- Idempotency requirements.

---

# 10. FINANCIAL INTEGRITY STANDARDS

## 10.1 General Rule

Financial records must be authoritative, traceable and auditable.

## 10.2 Pricing

All order pricing must be calculated server-side.

The browser must never determine the final payable amount.

## 10.3 Order Snapshots

Persist the relevant transaction details:

- Product name.
- Unit price.
- Quantity.
- Modifiers.
- Discounts.
- Taxes and charges where applicable.
- Subtotal.
- Total.
- Currency.

Historical orders must not change when a menu item is edited.

## 10.4 Payment Verification

Never treat a customer browser redirect as proof of payment.

Verify:

- Provider authenticity.
- Transaction reference.
- Merchant account.
- Amount.
- Currency.
- Transaction status.

## 10.5 Idempotency

Use idempotency controls for operations that may be retried.

Examples:

- Order creation.
- Payment callbacks.
- Refund requests.
- Stock consumption.
- Stock transfers.

## 10.6 Transactions

Use database transactions for related financial and inventory operations.

Example:

```php
DB::transaction(function () use ($data) {
    // Validate business conditions.
    // Create order.
    // Create order items.
    // Record related financial information.
});
```

Use row-level locking where concurrent operations could otherwise corrupt balances.

## 10.7 Financial Record Corrections

Do not silently overwrite historical payment records.

Use:

- Reversal records.
- Refund records.
- Adjustment records.
- Audit events.

## 10.8 Receipt Separation

Keep these systems separate:

1. Restaurant operational receipts.
2. TamuTap subscription invoices.
3. Any approved TRA fiscal receipt integration.

An ordinary operational receipt must not be represented as a certified TRA fiscal receipt without the necessary compliance approval.

---

# 11. SECURITY DEVELOPMENT STANDARDS

Follow SS-SEC-006.

## 11.1 Authentication

- Secure password hashing.
- Password reset protection.
- Login throttling.
- Session management.
- MFA for privileged users where implemented.
- Session revocation.

## 11.2 Authorization

Use roles and granular permissions.

Do not rely on frontend visibility for security.

## 11.3 Input Validation

Validate:

- Strings.
- Numbers.
- Dates.
- Files.
- Identifiers.
- Payment values.
- Stock quantities.
- Branch selections.

## 11.4 SQL Injection

Use Eloquent and parameterized query builder operations.

Avoid concatenating untrusted input into SQL strings.

## 11.5 XSS

Escape output by default.

Sanitize explicitly permitted rich text.

## 11.6 CSRF

Maintain CSRF protection for session-authenticated state-changing requests.

## 11.7 File Uploads

- Validate MIME type.
- Validate file size.
- Use generated filenames.
- Restrict upload types.
- Store files outside public execution paths where appropriate.
- Authorize file downloads.
- Scan files where suitable infrastructure is available.

## 11.8 Secrets

Never expose:

- API secrets.
- Payment credentials.
- Database passwords.
- Application keys.
- Private access tokens.

## 11.9 Logging

Never log passwords, payment credentials, session cookies or complete access tokens.

---

# 12. REALTIME DEVELOPMENT STANDARDS

## 12.1 Technology

Use Laravel Reverb and Laravel Echo.

Redis may be used for supporting realtime infrastructure.

## 12.2 Use Cases

- Kitchen order updates.
- POS order status.
- Waiter notifications.
- New order alerts.
- Branch dashboards.
- Administrative alerts.

## 12.3 Channel Security

Channels must enforce tenant and branch authorization.

Example conceptual channels:

```text
private-tenant.{tenantId}.branch.{branchId}.orders

private-tenant.{tenantId}.branch.{branchId}.kitchen

private-tenant.{tenantId}.notifications
```

Actual channel authorization must use authenticated server-side context.

## 12.4 Reliability

MySQL remains the authoritative source of truth.

If a WebSocket connection fails:

- Reconnect.
- Retrieve current state through the API.
- Reconcile missed updates.
- Avoid duplicate processing.

Do not assume that a WebSocket event is guaranteed to reach every client.

---

# 13. BACKGROUND JOBS AND QUEUES

## 13.1 Appropriate Jobs

- Email delivery.
- SMS delivery.
- Report generation.
- Export processing.
- Image processing.
- Non-critical notifications.
- External integration retries.
- Scheduled summaries.

## 13.2 Queue Rules

- Use explicit retry limits.
- Use backoff.
- Handle failed jobs.
- Make retryable jobs idempotent.
- Log failures.
- Monitor queue health.

## 13.3 Critical Operations

Critical order and payment state changes must be committed reliably in the database.

Queue processing may handle subsequent notifications or integrations.

Use an outbox pattern where necessary to avoid losing important post-transaction events.

---

# 14. TESTING STANDARDS

## 14.1 Testing Levels

1. Unit testing.
2. Feature testing.
3. API testing.
4. Integration testing.
5. Browser testing.
6. Security testing.
7. Performance testing.
8. User acceptance testing.

## 14.2 Unit Tests

Test:

- Pricing calculations.
- Discount calculations.
- Order transitions.
- Permission decisions.
- Stock calculations.
- Subscription entitlements.

## 14.3 Feature Tests

Test complete workflows:

- Tenant registration.
- Branch creation.
- Staff assignment.
- Menu creation.
- QR ordering.
- POS checkout.
- Kitchen processing.
- Payment recording.
- Inventory transfers.
- Reporting.

## 14.4 Isolation Tests

These are mandatory.

Test that:

- Tenant A cannot access Tenant B records.
- Branch A cannot access Branch B records without permission.
- Unauthorized users cannot perform restricted operations.
- Public QR tokens cannot expose private tenant information.

## 14.5 Financial Tests

Test:

- Decimal calculations.
- Partial payments.
- Split payments.
- Refunds.
- Duplicate callbacks.
- Concurrent order creation.
- Payment reconciliation.
- Stock consumption.

## 14.6 Test Data

Use factories and seeders.

Never use real customer payment credentials or production personal data in ordinary test environments.

## 14.7 Release Gates

Before production release:

- All critical tests pass.
- No unresolved critical security defects.
- No known tenant isolation defects.
- Financial integrity tests pass.
- Migration tests pass.
- Backup recovery process is verified.
- UAT approval is recorded.

---

# 15. CODE QUALITY AND REVIEW

## 15.1 Formatting

Use Laravel Pint or the approved PHP formatter.

## 15.2 Static Analysis

Introduce PHPStan or Larastan at a practical level.

Gradually strengthen rules as the codebase matures.

## 15.3 Code Review

Every production-bound change should receive review.

Review for:

- Correctness.
- Security.
- Tenant isolation.
- Branch isolation.
- Performance.
- Maintainability.
- Test coverage.
- Documentation.

## 15.4 Pull Request Requirements

A pull request should include:

- Summary.
- Business reason.
- Technical changes.
- Database changes.
- API changes.
- Security impact.
- Tests executed.
- Screenshots for UI changes where useful.
- Deployment considerations.

---

# 16. GIT AND VERSION CONTROL

## 16.1 Branch Strategy

Recommended branches:

```text
main
develop
feature/*
bugfix/*
hotfix/*
release/*
```

## 16.2 Branch Rules

- `main` contains production-ready code.
- `develop` contains integrated development work.
- Feature branches isolate new functionality.
- Bugfix branches isolate normal defects.
- Hotfix branches address urgent production defects.

Adapt this strategy to the team's size; avoid unnecessary branching overhead.

## 16.3 Commit Convention

Examples:

```text
feat: add branch management module

fix: prevent duplicate payment callbacks

refactor: extract order pricing service

test: add tenant isolation tests

docs: update API specification

security: restrict branch channel authorization
```

## 16.4 Pull Request Rules

- Avoid committing directly to protected production branches.
- Require passing automated checks.
- Review migrations.
- Review secrets and configuration.
- Keep changes focused.
- Resolve review comments before merging.

---

# 17. FRONTEND AND BACKEND ERROR HANDLING

## 17.1 Error Categories

- Validation errors.
- Authentication errors.
- Authorization errors.
- Business rule errors.
- Not found errors.
- External provider errors.
- Infrastructure errors.
- Unexpected application errors.

## 17.2 API Errors

Return a consistent error structure.

Example:

```json
{
  "success": false,
  "message": "The requested operation could not be completed.",
  "code": "ORDER_STATE_CONFLICT"
}
```

## 17.3 User Experience

Show clear messages.

Do not expose:

- SQL queries.
- Stack traces.
- Internal server paths.
- Secrets.
- Database structure.

## 17.4 Logging

Log sufficient technical context for diagnosis while excluding sensitive information.

Use correlation IDs for related requests and background jobs where practical.

---

# 18. PERFORMANCE STANDARDS

## 18.1 Database

- Use eager loading where appropriate.
- Avoid N+1 queries.
- Paginate large datasets.
- Index frequently filtered columns.
- Review slow queries.
- Avoid unnecessary database transactions.

## 18.2 Laravel

Use:

- Config caching.
- Route caching where compatible.
- View caching.
- OPcache.
- Appropriate queue workers.
- Redis caching.

## 18.3 Frontend

- Minify production assets.
- Compress responses.
- Optimize images.
- Lazy-load suitable media.
- Avoid unnecessarily large JavaScript bundles.

## 18.4 Reports

Large reports should use queued exports or aggregation strategies.

## 18.5 Monitoring

Measure actual performance before scaling infrastructure.

Follow SS-PER-018 for capacity planning and load testing.

---

# 19. FILE STORAGE AND MEDIA

## 19.1 File Categories

- Restaurant logos.
- Menu images.
- User profile images.
- Product images.
- Support attachments.
- Export files.
- System documents.

## 19.2 Storage Rules

Use Laravel's storage abstraction.

Possible backends:

- Local storage.
- S3-compatible object storage.
- Other supported cloud storage.

## 19.3 Tenant Isolation

Files must be stored and retrieved through authorized tenant-aware paths or object access policies.

Do not rely on a predictable file path as authorization.

## 19.4 File Retention

Define retention by file category.

Temporary exports should expire according to a configurable policy.

---

# 20. DEPLOYMENT AND DEVOPS

## 20.1 Environments

Maintain:

- Local development.
- Testing.
- Staging.
- Production.

## 20.2 Production Deployment

Recommended deployment sequence:

1. Review release.
2. Back up database and required files.
3. Put the application into maintenance mode when necessary.
4. Deploy reviewed code.
5. Install locked dependencies.
6. Build production assets.
7. Run reviewed migrations.
8. Clear and rebuild caches.
9. Restart queue workers.
10. Verify Reverb.
11. Run smoke tests.
12. Confirm application health.
13. Remove maintenance mode.
14. Monitor the release.

Use deployment automation where practical.

## 20.3 Infrastructure Security

- Restrict SSH access.
- Configure firewall.
- Use HTTPS.
- Secure database access.
- Protect environment files.
- Apply operating system updates.
- Monitor disk and memory.
- Rotate credentials when necessary.

## 20.4 Backups

Follow SS-DR-019.

A backup is not considered reliable until a restore test succeeds.

## 20.5 Rollback

Define rollback procedures for:

- Application releases.
- Database migrations.
- Configuration changes.
- Failed integrations.

A database migration that removes or transforms data may not be safely reversible by simply rolling back code.

---

# 21. DEVELOPMENT DOCUMENTATION

## 21.1 Required Documentation

Maintain:

- README.
- Installation guide.
- Environment configuration guide.
- Architecture guide.
- Database documentation.
- API documentation.
- Security documentation.
- Deployment guide.
- Testing guide.
- Release notes.
- Operational runbooks.

## 21.2 Code Comments

Comments should explain why a non-obvious decision exists.

Avoid comments that merely repeat the code.

## 21.3 Architectural Decision Records

Record important decisions.

Example:

```text
ADR-001 — Modular Monolith Architecture

ADR-002 — Shared Database Multi-Tenancy

ADR-003 — Tenant and Branch Isolation

ADR-004 — Server-Side Pricing

ADR-005 — Laravel Reverb for Realtime Events

ADR-006 — Bootstrap 5 and jQuery Frontend
```

---

# 22. AI CODING ASSISTANT RULES

AI coding assistants may help generate code, tests, migrations and documentation.

They must follow these rules.

## 22.1 Before Coding

- Read the relevant specification.
- Inspect existing project structure.
- Inspect existing models and migrations.
- Identify existing reusable services.
- Check framework and package versions.
- Understand tenant and branch context.
- Identify affected modules.

## 22.2 During Coding

- Do not invent database columns.
- Do not duplicate existing tables.
- Do not bypass authorization.
- Do not use fake payment verification.
- Do not trust browser-supplied prices.
- Do not remove existing features without approval.
- Do not replace the approved frontend stack unnecessarily.
- Do not introduce unnecessary packages.
- Do not generate insecure placeholder credentials.
- Do not create untested migrations.

## 22.3 After Coding

The assistant must:

1. Explain files changed.
2. Explain database changes.
3. Explain routes and APIs added.
4. Explain permissions added.
5. Run relevant tests.
6. Report test results accurately.
7. Identify remaining work.
8. Mention deployment requirements.

## 22.4 No False Completion Claims

Never claim that:

- Tests passed when they were not executed.
- A migration succeeded when it was not run.
- A payment integration works without verification.
- A feature is production-ready without adequate testing.
- A deployment succeeded without confirmation.

---

# 23. IMPLEMENTATION ORDER

The recommended development sequence is:

## Phase 1 — Foundation

- Initialize Laravel project.
- Configure environments.
- Configure database.
- Establish Git workflow.
- Implement authentication.
- Implement tenant registration.
- Implement tenant context.
- Implement branch context.
- Implement roles and permissions.

## Phase 2 — Restaurant Configuration

- Restaurant profile.
- Branch management.
- Staff management.
- Menu categories.
- Menu items.
- Modifiers.
- Tables.
- QR codes.

## Phase 3 — Customer Ordering

- Public QR menu.
- Menu availability.
- Customer ordering.
- Order validation.
- Order processing.
- Order status tracking.

## Phase 4 — POS

- POS dashboard.
- Dine-in.
- Takeaway.
- Counter orders.
- Cashier shifts.
- Discounts.
- Split payments.
- Receipts.

## Phase 5 — Kitchen

- Kitchen dashboard.
- Kitchen tickets.
- Preparation status.
- Realtime updates.
- Station configuration where required.

## Phase 6 — Payments

- Payment records.
- Cash payments.
- Manual mobile money recording.
- Provider integration.
- Payment verification.
- Refund workflows.
- Reconciliation.

## Phase 7 — Reporting

- Sales reports.
- Order reports.
- Product reports.
- Payment reports.
- Cashier reports.
- Branch reports.
- Consolidated reporting.

## Phase 8 — SaaS Management

- Subscription plans.
- Trials.
- Subscription billing.
- Entitlements.
- Super admin dashboard.
- Tenant administration.
- Platform audit.

## Phase 9 — Operational Extensions

- Inventory.
- Procurement.
- Multi-branch stock transfers.
- Support portal.
- Import and export.
- Advanced notifications.

## Phase 10 — Quality and Launch

- Security testing.
- Performance testing.
- UAT.
- Pilot deployment.
- Production hardening.
- Documentation.
- Launch.

The exact release order may change based on dependencies, but tenant isolation, financial integrity and the core order lifecycle must be established early.

---

# 24. MVP DEFINITION

## 24.1 Required MVP Modules

- Authentication.
- Tenant management.
- Branch management.
- Staff and permissions.
- Menu management.
- Tables.
- QR code generation.
- Public QR menu.
- Customer ordering.
- Order management.
- POS.
- Kitchen display.
- Payment recording.
- Basic receipts.
- Basic reports.
- Subscription management.
- Platform administration.

## 24.2 MVP Exclusions

Unless validated as necessary, defer:

- AI assistant.
- Restaurant marketplace.
- Advanced CRM.
- Loyalty programmes.
- Full delivery fleet management.
- Payroll.
- Franchise management.
- Advanced forecasting.
- Complex accounting integration.
- Native customer mobile applications.

## 24.3 MVP Completion Conditions

- Core workflows function.
- Tenant isolation tests pass.
- Financial calculations are verified.
- Payment workflows are tested.
- Critical defects are resolved.
- Backup and restoration are tested.
- Pilot customers complete UAT.
- Support and deployment processes exist.

---

# 25. ENGINEERING ACCEPTANCE CRITERIA

| ID | Requirement |
|---|---|
| DEV-001 | Project uses the approved Laravel baseline |
| DEV-002 | Dependencies are version-controlled |
| DEV-003 | Project follows modular architecture |
| DEV-004 | Tenant context is securely resolved |
| DEV-005 | Branch context is securely resolved |
| DEV-006 | Tenant isolation is enforced |
| DEV-007 | Branch authorization is enforced |
| DEV-008 | Database naming conventions are followed |
| DEV-009 | Money uses DECIMAL |
| DEV-010 | Financial operations use appropriate transactions |
| DEV-011 | Controllers remain focused |
| DEV-012 | Business rules are reusable and testable |
| DEV-013 | Requests are validated |
| DEV-014 | Policies enforce resource authorization |
| DEV-015 | APIs use consistent response formats |
| DEV-016 | APIs are versioned |
| DEV-017 | Frontend follows Bootstrap 5 standards |
| DEV-018 | AJAX operations handle errors consistently |
| DEV-019 | CSRF protection is maintained |
| DEV-020 | Realtime channels enforce authorization |
| DEV-021 | Queue jobs handle failures and retries |
| DEV-022 | Payment callbacks are verified |
| DEV-023 | Idempotency is implemented where required |
| DEV-024 | Automated tests cover critical workflows |
| DEV-025 | Tenant isolation tests are mandatory |
| DEV-026 | Code review is required for production changes |
| DEV-027 | Secrets are not committed |
| DEV-028 | Production deployment is controlled |
| DEV-029 | Backup restoration is tested |
| DEV-030 | Documentation is maintained |

---

# 26. FINAL ENGINEERING RULES

The following principles are mandatory throughout implementation:

1. Never compromise tenant isolation.
2. Never trust client-side prices.
3. Never treat redirects as payment proof.
4. Never use floating-point numbers for money.
5. Never silently modify historical financial records.
6. Never allow branch access without authorization.
7. Never expose sensitive information in logs.
8. Never deploy untested destructive migrations.
9. Never claim unexecuted tests have passed.
10. Never introduce unnecessary architecture complexity.
11. Never duplicate existing database structures without justification.
12. Never implement a new module without considering security, testing and operations.
13. Always preserve an audit trail for important administrative and financial actions.
14. Always maintain a clear separation between tenant operations and platform administration.
15. Always use server-side validation and authorization.

---

# 27. FINAL PROJECT DELIVERABLES

The development team should produce:

## Source Code

- Laravel application.
- Frontend assets.
- Database migrations.
- Seeders and factories.
- Automated tests.
- Queue and event implementations.

## Technical Documentation

- Architecture documentation.
- Database documentation.
- API documentation.
- Security documentation.
- Deployment documentation.
- Testing documentation.

## Operational Deliverables

- Production environment.
- Monitoring.
- Backup procedures.
- Recovery procedures.
- Support processes.
- Release procedures.

## Business Deliverables

- Subscription plans.
- Tenant onboarding process.
- User guides.
- Restaurant training material.
- Pilot feedback.
- Launch readiness report.

---

# 28. PROJECT COMPLETION AND SIGN-OFF

TamuTap should be considered ready for production only after the required engineering, operational, security and business acceptance conditions have been met.

A completed codebase alone does not establish production readiness.

## Sign-Off

| Role | Name | Signature | Date |
|---|---|---|---|
| Product Owner | | | |
| Technical Lead | | | |
| QA Lead | | | |
| Security Reviewer | | | |
| Operations Reviewer | | | |

**End of Document SS-DEV-030**
