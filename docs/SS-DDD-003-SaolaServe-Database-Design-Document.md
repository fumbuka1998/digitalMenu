# TamuTap
## Database Design Document (DDD)

| Document field | Value |
|---|---|
| Document title | Database Design Document |
| Document ID | **SS-DDD-003** |
| Product | TamuTap |
| Version | 1.0 |
| Status | Development / Technical Baseline |
| Related documents | SS-SRS-001 — Software Requirements Specification; SS-SATD-002 — System Architecture & Technical Design |
| Database engine | MySQL 8.0+ (InnoDB) |
| Application framework | Laravel |
| Initial architecture | Shared database, shared schema, multi-tenant SaaS |
| Default currency | TZS |
| Prepared for | TamuTap development |

---

# 1. Document purpose

This document defines the logical and physical database design for TamuTap. It translates the requirements and architecture in SS-SRS-001 and SS-SATD-002 into an implementation-oriented MySQL schema.

It describes:

- Database conventions and design principles.
- Tenant, restaurant and branch ownership.
- Users, memberships, roles and permissions.
- Menu, categories, products, modifiers and availability.
- Dining tables, QR tokens and table sessions.
- Orders, order items, status history and kitchen tickets.
- Payments, refunds, cashier shifts and cash movements.
- Receipts, subscriptions, plans and feature limits.
- Notifications, audit logs, idempotency and integration records.
- Entity relationship diagrams.
- Indexes, constraints, migration order and Laravel relationships.
- Seed data, data integrity and testing requirements.

The document is the baseline for Laravel migrations and Eloquent models. Implementation may refine names or optional fields, but changes to tenant ownership, financial integrity, relationships or lifecycle rules must be documented and reviewed.

# 2. Scope and design assumptions

## 2.1 In scope

The schema supports the MVP modules:

1. Platform administration.
2. Tenant onboarding and settings.
3. Restaurants and branches.
4. Users, memberships, branch assignments, roles and permissions.
5. Menu categories, products, images, modifiers and branch availability.
6. Tables, QR tokens and table sessions.
7. Customer QR ordering.
8. Orders, order items, status history and kitchen tickets.
9. Payments, refunds, cashier shifts and cash movements.
10. Receipts and receipt numbering.
11. Subscription plans, features, subscriptions and subscription transactions.
12. Notifications and audit logs.
13. Idempotency and webhook/integration event processing.

## 2.2 Deferred modules

These are not included in the core MVP schema unless separately approved:

- Full stock ledger and inventory.
- Ingredients and recipe costing.
- Suppliers and purchase orders.
- Delivery dispatch and driver tracking.
- Reservations and booking deposits.
- Loyalty points and customer CRM.
- Advanced accounting/general ledger.
- Native mobile-device registration and push-notification tokens.
- TRA EFD/VFD fiscal integration tables.
- Advanced analytics warehouse.

Do not add speculative tables for every future feature to the MVP migration set. Keep extension points where useful, but build future modules when their requirements are approved.

## 2.3 Multi-tenancy assumption

TamuTap initially uses a **shared database and shared schema**. Tenant-owned data is separated using `tenant_id` and, where relevant, `branch_id`.

The tenant is the customer business account on the SaaS platform. A tenant may own one or more restaurants; a restaurant may have one or more branches.

## 2.4 Source-of-truth boundaries

- MySQL is authoritative for orders, order items, payments, refunds, subscriptions and audit records.
- Browser state, cached values and WebSocket messages are not authoritative.
- Financial transaction snapshots must remain reproducible after menu prices or settings change.
- Provider callback payloads are evidence for integration processing, not a replacement for internal payment records.
- Standard TamuTap receipts are not TRA fiscal receipts.

# 3. Database technology and conventions

## 3.1 Engine and charset

Recommended database defaults:

```sql
ENGINE=InnoDB
DEFAULT CHARACTER SET=utf8mb4
COLLATE=utf8mb4_unicode_ci
```

Use a supported MySQL 8 release. Verify collation availability and behavior on the actual managed database/server version.

## 3.2 Naming conventions

- Table names: plural `snake_case`, e.g. `order_items`.
- Column names: `snake_case`, e.g. `payment_status`.
- Primary key: `id`.
- Foreign key: `<referenced_table_singular>_id`, e.g. `tenant_id`.
- Boolean columns: `is_active`, `is_default`, `is_public`.
- Timestamp columns: `created_at`, `updated_at`; add domain timestamps where needed.
- Soft deletion: `deleted_at` only where recovery is meaningful.
- Enumerated state: use application enums backed by `VARCHAR`, unless a database constraint is intentionally used.
- Public references: UUID/ULID string columns; never expose sequential internal IDs as public identifiers.

## 3.3 Recommended column types

| Data | Recommended type | Notes |
|---|---|---|
| Internal primary key | `BIGINT UNSIGNED` | Laravel `id()` |
| Foreign key | `BIGINT UNSIGNED` | Match referenced type |
| Public identifier | `CHAR(26)` or `CHAR(36)` | ULID or UUID; choose one consistently |
| Money | `DECIMAL(15,2)` | Never use FLOAT or DOUBLE |
| Quantity | `DECIMAL(12,3)` | Supports fractional quantities if later needed |
| Percentage | `DECIMAL(7,4)` | Define percentage semantics centrally |
| Currency | `CHAR(3)` | ISO 4217 code, e.g. TZS |
| Short name | `VARCHAR(150)` | Adjust to actual UI constraints |
| Long description | `TEXT` | Avoid unbounded fields without reason |
| State/status | `VARCHAR(30)` | Validate in application and optionally CHECK constraints |
| Metadata | `JSON` | Only for genuinely flexible data |
| Date/time | `DATETIME(6)` or Laravel timestamps | Store consistently in UTC |
| IP address | `VARCHAR(45)` | IPv4 and IPv6 |
| Hash | `CHAR(64)` / suitable binary | SHA-256 hex if hex encoded |

Money precision, quantity precision, tax rounding and currency minor units must be defined consistently in the application. Do not assume every currency uses two decimal places.

## 3.4 Standard columns

Common columns for tenant-owned mutable entities:

```text
id                  BIGINT UNSIGNED PRIMARY KEY
public_id           CHAR(26) NULL/UNIQUE where public reference is required
tenant_id           BIGINT UNSIGNED NOT NULL
created_at          TIMESTAMP NULL
updated_at          TIMESTAMP NULL
deleted_at          TIMESTAMP NULL only when soft deletes are justified
```

Add `branch_id` to branch-owned records. Do not add a nullable `tenant_id` to a tenant-owned table merely to make platform queries convenient. Platform-level records such as global subscription plans may not have a tenant.

## 3.5 Foreign key and deletion policy

- Use foreign keys for relational integrity.
- Prefer `RESTRICT`/`NO ACTION` for financial and historical records.
- Use `CASCADE` only for dependent configuration records that are safe to remove together.
- Avoid cascading deletion from tenants to orders, payments, refunds or audit history.
- Prefer deactivation/archival over deletion for tenants, users, menu items and payment methods referenced by history.
- Use soft deletion for recoverable configuration only; do not rely on soft deletion as a substitute for financial retention rules.

## 3.6 Tenant isolation rule

For every tenant-owned record, application queries must include the resolved tenant scope. Where a record belongs to a branch, validate both `tenant_id` and `branch_id`.

For critical child relationships, use composite unique keys and composite foreign keys where supported and practical, so a child cannot reference a parent belonging to a different tenant.

Example principle:

```sql
UNIQUE KEY uq_orders_tenant_id_id (tenant_id, id)
```

A child can then reference `(tenant_id, order_id)` to enforce same-tenant ownership at the database layer. Laravel migration support for composite foreign keys should be checked; raw SQL may be required for selected constraints.

# 4. Conceptual data model

## 4.1 Core hierarchy

```mermaid
erDiagram
    TENANTS ||--o{ RESTAURANTS : owns
    RESTAURANTS ||--o{ BRANCHES : contains
    TENANTS ||--o{ TENANT_MEMBERSHIPS : has
    USERS ||--o{ TENANT_MEMBERSHIPS : joins
    TENANT_MEMBERSHIPS ||--o{ MEMBERSHIP_BRANCHES : assigned
    BRANCHES ||--o{ MEMBERSHIP_BRANCHES : receives

    TENANTS ||--o{ MENU_CATEGORIES : owns
    TENANTS ||--o{ MENU_ITEMS : owns
    MENU_CATEGORIES ||--o{ MENU_ITEMS : groups
    MENU_ITEMS ||--o{ MENU_ITEM_MODIFIER_GROUPS : offers
    MODIFIER_GROUPS ||--o{ MENU_ITEM_MODIFIER_GROUPS : assigned
    MODIFIER_GROUPS ||--o{ MODIFIER_OPTIONS : contains

    BRANCHES ||--o{ DINING_TABLES : contains
    DINING_TABLES ||--o{ QR_TOKENS : identified_by
    BRANCHES ||--o{ TABLE_SESSIONS : has
    DINING_TABLES ||--o{ TABLE_SESSIONS : hosts

    BRANCHES ||--o{ ORDERS : receives
    ORDERS ||--|{ ORDER_ITEMS : contains
    ORDER_ITEMS ||--o{ ORDER_ITEM_MODIFIERS : selected
    ORDERS ||--o{ PAYMENTS : paid_by
    PAYMENTS ||--o{ REFUNDS : refunded_by
    ORDERS ||--o{ ORDER_STATUS_HISTORIES : tracks
    ORDERS ||--o{ KITCHEN_TICKETS : creates
```

## 4.2 Tenant and access model

```mermaid
erDiagram
    TENANTS ||--o{ RESTAURANTS : owns
    RESTAURANTS ||--o{ BRANCHES : has
    USERS ||--o{ TENANT_MEMBERSHIPS : has
    TENANTS ||--o{ TENANT_MEMBERSHIPS : has
    TENANT_MEMBERSHIPS ||--o{ MEMBERSHIP_ROLES : assigned
    ROLES ||--o{ MEMBERSHIP_ROLES : grants
    ROLES ||--o{ ROLE_PERMISSIONS : contains
    PERMISSIONS ||--o{ ROLE_PERMISSIONS : included
    TENANT_MEMBERSHIPS ||--o{ MEMBERSHIP_BRANCHES : scoped
    BRANCHES ||--o{ MEMBERSHIP_BRANCHES : assigned
```

## 4.3 Order and payment model

```mermaid
erDiagram
    BRANCHES ||--o{ ORDERS : receives
    TABLE_SESSIONS o|--o{ ORDERS : groups
    DINING_TABLES o|--o{ ORDERS : assigned
    ORDERS ||--|{ ORDER_ITEMS : contains
    MENU_ITEMS o|--o{ ORDER_ITEMS : source
    ORDER_ITEMS ||--o{ ORDER_ITEM_MODIFIERS : has
    MODIFIER_OPTIONS o|--o{ ORDER_ITEM_MODIFIERS : selected
    ORDERS ||--o{ PAYMENTS : receives
    PAYMENTS ||--o{ REFUNDS : may_have
    ORDERS ||--o{ RECEIPTS : produces
    ORDERS ||--o{ ORDER_STATUS_HISTORIES : records
    ORDERS ||--o{ KITCHEN_TICKETS : sends
    KITCHEN_TICKETS ||--o{ KITCHEN_TICKET_ITEMS : includes
```

# 5. Table catalogue

## 5.1 Platform, tenant and restaurant tables

### 5.1.1 `users`

Stores human user accounts used by platform staff and tenant staff.

| Column | Type | Null | Description |
|---|---|---:|---|
| id | BIGINT UNSIGNED | No | Primary key |
| public_id | CHAR(26) | No | Public ULID |
| name | VARCHAR(150) | No | Full display name |
| email | VARCHAR(190) | Yes | Login email; unique when provided |
| phone | VARCHAR(30) | Yes | Phone in normalized international format |
| password | VARCHAR(255) | No | Laravel password hash |
| email_verified_at | TIMESTAMP | Yes | Email verification |
| phone_verified_at | TIMESTAMP | Yes | Phone verification |
| status | VARCHAR(20) | No | `active`, `inactive`, `locked` |
| last_login_at | TIMESTAMP | Yes | Last successful login |
| remember_token | VARCHAR(100) | Yes | Laravel remember token |
| created_at / updated_at | TIMESTAMP | Yes | Laravel timestamps |

Constraints/indexes:
- Primary key `id`.
- Unique `public_id`.
- Unique normalized `email` where email is required; if nullable, confirm MySQL nullable-unique behavior.
- Index `phone`.
- Index `(status, last_login_at)` where operationally useful.

Security:
- Never store plaintext passwords.
- Do not expose password or remember token through API resources.
- Account status and tenant membership status are separate concepts.

### 5.1.2 `tenants`

Represents a TamuTap customer business account.

| Column | Type | Null | Description |
|---|---|---:|---|
| id | BIGINT UNSIGNED | No | Primary key |
| public_id | CHAR(26) | No | Public identifier |
| name | VARCHAR(180) | No | Business/account name |
| slug | VARCHAR(120) | No | Unique URL-safe identifier |
| legal_name | VARCHAR(200) | Yes | Registered legal name |
| business_type | VARCHAR(50) | Yes | Cafe, restaurant, bar, hotel restaurant, etc. |
| email | VARCHAR(190) | Yes | Business email |
| phone | VARCHAR(30) | Yes | Business phone |
| country_code | CHAR(2) | No | Default `TZ` |
| default_currency | CHAR(3) | No | Default `TZS` |
| timezone | VARCHAR(64) | No | Default `Africa/Dar_es_Salaam` |
| status | VARCHAR(30) | No | Tenant lifecycle state |
| onboarding_completed_at | TIMESTAMP | Yes | Onboarding completion |
| suspended_at | TIMESTAMP | Yes | Suspension time |
| suspension_reason | VARCHAR(500) | Yes | Reason |
| created_at / updated_at | TIMESTAMP | Yes | Timestamps |
| deleted_at | TIMESTAMP | Yes | Optional archival soft delete |

Constraints/indexes:
- Unique `public_id`.
- Unique `slug`.
- Index `(status, created_at)`.

Tenant status values: `pending`, `trial`, `active`, `past_due`, `suspended`, `cancelled`, `archived`.

### 5.1.3 `restaurants`

Represents a restaurant brand/business unit owned by a tenant.

| Column | Type | Null | Description |
|---|---|---:|---|
| id | BIGINT UNSIGNED | No | Primary key |
| public_id | CHAR(26) | No | Public identifier |
| tenant_id | BIGINT UNSIGNED | No | Owning tenant |
| name | VARCHAR(180) | No | Restaurant name |
| slug | VARCHAR(120) | No | Tenant-scoped slug |
| description | TEXT | Yes | Public description |
| logo_path | VARCHAR(500) | Yes | Storage path |
| email | VARCHAR(190) | Yes | Contact email |
| phone | VARCHAR(30) | Yes | Contact phone |
| website | VARCHAR(255) | Yes | Website |
| is_active | BOOLEAN | No | Availability |
| created_at / updated_at | TIMESTAMP | Yes | Timestamps |
| deleted_at | TIMESTAMP | Yes | Optional soft delete |

Constraints/indexes:
- Unique `(tenant_id, slug)`.
- Unique `(tenant_id, id)` for composite tenant references.
- Index `(tenant_id, is_active)`.

### 5.1.4 `branches`

Physical restaurant locations where orders are processed.

| Column | Type | Null | Description |
|---|---|---:|---|
| id | BIGINT UNSIGNED | No | Primary key |
| public_id | CHAR(26) | No | Public identifier |
| tenant_id | BIGINT UNSIGNED | No | Tenant owner |
| restaurant_id | BIGINT UNSIGNED | No | Parent restaurant |
| name | VARCHAR(180) | No | Branch name |
| code | VARCHAR(30) | No | Human-readable branch code |
| slug | VARCHAR(120) | No | Branch URL slug |
| address_line | VARCHAR(255) | Yes | Street/address |
| city | VARCHAR(100) | Yes | City |
| region | VARCHAR(100) | Yes | Region |
| country_code | CHAR(2) | No | Default `TZ` |
| phone | VARCHAR(30) | Yes | Branch phone |
| email | VARCHAR(190) | Yes | Branch email |
| timezone | VARCHAR(64) | No | Default inherited from tenant |
| currency | CHAR(3) | No | Default `TZS` |
| settings | JSON | Yes | Non-sensitive branch settings |
| is_active | BOOLEAN | No | Branch active flag |
| created_at / updated_at | TIMESTAMP | Yes | Timestamps |
| deleted_at | TIMESTAMP | Yes | Optional soft delete |

Constraints/indexes:
- Unique `(tenant_id, restaurant_id, code)`.
- Unique `(tenant_id, slug)`.
- Unique `(tenant_id, id)`.
- FK `(tenant_id, restaurant_id)` to restaurants where composite FK is implemented.
- Index `(tenant_id, is_active)`.

### 5.1.5 `tenant_settings`

Stores tenant-level settings that need a stable, typed structure.

| Column | Type | Null | Description |
|---|---|---:|---|
| id | BIGINT UNSIGNED | No | Primary key |
| tenant_id | BIGINT UNSIGNED | No | Tenant |
| setting_key | VARCHAR(100) | No | Setting identifier |
| setting_value | JSON | Yes | Setting value |
| updated_by | BIGINT UNSIGNED | Yes | User who last changed it |
| created_at / updated_at | TIMESTAMP | Yes | Timestamps |

Constraints:
- Unique `(tenant_id, setting_key)`.
- Do not store passwords, API secrets or payment credentials as plain JSON settings. Use encrypted secret storage/configuration.

### 5.1.6 `branch_settings`

Same pattern as `tenant_settings`, with `branch_id` and `tenant_id`.

Constraints:
- Unique `(tenant_id, branch_id, setting_key)`.
- Ensure branch belongs to tenant.

# 6. User membership and authorization tables

## 6.1 `tenant_memberships`

Connects a global user account to a tenant.

| Column | Type | Null | Description |
|---|---|---:|---|
| id | BIGINT UNSIGNED | No | Primary key |
| public_id | CHAR(26) | No | Public identifier |
| tenant_id | BIGINT UNSIGNED | No | Tenant |
| user_id | BIGINT UNSIGNED | No | User |
| display_name | VARCHAR(150) | Yes | Tenant-specific display name |
| status | VARCHAR(20) | No | `invited`, `active`, `suspended`, `removed` |
| invited_by | BIGINT UNSIGNED | Yes | Inviting user |
| invited_at | TIMESTAMP | Yes | Invitation time |
| joined_at | TIMESTAMP | Yes | Acceptance time |
| created_at / updated_at | TIMESTAMP | Yes | Timestamps |

Constraints/indexes:
- Unique `(tenant_id, user_id)`.
- Unique `(tenant_id, id)`.
- Index `(user_id, status)`.
- Index `(tenant_id, status)`.

## 6.2 `membership_branches`

Controls which branches a membership can access.

| Column | Type | Null | Description |
|---|---|---:|---|
| id | BIGINT UNSIGNED | No | Primary key |
| tenant_id | BIGINT UNSIGNED | No | Tenant |
| membership_id | BIGINT UNSIGNED | No | Tenant membership |
| branch_id | BIGINT UNSIGNED | No | Assigned branch |
| created_at | TIMESTAMP | Yes | Assignment time |

Constraints:
- Unique `(membership_id, branch_id)`.
- Index `(tenant_id, branch_id)`.
- Validate membership and branch belong to the same tenant.

A tenant owner or tenant-wide administrator may have an explicit all-branches scope. Do not interpret an empty assignment list ambiguously; define whether it means no branches or all branches in application logic and tests.

## 6.3 `roles`

Stores platform-defined or tenant-defined roles.

| Column | Type | Null | Description |
|---|---|---:|---|
| id | BIGINT UNSIGNED | No | Primary key |
| tenant_id | BIGINT UNSIGNED | Yes | Null for platform/system roles |
| name | VARCHAR(100) | No | Role name |
| slug | VARCHAR(100) | No | Stable role key |
| description | VARCHAR(255) | Yes | Purpose |
| guard_name | VARCHAR(50) | No | Usually `web` |
| is_system | BOOLEAN | No | Protected system role |
| created_at / updated_at | TIMESTAMP | Yes | Timestamps |

Constraints:
- Unique `(tenant_id, slug)` with an implementation strategy that handles nullable tenant IDs safely.
- Index `tenant_id`.
- Prevent tenants from modifying protected platform roles.

## 6.4 `permissions`

Global permission catalogue.

| Column | Type | Null | Description |
|---|---|---:|---|
| id | BIGINT UNSIGNED | No | Primary key |
| name | VARCHAR(120) | No | Permission key, e.g. `orders.view` |
| description | VARCHAR(255) | Yes | Description |
| guard_name | VARCHAR(50) | No | Usually `web` |
| module | VARCHAR(60) | Yes | Module name |
| created_at / updated_at | TIMESTAMP | Yes | Timestamps |

Constraints:
- Unique `(name, guard_name)`.

## 6.5 `role_permissions`

| Column | Type | Null | Description |
|---|---|---:|---|
| id | BIGINT UNSIGNED | No | Primary key |
| role_id | BIGINT UNSIGNED | No | Role |
| permission_id | BIGINT UNSIGNED | No | Permission |
| created_at | TIMESTAMP | Yes | Timestamp |

Constraints:
- Unique `(role_id, permission_id)`.
- FK to roles and permissions.

## 6.6 `membership_roles`

Assigns one or more roles to a tenant membership.

| Column | Type | Null | Description |
|---|---|---:|---|
| id | BIGINT UNSIGNED | No | Primary key |
| tenant_id | BIGINT UNSIGNED | No | Tenant |
| membership_id | BIGINT UNSIGNED | No | Membership |
| role_id | BIGINT UNSIGNED | No | Role |
| created_at | TIMESTAMP | Yes | Assignment time |

Constraints:
- Unique `(membership_id, role_id)`.
- Validate tenant-owned role belongs to the same tenant; system roles may be shared.

> Implementation note: If using a permissions package, align the table names and polymorphic model configuration with that package rather than creating duplicate authorization systems. The conceptual requirements above still apply.

# 7. Menu tables

## 7.1 `menu_categories`

| Column | Type | Null | Description |
|---|---|---:|---|
| id | BIGINT UNSIGNED | No | Primary key |
| public_id | CHAR(26) | No | Public identifier |
| tenant_id | BIGINT UNSIGNED | No | Tenant |
| restaurant_id | BIGINT UNSIGNED | Yes | Optional restaurant scope |
| name | VARCHAR(120) | No | Category name |
| slug | VARCHAR(140) | No | URL slug |
| description | TEXT | Yes | Description |
| image_path | VARCHAR(500) | Yes | Image storage path |
| sort_order | INT | No | Display order |
| is_active | BOOLEAN | No | Active flag |
| created_at / updated_at | TIMESTAMP | Yes | Timestamps |
| deleted_at | TIMESTAMP | Yes | Optional soft delete |

Constraints/indexes:
- Unique `(tenant_id, slug)` or scope by restaurant if categories are restaurant-specific.
- Index `(tenant_id, is_active, sort_order)`.

## 7.2 `menu_items`

| Column | Type | Null | Description |
|---|---|---:|---|
| id | BIGINT UNSIGNED | No | Primary key |
| public_id | CHAR(26) | No | Public identifier |
| tenant_id | BIGINT UNSIGNED | No | Tenant |
| restaurant_id | BIGINT UNSIGNED | Yes | Optional restaurant scope |
| category_id | BIGINT UNSIGNED | No | Category |
| sku | VARCHAR(80) | Yes | Internal SKU |
| name | VARCHAR(180) | No | Product name |
| slug | VARCHAR(180) | No | Public slug |
| description | TEXT | Yes | Description |
| image_path | VARCHAR(500) | Yes | Main image |
| base_price | DECIMAL(15,2) | No | Default selling price |
| currency | CHAR(3) | No | Usually TZS |
| preparation_time_minutes | SMALLINT UNSIGNED | Yes | Preparation estimate |
| is_available | BOOLEAN | No | Global product availability |
| is_active | BOOLEAN | No | Active flag |
| sort_order | INT | No | Display order |
| created_at / updated_at | TIMESTAMP | Yes | Timestamps |
| deleted_at | TIMESTAMP | Yes | Optional soft delete |

Constraints/indexes:
- Unique `public_id`.
- Unique `(tenant_id, sku)` where SKU is supplied, using an appropriate nullable unique strategy.
- Unique `(tenant_id, slug)` or scoped slug strategy.
- Index `(tenant_id, category_id, is_active)`.
- Index `(tenant_id, is_available)`.

Do not hard-delete products that appear on historical order items. Deactivate them instead.

## 7.3 `menu_item_images`

Optional multiple-image support.

| Column | Type | Null | Description |
|---|---|---:|---|
| id | BIGINT UNSIGNED | No | Primary key |
| tenant_id | BIGINT UNSIGNED | No | Tenant |
| menu_item_id | BIGINT UNSIGNED | No | Product |
| file_path | VARCHAR(500) | No | Storage path |
| alt_text | VARCHAR(180) | Yes | Accessibility text |
| sort_order | INT | No | Display order |
| is_primary | BOOLEAN | No | Primary image |
| created_at / updated_at | TIMESTAMP | Yes | Timestamps |

Constraints:
- Index `(tenant_id, menu_item_id)`.
- Enforce at most one primary image per item in application logic or a database-supported strategy.

## 7.4 `branch_menu_availability`

Stores branch-specific availability and optional price override.

| Column | Type | Null | Description |
|---|---|---:|---|
| id | BIGINT UNSIGNED | No | Primary key |
| tenant_id | BIGINT UNSIGNED | No | Tenant |
| branch_id | BIGINT UNSIGNED | No | Branch |
| menu_item_id | BIGINT UNSIGNED | No | Menu item |
| is_available | BOOLEAN | No | Branch availability |
| price_override | DECIMAL(15,2) | Yes | Optional branch price |
| available_from | TIME | Yes | Optional daily start time |
| available_until | TIME | Yes | Optional daily end time |
| created_at / updated_at | TIMESTAMP | Yes | Timestamps |

Constraints:
- Unique `(branch_id, menu_item_id)`.
- Index `(tenant_id, branch_id, is_available)`.
- Validate both branch and item belong to the same tenant.

## 7.5 `modifier_groups`

Defines choices such as size, toppings or cooking preference.

| Column | Type | Null | Description |
|---|---|---:|---|
| id | BIGINT UNSIGNED | No | Primary key |
| public_id | CHAR(26) | No | Public identifier |
| tenant_id | BIGINT UNSIGNED | No | Tenant |
| name | VARCHAR(120) | No | Group name |
| selection_type | VARCHAR(20) | No | `single` or `multiple` |
| min_select | SMALLINT UNSIGNED | No | Minimum choices |
| max_select | SMALLINT UNSIGNED | No | Maximum choices |
| is_required | BOOLEAN | No | Required selection |
| is_active | BOOLEAN | No | Active |
| created_at / updated_at | TIMESTAMP | Yes | Timestamps |

Constraints:
- Check `min_select <= max_select`.
- Index `(tenant_id, is_active)`.

## 7.6 `modifier_options`

| Column | Type | Null | Description |
|---|---|---:|---|
| id | BIGINT UNSIGNED | No | Primary key |
| tenant_id | BIGINT UNSIGNED | No | Tenant |
| modifier_group_id | BIGINT UNSIGNED | No | Parent group |
| name | VARCHAR(120) | No | Option name |
| price_adjustment | DECIMAL(15,2) | No | Additional amount; may be zero |
| is_available | BOOLEAN | No | Availability |
| sort_order | INT | No | Display order |
| created_at / updated_at | TIMESTAMP | Yes | Timestamps |

Constraints:
- Index `(tenant_id, modifier_group_id, is_available)`.

## 7.7 `menu_item_modifier_groups`

Pivot table assigning modifier groups to menu items.

| Column | Type | Null | Description |
|---|---|---:|---|
| id | BIGINT UNSIGNED | No | Primary key |
| tenant_id | BIGINT UNSIGNED | No | Tenant |
| menu_item_id | BIGINT UNSIGNED | No | Product |
| modifier_group_id | BIGINT UNSIGNED | No | Modifier group |
| sort_order | INT | No | Display order |
| created_at / updated_at | TIMESTAMP | Yes | Timestamps |

Constraints:
- Unique `(menu_item_id, modifier_group_id)`.
- Validate both records belong to same tenant.

# 8. Tables, QR tokens and table sessions

## 8.1 `dining_tables`

| Column | Type | Null | Description |
|---|---|---:|---|
| id | BIGINT UNSIGNED | No | Primary key |
| public_id | CHAR(26) | No | Public identifier |
| tenant_id | BIGINT UNSIGNED | No | Tenant |
| branch_id | BIGINT UNSIGNED | No | Branch |
| table_number | VARCHAR(30) | No | Visible table label |
| name | VARCHAR(100) | Yes | Optional friendly name |
| capacity | SMALLINT UNSIGNED | Yes | Seating capacity |
| area | VARCHAR(100) | Yes | Indoor, terrace, etc. |
| status | VARCHAR(20) | No | `available`, `occupied`, `reserved`, `disabled` |
| is_active | BOOLEAN | No | Active flag |
| sort_order | INT | No | Display order |
| created_at / updated_at | TIMESTAMP | Yes | Timestamps |
| deleted_at | TIMESTAMP | Yes | Optional soft delete |

Constraints:
- Unique `(branch_id, table_number)`.
- Index `(tenant_id, branch_id, status)`.

## 8.2 `qr_tokens`

Stores secure QR token references. Store a hash of the random token where practical; the raw token is only returned when generating the QR code and should not be recoverable from the database.

| Column | Type | Null | Description |
|---|---|---:|---|
| id | BIGINT UNSIGNED | No | Primary key |
| public_id | CHAR(26) | No | Internal public reference |
| tenant_id | BIGINT UNSIGNED | No | Tenant |
| branch_id | BIGINT UNSIGNED | No | Branch |
| dining_table_id | BIGINT UNSIGNED | Yes | Table; null for branch-wide QR |
| token_hash | CHAR(64) | No | SHA-256 hash of random token |
| token_type | VARCHAR(30) | No | `table`, `branch`, etc. |
| status | VARCHAR(20) | No | `active`, `revoked`, `expired` |
| expires_at | TIMESTAMP | Yes | Optional expiry |
| revoked_at | TIMESTAMP | Yes | Revocation time |
| created_by | BIGINT UNSIGNED | Yes | Creator |
| created_at / updated_at | TIMESTAMP | Yes | Timestamps |

Constraints/indexes:
- Unique `token_hash`.
- Index `(tenant_id, branch_id, status)`.
- Index `(dining_table_id, status)`.
- Validate table/branch/tenant ownership.
- Never use sequential IDs or weak random values as QR tokens.

## 8.3 `table_sessions`

Represents a dining session at a table, independent of individual orders.

| Column | Type | Null | Description |
|---|---|---:|---|
| id | BIGINT UNSIGNED | No | Primary key |
| public_id | CHAR(26) | No | Public identifier |
| tenant_id | BIGINT UNSIGNED | No | Tenant |
| branch_id | BIGINT UNSIGNED | No | Branch |
| dining_table_id | BIGINT UNSIGNED | No | Table |
| session_number | VARCHAR(40) | No | Human-readable session reference |
| status | VARCHAR(20) | No | `open`, `closing`, `closed`, `cancelled` |
| guest_count | SMALLINT UNSIGNED | Yes | Number of guests |
| opened_by | BIGINT UNSIGNED | Yes | Staff member |
| opened_at | TIMESTAMP | No | Start |
| closed_by | BIGINT UNSIGNED | Yes | Staff member |
| closed_at | TIMESTAMP | Yes | End |
| notes | VARCHAR(500) | Yes | Notes |
| created_at / updated_at | TIMESTAMP | Yes | Timestamps |

Constraints:
- Index `(tenant_id, branch_id, status)`.
- Index `(dining_table_id, status)`.
- Enforce at most one open session per table in application logic and, where practical, a generated-column/unique-index strategy.

# 9. Orders and order items

## 9.1 `orders`

Central transactional order record.

| Column | Type | Null | Description |
|---|---|---:|---|
| id | BIGINT UNSIGNED | No | Primary key |
| public_id | CHAR(26) | No | Public identifier |
| tenant_id | BIGINT UNSIGNED | No | Tenant |
| branch_id | BIGINT UNSIGNED | No | Branch |
| restaurant_id | BIGINT UNSIGNED | Yes | Restaurant context |
| table_session_id | BIGINT UNSIGNED | Yes | Related table session |
| dining_table_id | BIGINT UNSIGNED | Yes | Table, if dine-in |
| order_number | VARCHAR(40) | No | Branch-readable order number |
| order_type | VARCHAR(20) | No | `dine_in`, `takeaway`, `counter` |
| source | VARCHAR(20) | No | `qr`, `pos`, `waiter`, `api` |
| status | VARCHAR(30) | No | Order lifecycle state |
| payment_status | VARCHAR(30) | No | Independent payment state |
| customer_name | VARCHAR(150) | Yes | Optional name snapshot |
| customer_phone | VARCHAR(30) | Yes | Optional phone snapshot |
| customer_note | VARCHAR(500) | Yes | Customer note |
| subtotal | DECIMAL(15,2) | No | Items before adjustments |
| discount_total | DECIMAL(15,2) | No | Discount amount |
| tax_total | DECIMAL(15,2) | No | Tax amount |
| service_charge_total | DECIMAL(15,2) | No | Service charge |
| delivery_fee | DECIMAL(15,2) | No | Default zero; future use |
| grand_total | DECIMAL(15,2) | No | Final payable total |
| amount_paid | DECIMAL(15,2) | No | Payment aggregate |
| amount_refunded | DECIMAL(15,2) | No | Refund aggregate |
| balance_due | DECIMAL(15,2) | No | Outstanding amount |
| currency | CHAR(3) | No | Currency snapshot |
| placed_by_user_id | BIGINT UNSIGNED | Yes | Staff creator, if any |
| idempotency_key | VARCHAR(100) | Yes | Retry protection key |
| customer_tracking_hash | CHAR(64) | Yes | Optional public tracking token hash |
| confirmed_at | TIMESTAMP | Yes | Confirmation time |
| completed_at | TIMESTAMP | Yes | Completion time |
| cancelled_at | TIMESTAMP | Yes | Cancellation time |
| cancellation_reason | VARCHAR(500) | Yes | Reason |
| metadata | JSON | Yes | Non-authoritative supplemental metadata |
| created_at / updated_at | TIMESTAMP | Yes | Timestamps |

Constraints/indexes:
- Unique `public_id`.
- Unique `(tenant_id, branch_id, order_number)`.
- Unique `(tenant_id, idempotency_key)` where idempotency key is supplied; account for nullable keys.
- Index `(tenant_id, branch_id, created_at)`.
- Index `(tenant_id, branch_id, status, created_at)`.
- Index `(tenant_id, payment_status, created_at)`.
- Index `(tenant_id, table_session_id)`.
- Index `(tenant_id, dining_table_id, created_at)`.
- Validate all related tenant/branch/session/table/user relationships.

Financial rule:
- Totals are calculated on the server.
- `amount_paid`, `amount_refunded` and `balance_due` are derived from payment/refund records and updated transactionally. Reconciliation jobs should detect drift.
- Historical order totals must not change because a menu price changes later.

## 9.2 `order_items`

Stores immutable-at-sale snapshots of each ordered item. Operational status may change, but sold name/price/selected options must remain historically accurate.

| Column | Type | Null | Description |
|---|---|---:|---|
| id | BIGINT UNSIGNED | No | Primary key |
| public_id | CHAR(26) | No | Public identifier |
| tenant_id | BIGINT UNSIGNED | No | Tenant |
| order_id | BIGINT UNSIGNED | No | Parent order |
| menu_item_id | BIGINT UNSIGNED | Yes | Source menu item; nullable if later removed |
| item_name | VARCHAR(180) | No | Name snapshot |
| item_description | VARCHAR(500) | Yes | Optional description snapshot |
| sku_snapshot | VARCHAR(80) | Yes | SKU snapshot |
| quantity | DECIMAL(12,3) | No | Quantity |
| unit_price | DECIMAL(15,2) | No | Base unit price snapshot |
| modifier_total | DECIMAL(15,2) | No | Modifier price per unit or defined aggregate; document calculation convention |
| discount_total | DECIMAL(15,2) | No | Item discount |
| tax_total | DECIMAL(15,2) | No | Item tax |
| line_total | DECIMAL(15,2) | No | Final line total |
| currency | CHAR(3) | No | Currency snapshot |
| kitchen_status | VARCHAR(20) | No | `new`, `preparing`, `ready`, `served`, `cancelled` |
| special_instructions | VARCHAR(500) | Yes | Item note |
| sort_order | INT | No | Display order |
| created_at / updated_at | TIMESTAMP | Yes | Timestamps |

Indexes:
- `(tenant_id, order_id)`.
- `(menu_item_id)`.
- `(tenant_id, kitchen_status)` only if query patterns justify it.

## 9.3 `order_item_modifiers`

Stores the selected modifier snapshot for an order item.

| Column | Type | Null | Description |
|---|---|---:|---|
| id | BIGINT UNSIGNED | No | Primary key |
| tenant_id | BIGINT UNSIGNED | No | Tenant |
| order_item_id | BIGINT UNSIGNED | No | Order item |
| modifier_group_id | BIGINT UNSIGNED | Yes | Source group |
| modifier_option_id | BIGINT UNSIGNED | Yes | Source option |
| group_name | VARCHAR(120) | No | Group name snapshot |
| option_name | VARCHAR(120) | No | Option name snapshot |
| price_adjustment | DECIMAL(15,2) | No | Price snapshot |
| quantity | DECIMAL(12,3) | No | Modifier quantity if applicable |
| created_at | TIMESTAMP | Yes | Timestamp |

Do not depend on the current modifier option record to reproduce an old order.

## 9.4 `order_status_histories`

Append-only record of order state transitions.

| Column | Type | Null | Description |
|---|---|---:|---|
| id | BIGINT UNSIGNED | No | Primary key |
| tenant_id | BIGINT UNSIGNED | No | Tenant |
| branch_id | BIGINT UNSIGNED | No | Branch |
| order_id | BIGINT UNSIGNED | No | Order |
| from_status | VARCHAR(30) | Yes | Previous state |
| to_status | VARCHAR(30) | No | New state |
| changed_by_user_id | BIGINT UNSIGNED | Yes | Actor |
| change_source | VARCHAR(30) | No | `user`, `customer`, `system`, `integration` |
| reason | VARCHAR(500) | Yes | Reason |
| created_at | TIMESTAMP | No | Transition time |

Indexes:
- `(tenant_id, order_id, created_at)`.
- `(tenant_id, branch_id, created_at)`.

Do not update old history rows during normal operation.

## 9.5 `order_discounts`

Optional normalized record for order-level discounts.

| Column | Type | Null | Description |
|---|---|---:|---|
| id | BIGINT UNSIGNED | No | Primary key |
| tenant_id | BIGINT UNSIGNED | No | Tenant |
| order_id | BIGINT UNSIGNED | No | Order |
| discount_type | VARCHAR(20) | No | `fixed`, `percentage`, `promotion` |
| label | VARCHAR(120) | No | Display label |
| calculation_value | DECIMAL(15,4) | No | Fixed amount or percentage according to type |
| amount | DECIMAL(15,2) | No | Applied amount snapshot |
| reason | VARCHAR(500) | Yes | Reason |
| applied_by_user_id | BIGINT UNSIGNED | Yes | Staff actor |
| created_at | TIMESTAMP | Yes | Timestamp |

If item-level discounts are needed, add a separate `order_item_discounts` table or define a single consistent allocation model. Do not count the same discount in both item and order totals.

# 10. Kitchen tables

## 10.1 `kitchen_stations`

| Column | Type | Null | Description |
|---|---|---:|---|
| id | BIGINT UNSIGNED | No | Primary key |
| public_id | CHAR(26) | No | Public identifier |
| tenant_id | BIGINT UNSIGNED | No | Tenant |
| branch_id | BIGINT UNSIGNED | No | Branch |
| name | VARCHAR(100) | No | Station name |
| code | VARCHAR(40) | No | Station code |
| is_active | BOOLEAN | No | Active flag |
| sort_order | INT | No | Display order |
| created_at / updated_at | TIMESTAMP | Yes | Timestamps |

Constraints:
- Unique `(branch_id, code)`.

## 10.2 `kitchen_tickets`

A ticket is the kitchen work representation of an order or a station-specific portion of an order.

| Column | Type | Null | Description |
|---|---|---:|---|
| id | BIGINT UNSIGNED | No | Primary key |
| public_id | CHAR(26) | No | Public identifier |
| tenant_id | BIGINT UNSIGNED | No | Tenant |
| branch_id | BIGINT UNSIGNED | No | Branch |
| order_id | BIGINT UNSIGNED | No | Source order |
| kitchen_station_id | BIGINT UNSIGNED | Yes | Assigned station |
| ticket_number | VARCHAR(40) | No | Ticket reference |
| status | VARCHAR(20) | No | `new`, `accepted`, `preparing`, `ready`, `collected`, `cancelled` |
| priority | SMALLINT | No | Default zero |
| sent_at | TIMESTAMP | No | Sent to kitchen |
| accepted_at | TIMESTAMP | Yes | Accepted |
| ready_at | TIMESTAMP | Yes | Ready |
| collected_at | TIMESTAMP | Yes | Collected |
| created_at / updated_at | TIMESTAMP | Yes | Timestamps |

Constraints/indexes:
- Unique `(tenant_id, branch_id, ticket_number)`.
- Index `(tenant_id, branch_id, status, sent_at)`.
- Index `(tenant_id, order_id)`.

## 10.3 `kitchen_ticket_items`

| Column | Type | Null | Description |
|---|---|---:|---|
| id | BIGINT UNSIGNED | No | Primary key |
| tenant_id | BIGINT UNSIGNED | No | Tenant |
| kitchen_ticket_id | BIGINT UNSIGNED | No | Ticket |
| order_item_id | BIGINT UNSIGNED | No | Source order item |
| item_name | VARCHAR(180) | No | Name snapshot |
| quantity | DECIMAL(12,3) | No | Quantity |
| modifiers_snapshot | JSON | Yes | Snapshot for display |
| instructions | VARCHAR(500) | Yes | Kitchen instructions |
| status | VARCHAR(20) | No | Item kitchen status |
| started_at | TIMESTAMP | Yes | Preparation start |
| ready_at | TIMESTAMP | Yes | Ready time |
| created_at / updated_at | TIMESTAMP | Yes | Timestamps |

If modifier details are already normalized in `order_item_modifiers`, JSON here is a display snapshot, not the authoritative record.

# 11. Payments, refunds and cashier operations

## 11.1 `payment_methods`

Configurable payment methods available to a tenant or globally.

| Column | Type | Null | Description |
|---|---|---:|---|
| id | BIGINT UNSIGNED | No | Primary key |
| tenant_id | BIGINT UNSIGNED | Yes | Null for system defaults |
| code | VARCHAR(40) | No | `cash`, `mobile_money`, `bank`, `card` |
| name | VARCHAR(100) | No | Display name |
| provider_code | VARCHAR(60) | Yes | Provider identifier |
| requires_reference | BOOLEAN | No | Reference requirement |
| is_active | BOOLEAN | No | Enabled |
| sort_order | INT | No | Display order |
| created_at / updated_at | TIMESTAMP | Yes | Timestamps |

Use a stable payment method code. Do not create a new method record for every transaction.

## 11.2 `payments`

One order may have multiple payment records.

| Column | Type | Null | Description |
|---|---|---:|---|
| id | BIGINT UNSIGNED | No | Primary key |
| public_id | CHAR(26) | No | Public identifier |
| tenant_id | BIGINT UNSIGNED | No | Tenant |
| branch_id | BIGINT UNSIGNED | No | Branch |
| order_id | BIGINT UNSIGNED | No | Order |
| payment_method_id | BIGINT UNSIGNED | Yes | Configured method |
| payment_number | VARCHAR(50) | No | Internal reference |
| provider | VARCHAR(60) | Yes | Provider code |
| provider_transaction_id | VARCHAR(150) | Yes | Provider reference |
| internal_reference | VARCHAR(100) | Yes | Internal reference |
| amount | DECIMAL(15,2) | No | Amount |
| currency | CHAR(3) | No | Currency |
| status | VARCHAR(25) | No | `pending`, `succeeded`, `failed`, `cancelled` |
| payment_source | VARCHAR(20) | No | `cashier`, `customer`, `provider`, `manual` |
| received_by_user_id | BIGINT UNSIGNED | Yes | Cashier |
| initiated_at | TIMESTAMP | Yes | Initiation |
| confirmed_at | TIMESTAMP | Yes | Confirmation |
| failure_reason | VARCHAR(500) | Yes | Safe failure summary |
| provider_metadata | JSON | Yes | Sanitized provider data |
| created_at / updated_at | TIMESTAMP | Yes | Timestamps |

Constraints/indexes:
- Unique `public_id`.
- Unique `(tenant_id, payment_number)`.
- Unique provider transaction identity within provider/merchant scope where available.
- Index `(tenant_id, order_id, status)`.
- Index `(tenant_id, branch_id, created_at)`.
- Index `(tenant_id, provider, provider_transaction_id)`.

Never store provider secrets, full card details, PINs or sensitive authentication data in `provider_metadata`.

## 11.3 `refunds`

Refunds are separate records; do not overwrite the original payment.

| Column | Type | Null | Description |
|---|---|---:|---|
| id | BIGINT UNSIGNED | No | Primary key |
| public_id | CHAR(26) | No | Public identifier |
| tenant_id | BIGINT UNSIGNED | No | Tenant |
| branch_id | BIGINT UNSIGNED | No | Branch |
| payment_id | BIGINT UNSIGNED | No | Original payment |
| order_id | BIGINT UNSIGNED | No | Related order |
| refund_number | VARCHAR(50) | No | Internal reference |
| amount | DECIMAL(15,2) | No | Refund amount |
| currency | CHAR(3) | No | Currency |
| status | VARCHAR(25) | No | `pending`, `succeeded`, `failed`, `cancelled` |
| reason | VARCHAR(500) | No | Required reason |
| provider_refund_id | VARCHAR(150) | Yes | Provider reference |
| requested_by_user_id | BIGINT UNSIGNED | Yes | Requesting actor |
| approved_by_user_id | BIGINT UNSIGNED | Yes | Approver, if approval flow applies |
| processed_at | TIMESTAMP | Yes | Completion time |
| created_at / updated_at | TIMESTAMP | Yes | Timestamps |

Constraints/indexes:
- Unique `(tenant_id, refund_number)`.
- Index `(tenant_id, payment_id, status)`.
- Validate cumulative successful refunds do not exceed the refundable captured amount, accounting for previous refunds.

## 11.4 `cashier_shifts`

Tracks a cashier's cash-handling session.

| Column | Type | Null | Description |
|---|---|---:|---|
| id | BIGINT UNSIGNED | No | Primary key |
| public_id | CHAR(26) | No | Public identifier |
| tenant_id | BIGINT UNSIGNED | No | Tenant |
| branch_id | BIGINT UNSIGNED | No | Branch |
| user_id | BIGINT UNSIGNED | No | Cashier |
| shift_number | VARCHAR(40) | No | Shift reference |
| status | VARCHAR(20) | No | `open`, `closed`, `reviewed` |
| opening_cash | DECIMAL(15,2) | No | Opening float |
| expected_cash | DECIMAL(15,2) | No | Calculated expected cash |
| counted_cash | DECIMAL(15,2) | Yes | Actual counted amount |
| variance | DECIMAL(15,2) | Yes | Counted minus expected |
| opened_at | TIMESTAMP | No | Start |
| closed_at | TIMESTAMP | Yes | End |
| opened_by | BIGINT UNSIGNED | No | Opening actor |
| closed_by | BIGINT UNSIGNED | Yes | Closing actor |
| closing_note | VARCHAR(500) | Yes | Notes |
| created_at / updated_at | TIMESTAMP | Yes | Timestamps |

Constraints:
- Unique `(tenant_id, branch_id, shift_number)`.
- Index `(tenant_id, branch_id, user_id, status)`.
- Define whether one cashier may have more than one open shift; enforce accordingly.

## 11.5 `cash_movements`

Records non-order cash additions/removals, such as paid-in, petty cash or cash drop.

| Column | Type | Null | Description |
|---|---|---:|---|
| id | BIGINT UNSIGNED | No | Primary key |
| tenant_id | BIGINT UNSIGNED | No | Tenant |
| branch_id | BIGINT UNSIGNED | No | Branch |
| cashier_shift_id | BIGINT UNSIGNED | No | Shift |
| movement_type | VARCHAR(20) | No | `cash_in`, `cash_out`, `cash_drop` |
| amount | DECIMAL(15,2) | No | Positive amount |
| reason | VARCHAR(500) | No | Reason |
| recorded_by_user_id | BIGINT UNSIGNED | No | Actor |
| created_at | TIMESTAMP | No | Timestamp |

# 12. Receipts and numbering

## 12.1 `receipts`

Stores receipt issuance history. A reprint should refer to the original receipt rather than silently creating a new sale.

| Column | Type | Null | Description |
|---|---|---:|---|
| id | BIGINT UNSIGNED | No | Primary key |
| public_id | CHAR(26) | No | Public identifier |
| tenant_id | BIGINT UNSIGNED | No | Tenant |
| branch_id | BIGINT UNSIGNED | No | Branch |
| order_id | BIGINT UNSIGNED | No | Order |
| receipt_number | VARCHAR(50) | No | Receipt reference |
| receipt_type | VARCHAR(20) | No | `standard`, future fiscal type only after approval |
| content_snapshot | JSON | No | Renderable receipt snapshot |
| issued_by_user_id | BIGINT UNSIGNED | Yes | Issuer |
| issued_at | TIMESTAMP | No | Issue time |
| created_at | TIMESTAMP | Yes | Timestamp |

Constraints:
- Unique `(tenant_id, branch_id, receipt_number)`.
- Index `(tenant_id, order_id, issued_at)`.
- Clearly label standard receipts as non-fiscal where necessary.

## 12.2 `number_sequences`

Provides concurrency-safe numbering for orders, tickets, receipts and shifts.

| Column | Type | Null | Description |
|---|---|---:|---|
| id | BIGINT UNSIGNED | No | Primary key |
| tenant_id | BIGINT UNSIGNED | No | Tenant |
| branch_id | BIGINT UNSIGNED | Yes | Branch scope |
| sequence_type | VARCHAR(40) | No | `order`, `receipt`, `ticket`, `shift` |
| period_key | VARCHAR(20) | No | Optional period, e.g. `2026` or `202611` |
| last_number | BIGINT UNSIGNED | No | Last allocated value |
| updated_at | TIMESTAMP | Yes | Timestamp |

Constraints:
- Unique `(tenant_id, branch_id, sequence_type, period_key)`, with a deliberate strategy for nullable branch IDs.
- Increment inside a transaction with row locking.
- Do not calculate the next number using `MAX(id) + 1`.

# 13. Subscription tables

## 13.1 `subscription_plans`

Global platform plan catalogue.

| Column | Type | Null | Description |
|---|---|---:|---|
| id | BIGINT UNSIGNED | No | Primary key |
| code | VARCHAR(50) | No | Stable plan code |
| name | VARCHAR(100) | No | Display name |
| description | TEXT | Yes | Plan description |
| monthly_price | DECIMAL(15,2) | No | Monthly price |
| annual_price | DECIMAL(15,2) | Yes | Annual price |
| currency | CHAR(3) | No | Default TZS |
| trial_days | SMALLINT UNSIGNED | No | Trial duration |
| is_active | BOOLEAN | No | Available for new subscriptions |
| sort_order | INT | No | Display order |
| created_at / updated_at | TIMESTAMP | Yes | Timestamps |

Constraints:
- Unique `code`.

Plan prices are configurable business data, not hardcoded assumptions. Validate taxes, billing terms and commercial policy separately.

## 13.2 `subscription_features`

Global catalogue of feature/limit keys.

| Column | Type | Null | Description |
|---|---|---:|---|
| id | BIGINT UNSIGNED | No | Primary key |
| code | VARCHAR(80) | No | e.g. `max_branches`, `kitchen_display` |
| name | VARCHAR(120) | No | Display name |
| value_type | VARCHAR(20) | No | `boolean`, `integer`, `decimal`, `string` |
| description | VARCHAR(255) | Yes | Description |
| created_at / updated_at | TIMESTAMP | Yes | Timestamps |

Constraints:
- Unique `code`.

## 13.3 `plan_features`

| Column | Type | Null | Description |
|---|---|---:|---|
| id | BIGINT UNSIGNED | No | Primary key |
| plan_id | BIGINT UNSIGNED | No | Plan |
| subscription_feature_id | BIGINT UNSIGNED | No | Feature |
| feature_value | JSON | No | Typed value |
| created_at / updated_at | TIMESTAMP | Yes | Timestamps |

Constraints:
- Unique `(plan_id, subscription_feature_id)`.

## 13.4 `subscriptions`

| Column | Type | Null | Description |
|---|---|---:|---|
| id | BIGINT UNSIGNED | No | Primary key |
| public_id | CHAR(26) | No | Public identifier |
| tenant_id | BIGINT UNSIGNED | No | Tenant |
| plan_id | BIGINT UNSIGNED | No | Current plan |
| status | VARCHAR(25) | No | `trialing`, `active`, `past_due`, `cancelled`, `expired`, `suspended` |
| billing_cycle | VARCHAR(20) | No | `monthly`, `annually`, `custom` |
| currency | CHAR(3) | No | Currency snapshot |
| price_amount | DECIMAL(15,2) | No | Agreed price snapshot |
| trial_starts_at | TIMESTAMP | Yes | Trial start |
| trial_ends_at | TIMESTAMP | Yes | Trial end |
| current_period_starts_at | TIMESTAMP | Yes | Period start |
| current_period_ends_at | TIMESTAMP | Yes | Period end |
| grace_ends_at | TIMESTAMP | Yes | Grace deadline |
| cancel_at_period_end | BOOLEAN | No | Cancellation intent |
| cancelled_at | TIMESTAMP | Yes | Cancellation time |
| created_at / updated_at | TIMESTAMP | Yes | Timestamps |

Indexes:
- `(tenant_id, status)`.
- `(status, current_period_ends_at)`.

A tenant may have historical subscriptions. Define and enforce at most one current effective subscription per tenant in application logic and/or a database strategy.

## 13.5 `subscription_transactions`

| Column | Type | Null | Description |
|---|---|---:|---|
| id | BIGINT UNSIGNED | No | Primary key |
| public_id | CHAR(26) | No | Public identifier |
| tenant_id | BIGINT UNSIGNED | No | Tenant |
| subscription_id | BIGINT UNSIGNED | No | Subscription |
| transaction_number | VARCHAR(60) | No | Internal reference |
| transaction_type | VARCHAR(20) | No | `charge`, `renewal`, `refund`, `adjustment` |
| amount | DECIMAL(15,2) | No | Amount |
| currency | CHAR(3) | No | Currency |
| status | VARCHAR(20) | No | `pending`, `succeeded`, `failed`, `refunded` |
| payment_provider | VARCHAR(60) | Yes | Provider |
| provider_reference | VARCHAR(150) | Yes | Provider reference |
| paid_at | TIMESTAMP | Yes | Successful payment time |
| metadata | JSON | Yes | Sanitized metadata |
| created_at / updated_at | TIMESTAMP | Yes | Timestamps |

# 14. Notifications, audit and integration tables

## 14.1 `notifications`

If using Laravel's database notification driver, use Laravel's standard polymorphic notification schema and add tenant context through a separate mapping or custom notification table if necessary.

Recommended custom tenant notification structure:

| Column | Type | Null | Description |
|---|---|---:|---|
| id | BIGINT UNSIGNED | No | Primary key |
| public_id | CHAR(26) | No | Public identifier |
| tenant_id | BIGINT UNSIGNED | Yes | Tenant; null for platform notice |
| branch_id | BIGINT UNSIGNED | Yes | Optional branch |
| user_id | BIGINT UNSIGNED | No | Recipient |
| type | VARCHAR(80) | No | Notification type |
| title | VARCHAR(180) | No | Title |
| message | TEXT | No | Message |
| data | JSON | Yes | Non-sensitive supplemental data |
| read_at | TIMESTAMP | Yes | Read time |
| created_at | TIMESTAMP | No | Created time |

Indexes:
- `(user_id, read_at, created_at)`.
- `(tenant_id, branch_id, created_at)`.

## 14.2 `audit_logs`

Append-oriented security and business audit trail.

| Column | Type | Null | Description |
|---|---|---:|---|
| id | BIGINT UNSIGNED | No | Primary key |
| tenant_id | BIGINT UNSIGNED | Yes | Tenant |
| branch_id | BIGINT UNSIGNED | Yes | Branch |
| user_id | BIGINT UNSIGNED | Yes | Actor |
| event | VARCHAR(100) | No | Event key |
| entity_type | VARCHAR(100) | Yes | Model/entity class or stable type |
| entity_id | VARCHAR(64) | Yes | Entity identifier |
| description | VARCHAR(500) | Yes | Human-readable summary |
| before_values | JSON | Yes | Safe prior values |
| after_values | JSON | Yes | Safe new values |
| ip_address | VARCHAR(45) | Yes | Source IP |
| user_agent | VARCHAR(500) | Yes | Client user agent |
| request_id | VARCHAR(80) | Yes | Correlation ID |
| created_at | TIMESTAMP | No | Event time |

Indexes:
- `(tenant_id, created_at)`.
- `(tenant_id, event, created_at)`.
- `(entity_type, entity_id)`.
- `(user_id, created_at)`.

Do not store passwords, access tokens, card data, provider secrets or unnecessary sensitive personal data in audit snapshots. Restrict access and define retention.

## 14.3 `idempotency_records`

Tracks retry-safe requests, especially public order submissions and payment initiation.

| Column | Type | Null | Description |
|---|---|---:|---|
| id | BIGINT UNSIGNED | No | Primary key |
| tenant_id | BIGINT UNSIGNED | Yes | Tenant when resolved |
| branch_id | BIGINT UNSIGNED | Yes | Branch when resolved |
| idempotency_key | VARCHAR(120) | No | Client-supplied unique key |
| request_hash | CHAR(64) | No | Hash of canonical request |
| operation | VARCHAR(80) | No | Operation key |
| resource_type | VARCHAR(80) | Yes | Result resource type |
| resource_id | BIGINT UNSIGNED | Yes | Result internal ID |
| response_code | SMALLINT UNSIGNED | Yes | Stored response status |
| response_body | JSON | Yes | Safe replay response |
| status | VARCHAR(20) | No | `processing`, `completed`, `failed` |
| expires_at | TIMESTAMP | Yes | Retention expiry |
| created_at / updated_at | TIMESTAMP | Yes | Timestamps |

Constraints:
- Unique scope across `(tenant_id, operation, idempotency_key)`; public anonymous requests may need a separate scope key.
- Handle concurrent requests with a transaction/unique constraint.
- Reject same key with a different request hash.
- Do not store sensitive response data unnecessarily.

## 14.4 `webhook_events`

Stores inbound provider callbacks for traceability and idempotent processing.

| Column | Type | Null | Description |
|---|---|---:|---|
| id | BIGINT UNSIGNED | No | Primary key |
| provider | VARCHAR(60) | No | Provider code |
| provider_event_id | VARCHAR(180) | Yes | Provider event ID |
| event_type | VARCHAR(100) | No | Callback type |
| payload_hash | CHAR(64) | No | Hash of received payload |
| payload | JSON | Yes | Sanitized payload; redact secrets/PII |
| signature_valid | BOOLEAN | No | Verification result |
| processing_status | VARCHAR(20) | No | `received`, `processing`, `processed`, `failed`, `ignored` |
| attempts | SMALLINT UNSIGNED | No | Processing attempts |
| received_at | TIMESTAMP | No | Receipt time |
| processed_at | TIMESTAMP | Yes | Completion time |
| error_summary | VARCHAR(500) | Yes | Safe error summary |
| created_at / updated_at | TIMESTAMP | Yes | Timestamps |

Constraints/indexes:
- Unique `(provider, provider_event_id)` when provider event ID exists.
- Index `(processing_status, received_at)`.
- Index `(provider, payload_hash)` where useful.

## 14.5 `file_uploads` (optional)

Use this table only if the application needs a central registry for uploaded files rather than storing paths directly on domain records.

Suggested fields: `id`, `public_id`, `tenant_id`, `branch_id`, `uploaded_by`, `disk`, `path`, `original_name`, `mime_type`, `size_bytes`, `checksum`, `purpose`, `created_at`.

Private files must be authorized on every download. Do not rely on obscure file paths as access control.

# 15. Key relationships and Laravel model mapping

| Model | Relationship |
|---|---|
| Tenant | `hasMany(Restaurant::class)` |
| Tenant | `hasMany(Branch::class)` through restaurants or direct scoped relation as designed |
| Tenant | `hasMany(TenantMembership::class)` |
| User | `hasMany(TenantMembership::class)` |
| TenantMembership | `belongsTo(Tenant::class)` |
| TenantMembership | `belongsTo(User::class)` |
| TenantMembership | `belongsToMany(Branch::class)` through membership_branches |
| Restaurant | `hasMany(Branch::class)` |
| Branch | `belongsTo(Restaurant::class)` |
| Branch | `hasMany(DiningTable::class)` |
| MenuCategory | `hasMany(MenuItem::class)` |
| MenuItem | `belongsTo(MenuCategory::class)` |
| MenuItem | `belongsToMany(ModifierGroup::class)` |
| ModifierGroup | `hasMany(ModifierOption::class)` |
| DiningTable | `hasMany(QrToken::class)` |
| DiningTable | `hasMany(TableSession::class)` |
| TableSession | `hasMany(Order::class)` |
| Order | `hasMany(OrderItem::class)` |
| Order | `hasMany(Payment::class)` |
| Order | `hasMany(OrderStatusHistory::class)` |
| Order | `hasMany(KitchenTicket::class)` |
| OrderItem | `hasMany(OrderItemModifier::class)` |
| Payment | `hasMany(Refund::class)` |
| Order | `hasMany(Receipt::class)` |
| Tenant | `hasMany(Subscription::class)` |
| Subscription | `belongsTo(SubscriptionPlan::class)` |

Important: Eloquent relationships do not automatically guarantee tenant isolation. Policies, scoped query services, middleware and database constraints must enforce ownership.

# 16. Critical integrity rules

## 16.1 Tenant and branch consistency

For each relation, ensure related records belong to the same tenant. Examples:

- A branch must belong to the restaurant and tenant specified.
- A menu item must belong to the tenant that owns its category.
- A table must belong to the order's branch.
- An order's table session must belong to the same tenant and branch.
- A payment must reference an order in the same tenant and branch.
- A refund must reference a payment and order that match.
- A kitchen ticket must reference an order from the same tenant and branch.
- A membership assignment must reference a branch in the membership's tenant.

Use composite foreign keys where practical, plus application validation and tests.

## 16.2 Order total consistency

Define one central calculation service. Recommended conceptual formula:

```text
items_subtotal = sum(order item base + modifier amounts)
discount_total = approved order/item discounts
tax_total = tax calculated according to configured tax rules
service_charge_total = configured service charge
grand_total = items_subtotal - discount_total
              + tax_total + service_charge_total + delivery_fee

balance_due = grand_total - successful payments + successful refunds
```

The exact sign convention for refunds and the treatment of overpayments must be fixed in code and tests. Do not use this illustrative formula as a substitute for an approved accounting policy.

## 16.3 Payment and refund consistency

- A payment amount must be positive.
- A successful payment must have a confirmation timestamp.
- A failed payment must not increase order amount paid.
- Successful refunds must not exceed refundable captured payments.
- Duplicate provider transaction references must be rejected or safely recognized as duplicates.
- Payment and refund records must not be hard-deleted through normal application workflows.
- Order payment summary updates must occur in the same transaction as payment/refund state changes.

## 16.4 State consistency

Use application domain services to validate transitions. Example:

- `pending` → `confirmed` or `cancelled`.
- `confirmed` → `preparing` or `cancelled`.
- `preparing` → `ready` or permitted cancellation.
- `ready` → `served` or `completed`.
- `served` → `completed`.

The exact transition matrix must be agreed with restaurant workflows. The database stores states; it does not by itself enforce the full business process.

# 17. Migration implementation order

Create migrations in dependency order to avoid missing foreign-key references.

1. `users`
2. `tenants`
3. `restaurants`
4. `branches`
5. `tenant_settings`
6. `branch_settings`
7. `tenant_memberships`
8. `membership_branches`
9. `roles`
10. `permissions`
11. `role_permissions`
12. `membership_roles`
13. `menu_categories`
14. `menu_items`
15. `menu_item_images`
16. `branch_menu_availability`
17. `modifier_groups`
18. `modifier_options`
19. `menu_item_modifier_groups`
20. `dining_tables`
21. `qr_tokens`
22. `table_sessions`
23. `number_sequences`
24. `orders`
25. `order_items`
26. `order_item_modifiers`
27. `order_status_histories`
28. `order_discounts`
29. `kitchen_stations`
30. `kitchen_tickets`
31. `kitchen_ticket_items`
32. `payment_methods`
33. `payments`
34. `refunds`
35. `cashier_shifts`
36. `cash_movements`
37. `receipts`
38. `subscription_plans`
39. `subscription_features`
40. `plan_features`
41. `subscriptions`
42. `subscription_transactions`
43. `notifications`
44. `audit_logs`
45. `idempotency_records`
46. `webhook_events`
47. `file_uploads` if required

The exact order may change when composite foreign keys or package-managed authorization tables are finalized.

# 18. Laravel migration standards

## 18.1 Example migration: tenant-owned table

Illustrative Laravel migration for a simple tenant-owned table:

```php
Schema::create('restaurants', function (Blueprint $table) {
    $table->id();
    $table->char('public_id', 26)->unique();
    $table->foreignId('tenant_id')
        ->constrained()
        ->restrictOnDelete();

    $table->string('name', 180);
    $table->string('slug', 120);
    $table->text('description')->nullable();
    $table->string('logo_path', 500)->nullable();
    $table->string('email', 190)->nullable();
    $table->string('phone', 30)->nullable();
    $table->string('website', 255)->nullable();
    $table->boolean('is_active')->default(true);

    $table->timestamps();
    $table->softDeletes();

    $table->unique(['tenant_id', 'slug']);
    $table->unique(['tenant_id', 'id']);
    $table->index(['tenant_id', 'is_active']);
});
```

For tables with composite tenant references, implement and test the composite foreign keys deliberately. Do not assume a normal single-column FK proves that parent and child have the same tenant.

## 18.2 Example migration: money fields

```php
$table->decimal('subtotal', 15, 2)->default(0);
$table->decimal('discount_total', 15, 2)->default(0);
$table->decimal('tax_total', 15, 2)->default(0);
$table->decimal('service_charge_total', 15, 2)->default(0);
$table->decimal('grand_total', 15, 2)->default(0);
$table->decimal('amount_paid', 15, 2)->default(0);
$table->decimal('amount_refunded', 15, 2)->default(0);
$table->decimal('balance_due', 15, 2)->default(0);
$table->char('currency', 3)->default('TZS');
```

## 18.3 Migration rules

- Make migrations reversible where practical.
- Do not modify an already-applied production migration to change schema history; create a new migration.
- Use explicit indexes and constraint names for complex schemas.
- Avoid huge table rewrites during peak business hours.
- Back up before high-risk production migrations.
- Test migrations against a clean database and a copy of realistic data.
- Use expand-and-contract deployment for breaking changes.
- Do not run destructive migrations automatically without review.

# 19. Seeders and initial reference data

Recommended seeder structure:

```text
database/seeders/
├── DatabaseSeeder.php
├── PermissionSeeder.php
├── SystemRoleSeeder.php
├── PaymentMethodSeeder.php
├── SubscriptionFeatureSeeder.php
├── SubscriptionPlanSeeder.php
└── DemoTenantSeeder.php
```

## 19.1 Permission seed examples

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
menu.view
menu.manage
menu.price.manage
tables.view
tables.manage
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

## 19.2 System role examples

- Platform Super Admin.
- Platform Support.
- Restaurant Owner.
- Restaurant Manager.
- Branch Manager.
- Cashier.
- Waiter.
- Kitchen Staff.
- Accountant.
- Auditor.

Role-permission mappings must be reviewed. Do not grant refund, subscription, tenant administration or price-management permissions by default to every role.

## 19.3 Payment method seed examples

- Cash.
- Mobile Money (manual).
- Bank Transfer.
- Card (disabled until supported).

Provider-specific methods should be enabled only after the corresponding integration and commercial setup are complete.

## 19.4 Subscription plans

Seed only approved commercial plans and feature limits. If pricing is still being validated, use clearly marked development/demo values and do not expose them as final public pricing.

# 20. Query and indexing strategy

## 20.1 Common query patterns

Design indexes around:

- Tenant dashboard data by tenant and date.
- Branch POS orders by status and creation time.
- Kitchen tickets by branch, status and sent time.
- Order lookup by public ID or branch order number.
- Payments by order, provider reference and date.
- Menu items by category and availability.
- QR lookup by token hash.
- Notifications by user and read state.
- Audit logs by tenant and date.
- Subscription expiry processing by status and period end.

## 20.2 Indexing rules

- Index foreign keys used in joins.
- Use composite indexes matching common filters and sort order.
- Put equality-filter columns before range/order columns where appropriate, then verify with `EXPLAIN`.
- Avoid indexing every column.
- Review index size and write overhead.
- Ensure unique indexes reflect the true scope: global, tenant, restaurant or branch.
- Use query plans and slow-query logs during pilot.

## 20.3 Example operational queries

Branch kitchen queue:

```sql
SELECT id, order_id, ticket_number, status, sent_at
FROM kitchen_tickets
WHERE tenant_id = ?
  AND branch_id = ?
  AND status IN ('new', 'accepted', 'preparing')
ORDER BY priority DESC, sent_at ASC
LIMIT 100;
```

Branch orders for a date range:

```sql
SELECT id, order_number, status, payment_status, grand_total, created_at
FROM orders
WHERE tenant_id = ?
  AND branch_id = ?
  AND created_at >= ?
  AND created_at < ?
ORDER BY created_at DESC
LIMIT 100;
```

Payment history for an order:

```sql
SELECT id, payment_number, amount, currency, status, confirmed_at
FROM payments
WHERE tenant_id = ?
  AND order_id = ?
ORDER BY created_at ASC;
```

These examples intentionally include tenant scope. Production queries must also enforce authenticated branch access.

# 21. Data retention, privacy and operational controls

- Define retention periods for customer contact details, order history, audit logs and webhook payloads.
- Collect only customer data required for ordering and service.
- Avoid collecting a customer's phone number unless the workflow needs it.
- Restrict exports to authorized roles.
- Log access to sensitive exports where appropriate.
- Protect database backups and uploaded files.
- Encrypt transport connections and protect secrets.
- Define a process for data access, correction, export and deletion requests.
- Assess Tanzanian PDPC and applicable data protection obligations before production.
- Define controller/processor responsibilities between TamuTap and restaurant customers.
- Review cross-border hosting, backup and support access implications.

This section is a technical control baseline, not legal advice.

# 22. Backup and recovery considerations

The database backup process must cover:

- MySQL data.
- Binary logs if point-in-time recovery is required.
- Required uploaded media and generated files.
- Encryption keys/configuration needed for restoration, stored separately and securely.
- Migration history and deployment version.

Test restoration periodically. A successful backup job is not proof that a usable database can be restored.

# 23. Database testing requirements

## 23.1 Schema tests

- All migrations run from an empty database.
- All foreign keys point to the intended tables and columns.
- Unique constraints prevent duplicate business identifiers.
- Required columns reject null values.
- Money fields use DECIMAL.
- Indexes exist for critical query paths.
- Soft-deleted records behave according to policy.

## 23.2 Tenant isolation tests

Test cross-tenant attempts for:

- Restaurants and branches.
- Memberships and roles.
- Menu categories and items.
- Modifier groups/options.
- Tables and QR tokens.
- Table sessions.
- Orders and order items.
- Payments and refunds.
- Kitchen tickets.
- Receipts.
- Reports and exports.
- Notifications and audit records.
- Subscription records.

## 23.3 Financial tests

- Order totals match item snapshots and approved adjustments.
- Partial payments update balances correctly.
- Multiple payment methods reconcile.
- Duplicate callbacks do not duplicate payment.
- Refund limits are enforced.
- Failed payments do not increase paid totals.
- Historical receipts remain unchanged after menu edits.
- Concurrent order-number allocation produces unique numbers.
- Concurrent payment processing does not create inconsistent balances.

## 23.4 Concurrency tests

Simulate:

- Two customers ordering from the same table at once.
- Multiple POS users updating one order.
- Simultaneous order-number allocation.
- Duplicate provider callbacks.
- Concurrent refund requests.
- Two cashiers attempting to open a shift where policy allows only one.

# 24. Open design decisions requiring confirmation

The following must be confirmed before finalizing production migrations:

| ID | Decision | Recommended baseline |
|---|---|---|
| DDD-01 | Tenant-to-restaurant relationship | One tenant can own multiple restaurants |
| DDD-02 | Menu ownership | Tenant-level menu with optional restaurant/branch availability |
| DDD-03 | Branch pricing | Base menu price plus optional branch override |
| DDD-04 | Customer identity | Guest ordering by default; optional name/phone |
| DDD-05 | Table sessions | Separate from orders; multiple orders per session |
| DDD-06 | Order numbering | Branch-scoped transactional sequence |
| DDD-07 | Currency | TZS default; store currency per transaction |
| DDD-08 | Tax configuration | Separate approved tax design before enabling tax calculations |
| DDD-09 | Service charge | Configurable and snapshotted per order |
| DDD-10 | Discounts | Permission-controlled; normalized records and audit |
| DDD-11 | Refund approval | Define whether second-person approval is required |
| DDD-12 | Cashier shifts | Decide whether a cashier may have multiple open shifts |
| DDD-13 | QR scope | Table-specific QR for MVP; branch-wide QR optional |
| DDD-14 | Public order tracking | Opaque, revocable tracking token |
| DDD-15 | Authorization package | Use one authorization implementation; avoid duplicate role systems |
| DDD-16 | Fiscal records | Separate future TRA integration; standard receipt remains non-fiscal |
| DDD-17 | Customer data retention | Define retention and deletion policy after legal review |

# 25. Implementation checklist

## Foundation
- [ ] Confirm Laravel/PHP/MySQL versions.
- [ ] Configure database charset and timezone policy.
- [ ] Establish ULID/UUID generation convention.
- [ ] Establish tenant context middleware.
- [ ] Establish model/query scoping strategy.
- [ ] Establish audit strategy.

## Schema
- [ ] Create platform and tenant tables.
- [ ] Create membership and authorization tables.
- [ ] Create restaurant and branch tables.
- [ ] Create menu and modifier tables.
- [ ] Create table and QR tables.
- [ ] Create order and order-item tables.
- [ ] Create kitchen tables.
- [ ] Create payment, refund and shift tables.
- [ ] Create subscription tables.
- [ ] Create audit, notification and integration tables.
- [ ] Add required foreign keys, unique constraints and indexes.

## Application
- [ ] Implement Eloquent relationships.
- [ ] Implement tenant-safe repositories/scopes or equivalent query conventions.
- [ ] Implement policies and branch access checks.
- [ ] Implement order total calculation service.
- [ ] Implement order-number sequence allocation.
- [ ] Implement idempotency handling.
- [ ] Implement payment/refund transaction boundaries.
- [ ] Implement audit events.
- [ ] Implement seeders.

## Quality
- [ ] Run migrations on an empty database.
- [ ] Run tenant-isolation tests.
- [ ] Run financial consistency tests.
- [ ] Run concurrency tests.
- [ ] Inspect query plans for critical screens.
- [ ] Test backup restoration.
- [ ] Review privacy and retention controls.

# 26. Final database design baseline

SS-DDD-003 establishes the database design baseline for TamuTap and must be implemented consistently with SS-SRS-001 and SS-SATD-002.

The highest-priority database qualities are:

1. Tenant and branch isolation.
2. Financial accuracy and immutable transaction history.
3. Referential integrity.
4. Safe concurrency and idempotency.
5. Auditable state transitions.
6. Practical query performance.
7. Maintainability and controlled schema evolution.

Before production, resolve the open decisions in Section 24, validate provider and regulatory requirements, and run the complete isolation, financial, concurrency and recovery test suites.

---

**End of Document — SS-DDD-003**
