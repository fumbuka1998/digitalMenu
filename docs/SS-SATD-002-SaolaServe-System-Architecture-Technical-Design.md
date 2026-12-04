# TamuTap
## System Architecture & Technical Design

| Document field | Value |
|---|---|
| Document title | System Architecture & Technical Design |
| Document ID | **SS-SATD-002** |
| Product | TamuTap |
| Version | 1.0 |
| Status | Development / Technical Baseline |
| Related document | SS-SRS-001 — Software Requirements Specification |
| Architecture | Multi-tenant SaaS, modular monolith |
| Backend | Laravel |
| Database | MySQL |
| Frontend | Bootstrap 5, JavaScript, jQuery, AJAX |
| Realtime | Laravel Reverb, Laravel Echo |
| Initial market | Tanzania |
| Default currency | TZS |
| Prepared for | TamuTap development |

---

## Document purpose

This document defines the technical architecture and implementation direction for TamuTap, a multi-tenant digital QR menu, ordering and live Point of Sale (POS) platform for restaurants, cafés, bars, fast-food outlets and hotel restaurants.

It translates the requirements in **SS-SRS-001** into an implementation-oriented technical baseline. It is intended for developers, technical reviewers, testers, deployment engineers and project stakeholders.

The architecture is deliberately a **modular monolith** for the initial product. It keeps deployment and operations manageable while enforcing clear module boundaries so that selected components can be extracted later if scale justifies it.

> **Important:** This document is a technical baseline, not proof that a particular infrastructure size, performance target, payment-provider API or regulatory integration has already been validated. Those items must be verified during implementation and pilot testing.

# 1. Scope

## 1.1 In scope

The architecture covers:

- SaaS platform administration and tenant onboarding.
- Restaurant and branch management.
- Staff accounts, memberships, roles and permissions.
- Menu categories, products, prices, images, modifiers and availability.
- Dining tables and secure QR-code generation.
- Public, mobile-first QR menu.
- Customer cart and order submission.
- Order lifecycle and order tracking.
- POS workflows for dine-in, takeaway and counter orders.
- Kitchen Display System (KDS).
- Cash and manually recorded mobile-money/bank payments for the initial release.
- Payment records, refunds and reconciliation controls.
- Standard order receipts and thermal printing.
- Operational and sales reporting.
- Subscription plans, trials, limits and account status.
- Notifications, audit logs, security, backup and deployment.

## 1.2 Out of scope for the initial MVP

The following should be treated as later modules or separately approved integrations:

- Full inventory, recipes, supplier management and purchase orders.
- Delivery fleet management and advanced dispatch.
- Reservations and advanced customer CRM.
- Loyalty points and complex promotions.
- Native Android/iOS applications.
- Automated integrations with every mobile-money provider.
- Direct ESC/POS printer integration where browser printing is insufficient.
- TRA Electronic Fiscal Device (EFD) or Virtual Fiscal Device (VFD) integration.
- Advanced AI forecasting and analytics.
- Multi-country tax and regulatory automation.

## 1.3 Source-of-truth boundaries

- **SS-SRS-001** defines approved functional and non-functional requirements.
- This document defines the technical approach for implementing those requirements.
- The database design document, **SS-DDD-003**, will define the detailed schema.
- Provider-specific payment documentation and regulatory guidance take precedence for those integrations.
- MySQL is the authoritative source for orders, payments, menu configuration, subscriptions and audit records.
- Realtime messages, browser state and cached data are not authoritative financial records.

# 2. Architectural objectives

The solution must:

1. Isolate every tenant's data and operations.
2. Support multiple restaurants/branches under a tenant.
3. Keep POS workflows fast and dependable.
4. Deliver new orders to POS and kitchen screens in near real time.
5. Work acceptably on mobile devices and variable internet connections.
6. Protect order, payment, staff and customer information.
7. Preserve financial history and support reconciliation.
8. Be maintainable by a small development team.
9. Keep initial hosting and operational costs practical.
10. Allow future modules and integrations without redesigning the entire platform.

# 3. Technology stack

| Layer | Proposed technology | Design notes |
|---|---|---|
| Backend | Laravel | Modular monolith; use a supported release compatible with selected PHP and packages |
| Runtime | Supported PHP release | Confirm Laravel and package compatibility before pinning versions |
| Database | MySQL 8.0+ / compatible supported release | InnoDB, transactions, foreign keys and indexes |
| Frontend | HTML5, Bootstrap 5, CSS | Responsive, mobile-first interfaces |
| Browser logic | JavaScript and jQuery | AJAX-based interactions; no mandatory SPA framework |
| Realtime server | Laravel Reverb | Private tenant/branch channels |
| Realtime client | Laravel Echo | Subscribe to authorized channels |
| Cache and queues | Redis | Cache, queue backend and coordination where appropriate |
| API | Versioned JSON REST-style endpoints | Used by browser clients and future mobile applications |
| Authentication | Laravel session authentication | Token authentication for future external/mobile clients as required |
| Testing | Pest or PHPUnit | Unit, feature, integration and isolation tests |
| Source control | Git | Branch protection and review process |
| Web server | Nginx | TLS termination and PHP-FPM integration |
| Deployment OS | Ubuntu LTS | Keep security updates and backups current |

The exact Laravel, PHP, MySQL and package versions must be pinned in the implementation repository after compatibility checks. Do not assume every package supports every framework release.

# 4. High-level architecture

## 4.1 Architectural style

Use a **modular monolith**:

- One Laravel application and deployment initially.
- One primary MySQL database/schema initially.
- Modules separated by business responsibility.
- Shared infrastructure services for authentication, tenant context, audit, notifications and events.
- Queues and realtime broadcasting for work that should not block user requests.
- Clearly defined service/action boundaries to avoid tightly coupled controllers.

Microservices are not recommended for the initial MVP because they add deployment, monitoring, networking and data-consistency overhead without a demonstrated need.

## 4.2 Logical architecture

```mermaid
flowchart TB
    subgraph Clients["Client applications"]
        QR["Customer QR Menu"]
        POS["Restaurant POS"]
        KDS["Kitchen Display"]
        WAITER["Waiter Interface"]
        ADMIN["SaaS / Tenant Admin"]
    end

    subgraph App["Laravel application — modular monolith"]
        GATEWAY["Web routes / API v1"]
        AUTH["Authentication & Authorization"]
        TENANT["Tenant and Branch Context"]
        MENU["Menu & QR Module"]
        ORDER["Order Management"]
        POSMOD["POS Module"]
        KITCHEN["Kitchen Module"]
        PAYMENT["Payment & Receipt Module"]
        REPORT["Reporting Module"]
        SUBS["Subscription Module"]
        AUDIT["Audit & Notification Module"]
    end

    subgraph Infrastructure["Infrastructure services"]
        DB[("MySQL")]
        REDIS[("Redis")]
        QUEUE["Queue Workers"]
        REVERB["Laravel Reverb"]
        FILES["Private / Public File Storage"]
        PROVIDERS["External Payment Providers"]
    end

    QR --> GATEWAY
    POS --> GATEWAY
    KDS --> GATEWAY
    WAITER --> GATEWAY
    ADMIN --> GATEWAY

    GATEWAY --> AUTH
    AUTH --> TENANT
    TENANT --> MENU
    TENANT --> ORDER
    TENANT --> POSMOD
    TENANT --> KITCHEN
    TENANT --> PAYMENT
    TENANT --> REPORT
    TENANT --> SUBS
    ORDER --> AUDIT
    PAYMENT --> AUDIT

    MENU --> DB
    ORDER --> DB
    POSMOD --> DB
    KITCHEN --> DB
    PAYMENT --> DB
    REPORT --> DB
    SUBS --> DB
    AUDIT --> DB

    App --> REDIS
    REDIS --> QUEUE
    QUEUE --> REVERB
    App --> REVERB
    App --> FILES
    PAYMENT --> PROVIDERS
```

## 4.3 Request lifecycle

1. A request enters through a web route or versioned API endpoint.
2. Authentication middleware identifies the user where authentication is required.
3. Tenant and branch context is resolved from trusted server-side information.
4. Middleware and policies verify tenant membership, branch access and permissions.
5. A Form Request validates input.
6. A controller delegates business work to an Action or Service.
7. The action performs database work inside an appropriate transaction.
8. The application records audit information for sensitive operations.
9. After a successful commit, events/jobs are dispatched.
10. The response returns a consistent HTML or JSON result.
11. Realtime messages notify authorized clients; clients refresh authoritative state when necessary.

# 5. Application modules and responsibilities

| Module | Main responsibilities |
|---|---|
| Platform Administration | Platform operators, tenant oversight, plans, support and platform configuration |
| Tenant Management | Tenant registration, profile, lifecycle and settings |
| Restaurant & Branch | Restaurant identity, branches, operating settings and timezone |
| Staff & Access | Users, tenant memberships, branch assignments, roles and permissions |
| Menu | Categories, products, prices, images, modifiers and availability |
| Tables & QR | Tables, table sessions, QR tokens, generation, revocation and regeneration |
| Public Menu | Customer-facing menu, cart, order submission and order tracking |
| Orders | Order creation, item snapshots, status transitions, cancellation and history |
| POS | Cashier workflow, order editing within policy, payments, shifts and receipts |
| Kitchen | Kitchen tickets, stations, item preparation and readiness |
| Payments | Payment records, provider references, refunds and reconciliation |
| Receipts | Standard order receipts and print layouts |
| Reports | Operational and financial summaries |
| Subscriptions | Plans, features, trials, billing periods and restrictions |
| Notifications | In-app, realtime and future external notifications |
| Audit | Append-oriented record of sensitive actions |
| Inventory (future) | Stock, recipes, suppliers, purchasing and stock movements |

Each module should expose a small, intentional interface to other modules. Avoid reaching into another module's internal implementation when an action, service or event can be used.

# 6. Multi-tenant architecture

## 6.1 Tenant model

Use a shared database and shared schema for the initial release.

Conceptual hierarchy:

```mermaid
flowchart TD
    PLATFORM["TamuTap Platform"]
    TENANT["Tenant / Customer Business"]
    RESTAURANT["Restaurant"]
    BRANCH["Branch"]
    TABLE["Dining Tables"]
    STAFF["Tenant Staff Memberships"]
    MENU["Menu & Availability"]
    ORDERS["Orders & Payments"]

    PLATFORM --> TENANT
    TENANT --> RESTAURANT
    RESTAURANT --> BRANCH
    BRANCH --> TABLE
    TENANT --> STAFF
    TENANT --> MENU
    BRANCH --> MENU
    BRANCH --> ORDERS
```

A tenant may represent a restaurant business or operating company. It can own one or more restaurants and branches according to the approved product model. The exact ownership relationships must be finalized in SS-DDD-003.

## 6.2 Tenant-owned records

Every tenant-owned table must carry `tenant_id`, either directly or through a rigorously enforced parent relationship. For high-risk or frequently queried records, include `tenant_id` directly to support explicit scoping and composite indexes.

Use `branch_id` on branch-specific records, including orders, payments where applicable, shifts, table sessions, kitchen tickets and branch-specific availability.

Examples of tenant-owned records:

- Restaurants and branches.
- Memberships and staff assignments.
- Menu categories and products.
- Modifiers and option groups.
- Tables and QR tokens.
- Orders and order items.
- Payments and refunds.
- Cashier shifts.
- Kitchen tickets and item statuses.
- Tenant settings and subscription records.
- Audit records and tenant notifications.

## 6.3 Tenant context resolution

Tenant context must be resolved from trusted server-side information, not accepted blindly from a request body or query parameter.

For authenticated requests:

1. Identify the authenticated user.
2. Verify an active membership for the selected tenant.
3. Verify that the selected branch belongs to the tenant.
4. Verify that the user is assigned to or authorized for the branch.
5. Store the resolved context for the request lifecycle.
6. Apply policies and query scopes using the resolved context.

For public QR requests:

1. Receive the opaque QR token.
2. Hash/lookup the token using the defined token strategy.
3. Resolve the associated tenant, branch and table.
4. Verify that the token is active and not expired/revoked.
5. Load only the public menu and ordering data allowed for that location.
6. Apply rate limits and abuse controls.

Illustrative service contract:

```php
final class TenantContext
{
    public function tenantId(): int
    {
        // Return the tenant resolved by trusted middleware.
    }

    public function branchId(): ?int
    {
        // Return the validated branch for this request.
    }

    public function userCanAccessBranch(int $branchId): bool
    {
        // Check active membership and branch assignment.
    }
}
```

This is a conceptual example; the production implementation should define clear behavior for missing context and should never silently fall back to an unscoped query.

## 6.4 Isolation requirements

- Every tenant-owned query must be scoped.
- Policies must verify ownership before read or write operations.
- Branch access must be checked independently of tenant access.
- Background jobs must carry and validate tenant/branch identifiers.
- WebSocket authorization must validate tenant and branch membership.
- File paths and download permissions must be tenant-aware.
- Public QR endpoints must resolve access through valid tokens.
- Exports and reports must enforce the same isolation rules.
- Tests must attempt cross-tenant access for every sensitive resource family.
- A missing tenant context must fail closed.

## 6.5 Tenant lifecycle

Suggested lifecycle states:

- `pending`
- `trial`
- `active`
- `past_due`
- `suspended`
- `cancelled`
- `archived`

Suspension should restrict access according to a documented policy. It must not delete historical orders, payments or audit records. Define a grace period, data export policy and reactivation process.

# 7. Laravel application structure

Recommended structure:

```text
app/
├── Actions/
│   ├── Orders/
│   ├── Payments/
│   ├── Menu/
│   ├── Tables/
│   └── Subscriptions/
├── DTOs/
├── Enums/
├── Events/
├── Exceptions/
├── Http/
│   ├── Controllers/
│   │   ├── Platform/
│   │   ├── Tenant/
│   │   ├── POS/
│   │   ├── Kitchen/
│   │   ├── PublicMenu/
│   │   └── Api/V1/
│   ├── Middleware/
│   ├── Requests/
│   └── Resources/
├── Jobs/
├── Listeners/
├── Models/
├── Notifications/
├── Policies/
├── Providers/
├── Rules/
├── Services/
└── Support/
```

Keep the structure aligned with Laravel conventions. Do not create unnecessary abstractions for trivial operations.

## 7.1 Controller responsibilities

Controllers should:

- Receive the HTTP request.
- Rely on Form Requests for validation.
- Authorize the operation or invoke a policy.
- Call the relevant Action/Service.
- Return a response or resource.

Controllers should not contain long business workflows, complex financial calculations or repeated tenant-isolation logic.

## 7.2 Example application actions

- `CreateOrderAction`
- `AddOrderItemAction`
- `UpdateOrderStatusAction`
- `SendOrderToKitchenAction`
- `CancelOrderAction`
- `ApplyDiscountAction`
- `RecordPaymentAction`
- `RefundPaymentAction`
- `GenerateReceiptAction`
- `GenerateTableQrAction`
- `ResolveQrTokenAction`
- `OpenCashierShiftAction`
- `CloseCashierShiftAction`

## 7.3 Events and listeners

Potential domain events:

- `TenantRegistered`
- `OrderCreated`
- `OrderUpdated`
- `OrderSentToKitchen`
- `OrderReady`
- `OrderCompleted`
- `PaymentRecorded`
- `RefundRecorded`
- `MenuItemUpdated`
- `SubscriptionExpired`

Dispatch events that notify external processes only after the database transaction has committed, where appropriate. Use Laravel's after-commit behavior or an equivalent reliable pattern.

# 8. API architecture

## 8.1 API principles

- Prefix APIs with `/api/v1`.
- Use JSON request and response bodies.
- Validate every input server-side.
- Enforce authentication, authorization, tenant and branch scope.
- Paginate collection endpoints.
- Use idempotency for operations that may be retried, especially order submission and payment initiation.
- Do not expose internal exception details.
- Use consistent error formats.
- Version breaking changes deliberately.
- Treat MySQL as the source of truth.

## 8.2 Suggested endpoint groups

```text
/api/v1/platform/*
/api/v1/tenant/*
/api/v1/restaurants/*
/api/v1/branches/*
/api/v1/staff/*
/api/v1/menu/*
/api/v1/categories/*
/api/v1/tables/*
/api/v1/qr/*
/api/v1/public/menu/*
/api/v1/public/orders/*
/api/v1/orders/*
/api/v1/pos/*
/api/v1/kitchen/*
/api/v1/payments/*
/api/v1/refunds/*
/api/v1/receipts/*
/api/v1/reports/*
/api/v1/subscriptions/*
/api/v1/integrations/*
```

Actual route names should be agreed in the route specification and API documentation. Do not expose every internal action as a public endpoint.

## 8.3 Endpoint access classes

| Endpoint class | Authentication | Tenant context | Additional checks |
|---|---|---|---|
| Platform administration | Required | Platform scope | Platform role/permission |
| Tenant dashboard | Required | Required | Active membership |
| Branch POS | Required | Required | Branch assignment and POS permission |
| Kitchen display | Required | Required | Kitchen permission and branch |
| Public menu | Not necessarily | Resolved from QR token | Active token and public-menu rules |
| Public order submission | Not necessarily | Resolved from QR/session | Rate limit, menu validation and anti-abuse controls |
| Payment callback | Provider authentication/signature | Resolved from transaction | Signature, amount, currency and idempotency |
| Reports | Required | Required | Report permission and branch scope |

## 8.4 Example success response

```json
{
  "success": true,
  "message": "Order created successfully.",
  "data": {
    "id": 125,
    "public_id": "01JEXAMPLEPUBLICID",
    "order_number": "BR01-000125",
    "status": "pending",
    "total": "24500.00",
    "currency": "TZS"
  }
}
```

## 8.5 Example validation error

```json
{
  "success": false,
  "message": "The submitted data is invalid.",
  "errors": {
    "items": [
      "At least one valid menu item is required."
    ]
  }
}
```

## 8.6 HTTP status codes

| Code | Meaning / use |
|---|---|
| 200 | Successful read or update |
| 201 | Resource created |
| 204 | Successful operation with no response body |
| 400 | Malformed or invalid request structure |
| 401 | Authentication required |
| 403 | Authenticated but not authorized |
| 404 | Resource not found or deliberately concealed by access policy |
| 409 | Conflict, duplicate idempotency key or invalid state transition |
| 422 | Validation failure |
| 429 | Rate limit exceeded |
| 500 | Unexpected server error |
| 503 | Temporarily unavailable dependency/service |

Do not reveal whether another tenant owns a resource. A cross-tenant lookup should not leak its existence.

# 9. Authentication and authorization

## 9.1 Authentication

Use Laravel's supported authentication mechanisms for browser sessions. Apply:

- Secure password hashing using Laravel's configured hashing driver.
- Password reset with expiring, single-use tokens.
- Login throttling and abuse protection.
- Session regeneration after authentication.
- Secure, HTTP-only and appropriately SameSite cookies.
- CSRF protection for state-changing browser requests.
- Session expiry and logout invalidation.
- Optional MFA, especially for platform administrators and tenant owners.
- Login and security activity records.

Use token-based authentication for external/mobile clients only when required, with scoped tokens and revocation.

## 9.2 Membership model

A user may belong to multiple tenants. Tenant access should be granted through an explicit membership record. Branch assignment should be separately represented or otherwise explicitly validated.

Do not assume that a user is authorized for every branch simply because they belong to a tenant.

## 9.3 Suggested roles

- Platform Super Admin
- Platform Support
- Restaurant Owner
- Restaurant Manager
- Branch Manager
- Cashier
- Waiter
- Kitchen Staff
- Bar Staff
- Inventory Manager (future)
- Accountant
- Auditor

Roles are configurable; the role name alone must not replace permission checks.

## 9.4 Permission examples

```text
orders.view
orders.create
orders.update
orders.cancel
orders.send_to_kitchen
orders.complete

payments.view
payments.record
payments.refund

tables.view
tables.manage

menu.view
menu.manage
menu.item.manage
menu.price.manage

reports.view
reports.financial.view

staff.view
staff.manage

branches.view
branches.manage

settings.view
settings.manage

subscriptions.view
subscriptions.manage

shifts.open
shifts.close
discounts.apply
```

Sensitive permissions such as refunds, discounts, price changes and cash-shift closure should be separately assignable and audited.

# 10. Database architecture principles

The detailed schema belongs in **SS-DDD-003**. The following principles are mandatory for that design.

## 10.1 Database engine and conventions

- Use MySQL with InnoDB.
- Use foreign keys and constraints where practical.
- Use plural `snake_case` table names and `snake_case` columns.
- Use numeric primary keys internally initially; use UUID/ULID-style public identifiers where exposure is needed.
- Add `tenant_id` to tenant-owned records.
- Add `branch_id` to branch-owned records.
- Use `created_at` and `updated_at` consistently.
- Use soft deletes only where restoration is meaningful and safe.
- Store flexible metadata in JSON only where a stable relational model is not appropriate.
- Store money using `DECIMAL`, never floating-point types.
- Store currency explicitly, with TZS as the initial default.
- Store timestamps consistently (prefer UTC) and render in the tenant/branch timezone.
- Snapshot transactional names, prices, modifiers and tax/charge details at the time of sale.

## 10.2 Financial data rules

For each order, retain the values needed to reproduce the transaction:

- Subtotal.
- Discount amount and discount reason/reference where applicable.
- Tax amount and tax basis/configuration where applicable.
- Service charge amount where applicable.
- Grand total.
- Amount paid.
- Outstanding balance.
- Currency.
- Payment status.
- Order status.
- Item names, quantities, unit prices and modifiers as sold.

Do not recalculate historical receipts using current menu prices or current tax settings.

## 10.3 Transaction boundaries

Use database transactions for:

- Creating an order and its items.
- Updating order items and recalculating totals.
- Sending an order to the kitchen where ticket creation must be atomic.
- Recording a payment and updating payment summaries.
- Recording refunds.
- Cancelling an order where related state changes must be consistent.
- Opening and closing cashier shifts.
- Transferring or merging table sessions.
- Stock movements in the future inventory module.

Use row locking (`lockForUpdate`) selectively for concurrency-sensitive records. Do not use locks indiscriminately.

## 10.4 Indexing principles

Candidate indexes include:

| Table | Candidate index |
|---|---|
| orders | `(tenant_id, branch_id, created_at)` |
| orders | `(tenant_id, branch_id, status)` |
| orders | `(tenant_id, payment_status)` |
| orders | `(tenant_id, order_number)` with appropriate uniqueness scope |
| order_items | `(tenant_id, order_id)` |
| menu_items | `(tenant_id, category_id)` |
| branch_menu_availability | `(branch_id, menu_item_id)` |
| payments | `(tenant_id, order_id)` |
| payments | `(tenant_id, created_at)` |
| memberships | `(tenant_id, user_id)` with suitable uniqueness |
| tables / QR tokens | Unique index on token hash or public token identifier |
| audit_logs | `(tenant_id, created_at)` |

Validate indexes against real query patterns and `EXPLAIN` output. Avoid adding redundant indexes without evidence.

# 11. Order management architecture

## 11.1 Order types

Initial types:

- `dine_in`
- `takeaway`
- `counter`

Future types may include delivery and reservation-linked orders.

## 11.2 Separate order and payment states

Order state and payment state are independent. An order may be ready but unpaid, or paid before preparation is complete.

Suggested order states:

```text
draft
pending
confirmed
preparing
ready
served
completed
cancelled
```

Suggested payment states:

```text
unpaid
partially_paid
paid
refund_pending
partially_refunded
refunded
failed
```

Transitions must be controlled by domain rules. Do not allow clients to submit arbitrary status values.

## 11.3 Order creation workflow

```mermaid
sequenceDiagram
    participant C as Customer / POS
    participant A as Laravel Application
    participant DB as MySQL
    participant Q as Queue / Realtime
    participant K as Kitchen / POS Screen

    C->>A: Submit order and idempotency key
    A->>A: Resolve tenant, branch, QR/table and permissions
    A->>A: Validate items, modifiers, availability and prices
    A->>DB: Begin transaction
    A->>DB: Create order and item snapshots
    A->>DB: Calculate and store totals
    A->>DB: Commit transaction
    A-->>C: Return order reference and status
    A->>Q: Dispatch OrderCreated after commit
    Q-->>K: Broadcast authorized update
    K->>A: Fetch current order state when needed
```

## 11.4 Pricing and totals

- The server calculates all prices.
- The browser may display estimates but cannot determine authoritative totals.
- Validate product availability and modifier selections at submission time.
- Apply discounts only after permission and rule validation.
- Define rounding rules centrally.
- Preserve price snapshots on order items.
- Reject stale or invalid menu selections with a clear response.

## 11.5 Idempotency

Order submissions can be retried due to poor connectivity or double taps. Require an idempotency key for public order submission and other retry-prone operations.

The same key and same logical request should return the original result rather than creating a second order. Store enough information to detect key reuse with a materially different request.

## 11.6 Order numbering

Use a human-readable number scoped appropriately, for example:

```text
BR01-000125
```

Generate numbers safely under concurrent submissions using a database-backed counter or another concurrency-safe mechanism. Do not rely on `MAX(order_number) + 1`.

## 11.7 Cancellation

Cancellation must record:

- Actor (user, customer workflow or system).
- Reason.
- Timestamp.
- Previous and resulting status.
- Related payment/refund handling.
- Audit event.

Do not delete finalized orders. Define which roles can cancel at each stage.

## 11.8 Table sessions

A table session is not the same thing as an order. One table session may contain multiple orders, such as a first order and a later drinks order.

Support a clear model for:

- Occupying and freeing a table.
- Multiple orders per session.
- Moving an order or session to another table.
- Merging sessions where permitted.
- Closing a session after settlement and service completion.

# 12. POS architecture

## 12.1 Core capabilities

- Dine-in, takeaway and counter sales.
- Table assignment.
- Product and category search.
- Modifier and quantity selection.
- Item notes.
- Discounts subject to permissions.
- Send orders to kitchen.
- Record cash and supported manual payments.
- Split and partial payments where approved.
- Print standard receipts.
- View order history.
- Open and close cashier shifts.
- Handle failed requests and reconnect safely.

## 12.2 Suggested screen composition

```text
+--------------------------------------------------------------+
| Branch | Cashier | Shift | Connection | Notifications        |
+----------------+---------------------------+-----------------+
| Categories     | Menu products              | Current order   |
|                |                            |                 |
| Search         | Product cards               | Items           |
|                |                            | Modifiers       |
|                |                            | Notes           |
|                |                            | Subtotal        |
|                |                            | Discount        |
|                |                            | Total           |
+----------------+---------------------------+-----------------+
| Quick actions: Hold | Send to Kitchen | Pay | Print | Clear   |
+--------------------------------------------------------------+
```

## 12.3 POS interaction requirements

- Minimize unnecessary page navigation.
- Use AJAX for routine actions.
- Prevent duplicate checkout submissions.
- Show clear loading and failure states.
- Keep the server authoritative.
- Reconcile the interface with server state after reconnect.
- Support touch screens and practical keyboard shortcuts.
- Make destructive or financial actions confirmable and auditable.

# 13. Kitchen Display System (KDS)

## 13.1 Initial scope

The MVP may use one kitchen station. Design the data model so multiple stations can be added later.

Potential future stations:

- Main kitchen.
- Grill.
- Drinks.
- Bar.
- Dessert.
- Bakery.

## 13.2 Kitchen ticket information

A ticket should show:

- Order number.
- Order type.
- Table or pickup reference.
- Time received.
- Items and quantities.
- Modifiers.
- Customer/staff notes.
- Item or ticket status.
- Elapsed preparation time.
- Priority where applicable.

## 13.3 Kitchen workflow

```text
New → Accepted / Preparing → Ready → Collected / Served
```

Item-level status should be supported where different items in one order may finish at different times.

## 13.4 KDS usability

- High-contrast display.
- Large readable text.
- Clear status colors and labels.
- Elapsed-time indicators.
- Filters by status or station.
- Optional sound notification.
- Fullscreen mode.
- Reconnect and refresh behavior.
- No dependence on a WebSocket message as the only record of an order.

# 14. Realtime architecture

## 14.1 Proposed stack

- Laravel Reverb as the WebSocket server.
- Laravel Echo in browser clients.
- Redis for queues/cache where configured.
- Laravel events and broadcasting.
- AJAX/API refresh as a fallback.

## 14.2 Realtime events

- `OrderCreated`
- `OrderUpdated`
- `OrderSentToKitchen`
- `OrderItemStatusUpdated`
- `OrderReady`
- `OrderCompleted`
- `PaymentRecorded`
- `TableStatusUpdated`
- `MenuAvailabilityUpdated`

## 14.3 Channel design examples

```text
tenant.{tenantId}.branch.{branchId}.pos
tenant.{tenantId}.branch.{branchId}.kitchen
tenant.{tenantId}.branch.{branchId}.tables
tenant.{tenantId}.orders.{orderPublicId}
public.orders.{trackingToken}
```

These are naming examples. Channel authorization must verify the user's membership and branch permissions. Public tracking channels must expose only the minimum information needed and must use unguessable, revocable tokens.

## 14.4 Reliability rules

- Persist the business event/state in MySQL first.
- Broadcast after commit.
- Authorize every private channel.
- Avoid sending sensitive customer or payment data in broadcasts.
- Clients must handle disconnects and reconnects.
- On reconnect, fetch current state through the API.
- Use polling or manual refresh as a fallback.
- Consider an outbox pattern if reliable event delivery becomes a critical requirement.

# 15. QR menu architecture

## 15.1 QR token design

Do not encode sequential database IDs in public QR URLs.

Use an opaque, cryptographically random token. Store a token hash where practical, and resolve it server-side.

Each token should:

- Be unique and sufficiently random.
- Be associated with a tenant, branch and optionally a table.
- Be revocable and replaceable.
- Have an active/inactive state.
- Be validated on every public request.
- Be protected by rate limits and abuse controls.

## 15.2 QR types

Initial focus: table-specific QR codes.

Possible future types:

- Branch menu QR.
- Takeaway counter QR.
- Event/temporary QR.
- Campaign QR.

## 15.3 Public customer experience

1. Customer scans the QR code.
2. Public endpoint resolves the token.
3. Customer sees the restaurant/branch identity and menu.
4. Customer browses categories and available products.
5. Customer selects modifiers and adds items to cart.
6. Customer reviews the cart.
7. Customer submits the order.
8. Server validates and stores the order.
9. Customer receives an order reference and permitted tracking view.

Customer accounts should not be mandatory for the initial QR ordering experience unless a requirement explicitly calls for them.

## 15.4 Performance and usability

- Mobile-first responsive layout.
- Optimized and compressed images.
- Lazy loading for product images.
- Cache public menu data carefully.
- Invalidate/update caches when menu availability or price changes.
- Minimize JavaScript and page weight.
- Support slow or unstable connections.
- Provide clear empty, unavailable and retry states.
- Do not cache private order/customer data publicly.

# 16. Payment architecture

## 16.1 Initial payment methods

Initial supported methods may include:

- Cash.
- Manually recorded mobile money.
- Bank transfer/reference where required.

Manual recording must clearly distinguish a cashier-entered record from an automatically verified provider transaction.

## 16.2 Potential Tanzania payment integrations

Potential providers and channels to investigate include:

- M-Pesa.
- Airtel Money.
- Mixx by Yas.
- HaloPesa.
- Selcom or other payment aggregators.
- Pesapal or other supported payment providers.
- Bank and card payment channels.

Provider availability, API access, settlement rules, fees, webhook behavior, commercial eligibility and certification must be verified directly before implementation. Do not assume that a public payment method name means an API is available to TamuTap.

## 16.3 Payment data

A payment record should capture as appropriate:

- Tenant and branch.
- Related order.
- Payment method.
- Amount and currency.
- Provider and provider transaction reference.
- Internal transaction reference.
- Status.
- Received/initiated by.
- Created and confirmed timestamps.
- Provider response metadata, with secrets and unnecessary personal data excluded.

One order may have multiple payment records to support split and partial payments.

## 16.4 Provider callback workflow

```mermaid
sequenceDiagram
    participant POS as POS / Customer
    participant APP as TamuTap
    participant PAY as Payment Provider
    participant DB as MySQL

    POS->>APP: Initiate payment
    APP->>DB: Create pending payment transaction
    APP->>PAY: Initiate provider request
    PAY-->>APP: Provider response / callback
    APP->>APP: Verify callback signature and transaction
    APP->>DB: Lock and update payment idempotently
    APP->>DB: Recalculate order payment status
    APP-->>POS: Return current payment state
```

## 16.5 Financial controls

- Verify callback signatures or provider authentication.
- Validate amount, currency, merchant/account and transaction reference.
- Make callbacks idempotent.
- Prevent duplicate payment recording.
- Restrict refunds to authorized roles.
- Record refund reasons and references.
- Preserve payment history; do not delete finalized payment records.
- Reconcile provider settlements against internal records.
- Do not mark a provider payment as successful based solely on a browser redirect.

## 16.6 Fiscal receipt boundary

A TamuTap order receipt is a restaurant operational receipt. It must **not** be represented as a TRA fiscal receipt unless the system has completed the required fiscal integration and approvals. EFD/VFD integration is a separate workstream requiring current TRA requirements and provider/technical verification.

# 17. Receipt and printing architecture

## 17.1 Initial approach

Use browser-based HTML receipt templates and dedicated print CSS.

Initial target: common 80mm thermal receipt printers. Support 58mm layouts if practical. A4 printing may be added for reports or invoices.

## 17.2 Receipt content

- Restaurant and branch name.
- Logo and contact details where configured.
- Receipt/order number.
- Date and time in branch timezone.
- Cashier.
- Table/order type.
- Items, quantities and prices.
- Modifiers and item notes where appropriate.
- Subtotal.
- Discount.
- Tax/service charge where configured and legally applicable.
- Grand total.
- Amount paid and balance.
- Payment method and reference.
- Footer message.

## 17.3 Printing considerations

- Provide a dedicated print stylesheet.
- Hide navigation and interactive controls in print mode.
- Avoid page breaks within receipt lines where possible.
- Test actual printer widths and browser scaling.
- Provide a reprint action subject to permission and audit policy.
- Direct ESC/POS printing may be considered later if browser printing is insufficient.

# 18. Frontend architecture

## 18.1 Technologies

- HTML5.
- Bootstrap 5.
- CSS.
- JavaScript.
- jQuery.
- AJAX using a shared request utility.
- Laravel Echo for realtime events.
- Bootstrap Icons or another consistent icon set.

React or Vue is not required for the initial release.

## 18.2 View layout groups

```text
resources/views/
├── layouts/
│   ├── platform.blade.php
│   ├── tenant.blade.php
│   ├── pos.blade.php
│   ├── kitchen.blade.php
│   └── public-menu.blade.php
├── platform/
├── tenant/
├── restaurants/
├── branches/
├── staff/
├── menu/
├── tables/
├── orders/
├── pos/
├── kitchen/
├── payments/
├── reports/
├── subscriptions/
└── public/
```

## 18.3 JavaScript organization

```text
resources/js/
├── app.js
├── ajax.js
├── realtime.js
├── pos.js
├── orders.js
├── kitchen.js
├── menu.js
├── tables.js
└── reports.js
```

Keep modules focused. Avoid putting all application logic into one large JavaScript file.

## 18.4 Shared AJAX behavior

The shared AJAX layer should handle:

- CSRF headers.
- JSON serialization and response parsing.
- Validation errors.
- Authentication/session expiry.
- Authorization failures.
- Network errors and timeouts.
- Loading states.
- Duplicate submission prevention.
- Consistent user notifications.
- Safe handling of server error messages.

## 18.5 UI design baseline

Suggested palette:

| Token | Value | Usage |
|---|---|---|
| Primary | `#0F766E` | Main actions and brand color |
| Primary dark | `#115E59` | Hover and dark emphasis |
| Accent | `#F59E0B` | Attention and secondary emphasis |
| Success | `#16A34A` | Successful states |
| Danger | `#DC2626` | Errors and destructive actions |
| Background | `#F8FAFC` | Application background |
| Text | `#0F172A` | Main text |
| Muted | `#64748B` | Secondary text |

Use consistent spacing, typography, cards, tables, badges, dialogs and responsive navigation. POS and kitchen screens should prioritize task speed and readability over decorative UI.

# 19. Reporting architecture

## 19.1 Initial reports

- Daily sales.
- Sales by date range.
- Sales by branch.
- Sales by order type.
- Order count and average order value.
- Sales by menu item and category.
- Payment method totals.
- Sales by cashier.
- Hourly sales.
- Discounts.
- Cancellations.
- Refunds.

## 19.2 Filters

Where applicable:

- Date range.
- Branch.
- Order type.
- Payment method.
- Cashier.
- Order status.
- Payment status.
- Category.
- Menu item.

## 19.3 Reporting controls

- Every report must be tenant-scoped.
- Branch restrictions must be enforced.
- Financial reports require appropriate permissions.
- Use branch timezone for date boundaries.
- Ensure totals reconcile with order and payment records.
- Paginate detailed results.
- Optimize expensive reports after measuring actual query performance.
- Add cached aggregates or reporting tables only when needed.

# 20. Subscription architecture

## 20.1 Core concepts

- Subscription plans.
- Plan features and limits.
- Tenant subscription.
- Trial period.
- Billing period.
- Subscription payment/transaction.
- Renewal and expiry.
- Grace period.
- Suspension and reactivation.
- Plan upgrade/downgrade.

## 20.2 Configurable feature limits

Potential plan limits:

- Number of branches.
- Number of staff accounts.
- Number of menu items.
- QR menu availability.
- Kitchen display.
- Reporting features.
- Inventory module.
- Advanced analytics.
- Integrations.

Do not hardcode plan names and limits across controllers. Use a centralized subscription/feature service.

## 20.3 Subscription lifecycle

```text
Pending → Trial / Active → Past Due → Grace Period → Suspended
                                     ↘ Reactivated
Active → Cancelled → Archived (subject to retention policy)
```

The application should define what remains accessible during past-due and suspended states. Do not destroy tenant data when a subscription expires.

# 21. Notifications architecture

## 21.1 Initial channels

- In-app notifications.
- Realtime browser notifications.

Future channels:

- Email.
- SMS.
- WhatsApp.
- Web push/mobile push.

## 21.2 Notification events

- New order.
- Kitchen ticket created.
- Order ready.
- Payment recorded.
- Refund recorded.
- Staff invitation.
- Subscription expiring.
- Subscription expired.
- Important platform notice.

Notifications must be tenant-scoped and should track delivery/read status where relevant. Retry transient delivery failures through queues.

# 22. Security architecture

## 22.1 Security objectives

Protect:

- Tenant and branch data.
- Orders and payments.
- Staff identities and permissions.
- Customer information.
- Menu and pricing configuration.
- Subscription and platform administration.
- Uploaded files and generated exports.
- Public QR and order-tracking endpoints.

## 22.2 Required controls

- HTTPS for all production traffic.
- Secure password hashing.
- Session security and CSRF protection.
- Server-side authorization and tenant isolation.
- Form Request validation.
- Output escaping and safe rendering to prevent XSS.
- Parameterized database queries and safe ORM usage.
- Rate limiting on login, QR and public ordering endpoints.
- Upload type, size and content validation.
- Webhook signature/authentication verification.
- Idempotency for retry-prone financial/order operations.
- Audit logging for sensitive actions.
- MFA for privileged accounts where practical.
- Secrets stored outside source control.
- Least-privilege database and infrastructure accounts.
- Security updates and dependency review.
- Tested backups and recovery procedures.

## 22.3 Threats and mitigations

| Threat | Mitigation |
|---|---|
| Cross-tenant data leakage | Central tenant context, policies, scoped queries and isolation tests |
| Broken access control | Server-side RBAC and branch checks |
| Privilege escalation | Permission separation and audit logging |
| SQL injection | Parameterized queries, ORM and validation |
| Cross-site scripting | Context-aware output escaping and safe content handling |
| CSRF | Laravel CSRF protection and secure session handling |
| Session theft | HTTPS, secure cookies, session rotation and expiry |
| Brute-force login | Rate limits, throttling and optional MFA |
| QR token guessing/abuse | Cryptographically random tokens, revocation and rate limits |
| Duplicate orders/payments | Idempotency and database constraints |
| Forged payment callbacks | Signature verification and transaction validation |
| Refund abuse | Restricted permissions, reasons and immutable history |
| Malicious uploads | File validation, storage isolation and safe serving |
| WebSocket data leakage | Private channels and authorization callbacks |
| Data loss | Offsite backups and restore testing |
| API abuse | Rate limits, authorization and monitoring |

## 22.4 Audit logging

Audit sensitive actions, including:

- Successful and failed login events.
- Password reset/security events.
- Tenant, branch, staff and role changes.
- Menu price changes.
- Order cancellation.
- Discounts.
- Payment recording and refund.
- Cashier shift opening/closing.
- Subscription changes.
- Tenant suspension/reactivation.
- QR token creation and revocation.

Suggested audit fields:

```text
id
tenant_id
branch_id
user_id
event
entity_type
entity_id
description
before_values
after_values
ip_address
user_agent
created_at
```

Minimize sensitive personal data in audit metadata. Audit records should be append-oriented and protected from ordinary user modification.

## 22.5 Tanzania privacy and compliance

Before production launch, assess applicable Tanzanian personal-data protection requirements, including whether TamuTap and its restaurant customers must register with the Personal Data Protection Commission (PDPC), their controller/processor responsibilities, lawful processing, notices, retention, data-subject requests, security safeguards and cross-border transfer rules.

This document is not legal advice. Obtain current legal/compliance guidance and verify the obligations applicable to the actual operating model.

# 23. Infrastructure and deployment architecture

## 23.1 Initial deployment components

- Ubuntu LTS server.
- Nginx.
- PHP-FPM.
- Laravel application.
- MySQL.
- Redis.
- Laravel queue workers.
- Laravel Reverb service.
- TLS certificate.
- Application storage.
- Scheduled task runner.
- Offsite backup destination.
- Monitoring and alerting.

## 23.2 Initial VPS planning estimate

A pilot environment may begin around:

- 2–4 vCPU.
- 4–8 GB RAM.
- 80–160 GB SSD.

This is only a starting estimate. Actual sizing depends on traffic, image storage, queue load, concurrent POS/KDS sessions, database workload and retention. Measure the pilot before committing to capacity.

## 23.3 Environments

Maintain separate environments:

- Local development.
- Staging/testing.
- Production.

Do not use production customer data in development unless appropriately anonymized and authorized.

## 23.4 Deployment flow

```mermaid
flowchart TD
    DEV["Developer changes"]
    GIT["Git repository / review"]
    CI["Automated tests and checks"]
    STAGE["Deploy to staging"]
    UAT["Acceptance / smoke tests"]
    BACKUP["Production backup checkpoint"]
    PROD["Deploy to production"]
    MIGRATE["Run reviewed migrations"]
    RESTART["Restart workers / Reverb as required"]
    HEALTH["Health checks and monitoring"]
    ROLLBACK["Rollback plan if deployment fails"]

    DEV --> GIT --> CI --> STAGE --> UAT --> BACKUP --> PROD
    PROD --> MIGRATE --> RESTART --> HEALTH
    HEALTH -->|Failure| ROLLBACK
```

Deployment checklist:

1. Review and merge approved code.
2. Run automated tests and static checks.
3. Deploy to staging.
4. Run smoke and acceptance tests.
5. Confirm backup and rollback readiness.
6. Deploy release to production.
7. Run reviewed migrations.
8. Clear/rebuild caches as required.
9. Restart queue workers and realtime services as required.
10. Verify login, QR menu, POS, order, kitchen, payment and receipt flows.
11. Monitor errors and resource usage.

Store secrets in environment/configuration management, never in Git.

# 24. Backup and disaster recovery

## 24.1 Backup strategy

- Daily MySQL backups at minimum.
- More frequent backups or binary-log-based recovery if the required RPO demands it.
- Offsite copies in a separate protected location.
- Application source maintained in Git.
- Secure backup of required configuration and uploaded media.
- Defined retention schedule.
- Restricted backup access.
- Automated backup success/failure alerts.
- Regular restore tests.

## 24.2 Recovery targets

Initial planning targets:

| Metric | Proposed target |
|---|---|
| RPO | 24 hours |
| RTO | 4–8 hours |

These are targets, not guarantees. A daily backup by itself may not achieve a 24-hour RPO in every failure scenario. Validate the backup frequency, replication/binlog configuration, restore time and media recovery process.

## 24.3 Recovery procedure

1. Identify and classify the incident.
2. Stop or isolate affected services if necessary.
3. Confirm the last known-good backup and recovery point.
4. Restore infrastructure and application files.
5. Restore database and required media.
6. Validate tenant, order and payment integrity.
7. Reconcile transactions against provider records where needed.
8. Re-enable services in a controlled order.
9. Notify affected stakeholders as appropriate.
10. Document the incident and corrective actions.

# 25. Performance and scalability

## 25.1 Initial performance objectives

Proposed targets for pilot measurement:

| Operation | Initial target |
|---|---:|
| QR menu initial load | Under 3 seconds on a reasonable test connection |
| Ordinary AJAX action | Under 2 seconds |
| Order submission | Under 3 seconds |
| Kitchen event delivery | Under 2 seconds |
| Normal operational report | Under 5 seconds |

These targets depend on device, network, server and workload. Define test conditions and measure percentiles rather than relying on averages alone.

## 25.2 Optimization techniques

- Index actual query patterns.
- Avoid N+1 queries.
- Use eager loading where appropriate.
- Paginate large datasets.
- Cache suitable public menu/configuration data.
- Invalidate caches after relevant updates.
- Use queues for non-blocking tasks.
- Compress and resize uploaded images.
- Lazy-load images.
- Keep public menu JavaScript lightweight.
- Avoid broadcasting unnecessary payloads.
- Optimize reports using measured query plans.
- Monitor database connections, CPU, memory, queue delay and WebSocket connections.

## 25.3 Scaling path

1. **Pilot:** One appropriately sized VPS, one application deployment, MySQL and Redis.
2. **Growing usage:** Separate queue/realtime processes, improve monitoring, tune database and add storage/CDN.
3. **Higher load:** Separate database and application servers, managed Redis, load balancing and dedicated realtime capacity.
4. **Large scale:** Consider read replicas, reporting database/warehouse, service extraction and regional infrastructure only when justified by measured demand.

# 26. Testing strategy

## 26.1 Test levels

- Unit tests for calculations and domain rules.
- Feature tests for Laravel routes and workflows.
- API tests for request/response behavior.
- Integration tests for database, queues, realtime and payment adapters.
- Tenant-isolation tests.
- Authorization and branch-access tests.
- Browser/UI tests for POS, QR menu and kitchen.
- Performance/load tests.
- Security tests.
- Regression tests.
- User acceptance tests with pilot restaurants.

## 26.2 Critical test scenarios

- A tenant cannot view or change another tenant's data.
- A branch user cannot access an unauthorized branch.
- A revoked QR token cannot submit orders.
- A public customer cannot manipulate server-calculated prices.
- Duplicate order submissions do not create duplicate orders.
- Invalid order state transitions are rejected.
- Order items preserve sold-price snapshots.
- Kitchen receives valid orders and can recover after reconnect.
- Payment callbacks are authenticated and idempotent.
- Duplicate callbacks do not duplicate payment totals.
- Refunds require authorization and preserve history.
- Reports reconcile with underlying transactions.
- Subscription restrictions are enforced consistently.
- Backup restoration recovers a usable system.

## 26.3 Suggested pilot load scenarios

Initial test scenarios to validate, not guaranteed capacity claims:

- 500 concurrent public menu visitors.
- 100 order submissions in a defined test window.
- 50 active POS users.
- 50 kitchen display clients.
- 100 realtime-connected browser clients.

Use k6, Locust or an equivalent load-testing tool. Define realistic request mixes, ramp-up, duration and pass/fail thresholds.

## 26.4 Suggested tools

- Pest or PHPUnit.
- Laravel HTTP testing tools.
- Browser automation such as Playwright.
- Postman or equivalent API client.
- k6 or Locust.
- OWASP ZAP.
- Laravel Telescope in non-production environments, with access controls.
- Database query profiling and server monitoring tools.

# 27. Coding standards and implementation rules

## 27.1 General standards

- Follow Laravel conventions and PSR-12.
- Use clear names and small methods.
- Keep controllers thin.
- Use Form Requests for validation.
- Use Policies/Gates for authorization.
- Use Actions/Services for meaningful business workflows.
- Use database transactions for multi-record financial/order operations.
- Write tests for critical rules.
- Document non-obvious decisions.
- Review dependencies and keep them updated.

## 27.2 Naming conventions

| Item | Example |
|---|---|
| Model | `Order` |
| Controller | `OrderController` |
| Action | `CreateOrderAction` |
| Service | `PaymentService` |
| Table | `orders` |
| Column | `payment_status` |
| Route | `orders/{order}/payments` |
| Permission | `payments.refund` |
| Event | `OrderCreated` |

## 27.3 Non-negotiable rules

- Never trust a tenant or branch ID supplied by the browser without authorization.
- Never run tenant-owned queries without a validated tenant scope.
- Never trust client-calculated totals.
- Never use floating-point types for money.
- Never delete finalized financial transactions.
- Never accept arbitrary order/payment state changes.
- Never broadcast sensitive information to broad channels.
- Never store secrets in source control.
- Never treat a normal TamuTap receipt as a TRA fiscal receipt.
- Never assume a successful browser redirect proves payment success.
- Never rely on realtime delivery as the only persistence mechanism.

## 27.4 Required developer documentation

Maintain:

- Installation and local setup guide.
- Environment variable reference.
- Database migration and seeding guide.
- API documentation.
- Deployment and rollback guide.
- Backup and recovery guide.
- Security and access-control guide.
- User/admin operating guide.
- Release notes and architecture decision log.

# 28. Implementation sequence

The following sequence is a dependency-aware baseline. Detailed sprint planning should be maintained separately.

| Phase | Workstream | Main deliverables |
|---:|---|---|
| 1 | Project foundation | Laravel setup, coding standards, environments, CI, base layouts |
| 2 | Authentication and tenancy | Login, users, memberships, tenant context, isolation tests |
| 3 | Restaurant and branches | Tenant profile, restaurants, branches and settings |
| 4 | Staff and permissions | Roles, permissions, branch assignments and audit |
| 5 | Menu | Categories, items, images, prices, modifiers and availability |
| 6 | Tables and QR | Tables, secure tokens, QR generation and revocation |
| 7 | Public QR menu | Mobile menu, cart, validation and customer order submission |
| 8 | Order engine | Order lifecycle, snapshots, totals, idempotency and history |
| 9 | POS | Cashier interface, table/counter/takeaway workflow and shifts |
| 10 | Kitchen | Ticket creation, KDS interface, status updates and realtime |
| 11 | Payments and receipts | Cash/manual mobile-money records, payment history, refunds and printing |
| 12 | Reporting | Sales, order, product, cashier and payment reports |
| 13 | Subscription | Plans, feature limits, trial, expiry and tenant restrictions |
| 14 | Security and QA | Isolation, authorization, performance, security and regression testing |
| 15 | Pilot and deployment | Production deployment, monitoring, onboarding and pilot feedback |

Do not begin advanced inventory or provider integrations until the core order, payment and tenant-isolation workflows are stable.

# 29. Future extensions

Potential future modules:

- Inventory and stock movements.
- Ingredients, recipes and stock deduction.
- Suppliers and purchase orders.
- Inter-branch stock transfers.
- Delivery and dispatch.
- Reservations and table booking.
- Loyalty and customer CRM.
- WhatsApp notifications and ordering.
- Native mobile applications.
- Automated mobile-money/card integrations.
- TRA fiscal integration.
- AI-assisted analytics and forecasting.
- Multi-country configuration and localization.

Each extension requires its own requirements, data design, security review and acceptance criteria.

# 30. Technical risks and mitigations

| Risk | Impact | Mitigation |
|---|---|---|
| Tenant data leakage | Critical | Central tenant context, policies, scoped queries and automated tests |
| Duplicate orders | High | Idempotency keys and unique constraints |
| Duplicate payments | Critical | Provider reference uniqueness, callback verification and idempotent updates |
| Realtime outage | Medium/High | Persist first, reconnect, API refresh and monitoring |
| Unstable restaurant internet | High | Retry-safe operations, clear offline/error states and server reconciliation |
| QR abuse | Medium | Opaque tokens, revocation, rate limiting and validation |
| Unauthorized discounts/refunds | High | Fine-grained permissions and audit |
| Data loss | Critical | Offsite backups, recovery targets and restore drills |
| Server overload | High | Monitoring, load testing, queues and scaling plan |
| Subscription disputes | Medium | Transparent status, grace policy, payment history and support process |
| Printer incompatibility | Medium | Test common printer models and provide browser print fallback |
| Fiscal receipt confusion | High | Clear receipt labeling and separate fiscal integration scope |

# 31. Architecture Decision Records (ADR)

| ADR | Decision | Rationale |
|---|---|---|
| ADR-01 | Modular monolith for MVP | Lower deployment and operational complexity |
| ADR-02 | Shared database/schema initially | Cost-effective tenant model for early scale |
| ADR-03 | Central tenant context | Consistent tenant and branch isolation |
| ADR-04 | Laravel backend | Product team's chosen framework and ecosystem |
| ADR-05 | MySQL relational database | Transactional order and payment integrity |
| ADR-06 | Bootstrap 5 and jQuery frontend | Practical responsive UI without mandatory SPA complexity |
| ADR-07 | AJAX for interactive workflows | Efficient POS and menu interactions |
| ADR-08 | Laravel Reverb for realtime | Laravel-native broadcasting approach |
| ADR-09 | Redis for cache/queues | Background processing and cache support |
| ADR-10 | Server-authoritative pricing | Prevent client-side price manipulation |
| ADR-11 | Transaction snapshots | Preserve historical sale details |
| ADR-12 | Idempotency for retry-prone operations | Prevent duplicate orders and payments |
| ADR-13 | Preserve payment history | Financial traceability and reconciliation |
| ADR-14 | Opaque public QR tokens | Reduce token guessing and internal ID exposure |
| ADR-15 | Separate order and payment states | Reflect independent operational and financial lifecycles |
| ADR-16 | Browser printing initially | Lower initial integration complexity |
| ADR-17 | Versioned API-oriented design | Support future clients and integrations |
| ADR-18 | Central subscription feature service | Consistent plan and limit enforcement |

Changes to these decisions should be recorded with the reason, impact and approval.

# 32. Technical acceptance criteria

The architecture is considered implemented to baseline when the following are demonstrated:

| ID | Acceptance criterion |
|---|---|
| SAT-01 | A platform administrator can create and manage a tenant. |
| SAT-02 | Tenant context is resolved from trusted server-side information. |
| SAT-03 | Tenant A cannot access Tenant B's records through web, API, export, jobs or realtime channels. |
| SAT-04 | Branch access is checked independently from tenant membership. |
| SAT-05 | Authentication, session security and permission checks work as designed. |
| SAT-06 | Tenant menu records are isolated and branch availability is enforced. |
| SAT-07 | QR tokens are opaque, unique and associated with the correct location. |
| SAT-08 | Revoked or invalid QR tokens cannot access the associated ordering workflow. |
| SAT-09 | Order submission validates current menu data and calculates prices server-side. |
| SAT-10 | Repeated submission with the same idempotency key does not create duplicate orders. |
| SAT-11 | Order transitions follow defined business rules. |
| SAT-12 | POS supports the approved dine-in, takeaway and counter workflows. |
| SAT-13 | Kitchen tickets are generated correctly and authorized clients receive updates. |
| SAT-14 | Realtime clients can recover current state after disconnecting. |
| SAT-15 | Payments are recorded with correct tenant, branch, order, amount and currency. |
| SAT-16 | Duplicate provider callbacks do not duplicate payment records or totals. |
| SAT-17 | Refunds are permission-controlled and audited. |
| SAT-18 | Standard receipts can be printed using the supported browser/printer setup. |
| SAT-19 | Reports enforce tenant/branch access and reconcile with transaction records. |
| SAT-20 | Subscription plan limits and lifecycle restrictions are enforced centrally. |
| SAT-21 | Backup and restoration procedures are documented and tested. |
| SAT-22 | Production deployment uses protected configuration and HTTPS. |
| SAT-23 | Critical tenant-isolation, authorization, order and payment tests pass. |
| SAT-24 | Pilot acceptance confirms the agreed MVP workflows are usable and reliable. |

# 33. Final implementation baseline

SS-SATD-002 establishes the technical direction for TamuTap alongside SS-SRS-001.

The implementation priority is:

1. Data integrity.
2. Tenant and branch isolation.
3. Financial accuracy and traceability.
4. Security and authorization.
5. Order/POS reliability.
6. Kitchen and realtime reliability.
7. Usability on restaurant devices.
8. Performance.
9. Maintainability.
10. Extensibility.

The next technical document is **SS-DDD-003 — Database Design Document**, which should define the complete MySQL schema, relationships, constraints, indexes, ER diagrams, Laravel model relationships, migration strategy and seed data.

---

**End of Document — SS-SATD-002**
