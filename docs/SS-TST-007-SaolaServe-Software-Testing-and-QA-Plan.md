
# TamuTap
# Software Testing & Quality Assurance Plan

| Document Attribute | Details |
|---|---|
| Document Title | Software Testing & Quality Assurance Plan |
| Product Name | TamuTap |
| Document ID | SS-TST-007 |
| Version | 1.0 |
| Status | Draft for Development |
| Date | 18 November 2026 |
| Document Type | Technical / Quality Assurance |
| Classification | Internal |
| Prepared For | Saola Company Limited |
| Primary Technology | Laravel, MySQL, Bootstrap 5, JavaScript, jQuery, AJAX |
| Architecture | Multi-Tenant SaaS Modular Monolith |
| Related Document 01 | SS-SRS-001 — Software Requirements Specification |
| Related Document 02 | SS-SATD-002 — System Architecture & Technical Design |
| Related Document 03 | SS-DDD-003 — Database Design Document |
| Related Document 04 | SS-API-004 — API Specification Document |
| Related Document 05 | SS-UIUX-005 — UI/UX Design Specification |
| Related Document 06 | SS-SEC-006 — Security Architecture & Implementation Specification |

---

# 1. Introduction

## 1.1 Purpose

This document defines the Software Testing and Quality Assurance (QA) strategy for TamuTap.

It establishes the testing processes, responsibilities, environments, tools, test scenarios, acceptance criteria, defect management procedures, and release requirements necessary to ensure that TamuTap is reliable, secure, accurate, scalable, and suitable for commercial restaurant operations.

TamuTap is a multi-tenant restaurant management SaaS platform. A defect may affect several restaurants, expose one tenant's information to another, cause incorrect financial calculations, duplicate orders, or disrupt kitchen operations.

Testing must therefore go beyond verifying whether individual screens work.

The testing strategy must establish confidence in:

- Functional correctness.
- Multi-tenant data isolation.
- Restaurant and branch separation.
- Order lifecycle integrity.
- POS transaction accuracy.
- Payment and refund integrity.
- Kitchen order synchronization.
- QR menu availability.
- Real-time event delivery.
- Subscription and access restrictions.
- Security and privacy.
- Performance and availability.
- Browser and device compatibility.
- Backup and recovery.
- Production deployment readiness.

## 1.2 Testing Objectives

The objectives are to:

1. Verify that implemented functionality satisfies approved business requirements.
2. Detect defects before they reach production.
3. Ensure tenant data cannot be accessed by unauthorized tenants.
4. Validate all financial calculations using reliable decimal arithmetic.
5. Prevent duplicate orders, payments, refunds, and other financial operations.
6. Verify that POS, waiter, kitchen, and management workflows remain synchronized.
7. Confirm that API endpoints enforce authentication, authorization, and validation.
8. Verify that the system performs acceptably under expected restaurant workloads.
9. Establish repeatable automated regression testing.
10. Provide evidence that a release is safe for pilot or production deployment.

## 1.3 Scope

This plan covers testing for the following TamuTap modules:

| Module | Testing Coverage |
|---|---|
| Platform Administration | Platform users, tenants, plans, subscriptions, system settings |
| Tenant Management | Restaurant registration, tenant settings, profile |
| Branch Management | Branch creation, branch access, branch-level configuration |
| Staff Management | Invitations, user accounts, roles, permissions |
| Menu Management | Categories, products, prices, availability |
| Modifier Management | Modifier groups, required selections, additional prices |
| Table Management | Tables, table status, QR generation |
| Public QR Menu | Menu browsing, cart, order submission |
| Order Management | Order creation, updates, cancellation, completion |
| POS | Dine-in, takeaway, counter orders, cashier workflows |
| Kitchen Display | Kitchen tickets, item statuses, preparation workflow |
| Payments | Cash, manual mobile money, bank transfer, partial payments |
| Refunds | Refund recording, approval, financial reconciliation |
| Receipts | Receipt generation and thermal printing |
| Reports | Sales, payments, orders, cashier and product reports |
| Subscriptions | Plans, limits, trials, renewals, suspension |
| Notifications | In-app and other configured notifications |
| Audit Logs | Tracking of sensitive operational activities |
| Realtime | Order and kitchen event delivery |
| Security | Authentication, authorization, tenant isolation, application security |

## 1.4 Out of Scope

The following are excluded from the initial MVP testing scope unless separately approved:

- Automated integration with every Tanzanian mobile money provider.
- TRA fiscal receipt certification or fiscal device integration.
- Advanced inventory and supplier management.
- Advanced delivery management.
- Loyalty and reward programmes.
- AI-based sales forecasting.
- Native Android and iOS applications.
- Complex third-party accounting integrations.

These features require their own requirements, test cases, and acceptance criteria when introduced.

---

# 2. Quality Assurance Principles

TamuTap QA shall follow these principles.

## 2.1 Test Early

Testing begins during requirements analysis and development, not only after implementation.

Every feature should have defined acceptance criteria before development is considered complete.

## 2.2 Test Business Workflows

Testing must validate complete restaurant workflows rather than isolated screens.

Example:

Customer scans QR → opens menu → selects products → submits order → waiter or POS receives order → kitchen prepares items → order becomes ready → customer is served → payment is recorded → receipt is generated → sales report is updated.

## 2.3 Security Is Mandatory

Security and tenant isolation are release-blocking requirements.

A system that works functionally but exposes one restaurant's information to another must not be released.

## 2.4 Financial Accuracy Is Mandatory

All financial operations must be tested for:

- Correct arithmetic.
- Correct currency handling.
- Correct discounts and taxes where configured.
- Partial payments.
- Multiple payment methods.
- Refunds.
- Duplicate submissions.
- Concurrent transactions.
- Reconciliation.

## 2.5 Automation Where Practical

Repeated tests should be automated, particularly:

- Authentication.
- Tenant isolation.
- Order creation.
- Pricing calculations.
- Payment operations.
- Permission enforcement.
- API validation.
- Critical regression scenarios.

## 2.6 Production-Like Testing

Final acceptance testing must use an environment that resembles production in configuration, database engine, queue processing, cache, and real-time infrastructure.

---

# 3. Testing Strategy

TamuTap will use a layered testing approach.

## 3.1 Testing Levels

| Testing Level | Purpose | Primary Responsibility |
|---|---|---|
| Unit Testing | Verify individual methods, classes and calculations | Developers |
| Feature Testing | Verify complete Laravel application features | Developers / QA |
| Integration Testing | Verify communication between modules and services | Developers / QA |
| API Testing | Verify endpoint behaviour and contracts | Developers / QA |
| Database Testing | Verify relationships, constraints and transactions | Developers |
| UI Testing | Verify user interface and interaction | QA |
| End-to-End Testing | Verify complete business workflows | QA |
| Security Testing | Verify security controls and vulnerabilities | Developer / Security Tester |
| Performance Testing | Verify response times and concurrency | QA / Technical Lead |
| User Acceptance Testing | Verify business suitability | Restaurant Representatives |
| Regression Testing | Ensure changes do not break existing functionality | QA / Developers |

## 3.2 Unit Testing

Unit tests verify isolated business logic without requiring the complete application workflow.

Important targets include:

- Order subtotal calculation.
- Modifier price calculation.
- Discount calculation.
- Configured tax calculation.
- Grand total calculation.
- Payment balance calculation.
- Refund balance calculation.
- Subscription expiry calculations.
- Permission evaluation.
- QR token validation.
- Order state transition rules.
- Branch access validation.

Example:

A menu item costs TZS 10,000.

A customer selects two units and adds a modifier costing TZS 2,000 per unit.

Expected calculation:

- Item base total: TZS 20,000.
- Modifier total: TZS 4,000.
- Expected line total: TZS 24,000.

The test must verify the exact expected decimal value.

## 3.3 Feature Testing

Feature tests verify complete Laravel application behaviour through HTTP requests and application services.

Examples:

- Restaurant owner creates a branch.
- Manager creates a menu category.
- Cashier creates a POS order.
- Waiter submits an order from a table.
- Kitchen staff updates preparation status.
- Cashier records payment.
- Owner views branch sales report.

Feature tests should use the actual configured database engine where database-specific behaviour matters.

## 3.4 Integration Testing

Integration testing verifies that separate application components work correctly together.

Examples:

- Order creation updates order items and totals.
- Order submission creates the required kitchen ticket.
- Payment recording updates the payment balance.
- A completed transaction appears in sales reports.
- Subscription restrictions affect tenant functionality.
- A queued notification is delivered through the configured notification channel.
- Laravel events are delivered to authorized Reverb channels.

## 3.5 API Testing

API tests verify:

- Authentication.
- Authorization.
- Request validation.
- Response structure.
- HTTP status codes.
- Pagination.
- Filtering.
- Sorting.
- Error handling.
- Rate limiting.
- Idempotency.
- Tenant and branch context.
- Object-level access control.

## 3.6 End-to-End Testing

End-to-end tests simulate actual restaurant operations from beginning to completion.

At minimum, the following complete workflows must be tested:

1. QR customer order.
2. Waiter-assisted order.
3. POS dine-in order.
4. POS takeaway order.
5. Kitchen preparation workflow.
6. Cash payment.
7. Manual mobile money payment.
8. Partial payment and subsequent settlement.
9. Order cancellation.
10. Refund workflow.
11. End-of-shift cashier reconciliation.
12. Subscription restriction and reactivation.

---

# 4. Testing Architecture and Environments

## 4.1 Environment Definitions

TamuTap shall use separate environments.

| Environment | Purpose | Data |
|---|---|---|
| Local Development | Individual developer testing | Synthetic data |
| Automated Test | CI test execution | Generated test data |
| Staging / QA | Integration and acceptance testing | Synthetic or anonymized data |
| Pilot | Controlled real restaurant usage | Approved operational data |
| Production | Live commercial operations | Real customer and restaurant data |

## 4.2 Environment Separation

The following must be separated between environments:

- Database credentials.
- Application secrets.
- Payment credentials.
- Storage locations.
- Redis instances or logical separation.
- Queue workers.
- Realtime configuration.
- Email and SMS credentials.
- Logging destinations.
- Backup destinations.

Production credentials must never be copied into local development or automated test environments.

## 4.3 Production Data Protection

Testing must not use real customer personal data unless explicitly authorized and legally justified.

Where production data is required for troubleshooting:

- Obtain authorization.
- Minimize the data accessed.
- Mask or anonymize personal information.
- Restrict access.
- Record the activity.
- Remove temporary copies securely.

## 4.4 Environment Readiness Checklist

- [ ] Application deploys successfully.
- [ ] Database migrations complete.
- [ ] Database indexes are present.
- [ ] Required seed data exists.
- [ ] Queue workers are operational.
- [ ] Redis is operational where required.
- [ ] Reverb is operational.
- [ ] HTTPS is configured in staging.
- [ ] Storage permissions are correct.
- [ ] Error logging is enabled.
- [ ] Scheduled jobs are configured.
- [ ] Test accounts and roles are available.
- [ ] Test tenant data is isolated.
- [ ] Backup and restore procedures are documented.

---

# 5. Testing Tools and Technologies

The following tools are recommended.

| Tool | Purpose | Priority |
|---|---|---|
| PHPUnit or Pest | Laravel unit and feature tests | Mandatory |
| Laravel HTTP Testing | Application endpoint tests | Mandatory |
| Laravel Database Testing | Database and transaction testing | Mandatory |
| Postman | API manual testing | Recommended |
| Newman | Automated Postman collection execution | Recommended |
| Playwright | Browser-based end-to-end tests | Recommended |
| OWASP ZAP | Web application security scanning | Recommended |
| k6 | Load and performance testing | Recommended |
| Lighthouse | Frontend performance and accessibility checks | Recommended |
| Browser DevTools | Debugging and network analysis | Mandatory |
| GitHub Actions or GitLab CI | Continuous integration | Recommended |
| Composer Audit | PHP dependency vulnerability checks | Mandatory |
| npm audit | JavaScript dependency vulnerability checks where npm packages are used | Mandatory |
| MySQL EXPLAIN | Query performance analysis | Recommended |
| Redis CLI / Monitoring | Cache and queue diagnostics | Recommended |

Tool versions must be pinned or documented to make test execution reproducible.

## 5.1 Laravel Testing Recommendations

Use Laravel's built-in testing capabilities for:

- HTTP requests.
- Authentication.
- Database assertions.
- Events.
- Notifications.
- Queue jobs.
- Policies.
- Middleware.
- File uploads.
- API responses.

Example test structure:

```text
tests/
├── Unit/
│   ├── Orders/
│   ├── Payments/
│   ├── Subscriptions/
│   └── Security/
│
├── Feature/
│   ├── Authentication/
│   ├── Tenancy/
│   ├── Branches/
│   ├── Menu/
│   ├── QR/
│   ├── Orders/
│   ├── POS/
│   ├── Kitchen/
│   ├── Payments/
│   ├── Refunds/
│   ├── Reports/
│   └── Subscriptions/
│
└── Browser/
    ├── QROrdering/
    ├── POS/
    ├── Kitchen/
    └── Administration/
```

The exact directory structure may be adjusted to match the selected Laravel testing framework.

---

# 6. Test Data Management

## 6.1 Standard Test Tenants

Create multiple test tenants to verify isolation.

| Tenant | Business Name | Branches | Purpose |
|---|---|---:|---|
| TENANT-A | Saola Test Restaurant A | 2 | Primary tenant |
| TENANT-B | Saola Test Restaurant B | 1 | Cross-tenant isolation |
| TENANT-C | Saola Test Cafe C | 1 | QR ordering and POS |
| TENANT-D | Saola Test Hotel D | 3 | Multi-branch testing |

## 6.2 Standard Test Users

Each test tenant should contain different user roles.

| User | Role | Expected Access |
|---|---|---|
| Owner A | Restaurant Owner | Full authorized tenant access |
| Manager A | Restaurant Manager | Operational management |
| Cashier A | Cashier | POS and authorized payments |
| Waiter A | Waiter | Assigned operational ordering |
| Kitchen A | Kitchen Staff | Kitchen tickets and item statuses |
| Accountant A | Accountant | Authorized financial reports |
| Auditor A | Auditor | Read-only authorized records |
| Owner B | Restaurant Owner | Tenant B only |

## 6.3 Test Menu Data

Create representative menu data:

| Item | Price | Type |
|---|---:|---|
| Chips | TZS 3,000 | Food |
| Chicken | TZS 8,000 | Food |
| Beef Burger | TZS 12,000 | Food |
| Soda | TZS 2,000 | Beverage |
| Fresh Juice | TZS 4,000 | Beverage |
| Coffee | TZS 5,000 | Beverage |

Include modifier examples:

- Extra cheese: TZS 1,500.
- Extra meat: TZS 3,000.
- Large size: TZS 2,000.
- No additional charge: TZS 0.

## 6.4 Test Data Rules

1. Use synthetic customer information.
2. Use identifiable test tenant names.
3. Never use production payment credentials.
4. Generate test orders with unique identifiers.
5. Ensure test data can be recreated.
6. Clean up temporary data after test execution.
7. Preserve failed test evidence when needed.
8. Test empty, normal, large, and invalid datasets.

---

# 7. Functional Test Scenarios

## 7.1 Authentication and User Management

| ID | Test Scenario | Expected Result | Priority |
|---|---|---|---|
| AUTH-001 | Login with valid credentials | User is authenticated | Critical |
| AUTH-002 | Login with invalid password | Access denied with safe error | High |
| AUTH-003 | Login with inactive account | Access denied | High |
| AUTH-004 | Logout | Session is invalidated | High |
| AUTH-005 | Request password reset | Valid reset process initiated | High |
| AUTH-006 | Use expired reset token | Reset rejected | High |
| AUTH-007 | Access protected route without login | Redirect or 401 response | Critical |
| AUTH-008 | Repeated failed login attempts | Rate limit is enforced | High |
| AUTH-009 | Change password | New password works | High |
| AUTH-010 | Access using revoked token | Access denied | Critical |

## 7.2 Tenant Management

| ID | Test Scenario | Expected Result | Priority |
|---|---|---|---|
| TEN-001 | Create a tenant | Tenant is created correctly | Critical |
| TEN-002 | Update tenant profile | Authorized changes are saved | Medium |
| TEN-003 | Disable a tenant | Restricted access is enforced | High |
| TEN-004 | Tenant A accesses Tenant B data | Access denied | Critical |
| TEN-005 | Tenant A guesses Tenant B record ID | Access denied | Critical |
| TEN-006 | Tenant context is missing | Request fails safely | Critical |
| TEN-007 | Invalid tenant context supplied | Request rejected | Critical |
| TEN-008 | Background job executes for tenant | Correct tenant context is applied | Critical |
| TEN-009 | Tenant export requested | Only authorized tenant data exported | Critical |
| TEN-010 | Tenant files accessed by another tenant | Access denied | Critical |

## 7.3 Branch Management

| ID | Test Scenario | Expected Result | Priority |
|---|---|---|---|
| BR-001 | Create branch | Branch is created | High |
| BR-002 | Update branch details | Changes are saved | Medium |
| BR-003 | User accesses assigned branch | Access granted | High |
| BR-004 | User accesses unauthorized branch | Access denied | Critical |
| BR-005 | Branch A accesses Branch B orders | Access denied where branch restriction applies | Critical |
| BR-006 | Disable branch | Applicable operations are restricted | High |
| BR-007 | Generate branch-specific report | Only authorized branch data appears | High |

## 7.4 Menu Management

| ID | Test Scenario | Expected Result | Priority |
|---|---|---|---|
| MENU-001 | Create category | Category is saved | High |
| MENU-002 | Create menu item | Item is saved | High |
| MENU-003 | Update menu price | New price is applied to future orders | High |
| MENU-004 | Disable menu item | Item cannot be ordered | High |
| MENU-005 | Upload menu image | Valid image is stored | Medium |
| MENU-006 | Upload executable file as image | Upload rejected | High |
| MENU-007 | Create modifier group | Group is saved | High |
| MENU-008 | Select required modifier | Validation succeeds | High |
| MENU-009 | Omit required modifier | Order submission rejected | High |
| MENU-010 | Select invalid modifier | Request rejected | High |
| MENU-011 | Modify menu item from another tenant | Access denied | Critical |

## 7.5 QR Code and Public Menu

| ID | Test Scenario | Expected Result | Priority |
|---|---|---|---|
| QR-001 | Open valid QR URL | Correct restaurant menu loads | Critical |
| QR-002 | Open valid table QR | Correct table context loads | Critical |
| QR-003 | Open revoked QR token | Access denied | High |
| QR-004 | Open invalid token | Safe not-found response | High |
| QR-005 | Browse menu on mobile | Layout is usable | High |
| QR-006 | Add available product to cart | Product is added | High |
| QR-007 | Add unavailable product | Action is blocked | High |
| QR-008 | Change quantity | Cart total recalculates | High |
| QR-009 | Submit empty cart | Submission rejected | High |
| QR-010 | Submit order with manipulated price | Server recalculates price | Critical |
| QR-011 | Submit duplicate request | Duplicate order prevented | Critical |
| QR-012 | Use QR from another tenant | No unauthorized data exposure | Critical |

## 7.6 Order Management

| ID | Test Scenario | Expected Result | Priority |
|---|---|---|---|
| ORD-001 | Create dine-in order | Order is created | Critical |
| ORD-002 | Create takeaway order | Order is created | High |
| ORD-003 | Add multiple items | Correct order lines created | High |
| ORD-004 | Add modifiers | Correct modifier prices applied | High |
| ORD-005 | Update order before preparation | Authorized update succeeds | High |
| ORD-006 | Cancel eligible order | Order is cancelled | High |
| ORD-007 | Cancel paid order | Refund/financial policy enforced | Critical |
| ORD-008 | Complete order | Valid state transition occurs | High |
| ORD-009 | Invalid state transition | Request rejected | Critical |
| ORD-010 | Two users update the same order | Concurrency handled safely | Critical |
| ORD-011 | Order created twice through retry | Idempotency prevents duplicates | Critical |
| ORD-012 | Order appears in another tenant | Must never occur | Critical |

## 7.7 POS

| ID | Test Scenario | Expected Result | Priority |
|---|---|---|---|
| POS-001 | Open cashier shift | Shift is opened | High |
| POS-002 | Create dine-in order | Order saved with correct table | Critical |
| POS-003 | Create takeaway order | Order saved correctly | High |
| POS-004 | Add products to cart | Cart updates correctly | High |
| POS-005 | Apply authorized discount | Correct discount is applied | High |
| POS-006 | Apply unauthorized discount | Action rejected | Critical |
| POS-007 | Remove item before submission | Item removed correctly | Medium |
| POS-008 | Submit order | Order is persisted | Critical |
| POS-009 | Open another cashier's shift | Access denied unless authorized | High |
| POS-010 | Close cashier shift | Reconciliation summary generated | High |
| POS-011 | Reopen closed shift | Restricted unless authorized | High |

## 7.8 Kitchen Display System

| ID | Test Scenario | Expected Result | Priority |
|---|---|---|---|
| KIT-001 | Receive new kitchen ticket | Ticket appears | Critical |
| KIT-002 | Start preparation | Item status updates | High |
| KIT-003 | Mark item ready | Ready status is displayed | High |
| KIT-004 | Complete all order items | Order can progress appropriately | High |
| KIT-005 | Receive duplicate realtime event | Duplicate ticket is not created | Critical |
| KIT-006 | Reconnect after network loss | Missing updates are reconciled | Critical |
| KIT-007 | Access another tenant's kitchen channel | Access denied | Critical |
| KIT-008 | Update item not assigned to authorized branch | Action rejected | Critical |

## 7.9 Payments

| ID | Test Scenario | Expected Result | Priority |
|---|---|---|---|
| PAY-001 | Record cash payment | Payment recorded | Critical |
| PAY-002 | Record manual mobile money payment | Payment recorded with reference | Critical |
| PAY-003 | Record bank transfer | Payment recorded | High |
| PAY-004 | Pay full order balance | Order payment state becomes Paid | Critical |
| PAY-005 | Pay partial amount | Payment state becomes Partially Paid | Critical |
| PAY-006 | Complete remaining balance | Balance becomes zero | Critical |
| PAY-007 | Pay more than outstanding balance | Rejected unless explicitly supported | Critical |
| PAY-008 | Record duplicate payment request | Duplicate prevented | Critical |
| PAY-009 | Record payment against another tenant's order | Rejected | Critical |
| PAY-010 | Payment reference reused | Duplicate reference policy enforced | High |
| PAY-011 | Concurrent payment submissions | Financial consistency maintained | Critical |
| PAY-012 | Failed payment operation | No incorrect financial state remains | Critical |

## 7.10 Refunds

| ID | Test Scenario | Expected Result | Priority |
|---|---|---|---|
| REF-001 | Refund eligible payment | Refund recorded | Critical |
| REF-002 | Refund amount exceeds refundable amount | Rejected | Critical |
| REF-003 | Refund already refunded payment | Duplicate refund prevented | Critical |
| REF-004 | Unauthorized user requests refund | Access denied | Critical |
| REF-005 | Partial refund | Correct remaining refundable balance | Critical |
| REF-006 | Refund report generated | Refund appears correctly | High |
| REF-007 | Refund operation retried | Duplicate refund prevented | Critical |

## 7.11 Reports and Analytics

| ID | Test Scenario | Expected Result | Priority |
|---|---|---|---|
| REP-001 | View daily sales report | Correct daily totals | High |
| REP-002 | View date-range report | Correct date filtering | High |
| REP-003 | View branch report | Correct branch scope | Critical |
| REP-004 | View payment method report | Correct payment grouping | High |
| REP-005 | View top-selling products | Correct ranking | Medium |
| REP-006 | Include cancelled orders | Correct exclusion/inclusion rules | High |
| REP-007 | Include refunded payments | Correct refund treatment | Critical |
| REP-008 | Export report | Export contains authorized data only | High |
| REP-009 | Compare report totals with transactions | Totals reconcile | Critical |

## 7.12 Subscription Management

| ID | Test Scenario | Expected Result | Priority |
|---|---|---|---|
| SUB-001 | Assign subscription plan | Plan is assigned | High |
| SUB-002 | Start trial | Trial dates are correct | High |
| SUB-003 | Reach branch limit | Additional branch creation restricted | High |
| SUB-004 | Reach staff limit | Additional staff creation restricted | High |
| SUB-005 | Subscription expires | Configured restriction is applied | Critical |
| SUB-006 | Subscription enters grace period | Grace policy is applied | High |
| SUB-007 | Renew subscription | Access restored according to policy | Critical |
| SUB-008 | Change plan | Features and limits updated correctly | High |
| SUB-009 | Tenant accesses paid feature without entitlement | Access denied | Critical |

---

# 8. Multi-Tenant Isolation Testing

Multi-tenant isolation is one of the highest-priority testing areas.

## 8.1 Objective

Verify that a tenant can only access data it is authorized to access.

Tenant isolation must apply to:

- Database queries.
- HTTP routes.
- API endpoints.
- Reports.
- Exports.
- File downloads.
- Background jobs.
- Notifications.
- Realtime events.
- Search.
- Caches.
- Scheduled tasks.

## 8.2 Required Isolation Tests

| ID | Test | Expected Result |
|---|---|---|
| ISO-001 | Tenant A requests Tenant B order | Denied |
| ISO-002 | Tenant A requests Tenant B customer/order details | Denied |
| ISO-003 | Tenant A guesses Tenant B menu item ID | Denied |
| ISO-004 | Tenant A downloads Tenant B file | Denied |
| ISO-005 | Tenant A accesses Tenant B report | Denied |
| ISO-006 | Tenant A subscribes to Tenant B realtime channel | Denied |
| ISO-007 | Tenant A accesses Tenant B cached response | Denied |
| ISO-008 | Background job uses incorrect tenant ID | Job fails safely |
| ISO-009 | Tenant A submits Tenant B branch ID | Denied |
| ISO-010 | Tenant A accesses Tenant B QR administration | Denied |

## 8.3 Isolation Test Method

For every important tenant-owned resource:

1. Create the resource under Tenant A.
2. Authenticate as Tenant B.
3. Attempt access using the resource's public identifier.
4. Attempt access using the database identifier where applicable.
5. Attempt access through the API.
6. Attempt access through an export or download route.
7. Attempt access through any relevant realtime channel.
8. Verify that no information is exposed.

Do not test only whether the application hides the resource in the user interface.

Authorization must be enforced on the server.

## 8.4 Branch Isolation

Where users are restricted to assigned branches, test that:

- A branch cashier cannot view another branch's orders.
- A branch manager cannot alter an unauthorized branch's menu or settings.
- Branch reports do not include unauthorized branch data.
- Kitchen staff receive only authorized branch tickets.
- Branch-specific cashier shifts remain isolated.

Platform-level support access must follow an explicitly authorized and auditable process.

---

# 9. Financial Integrity Testing

## 9.1 Financial Calculation Rules

Financial calculations must use decimal arithmetic.

Never use binary floating-point values for money calculations.

The system must store appropriate currency information and use consistent rounding rules.

## 9.2 Calculation Test Cases

| ID | Scenario | Expected Result |
|---|---|---|
| FIN-001 | One item at TZS 10,000 × quantity 1 | TZS 10,000 |
| FIN-002 | Item at TZS 10,000 × quantity 3 | TZS 30,000 |
| FIN-003 | TZS 10,000 item + TZS 2,000 modifier × quantity 2 | TZS 24,000 |
| FIN-004 | TZS 30,000 subtotal with TZS 5,000 discount | TZS 25,000 before configured taxes |
| FIN-005 | Partial payment of TZS 10,000 on TZS 25,000 order | Outstanding TZS 15,000 |
| FIN-006 | Second payment of TZS 15,000 | Outstanding TZS 0 |
| FIN-007 | Refund TZS 5,000 from TZS 25,000 eligible payment | Refund TZS 5,000 |
| FIN-008 | Attempt refund of TZS 30,000 from TZS 25,000 | Rejected |
| FIN-009 | Change menu price after order creation | Existing order snapshot unchanged |
| FIN-010 | Concurrent payments | No overpayment or inconsistent balance |

Tax calculations must be tested only according to the actual approved configuration and applicable business rules. Do not assume that all restaurants use the same tax treatment.

## 9.3 Transaction Integrity

The following operations should use appropriate database transactions:

- Order creation.
- Order item creation.
- Payment recording.
- Refund recording.
- Cashier shift closing.
- Subscription activation.
- Other multi-record financial operations.

## 9.4 Reconciliation Tests

Compare:

1. Order totals.
2. Recorded payment totals.
3. Outstanding balances.
4. Refund totals.
5. Cashier shift totals.
6. Daily sales reports.
7. Payment method reports.

The values must reconcile according to documented business rules.

---

# 10. API Testing

## 10.1 API Test Requirements

Every API endpoint must be tested for:

- Correct HTTP method.
- Correct route.
- Authentication requirements.
- Permission requirements.
- Request validation.
- Response structure.
- Correct HTTP status.
- Error handling.
- Tenant isolation.
- Branch authorization.
- Rate limiting where configured.

## 10.2 Standard API Test Cases

| ID | Scenario | Expected Result |
|---|---|---|
| API-001 | Valid authenticated request | Correct response |
| API-002 | Request without authentication | 401 or documented authentication response |
| API-003 | Authenticated user lacks permission | 403 |
| API-004 | Invalid request body | 422 |
| API-005 | Resource does not exist | 404 |
| API-006 | Cross-tenant resource request | Denied |
| API-007 | Unsupported HTTP method | 405 |
| API-008 | Excessive requests | 429 where rate limit applies |
| API-009 | Duplicate idempotency key | Original result returned or documented duplicate response |
| API-010 | Unexpected server error | Safe error response without sensitive details |

## 10.3 API Contract Validation

API responses must follow SS-API-004.

Tests must verify:

- Response field names.
- Data types.
- Required fields.
- Pagination metadata.
- Error format.
- Decimal money representation.
- Timestamp format.
- Public identifiers.

Changes to API contracts must be reviewed for backward compatibility.

---

# 11. Real-Time and Queue Testing

TamuTap uses real-time communication for operational workflows.

## 11.1 Real-Time Test Cases

| ID | Scenario | Expected Result |
|---|---|---|
| RT-001 | New order submitted | Authorized POS or waiter interface receives update |
| RT-002 | Order sent to kitchen | Kitchen ticket appears |
| RT-003 | Kitchen marks item ready | Authorized operational interface receives update |
| RT-004 | Client disconnects | Connection loss handled safely |
| RT-005 | Client reconnects | State reconciled from server |
| RT-006 | Duplicate event delivered | UI does not duplicate the underlying order |
| RT-007 | Unauthorized tenant subscribes | Subscription denied |
| RT-008 | Unauthorized branch subscribes | Subscription denied |
| RT-009 | Queue worker stops | Failed jobs are detectable and recoverable |
| RT-010 | Queue worker restarts | Pending jobs process correctly |

## 11.2 Source of Truth

MySQL remains the authoritative source of operational records.

Realtime events are notifications that something changed.

The frontend must not treat receiving an event as proof that a financial or operational transaction has been permanently committed.

After reconnection, the client should retrieve current state from the API.

## 11.3 Queue Testing

Test:

- Successful job execution.
- Failed job handling.
- Retry behaviour.
- Duplicate job execution.
- Tenant context.
- Branch context.
- Job timeout.
- Failed job monitoring.
- Queue backlog.
- Worker restart.

Financial operations must be safe against repeated job execution.

---

# 12. User Interface and Browser Testing

## 12.1 Supported Browser Testing

Test the application on current supported versions of:

- Google Chrome.
- Mozilla Firefox.
- Microsoft Edge.
- Safari.

Mobile testing should include:

- Android Chrome.
- iOS Safari where available.

The supported browser matrix must be documented and updated periodically.

## 12.2 Responsive Testing

Test the following screen categories:

| Device Category | Approximate Width | Main Workflows |
|---|---:|---|
| Small Mobile | 320–375 px | Public QR menu |
| Standard Mobile | 376–430 px | QR menu, waiter |
| Tablet | 600–900 px | POS, kitchen |
| Laptop | 1024–1440 px | Administration, POS |
| Desktop | Above 1440 px | Reports, management |

These are test viewport categories, not strict device compatibility guarantees.

## 12.3 UI Test Scenarios

- Navigation links work.
- Forms validate required fields.
- Buttons prevent duplicate submissions.
- Loading indicators appear during requests.
- Errors are understandable.
- Empty states are informative.
- Tables display correctly.
- Modals open and close correctly.
- AJAX requests handle network errors.
- Session expiration is handled safely.
- POS controls are touch-friendly.
- Kitchen screens remain readable.
- QR menu is mobile-friendly.
- Receipt layout fits supported thermal paper widths.

## 12.4 Accessibility Checks

Verify:

- Readable text contrast.
- Keyboard navigation for applicable workflows.
- Labels for form inputs.
- Meaningful button labels.
- Focus visibility.
- Error messages associated with inputs.
- Non-colour indicators for important statuses.
- Appropriate heading structure.

---

# 13. Security Testing

Security testing shall follow SS-SEC-006.

## 13.1 Security Test Areas

| Area | Test |
|---|---|
| Authentication | Password attacks, session handling, reset tokens |
| Authorization | Role and permission enforcement |
| Multi-Tenancy | Cross-tenant access attempts |
| Branch Security | Unauthorized branch access |
| API | IDOR, mass assignment, excessive requests |
| Input Handling | SQL injection and XSS |
| CSRF | Unauthorized state-changing requests |
| File Uploads | Invalid file types and malicious content |
| QR Security | Token guessing, revocation, abuse |
| Payments | Duplicate requests, unauthorized refunds |
| Webhooks | Signature verification and replay prevention |
| Realtime | Unauthorized channel subscriptions |
| Infrastructure | TLS, firewall, SSH and exposed services |
| Dependencies | Known vulnerable packages |
| Logging | Sensitive data exposure |

## 13.2 Mandatory Security Tests

- [ ] Unauthenticated users cannot access protected management routes.
- [ ] Unauthorized users cannot perform restricted actions.
- [ ] Cross-tenant access is blocked.
- [ ] Branch access restrictions are enforced.
- [ ] SQL injection attempts do not compromise queries.
- [ ] XSS payloads are safely handled.
- [ ] CSRF protections work where applicable.
- [ ] Sensitive information is not exposed in errors.
- [ ] File uploads are validated.
- [ ] Password reset tokens expire and are single-use.
- [ ] Login throttling is enforced.
- [ ] Payment requests cannot be duplicated.
- [ ] Refund authorization is enforced.
- [ ] Realtime channels enforce authorization.
- [ ] Production uses HTTPS.
- [ ] Security headers are configured.
- [ ] Dependency vulnerability checks are completed.

Security tests must be authorized and limited to TamuTap environments.

---

# 14. Performance and Load Testing

## 14.1 Performance Objectives

The following are initial engineering targets for the MVP. They are proposed targets, not measured guarantees.

| Operation | Initial Target |
|---|---:|
| Standard dashboard load | Under 3 seconds |
| QR menu load | Under 3 seconds |
| Normal AJAX operation | Under 2 seconds |
| Order submission | Under 3 seconds |
| Kitchen event visibility | Under 2 seconds |
| Ordinary report generation | Under 5 seconds |
| POS interaction | Responsive without noticeable delay |

Targets should be measured under a documented test environment and representative dataset.

## 14.2 Load Test Scenarios

Test the following conditions:

1. 10 concurrent users.
2. 25 concurrent users.
3. 50 concurrent users.
4. 100 concurrent users.
5. 200 concurrent users as a controlled stress test.

These numbers are initial test stages. Actual production capacity must be determined from measured results.

## 14.3 Workload Scenarios

- Multiple customers browsing QR menus.
- Customers submitting orders simultaneously.
- Cashiers processing POS orders.
- Kitchen displays receiving multiple tickets.
- Managers viewing dashboards.
- Multiple branches generating reports.
- Queue workers processing notifications.
- Realtime connections remaining active.

## 14.4 Performance Metrics

Collect:

- Average response time.
- Median response time.
- 95th percentile response time.
- 99th percentile response time.
- Requests per second.
- Error rate.
- CPU utilization.
- Memory utilization.
- Database connections.
- Slow query count.
- Queue backlog.
- Realtime delivery latency.

## 14.5 Database Performance

Test:

- Orders with large item counts.
- Reports across long date ranges.
- Large menu datasets.
- Multiple branches.
- Large audit logs.
- Pagination.
- Concurrent writes.
- Common filter combinations.

Use MySQL `EXPLAIN` and appropriate monitoring to identify expensive queries.

Do not add indexes without evaluating query patterns and write overhead.

---

# 15. Backup and Disaster Recovery Testing

Backups must be tested through actual restoration.

## 15.1 Backup Tests

| ID | Test | Expected Result |
|---|---|---|
| BAK-001 | Generate database backup | Backup completes |
| BAK-002 | Generate file backup | Required files included |
| BAK-003 | Copy backup to offsite storage | Backup is available offsite |
| BAK-004 | Restore database to test environment | Database restores successfully |
| BAK-005 | Restore uploaded files | Files are accessible |
| BAK-006 | Verify restored records | Data integrity confirmed |
| BAK-007 | Simulate backup failure | Alert or failure record generated |
| BAK-008 | Check backup retention | Retention policy enforced |

## 15.2 Recovery Targets

Initial proposed targets:

| Metric | Proposed Target |
|---|---|
| Recovery Point Objective (RPO) | 24 hours |
| Recovery Time Objective (RTO) | 4–8 hours |

These targets must be approved against business requirements and infrastructure costs.

They must not be advertised as achieved until demonstrated through recovery exercises.

## 15.3 Recovery Drill

At least once before production release:

1. Select a valid backup.
2. Restore it into an isolated environment.
3. Restore required application files.
4. Apply required configuration.
5. Verify database integrity.
6. Verify tenant records.
7. Verify order and payment records.
8. Verify uploaded menu images.
9. Record recovery time.
10. Document the outcome and issues.

---

# 16. User Acceptance Testing (UAT)

## 16.1 Purpose

UAT confirms that TamuTap supports real restaurant workflows and can be operated by intended users.

UAT must involve representatives of actual target businesses.

## 16.2 Recommended Pilot Participants

A controlled pilot should include approximately five businesses representing different operating models.

| Pilot Type | Purpose |
|---|---|
| Small Cafe | Basic menu, QR and cashier workflows |
| Medium Restaurant | Dine-in and waiter workflows |
| Fast Food Business | High-volume POS and kitchen operations |
| Lounge / Bar | Table and order management |
| Hotel Restaurant | Multi-branch or complex operational workflow |

The five-business pilot is a recommended validation approach, not a requirement for every release.

## 16.3 UAT Roles

Participants should include:

- Restaurant owner.
- Restaurant manager.
- Cashier.
- Waiter.
- Kitchen staff.
- TamuTap QA representative.
- TamuTap developer or technical support representative.

## 16.4 UAT Scenarios

Each pilot restaurant should complete the following:

1. Log in.
2. Configure business information.
3. Create menu categories.
4. Add menu products.
5. Configure modifiers.
6. Create tables.
7. Generate QR codes.
8. Scan a QR code using a smartphone.
9. Place a customer order.
10. Receive the order at POS.
11. Send order to kitchen.
12. Update kitchen status.
13. Record payment.
14. Generate receipt.
15. Review daily sales report.
16. Close cashier shift.

## 16.5 UAT Acceptance Form

Each test should record:

| Field | Description |
|---|---|
| UAT ID | Unique test identifier |
| Business | Participating restaurant |
| User Role | Role performing the test |
| Scenario | Operation being tested |
| Expected Result | Required outcome |
| Actual Result | Observed outcome |
| Status | Pass / Fail / Blocked |
| Defect ID | Related issue, if any |
| Comments | Additional feedback |
| Tester | Person performing the test |
| Date | Test execution date |

## 16.6 UAT Exit Criteria

- Critical workflows pass.
- No unresolved critical defects.
- No unresolved high-risk tenant isolation issues.
- Financial calculations reconcile.
- Restaurant representatives confirm usability.
- Agreed issues are documented.
- Product owner approves the pilot or release.

---

# 17. Defect Management

## 17.1 Defect Severity

| Severity | Description | Example |
|---|---|---|
| Critical | Data breach, financial corruption, system-wide failure | Tenant A accesses Tenant B payments |
| High | Major business function unavailable | Orders cannot be submitted |
| Medium | Function works incorrectly with a workaround | Report filter produces incorrect display |
| Low | Minor issue with limited impact | Small spacing or visual defect |

## 17.2 Defect Priority

| Priority | Meaning |
|---|---|
| P1 | Immediate fix required |
| P2 | Fix before release |
| P3 | Fix in planned iteration |
| P4 | Backlog / cosmetic improvement |

Severity measures impact. Priority measures urgency.

## 17.3 Defect Lifecycle

```mermaid
flowchart TD
    A[Defect Identified] --> B[Record Defect]
    B --> C[QA Triage]
    C --> D{Valid Defect?}
    D -->|No| E[Close or Request Clarification]
    D -->|Yes| F[Assign to Developer]
    F --> G[Fix Implemented]
    G --> H[Developer Verification]
    H --> I[QA Retesting]
    I --> J{Passed?}
    J -->|No| F
    J -->|Yes| K[Regression Testing]
    K --> L[Close Defect]
```

## 17.4 Defect Report Template

```text
Defect ID:
Title:
Module:
Environment:
Severity:
Priority:
Reported By:
Date Reported:

Preconditions:

Steps to Reproduce:
1.
2.
3.

Expected Result:

Actual Result:

Evidence:
- Screenshot:
- API Response:
- Log Reference:

Affected Tenant:
Affected Branch:

Reproducibility:
Status:

Assigned Developer:
Resolution:
Retest Result:
```

## 17.5 Defect Closure Requirements

A defect may only be closed when:

- The fix is implemented.
- The original issue can no longer be reproduced.
- Relevant regression tests pass.
- No new related issue is introduced.
- QA evidence is recorded.

---

# 18. Test Automation and Continuous Integration

## 18.1 CI Pipeline

Every pull request should trigger an automated quality pipeline.

Recommended pipeline:

```mermaid
flowchart TD
    A[Developer Pushes Code] --> B[Install Dependencies]
    B --> C[Static Checks]
    C --> D[Dependency Security Audit]
    D --> E[Run Unit Tests]
    E --> F[Run Feature Tests]
    F --> G[Run Tenant Isolation Tests]
    G --> H[Build Assets]
    H --> I{All Checks Passed?}
    I -->|No| J[Block Merge]
    I -->|Yes| K[Code Review]
    K --> L[Merge to Main]
    L --> M[Deploy to Staging]
    M --> N[Smoke Tests]
    N --> O[QA Approval]
```

## 18.2 Mandatory Automated Checks

- Code syntax and framework checks.
- Unit tests.
- Feature tests.
- Tenant isolation tests.
- Financial calculation tests.
- API tests.
- Dependency security checks.
- Asset build.
- Migration validation.

Browser automation and performance tests may run on scheduled pipelines or release candidates depending on execution cost.

## 18.3 Merge Requirements

A pull request should not be merged into the protected main branch unless:

- Required automated tests pass.
- Code review is approved.
- Database changes are reviewed.
- Security implications are considered.
- No critical regression is introduced.

## 18.4 Test Coverage

Code coverage is a useful indicator but is not proof of quality.

Initial targets:

| Test Area | Target |
|---|---:|
| Critical financial business logic | 90%+ |
| Tenant isolation and authorization logic | 90%+ |
| General business logic | 80%+ |
| Overall application code | 70%+ |

Coverage must focus on meaningful execution paths, not merely executing lines.

---

# 19. Test Execution and Reporting

## 19.1 Test Execution Cycle

For each development iteration:

1. Review approved requirements.
2. Identify affected modules.
3. Prepare test scenarios.
4. Prepare test data.
5. Execute unit tests.
6. Execute feature and integration tests.
7. Execute API tests.
8. Execute security checks where relevant.
9. Execute regression tests.
10. Record results.
11. Report defects.
12. Verify fixes.
13. Update test evidence.

## 19.2 Test Result Status

| Status | Meaning |
|---|---|
| Pass | Actual result matches expected result |
| Fail | Actual result differs from expected result |
| Blocked | Test cannot be executed |
| Not Run | Test has not been executed |
| Not Applicable | Test does not apply to the release |

## 19.3 QA Summary Report

Every major test cycle should produce:

- Total test cases.
- Passed tests.
- Failed tests.
- Blocked tests.
- Not-run tests.
- Critical defects.
- High defects.
- Medium defects.
- Low defects.
- Regression status.
- Security status.
- Performance status.
- Release recommendation.

Example:

| Metric | Result |
|---|---:|
| Total Test Cases | 200 |
| Passed | 185 |
| Failed | 5 |
| Blocked | 3 |
| Not Run | 7 |
| Critical Defects | 0 |
| High Defects | 1 |

The figures above are illustrative only.

---

# 20. Release Readiness and Acceptance Criteria

## 20.1 Release Gates

A release must pass all applicable gates.

### Gate 1 — Functional Readiness

- [ ] All approved MVP modules implemented.
- [ ] Critical user workflows pass.
- [ ] Order lifecycle works correctly.
- [ ] POS workflows pass.
- [ ] Kitchen workflows pass.
- [ ] QR ordering works.
- [ ] Payment recording works.
- [ ] Reports reconcile.

### Gate 2 — Data and Financial Integrity

- [ ] No duplicate orders caused by retries.
- [ ] No duplicate financial transactions.
- [ ] Payment balances are correct.
- [ ] Refund balances are correct.
- [ ] Order snapshots are preserved.
- [ ] Cashier reconciliation passes.
- [ ] Financial reports reconcile.

### Gate 3 — Security

- [ ] No known unresolved critical security defects.
- [ ] Tenant isolation tests pass.
- [ ] Branch authorization tests pass.
- [ ] Sensitive routes enforce permissions.
- [ ] Production HTTPS is configured.
- [ ] Secrets are not exposed.
- [ ] Dependency security checks completed.
- [ ] Backup access is restricted.

### Gate 4 — Performance and Reliability

- [ ] Initial performance targets evaluated.
- [ ] No unacceptable database bottlenecks.
- [ ] Queue workers operational.
- [ ] Realtime infrastructure operational.
- [ ] Error monitoring operational.
- [ ] Recovery procedure tested.

### Gate 5 — User Acceptance

- [ ] UAT completed.
- [ ] Critical workflows approved.
- [ ] Pilot users trained.
- [ ] User feedback recorded.
- [ ] Outstanding limitations documented.

### Gate 6 — Deployment Readiness

- [ ] Production configuration reviewed.
- [ ] Database migrations reviewed.
- [ ] Backups verified.
- [ ] Rollback procedure documented.
- [ ] Monitoring enabled.
- [ ] Support process established.
- [ ] Product owner approves release.

## 20.2 Release Blocking Conditions

A release must be blocked if any of the following exist:

1. Confirmed cross-tenant data exposure.
2. Confirmed unauthorized access to sensitive financial information.
3. Incorrect financial calculations.
4. Duplicate payments or refunds that can cause financial loss.
5. Critical order creation or kitchen workflow failure.
6. Unresolved critical security vulnerability.
7. Inability to restore required backups.
8. Critical data corruption.
9. A known issue that makes core restaurant operations unsafe or unreliable.

A product owner cannot waive a security or financial-integrity failure without a formally documented risk decision and appropriate authorization.

---

# 21. MVP Testing Roadmap

The following is a proposed testing sequence aligned with TamuTap implementation.

| Phase | Testing Activities | Deliverable |
|---|---|---|
| Phase 1 | Project setup, authentication, tenancy | Foundation test report |
| Phase 2 | Branches, users, roles and permissions | Access-control test report |
| Phase 3 | Menu, modifiers and QR | Menu and QR test report |
| Phase 4 | Public ordering and order engine | Ordering test report |
| Phase 5 | POS and table operations | POS test report |
| Phase 6 | Kitchen display and realtime | Kitchen/realtime test report |
| Phase 7 | Payments, refunds and receipts | Financial test report |
| Phase 8 | Reports and subscriptions | Reporting/subscription test report |
| Phase 9 | Security, performance and recovery | Technical QA report |
| Phase 10 | Pilot UAT and regression | Pilot acceptance report |
| Phase 11 | Production readiness | Release approval report |

## 21.1 Recommended Sprint QA Activities

For each sprint:

- Review the sprint requirements.
- Define acceptance criteria.
- Prepare test cases before implementation is complete.
- Review developer unit tests.
- Execute feature tests.
- Test permissions and tenant isolation.
- Test affected workflows.
- Perform regression testing.
- Record and prioritize defects.
- Approve or reject sprint completion.

---

# 22. Quality Metrics

The project should monitor the following quality indicators.

| Metric | Purpose |
|---|---|
| Test Pass Rate | Measures successful test execution |
| Defect Density | Measures defects relative to delivered functionality |
| Defect Reopen Rate | Indicates quality of fixes |
| Critical Defect Count | Tracks release-blocking problems |
| Automated Test Coverage | Tracks automated test coverage |
| Regression Failure Rate | Measures stability between releases |
| API Error Rate | Tracks endpoint reliability |
| Order Failure Rate | Tracks ordering reliability |
| Duplicate Transaction Count | Tracks financial integrity |
| Realtime Delivery Latency | Tracks operational synchronization |
| Mean Time to Recovery | Tracks operational recovery |
| Backup Restore Success | Tracks disaster recovery readiness |

Metrics should be interpreted in context. A high pass rate does not compensate for one critical tenant isolation defect.

---

# 23. Operational Testing After Deployment

Testing does not end when TamuTap is released.

Production monitoring must identify issues that are difficult to reproduce in staging.

## 23.1 Production Smoke Tests

After every production deployment, verify:

- Application homepage loads.
- Login works.
- Tenant dashboard loads.
- Menu can be viewed.
- QR menu loads.
- Test or approved operational order workflow works.
- POS is operational.
- Kitchen display receives an authorized update.
- Payment recording works using an approved procedure.
- Reports load.
- Realtime connection works.
- No critical application errors appear.

Do not create fake financial transactions in production without an approved procedure.

## 23.2 Production Monitoring

Monitor:

- Application exceptions.
- HTTP 5xx errors.
- Slow requests.
- Failed jobs.
- Queue backlog.
- Database availability.
- Database storage.
- CPU and memory.
- Disk capacity.
- Realtime connection failures.
- Backup completion.
- Unusual authentication activity.
- Repeated payment failures.

## 23.3 Incident and Regression Process

When a production defect is discovered:

1. Assess impact.
2. Protect affected data and operations.
3. Notify responsible personnel.
4. Reproduce the issue safely.
5. Identify root cause.
6. Implement the fix.
7. Add a regression test.
8. Deploy through the approved release process.
9. Verify recovery.
10. Document the incident.

---

# 24. Roles and Responsibilities

| Role | Responsibilities |
|---|---|
| Product Owner | Approves requirements and release decisions |
| Technical Lead | Oversees architecture and technical quality |
| Backend Developer | Unit, feature, integration and API tests |
| Frontend Developer | UI, responsive and browser tests |
| QA Tester | Test planning, execution, evidence and defects |
| Security Reviewer | Security assessment and verification |
| DevOps Engineer | CI/CD, infrastructure, monitoring and recovery |
| Restaurant Representative | Business workflow validation |
| Support Team | Production issue reporting and verification |

In a small development team, one person may perform multiple roles. However, critical financial and security changes should receive independent review wherever practical.

---

# 25. Testing Documentation and Evidence

The following QA artifacts should be maintained.

| Artifact | Description |
|---|---|
| Test Plan | Overall testing strategy |
| Test Case Register | Detailed test cases |
| Test Data Register | Test tenants, users and records |
| Test Execution Report | Results from each test cycle |
| Defect Register | Defect tracking |
| Security Test Report | Security assessment evidence |
| Performance Test Report | Load test results |
| UAT Report | Restaurant acceptance evidence |
| Regression Report | Regression test outcomes |
| Release Checklist | Deployment approval evidence |
| Recovery Test Report | Backup restoration results |

Recommended project structure:

```text
documentation/
└── quality-assurance/
    ├── SS-TST-007-testing-qa-plan.md
    ├── test-cases/
    │   ├── authentication.md
    │   ├── tenancy.md
    │   ├── menu-qr.md
    │   ├── orders-pos.md
    │   ├── kitchen.md
    │   ├── payments-refunds.md
    │   ├── reports.md
    │   └── subscriptions.md
    ├── test-data/
    │   └── test-data-register.md
    ├── reports/
    │   ├── functional-test-report.md
    │   ├── security-test-report.md
    │   ├── performance-test-report.md
    │   └── uat-report.md
    └── defects/
        └── defect-register.md
```

---

# 26. Assumptions and Open Decisions

The following items require confirmation during implementation.

| ID | Decision | Proposed Approach | Status |
|---|---|---|---|
| QA-OD-001 | Testing framework | PHPUnit or Pest | To Confirm |
| QA-OD-002 | Browser automation | Playwright | Proposed |
| QA-OD-003 | Performance testing | k6 | Proposed |
| QA-OD-004 | CI/CD platform | GitHub Actions or GitLab CI | To Confirm |
| QA-OD-005 | Supported browsers | Current major versions | To Confirm |
| QA-OD-006 | Payment integrations | Test against sandbox environments when available | To Confirm |
| QA-OD-007 | UAT pilot size | Approximately five restaurants | Proposed |
| QA-OD-008 | Backup RPO | 24 hours | Proposed |
| QA-OD-009 | Backup RTO | 4–8 hours | Proposed |
| QA-OD-010 | Performance targets | Initial targets in Section 14 | Proposed |
| QA-OD-011 | Test coverage | Targets in Section 18 | Proposed |
| QA-OD-012 | Fiscal receipt integration | Separate verification and scope | Out of MVP |

These decisions must be resolved before they become formal release commitments.

---

# 27. Final QA Acceptance Criteria

TamuTap is considered ready for controlled pilot release when:

1. Critical functional requirements pass.
2. Tenant isolation tests pass.
3. Branch-level access tests pass.
4. Order lifecycle tests pass.
5. POS workflows pass.
6. Kitchen synchronization tests pass.
7. Payment and refund calculations reconcile.
8. Duplicate financial operation tests pass.
9. Critical API authorization tests pass.
10. Critical security tests pass.
11. No known unresolved critical defects remain.
12. Performance has been evaluated against agreed targets.
13. Backup restoration has been demonstrated.
14. UAT has been completed.
15. Production monitoring is configured.
16. Deployment and rollback procedures are documented.
17. Product owner approves the release.

A successful pilot does not automatically establish suitability for unlimited scale. Capacity and reliability must continue to be measured as the number of restaurants, branches, users, and transactions grows.

---

# 28. Conclusion

The quality of TamuTap depends on more than a functional user interface.

Restaurants rely on the system to receive customer orders, coordinate kitchen operations, record payments, manage staff, and understand their daily business performance.

A failure in any of these areas can affect customer satisfaction, operational efficiency, and financial trust.

The testing strategy therefore prioritizes:

- Multi-tenant security.
- Financial accuracy.
- Operational reliability.
- Order and kitchen synchronization.
- Consistent API behaviour.
- Usable restaurant workflows.
- Recoverability.
- Controlled production releases.

Testing must remain a continuous part of TamuTap development, from the first migration and authentication feature through the production pilot and future releases.

---

# 29. Document Approval

| Role | Name | Signature | Date |
|---|---|---|---|
| Prepared By | TamuTap Development Team | | |
| Reviewed By | Technical Lead | | |
| Reviewed By | QA Lead | | |
| Approved By | Product Owner | | |

**Document ID:** SS-TST-007  
**Document Version:** 1.0  
**Product:** TamuTap  
**Status:** Draft for Development
