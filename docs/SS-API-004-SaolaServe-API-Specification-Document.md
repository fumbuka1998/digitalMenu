
# SAOLASERVE
# API SPECIFICATION DOCUMENT

**Document ID:** SS-API-004  
**Version:** 1.0  
**Status:** Development Baseline  
**Date:** 18 November 2026  
**Product:** TamuTap — Digital QR Menu & Live POS SaaS  
**Related Documents:**
- SS-SRS-001 — Software Requirements Specification
- SS-SATD-002 — System Architecture & Technical Design
- SS-DDD-003 — Database Design Document

---

# DOCUMENT CONTROL

| Field | Description |
|---|---|
| Document Title | API Specification Document |
| Document ID | SS-API-004 |
| Version | 1.0 |
| System | TamuTap |
| Architecture | Multi-Tenant SaaS |
| Backend | Laravel |
| Database | MySQL |
| Frontend | Bootstrap 5, JavaScript, jQuery, AJAX |
| Realtime | Laravel Reverb |
| API Format | REST-style JSON |
| Primary Market | Tanzania |
| Default Currency | TZS |

## Revision History

| Version | Date | Description |
|---|---|---|
| 1.0 | 18 Nov 2026 | Initial API specification |

---

# 1. INTRODUCTION

## 1.1 Purpose

This document defines the API architecture, endpoints, request structures, response formats, authentication mechanisms, authorization rules, validation requirements and integration standards for TamuTap.

It serves as the implementation reference for developers building the backend and frontend integrations.

## 1.2 System Overview

TamuTap is a multi-tenant restaurant management SaaS platform providing:

- Digital QR menus.
- Customer self-service ordering.
- Restaurant POS.
- Table management.
- Order management.
- Kitchen Display System.
- Payment recording.
- Receipt generation.
- Staff and permission management.
- Sales reporting.
- Subscription management.
- Realtime notifications.

## 1.3 API Objectives

The API must:

1. Enforce strict tenant isolation.
2. Support multiple restaurants and branches.
3. Provide secure authentication and authorization.
4. Support browser-based POS operations.
5. Support public QR menu access.
6. Provide reliable order processing.
7. Prevent duplicate transactions.
8. Support realtime communication.
9. Maintain financial data integrity.
10. Support future mobile applications.

## 1.4 Scope

This specification covers the initial MVP and defines extension points for future integrations.

Out of scope for the initial API release:

- Advanced inventory management.
- Supplier procurement.
- Delivery fleet management.
- Loyalty programmes.
- Advanced reservations.
- Automatic TRA fiscal receipt integration.
- Full automated mobile-money provider integrations until separately implemented and verified.

---

# 2. API ARCHITECTURE

## 2.1 Base URL

Development:

`http://localhost:8000/api/v1`

Production:

`https://api.saolaserve.co.tz/api/v1`

The actual production hostname may be adjusted during deployment.

## 2.2 API Versioning

All version-one endpoints must use:

`/api/v1/`

Future breaking changes must use a new version, such as:

`/api/v2/`

Backward-compatible additions may be introduced within the current version.

## 2.3 Request Format

All JSON requests must use:

`Content-Type: application/json`

Clients should send:

`Accept: application/json`

Authenticated requests must include the appropriate authentication credentials.

## 2.4 Response Format

All API responses should use JSON except where a documented file or binary response is required.

## 2.5 API Design Principles

- REST-style resource naming.
- Consistent HTTP methods.
- Explicit validation.
- Server-side authorization.
- Tenant-aware queries.
- Pagination for collections.
- Predictable error responses.
- Idempotency for critical operations.
- No trust in frontend-calculated financial totals.
- No exposure of internal database identifiers where public identifiers are appropriate.

---

# 3. AUTHENTICATION

## 3.1 Authentication Strategy

TamuTap will initially support:

1. Laravel session authentication for the browser-based application.
2. Laravel Sanctum token authentication for authorized API clients and future mobile applications.

The implementation must use the appropriate Sanctum configuration for the client type.

Browser clients must retain CSRF protection and secure session handling.

## 3.2 Authentication Endpoints

| Method | Endpoint | Description |
|---|---|---|
| POST | /auth/login | Authenticate user |
| POST | /auth/logout | Logout |
| GET | /auth/me | Current user profile |
| POST | /auth/forgot-password | Request password reset |
| POST | /auth/reset-password | Reset password |
| POST | /auth/change-password | Change password |
| POST | /auth/tokens | Create API token |
| DELETE | /auth/tokens/{token} | Revoke API token |

## 3.3 Login Request

`POST /api/v1/auth/login`

Example:

```json
{
  "email": "manager@example.com",
  "password": "StrongPassword123"
}
```

Validation:

- Email is required.
- Email must be valid.
- Password is required.
- Login attempts must be rate-limited.
- Suspended users cannot authenticate.
- Authentication failures must not disclose whether an email exists.

## 3.4 Login Response

```json
{
  "success": true,
  "message": "Login successful.",
  "data": {
    "user": {
      "id": "usr_01",
      "name": "Restaurant Manager",
      "email": "manager@example.com",
      "status": "active"
    },
    "memberships": [
      {
        "tenant_id": "ten_01",
        "tenant_name": "Example Restaurant",
        "role": "owner"
      }
    ]
  }
}
```

Token issuance should be returned only when using the appropriate token-authentication flow.

## 3.5 Current User

`GET /api/v1/auth/me`

Returns:

- User profile.
- Account status.
- Tenant memberships.
- Accessible branches.
- Roles.
- Effective permissions.

---

# 4. TENANT AND BRANCH CONTEXT

## 4.1 Tenant Architecture

TamuTap supports multiple independent restaurant businesses.

Every tenant-owned operation must execute within a validated tenant context.

## 4.2 Context Resolution

Tenant context must be resolved using authenticated user membership and server-side validation.

A client may request a context using headers such as:

`X-Tenant-Context: ten_01`

`X-Branch-Context: br_01`

These values are selection hints only. They must never be trusted without checking the authenticated user's membership and branch permissions.

For public QR requests, tenant and branch context must be resolved from the QR token.

## 4.3 Context Rules

1. Reject invalid tenant contexts.
2. Reject inaccessible branches.
3. Never trust tenant IDs supplied in request bodies.
4. Apply tenant scope to all tenant-owned queries.
5. Verify branch ownership under the active tenant.
6. Ensure queued jobs preserve validated tenant context.
7. Ensure realtime channels enforce the same access rules.
8. Do not disclose another tenant's records.

## 4.4 Context Errors

| Error Code | Meaning |
|---|---|
| TENANT_CONTEXT_REQUIRED | Tenant selection required |
| TENANT_ACCESS_DENIED | User cannot access tenant |
| TENANT_NOT_ACTIVE | Tenant unavailable |
| BRANCH_CONTEXT_REQUIRED | Branch selection required |
| BRANCH_ACCESS_DENIED | User cannot access branch |

---

# 5. STANDARD RESPONSE FORMAT

## 5.1 Success Response

```json
{
  "success": true,
  "message": "Operation completed successfully.",
  "data": {
    "id": "ord_01",
    "status": "pending"
  },
  "meta": null
}
```

## 5.2 Collection Response

```json
{
  "success": true,
  "message": "Records retrieved successfully.",
  "data": [],
  "meta": {
    "current_page": 1,
    "per_page": 20,
    "total": 100,
    "last_page": 5
  }
}
```

## 5.3 Validation Error

HTTP 422:

```json
{
  "success": false,
  "message": "The submitted data is invalid.",
  "errors": {
    "name": [
      "The name field is required."
    ]
  },
  "error_code": "VALIDATION_ERROR"
}
```

## 5.4 Authorization Error

HTTP 403:

```json
{
  "success": false,
  "message": "You are not authorized to perform this operation.",
  "error_code": "FORBIDDEN"
}
```

## 5.5 Not Found

HTTP 404:

```json
{
  "success": false,
  "message": "The requested resource was not found.",
  "error_code": "RESOURCE_NOT_FOUND"
}
```

## 5.6 Conflict

HTTP 409:

```json
{
  "success": false,
  "message": "The operation conflicts with the current resource state.",
  "error_code": "RESOURCE_STATE_CONFLICT"
}
```

---

# 6. HTTP STATUS CODES

| Code | Meaning |
|---|---|
| 200 | Successful request |
| 201 | Resource created |
| 204 | Successful request with no response body |
| 400 | Bad request |
| 401 | Unauthenticated |
| 403 | Forbidden |
| 404 | Resource not found |
| 409 | Conflict |
| 422 | Validation failure |
| 429 | Rate limit exceeded |
| 500 | Internal server error |
| 503 | Service unavailable |

---

# 7. PAGINATION, FILTERING AND SORTING

## 7.1 Pagination

Example:

`GET /orders?page=1&per_page=20`

Default page size: 20.

Maximum page size: 100.

## 7.2 Filtering

Example:

`GET /orders?status=pending`

Multiple filters may be supported.

## 7.3 Date Filtering

Example:

`GET /reports/sales?from=2026-11-01&to=2026-11-18`

All report filters must use the active tenant timezone.

## 7.4 Sorting

Example:

`GET /orders?sort=-created_at`

Only explicitly allowed sort fields may be accepted.

## 7.5 Search

Example:

`GET /menu/items?search=burger`

Search queries must be validated and protected against expensive unbounded queries.

---

# 8. PLATFORM ADMIN API

Platform administrators manage the SaaS itself.

## 8.1 Tenant Management

| Method | Endpoint | Description |
|---|---|---|
| GET | /platform/tenants | List tenants |
| POST | /platform/tenants | Create tenant |
| GET | /platform/tenants/{tenant} | Tenant details |
| PUT | /platform/tenants/{tenant} | Update tenant |
| POST | /platform/tenants/{tenant}/activate | Activate tenant |
| POST | /platform/tenants/{tenant}/suspend | Suspend tenant |
| POST | /platform/tenants/{tenant}/reactivate | Reactivate tenant |
| GET | /platform/tenants/{tenant}/usage | Tenant usage |
| GET | /platform/dashboard | Platform dashboard |

## 8.2 Platform Requirements

Platform endpoints must require platform-specific permissions.

A restaurant owner must never access platform administration endpoints.

Platform support access must be audited.

---

# 9. TENANT MANAGEMENT API

## 9.1 Tenant Profile

| Method | Endpoint | Description |
|---|---|---|
| GET | /tenant | Get current tenant |
| PUT | /tenant | Update tenant |
| GET | /tenant/settings | Get settings |
| PUT | /tenant/settings | Update settings |
| GET | /tenant/usage | Get usage |

## 9.2 Tenant Profile Request

`PUT /api/v1/tenant`

```json
{
  "business_name": "Saola Restaurant",
  "phone": "+255700000000",
  "email": "info@example.com",
  "address": "Dar es Salaam",
  "currency": "TZS",
  "timezone": "Africa/Dar_es_Salaam"
}
```

The tenant ID must come from validated server context, not the submitted request body.

---

# 10. BRANCH MANAGEMENT API

## 10.1 Endpoints

| Method | Endpoint | Description |
|---|---|---|
| GET | /branches | List branches |
| POST | /branches | Create branch |
| GET | /branches/{branch} | Branch details |
| PUT | /branches/{branch} | Update branch |
| POST | /branches/{branch}/activate | Activate branch |
| POST | /branches/{branch}/deactivate | Deactivate branch |
| GET | /branches/{branch}/settings | Branch settings |
| PUT | /branches/{branch}/settings | Update settings |

## 10.2 Branch Request

```json
{
  "name": "Masaki Branch",
  "code": "MSK",
  "phone": "+255700000001",
  "address": "Masaki, Dar es Salaam",
  "is_active": true
}
```

Branch codes must be unique within the tenant.

---

# 11. STAFF AND ROLE MANAGEMENT API

## 11.1 Staff Endpoints

| Method | Endpoint | Description |
|---|---|---|
| GET | /staff | List staff |
| POST | /staff/invitations | Invite staff |
| GET | /staff/{staff} | Staff details |
| PUT | /staff/{staff} | Update staff |
| POST | /staff/{staff}/activate | Activate staff |
| POST | /staff/{staff}/deactivate | Deactivate staff |
| POST | /staff/{staff}/reset-password | Initiate password reset |
| PUT | /staff/{staff}/branches | Assign branches |
| GET | /staff/{staff}/activity | Staff activity |

## 11.2 Role Endpoints

| Method | Endpoint | Description |
|---|---|---|
| GET | /roles | List roles |
| POST | /roles | Create custom role |
| GET | /roles/{role} | Role details |
| PUT | /roles/{role} | Update role |
| DELETE | /roles/{role} | Delete eligible custom role |
| GET | /permissions | List available permissions |
| PUT | /roles/{role}/permissions | Assign permissions |

System roles must be protected from unsafe modification or deletion.

---

# 12. MENU MANAGEMENT API

## 12.1 Categories

| Method | Endpoint | Description |
|---|---|---|
| GET | /menu/categories | List categories |
| POST | /menu/categories | Create category |
| GET | /menu/categories/{category} | Category details |
| PUT | /menu/categories/{category} | Update category |
| DELETE | /menu/categories/{category} | Delete eligible category |
| POST | /menu/categories/reorder | Reorder categories |

## 12.2 Menu Items

| Method | Endpoint | Description |
|---|---|---|
| GET | /menu/items | List menu items |
| POST | /menu/items | Create item |
| GET | /menu/items/{item} | Item details |
| PUT | /menu/items/{item} | Update item |
| DELETE | /menu/items/{item} | Archive item |
| POST | /menu/items/{item}/availability | Update availability |
| POST | /menu/items/{item}/image | Upload image |
| POST | /menu/items/reorder | Reorder items |

## 12.3 Create Category

`POST /api/v1/menu/categories`

```json
{
  "name": "Main Meals",
  "description": "Our main dishes",
  "sort_order": 1,
  "is_active": true
}
```

## 12.4 Create Menu Item

`POST /api/v1/menu/items`

```json
{
  "category_id": "cat_01",
  "name": "Chicken Burger",
  "description": "Grilled chicken burger",
  "price": "12000.00",
  "currency": "TZS",
  "preparation_time_minutes": 15,
  "is_available": true
}
```

The backend must validate that the category belongs to the active tenant.

## 12.5 Update Availability

`POST /api/v1/menu/items/{item}/availability`

```json
{
  "is_available": false,
  "reason": "Out of stock"
}
```

Availability changes must be reflected in the public menu.

---

# 13. MODIFIER MANAGEMENT API

Modifier groups allow customers to customize orders.

Examples:

- Burger size.
- Extra cheese.
- Cooking preference.
- Drink size.
- Additional toppings.

## 13.1 Endpoints

| Method | Endpoint | Description |
|---|---|---|
| GET | /menu/modifier-groups | List modifier groups |
| POST | /menu/modifier-groups | Create group |
| GET | /menu/modifier-groups/{group} | Group details |
| PUT | /menu/modifier-groups/{group} | Update group |
| DELETE | /menu/modifier-groups/{group} | Archive group |
| POST | /menu/modifier-groups/{group}/options | Add option |
| PUT | /menu/modifier-options/{option} | Update option |
| DELETE | /menu/modifier-options/{option} | Archive option |

## 13.2 Modifier Group Request

```json
{
  "name": "Choose Size",
  "selection_type": "single",
  "is_required": true,
  "min_selections": 1,
  "max_selections": 1,
  "options": [
    {
      "name": "Regular",
      "price_adjustment": "0.00"
    },
    {
      "name": "Large",
      "price_adjustment": "3000.00"
    }
  ]
}
```

The backend must validate minimum and maximum selections.

All modifier prices must be calculated on the server.

---

# 14. TABLE MANAGEMENT API

## 14.1 Endpoints

| Method | Endpoint | Description |
|---|---|---|
| GET | /tables | List tables |
| POST | /tables | Create table |
| GET | /tables/{table} | Table details |
| PUT | /tables/{table} | Update table |
| DELETE | /tables/{table} | Archive table |
| POST | /tables/{table}/status | Update table status |
| POST | /tables/{table}/transfer | Transfer table session |
| POST | /tables/{table}/merge | Merge table sessions |
| GET | /tables/{table}/orders | Table orders |

## 14.2 Create Table

```json
{
  "name": "Table 01",
  "section": "Indoor",
  "capacity": 4
}
```

Table status examples:

- Available.
- Occupied.
- Reserved.
- Cleaning.
- Unavailable.

The initial MVP may omit reservation-specific workflows.

---

# 15. QR CODE MANAGEMENT API

## 15.1 Endpoints

| Method | Endpoint | Description |
|---|---|---|
| GET | /qr-codes | List QR codes |
| POST | /qr-codes/tables/{table} | Generate table QR |
| POST | /qr-codes/branches/{branch} | Generate branch QR |
| GET | /qr-codes/{qr} | QR details |
| POST | /qr-codes/{qr}/revoke | Revoke QR |
| POST | /qr-codes/{qr}/regenerate | Regenerate QR |
| GET | /qr-codes/{qr}/download | Download QR image |

## 15.2 QR Security

QR codes must use cryptographically secure random tokens.

Never expose internal database IDs as the only authorization mechanism.

A QR token must:

- Be unique.
- Be revocable.
- Resolve to an authorized restaurant and branch.
- Resolve to a table when table-specific.
- Be validated on every request.
- Be rate-limited against abuse.

---

# 16. PUBLIC QR MENU API

Public QR endpoints do not require customer accounts in the MVP.

## 16.1 Public Endpoints

| Method | Endpoint | Description |
|---|---|---|
| GET | /public/menu/{token} | Retrieve QR menu |
| GET | /public/menu/{token}/categories | Retrieve categories |
| GET | /public/menu/{token}/items | Retrieve menu items |
| GET | /public/menu/{token}/items/{item} | Item details |
| POST | /public/menu/{token}/orders | Submit customer order |
| GET | /public/orders/{trackingToken} | Track order |
| POST | /public/orders/{trackingToken}/cancel-request | Request cancellation |

Cancellation requests must not automatically bypass restaurant authorization or payment rules.

## 16.2 Public Menu Response

```json
{
  "success": true,
  "message": "Menu retrieved successfully.",
  "data": {
    "restaurant": {
      "name": "Saola Restaurant",
      "logo": "/storage/restaurants/logo.png",
      "currency": "TZS"
    },
    "branch": {
      "name": "Masaki Branch"
    },
    "table": {
      "name": "Table 01"
    },
    "categories": [
      {
        "id": "cat_01",
        "name": "Main Meals",
        "items": [
          {
            "id": "item_01",
            "name": "Chicken Burger",
            "description": "Grilled chicken burger",
            "price": "12000.00",
            "is_available": true
          }
        ]
      }
    ]
  }
}
```

## 16.3 Public Order Request

`POST /api/v1/public/menu/{token}/orders`

```json
{
  "customer": {
    "name": "John",
    "phone": "+255700000000"
  },
  "order_type": "dine_in",
  "items": [
    {
      "menu_item_id": "item_01",
      "quantity": 2,
      "notes": "No onions",
      "modifiers": [
        {
          "modifier_option_id": "opt_01"
        }
      ]
    }
  ],
  "notes": "Please serve fresh"
}
```

The client must not submit authoritative prices, discounts, taxes or totals.

## 16.4 Public Order Processing

The backend must:

1. Resolve the QR token.
2. Validate QR status.
3. Resolve tenant, branch and table.
4. Validate menu item availability.
5. Validate modifier selections.
6. Recalculate prices.
7. Calculate discounts and applicable charges.
8. Create the order in a database transaction.
9. Save item and modifier snapshots.
10. Generate a unique order number.
11. Create a secure tracking token.
12. Commit the transaction.
13. Dispatch the appropriate order event.

## 16.5 Public Order Response

```json
{
  "success": true,
  "message": "Your order has been received.",
  "data": {
    "order_number": "MSK-2026-0001",
    "tracking_token": "secure-random-token",
    "status": "pending",
    "payment_status": "unpaid",
    "subtotal": "24000.00",
    "total": "24000.00",
    "currency": "TZS"
  }
}
```

The tracking token must be unpredictable and scoped to a single order.

---

# 17. ORDER MANAGEMENT API

## 17.1 Endpoints

| Method | Endpoint | Description |
|---|---|---|
| GET | /orders | List orders |
| POST | /orders | Create POS order |
| GET | /orders/{order} | Order details |
| PUT | /orders/{order} | Update permitted order fields |
| POST | /orders/{order}/confirm | Confirm order |
| POST | /orders/{order}/send-to-kitchen | Send to kitchen |
| POST | /orders/{order}/start-preparation | Start preparation |
| POST | /orders/{order}/mark-ready | Mark ready |
| POST | /orders/{order}/serve | Mark served |
| POST | /orders/{order}/complete | Complete order |
| POST | /orders/{order}/cancel | Cancel order |
| POST | /orders/{order}/discount | Apply discount |
| GET | /orders/{order}/history | Order history |

## 17.2 Order Types

- dine_in
- takeaway
- counter

Future extensions:

- delivery
- preorder

## 17.3 Order States

- draft
- pending
- confirmed
- preparing
- ready
- served
- completed
- cancelled

## 17.4 Payment States

- unpaid
- partially_paid
- paid
- refund_pending
- partially_refunded
- refunded
- failed

Order state and payment state must remain separate.

## 17.5 Create POS Order

```json
{
  "order_type": "dine_in",
  "table_id": "tbl_01",
  "customer": {
    "name": "Customer",
    "phone": "+255700000000"
  },
  "items": [
    {
      "menu_item_id": "item_01",
      "quantity": 2,
      "modifiers": [],
      "notes": ""
    }
  ],
  "notes": ""
}
```

The server calculates all financial values.

## 17.6 Order Response

```json
{
  "success": true,
  "message": "Order created successfully.",
  "data": {
    "id": "ord_01",
    "order_number": "MSK-2026-0002",
    "order_type": "dine_in",
    "status": "pending",
    "payment_status": "unpaid",
    "subtotal": "24000.00",
    "discount_total": "0.00",
    "tax_total": "0.00",
    "service_charge": "0.00",
    "total": "24000.00",
    "currency": "TZS",
    "items": []
  }
}
```

## 17.7 Cancellation

Cancellation must record:

- Cancellation reason.
- User who initiated cancellation.
- Timestamp.
- Original order status.
- Relevant payment implications.
- Audit event.

Completed financial transactions must never be silently deleted.

---

# 18. POS API

## 18.1 POS Endpoints

| Method | Endpoint | Description |
|---|---|---|
| GET | /pos/dashboard | POS summary |
| GET | /pos/menu | POS menu |
| GET | /pos/orders | POS order list |
| POST | /pos/orders | Create POS order |
| GET | /pos/tables | POS tables |
| GET | /pos/payment-methods | Available methods |
| POST | /pos/orders/{order}/checkout | Checkout |
| POST | /pos/orders/{order}/hold | Hold order |
| POST | /pos/orders/{order}/resume | Resume order |
| GET | /pos/shifts/current | Current cashier shift |

## 18.2 POS Requirements

The POS interface must support:

- Menu search.
- Category filtering.
- Product selection.
- Modifier selection.
- Quantity adjustment.
- Item notes.
- Table selection.
- Takeaway and counter orders.
- Discounts based on permissions.
- Kitchen submission.
- Partial and split payments.
- Receipt printing.
- Order history.
- Cashier shift tracking.

## 18.3 Checkout

Checkout must not blindly trust a frontend order total.

The server must retrieve the order, recalculate eligible totals, verify payment authorization and apply a transaction-safe payment operation.

---

# 19. CASHIER SHIFT API

## 19.1 Endpoints

| Method | Endpoint | Description |
|---|---|---|
| GET | /cashier-shifts | List shifts |
| POST | /cashier-shifts/open | Open shift |
| GET | /cashier-shifts/current | Current shift |
| GET | /cashier-shifts/{shift} | Shift details |
| POST | /cashier-shifts/{shift}/cash-movement | Record cash movement |
| POST | /cashier-shifts/{shift}/close | Close shift |
| GET | /cashier-shifts/{shift}/summary | Shift summary |

## 19.2 Open Shift Request

```json
{
  "opening_cash": "100000.00",
  "notes": "Morning shift"
}
```

## 19.3 Close Shift Request

```json
{
  "counted_cash": "350000.00",
  "notes": "End of shift"
}
```

The backend must calculate expected cash from recorded transactions and movements.

The difference between expected and counted cash must be recorded.

---

# 20. KITCHEN DISPLAY SYSTEM API

## 20.1 Endpoints

| Method | Endpoint | Description |
|---|---|---|
| GET | /kitchen/tickets | Retrieve kitchen tickets |
| GET | /kitchen/tickets/{ticket} | Ticket details |
| POST | /kitchen/tickets/{ticket}/accept | Accept ticket |
| POST | /kitchen/tickets/{ticket}/start | Start preparation |
| POST | /kitchen/tickets/{ticket}/ready | Mark ticket ready |
| POST | /kitchen/tickets/{ticket}/items/{item}/start | Start item |
| POST | /kitchen/tickets/{ticket}/items/{item}/ready | Mark item ready |
| POST | /kitchen/tickets/{ticket}/items/{item}/unavailable | Mark item unavailable |

## 20.2 Kitchen Ticket Response

```json
{
  "success": true,
  "data": {
    "id": "kt_01",
    "order_number": "MSK-2026-0002",
    "order_type": "dine_in",
    "table_name": "Table 01",
    "status": "pending",
    "created_at": "2026-11-18T09:30:00+03:00",
    "items": [
      {
        "id": "kti_01",
        "name": "Chicken Burger",
        "quantity": 2,
        "notes": "No onions",
        "status": "pending"
      }
    ]
  }
}
```

## 20.3 Kitchen Requirements

- Tickets must be scoped to tenant and branch.
- Kitchen staff must have appropriate permissions.
- Item-level status must be maintained.
- Ticket updates must be auditable.
- Realtime updates must be supported.
- The kitchen interface must recover from temporary connection loss.

---

# 21. PAYMENT API

## 21.1 Initial Payment Methods

- cash
- mobile_money_manual
- bank_transfer
- card_manual

The availability of each method may be configured by the tenant.

Automatic provider integrations are future integrations until their official API, commercial access, security requirements and settlement workflows are verified.

## 21.2 Endpoints

| Method | Endpoint | Description |
|---|---|---|
| GET | /payments | List payments |
| POST | /payments | Record payment |
| GET | /payments/{payment} | Payment details |
| GET | /orders/{order}/payments | Order payments |
| POST | /payments/{payment}/verify | Verify eligible payment |
| POST | /payments/{payment}/refund | Initiate refund |
| GET | /payments/{payment}/refunds | Refund history |
| GET | /payment-methods | List configured methods |

## 21.3 Record Payment

`POST /api/v1/payments`

```json
{
  "order_id": "ord_01",
  "payment_method": "cash",
  "amount": "24000.00",
  "currency": "TZS",
  "reference": null,
  "notes": ""
}
```

## 21.4 Payment Response

```json
{
  "success": true,
  "message": "Payment recorded successfully.",
  "data": {
    "id": "pay_01",
    "order_id": "ord_01",
    "payment_method": "cash",
    "amount": "24000.00",
    "currency": "TZS",
    "status": "completed",
    "received_at": "2026-11-18T09:40:00+03:00"
  }
}
```

## 21.5 Payment Requirements

- Support multiple payments against an order.
- Support partial payment.
- Support split payment.
- Validate outstanding balances.
- Prevent overpayment unless explicitly supported.
- Protect against duplicate payment submissions.
- Preserve original payment records.
- Reconcile payment status with order status.
- Restrict refund operations by permission.

Money must use decimal database columns and decimal-string API values, not floating-point arithmetic.

---

# 22. REFUND API

## 22.1 Refund Request

`POST /api/v1/payments/{payment}/refund`

```json
{
  "amount": "5000.00",
  "reason": "Customer returned one item"
}
```

## 22.2 Refund Rules

1. Refund cannot exceed the refundable payment balance.
2. Refund requires appropriate permission.
3. Refund reason is mandatory.
4. Refund must create an immutable transaction record.
5. Refund must be linked to its original payment.
6. Refund must update the relevant order payment status.
7. Failed refunds must remain visible for reconciliation.
8. Every refund must generate an audit event.

---

# 23. RECEIPT API

## 23.1 Endpoints

| Method | Endpoint | Description |
|---|---|---|
| GET | /orders/{order}/receipt | Generate order receipt |
| GET | /receipts/{receipt} | Receipt details |
| GET | /receipts/{receipt}/print | Printable receipt |
| GET | /receipts/{receipt}/download | Download receipt |

## 23.2 Receipt Content

A standard operational receipt should include:

- Restaurant name.
- Branch details.
- Logo.
- Receipt number.
- Order number.
- Date and time.
- Cashier.
- Table or order type.
- Items and quantities.
- Modifier details.
- Subtotal.
- Discounts.
- Applicable taxes.
- Service charges.
- Total.
- Amount paid.
- Outstanding balance.
- Payment method.
- Reference.
- Footer message.

## 23.3 Fiscal Compliance Boundary

TamuTap's standard operational receipt must not be represented as a TRA fiscal receipt.

Fiscal device or approved electronic fiscal integration requires separate legal, technical and certification verification.

---

# 24. REPORTING API

## 24.1 Endpoints

| Method | Endpoint | Description |
|---|---|---|
| GET | /reports/dashboard | Dashboard summary |
| GET | /reports/sales | Sales report |
| GET | /reports/orders | Order report |
| GET | /reports/items | Product performance |
| GET | /reports/categories | Category performance |
| GET | /reports/payments | Payment method report |
| GET | /reports/cashiers | Cashier report |
| GET | /reports/hourly-sales | Hourly sales |
| GET | /reports/discounts | Discount report |
| GET | /reports/refunds | Refund report |
| GET | /reports/branches | Branch comparison |
| GET | /reports/export | Export supported report |

## 24.2 Sales Report Query

`GET /api/v1/reports/sales?from=2026-11-01&to=2026-11-18&branch_id=br_01`

## 24.3 Sales Report Response

```json
{
  "success": true,
  "data": {
    "currency": "TZS",
    "period": {
      "from": "2026-11-01",
      "to": "2026-11-18"
    },
    "summary": {
      "gross_sales": "2500000.00",
      "discounts": "100000.00",
      "refunds": "20000.00",
      "net_sales": "2380000.00",
      "orders_count": 120,
      "average_order_value": "19833.33"
    }
  }
}
```

Report calculations must have documented accounting definitions.

Reports must be tenant- and permission-scoped.

---

# 25. SUBSCRIPTION API

## 25.1 Endpoints

| Method | Endpoint | Description |
|---|---|---|
| GET | /subscription | Current subscription |
| GET | /subscription/plans | Available plans |
| POST | /subscription/subscribe | Subscribe to plan |
| POST | /subscription/change-plan | Change plan |
| POST | /subscription/cancel | Cancel subscription |
| GET | /subscription/invoices | Subscription invoices |
| GET | /subscription/usage | Current usage |
| GET | /subscription/features | Available features |

## 25.2 Subscription Response

```json
{
  "success": true,
  "data": {
    "plan": {
      "name": "Growth",
      "price": "35000.00",
      "currency": "TZS"
    },
    "status": "active",
    "starts_at": "2026-11-01T00:00:00+03:00",
    "ends_at": "2026-12-01T00:00:00+03:00",
    "features": {
      "branches": 3,
      "staff": 15,
      "advanced_reports": true
    }
  }
}
```

## 25.3 Subscription Rules

- Feature limits must be enforced server-side.
- Trial status must be respected.
- Past-due status must be handled consistently.
- Suspension must preserve historical business data.
- Reactivation must restore eligible access.
- Plan changes must be auditable.
- Subscription billing must be distinct from restaurant sales transactions.

---

# 26. NOTIFICATION API

## 26.1 Endpoints

| Method | Endpoint | Description |
|---|---|---|
| GET | /notifications | List notifications |
| GET | /notifications/unread-count | Unread count |
| POST | /notifications/{notification}/read | Mark as read |
| POST | /notifications/read-all | Mark all read |
| DELETE | /notifications/{notification} | Delete eligible notification |

Notifications must be scoped to the correct tenant and recipient.

---

# 27. AUDIT LOG API

## 27.1 Endpoints

| Method | Endpoint | Description |
|---|---|---|
| GET | /audit-logs | List audit events |
| GET | /audit-logs/{log} | Audit details |

Audit access must be restricted to authorized roles.

Audit events should include:

- User login and failed login.
- Tenant and branch changes.
- Staff and role changes.
- Menu price changes.
- Order cancellations.
- Discounts.
- Payment operations.
- Refunds.
- Cashier shift operations.
- Subscription changes.
- QR revocation.
- Sensitive settings changes.

Audit records must not be editable by ordinary application users.

---

# 28. FILE UPLOAD API

## 28.1 Endpoints

| Method | Endpoint | Description |
|---|---|---|
| POST | /uploads/menu-images | Upload menu image |
| POST | /uploads/restaurant-logo | Upload restaurant logo |
| POST | /uploads/branch-assets | Upload branch asset |

## 28.2 File Security

- Validate MIME type.
- Validate file extension.
- Enforce maximum file size.
- Generate server-side filenames.
- Prevent executable uploads.
- Store files outside executable application paths.
- Use tenant-aware storage organization.
- Restrict private file access.
- Apply image processing and optimization where appropriate.

---

# 29. REALTIME API AND EVENTS

## 29.1 Realtime Technology

Laravel Reverb and Laravel Echo will provide realtime updates.

REST endpoints remain the source of truth.

Realtime messages are notifications of changes, not replacements for database validation.

## 29.2 Event Catalogue

| Event | Description |
|---|---|
| OrderCreated | New order created |
| OrderUpdated | Order updated |
| OrderSentToKitchen | Kitchen ticket created |
| OrderPreparing | Preparation started |
| OrderReady | Order ready |
| OrderCompleted | Order completed |
| OrderCancelled | Order cancelled |
| OrderItemStatusUpdated | Item status changed |
| PaymentRecorded | Payment recorded |
| RefundRecorded | Refund recorded |
| TableStatusUpdated | Table status changed |
| MenuAvailabilityUpdated | Item availability changed |
| SubscriptionStatusChanged | Subscription changed |

## 29.3 Channel Structure

Examples:

- `tenant.{tenantId}.branch.{branchId}.pos`
- `tenant.{tenantId}.branch.{branchId}.kitchen`
- `tenant.{tenantId}.branch.{branchId}.tables`
- `tenant.{tenantId}.orders.{orderPublicId}`

Public order tracking may use a separate restricted channel with an unpredictable tracking token.

## 29.4 Realtime Security

- Authorize private channels.
- Validate tenant membership.
- Validate branch access.
- Never broadcast sensitive customer information unnecessarily.
- Do not expose payment credentials.
- Avoid broadcasting full financial records where a minimal event is sufficient.
- Reconnect clients and refresh state through REST APIs.
- Ensure users cannot subscribe to another tenant's channels.

## 29.5 Example Event Payload

```json
{
  "event": "OrderCreated",
  "data": {
    "order_id": "ord_01",
    "order_number": "MSK-2026-0002",
    "status": "pending",
    "branch_id": "br_01"
  }
}
```

---

# 30. IDEMPOTENCY AND CONCURRENCY

## 30.1 Purpose

Idempotency prevents duplicate operations when a client retries a request because of slow networks, timeouts or accidental repeated clicks.

## 30.2 Idempotency Header

Critical endpoints should accept:

`Idempotency-Key: unique-client-generated-value`

## 30.3 Protected Operations

At minimum:

- Public order creation.
- POS order creation.
- Payment recording.
- Provider payment initiation.
- Refund initiation.
- Subscription payment initiation.

## 30.4 Behaviour

The backend must:

1. Identify the authenticated or public request scope.
2. Store the idempotency key.
3. Associate it with the request payload or payload hash.
4. Return the original result for a valid retry.
5. Reject reuse of the same key with a different payload.
6. Protect concurrent requests using database constraints or transaction-safe locking.

## 30.5 Concurrency

Use database transactions and selective row locking for operations such as:

- Order number allocation.
- Payment balance checks.
- Refund balance checks.
- Cashier shift closing.
- Table session changes.

---

# 31. RATE LIMITING AND ABUSE PREVENTION

Rate limiting must be applied to:

- Login.
- Password reset.
- Public menu access where necessary.
- Public order submission.
- Order tracking.
- File uploads.
- Search endpoints.
- Payment operations.
- Sensitive administration actions.

Rate limits should be configurable and must account for legitimate restaurant traffic.

Suspicious public ordering activity should be logged and investigated without exposing sensitive customer information.

---

# 32. AUTHORIZATION MATRIX

| Operation | Owner | Manager | Cashier | Waiter | Kitchen | Accountant |
|---|---|---|---|---|---|---|
| View dashboard | Yes | Yes | Limited | No | No | Yes |
| Manage menu | Yes | Yes | No | No | No | No |
| View orders | Yes | Yes | Yes | Assigned scope | Kitchen scope | Limited |
| Create POS order | Yes | Yes | Yes | Yes | No | No |
| Cancel order | Yes | Yes | Limited | No | No | No |
| Send to kitchen | Yes | Yes | Yes | Yes | No | No |
| Update kitchen status | Yes | Yes | No | No | Yes | No |
| Record payment | Yes | Yes | Yes | Limited | No | Limited |
| Issue refund | Yes | Authorized | No | No | No | Authorized |
| View reports | Yes | Yes | Limited | No | No | Yes |
| Manage staff | Yes | Yes | No | No | No | No |
| Manage subscription | Yes | No | No | No | No | No |

This matrix is illustrative. Actual access must be implemented using granular permissions and branch assignments rather than role-name checks alone.

---

# 33. VALIDATION RULES

## 33.1 General

- Validate all input server-side.
- Reject unknown or disallowed fields where appropriate.
- Normalize phone numbers and identifiers.
- Validate foreign-key ownership.
- Validate tenant and branch context.
- Use explicit maximum lengths.
- Prevent mass assignment.
- Never accept frontend authorization decisions.

## 33.2 Financial Fields

- Use decimal values.
- Require positive amounts where appropriate.
- Validate currency.
- Recalculate totals server-side.
- Reject invalid precision.
- Validate payment balances.
- Record rounding rules consistently.

## 33.3 Dates

Use ISO 8601 timestamps in API responses.

Example:

`2026-11-18T09:30:00+03:00`

Store timestamps in UTC where practical and convert to the tenant's configured timezone for display and reporting.

---

# 34. SECURITY REQUIREMENTS

## 34.1 General API Security

The API must implement:

- HTTPS in production.
- Secure password hashing.
- Session security.
- CSRF protection for browser sessions.
- Authentication throttling.
- Authorization policies.
- Tenant isolation.
- Branch access validation.
- SQL injection protection.
- XSS prevention.
- Safe file uploads.
- Secure random tokens.
- Webhook signature verification.
- Idempotency.
- Audit logging.
- Secure secrets management.

## 34.2 Broken Object Level Authorization

Every resource identifier must be checked against the authenticated user's authorized tenant and branch.

A valid ID alone must never grant access.

## 34.3 Sensitive Data

Never expose:

- Password hashes.
- Authentication secrets.
- API tokens.
- Provider credentials.
- Internal security configuration.
- Unnecessary personal customer information.

## 34.4 Privacy

The implementation must be reviewed against applicable Tanzanian data protection requirements, including relevant Personal Data Protection Commission obligations.

Retention, data access, correction, deletion, export and cross-border transfer procedures must be defined before production rollout.

---

# 35. PAYMENT PROVIDER WEBHOOKS

Automatic payment integrations are a separate implementation scope.

Potential providers and payment ecosystems for future investigation include:

- M-Pesa.
- Airtel Money.
- Mixx by Yas.
- HaloPesa.
- Selcom.
- Pesapal.
- Bank payment integrations.

Do not assume these providers expose identical APIs or webhook mechanisms.

## 35.1 Future Webhook Endpoint Pattern

Example:

`POST /api/v1/webhooks/payments/{provider}`

## 35.2 Webhook Requirements

- Verify provider signatures using official documentation.
- Validate callback authenticity.
- Reject replayed events.
- Store provider event IDs.
- Prevent duplicate transaction processing.
- Match provider references to local transactions.
- Handle delayed callbacks.
- Handle failed and reversed payments.
- Reconcile provider settlements.
- Log webhook processing outcomes.

A callback must never be trusted merely because it contains a successful status value.

---

# 36. LARAVEL IMPLEMENTATION MAPPING

## 36.1 Recommended Structure

```text
app/
├── Http/
│   ├── Controllers/
│   │   ├── Api/
│   │   │   └── V1/
│   │   │       ├── Auth/
│   │   │       ├── Platform/
│   │   │       ├── Tenant/
│   │   │       ├── Branch/
│   │   │       ├── Staff/
│   │   │       ├── Menu/
│   │   │       ├── Table/
│   │   │       ├── Qr/
│   │   │       ├── Public/
│   │   │       ├── Order/
│   │   │       ├── Pos/
│   │   │       ├── Kitchen/
│   │   │       ├── Payment/
│   │   │       ├── Report/
│   │   │       └── Subscription/
│   ├── Requests/
│   │   └── Api/V1/
│   └── Resources/
│       └── Api/V1/
├── Actions/
├── Services/
├── DTOs/
├── Models/
├── Policies/
├── Events/
├── Listeners/
├── Jobs/
├── Notifications/
├── Enums/
└── Support/
```

## 36.2 Route Organization

The API should be organized by module using route files or grouped route declarations.

Example:

```php
Route::prefix('v1')->group(function () {
    Route::prefix('auth')->group(function () {
        // Authentication routes
    });

    Route::middleware(['auth:sanctum'])->group(function () {
        // Authenticated API routes
    });

    Route::prefix('public')->group(function () {
        // Public QR menu and order routes
    });
});
```

Middleware and guards must be selected according to the actual browser or token authentication flow.

## 36.3 Controller Responsibilities

Controllers should:

1. Receive HTTP requests.
2. Invoke validation.
3. Apply authorization.
4. Call application actions or services.
5. Return API resources.

Controllers should not contain complex financial calculations or large business workflows.

## 36.4 Form Requests

Examples:

- `CreateTenantRequest`
- `CreateBranchRequest`
- `CreateMenuItemRequest`
- `CreatePublicOrderRequest`
- `CreatePosOrderRequest`
- `RecordPaymentRequest`
- `RefundPaymentRequest`
- `UpdateOrderStatusRequest`

## 36.5 Actions

Examples:

- `CreateOrderAction`
- `CalculateOrderTotalsAction`
- `AddOrderItemAction`
- `SendOrderToKitchenAction`
- `UpdateOrderStatusAction`
- `RecordPaymentAction`
- `RefundPaymentAction`
- `GenerateReceiptAction`
- `ResolveQrTokenAction`
- `OpenCashierShiftAction`
- `CloseCashierShiftAction`

## 36.6 API Resources

Examples:

- `TenantResource`
- `BranchResource`
- `StaffResource`
- `MenuItemResource`
- `OrderResource`
- `PaymentResource`
- `KitchenTicketResource`
- `SubscriptionResource`

Resources must expose only fields authorized for the current user or public client.

---

# 37. API TESTING STRATEGY

## 37.1 Unit Tests

Test:

- Price calculation.
- Modifier calculation.
- Discount rules.
- Tax calculations.
- Payment balance.
- Refund balance.
- Subscription feature limits.
- Order state transitions.

## 37.2 Feature Tests

Test every major API endpoint.

## 37.3 Tenant Isolation Tests

Verify that:

- Tenant A cannot read Tenant B orders.
- Tenant A cannot update Tenant B menu items.
- Tenant A cannot view Tenant B payments.
- Tenant A cannot access Tenant B staff.
- Tenant A cannot access Tenant B reports.
- Branch users cannot access unauthorized branches.
- Public QR tokens cannot access other restaurant data.
- Unauthorized WebSocket subscriptions are rejected.

## 37.4 Financial Tests

Verify:

- No duplicate payments.
- No over-refunding.
- No unauthorized discounts.
- No unauthorized cancellations.
- Correct split payments.
- Correct partial payment balances.
- Correct refund status.
- Accurate cashier reconciliation.

## 37.5 Realtime Tests

Verify:

- New orders reach the correct POS.
- Kitchen tickets reach the correct branch.
- Order updates reach authorized clients.
- Unauthorized channels are rejected.
- Clients can recover state after disconnection.

## 37.6 Suggested Tools

- Pest or PHPUnit.
- Laravel HTTP testing.
- Postman.
- Browser automation.
- k6 or Locust.
- OWASP ZAP.
- Laravel database query monitoring.

---

# 38. ACCEPTANCE CRITERIA

| ID | Acceptance Criterion |
|---|---|
| API-001 | All API routes follow versioning conventions |
| API-002 | Authentication works correctly |
| API-003 | Unauthorized requests are rejected |
| API-004 | Tenant context is validated |
| API-005 | Branch context is validated |
| API-006 | Cross-tenant access is prevented |
| API-007 | Menu endpoints return correct tenant data |
| API-008 | QR tokens resolve securely |
| API-009 | Revoked QR tokens are rejected |
| API-010 | Public customers can retrieve a valid menu |
| API-011 | Public customers can submit valid orders |
| API-012 | Server recalculates all order totals |
| API-013 | Duplicate order submissions are prevented |
| API-014 | POS orders can be created |
| API-015 | Kitchen tickets are generated correctly |
| API-016 | Order states follow approved transitions |
| API-017 | Payments support partial and split transactions |
| API-018 | Duplicate payments are prevented |
| API-019 | Refund limits and permissions are enforced |
| API-020 | Receipt data is accurate |
| API-021 | Reports are tenant scoped |
| API-022 | Subscription feature limits are enforced |
| API-023 | Realtime channels enforce authorization |
| API-024 | API errors follow standard response conventions |

---

# 39. IMPLEMENTATION SEQUENCE

Recommended development order:

1. API foundation and versioning.
2. Authentication.
3. Tenant context middleware.
4. Branch context and access policies.
5. Tenant and branch APIs.
6. Staff and permission APIs.
7. Menu categories and items.
8. Modifier management.
9. Table management.
10. QR code management.
11. Public QR menu.
12. Public order submission.
13. Order management.
14. POS APIs.
15. Kitchen APIs and realtime events.
16. Payment recording.
17. Refund management.
18. Receipt generation.
19. Cashier shifts.
20. Reporting.
21. Subscription management.
22. Audit logs and notifications.
23. Security testing.
24. API documentation and pilot deployment.

---

# 40. OPEN TECHNICAL DECISIONS

The following decisions must be confirmed during implementation:

1. Final authentication strategy for browser and mobile clients.
2. Whether all public APIs share one API host or use a dedicated public hostname.
3. Exact public identifier format.
4. Exact order numbering strategy.
5. Tax and service-charge configuration model.
6. Refund approval workflow.
7. Payment provider selection and commercial integration access.
8. Receipt numbering policy.
9. Tenant timezone and currency configuration.
10. API throttling thresholds.
11. Data retention and privacy requirements.
12. OpenAPI specification publication and access policy.

These decisions must be documented and must not silently change the architecture.

---

# 41. RELATIONSHIP TO OTHER DOCUMENTS

| Document | Relationship |
|---|---|
| SS-SRS-001 | Defines functional and non-functional requirements |
| SS-SATD-002 | Defines architecture and technical design |
| SS-DDD-003 | Defines database schema and relationships |
| SS-API-004 | Defines API contracts and integration behaviour |

All implementation work must maintain consistency across these documents.

If an API requirement conflicts with the approved database or architecture design, the conflict must be resolved and documented before implementation.

---

# 42. FINAL IMPLEMENTATION GUIDELINES

The TamuTap API must prioritize:

1. Tenant isolation.
2. Data integrity.
3. Financial accuracy.
4. Security.
5. Reliable order processing.
6. Reliable payment recording.
7. Realtime communication.
8. Maintainability.
9. Performance.
10. Future mobile integration.

Developers must not bypass application services, authorization policies or validation rules for convenience.

All important business operations must be auditable.

The API must remain the authoritative interface for business operations, whether requests originate from the POS, public QR menu, administration dashboard or future mobile applications.

**END OF DOCUMENT — SS-API-004**
