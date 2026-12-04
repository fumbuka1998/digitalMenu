
# SS-MBR-028 — Multi-Branch Operations & Central Management Specification

**Product:** TamuTap  
**Document ID:** SS-MBR-028  
**Document Title:** Multi-Branch Operations & Central Management Specification  
**Version:** 1.0  
**Status:** Proposed  
**Prepared:** 18 November 2026  
**Classification:** Functional and Technical Specification  
**Related Documents:** SS-SRS-001, SS-SATD-002, SS-DDD-003, SS-API-004, SS-UIUX-005, SS-SEC-006, SS-BRD-011, SS-ONB-021, SS-BIL-022, SS-ADM-023, SS-ANA-025, SS-INV-026, SS-MOB-027

---

# 1. INTRODUCTION

## 1.1 Purpose

This document defines the multi-branch management capabilities of TamuTap.

It establishes how a restaurant business can operate multiple physical locations under one tenant account.

Example:

A restaurant business may operate:

- Kariakoo Branch.
- Mlimani Branch.
- Masaki Branch.
- Mbezi Branch.

All locations belong to the same restaurant organization but operate independently where necessary.

## 1.2 Business Objectives

1. Allow one business to manage multiple restaurant branches.
2. Centralize restaurant administration.
3. Provide branch-level operational control.
4. Share selected menus and products across branches.
5. Support branch-specific pricing and availability.
6. Manage employees across branches.
7. Support branch-level inventory.
8. Support authorized stock transfers.
9. Consolidate sales and operational reports.
10. Compare branch performance.
11. Control branch-specific permissions.
12. Simplify business expansion.

## 1.3 Scope

This specification covers:

- Branch registration.
- Branch configuration.
- Branch activation and suspension.
- Central management dashboard.
- Branch-level staff assignments.
- Branch-specific roles.
- Centralized menus.
- Branch-specific menu settings.
- Branch pricing.
- Branch operating hours.
- Branch tables and QR codes.
- Branch orders and POS.
- Branch inventory.
- Inter-branch stock transfers.
- Branch payments and cashier shifts.
- Consolidated reporting.
- Branch subscriptions and entitlements.
- Branch audit trails.

## 1.4 Design Principle

A tenant represents the restaurant business.

A branch represents one physical operating location.

A branch must not become a separate tenant merely because it has its own employees, menu settings, stock or sales.

---

# 2. MULTI-TENANT AND MULTI-BRANCH ARCHITECTURE

## 2.1 Organizational Hierarchy

Recommended hierarchy:

```text
TamuTap Platform
    |
    +-- Restaurant Tenant A
    |       |
    |       +-- Main Branch
    |       |      +-- Staff
    |       |      +-- Tables
    |       |      +-- Orders
    |       |      +-- Inventory
    |       |
    |       +-- Second Branch
    |       |      +-- Staff
    |       |      +-- Tables
    |       |      +-- Orders
    |       |      +-- Inventory
    |       |
    |       +-- Third Branch
    |              +-- Staff
    |              +-- Tables
    |              +-- Orders
    |              +-- Inventory
    |
    +-- Restaurant Tenant B
            |
            +-- Branch One
            +-- Branch Two
```

## 2.2 Tenant Ownership

Every branch belongs to exactly one tenant.

A branch cannot be shared between unrelated tenants.

## 2.3 Branch-Owned Data

The following records should be branch-scoped where applicable:

- Orders.
- Tables.
- QR codes.
- Cashier shifts.
- Stock locations.
- Stock movements.
- Stock balances.
- Purchase receipts.
- Branch staff assignments.
- Branch operating hours.
- Branch-specific menu availability.
- Branch payment configuration.
- Branch reports.

## 2.4 Tenant-Wide Data

The following may be managed centrally:

- Organization profile.
- Shared menu catalogue.
- Shared product definitions.
- Subscription.
- Central staff directory.
- Organization-wide settings.
- Shared suppliers.
- Centralized reporting preferences.

Not every tenant-wide record must be available to every branch.

Access must be permission-controlled.

---

# 3. BRANCH REGISTRATION AND LIFECYCLE

## 3.1 Branch Creation

An authorized tenant user should be able to create a branch.

Required fields:

- Branch name.
- Branch code.
- Address.
- Region.
- District.
- City.
- Country.
- Contact phone.
- Contact email, optional.
- Branch manager.
- Operating hours.
- Timezone.
- Currency.
- Status.

For the initial Tanzania market:

- Country default: Tanzania.
- Currency default: TZS.
- Timezone default: Africa/Dar_es_Salaam.

The system should retain the ability to configure other countries and currencies in future releases.

## 3.2 Branch Status

Supported statuses:

- Draft.
- Active.
- Suspended.
- Temporarily Closed.
- Permanently Closed.
- Archived.

## 3.3 Branch Lifecycle

Example:

```text
Draft
  |
  v
Configured
  |
  v
Active
  |
  +------> Temporarily Closed
  |                |
  |                v
  |              Active
  |
  +------> Suspended
  |                |
  |                v
  |              Active
  |
  +------> Permanently Closed
                   |
                   v
                Archived
```

Only authorized users may change branch status.

## 3.4 Branch Activation Requirements

Before activation, require:

- Branch profile completed.
- Branch manager assigned where applicable.
- Operating hours configured.
- Menu availability reviewed.
- QR ordering configuration checked.
- Payment methods configured.
- Staff permissions assigned.
- Required stock locations created if inventory is enabled.

## 3.5 Branch Suspension

Suspension may occur because of:

- Administrative action.
- Tenant request.
- Operational closure.
- Security concerns.
- Subscription restrictions where applicable.

Suspending a branch must not silently delete its data.

## 3.6 Branch Closure

When a branch closes:

- Preserve historical orders.
- Preserve financial records.
- Preserve stock movement history.
- Prevent new orders where appropriate.
- Resolve or transfer outstanding stock.
- Revoke branch-specific access where appropriate.
- Preserve audit records.

Permanent closure must not imply immediate deletion of historical records.

---

# 4. CENTRAL MANAGEMENT DASHBOARD

## 4.1 Purpose

Provide restaurant owners with a single view of all branches.

## 4.2 Dashboard Overview

Display:

- Total branches.
- Active branches.
- Temporarily closed branches.
- Total sales.
- Total orders.
- Outstanding payments.
- Branch performance.
- Top-selling products.
- Low-stock alerts.
- Pending purchase orders.
- Recent activities.

## 4.3 Dashboard Filters

Support:

- Date range.
- Branch.
- Region.
- Order type.
- Payment method.
- Sales status.

## 4.4 Branch Comparison

Display comparison metrics:

- Revenue.
- Order count.
- Average order value.
- Product sales.
- Discounts.
- Refunds.
- Estimated food cost where available.
- Wastage.
- Stock value.

Comparisons must use consistent definitions and reporting periods.

## 4.5 Dashboard Widgets

Recommended widgets:

1. Sales overview.
2. Orders overview.
3. Branch ranking.
4. Revenue trend.
5. Payment summary.
6. Inventory alerts.
7. Recent branch activities.
8. Subscription status.

---

# 5. BRANCH MANAGEMENT

## 5.1 Branch Directory

Provide a searchable branch directory.

Columns:

- Branch name.
- Branch code.
- Location.
- Manager.
- Contact.
- Status.
- Orders today.
- Sales today.

## 5.2 Branch Details

Each branch should have a dedicated detail page.

Suggested tabs:

- Overview.
- Profile.
- Staff.
- Menu.
- Tables and QR.
- Orders.
- POS.
- Inventory.
- Purchasing.
- Payments.
- Reports.
- Operating hours.
- Settings.
- Audit history.

Only permitted tabs should be available to the current user.

## 5.3 Branch Settings

Allow authorized users to configure:

- Branch display name.
- Contact details.
- Address.
- Operating hours.
- Order types.
- Service charges.
- Tax configuration.
- Receipt information.
- Default language.
- Currency where supported.
- QR ordering availability.
- Payment methods.

Financial and tax configuration must be subject to appropriate authorization and review.

---

# 6. STAFF AND USER ASSIGNMENTS

## 6.1 Purpose

Allow staff to work at one or more branches without maintaining duplicate user accounts.

## 6.2 Central Staff Directory

A tenant may maintain a central directory of staff accounts.

Each user may have:

- One primary branch.
- Multiple assigned branches.
- Branch-specific roles.
- Branch-specific permissions.

## 6.3 Example

Employee: John.

Assignments:

| Branch | Role |
|---|---|
| Kariakoo | Branch Manager |
| Mlimani | Supervisor |
| Masaki | No access |

The user should only see the data and operations permitted by those assignments.

## 6.4 Branch-Specific Roles

Suggested roles:

- Branch Manager.
- Assistant Manager.
- Cashier.
- Waiter.
- Kitchen Staff.
- Bar Staff.
- Inventory Manager.
- Accountant.
- Branch Auditor.

## 6.5 Central Roles

Suggested roles:

- Organization Owner.
- Organization Administrator.
- Operations Manager.
- Finance Manager.
- Regional Manager.
- Central Inventory Manager.
- Auditor.

## 6.6 Permission Rules

Examples:

- `branches.view_all`
- `branches.view_assigned`
- `branches.create`
- `branches.update`
- `branches.suspend`
- `branches.close`
- `branches.staff.manage`
- `branches.menu.manage`
- `branches.pricing.manage`
- `branches.reports.view_all`
- `branches.reports.view_assigned`
- `branches.inventory.view_all`
- `branches.inventory.transfer`
- `branches.settings.manage`

## 6.7 Branch Context Switching

Authorized users should be able to switch between branches.

The interface should clearly display the currently selected branch.

Before performing a branch-specific operation, the server must validate the selected branch against the user's assignments.

A branch identifier submitted by the browser must never be treated as proof of authorization.

---

# 7. CENTRALIZED AND BRANCH-SPECIFIC MENU MANAGEMENT

## 7.1 Purpose

Allow businesses to manage common menus centrally while supporting branch-level differences.

## 7.2 Shared Menu Catalogue

An organization may maintain shared:

- Menu categories.
- Menu items.
- Product descriptions.
- Product images.
- Modifier groups.
- Modifier definitions.

## 7.3 Branch Menu Availability

A shared menu item may be:

- Available at all branches.
- Available at selected branches.
- Temporarily unavailable at a branch.
- Permanently unavailable at a branch.

## 7.4 Branch-Specific Pricing

Example:

| Product | Kariakoo | Masaki | Mlimani |
|---|---:|---:|---:|
| Chicken Pilau | 7,000 | 8,000 | 7,500 |
| Chips | 3,000 | 3,500 | 3,000 |
| Fresh Juice | 4,000 | 5,000 | 4,500 |

All values are illustrative.

## 7.5 Price Inheritance

Recommended rules:

1. A product may have a central default price.
2. A branch may inherit the central price.
3. An authorized manager may override the price.
4. Branch overrides must be auditable.
5. Updating the central price must not silently overwrite approved branch-specific prices.

## 7.6 Menu Synchronization

Support controlled actions:

- Publish to all branches.
- Publish to selected branches.
- Update selected fields.
- Preserve branch overrides.
- Review synchronization status.

## 7.7 Historical Orders

Historical order items must preserve:

- Product name.
- Quantity.
- Unit price.
- Modifiers.
- Discounts.
- Taxes or charges where applicable.

Changes to the shared menu must not alter historical sales.

---

# 8. BRANCH TABLES AND QR MANAGEMENT

## 8.1 Purpose

Each branch must maintain independent table and QR configurations.

## 8.2 Table Management

Each branch may define:

- Table number.
- Table name.
- Seating capacity.
- Area.
- Status.
- Active order.
- QR configuration.

## 8.3 QR Codes

QR codes should be associated with:

- Tenant.
- Branch.
- Table where applicable.
- Public token.
- Active status.

## 8.4 QR Security

- Use random, unguessable public tokens.
- Support revocation.
- Support regeneration.
- Avoid exposing internal database IDs as credentials.
- Validate branch availability before accepting orders.
- Prevent a QR token from being used to access another branch's private records.

## 8.5 Customer Experience

When a customer scans a branch QR code:

- Open the correct branch menu.
- Display the correct prices.
- Display branch-specific availability.
- Apply the correct ordering rules.
- Associate orders with the correct branch and table where applicable.

---

# 9. BRANCH ORDER AND POS MANAGEMENT

## 9.1 Order Ownership

Every restaurant order must be associated with one tenant and one operating branch.

## 9.2 Branch Order Visibility

Branch users should see only orders within their authorized branch scope.

Central users may view orders across branches if granted permission.

## 9.3 Order Numbering

Support configurable branch numbering.

Examples:

- KAR-2026-000001.
- MAS-2026-000001.
- MLI-2026-000001.

Order numbers must be unique according to the selected numbering scope.

## 9.4 POS Configuration

Each branch may configure:

- Order types.
- Tables.
- Service charges.
- Permitted discounts.
- Payment methods.
- Receipt settings.
- Cashier shifts.

## 9.5 Cashier Shifts

Cashier shifts must be branch-scoped.

A shift opened at one branch must not automatically authorize transactions at another branch.

## 9.6 Payment Configuration

Branches may have different merchant configurations.

Examples:

- Branch-specific mobile money merchant account.
- Central merchant account.
- Branch-specific bank account.

The payment configuration must define which account receives funds and how transactions are reconciled.

Payment credentials must be stored securely.

---

# 10. MULTI-BRANCH INVENTORY

## 10.1 Purpose

Provide stock control across branches.

## 10.2 Branch Stock

Each branch should maintain independent stock balances.

Example:

| Item | Kariakoo | Masaki | Mlimani |
|---|---:|---:|---:|
| Rice | 50 kg | 30 kg | 45 kg |
| Chicken | 20 kg | 15 kg | 18 kg |
| Cooking oil | 25 L | 12 L | 20 L |

## 10.3 Central Inventory Overview

Authorized users may view:

- Total stock across branches.
- Branch stock levels.
- Low-stock branches.
- Stock valuation.
- Pending transfers.
- Expiring stock.

## 10.4 Shared Suppliers

The organization may maintain common supplier records.

However, purchase orders and goods receipts must identify the relevant branch or receiving location.

## 10.5 Central Procurement

A central manager may create purchases intended for:

- One branch.
- Several branches.
- A central warehouse.

Receiving and stock allocation must be recorded explicitly.

---

# 11. INTER-BRANCH STOCK TRANSFERS

## 11.1 Purpose

Allow stock to move between branches.

Example:

Kariakoo Branch has excess rice while Mlimani Branch requires additional stock.

## 11.2 Transfer Workflow

1. Source branch creates a transfer request.
2. Authorized manager reviews the request.
3. Transfer is approved.
4. Source branch dispatches stock.
5. Destination branch receives stock.
6. Discrepancies are recorded.
7. Transfer is completed.

## 11.3 Transfer Statuses

- Draft.
- Submitted.
- Approved.
- In Transit.
- Partially Received.
- Completed.
- Rejected.
- Cancelled.

## 11.4 Transfer Records

Record:

- Source branch.
- Destination branch.
- Source location.
- Destination location.
- Items.
- Requested quantities.
- Dispatched quantities.
- Received quantities.
- Rejected quantities.
- Transfer reference.
- Requested by.
- Approved by.
- Dispatched by.
- Received by.
- Timestamps.

## 11.5 Inventory Integrity

A transfer must not create or destroy stock unintentionally.

The stock ledger must record source and destination movements.

If stock is in transit, represent it explicitly.

## 11.6 Costing

The system must preserve the inventory cost policy selected in SS-INV-026.

Transfers must not arbitrarily change total inventory valuation.

---

# 12. BRANCH REPORTING AND ANALYTICS

## 12.1 Purpose

Provide both branch-level and organization-wide reporting.

## 12.2 Branch Reports

- Daily sales.
- Weekly sales.
- Monthly sales.
- Orders.
- Payment methods.
- Discounts.
- Refunds.
- Cashier performance.
- Product sales.
- Inventory.
- Wastage.
- Food cost estimates.
- Purchase history.

## 12.3 Consolidated Reports

Allow owners to combine results from selected branches.

Examples:

- Total revenue across all branches.
- Total orders across all branches.
- Best-performing branch.
- Highest-selling product.
- Branch sales comparison.
- Total inventory valuation.
- Total wastage value.

## 12.4 Reporting Rules

- Use consistent date ranges.
- Respect branch timezones.
- Avoid mixing currencies without explicit conversion.
- Distinguish gross sales, net sales, discounts, taxes and refunds.
- Avoid double-counting transfers.
- Preserve financial source records.
- Label estimated food costs clearly.

## 12.5 Branch Performance Ranking

Allow ranking by:

- Revenue.
- Order count.
- Average order value.
- Sales growth.
- Estimated food cost percentage.
- Wastage.

Rankings must show the selected reporting period.

---

# 13. MULTI-BRANCH SUBSCRIPTION AND ENTITLEMENTS

## 13.1 Purpose

Control the number of branches allowed under a subscription.

## 13.2 Branch Limits

Subscription plans may define:

- Maximum active branches.
- Maximum users.
- Inventory availability.
- Advanced reporting availability.
- Central management capabilities.

## 13.3 Example Plan Structure

Illustrative:

| Plan | Branch Allowance |
|---|---:|
| Free | 1 |
| Starter | 1 |
| Growth | 3 |
| Business | 5 |
| Enterprise | Configurable |

These values are commercial hypotheses, not finalized prices or plan commitments.

## 13.4 Entitlement Enforcement

When a tenant reaches its branch limit:

- Prevent creation of additional active branches.
- Explain the restriction.
- Offer an appropriate upgrade path.
- Preserve existing branch data.

## 13.5 Subscription Suspension

If a subscription becomes restricted:

- Apply the rules defined in SS-BIL-022.
- Do not delete branch data.
- Preserve required financial records.
- Communicate affected capabilities clearly.

Branch lifecycle and subscription lifecycle must remain separate.

---

# 14. MULTI-BRANCH SETTINGS

## 14.1 Organization Settings

Managed centrally:

- Organization name.
- Logo.
- Contact information.
- Default language.
- Default currency.
- Organization timezone policy.
- Shared menu defaults.
- Organization-level notifications.

## 14.2 Branch Settings

Managed per branch:

- Address.
- Phone.
- Operating hours.
- Menu availability.
- Branch pricing.
- Tables.
- Payment methods.
- Receipts.
- Service charges.
- Local ordering settings.

## 14.3 Inheritance

Use explicit inheritance rules.

Example:

- Central setting: English.
- Branch override: Kiswahili.
- Central price: TSh 7,000.
- Branch override: TSh 7,500.

The user should be able to identify inherited values and branch overrides.

---

# 15. DATABASE DESIGN

The following is a proposed logical design.

It must be reconciled with SS-DDD-003 and existing branch-related tables before migrations are created.

## 15.1 branches

Suggested fields:

- id
- tenant_id
- branch_code
- name
- slug
- address
- region
- district
- city
- country_code
- phone
- email
- timezone
- currency_code
- status
- opened_at
- closed_at
- created_by
- created_at
- updated_at

Unique constraints:

- `tenant_id + branch_code`
- `tenant_id + slug`

## 15.2 user_branch_assignments

- id
- tenant_id
- user_id
- branch_id
- is_primary
- status
- assigned_by
- assigned_at
- revoked_at
- created_at
- updated_at

Unique constraint:

`tenant_id + user_id + branch_id`

## 15.3 branch_role_assignments

- id
- tenant_id
- user_id
- branch_id
- role_id
- assigned_by
- created_at
- updated_at

## 15.4 branch_settings

- id
- tenant_id
- branch_id
- setting_key
- setting_value
- inherited_from_tenant
- updated_by
- created_at
- updated_at

Sensitive settings must not be stored as unencrypted plain text.

## 15.5 branch_menu_items

- id
- tenant_id
- branch_id
- menu_item_id
- is_available
- price_override
- inherited_price
- availability_start
- availability_end
- updated_by
- created_at
- updated_at

## 15.6 branch_menu_publications

- id
- tenant_id
- menu_item_id
- branch_id
- publication_status
- published_at
- published_by
- created_at
- updated_at

## 15.7 branch_operating_hours

- id
- tenant_id
- branch_id
- day_of_week
- opening_time
- closing_time
- is_closed
- created_at
- updated_at

## 15.8 branch_payment_configurations

- id
- tenant_id
- branch_id
- payment_method
- provider
- merchant_reference
- encrypted_credentials_reference
- status
- created_at
- updated_at

Actual secrets should use an appropriate secrets-management approach rather than ordinary application-readable configuration fields.

## 15.9 branch_sequences

- id
- tenant_id
- branch_id
- sequence_type
- prefix
- current_value
- reset_policy
- updated_at

Sequence allocation must be concurrency-safe.

## 15.10 multi_branch_audit_events

- id
- tenant_id
- branch_id
- actor_id
- action
- entity_type
- entity_id
- before_data
- after_data
- reason
- created_at

Sensitive information must be excluded or redacted from audit payloads.

## 15.11 Existing Inventory and Transfer Tables

SS-INV-026 already defines stock transfer tables.

Extend those definitions to support:

- Source branch.
- Destination branch.
- Cross-branch authorization.
- In-transit status.
- Receiving discrepancies.

Do not create duplicate stock transfer tables.

## 15.12 Database Integrity

- Every branch belongs to one tenant.
- Branch-related records must use tenant and branch scope.
- User assignments must reference users within the same tenant.
- Cross-tenant foreign references must be rejected.
- Branch-specific data must never be accessible through unscoped queries.
- Use appropriate composite indexes.
- Preserve historical branch references.

---

# 16. API SPECIFICATION

Base path:

`/api/v1/tenant/`

## 16.1 Branch Management

| Method | Endpoint | Purpose |
|---|---|---|
| GET | /branches | List branches |
| POST | /branches | Create branch |
| GET | /branches/{id} | Branch details |
| PUT | /branches/{id} | Update branch |
| POST | /branches/{id}/activate | Activate |
| POST | /branches/{id}/suspend | Suspend |
| POST | /branches/{id}/close | Close |

## 16.2 Staff Assignments

| Method | Endpoint | Purpose |
|---|---|---|
| GET | /branches/{id}/staff | List assigned staff |
| POST | /branches/{id}/staff | Assign staff |
| PUT | /branches/{id}/staff/{userId} | Update assignment |
| DELETE | /branches/{id}/staff/{userId} | Revoke assignment |

## 16.3 Branch Dashboard

- `GET /branches/dashboard`
- `GET /branches/{id}/dashboard`
- `GET /branches/comparison`

## 16.4 Menu Management

- `GET /branches/{id}/menu`
- `POST /branches/{id}/menu/publish`
- `PUT /branches/{id}/menu/{menuItemId}`
- `POST /branches/{id}/menu/{menuItemId}/availability`

## 16.5 Branch Settings

- `GET /branches/{id}/settings`
- `PUT /branches/{id}/settings`

## 16.6 Stock Transfers

- `GET /inventory/transfers`
- `POST /inventory/transfers`
- `POST /inventory/transfers/{id}/approve`
- `POST /inventory/transfers/{id}/dispatch`
- `POST /inventory/transfers/{id}/receive`

## 16.7 Reporting

- `GET /reports/branches`
- `GET /reports/branches/comparison`
- `GET /reports/consolidated-sales`
- `GET /reports/consolidated-inventory`

Every endpoint must enforce tenant membership, branch permissions, validation and audit requirements.

---

# 17. USER INTERFACE REQUIREMENTS

## 17.1 Central Dashboard

Provide:

- Branch selector.
- Organization-wide summary.
- Branch comparison.
- Sales chart.
- Order summary.
- Inventory alerts.
- Recent activities.

## 17.2 Branch Selector

A clear branch selector should be available to users with multiple branch assignments.

The interface should display:

- Selected branch.
- Branch address or identifying location.
- Branch status.

Users with central permissions may select All Branches for consolidated reporting.

## 17.3 Branch Directory

Provide:

- Branch search.
- Region filter.
- Status filter.
- Branch creation.
- Branch details.
- Branch actions.

## 17.4 Branch Detail Interface

Use tabs to organize branch operations.

Avoid presenting every management feature on one long page.

## 17.5 Mobile Support

Follow SS-MOB-027.

Branch managers must be able to perform common operational tasks on smartphones.

---

# 18. NOTIFICATIONS

Integrate with SS-NOT-015.

Suggested events:

- Branch created.
- Branch activated.
- Branch suspended.
- Branch temporarily closed.
- New staff assigned.
- Staff access revoked.
- Branch menu updated.
- Branch sales threshold reached.
- Low stock at branch.
- Transfer requested.
- Transfer approved.
- Transfer dispatched.
- Transfer received.
- Branch performance alert.

Notifications must be sent only to authorized recipients.

---

# 19. SECURITY AND AUDIT

## 19.1 Tenant Isolation

A tenant must not access another tenant's branches.

## 19.2 Branch Isolation

Branch-specific users must only access assigned branches.

## 19.3 Central Access

Central access must be explicitly granted.

A tenant-wide role should not automatically grant every possible operation.

## 19.4 Sensitive Actions

Require appropriate permission and audit records for:

- Branch suspension.
- Branch closure.
- Staff assignment.
- Permission changes.
- Menu publication.
- Price overrides.
- Payment configuration.
- Stock transfers.
- Consolidated financial exports.

## 19.5 Audit Information

Record:

- Actor.
- Tenant.
- Branch.
- Action.
- Target record.
- Timestamp.
- Reason where required.
- Relevant before/after values.

Follow SS-SEC-006 and SS-LOG-017.

---

# 20. PERFORMANCE AND SCALABILITY

## 20.1 Requirements

- Paginate branch directories.
- Index branch and tenant identifiers.
- Avoid loading all branch orders in one request.
- Use aggregate reporting queries.
- Cache safe organization-level settings.
- Invalidate cache when branch configuration changes.
- Process large reports asynchronously.
- Use queues for appropriate notifications.
- Protect branch switching from expensive full-page reloads where practical.

## 20.2 Reporting Optimization

Consolidated reports should use appropriate aggregation strategies.

Where necessary, introduce summary tables or scheduled aggregates.

Financial source records remain authoritative.

## 20.3 Scale Considerations

The initial architecture remains a Laravel modular monolith with a shared MySQL database.

Do not introduce separate databases or microservices for each branch in the MVP.

---

# 21. TESTING REQUIREMENTS

## 21.1 Functional Tests

- Create branch.
- Update branch.
- Activate branch.
- Suspend branch.
- Close branch.
- Assign staff.
- Revoke staff.
- Switch branch.
- Publish menu.
- Configure branch pricing.
- Configure operating hours.
- Generate branch reports.
- Generate consolidated reports.
- Transfer stock between branches.

## 21.2 Tenant Isolation Tests

- Tenant A cannot access Tenant B branches.
- Tenant A cannot access Tenant B branch users.
- Tenant A cannot access Tenant B orders.
- Tenant A cannot access Tenant B inventory.
- Tenant A cannot access Tenant B financial reports.

## 21.3 Branch Isolation Tests

- Branch A cashier cannot view Branch B cashier records.
- Branch A waiter cannot access Branch B tables.
- Branch A inventory manager cannot adjust Branch B stock without authorization.
- Branch A staff cannot change Branch B prices without authorization.

## 21.4 Financial Tests

- Branch sales are correctly consolidated.
- Refunds are not double-counted.
- Discounts are correctly reported.
- Different currencies are not silently combined.
- Historical order prices remain unchanged.
- Branch payment records reconcile correctly.

## 21.5 Concurrency Tests

- Branch order numbers remain unique.
- Concurrent stock transfers do not corrupt balances.
- Concurrent branch settings updates are handled safely.
- Simultaneous menu publication does not create inconsistent branch availability.

---

# 22. ACCEPTANCE CRITERIA

| ID | Requirement |
|---|---|
| MBR-001 | A tenant can create multiple branches within its subscription allowance |
| MBR-002 | Every branch belongs to one tenant |
| MBR-003 | Branch profiles can be managed |
| MBR-004 | Branch lifecycle statuses are supported |
| MBR-005 | Branch-specific staff assignments are supported |
| MBR-006 | Users can have multiple branch assignments |
| MBR-007 | Branch-specific permissions are enforced |
| MBR-008 | Authorized users can switch branches |
| MBR-009 | Central users can view permitted branch summaries |
| MBR-010 | Branch menus can inherit shared menu definitions |
| MBR-011 | Branch-specific menu availability is supported |
| MBR-012 | Branch-specific pricing is supported |
| MBR-013 | Historical order snapshots remain unchanged |
| MBR-014 | Branch-specific tables and QR codes are supported |
| MBR-015 | Orders are associated with the correct branch |
| MBR-016 | Cashier shifts are branch-scoped |
| MBR-017 | Branch payment configurations are supported |
| MBR-018 | Branch inventory is independently tracked |
| MBR-019 | Inter-branch stock transfers are supported |
| MBR-020 | Stock transfers preserve ledger integrity |
| MBR-021 | Branch-level reports are available |
| MBR-022 | Consolidated reports are available |
| MBR-023 | Branch performance comparison is available |
| MBR-024 | Subscription branch limits are enforced |
| MBR-025 | Branch settings support explicit inheritance and overrides |
| MBR-026 | Branch activities are auditable |
| MBR-027 | Tenant isolation is enforced |
| MBR-028 | Branch access is permission-controlled |
| MBR-029 | Branch operations work on supported mobile devices |
| MBR-030 | Historical branch data remains available after closure |

---

# 23. IMPLEMENTATION ROADMAP

## Phase 1 — Branch Foundation

- Branch registration.
- Branch profile.
- Branch lifecycle.
- Branch selection.
- Branch-aware queries.
- Branch permissions.

## Phase 2 — Staff and Menu Management

- Staff assignments.
- Branch-specific roles.
- Shared menu catalogue.
- Branch menu availability.
- Branch pricing.
- Menu publication.

## Phase 3 — Operational Integration

- Branch tables.
- Branch QR codes.
- POS.
- Orders.
- Cashier shifts.
- Branch payments.

## Phase 4 — Inventory and Reporting

- Branch stock.
- Stock transfers.
- Branch inventory reports.
- Consolidated reporting.
- Branch comparisons.

## Phase 5 — Advanced Central Management

- Advanced permissions.
- Regional management.
- Central procurement.
- Advanced dashboards.
- Branch subscription controls.

---

# 24. MVP SCOPE

Recommended initial multi-branch release:

1. Multiple branches per tenant.
2. Branch profiles.
3. Branch switching.
4. Branch-specific staff assignments.
5. Branch-level permissions.
6. Branch-scoped orders.
7. Branch-scoped tables and QR codes.
8. Branch-level sales reports.
9. Consolidated sales reports.
10. Subscription branch limits.

Advanced procurement, regional hierarchies and complex central inventory workflows may be introduced later.

---

# 25. FUTURE ENHANCEMENTS

- Regional manager hierarchy.
- Franchise management.
- Central warehouse.
- Advanced procurement.
- Branch budget management.
- Automated branch performance alerts.
- Centralized promotions.
- Branch-level customer loyalty.
- Inter-branch employee scheduling.
- Advanced financial consolidation.
- Franchise royalty reporting.
- Branch expansion analytics.

---

# 26. OPEN IMPLEMENTATION DECISIONS

1. Maximum branches per subscription plan.
2. Whether branch creation requires platform approval.
3. Whether users can work at multiple branches during the same shift.
4. Whether shared menus are mandatory or optional.
5. How central price changes affect existing branch overrides.
6. Whether payment accounts are configured centrally or per branch.
7. Whether central procurement is included in the MVP.
8. Whether cross-branch transfers require two-sided approval.
9. How branch closures affect outstanding subscriptions.
10. Whether a future regional management hierarchy is required.
11. Whether branches may operate in different currencies.
12. Which consolidated financial reports are included in each subscription tier.

---

# 27. FINAL DESIGN PRINCIPLES

- A tenant represents one restaurant organization.
- A branch represents one physical operating location.
- Branch data must be isolated within the tenant.
- Central management must use explicit permissions.
- Branch users must not automatically access other branches.
- Shared menus must support branch-specific overrides.
- Orders and payments must retain branch ownership.
- Stock transfers must be traceable.
- Consolidated reports must not double-count financial activity.
- Branch closure must preserve historical records.
- Subscription limits must be configurable.
- The architecture should support expansion without introducing unnecessary microservices.

---

# 28. DOCUMENT APPROVAL

| Role | Name | Signature | Date |
|---|---|---|---|
| Product Owner | | | |
| Technical Lead | | | |
| Operations Reviewer | | | |
| Finance Reviewer | | | |

**End of Document SS-MBR-028**
