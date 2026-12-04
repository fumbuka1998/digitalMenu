# SAOLASERVE
## DOCUMENT 01: SOFTWARE REQUIREMENTS SPECIFICATION

**Project:** TamuTap — Multi-Tenant Restaurant Management SaaS

**Document ID:** SS-SRS-001

**Version:** 1.0

**Document Status:** Baseline Specification — Proposed for Development

**Product Type:** Software as a Service (SaaS)

**Initial Market:** Tanzania

**Target Users:** Restaurant owners, managers, cashiers, waiters, kitchen staff, bar staff and hospitality businesses.

**Technology Baseline:** Laravel, MySQL, Bootstrap 5, JavaScript, jQuery, AJAX

---

## DOCUMENT CONTROL

| Field | Value |
|---|---|
| Document Title | Software Requirements Specification |
| Document ID | SS-SRS-001 |
| Product Name | TamuTap |
| Version | 1.0 |
| Status | Baseline |
| Prepared For | TamuTap Product Development |
| System Type | Multi-Tenant Restaurant SaaS |
| Primary Platform | Web Application |
| UI Framework | Bootstrap 5 |
| Backend Framework | Laravel |
| Database | MySQL |
| Document Owner | Product Development Team |
| Date | 18 November 2026 |

### Revision history

| Version | Date | Description |
|---|---|---|
| 1.0 | 18 November 2026 | Initial requirements baseline |

### Document purpose

This document defines what TamuTap must do, who will use it, how the system should behave, what constraints must be observed and how the completed system will be evaluated.

This document does not prescribe every internal implementation detail. Those details will be defined in subsequent architecture, database, UI/UX and API documents.

---

# 1. INTRODUCTION

## 1.1 Background

Many restaurant businesses operate through disconnected processes involving paper menus, manual order-taking, cash-based sales records, handwritten kitchen tickets, spreadsheets, standalone POS terminals and separate inventory records.

These approaches create operational challenges, including:

- Slow order processing.
- Incorrect orders.
- Lost kitchen tickets.
- Poor communication between service staff and kitchen staff.
- Difficult table management.
- Limited visibility into restaurant sales.
- Inaccurate stock tracking.
- Difficult cashier accountability.
- Limited sales analysis.
- Poor customer ordering experiences.
- Difficulty managing multiple restaurant branches.
- High cost of acquiring and maintaining separate systems.

TamuTap is proposed as a unified restaurant operations platform that combines digital menu management, QR ordering, point of sale, kitchen operations, payments, inventory, reporting and restaurant administration.

The system will be developed as a multi-tenant SaaS platform, allowing multiple restaurant businesses to use the same platform while maintaining logical data isolation and independent business operations.

## 1.2 Product vision

TamuTap aims to become a reliable, affordable and modern restaurant operating platform that enables hospitality businesses to manage daily operations from a single digital system.

The platform should reduce manual processes, improve service speed, improve operational visibility, enhance customer ordering experiences and provide restaurant owners with meaningful business information.

## 1.3 Product mission

To simplify restaurant operations through an accessible, integrated and affordable digital platform that supports restaurant growth, operational accountability and customer experience.

## 1.4 Problem statement

Restaurants need a practical way to manage orders, tables, menus, payments, kitchen operations and business performance without depending on multiple disconnected applications or expensive enterprise systems.

TamuTap addresses this problem by providing a unified restaurant management platform with digital ordering, operational POS, kitchen workflows, branch management, inventory and analytics.

## 1.5 Proposed solution

TamuTap will provide:

- Multi-tenant restaurant onboarding.
- Restaurant and branch management.
- Menu management.
- QR-based digital menus.
- QR-based customer ordering.
- Restaurant POS.
- Table and floor management.
- Order management.
- Kitchen Display System.
- Bar Display System.
- Payment recording.
- Receipt printing.
- Cashier shifts.
- Sales analytics.
- Inventory management.
- Recipe costing.
- Procurement.
- Expense management.
- Customer management.
- Reservation management.
- Subscription management.
- SaaS platform administration.

The system will be implemented progressively, with core ordering and POS functionality prioritized before advanced inventory and integrations.

---

# 2. PRODUCT OBJECTIVES

## 2.1 Primary objectives

TamuTap shall:

1. Enable restaurant businesses to digitize their menus.
2. Allow customers to access menus through QR codes.
3. Enable customers to place orders using smartphones.
4. Allow restaurant staff to manage orders through a POS.
5. Provide real-time kitchen order visibility.
6. Enable table and service area management.
7. Support multiple payment methods.
8. Support cashier accountability.
9. Provide sales and operational reporting.
10. Enable restaurants to manage inventory.
11. Support multiple branches.
12. Provide centralized restaurant administration.
13. Enable SaaS subscription management.
14. Support tenant isolation.
15. Provide an affordable commercial SaaS platform suitable for Tanzania.
16. Support future expansion into East African and international markets.

## 2.2 Business objectives

The platform should support:

- Recurring subscription revenue.
- Restaurant onboarding.
- Subscription upgrades.
- Paid setup services.
- QR stand and printing services.
- Restaurant training.
- Support services.
- Future integrations.
- Multi-branch enterprise subscriptions.

## 2.3 Operational objectives

The platform should help restaurants:

- Reduce order errors.
- Improve order processing.
- Improve kitchen communication.
- Improve cashier accountability.
- Improve sales visibility.
- Improve table utilization.
- Reduce manual reporting.
- Improve stock visibility.
- Improve operational efficiency.

These are target business outcomes and must be evaluated during pilot deployment rather than assumed to be achieved automatically.

---

# 3. PRODUCT SCOPE

## 3.1 In-scope functionality

The initial product architecture shall include the following business domains.

| Module | Description | Priority |
|---|---|---|
| SaaS administration | Platform management and tenant control | Critical |
| Tenant management | Restaurant business onboarding | Critical |
| Authentication | Login and access control | Critical |
| RBAC | Roles and permissions | Critical |
| Restaurant management | Restaurant profiles and settings | Critical |
| Branch management | Multiple restaurant locations | Critical |
| Staff management | Staff and access management | Critical |
| Menu management | Categories, items, prices and availability | Critical |
| Modifiers | Item customization and add-ons | Critical |
| Tables | Restaurant table and service area management | Critical |
| QR management | Table QR generation and management | Critical |
| Public menu | Customer digital menu | Critical |
| Customer ordering | QR order submission | Critical |
| Order management | Order workflow | Critical |
| POS | Restaurant sales operations | Critical |
| Kitchen display | Kitchen order management | Critical |
| Bar display | Beverage station operations | High |
| Payment management | Payment recording and reconciliation | Critical |
| Receipt printing | Customer and kitchen receipts | Critical |
| Cashier shifts | Cash management and accountability | High |
| Analytics | Sales and operational reports | Critical |
| Inventory | Stock management | High |
| Recipe costing | Ingredient consumption and costing | High |
| Procurement | Purchase orders and receiving | High |
| Expense management | Restaurant operational expenses | Medium |
| Customer management | Customer records and history | Medium |
| Reservations | Table reservations | Medium |
| Notifications | Operational notifications | High |
| Subscription management | SaaS billing and plan enforcement | Critical |
| Audit logging | Operational accountability | Critical |
| API | Future integration and mobile support | High |
| PWA | Mobile installation experience | High |

## 3.2 MVP scope

The first commercial MVP shall focus on:

- Platform administrator.
- Tenant registration.
- Tenant isolation.
- Restaurant setup.
- Branch setup.
- Staff management.
- Role-based permissions.
- Menu categories.
- Menu items.
- Modifiers.
- Item availability.
- Table management.
- QR code generation.
- Public QR menu.
- Customer cart.
- Customer order submission.
- Order management.
- Dine-in POS.
- Takeaway POS.
- Counter orders.
- Kitchen Display System.
- Basic bar station routing.
- Cash payment.
- Manual mobile money payment recording.
- Payment records.
- Basic discounts.
- Receipt printing.
- Cashier shifts.
- Basic analytics.
- Subscription plans.
- Tenant feature restrictions.
- Audit logging.
- Security testing.
- Deployment.

## 3.3 Post-MVP scope

The following functionality may be implemented after the MVP has been validated:

- Advanced inventory.
- Recipe costing.
- Automated ingredient consumption.
- Purchase orders.
- Supplier management.
- Advanced stock transfers.
- Stock counts.
- Reservations.
- Loyalty.
- Delivery integrations.
- Customer marketing.
- WhatsApp automation.
- Automated mobile money integrations.
- Fiscal receipt integrations.
- Advanced AI analytics.
- Demand forecasting.
- Offline POS.
- Native mobile applications.
- Advanced multi-branch analytics.
- Franchise management.

## 3.4 Out-of-scope for initial MVP

Unless separately approved, the initial MVP will not include:

- Payroll.
- Accounting ledger replacement.
- HR management.
- Employee biometric attendance.
- Full delivery fleet management.
- Automated rider dispatch.
- Hotel room management.
- General ERP functionality.
- Banking infrastructure.
- Payment processing infrastructure owned by TamuTap.
- Guaranteed regulatory fiscal receipt compliance without approved integrations.
- Full offline transactional POS.
- Native Android and iOS applications.

---

# 4. STAKEHOLDERS

## 4.1 SaaS platform owner

The platform owner manages the overall TamuTap platform.

Responsibilities:

- Manage tenants.
- Manage subscriptions.
- Manage platform users.
- Manage platform configuration.
- Manage support.
- Monitor platform activity.
- Manage commercial plans.
- Monitor SaaS revenue.

## 4.2 Restaurant owner

Responsibilities:

- Manage restaurant information.
- Manage branches.
- Manage restaurant staff.
- Manage menus.
- Manage tables.
- Manage business settings.
- Manage subscriptions.
- View reports.
- Manage restaurant operations.

## 4.3 Restaurant manager

Responsibilities:

- Manage daily restaurant operations.
- Monitor orders.
- Manage staff operations.
- Monitor sales.
- Manage tables.
- Monitor kitchen operations.
- Manage permitted business settings.

## 4.4 Branch manager

Responsibilities:

- Manage branch operations.
- Monitor branch orders.
- Manage branch staff where authorized.
- Monitor branch sales.
- Monitor tables.
- Monitor kitchen workflow.

## 4.5 Cashier

Responsibilities:

- Create POS orders.
- Manage permitted orders.
- Process payment records.
- Print receipts.
- Manage cashier shifts.
- Record permitted discounts.
- Close orders.

## 4.6 Waiter

Responsibilities:

- Create customer orders.
- Assign tables.
- Add items.
- Add notes.
- Send orders to kitchen.
- Monitor order status.
- Request bills.
- Manage assigned tables.

## 4.7 Kitchen staff

Responsibilities:

- View assigned kitchen orders.
- Accept orders.
- Prepare orders.
- Update item statuses.
- Mark items ready.

## 4.8 Bar staff

Responsibilities:

- View beverage orders.
- Prepare beverages.
- Update beverage statuses.
- Mark orders ready.

## 4.9 Inventory manager

Responsibilities:

- Manage stock.
- Record stock receipts.
- Record adjustments.
- Manage stock counts.
- Manage suppliers.
- Manage inventory transfers.
- Manage purchase orders where authorized.

## 4.10 Accountant

Responsibilities:

- View financial reports.
- View payment reports.
- View expenses.
- View cashier reports.
- Export permitted financial information.

## 4.11 Auditor

Responsibilities:

- View permitted historical records.
- View audit logs.
- Review financial transactions.
- Review operational activity.

Auditors must not modify operational records unless explicitly granted additional permissions.

## 4.12 Customer

Responsibilities:

- View digital menus.
- Select items.
- Customize items.
- Place orders.
- Track orders.
- Review order confirmation.

Customer registration must not be mandatory for basic QR ordering.

---

# 5. USER ROLES AND ACCESS CONTROL

## 5.1 Role-based access control

TamuTap shall implement configurable role-based access control.

Permissions must be granular.

The system shall not rely exclusively on role names.

## 5.2 Platform roles

| Role | Description |
|---|---|
| Super Administrator | Full platform administration |
| Platform Support | Authorized tenant support |
| Platform Finance | Subscription and platform billing administration |
| Platform Auditor | Platform audit access |

## 5.3 Tenant roles

| Role | Description |
|---|---|
| Owner | Full restaurant administration |
| Administrator | Restaurant administration |
| Manager | Restaurant operational management |
| Branch Manager | Branch operations |
| Cashier | POS and cashier operations |
| Waiter | Table and order operations |
| Kitchen Staff | Kitchen order operations |
| Bar Staff | Beverage order operations |
| Inventory Manager | Stock and procurement |
| Accountant | Financial reporting |
| Auditor | Read-only audit access |

## 5.4 Permission requirements

The system shall:

- Allow permissions to be assigned to roles.
- Allow roles to be assigned to staff.
- Support branch restrictions.
- Support tenant restrictions.
- Prevent unauthorized operations.
- Record permission changes.
- Support user deactivation.
- Support access revocation.
- Support branch-specific access.

## 5.5 Authorization requirements

All protected operations must be authorized server-side.

Authorization must apply to:
- Web routes.
- AJAX routes.
- API routes.
- File downloads.
- Reports.
- Background jobs.
- WebSocket channels.

---

# 6. SYSTEM CONTEXT

## 6.1 System overview

TamuTap will consist of the following logical applications.

1. SaaS Platform Administration.
2. Restaurant Administration.
3. POS Application.
4. Kitchen Display Application.
5. Bar Display Application.
6. Customer Digital Menu.
7. Customer Order Tracking.
8. API and Integration Layer.

These applications will share a common backend and database architecture, while maintaining appropriate access boundaries.

## 6.2 System context diagram

```mermaid
flowchart TD
    A[TamuTap Platform]

    B[SaaS Administrator]
    C[Restaurant Owner]
    D[Restaurant Staff]
    E[Customer]
    F[Kitchen Staff]
    G[Bar Staff]
    H[External Payment Providers]
    I[External Notification Providers]
    J[Future Fiscal Integration]

    B --> A
    C --> A
    D --> A
    E --> A
    F --> A
    G --> A
    H --> A
    I --> A
    J --> A
```

## 6.3 Application access

| Application | Primary users |
|---|---|
| Platform Admin | SaaS administrators |
| Restaurant Dashboard | Owners and managers |
| POS | Cashiers and authorized staff |
| Kitchen Display | Kitchen staff |
| Bar Display | Bar staff |
| Customer Menu | Customers |
| Customer Tracking | Customers |
| API | Authorized integrations |

---

# 7. FUNCTIONAL REQUIREMENTS

Functional requirements shall be identified using the `SS-FR` identifier.

Priority definitions:

- **M — Must:** Required for the intended release.
- **S — Should:** Important, but may be phased.
- **C — Could:** Optional or future enhancement.

---

## 7.1 Authentication and account management

### SS-FR-AUTH-001 — User login

The system shall allow authorized users to log in using their registered credentials.

<text color="success" weight="semibold">Priority: M</text>

### SS-FR-AUTH-002 — User logout

The system shall allow users to securely log out.

### SS-FR-AUTH-003 — Password reset

The system shall provide a secure password reset mechanism.

### SS-FR-AUTH-004 — Password security

The system shall store passwords using secure password hashing.

### SS-FR-AUTH-005 — Account status

The system shall support active and inactive user accounts.

### SS-FR-AUTH-006 — Login rate limiting

The system shall limit repeated failed login attempts.

### SS-FR-AUTH-007 — Session management

The system shall allow authorized administrators to revoke user sessions where appropriate.

### SS-FR-AUTH-008 — User invitation

Authorized administrators shall be able to invite staff members.

### SS-FR-AUTH-009 — Email verification

The system shall support email verification where required.

### SS-FR-AUTH-010 — MFA

The system should support multi-factor authentication for sensitive accounts.

---

## 7.2 SaaS tenant management

### SS-FR-TEN-001 — Tenant registration

The system shall allow authorized platform administrators to create tenants.

### SS-FR-TEN-002 — Tenant onboarding

The system shall provide tenant onboarding functionality.

### SS-FR-TEN-003 — Tenant status

The system shall support tenant statuses:
- Active.
- Trial.
- Suspended.
- Expired.
- Pending.
- Cancelled.

### SS-FR-TEN-004 — Tenant management

The platform administrator shall be able to view and manage tenants.

### SS-FR-TEN-005 — Tenant isolation

The system shall enforce tenant isolation across tenant-owned data.

### SS-FR-TEN-006 — Tenant suspension

The system shall support tenant suspension.

### SS-FR-TEN-007 — Tenant restoration

The system shall support tenant restoration.

### SS-FR-TEN-008 — Tenant reporting

The platform administrator shall be able to view tenant statistics.

### SS-FR-TEN-009 — Tenant onboarding progress

The system shall track restaurant onboarding progress.

### SS-FR-TEN-010 — Tenant support

The system shall support platform-level tenant support.

---

## 7.3 Restaurant management

### SS-FR-REST-001 — Restaurant creation

The system shall allow authorized users to create restaurant profiles.

### SS-FR-REST-002 — Restaurant information

The system shall store restaurant information, including:
- Name.
- Description.
- Logo.
- Contact information.
- Address.
- Website.
- Social media.

### SS-FR-REST-003 — Restaurant settings

The system shall support restaurant configuration.

### SS-FR-REST-004 — Business hours

The system shall allow restaurant owners to configure business hours.

### SS-FR-REST-005 — Restaurant branding

The system shall allow restaurant owners to configure restaurant branding.

### SS-FR-REST-006 — Currency

The system shall support configurable restaurant currencies.

### SS-FR-REST-007 — Timezone

The system shall support restaurant and branch timezone configuration.

### SS-FR-REST-008 — Tax configuration

The system shall support configurable tax settings.

### SS-FR-REST-009 — Service charge

The system shall support configurable service charge rules.

### SS-FR-REST-010 — Restaurant status

The system shall support restaurant operational status.

---

## 7.4 Branch management

### SS-FR-BR-001 — Branch creation

Authorized users shall be able to create restaurant branches.

### SS-FR-BR-002 — Branch information

The system shall store branch details.

### SS-FR-BR-003 — Branch settings

The system shall allow branch-specific settings.

### SS-FR-BR-004 — Branch users

The system shall allow authorized staff to be assigned to branches.

### SS-FR-BR-005 — Branch switching

The system shall allow authorized users to switch between branches.

### SS-FR-BR-006 — Branch restrictions

The system shall restrict staff access according to assigned branches.

### SS-FR-BR-007 — Branch reports

The system shall support branch-specific reports.

### SS-FR-BR-008 — Branch menu availability

The system shall support branch-specific menu availability.

### SS-FR-BR-009 — Branch pricing

The system should support branch-specific menu prices.

### SS-FR-BR-010 — Branch status

The system shall support branch operational status.

---

## 7.5 Staff management

### SS-FR-STAFF-001 — Staff creation

Authorized users shall be able to create staff accounts.

### SS-FR-STAFF-002 — Staff assignment

Staff shall be assignable to restaurants and branches.

### SS-FR-STAFF-003 — Staff roles

Staff shall be assigned configurable roles.

### SS-FR-STAFF-004 — Staff permissions

Staff permissions shall be configurable.

### SS-FR-STAFF-005 — Staff activation

Authorized administrators shall be able to activate or deactivate staff.

### SS-FR-STAFF-006 — Staff history

The system shall maintain staff activity records where appropriate.

### SS-FR-STAFF-007 — Staff invitations

The system shall support staff invitation workflows.

### SS-FR-STAFF-008 — Staff branch access

Staff access shall be limited to authorized branches.

### SS-FR-STAFF-009 — Permission changes

Permission changes shall be recorded in audit logs.

---

## 7.6 Menu management

### SS-FR-MENU-001 — Category creation

Authorized users shall be able to create menu categories.

### SS-FR-MENU-002 — Category editing

Authorized users shall be able to edit categories.

### SS-FR-MENU-003 — Category ordering

The system shall support category ordering.

### SS-FR-MENU-004 — Category status

The system shall support category activation and deactivation.

### SS-FR-MENU-005 — Item creation

Authorized users shall be able to create menu items.

### SS-FR-MENU-006 — Item editing

Authorized users shall be able to edit menu items.

### SS-FR-MENU-007 — Item pricing

The system shall support menu item pricing.

### SS-FR-MENU-008 — Item descriptions

The system shall support menu item descriptions.

### SS-FR-MENU-009 — Item images

The system shall support menu item images.

### SS-FR-MENU-010 — Item availability

The system shall support item availability management.

### SS-FR-MENU-011 — Item search

The system shall support item search.

### SS-FR-MENU-012 — Item categories

Menu items shall belong to appropriate menu categories.

### SS-FR-MENU-013 — Branch availability

Menu items shall support branch-specific availability.

### SS-FR-MENU-014 — Item variants

The system shall support item variants.

### SS-FR-MENU-015 — Item modifiers

The system shall support modifier assignment.

### SS-FR-MENU-016 — Scheduled availability

The system should support scheduled menu availability.

### SS-FR-MENU-017 — Featured items

The system shall support featured menu items.

### SS-FR-MENU-018 — Sold-out status

The system shall allow menu items to be marked sold out.

### SS-FR-MENU-019 — Bulk management

The system should support bulk menu management.

### SS-FR-MENU-020 — Historical pricing

Historical order prices shall not be changed by menu price updates.

---

## 7.7 Modifier management

### SS-FR-MOD-001 — Modifier group creation

Authorized users shall be able to create modifier groups.

### SS-FR-MOD-002 — Modifier creation

Authorized users shall be able to create modifiers.

### SS-FR-MOD-003 — Modifier pricing

The system shall support additional modifier prices.

### SS-FR-MOD-004 — Modifier selection rules

The system shall support minimum and maximum selection rules.

### SS-FR-MOD-005 — Required modifiers

The system shall support required modifier groups.

### SS-FR-MOD-006 — Optional modifiers

The system shall support optional modifier groups.

### SS-FR-MOD-007 — Modifier availability

The system shall support modifier availability.

### SS-FR-MOD-008 — Modifier validation

The system shall validate modifier selection rules.

### SS-FR-MOD-009 — Modifier snapshots

Orders shall preserve modifier information and prices.

### SS-FR-MOD-010 — Modifier ordering

The system shall support modifier sorting.

---

## 7.8 Table and floor management

### SS-FR-TABLE-001 — Service area creation

Authorized users shall be able to create service areas.

### SS-FR-TABLE-002 — Table creation

Authorized users shall be able to create restaurant tables.

### SS-FR-TABLE-003 — Table information

The system shall store table name, number, capacity and service area.

### SS-FR-TABLE-004 — Table status

The system shall support table status management.

### SS-FR-TABLE-005 — Table assignment

The system shall allow orders to be associated with tables.

### SS-FR-TABLE-006 — Table order

The system shall allow authorized users to view table orders.

### SS-FR-TABLE-007 — Table transfer

The system shall support order transfer between tables.

### SS-FR-TABLE-008 — Table merge

The system should support table merging where appropriate.

### SS-FR-TABLE-009 — Table bill

The system shall support table bill generation.

### SS-FR-TABLE-010 — Table closure

The system shall support table closure after settlement according to configured rules.

### SS-FR-TABLE-011 — Table duration

The system shall display table occupancy duration where appropriate.

### SS-FR-TABLE-012 — Table filtering

The system shall allow tables to be filtered by service area and status.

---

## 7.9 QR code management

### SS-FR-QR-001 — QR generation

The system shall generate unique QR codes for tables.

### SS-FR-QR-002 — QR assignment

QR codes shall be associated with appropriate restaurant tables.

### SS-FR-QR-003 — QR resolution

QR codes shall resolve the appropriate tenant, restaurant, branch and table.

### SS-FR-QR-004 — QR download

Authorized users shall be able to download QR codes.

### SS-FR-QR-005 — QR printing

Authorized users shall be able to print QR codes.

### SS-FR-QR-006 — QR regeneration

Authorized users shall be able to regenerate QR codes.

### SS-FR-QR-007 — QR revocation

Authorized users shall be able to revoke QR codes.

### SS-FR-QR-008 — QR sheets

The system shall support multiple QR codes in printable sheets.

### SS-FR-QR-009 — QR branding

The system should support branded QR layouts.

### SS-FR-QR-010 — QR security

QR identifiers shall not expose sensitive internal information.

---

## 7.10 Customer digital menu

### SS-FR-PMENU-001 — Public menu

The system shall provide a public restaurant menu.

### SS-FR-PMENU-002 — Menu branding

The public menu shall display restaurant branding.

### SS-FR-PMENU-003 — Category navigation

Customers shall be able to navigate menu categories.

### SS-FR-PMENU-004 — Item search

Customers shall be able to search menu items.

### SS-FR-PMENU-005 — Item details

Customers shall be able to view menu item details.

### SS-FR-PMENU-006 — Item modifiers

Customers shall be able to select available modifiers.

### SS-FR-PMENU-007 — Item availability

The menu shall display item availability.

### SS-FR-PMENU-008 — Cart

Customers shall be able to add items to a cart.

### SS-FR-PMENU-009 — Quantity

Customers shall be able to modify item quantities.

### SS-FR-PMENU-010 — Cart removal

Customers shall be able to remove cart items.

### SS-FR-PMENU-011 — Order notes

Customers shall be able to add order notes where permitted.

### SS-FR-PMENU-012 — Checkout

Customers shall be able to submit orders.

### SS-FR-PMENU-013 — QR table context

The menu shall preserve the table context when opened through table QR codes.

### SS-FR-PMENU-014 — Order confirmation

The system shall provide order confirmation.

### SS-FR-PMENU-015 — Order tracking

Customers shall be able to track order status through an appropriate public interface.

### SS-FR-PMENU-016 — Price validation

The server shall validate all prices and selections.

### SS-FR-PMENU-017 — Duplicate submission protection

The system shall prevent duplicate order submission.

### SS-FR-PMENU-018 — Responsive menu

The public menu shall be responsive.

### SS-FR-PMENU-019 — Customer registration

The system shall not require mandatory customer registration for basic QR ordering.

### SS-FR-PMENU-020 — Menu publication

Authorized users shall control public menu publication.

---

## 7.11 Order management

### SS-FR-ORD-001 — Order creation

The system shall support order creation.

### SS-FR-ORD-002 — Order types

The system shall support:
- Dine-in.
- Takeaway.
- Counter service.

### SS-FR-ORD-003 — Order number

The system shall generate unique order numbers.

### SS-FR-ORD-004 — Order items

The system shall support order items.

### SS-FR-ORD-005 — Item modifiers

The system shall preserve item modifiers.

### SS-FR-ORD-006 — Order notes

The system shall support order notes.

### SS-FR-ORD-007 — Order status

The system shall support order status management.

### SS-FR-ORD-008 — Order history

The system shall preserve order history.

### SS-FR-ORD-009 — Order cancellation

The system shall support authorized order cancellation.

### SS-FR-ORD-010 — Cancellation reason

The system shall record cancellation reasons.

### SS-FR-ORD-011 — Order search

Authorized users shall be able to search orders.

### SS-FR-ORD-012 — Order filters

The system shall support order filtering.

### SS-FR-ORD-013 — Order source

The system shall identify order source.

### SS-FR-ORD-014 — Order snapshots

Orders shall preserve relevant historical information.

### SS-FR-ORD-015 — Order transaction

Order creation shall be transactionally consistent.

### SS-FR-ORD-016 — Idempotency

The system shall prevent duplicate order creation caused by repeated requests.

### SS-FR-ORD-017 — Order modifications

The system shall support authorized order modifications according to status and policy.

### SS-FR-ORD-018 — Order status history

The system shall record order status history.

### SS-FR-ORD-019 — Order payment status

The system shall track payment status independently from operational order status.

### SS-FR-ORD-020 — Order completion

The system shall support order completion according to configured workflow rules.

---

## 7.12 POS

### SS-FR-POS-001 — POS access

Authorized staff shall be able to access the POS.

### SS-FR-POS-002 — POS order creation

The POS shall support order creation.

### SS-FR-POS-003 — POS dine-in

The POS shall support dine-in orders.

### SS-FR-POS-004 — POS takeaway

The POS shall support takeaway orders.

### SS-FR-POS-005 — POS counter

The POS shall support counter orders.

### SS-FR-POS-006 — POS product search

The POS shall support menu item search.

### SS-FR-POS-007 — POS categories

The POS shall support category navigation.

### SS-FR-POS-008 — POS modifiers

The POS shall support modifier selection.

### SS-FR-POS-009 — POS quantity

The POS shall support quantity modification.

### SS-FR-POS-010 — POS discounts

The POS shall support authorized discounts.

### SS-FR-POS-011 — POS notes

The POS shall support item and order notes.

### SS-FR-POS-012 — POS table

The POS shall support table selection.

### SS-FR-POS-013 — POS orders

The POS shall support existing order management.

### SS-FR-POS-014 — POS bill splitting

The POS should support bill splitting.

### SS-FR-POS-015 — POS payment

The POS shall support payment recording.

### SS-FR-POS-016 — POS receipt

The POS shall support receipt printing.

### SS-FR-POS-017 — POS order cancellation

The POS shall support authorized order cancellation.

### SS-FR-POS-018 — POS refund

The POS shall support authorized refund recording.

### SS-FR-POS-019 — POS shifts

The POS shall support cashier shifts.

### SS-FR-POS-020 — POS responsiveness

The POS shall support desktop, tablet and appropriate mobile devices.

### SS-FR-POS-021 — POS keyboard

The POS should support useful keyboard shortcuts.

### SS-FR-POS-022 — POS held orders

The POS should support held orders where appropriate.

### SS-FR-POS-023 — POS table transfer

The POS shall support table transfer where authorized.

### SS-FR-POS-024 — POS payment integrity

The POS shall validate payment operations server-side.

### SS-FR-POS-025 — POS price integrity

The POS shall calculate prices server-side.

---

## 7.13 Kitchen Display System

### SS-FR-KDS-001 — Kitchen display

The system shall provide a dedicated kitchen display.

### SS-FR-KDS-002 — Kitchen order visibility

Kitchen staff shall view assigned orders.

### SS-FR-KDS-003 — Kitchen routing

The system shall route items to appropriate preparation stations.

### SS-FR-KDS-004 — Kitchen statuses

The system shall support kitchen statuses.

### SS-FR-KDS-005 — Item status

The system shall support item-level status updates.

### SS-FR-KDS-006 — Order timers

The system shall display order elapsed time.

### SS-FR-KDS-007 — Kitchen notes

The system shall display preparation notes.

### SS-FR-KDS-008 — Kitchen alerts

The system shall provide new order alerts.

### SS-FR-KDS-009 — Kitchen ready

The system shall support ready status.

### SS-FR-KDS-010 — Kitchen completion

The system shall support completion status.

### SS-FR-KDS-011 — Kitchen filtering

The system shall support station filtering.

### SS-FR-KDS-012 — Kitchen priority

The system should support priority orders.

### SS-FR-KDS-013 — Kitchen synchronization

The system shall synchronize state after reconnection.

### SS-FR-KDS-014 — Kitchen access

Kitchen staff shall not access unauthorized financial functions.

### SS-FR-KDS-015 — Kitchen audit

Kitchen status updates shall be recorded.

---

## 7.14 Bar Display

### SS-FR-BAR-001 — Bar display

The system shall support a dedicated bar display.

### SS-FR-BAR-002 — Bar routing

The system shall route appropriate items to bar stations.

### SS-FR-BAR-003 — Bar statuses

The system shall support beverage preparation statuses.

### SS-FR-BAR-004 — Bar order visibility

Bar staff shall view assigned beverage orders.

### SS-FR-BAR-005 — Bar notes

The system shall display beverage preparation notes.

### SS-FR-BAR-006 — Bar timers

The system shall support preparation timers.

### SS-FR-BAR-007 — Bar ready

The system shall support ready notifications.

### SS-FR-BAR-008 — Bar filtering

The system shall support bar station filtering.

---

## 7.15 Payments

### SS-FR-PAY-001 — Payment recording

The system shall support payment recording.

### SS-FR-PAY-002 — Cash

The system shall support cash payments.

### SS-FR-PAY-003 — Manual mobile money

The system shall support manual mobile money payment records.

### SS-FR-PAY-004 — Payment reference

The system shall support payment references.

### SS-FR-PAY-005 — Payment status

The system shall track payment status.

### SS-FR-PAY-006 — Multiple payments

The system should support multiple payment transactions per order.

### SS-FR-PAY-007 — Partial payments

The system shall support partial payment recording where permitted.

### SS-FR-PAY-008 — Refunds

The system shall support authorized refunds.

### SS-FR-PAY-009 — Refund history

The system shall preserve refund history.

### SS-FR-PAY-010 — Payment reconciliation

The system shall support payment reconciliation.

### SS-FR-PAY-011 — Payment audit

Payment operations shall be audited.

### SS-FR-PAY-012 — Payment integrity

Payment records shall be transactionally consistent.

### SS-FR-PAY-013 — Duplicate protection

The system shall prevent duplicate payment recording.

### SS-FR-PAY-014 — Payment methods

The system shall support configurable payment methods.

### SS-FR-PAY-015 — Payment integrations

The system shall support an extensible payment integration architecture.

---

## 7.16 Cashier shift management

### SS-FR-SHIFT-001 — Shift opening

The system shall support cashier shift opening.

### SS-FR-SHIFT-002 — Opening cash

The system shall record opening cash.

### SS-FR-SHIFT-003 — Shift transactions

The system shall record shift transactions.

### SS-FR-SHIFT-004 — Shift closing

The system shall support shift closing.

### SS-FR-SHIFT-005 — Expected cash

The system shall calculate expected cash.

### SS-FR-SHIFT-006 — Actual cash

The system shall record actual cash.

### SS-FR-SHIFT-007 — Variance

The system shall calculate cash variance.

### SS-FR-SHIFT-008 — Variance reason

The system shall record variance explanations.

### SS-FR-SHIFT-009 — Shift report

The system shall generate shift reports.

### SS-FR-SHIFT-010 — Shift authorization

The system shall restrict shift operations according to permissions.

---

## 7.17 Receipt printing

### SS-FR-REC-001 — Receipt generation

The system shall generate receipts.

### SS-FR-REC-002 — Receipt printing

The system shall support browser-based printing.

### SS-FR-REC-003 — Receipt configuration

The system shall support receipt configuration.

### SS-FR-REC-004 — Receipt content

The system shall display configured receipt information.

### SS-FR-REC-005 — Receipt reprinting

Authorized users shall be able to reprint receipts.

### SS-FR-REC-006 — Receipt widths

The system shall support common receipt widths, including 80mm and, where feasible, 58mm.

### SS-FR-REC-007 — Kitchen tickets

The system shall support kitchen tickets.

### SS-FR-REC-008 — Bar tickets

The system shall support bar tickets.

### SS-FR-REC-009 — Receipt preview

The system shall support receipt preview.

### SS-FR-REC-010 — Print styling

The system shall use print-specific styles.

### SS-FR-REC-011 — Fiscal integration boundary

Ordinary receipts shall not be represented as compliant fiscal receipts unless an applicable authorized fiscal integration is implemented and verified.

---

## 7.18 Analytics and reporting

### SS-FR-REP-001 — Dashboard

The system shall provide a restaurant dashboard.

### SS-FR-REP-002 — Sales report

The system shall provide sales reports.

### SS-FR-REP-003 — Order report

The system shall provide order reports.

### SS-FR-REP-004 — Payment report

The system shall provide payment reports.

### SS-FR-REP-005 — Cashier report

The system shall provide cashier reports.

### SS-FR-REP-006 — Branch report

The system shall provide branch reports.

### SS-FR-REP-007 — Category report

The system shall provide category reports.

### SS-FR-REP-008 — Item report

The system shall provide menu item reports.

### SS-FR-REP-009 — Discount report

The system shall provide discount reports.

### SS-FR-REP-010 — Refund report

The system shall provide refund reports.

### SS-FR-REP-011 — Tax report

The system shall provide tax reports.

### SS-FR-REP-012 — Date filtering

The system shall support date filtering.

### SS-FR-REP-013 — Branch filtering

The system shall support branch filtering.

### SS-FR-REP-014 — Report export

The system shall support appropriate report exports.

### SS-FR-REP-015 — Report permissions

The system shall restrict reports according to permissions.

### SS-FR-REP-016 — Revenue definition

Reports shall distinguish gross sales, discounts, net sales, taxes, service charges, refunds and payments received.

### SS-FR-REP-017 — Historical reports

The system shall support historical reporting.

### SS-FR-REP-018 — Hourly reporting

The system should support hourly sales reporting.

### SS-FR-REP-019 — Order performance

The system should support operational order performance reporting.

### SS-FR-REP-020 — Tenant isolation

Reports shall enforce tenant and branch access restrictions.

---

## 7.19 Inventory

### SS-FR-INV-001 — Inventory item creation

The system shall support inventory item creation.

### SS-FR-INV-002 — Inventory categories

The system shall support inventory categories.

### SS-FR-INV-003 — Inventory units

The system shall support inventory units.

### SS-FR-INV-004 — Inventory balance

The system shall maintain inventory balances.

### SS-FR-INV-005 — Stock movement

The system shall maintain stock movement records.

### SS-FR-INV-006 — Stock receipt

The system shall support stock receipts.

### SS-FR-INV-007 — Stock adjustment

The system shall support stock adjustments.

### SS-FR-INV-008 — Stock transfer

The system shall support stock transfers.

### SS-FR-INV-009 — Stock count

The system shall support stock counts.

### SS-FR-INV-010 — Wastage

The system shall support stock wastage recording.

### SS-FR-INV-011 — Low stock

The system shall support low stock alerts.

### SS-FR-INV-012 — Stock history

The system shall provide stock history.

### SS-FR-INV-013 — Stock authorization

The system shall restrict inventory operations according to permissions.

### SS-FR-INV-014 — Inventory audit

Inventory operations shall be auditable.

### SS-FR-INV-015 — Branch stock

The system shall support branch-specific inventory.

---

## 7.20 Recipe costing

### SS-FR-RECIP-001 — Recipe creation

The system shall support recipe creation.

### SS-FR-RECIP-002 — Ingredient assignment

The system shall support ingredient assignment.

### SS-FR-RECIP-003 — Recipe costing

The system shall calculate recipe costs using available cost data.

### SS-FR-RECIP-004 — Cost percentage

The system should support estimated food cost percentage.

### SS-FR-RECIP-005 — Recipe consumption

The system shall support recipe-based stock consumption.

### SS-FR-RECIP-006 — Consumption trigger

The system shall support configurable consumption triggers.

### SS-FR-RECIP-007 — Duplicate prevention

The system shall prevent duplicate stock consumption.

### SS-FR-RECIP-008 — Consumption audit

The system shall record stock consumption references.

### SS-FR-RECIP-009 — Consumption reversal

The system shall support appropriate stock consumption reversals.

### SS-FR-RECIP-010 — Recipe branch

The system should support branch-specific recipes where required.

---

## 7.21 Supplier and procurement

### SS-FR-PROC-001 — Supplier creation

The system shall support supplier creation.

### SS-FR-PROC-002 — Supplier information

The system shall maintain supplier information.

### SS-FR-PROC-003 — Purchase orders

The system shall support purchase orders.

### SS-FR-PROC-004 — Purchase order items

The system shall support purchase order items.

### SS-FR-PROC-005 — Purchase approval

The system should support purchase approval.

### SS-FR-PROC-006 — Partial receiving

The system shall support partial goods receiving.

### SS-FR-PROC-007 — Goods receipt

The system shall support goods receipt records.

### SS-FR-PROC-008 — Stock update

Received inventory shall update stock records appropriately.

### SS-FR-PROC-009 — Purchase history

The system shall maintain purchase history.

### SS-FR-PROC-010 — Procurement reporting

The system shall provide procurement reports.

---

## 7.22 Expenses

### SS-FR-EXP-001 — Expense creation

The system shall support expense recording.

### SS-FR-EXP-002 — Expense categories

The system shall support expense categories.

### SS-FR-EXP-003 — Expense attachments

The system shall support expense attachments.

### SS-FR-EXP-004 — Expense approval

The system should support expense approval.

### SS-FR-EXP-005 — Expense reporting

The system shall provide expense reports.

### SS-FR-EXP-006 — Branch expenses

The system shall support branch-specific expenses.

### SS-FR-EXP-007 — Expense audit

The system shall audit expense operations.

### SS-FR-EXP-008 — Expense authorization

The system shall restrict expense access according to permissions.

---

## 7.23 Customer management

### SS-FR-CUST-001 — Customer creation

The system shall support optional customer records.

### SS-FR-CUST-002 — Customer search

Authorized users shall be able to search customers.

### SS-FR-CUST-003 — Customer history

The system shall support customer order history.

### SS-FR-CUST-004 — Customer notes

The system shall support customer notes.

### SS-FR-CUST-005 — Customer privacy

The system shall protect customer information.

### SS-FR-CUST-006 — Customer access

The system shall restrict customer data according to permissions.

### SS-FR-CUST-007 — Customer anonymization

The system should support appropriate anonymization or deletion workflows where permitted.

---

## 7.24 Reservations

### SS-FR-RES-001 — Reservation creation

The system shall support reservation creation.

### SS-FR-RES-002 — Reservation details

The system shall record reservation details.

### SS-FR-RES-003 — Reservation calendar

The system shall provide a reservation calendar.

### SS-FR-RES-004 — Table assignment

The system shall support reservation table assignment.

### SS-FR-RES-005 — Reservation statuses

The system shall support reservation statuses.

### SS-FR-RES-006 — Check-in

The system shall support reservation check-in.

### SS-FR-RES-007 — Cancellation

The system shall support reservation cancellation.

### SS-FR-RES-008 — No-show

The system shall support no-show tracking.

### SS-FR-RES-009 — Availability

The system shall validate reservation availability.

### SS-FR-RES-010 — Notifications

The system should support reservation notifications.

---

## 7.25 Notifications

### SS-FR-NOT-001 — In-app notifications

The system shall support in-app notifications.

### SS-FR-NOT-002 — Email notifications

The system should support email notifications.

### SS-FR-NOT-003 — SMS

The system should support SMS integration.

### SS-FR-NOT-004 — Notification events

The system shall support configurable notification events.

### SS-FR-NOT-005 — Notification logs

The system shall maintain notification logs.

### SS-FR-NOT-006 — Notification preferences

The system shall support notification preferences.

### SS-FR-NOT-007 — Notification retry

The system should support notification retry mechanisms.

### SS-FR-NOT-008 — Duplicate prevention

The system shall prevent duplicate notifications where appropriate.

---

## 7.26 Subscription management

### SS-FR-SUB-001 — Subscription plans

The platform administrator shall be able to create subscription plans.

### SS-FR-SUB-002 — Subscription assignment

The platform administrator shall be able to assign subscription plans.

### SS-FR-SUB-003 — Subscription status

The system shall maintain subscription statuses.

### SS-FR-SUB-004 — Subscription renewal

The system shall support subscription renewal.

### SS-FR-SUB-005 — Subscription expiry

The system shall support subscription expiry.

### SS-FR-SUB-006 — Feature limits

The system shall enforce subscription feature limits.

### SS-FR-SUB-007 — Branch limits

The system shall enforce branch limits.

### SS-FR-SUB-008 — User limits

The system shall enforce user limits where configured.

### SS-FR-SUB-009 — Billing records

The system shall maintain subscription billing records.

### SS-FR-SUB-010 — Subscription history

The system shall maintain subscription history.

### SS-FR-SUB-011 — Grace period

The system should support configurable grace periods.

### SS-FR-SUB-012 — Suspension

The system shall support subscription-based restrictions.

### SS-FR-SUB-013 — Upgrade

The system shall support subscription upgrades.

### SS-FR-SUB-014 — Downgrade

The system shall support subscription downgrades.

### SS-FR-SUB-015 — Cancellation

The system shall support subscription cancellation.

---

## 7.27 Audit logging

### SS-FR-AUD-001 — Audit records

The system shall record relevant operational activities.

### SS-FR-AUD-002 — User tracking

The system shall associate appropriate actions with users.

### SS-FR-AUD-003 — Timestamp

The system shall record activity timestamps.

### SS-FR-AUD-004 — Entity tracking

The system shall identify affected entities.

### SS-FR-AUD-005 — Sensitive operations

The system shall audit sensitive operations.

### SS-FR-AUD-006 — Audit access

The system shall restrict audit log access.

### SS-FR-AUD-007 — Audit search

The system shall support audit log searching.

### SS-FR-AUD-008 — Audit export

The system should support authorized audit export.

### SS-FR-AUD-009 — Audit integrity

The system shall protect audit records from unauthorized modification.

### SS-FR-AUD-010 — Secret protection

The system shall not store secrets in audit records.

---

## 7.28 API

### SS-FR-API-001 — API architecture

The system shall support an API architecture.

### SS-FR-API-002 — API authentication

The system shall support secure API authentication.

### SS-FR-API-003 — API authorization

The system shall enforce API authorization.

### SS-FR-API-004 — API tenant isolation

The system shall enforce tenant isolation through APIs.

### SS-FR-API-005 — API validation

The system shall validate API requests.

### SS-FR-API-006 — API pagination

The system shall support pagination where applicable.

### SS-FR-API-007 — API rate limiting

The system shall support API rate limiting.

### SS-FR-API-008 — API versioning

The system should support API versioning.

### SS-FR-API-009 — API documentation

The system shall provide API documentation.

### SS-FR-API-010 — API error handling

The system shall provide consistent API error responses.

---

# 8. BUSINESS RULES

The following business rules govern the operation of TamuTap.

| ID | Business rule |
|---|---|
| SS-BR-001 | Every tenant must be logically isolated. |
| SS-BR-002 | Tenant-owned records must belong to the correct tenant. |
| SS-BR-003 | Staff access must be restricted to authorized tenants and branches. |
| SS-BR-004 | Orders must preserve historical item prices. |
| SS-BR-005 | Orders must preserve historical modifier prices. |
| SS-BR-006 | Menu price changes must not alter historical orders. |
| SS-BR-007 | Order totals must be calculated server-side. |
| SS-BR-008 | Payment amounts must be validated server-side. |
| SS-BR-009 | Duplicate order submissions must be prevented. |
| SS-BR-010 | Duplicate payment processing must be prevented. |
| SS-BR-011 | Order cancellation must follow permission and workflow rules. |
| SS-BR-012 | Refunds must follow permission and audit rules. |
| SS-BR-013 | Discounts must follow configured authorization limits. |
| SS-BR-014 | Cashier shifts must preserve opening and closing records. |
| SS-BR-015 | Inventory movements must be auditable. |
| SS-BR-016 | Stock consumption must not be duplicated. |
| SS-BR-017 | Payment records must remain traceable. |
| SS-BR-018 | Tenant suspension must not destroy tenant data. |
| SS-BR-019 | Subscription limits must be enforced server-side. |
| SS-BR-020 | Fiscal receipt compliance must not be assumed. |
| SS-BR-021 | Public QR identifiers must not expose sensitive internal identifiers. |
| SS-BR-022 | Customer registration must not be mandatory for basic QR ordering. |
| SS-BR-023 | Financial records must be maintained with appropriate integrity. |
| SS-BR-024 | Historical orders must not be overwritten by subsequent menu changes. |
| SS-BR-025 | All critical operational activities must be auditable. |
| SS-BR-026 | An order cannot be marked fully paid unless valid payment records satisfy the applicable settlement rules. |
| SS-BR-027 | Partial payments must be accurately reflected in outstanding balances. |
| SS-BR-028 | Stock adjustments must require appropriate authorization and reason recording. |
| SS-BR-029 | Reservation conflicts must be validated server-side. |
| SS-BR-030 | The system must distinguish operational order status from payment status. |

---

# 9. ORDER WORKFLOW

## 9.1 Customer QR ordering workflow

```mermaid
flowchart TD
    A[Customer scans QR] --> B[Resolve restaurant and table]
    B --> C[Load public menu]
    C --> D[Browse menu]
    D --> E[Select item]
    E --> F[Select modifiers]
    F --> G[Add to cart]
    G --> H[Review cart]
    H --> I[Submit order]
    I --> J{Server validation}
    J -->|Invalid| K[Return validation errors]
    J -->|Valid| L[Create order transactionally]
    L --> M[Send order to operational workflow]
    M --> N[Display confirmation]
    N --> O[Customer tracks order]
```

## 9.2 POS order workflow

```mermaid
flowchart TD
    A[Cashier opens POS] --> B[Select order type]
    B --> C[Select table if dine-in]
    C --> D[Select menu items]
    D --> E[Customize items]
    E --> F[Review order]
    F --> G[Send order]
    G --> H[Kitchen receives order]
    H --> I[Preparation]
    I --> J[Ready]
    J --> K[Serve or hand over]
    K --> L[Record payment]
    L --> M[Print receipt]
    M --> N[Complete order]
```

## 9.3 Kitchen workflow

```mermaid
flowchart TD
    A[New order item] --> B[Station receives item]
    B --> C[Accept]
    C --> D[Preparing]
    D --> E[Ready]
    E --> F[Served or handed over]
    F --> G[Completed]
```

The exact transitions shall be configurable where appropriate, while maintaining consistent operational controls.

## 9.4 Payment workflow

```mermaid
flowchart TD
    A[Order payable] --> B[Select payment method]
    B --> C[Record payment attempt]
    C --> D{Payment result}
    D -->|Failed| E[Record failure]
    D -->|Successful| F[Record successful payment]
    F --> G[Update settlement balance]
    G --> H{Fully settled?}
    H -->|No| I[Remain partially paid]
    H -->|Yes| J[Mark settled]
```

---

# 10. NON-FUNCTIONAL REQUIREMENTS

Non-functional requirements define the quality, performance, security and operational characteristics of the platform.

---

## 10.1 Performance

### SS-NFR-PERF-001

The system should achieve a typical server response time of 2 seconds or less for common dashboard and operational requests under the defined test conditions.

### SS-NFR-PERF-002

Public menu pages should be optimized to load within 3 seconds under reasonable network and server conditions.

### SS-NFR-PERF-003

POS operations should minimize unnecessary page reloads.

### SS-NFR-PERF-004

Kitchen order updates should appear within 2 seconds under normal realtime conditions.

### SS-NFR-PERF-005

Search and filtering should be responsive for normal restaurant data volumes.

### SS-NFR-PERF-006

Reports should be optimized for large datasets.

### SS-NFR-PERF-007

The application should avoid unnecessary database queries.

### SS-NFR-PERF-008

Images should be optimized and appropriately sized.

<caption>Performance values are target acceptance thresholds under defined test conditions, not guaranteed production performance.</caption>

## 10.2 Availability

### SS-NFR-AVAIL-001

The platform should target 99.5% monthly availability after production launch, excluding agreed maintenance periods.

### SS-NFR-AVAIL-002

Operational failures should be logged.

### SS-NFR-AVAIL-003

The system should provide graceful degradation where realtime services fail.

### SS-NFR-AVAIL-004

The system should support recovery from service interruption.

## 10.3 Scalability

### SS-NFR-SCALE-001

The system shall support multiple tenants.

### SS-NFR-SCALE-002

The system shall support multiple branches per tenant according to subscription limits.

### SS-NFR-SCALE-003

The system shall support horizontal scaling of selected components where necessary.

### SS-NFR-SCALE-004

The architecture shall support progressive scaling without requiring an immediate microservices architecture.

### SS-NFR-SCALE-005

Queues, cache and realtime infrastructure shall be scalable independently where practical.

## 10.4 Security

### SS-NFR-SEC-001

All authenticated functionality shall require appropriate authorization.

### SS-NFR-SEC-002

Tenant isolation shall be enforced server-side.

### SS-NFR-SEC-003

Sensitive operations shall be audited.

### SS-NFR-SEC-004

The application shall protect against common OWASP web application risks.

### SS-NFR-SEC-005

The application shall use HTTPS in production.

### SS-NFR-SEC-006

Secrets shall not be stored in source code.

### SS-NFR-SEC-007

Sensitive files shall be stored securely.

### SS-NFR-SEC-008

The application shall support secure session management.

### SS-NFR-SEC-009

The application shall implement appropriate rate limiting.

### SS-NFR-SEC-010

The application shall use secure password hashing.

### SS-NFR-SEC-011

Payment operations shall be protected against duplicate processing.

### SS-NFR-SEC-012

Tenant isolation shall be tested automatically.

### SS-NFR-SEC-013

Public QR access shall be restricted to intended public functionality.

## 10.5 Usability

### SS-NFR-UX-001

The system shall use consistent navigation.

### SS-NFR-UX-002

The system shall use clear labels.

### SS-NFR-UX-003

The system shall provide user-friendly error messages.

### SS-NFR-UX-004

The system shall provide success feedback.

### SS-NFR-UX-005

The system shall support mobile devices.

### SS-NFR-UX-006

The POS shall be optimized for touch interactions.

### SS-NFR-UX-007

The kitchen interface shall use readable text and touch-friendly controls.

### SS-NFR-UX-008

The public menu shall be mobile-first.

### SS-NFR-UX-009

The system shall provide loading indicators.

### SS-NFR-UX-010

The system shall provide appropriate empty states.

## 10.6 Maintainability

### SS-NFR-MAIN-001

The application shall use modular architecture.

### SS-NFR-MAIN-002

The application shall use readable code.

### SS-NFR-MAIN-003

The application shall use automated tests.

### SS-NFR-MAIN-004

The application shall use migrations.

### SS-NFR-MAIN-005

The application shall maintain documentation.

### SS-NFR-MAIN-006

Business logic shall be separated appropriately from HTTP controllers.

### SS-NFR-MAIN-007

The application shall use consistent coding conventions.

## 10.7 Reliability

### SS-NFR-REL-001

Critical operations shall use database transactions.

### SS-NFR-REL-002

The application shall prevent duplicate order creation.

### SS-NFR-REL-003

The application shall prevent duplicate payment processing.

### SS-NFR-REL-004

The application shall preserve operational history.

### SS-NFR-REL-005

The application shall support backup and recovery.

### SS-NFR-REL-006

Critical background jobs shall support retry mechanisms.

### SS-NFR-REL-007

Failed background jobs shall be monitored.

### SS-NFR-REL-008

Realtime reconnection shall synchronize current state.

## 10.8 Compatibility

### SS-NFR-COMP-001

The platform shall support modern Chrome browsers.

### SS-NFR-COMP-002

The platform shall support modern Safari browsers.

### SS-NFR-COMP-003

The platform shall support modern Firefox browsers.

### SS-NFR-COMP-004

The platform shall support modern Edge browsers.

### SS-NFR-COMP-005

The platform shall support common Android smartphones.

### SS-NFR-COMP-006

The platform shall support common iPhones.

### SS-NFR-COMP-007

The platform shall support tablets.

### SS-NFR-COMP-008

The system shall support common thermal printer workflows through appropriate browser or printer integration methods.

---

# 11. DATA REQUIREMENTS

## 11.1 Data ownership

Tenant-owned operational data shall belong to the tenant.

Platform-level data shall belong to the SaaS platform.

Public customer menu data shall expose only approved public information.

## 11.2 Data classification

| Data | Classification |
|---|---|
| Passwords | Highly sensitive |
| Authentication tokens | Highly sensitive |
| Payment credentials | Highly sensitive |
| Payment records | Sensitive |
| Customer contact information | Sensitive |
| Staff records | Sensitive |
| Tenant configuration | Restricted |
| Menu information | Public where published |
| Public QR menu | Public |
| Internal operational orders | Restricted |
| Financial reports | Restricted |
| Audit records | Restricted |

## 11.3 Data retention

The system shall support a configurable retention policy.

Retention shall consider:
- Order records.
- Payment records.
- Subscription records.
- Audit records.
- Customer information.
- Staff records.
- Uploaded files.
- Backups.

Retention and deletion must consider applicable legal and operational requirements.

## 11.4 Data integrity

The system shall:
- Use appropriate database constraints.
- Maintain historical snapshots.
- Use transactional operations.
- Validate relationships.
- Prevent unauthorized changes.
- Maintain audit trails.

## 11.5 Monetary data

Financial values shall use appropriate decimal precision.

The system shall support configurable currencies.

Currency shall be preserved on financial records.

Currency changes shall not alter historical transactions.

## 11.6 Date and time

The system shall:
- Store timestamps consistently.
- Support timezone-aware display.
- Support branch-local operations.
- Preserve appropriate historical timestamps.

---

# 12. EXTERNAL INTEGRATIONS

## 12.1 Payment integrations

The system shall be designed to support integration with payment providers.

Potential integrations include:
- M-Pesa.
- Airtel Money.
- Mixx by Yas.
- HaloPesa.
- Selcom.
- Pesapal.
- Other approved providers.

The availability of APIs, commercial terms, technical access and integration requirements must be verified before implementation.

## 12.2 Notification integrations

Potential integrations:
- SMS providers.
- Email providers.
- WhatsApp Business integrations.

## 12.3 Fiscal integration

Future integration may be required with authorized fiscal receipt providers or systems.

Fiscal integration shall be evaluated separately.

## 12.4 Integration architecture

Integrations shall:
- Use secure credentials.
- Support error handling.
- Support retry mechanisms where appropriate.
- Validate provider responses.
- Support idempotency.
- Maintain logs.
- Avoid exposing credentials.
- Avoid treating external provider responses as automatically trusted.

---

# 13. USER INTERFACE REQUIREMENTS

## 13.1 General UI

The platform shall use a professional, modern and consistent interface.

The UI shall be:
- Responsive.
- Mobile-first where appropriate.
- Touch-friendly.
- Accessible.
- Consistent.
- Fast.
- Easy to navigate.

## 13.2 Restaurant dashboard

The dashboard shall include:

- Sales summary.
- Orders summary.
- Order statuses.
- Top items.
- Sales trends.
- Branch selection.
- Quick actions.
- Recent activity.

## 13.3 POS

The POS shall include:
- Category navigation.
- Product search.
- Product grid.
- Order panel.
- Modifier selection.
- Table selection.
- Order type.
- Payment.
- Receipt.

## 13.4 Kitchen

The kitchen shall include:
- Order cards.
- Timers.
- Station filters.
- Status controls.
- Alerts.
- Full-screen mode.

## 13.5 Customer menu

The customer menu shall include:
- Restaurant branding.
- Category navigation.
- Menu items.
- Search.
- Item details.
- Modifiers.
- Cart.
- Checkout.
- Confirmation.

## 13.6 UI design baseline

Suggested colors:

| Name | Value |
|---|---|
| Primary | #0F766E |
| Primary Dark | #115E59 |
| Accent | #F59E0B |
| Success | #16A34A |
| Danger | #DC2626 |
| Background | #F8FAFC |
| Surface | #FFFFFF |
| Text | #0F172A |
| Muted | #64748B |

The design system may be refined during UI/UX design without changing functional requirements.

---

# 14. DEPLOYMENT REQUIREMENTS

## 14.1 Infrastructure

The production platform should use:

- Ubuntu Linux VPS.
- Nginx.
- PHP-FPM.
- MySQL.
- Redis.
- Laravel queues.
- Laravel Reverb.
- HTTPS.
- Automated backups.

## 14.2 Environment configuration

The application shall support environment-specific configuration.

Environment variables shall not be committed to public source control.

## 14.3 Backup

The deployment shall include:
- Database backups.
- File backups.
- Offsite backups.
- Backup retention.
- Backup verification.
- Restoration procedures.

## 14.4 Monitoring

The production system should monitor:
- Application errors.
- Server resources.
- Database performance.
- Queue status.
- Realtime connectivity.
- Backup status.
- Uptime.

## 14.5 Deployment

Deployment shall support:
- Version control.
- Database migrations.
- Environment configuration.
- Queue management.
- Scheduler.
- Reverb management.
- Rollback procedures where feasible.

---

# 15. ACCEPTANCE CRITERIA

The MVP shall not be considered ready for commercial pilot until the following criteria are met.

## 15.1 Platform

- [ ] Platform administrator can log in.
- [ ] Platform administrator can create tenants.
- [ ] Platform administrator can manage tenants.
- [ ] Platform administrator can manage subscription plans.
- [ ] Tenant statuses work.
- [ ] Tenant suspension works according to policy.
- [ ] Tenant isolation tests pass.

## 15.2 Restaurant management

- [ ] Restaurant owner can create restaurant profile.
- [ ] Restaurant owner can create branches.
- [ ] Restaurant owner can configure settings.
- [ ] Restaurant owner can invite staff.
- [ ] Staff roles can be assigned.
- [ ] Branch restrictions work.

## 15.3 Menu

- [ ] Categories can be created.
- [ ] Items can be created.
- [ ] Items can be edited.
- [ ] Images can be uploaded.
- [ ] Prices can be configured.
- [ ] Modifiers can be created.
- [ ] Availability can be controlled.
- [ ] Branch availability works.

## 15.4 QR

- [ ] QR codes can be generated.
- [ ] QR codes can be downloaded.
- [ ] QR codes can be printed.
- [ ] QR codes resolve correct branch.
- [ ] QR codes resolve correct table.
- [ ] QR codes can be revoked.
- [ ] QR access does not expose sensitive internal data.

## 15.5 Customer ordering

- [ ] Customer can scan QR.
- [ ] Customer can browse menu.
- [ ] Customer can select items.
- [ ] Customer can select modifiers.
- [ ] Customer can add items to cart.
- [ ] Customer can submit orders.
- [ ] Customer receives confirmation.
- [ ] Customer can track order status.
- [ ] Duplicate order submissions are prevented.

## 15.6 POS

- [ ] Cashier can create dine-in orders.
- [ ] Cashier can create takeaway orders.
- [ ] Cashier can create counter orders.
- [ ] Cashier can add items.
- [ ] Cashier can select modifiers.
- [ ] Cashier can modify quantities.
- [ ] Cashier can record payments.
- [ ] Cashier can print receipts.
- [ ] Cashier can manage permitted orders.
- [ ] Discounts are permission-controlled.
- [ ] Refunds are permission-controlled.
- [ ] POS is responsive.

## 15.7 Kitchen

- [ ] Orders reach appropriate stations.
- [ ] Kitchen staff can view orders.
- [ ] Kitchen staff can update statuses.
- [ ] Order timers work.
- [ ] Kitchen alerts work.
- [ ] Ready status works.
- [ ] Reconnection synchronizes state.
- [ ] Unauthorized financial access is prevented.

## 15.8 Payments

- [ ] Cash payments can be recorded.
- [ ] Manual mobile money payments can be recorded.
- [ ] Payment references can be stored.
- [ ] Partial payment behavior works where supported.
- [ ] Payment history works.
- [ ] Refund records work.
- [ ] Duplicate payments are prevented.
- [ ] Payment reports work.

## 15.9 Cashier shifts

- [ ] Shift opening works.
- [ ] Opening cash is recorded.
- [ ] Shift transactions are recorded.
- [ ] Shift closing works.
- [ ] Expected cash is calculated.
- [ ] Actual cash is recorded.
- [ ] Variance is calculated.
- [ ] Shift reports work.

## 15.10 Reports

- [ ] Dashboard works.
- [ ] Daily sales report works.
- [ ] Date filtering works.
- [ ] Branch filtering works.
- [ ] Sales by item works.
- [ ] Sales by category works.
- [ ] Payment report works.
- [ ] Cashier report works.
- [ ] Export works.
- [ ] Report permissions work.

## 15.11 Security

- [ ] Authentication works.
- [ ] Authorization works.
- [ ] Tenant isolation works.
- [ ] Cross-tenant access tests pass.
- [ ] CSRF protection works.
- [ ] Rate limiting works.
- [ ] File upload validation works.
- [ ] Sensitive operations are audited.
- [ ] No secrets are exposed.
- [ ] Security testing has been completed.

## 15.12 Deployment

- [ ] Production installation is documented.
- [ ] HTTPS works.
- [ ] Database migrations work.
- [ ] Queue workers work.
- [ ] Scheduler works.
- [ ] Realtime infrastructure works.
- [ ] Backups work.
- [ ] Backup restoration has been tested.
- [ ] Error monitoring is available.

---

# 16. MVP PILOT PLAN

## 16.1 Pilot objective

Validate TamuTap in real restaurant environments before wider commercial launch.

## 16.2 Pilot participants

Target five restaurant businesses representing different operating models:

1. Small café.
2. Medium restaurant.
3. Fast-food restaurant.
4. Bar or lounge.
5. Hotel restaurant or multi-service restaurant.

The exact pilot participants shall be selected based on willingness to use the system and provide feedback.

## 16.3 Pilot duration

Target: 30 days.

## 16.4 Pilot activities

- Restaurant onboarding.
- Menu digitization.
- QR generation.
- Staff training.
- POS training.
- Kitchen training.
- Daily monitoring.
- Feedback collection.
- Bug reporting.
- Performance testing.
- Support.

## 16.5 Pilot success criteria

The pilot should aim for:

- At least five participating businesses.
- At least three businesses willing to continue on a paid plan.
- No confirmed cross-tenant data leakage.
- No uncontrolled duplicate orders.
- Reliable order-to-kitchen workflow.
- Reliable payment recording.
- Successful cashier shift closure.
- Successful receipt printing for supported printers.
- Positive operational feedback.
- Documented defects and fixes.

These targets are provisional business validation criteria, not guaranteed outcomes.

---

# 17. RISKS AND MITIGATION

| Risk | Impact | Mitigation |
|---|---|---|
| Tenant data leakage | Critical | Tenant isolation tests, policies, tenant-aware queries |
| Duplicate orders | High | Idempotency and transactional order creation |
| Duplicate payments | Critical | Idempotency, ledger, provider verification |
| Poor realtime connectivity | High | AJAX fallback and synchronization |
| Internet outages | High | Graceful degradation and future offline strategy |
| Printer incompatibility | Medium | Browser print support and hardware testing |
| Staff resistance | Medium | Training and simplified UI |
| Menu digitization cost | Medium | Assisted onboarding services |
| Payment API limitations | High | Provider abstraction and manual recording |
| Fiscal compliance uncertainty | High | Separate fiscal integration and legal/technical verification |
| Stock inaccuracies | High | Stock ledger, adjustments and counts |
| Poor infrastructure | High | VPS, monitoring and backups |
| Subscription churn | High | Pilot validation, support and product improvements |
| Unauthorized discounts | High | Permissions, limits and audit |
| Unauthorized refunds | High | Permission restrictions and audit |
| Backup failure | Critical | Offsite backups and restoration testing |
| Slow reporting | Medium | Indexes, optimized queries and pagination |
| Unreliable stock consumption | High | Transactional, idempotent stock movement logic |

---

# 18. DEVELOPMENT CONSTRAINTS AND ASSUMPTIONS

## 18.1 Assumptions

- The platform will initially operate in Tanzania.
- Restaurant businesses will use smartphones, tablets or computers.
- Restaurants will have internet access in normal operations.
- The MVP will use a shared MySQL database.
- The platform will use tenant isolation at application and database relationship levels.
- Mobile money integrations may initially be recorded manually.
- Ordinary receipt printing will be available before fiscal integration.
- Subscription plans will initially be configurable by platform administrators.
- The system will use Laravel and Bootstrap 5.
- The application will use AJAX where operationally beneficial.
- The application will initially be deployed on VPS infrastructure.

## 18.2 Constraints

- The initial development team may be small.
- Infrastructure budget may be limited.
- External payment API access may require commercial agreements.
- Fiscal integrations may require regulatory approval or authorized providers.
- Printer compatibility may vary.
- Offline transactional functionality is not included in the initial MVP.
- Native mobile applications are not included in the initial MVP.

## 18.3 Technical constraints

- Laravel modular monolith.
- MySQL.
- Bootstrap 5.
- JavaScript/jQuery.
- Tenant isolation.
- Secure authorization.
- Transactional financial operations.
- Maintainable architecture.

---

# 19. PRODUCT RELEASE STRATEGY

## Release 1 — MVP

Deliver:
- Tenant management.
- Restaurant management.
- Branch management.
- Staff.
- Menu.
- QR.
- Customer ordering.
- POS.
- Orders.
- Kitchen.
- Payments.
- Receipt printing.
- Cashier shifts.
- Basic reports.
- Subscriptions.
- Audit logging.

## Release 2 — Restaurant Operations Expansion

Deliver:
- Inventory.
- Recipes.
- Stock consumption.
- Suppliers.
- Procurement.
- Expenses.
- Advanced analytics.

## Release 3 — Customer and Business Expansion

Deliver:
- Reservations.
- Loyalty.
- Customer CRM.
- Notification integrations.
- Advanced reporting.

## Release 4 — Integration and Scale

Deliver:
- Mobile money integrations.
- Fiscal integration where approved and required.
- API expansion.
- Advanced multi-branch.
- Mobile applications.
- Offline capabilities.
- Advanced AI features.

---

# 20. GLOSSARY

| Term | Definition |
|---|---|
| SaaS | Software as a Service |
| Tenant | A logically isolated business account within the platform |
| Restaurant | A hospitality business managed by a tenant |
| Branch | A physical restaurant location |
| POS | Point of Sale |
| QR | Quick Response code |
| KDS | Kitchen Display System |
| BDS | Bar Display System |
| RBAC | Role-Based Access Control |
| Modifier | Additional option or customization for a menu item |
| Service Area | A restaurant seating or service section |
| Order | A transaction involving requested restaurant products or services |
| Payment | A record of financial settlement or payment attempt |
| Refund | A reversal or return of payment according to policy |
| Stock Movement | A recorded inventory quantity change |
| Recipe | A set of ingredients associated with a menu item |
| Idempotency | A mechanism preventing repeated requests from creating duplicate operations |
| Audit Log | A record of significant operational actions |
| Subscription | A tenant's commercial access agreement to platform functionality |
| Fiscal Receipt | A receipt issued through an applicable authorized fiscal system |
| Realtime | Operational data updates delivered without requiring a full page refresh |
| Branch Scope | Restrictions defining which branch records a user may access |

---

# 21. APPROVAL AND BASELINE

This document establishes the initial product requirements baseline for TamuTap.

Subsequent technical documents shall remain consistent with this document unless approved requirements changes are introduced.

The next documents shall define:

- **Document 02:** System Architecture & Technical Design — SS-SATD-002.
- **Document 03:** Database Design Document — SS-DDD-003.
- **Document 04:** UI/UX Design Specification — SS-UXD-004.
- **Document 05:** API Specification — SS-API-005.
- **Document 06:** Security Specification — SS-SEC-006.
- **Document 07:** Testing & QA Specification — SS-QA-007.
- **Document 08:** Deployment & Operations Specification — SS-OPS-008.

**End of Document 01 — SS-SRS-001.**