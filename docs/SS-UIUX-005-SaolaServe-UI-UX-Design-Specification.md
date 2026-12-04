
# SAOLASERVE
# USER INTERFACE & USER EXPERIENCE DESIGN SPECIFICATION

**Document ID:** SS-UIUX-005  
**Version:** 1.0  
**Status:** Development Baseline  
**Date:** 18 November 2026  
**Product:** TamuTap — Digital QR Menu & Live POS SaaS

**Related Documents:**
- SS-SRS-001 — Software Requirements Specification
- SS-SATD-002 — System Architecture & Technical Design
- SS-DDD-003 — Database Design Document
- SS-API-004 — API Specification Document

---

# DOCUMENT CONTROL

| Field | Description |
|---|---|
| Document Title | User Interface & User Experience Design Specification |
| Document ID | SS-UIUX-005 |
| Version | 1.0 |
| Product | TamuTap |
| Frontend | HTML5, CSS3, Bootstrap 5 |
| JavaScript | JavaScript, jQuery, AJAX |
| Icons | Bootstrap Icons or Lucide |
| Charts | Chart.js |
| Primary Devices | Desktop, Tablet, Smartphone |
| Primary Market | Tanzania |
| Default Language | English |
| Additional Language | Kiswahili |
| Default Currency | TZS |

---

# 1. INTRODUCTION

## 1.1 Purpose

This document defines the user interface and user experience standards for TamuTap.

It provides developers and designers with a consistent implementation reference for all application interfaces.

The objective is to create a premium, intuitive, responsive and efficient restaurant management experience.

## 1.2 Design Objectives

The interface must:

1. Look professional and commercially competitive.
2. Be simple for restaurant employees with limited technical experience.
3. Minimize the number of steps required to complete common operations.
4. Support fast POS transactions.
5. Work reliably on desktop, tablets and smartphones.
6. Provide clear visual feedback.
7. Support English and Kiswahili.
8. Maintain consistent visual patterns across modules.
9. Support different user roles.
10. Provide accessible and readable interfaces.
11. Work under realistic restaurant network conditions.
12. Support future mobile application development.

## 1.3 Design Philosophy

TamuTap should feel like a modern commercial restaurant management platform rather than a traditional administrative system.

The interface should combine:

- Modern SaaS dashboard design.
- Restaurant operational efficiency.
- Clear financial information.
- Large touch-friendly controls.
- Minimal visual clutter.
- Consistent spacing.
- Meaningful icons.
- Subtle animations.
- Strong visual hierarchy.

The POS and kitchen interfaces must prioritize speed over decorative design.

## 1.4 Target Users

| User | Primary Interface Needs |
|---|---|
| SaaS Administrator | Tenant management, subscriptions, system monitoring |
| Restaurant Owner | Business overview, sales, branches, staff and settings |
| Restaurant Manager | Orders, menu, staff, reports and operations |
| Branch Manager | Branch performance and daily operations |
| Cashier | Fast POS, checkout and receipts |
| Waiter | Tables, orders and customer service |
| Kitchen Staff | Kitchen tickets and preparation status |
| Accountant | Payments, refunds and financial reports |
| Customer | QR menu, cart, ordering and order tracking |

---

# 2. DESIGN SYSTEM

## 2.1 Brand Identity

Product name: **TamuTap**

Brand positioning:

A modern digital restaurant operating platform that simplifies ordering, payments and restaurant management.

The visual identity should communicate:

- Trust.
- Efficiency.
- Technology.
- Professionalism.
- Simplicity.
- Hospitality.

## 2.2 Color Palette

The following colors establish the initial design system.

### Primary Colors

| Token | Hex | Usage |
|---|---|---|
| Primary | #0F766E | Main buttons, links and highlights |
| Primary Dark | #115E59 | Hover and active states |
| Primary Light | #CCFBF1 | Soft highlights |
| Accent | #F59E0B | Important actions and highlights |
| Accent Light | #FEF3C7 | Accent backgrounds |

### Neutral Colors

| Token | Hex | Usage |
|---|---|---|
| Background | #F8FAFC | Main page background |
| Surface | #FFFFFF | Cards and panels |
| Border | #E2E8F0 | Dividers and borders |
| Text Primary | #0F172A | Main text |
| Text Secondary | #475569 | Secondary text |
| Muted | #64748B | Supporting information |
| Disabled | #94A3B8 | Disabled controls |

### Semantic Colors

| State | Color | Usage |
|---|---|---|
| Success | #16A34A | Completed and successful |
| Warning | #D97706 | Pending attention |
| Danger | #DC2626 | Errors and destructive actions |
| Info | #2563EB | Informational messages |

Color must never be the only way to communicate status. Combine colors with labels or icons.

## 2.3 Status Color Mapping

| Status | Visual Treatment |
|---|---|
| Pending | Amber |
| Confirmed | Blue |
| Preparing | Orange |
| Ready | Green |
| Served | Teal |
| Completed | Neutral green |
| Cancelled | Red |
| Unpaid | Red or amber |
| Partially Paid | Amber |
| Paid | Green |
| Refunded | Neutral grey |

## 2.4 Typography

Recommended font:

- Inter.
- System UI fallback.

Suggested hierarchy:

| Element | Size |
|---|---|
| Page title | 24–28px |
| Section heading | 18–20px |
| Card heading | 15–17px |
| Body | 14–16px |
| Table content | 13–14px |
| Supporting text | 12–13px |
| POS product name | 14–16px |

Use readable line height and avoid excessively small text.

Financial values should use consistent formatting and tabular numerals where available.

## 2.5 Spacing System

Use a consistent spacing scale.

| Token | Value |
|---|---|
| XS | 4px |
| SM | 8px |
| MD | 12px |
| LG | 16px |
| XL | 24px |
| XXL | 32px |
| XXXL | 48px |

Use Bootstrap spacing utilities where practical.

## 2.6 Border Radius

| Component | Radius |
|---|---|
| Small controls | 6px |
| Inputs | 8px |
| Cards | 12px |
| Modals | 14px |
| Large panels | 16px |
| Pills | 999px |

Avoid excessive rounded styling that reduces information density in operational screens.

## 2.7 Shadows

Use subtle shadows.

- Cards: light shadow.
- Dropdowns: medium shadow.
- Modals: stronger shadow.
- POS panels: minimal shadow.
- Navigation: subtle separation.

Do not apply shadows to every element.

---

# 3. APPLICATION LAYOUT ARCHITECTURE

## 3.1 Main Layouts

TamuTap must provide separate layouts for different application experiences.

| Layout | Intended Users |
|---|---|
| Platform Layout | SaaS administrators |
| Tenant Dashboard Layout | Owners and managers |
| POS Layout | Cashiers and waiters |
| Kitchen Layout | Kitchen staff |
| Public QR Layout | Restaurant customers |
| Authentication Layout | Login and password recovery |

Each layout must share the design system but serve different operational purposes.

## 3.2 Tenant Dashboard Layout

The tenant dashboard should use:

1. Sidebar navigation.
2. Top navigation bar.
3. Main content area.
4. Breadcrumb navigation.
5. Page title and actions.
6. Notification interface.
7. User profile menu.

Suggested structure:

```text
+--------------------------------------------------------+
| TamuTap | Search | Branch | Notifications | Profile |
+---------------+----------------------------------------+
|               |                                        |
| Dashboard     | Page Title                 Actions     |
| POS           |----------------------------------------|
| Orders        |                                        |
| Kitchen       |          Main Content                  |
| Menu          |                                        |
| Tables        |                                        |
| Staff         |                                        |
| Reports       |                                        |
| Subscriptions |                                        |
| Settings      |                                        |
|               |                                        |
+---------------+----------------------------------------+
```

## 3.3 Sidebar Navigation

Sidebar requirements:

- Collapsible on desktop.
- Offcanvas on mobile.
- Active item highlighting.
- Icon and text labels.
- Grouped navigation.
- Role-based visibility.
- Tooltips when collapsed.
- Tenant logo and business name.
- Current branch indicator.

## 3.4 Sidebar Menu

Suggested navigation:

```text
OVERVIEW
  Dashboard

OPERATIONS
  POS
  Orders
  Kitchen Display
  Tables

MENU MANAGEMENT
  Categories
  Menu Items
  Modifiers
  QR Codes

BUSINESS
  Customers
  Staff
  Branches

FINANCE
  Payments
  Refunds
  Cashier Shifts
  Reports

ADMINISTRATION
  Subscription
  Settings
  Audit Logs
```

Only show modules accessible to the current user.

The Customers section may be deferred if customer management is not included in the MVP.

## 3.5 Top Navigation

Include:

- Sidebar toggle.
- Page search where appropriate.
- Branch selector.
- Notification bell.
- Language selector.
- User profile.
- Logout.

Branch selection must be validated by the backend.

---

# 4. AUTHENTICATION INTERFACES

## 4.1 Login Page

The login page should include:

- TamuTap logo.
- Welcome message.
- Email input.
- Password input.
- Show/hide password.
- Remember me where supported.
- Forgot password.
- Login button.
- Loading state.
- Error messages.
- Responsive layout.

Design direction:

A clean two-column desktop layout with a branded visual panel and a focused login card.

On mobile, use a single-column layout.

## 4.2 Password Recovery

Screens:

1. Forgot password.
2. Email submission confirmation.
3. Password reset.
4. Reset success.

Never reveal whether an email account exists.

## 4.3 Authentication States

The interface must handle:

- Loading.
- Invalid credentials.
- Inactive account.
- Suspended tenant.
- Expired session.
- Network error.
- Successful authentication.

---

# 5. DASHBOARD INTERFACE

## 5.1 Purpose

The dashboard provides restaurant owners and managers with a summary of business performance.

## 5.2 Dashboard Components

### Summary Cards

Recommended cards:

1. Today's Sales.
2. Total Orders.
3. Average Order Value.
4. Pending Orders.
5. Active Tables.
6. Outstanding Payments.

Each card should contain:

- Icon.
- Label.
- Value.
- Comparison with previous period where meaningful.
- Supporting indicator.

## 5.3 Dashboard Charts

Recommended charts:

- Sales trend.
- Orders by status.
- Sales by payment method.
- Top-selling products.
- Hourly order distribution.

Chart requirements:

- Clear labels.
- Responsive sizing.
- Appropriate tooltips.
- Date range filters.
- Branch filters.
- Currency formatting.
- Empty-state support.

Recommended library: Chart.js.

## 5.4 Recent Orders

Display:

- Order number.
- Time.
- Order type.
- Table.
- Amount.
- Payment status.
- Order status.
- Action.

## 5.5 Dashboard Filters

- Today.
- Yesterday.
- Last 7 days.
- Last 30 days.
- Custom date range.
- Branch.

The dashboard must not present stale figures as live data. Show last-updated information where relevant.

---

# 6. POS INTERFACE DESIGN

## 6.1 Design Priority

The POS is one of the most important interfaces in TamuTap.

It must prioritize:

- Speed.
- Simplicity.
- Touch interaction.
- Low-click workflows.
- Clear order totals.
- Reliable checkout.
- Minimal distractions.

## 6.2 Desktop POS Layout

Recommended layout:

```text
+--------------------------------------------------------+
| TamuTap POS | Branch | Cashier | Shift | Exit POS   |
+--------------------------------------------------------+
| Categories           | Products          | Current Order|
|                      |                   |              |
| All                  | [Burger] [Pizza]  | Table 04     |
| Main Meals           | [Juice]  [Coffee] |              |
| Drinks               | [Rice]   [Chicken]| Chicken x2   |
| Snacks               | [Water]  [Fries]  | Juice x1     |
|                      |                   |              |
|                      |                   | Subtotal     |
|                      |                   | Discount     |
|                      |                   | Total        |
|                      |                   |              |
|                      |                   | [Send]       |
|                      |                   | [Checkout]   |
+--------------------------------------------------------+
```

## 6.3 POS Components

### Header

- Restaurant/branch name.
- Cashier name.
- Shift status.
- Connection status.
- Order type.
- Exit POS.

### Category Panel

- Category list.
- Active category.
- All products.
- Category search where useful.

### Product Grid

Each product card should display:

- Product image.
- Product name.
- Price.
- Availability.
- Modifier indicator.

Unavailable products must be visually distinct and cannot be added to the order.

### Current Order Panel

Display:

- Order type.
- Table selection.
- Customer information when needed.
- Selected items.
- Quantities.
- Modifiers.
- Item notes.
- Remove item.
- Discount where authorized.
- Subtotal.
- Charges.
- Total.
- Payment summary.

### POS Actions

- Hold order.
- Resume order.
- Clear draft.
- Send to kitchen.
- Checkout.
- Print receipt.

Destructive actions must require confirmation where appropriate.

## 6.4 Product Selection

When a product has modifiers:

1. Open a selection modal or drawer.
2. Display modifier groups.
3. Mark required groups.
4. Display price adjustments.
5. Validate selection.
6. Add configured item to order.

## 6.5 Checkout Interface

Checkout should support:

- Total due.
- Amount received.
- Payment method.
- Split payment.
- Remaining balance.
- Reference number.
- Confirm payment.
- Print receipt.

Example:

```text
ORDER TOTAL             TZS 35,000

Payment Method          Cash
Amount Received         TZS 40,000

Change                  TZS 5,000

[Cancel]          [Confirm Payment]
```

The backend remains responsible for validating payment amounts and balances.

## 6.6 POS Responsive Behaviour

Desktop:

- Three-panel layout.

Tablet:

- Product area and order drawer.
- Large touch targets.

Mobile:

- Product browsing as primary view.
- Order panel accessible through a dedicated button or drawer.
- Checkout optimized for narrow screens.

The mobile POS must not require horizontal scrolling for essential operations.

## 6.7 Keyboard Shortcuts

Suggested shortcuts:

| Shortcut | Action |
|---|---|
| F2 | Search products |
| F3 | Select table |
| F4 | Select order type |
| F6 | Hold order |
| F8 | Checkout |
| Esc | Close modal |

Shortcuts must not interfere with normal browser behaviour or form input.

---

# 7. ORDER MANAGEMENT INTERFACE

## 7.1 Order List

Use a clear table with:

- Order number.
- Date/time.
- Customer.
- Table.
- Order type.
- Total.
- Payment status.
- Order status.
- Actions.

## 7.2 Filters

- Date range.
- Order status.
- Payment status.
- Order type.
- Branch.
- Cashier.
- Search by order number.

## 7.3 Order Details

The details page should contain:

### Order Information

- Order number.
- Order type.
- Date/time.
- Branch.
- Table.
- Customer.

### Items

- Item name.
- Quantity.
- Unit price snapshot.
- Modifiers.
- Notes.
- Item subtotal.

### Financial Summary

- Subtotal.
- Discounts.
- Taxes.
- Service charges.
- Total.
- Payments.
- Refunds.
- Balance.

### Timeline

Show important events chronologically:

- Order created.
- Order confirmed.
- Sent to kitchen.
- Preparation started.
- Ready.
- Served.
- Completed.
- Cancelled if applicable.

### Actions

Actions must depend on current state and permissions.

---

# 8. KITCHEN DISPLAY SYSTEM DESIGN

## 8.1 Purpose

The Kitchen Display System provides kitchen staff with a real-time view of orders requiring preparation.

## 8.2 Design Requirements

- Fullscreen support.
- High contrast.
- Large text.
- Clear status labels.
- Order timers.
- Large action buttons.
- Automatic updates.
- Connection status.
- Sound notification.
- Minimal navigation.

## 8.3 Kitchen Layout

```text
+--------------------------------------------------------+
| SAOLASERVE KITCHEN | Branch | Connection | Fullscreen |
+--------------------------------------------------------+
| NEW ORDERS       | PREPARING       | READY             |
|                  |                 |                   |
| #001 Table 04    | #002 Takeaway   | #003 Table 02     |
| Chicken x2       | Pizza x1        | Burger x2         |
| Fries x1         | Juice x2        |                   |
|                  |                 |                   |
| [Accept]         | [Mark Ready]    | [Complete]        |
+--------------------------------------------------------+
```

## 8.4 Kitchen Ticket

Each ticket should show:

- Order number.
- Table or order type.
- Time received.
- Elapsed time.
- Items.
- Quantities.
- Modifiers.
- Preparation notes.
- Status.

## 8.5 Item Status

Each item should support:

- Pending.
- Preparing.
- Ready.
- Unavailable.

## 8.6 Visual Priorities

Tickets waiting too long should receive a stronger warning indicator.

Avoid excessive flashing animations.

## 8.7 Connection Recovery

When disconnected:

1. Display connection warning.
2. Stop presenting the interface as live.
3. Attempt reconnection.
4. Retrieve current tickets through the API.
5. Reconcile local state.
6. Resume realtime updates.

The kitchen interface must never assume an event was received simply because the WebSocket connection was previously active.

---

# 9. TABLE MANAGEMENT INTERFACE

## 9.1 Table Overview

Use a visual table grid or floor-plan-style layout.

Each table should display:

- Table name.
- Capacity.
- Occupancy.
- Active order.
- Total where authorized.
- Duration of occupancy.

## 9.2 Table States

- Available.
- Occupied.
- Reserved.
- Cleaning.
- Unavailable.

## 9.3 Table Actions

- Open table.
- View active orders.
- Add order.
- Transfer session.
- Merge sessions.
- Mark cleaning.
- Mark available.

Actions must respect branch permissions and session integrity.

## 9.4 Mobile Behaviour

Use a responsive grid of table cards.

Do not force users to interact with a complex floor plan on small screens.

---

# 10. MENU MANAGEMENT INTERFACE

## 10.1 Menu Overview

Display:

- Category count.
- Product count.
- Available items.
- Unavailable items.
- Search.
- Category filter.
- Create item action.

## 10.2 Menu Item Form

Fields:

- Product name.
- Category.
- Description.
- Price.
- Currency.
- Product image.
- Preparation time.
- Modifier groups.
- Availability.
- Branch availability.

## 10.3 Product Image Upload

The upload component must show:

- Preview.
- File type.
- Maximum file size.
- Upload progress.
- Validation errors.
- Replace image option.

## 10.4 Menu Availability

Use a clear toggle for availability.

A confirmation or reason may be required depending on the action and business rules.

## 10.5 Category Management

Support:

- Create.
- Edit.
- Archive.
- Reorder.
- Activate/deactivate.

Category ordering should be simple and touch-friendly.

---

# 11. QR CODE MANAGEMENT INTERFACE

## 11.1 QR Dashboard

Display:

- Total QR codes.
- Active QR codes.
- Revoked QR codes.
- Branch.
- Table.
- Created date.

## 11.2 QR Actions

- Generate.
- Preview.
- Download.
- Print.
- Regenerate.
- Revoke.

## 11.3 QR Print Layout

Provide printable QR sheets with:

- Restaurant logo.
- Restaurant name.
- Table number.
- QR code.
- Short instruction.
- Public menu URL where appropriate.

Allow PDF generation and printer-friendly layout.

QR codes must resolve through secure public tokens.

---

# 12. PUBLIC CUSTOMER MENU DESIGN

## 12.1 Purpose

The customer QR menu is a public-facing experience and an important part of the TamuTap brand.

It must be attractive, fast and simple to use.

## 12.2 Design Principles

- Mobile-first.
- Minimal navigation.
- Fast loading.
- High-quality images.
- Clear pricing.
- Simple ordering.
- Readable typography.
- Low-bandwidth friendly.

## 12.3 Customer Menu Layout

```text
+--------------------------------+
|       RESTAURANT LOGO          |
|       Restaurant Name          |
|       Branch / Table           |
+--------------------------------+
| Search menu items...           |
+--------------------------------+
| Categories                     |
| All | Meals | Drinks | Snacks  |
+--------------------------------+
| [Image] Chicken Burger          |
|         Grilled chicken         |
|         TZS 12,000              |
|         [Add to Order]          |
+--------------------------------+
| [Image] Fresh Juice             |
|         TZS 5,000               |
|         [Add to Order]          |
+--------------------------------+
| Cart                         2 |
+--------------------------------+
```

## 12.4 Product Card

Each card should include:

- Image.
- Name.
- Description.
- Price.
- Availability.
- Add button.

## 12.5 Product Details

When a customer selects an item:

- Display larger image.
- Display description.
- Show modifier groups.
- Show price adjustments.
- Show quantity selector.
- Show special instructions.
- Show final item price.
- Add to cart.

## 12.6 Shopping Cart

Display:

- Product.
- Quantity.
- Selected modifiers.
- Notes.
- Item subtotal.
- Remove action.
- Cart total.

## 12.7 Customer Checkout

Collect only necessary information.

Possible fields:

- Customer name.
- Phone number.
- Order notes.

Do not force customer registration for MVP ordering.

## 12.8 Order Confirmation

Display:

- Order number.
- Order total.
- Order status.
- Table information.
- Tracking action.

## 12.9 Order Tracking

Show a simple progress timeline:

1. Order received.
2. Confirmed.
3. Preparing.
4. Ready.
5. Served or completed.

Only display states supported by the actual backend workflow.

---

# 13. PAYMENT INTERFACE

## 13.1 Payment Screen

Display:

- Order number.
- Total amount.
- Previously paid amount.
- Outstanding balance.
- Payment method.
- Amount received.
- Reference.
- Confirm payment.

## 13.2 Payment Methods

Display only payment methods enabled by the restaurant.

Initial methods:

- Cash.
- Manual mobile money.
- Bank transfer.
- Manually recorded card payment.

## 13.3 Payment History

Display:

- Payment ID.
- Date.
- Method.
- Amount.
- Reference.
- Received by.
- Status.

## 13.4 Refund Interface

Require:

- Original payment.
- Refundable balance.
- Refund amount.
- Reason.
- Confirmation.

The refund action should be visually distinct from normal payment recording.

---

# 14. REPORTING INTERFACE

## 14.1 Reporting Dashboard

Use a structured reporting layout with:

- Date filters.
- Branch filters.
- Summary cards.
- Charts.
- Detailed tables.
- Export actions.

## 14.2 Reports

Initial reports:

1. Sales.
2. Orders.
3. Menu item performance.
4. Category performance.
5. Payment methods.
6. Cashiers.
7. Hourly sales.
8. Discounts.
9. Refunds.
10. Branch performance.

## 14.3 Export

Support:

- CSV.
- Excel where required.
- PDF where appropriate.

Exported data must use the same permissions and filters as the displayed report.

---

# 15. STAFF MANAGEMENT INTERFACE

## 15.1 Staff List

Columns:

- Name.
- Email.
- Phone.
- Role.
- Branch assignment.
- Status.
- Last login.
- Actions.

## 15.2 Staff Form

Fields:

- Full name.
- Email.
- Phone.
- Role.
- Branch assignments.
- Account status.

## 15.3 Permission Management

Provide a clear permission matrix grouped by module.

Example:

```text
ORDERS
  [x] View Orders
  [x] Create Orders
  [ ] Cancel Orders
  [ ] Apply Discounts

PAYMENTS
  [x] View Payments
  [x] Record Payments
  [ ] Issue Refunds

REPORTS
  [x] View Reports
  [ ] View Financial Reports
```

System permissions must be protected against unauthorized modification.

---

# 16. SUBSCRIPTION INTERFACE

## 16.1 Subscription Overview

Display:

- Current plan.
- Subscription status.
- Start date.
- Expiry date.
- Billing period.
- Usage limits.
- Current usage.

## 16.2 Plan Comparison

Display plan cards with:

- Plan name.
- Price.
- Billing period.
- Branch limit.
- Staff limit.
- Features.
- Upgrade action.

Do not misrepresent unavailable features as active.

## 16.3 Subscription States

- Trial.
- Active.
- Past due.
- Suspended.
- Cancelled.
- Expired.

Each state must have clear messaging and permitted actions.

---

# 17. NOTIFICATION AND FEEDBACK SYSTEM

## 17.1 Toast Notifications

Use toast messages for:

- Successful save.
- Successful update.
- Successful payment.
- Order creation.
- Network failure.
- Validation issues where appropriate.

## 17.2 Confirmation Dialogs

Require confirmation for:

- Delete/archive.
- Cancel order.
- Refund.
- Revoke QR.
- Close cashier shift.
- Deactivate staff.
- Suspend tenant.

Confirmation text must clearly explain the consequence.

## 17.3 Loading States

Every asynchronous operation must have visible feedback.

Examples:

- Button loading indicator.
- Skeleton loader.
- Table loading state.
- Progress indicator.
- Disabled duplicate submission.

## 17.4 Empty States

Examples:

- No orders found.
- No products available.
- No tables created.
- No reports available.
- No notifications.

Empty states should explain the situation and provide a useful next action when the user has permission.

## 17.5 Error States

Provide readable messages.

Avoid displaying raw database exceptions, SQL errors, stack traces or internal server details.

---

# 18. RESPONSIVE DESIGN STANDARDS

## 18.1 Supported Breakpoints

Use Bootstrap 5 responsive breakpoints.

| Breakpoint | Width |
|---|---|
| XS | Below 576px |
| SM | 576px and above |
| MD | 768px and above |
| LG | 992px and above |
| XL | 1200px and above |
| XXL | 1400px and above |

## 18.2 Desktop

Prioritize:

- Sidebar navigation.
- Multi-column dashboards.
- Wide POS layout.
- Data tables.
- Detailed forms.

## 18.3 Tablet

Prioritize:

- Collapsible navigation.
- Touch-friendly controls.
- Reduced table columns.
- Adaptable POS layout.
- Kitchen display usability.

## 18.4 Mobile

Prioritize:

- Single-column layouts.
- Offcanvas navigation.
- Large touch targets.
- Card-based data lists.
- Bottom actions where useful.
- Mobile-friendly forms.

## 18.5 Touch Targets

Important controls should preferably provide at least a 44 by 44 CSS pixel interactive area.

---

# 19. ACCESSIBILITY REQUIREMENTS

The interface should target WCAG 2.2 AA where practical.

Requirements:

- Sufficient text contrast.
- Keyboard navigation.
- Visible focus indicators.
- Labels for inputs.
- Accessible form errors.
- Semantic HTML.
- Descriptive button labels.
- Alternative text for meaningful images.
- No color-only status communication.
- Respect reduced-motion preferences.

Modals must support keyboard interaction and correct focus handling.

---

# 20. ANIMATION AND MICRO-INTERACTIONS

Use subtle animations to improve perceived responsiveness.

Approved examples:

- Sidebar transition.
- Modal fade.
- Dropdown transition.
- Button hover.
- Card hover.
- Toast entrance.
- Cart count update.
- Order status transition.

Avoid:

- Excessive bouncing.
- Long transitions.
- Continuous decorative animation.
- Animations that delay operational actions.

Recommended duration:

- Small interactions: 120–180ms.
- Modal transitions: 180–250ms.
- Larger panel transitions: 200–300ms.

Respect reduced-motion preferences.

---

# 21. FRONTEND TECHNOLOGY STANDARDS

## 21.1 Required Stack

- HTML5.
- Bootstrap 5.
- CSS3.
- JavaScript.
- jQuery.
- AJAX.
- Laravel Blade.
- Bootstrap Icons or Lucide.
- Chart.js where needed.

React and Vue are not required for the initial MVP.

## 21.2 CSS Organization

Recommended structure:

```text
resources/
└── css/
    ├── app.css
    ├── variables.css
    ├── layout.css
    ├── components.css
    ├── dashboard.css
    ├── pos.css
    ├── kitchen.css
    ├── public-menu.css
    └── responsive.css
```

## 21.3 JavaScript Organization

```text
resources/
└── js/
    ├── app.js
    ├── ajax.js
    ├── notifications.js
    ├── dashboard.js
    ├── orders.js
    ├── pos.js
    ├── kitchen.js
    ├── menu.js
    ├── tables.js
    ├── payments.js
    ├── reports.js
    └── realtime.js
```

Avoid placing all application logic in one JavaScript file.

## 21.4 Blade View Organization

```text
resources/views/
├── layouts/
│   ├── platform.blade.php
│   ├── tenant.blade.php
│   ├── pos.blade.php
│   ├── kitchen.blade.php
│   ├── public.blade.php
│   └── auth.blade.php
│
├── components/
│   ├── sidebar.blade.php
│   ├── topbar.blade.php
│   ├── breadcrumb.blade.php
│   ├── page-header.blade.php
│   ├── stat-card.blade.php
│   ├── status-badge.blade.php
│   ├── data-table.blade.php
│   ├── empty-state.blade.php
│   └── confirmation-modal.blade.php
│
├── dashboard/
├── orders/
├── pos/
├── kitchen/
├── menu/
├── tables/
├── staff/
├── payments/
├── reports/
├── subscriptions/
└── public-menu/
```

Reusable components should be implemented using Blade components or partials.

---

# 22. AJAX AND FRONTEND INTERACTION STANDARDS

## 22.1 General Requirements

All AJAX operations must:

- Include CSRF protection where required.
- Validate input.
- Handle loading states.
- Handle validation responses.
- Handle authentication failures.
- Handle network errors.
- Prevent accidental duplicate submissions.
- Refresh affected interface elements.
- Avoid full-page reloads when unnecessary.

## 22.2 Central AJAX Handler

Implement a shared AJAX utility responsible for:

- CSRF token handling.
- Common headers.
- Standard error handling.
- Loading indicators.
- Session expiration handling.
- Consistent response processing.

## 22.3 Example

```javascript
function apiRequest(options) {
    return $.ajax({
        ...options,
        dataType: 'json',
        headers: {
            'Accept': 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
            'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content'),
            ...(options.headers || {})
        }
    });
}
```

For JSON POST requests, configure the content type and serialization explicitly.

## 22.4 Duplicate Submission Prevention

Buttons must be disabled while critical operations are processing.

However, frontend prevention alone is insufficient. Backend idempotency remains mandatory for critical operations.

---

# 23. REALTIME USER INTERFACE

## 23.1 Technology

Use Laravel Reverb and Laravel Echo.

## 23.2 Realtime Components

- POS order notifications.
- Kitchen ticket updates.
- Order status updates.
- Table status changes.
- Payment notifications.
- Menu availability changes.

## 23.3 Connection Indicator

Display:

- Connected.
- Reconnecting.
- Disconnected.

Do not show a connected state when the realtime connection is unavailable.

## 23.4 Recovery

When a connection returns:

1. Reconnect.
2. Refresh the relevant data from the API.
3. Reconcile state.
4. Resume event processing.

Do not rely solely on previously received events.

---

# 24. PERFORMANCE REQUIREMENTS

## 24.1 UI Performance Targets

Initial targets, subject to measurement:

| Operation | Target |
|---|---|
| Dashboard initial load | Under 3 seconds |
| QR menu initial load | Under 3 seconds |
| Ordinary AJAX request | Under 2 seconds |
| POS product selection feedback | Near immediate |
| Order submission | Under 3 seconds |
| Kitchen event delivery | Under 2 seconds under normal conditions |

These are engineering targets, not guaranteed service-level commitments.

## 24.2 Optimization

- Lazy-load product images.
- Compress uploaded images.
- Minimize unnecessary scripts.
- Avoid excessive DOM manipulation.
- Use pagination.
- Cache suitable public menu data.
- Debounce search inputs.
- Optimize chart rendering.
- Avoid repeated API requests.
- Use efficient realtime subscriptions.

## 24.3 Low-Bandwidth Support

The customer QR menu must:

- Avoid oversized images.
- Load essential content first.
- Avoid unnecessary animations.
- Minimize third-party dependencies.
- Display useful loading feedback.
- Handle intermittent connections.

---

# 25. LANGUAGE AND LOCALIZATION

## 25.1 Supported Languages

Initial languages:

- English.
- Kiswahili.

## 25.2 Localization Requirements

All interface labels must use translation keys.

Avoid hardcoding user-facing text throughout Blade templates and JavaScript.

## 25.3 Currency

Default currency:

TZS.

Display example:

`TZS 12,000`

Currency formatting must be consistent across:

- POS.
- QR menu.
- Receipts.
- Payments.
- Reports.
- Dashboard.

## 25.4 Date and Time

Use the tenant's configured timezone.

Default Tanzania timezone:

`Africa/Dar_es_Salaam`

---

# 26. UI SECURITY REQUIREMENTS

Frontend design must not replace backend security.

Requirements:

- Escape user-generated content.
- Avoid unsafe HTML insertion.
- Validate uploads.
- Hide unauthorized actions.
- Enforce permissions server-side.
- Never expose private API credentials.
- Avoid storing sensitive tokens insecurely.
- Prevent accidental sensitive information disclosure.
- Use CSRF protection for session-based requests.

Hidden buttons are not an authorization mechanism.

---

# 27. DESIGN QUALITY ASSURANCE

## 27.1 Browser Testing

Test supported current versions of:

- Google Chrome.
- Microsoft Edge.
- Mozilla Firefox.
- Safari.

## 27.2 Device Testing

Test:

- Desktop monitor.
- Laptop.
- Tablet.
- Android smartphone.
- iPhone where available.

## 27.3 Screen Testing

Every major module must be checked for:

- Responsive behaviour.
- Alignment.
- Overflow.
- Typography.
- Contrast.
- Form validation.
- Loading states.
- Empty states.
- Error states.
- Keyboard usability.
- Touch usability.

## 27.4 Role Testing

Verify that each role sees the correct navigation and available actions.

Test unauthorized access directly against backend endpoints as well as the interface.

---

# 28. UI ACCEPTANCE CRITERIA

| ID | Acceptance Criterion |
|---|---|
| UI-001 | Design system is implemented consistently |
| UI-002 | Authentication pages are responsive |
| UI-003 | Dashboard displays authorized business data |
| UI-004 | Sidebar supports desktop and mobile |
| UI-005 | Role-based navigation works |
| UI-006 | POS supports efficient product selection |
| UI-007 | POS supports modifiers |
| UI-008 | POS supports table selection |
| UI-009 | POS supports checkout |
| UI-010 | POS prevents duplicate interaction |
| UI-011 | Order list supports filters and search |
| UI-012 | Order details display status history |
| UI-013 | Kitchen displays realtime tickets |
| UI-014 | Kitchen supports item status changes |
| UI-015 | Table interface displays table status |
| UI-016 | Menu management supports CRUD operations |
| UI-017 | QR management supports generation and revocation |
| UI-018 | Public menu works on mobile |
| UI-019 | Customer cart works correctly |
| UI-020 | Customer can submit a QR order |
| UI-021 | Customer can track eligible orders |
| UI-022 | Payments display accurate balances |
| UI-023 | Refund forms enforce authorization |
| UI-024 | Reports display appropriate filters |
| UI-025 | Subscription information is understandable |
| UI-026 | Toast and confirmation components work |
| UI-027 | Loading, error and empty states exist |
| UI-028 | English and Kiswahili are supported |
| UI-029 | Responsive layouts work at supported breakpoints |
| UI-030 | Accessibility checks are completed |

---

# 29. IMPLEMENTATION SEQUENCE

Recommended implementation order:

1. Define CSS variables and brand tokens.
2. Implement authentication layout.
3. Implement tenant dashboard layout.
4. Implement sidebar and top navigation.
5. Build reusable UI components.
6. Implement dashboard.
7. Implement menu management.
8. Implement table management.
9. Implement QR management.
10. Implement public QR menu.
11. Implement customer cart and checkout.
12. Implement order management.
13. Implement POS.
14. Implement kitchen display.
15. Implement payments and receipts.
16. Implement cashier shift screens.
17. Implement staff and roles.
18. Implement reports.
19. Implement subscription screens.
20. Implement platform administration.
21. Add localization.
22. Complete responsive testing.
23. Complete accessibility and usability testing.

---

# 30. FINAL DESIGN PRINCIPLES

All TamuTap interfaces must follow these principles:

1. Consistency: components should behave consistently.
2. Clarity: users should understand the purpose of every control.
3. Efficiency: common operations should require minimal steps.
4. Responsiveness: interfaces should adapt to different devices.
5. Accessibility: information should be readable and usable.
6. Feedback: every important action should provide clear feedback.
7. Reliability: UI state must reflect actual server state.
8. Security: unauthorized actions must never be enabled by presentation logic alone.
9. Performance: avoid unnecessary loading and animations.
10. Scalability: components must support future modules.

The POS, kitchen and customer QR menu must receive the highest usability priority because they are directly involved in daily restaurant operations.

---

# 31. DOCUMENT APPROVAL

| Role | Responsibility |
|---|---|
| Product Owner | Approves product experience |
| UI/UX Designer | Validates visual design |
| Frontend Developer | Implements interface |
| Backend Developer | Validates API integration |
| QA Engineer | Tests usability and responsiveness |

---

# END OF DOCUMENT

**Document ID:** SS-UIUX-005  
**Document Title:** User Interface & User Experience Design Specification  
**Product:** TamuTap
