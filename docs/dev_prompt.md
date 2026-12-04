# MASTER DEVELOPMENT PROMPT — SAOLASERVE
## Multi-Tenant Restaurant SaaS | QR Menu | POS | Kitchen Display | Analytics

---

## 1. ROLE AND DEVELOPMENT OBJECTIVE

Act as a senior software architect, Laravel developer, SaaS engineer, database architect, UI/UX designer, security engineer and QA engineer.

Your task is to design and develop **TamuTap**, a commercial, multi-tenant restaurant management SaaS platform.

TamuTap is designed for restaurants, cafés, bars, lounges, fast-food outlets, hotel restaurants and other hospitality businesses, starting with the Tanzanian market.

The platform must allow multiple restaurant businesses to operate independently within a single SaaS platform, each with its own restaurant profile, branches, menus, QR codes, tables, staff, orders, POS, kitchen, reports, settings and subscription.

This is a real software product intended for deployment, commercial use and future expansion.

Do not create a simple demo, static UI or collection of disconnected CRUD pages.

Develop an integrated system where the modules share real database data, enforce business rules, handle errors properly, maintain financial integrity and provide an excellent user experience.

---

## 2. PRODUCT IDENTITY

Product name: TamuTap

Product category: Restaurant Management SaaS

Tagline: One Platform. Every Restaurant Operation.

Target market:
- Restaurants.
- Cafés.
- Fast food.
- Bars and lounges.
- Hotels.
- Food courts.
- Small and medium hospitality businesses.
- Multi-branch restaurant chains.

Initial market: Tanzania.

Future markets: East Africa and other international markets.

The platform should support:
- Tanzanian Shilling (TZS).
- Other currencies.
- English.
- Kiswahili localization architecture.
- Tanzanian mobile money integrations.
- International payment integrations through a configurable provider architecture.

---

## 3. TECHNOLOGY STACK

Use the following technology stack.

### Backend
- Laravel 13, or the latest stable Laravel version supported by the environment at the time of development.
- PHP 8.3 or later, compatible with the selected Laravel version.
- MySQL 8+.
- Laravel Eloquent ORM.
- Laravel validation.
- Laravel middleware.
- Laravel policies and authorization.
- Laravel queues.
- Laravel scheduler.
- Laravel events and listeners.
- Laravel notifications.
- Laravel API architecture where necessary.
- Laravel Reverb for real-time communication where appropriate.

### Frontend
- Bootstrap 5.3.
- HTML5.
- CSS3.
- JavaScript.
- jQuery.
- AJAX.
- Chart.js.
- Bootstrap Icons or Font Awesome.
- SweetAlert2.
- DataTables where appropriate.
- Select2 where appropriate.
- Responsive mobile-first layouts.

### Development principles
- Do not use React.
- Do not use Vue.
- Do not use Angular.
- Do not use Tailwind CSS.
- Do not introduce unnecessary frontend frameworks.
- Prefer Laravel Blade, Bootstrap 5, JavaScript and jQuery.
- Keep frontend code organized and reusable.
- Avoid unnecessary dependency complexity.

### Infrastructure
- Ubuntu VPS.
- Nginx.
- PHP-FPM.
- MySQL.
- Redis.
- Laravel queues.
- Laravel Reverb.
- HTTPS.
- Automated backups.

The architecture should remain deployable on VPS infrastructure and adaptable to shared hosting for limited configurations where technically feasible.

---

## 4. ARCHITECTURAL APPROACH

Build TamuTap using a modular monolithic Laravel architecture.

Do not begin with microservices.

Organize the application into clear business modules.

Recommended modules:

1. SaaS Platform Administration.
2. Tenant Management.
3. Authentication and Authorization.
4. Restaurant Management.
5. Branch Management.
6. Staff Management.
7. Menu Management.
8. Menu Modifiers.
9. Table and Floor Management.
10. QR Code Management.
11. Customer Digital Menu.
12. Customer Ordering.
13. Order Management.
14. Point of Sale.
15. Kitchen Display System.
16. Bar Display System.
17. Payment Management.
18. Receipt Printing.
19. Analytics and Reports.
20. Inventory Management.
21. Recipe Management.
22. Supplier Management.
23. Procurement.
24. Expenses.
25. Customer Management.
26. Notifications.
27. Subscription Management.
28. Audit Logging.
29. System Settings.
30. Integrations.

Each module should have clear responsibilities and communicate through well-defined service interfaces, events and internal APIs where appropriate.

Use service classes for complex business logic.

Do not place the entire business logic inside controllers.

---

## 5. MULTI-TENANT ARCHITECTURE

Implement a secure, shared-database, multi-tenant architecture.

Each tenant must have logically isolated data.

### Tenant structure

SaaS Platform
  └── Tenant
       └── Restaurant
            └── Branch
                 ├── Tables
                 ├── Menus
                 ├── Staff
                 ├── Orders
                 ├── POS
                 ├── Kitchen
                 ├── Inventory
                 └── Reports

A tenant may own one or multiple restaurant brands, subject to the subscription plan.

A restaurant may have multiple branches.

### Tenant isolation requirements

Every tenant-owned entity must be appropriately tenant-scoped.

Implement:
- Tenant identification middleware.
- Tenant-aware Eloquent models or query scopes.
- Tenant-aware service classes.
- Tenant-aware authorization.
- Tenant-aware validation.
- Tenant-aware file storage.
- Tenant-aware API access.
- Tenant-aware reports.
- Tenant-aware exports.
- Tenant-aware background jobs.
- Tenant-aware notifications.
- Tenant-aware caching.

Never trust a tenant ID submitted by the client without verifying the user's authorization and tenant membership.

Do not rely exclusively on frontend filtering for tenant security.

Every query that accesses tenant-owned data must enforce tenant isolation.

Tenant A must never be able to access Tenant B's records by modifying:
- URLs.
- IDs.
- Request parameters.
- AJAX requests.
- API requests.
- Export requests.
- File paths.
- QR identifiers.

Use explicit tenant and branch validation for relationships.

Implement automated tenant isolation tests.

### Tenant identification

Authenticated merchant users should be resolved through verified tenant membership.

Public QR menu requests should resolve tenants and branches using secure public identifiers or validated QR tokens.

Avoid exposing sequential database IDs as public identifiers.

### Tenant status

Support:
- Active.
- Trial.
- Suspended.
- Expired.
- Pending activation.
- Cancelled.

Suspended tenants must be restricted according to platform policy.

Suspension must not destroy historical data.

---

## 6. AUTHENTICATION AND ACCESS CONTROL

Implement a secure authentication system.

Features:
- Login.
- Logout.
- Forgot password.
- Reset password.
- Email verification where applicable.
- Account activation.
- Session management.
- Login rate limiting.
- Password security.
- Optional MFA.
- Login history.
- Session revocation.

### Platform roles

- Super Administrator.
- Platform Support.
- Platform Finance.
- Platform Auditor.

### Restaurant roles

- Restaurant Owner.
- Restaurant Administrator.
- Restaurant Manager.
- Branch Manager.
- Cashier.
- Waiter.
- Kitchen Staff.
- Bar Staff.
- Inventory Manager.
- Accountant.
- Auditor.

Roles should be customizable through permission management.

Use fine-grained permissions.

Examples:

- dashboard.view
- pos.access
- pos.create_order
- pos.modify_order
- pos.discount
- pos.void
- pos.close_order
- pos.payment
- pos.refund
- orders.view
- orders.create
- orders.update
- orders.cancel
- kitchen.view
- kitchen.update_status
- tables.manage
- menu.view
- menu.create
- menu.update
- menu.delete
- inventory.view
- inventory.manage
- inventory.adjust
- inventory.transfer
- reports.view
- reports.financial
- staff.manage
- settings.manage
- subscriptions.manage

Restrict sensitive operations using authorization policies.

Do not use hardcoded role checks throughout controllers.

Use a permission system with consistent authorization policies.

---

## 7. SAAS PLATFORM ADMINISTRATION

Develop a dedicated SaaS administrator portal.

### Platform dashboard

Display:
- Total tenants.
- Active tenants.
- Trial tenants.
- Suspended tenants.
- Total branches.
- Total registered staff.
- Total orders.
- Total platform revenue.
- Subscription revenue.
- Subscription distribution.
- Tenant growth.
- Recent activity.
- Payment activity.
- Expiring subscriptions.
- Support statistics.

### Tenant management

Administrators can:
- Register tenants.
- View tenants.
- Edit tenant information.
- Activate tenants.
- Suspend tenants.
- Restore tenants.
- Assign subscription plans.
- View tenant activity.
- View tenant branches.
- View tenant subscription status.
- Manage tenant limits.
- View onboarding progress.
- Record support notes.

### Subscription management

Manage:
- Plans.
- Pricing.
- Billing periods.
- Trial periods.
- Plan features.
- Branch limits.
- Staff limits.
- Menu item limits.
- Storage limits.
- POS access.
- Inventory access.
- Reporting access.
- API access.
- Subscription status.

Subscription features must be enforced server-side.

### Platform support

Support staff must be able to:
- View support tickets.
- Respond to tickets.
- Categorize tickets.
- Track ticket status.
- View relevant tenant metadata.
- Escalate tickets.

Administrative access to tenant operational data must be controlled, logged and restricted.

---

## 8. RESTAURANT ONBOARDING

Develop an onboarding wizard.

### Step 1: Business information

Collect:
- Restaurant name.
- Business type.
- Logo.
- Description.
- Email.
- Phone.
- Address.
- Website.
- Social media.

### Step 2: Branch information

Collect:
- Branch name.
- Branch address.
- Branch phone.
- Timezone.
- Currency.
- Business hours.

### Step 3: Configuration

Configure:
- Currency.
- Tax.
- Service charge.
- Receipt settings.
- Order types.
- Kitchen settings.
- Table management.

### Step 4: Menu setup

Allow:
- Creating categories.
- Adding menu items.
- Uploading images.
- Setting prices.
- Setting availability.

### Step 5: Tables

Allow:
- Creating tables.
- Naming tables.
- Assigning service areas.
- Generating QR codes.

### Step 6: Staff

Allow the owner to:
- Invite employees.
- Assign roles.
- Assign branches.

### Step 7: Launch

Display onboarding progress.

The owner should be able to launch their restaurant's digital menu when the required setup is complete.

Provide an onboarding checklist on the dashboard.

---

## 9. RESTAURANT AND BRANCH MANAGEMENT

Allow restaurant owners to manage restaurant brands and branches.

### Restaurant

- Restaurant name.
- Logo.
- Cover image.
- Description.
- Contact information.
- Social media.
- Website.
- Default currency.
- Default timezone.
- Tax configuration.
- Service charge configuration.
- Restaurant status.

### Branch

- Branch name.
- Branch code.
- Address.
- Phone.
- Email.
- Timezone.
- Currency.
- Business hours.
- Operational status.
- Manager.
- Service areas.
- Tables.
- POS settings.

Branch-specific operational data must remain correctly associated with the branch.

Allow users to switch branches according to their permissions.

---

## 10. MENU MANAGEMENT

Develop a complete menu management system.

### Categories

Support:
- Category name.
- Description.
- Image.
- Sort order.
- Active status.
- Visibility.
- Scheduled availability.

Examples:
- Breakfast.
- Lunch.
- Dinner.
- Drinks.
- Cocktails.
- Desserts.
- Snacks.
- Main dishes.

### Menu items

Support:
- Item name.
- SKU.
- Description.
- Image.
- Price.
- Category.
- Preparation time.
- Availability.
- Featured status.
- Stock availability.
- Branch availability.
- Tax configuration.
- Sort order.
- Item variants.
- Modifiers.
- Optional dietary labels.
- Active/inactive status.

### Item availability

Allow restaurants to:
- Mark items as available.
- Mark items as sold out.
- Schedule availability.
- Restrict availability by time.
- Restrict availability by branch.

Sold-out items must not be purchasable.

### Menu pricing

Support branch-specific prices where necessary.

Maintain historical order price snapshots.

Changing a menu price must not alter historical orders.

### Menu management UI

Build:
- Category sidebar.
- Item grid or table.
- Search.
- Filters.
- Sort.
- Quick availability toggle.
- Bulk actions.
- Item creation modal.
- Item editing modal.
- Image upload.
- Modifier assignment.

---

## 11. MODIFIERS AND ITEM CUSTOMIZATION

Implement a flexible modifier system.

Examples:
- Size.
- Milk type.
- Extra cheese.
- Extra meat.
- Spice level.
- Toppings.
- Sauce.
- Cooking preference.

### Modifier groups

Support:
- Group name.
- Description.
- Required status.
- Minimum selections.
- Maximum selections.
- Multiple selections.
- Group ordering.
- Availability.

### Modifiers

Support:
- Modifier name.
- Additional price.
- Availability.
- Sort order.
- Active status.

Examples:

Size:
- Small.
- Medium.
- Large.

Add-ons:
- Extra cheese.
- Extra chicken.
- Extra sauce.

Validation must enforce minimum and maximum selection rules.

Modifier pricing must be calculated server-side.

Order items must store modifier snapshots.

---

## 12. TABLE AND FLOOR MANAGEMENT

Develop a professional table management module.

### Service areas

Allow restaurants to create:
- Indoor.
- Outdoor.
- VIP.
- Rooftop.
- Bar.
- Private rooms.

### Tables

Support:
- Table name.
- Table number.
- Capacity.
- Service area.
- Status.
- QR code.
- Active session.
- Branch.

### Table statuses

- Available.
- Occupied.
- Reserved.
- Dirty.
- Cleaning.
- Disabled.

### Table UI

Build a visually appealing floor management screen.

Display tables as cards or a configurable floor layout.

Show:
- Table name.
- Current order.
- Total order value.
- Occupancy.
- Duration.
- Status.

Allow:
- Opening table orders.
- Adding items.
- Viewing orders.
- Transferring orders.
- Merging tables where appropriate.
- Closing tables.
- Splitting bills.
- Reassigning tables.

Ensure table operations are transactional.

---

## 13. DYNAMIC QR CODE SYSTEM

Generate unique QR codes for tables.

### QR functionality

Each QR code must:
- Resolve the correct tenant.
- Resolve the correct restaurant.
- Resolve the correct branch.
- Resolve the correct table.
- Open the public customer menu.
- Support revocation.
- Support regeneration.
- Avoid exposing sensitive database identifiers.

### QR management

Allow:
- Generate QR.
- Download QR.
- Print QR.
- Generate table QR sheets.
- Preview QR.
- Regenerate QR.
- Revoke QR.
- Assign QR to table.
- Customize QR stand layout.

### QR stand printing

Create printable layouts:
- Single table stand.
- Multiple table sheets.
- A4 sheet.
- Downloadable PDF.
- Restaurant logo.
- Table label.
- Instructions.
- QR code.

QR tokens must be non-guessable.

---

## 14. CUSTOMER DIGITAL MENU

Develop a fast, beautiful, mobile-first customer menu.

The customer must not be required to install an application.

### Public menu features

- Restaurant branding.
- Restaurant logo.
- Branch details.
- Menu categories.
- Category scrolling.
- Item search.
- Item images.
- Item descriptions.
- Item prices.
- Item availability.
- Item modifiers.
- Cart.
- Cart quantity controls.
- Order notes.
- Checkout.
- Order submission.
- Order tracking.

### Design

Build a premium hospitality experience.

The menu should be optimized for:
- Smartphones.
- Small screens.
- Tablets.
- Low bandwidth.
- Touch interactions.

### UI features

- Sticky category navigation.
- Smooth scrolling.
- Item cards.
- Item detail modal.
- Modifier selection.
- Cart drawer.
- Floating cart button.
- Checkout page.
- Empty states.
- Loading states.
- Error states.
- Success feedback.

### Customer menu behavior

When a customer scans a table QR:
1. Resolve restaurant and branch.
2. Resolve table.
3. Load published menu.
4. Load available items.
5. Allow item selection.
6. Allow customization.
7. Add items to cart.
8. Submit order.
9. Display order confirmation.
10. Display order tracking.

Validate all order items, modifiers, prices and availability on the server.

Never trust prices submitted by the browser.

---

## 15. CUSTOMER ORDERING ENGINE

Build a robust ordering engine.

### Order types

- Dine-in.
- Takeaway.
- Pickup.
- Delivery, reserved for future expansion.

### Order structure

Support:
- Order number.
- Tenant.
- Restaurant.
- Branch.
- Table.
- Customer.
- Order type.
- Order items.
- Modifiers.
- Quantity.
- Notes.
- Subtotal.
- Discount.
- Tax.
- Service charge.
- Total.
- Payment status.
- Order status.
- Created time.
- Updated time.
- Order source.

### Order sources

- QR menu.
- POS.
- Waiter.
- Delivery integration.
- Other authorized integrations.

### Order number

Generate unique human-readable order numbers per branch or tenant according to configuration.

Do not use a database ID as the only order number.

### Order validation

Validate:
- Item availability.
- Modifier selections.
- Quantity.
- Price.
- Branch availability.
- Table status.
- Tenant.
- Order type.
- Payment configuration.
- Tax configuration.

### Duplicate order protection

Implement idempotency keys.

Repeated submissions must not create duplicate orders.

### Order transaction

Order creation must use database transactions.

### Order status

Support:
- Pending.
- Confirmed.
- Preparing.
- Ready.
- Served.
- Completed.
- Cancelled.

Maintain status history.

Implement configurable workflow rules.

---

## 16. POINT OF SALE

Develop a professional, fast, responsive restaurant POS.

The POS must support:
- Dine-in.
- Takeaway.
- Counter service.
- Waiter orders.
- QR orders.
- Multiple tables.
- Multiple order items.
- Modifiers.
- Discounts.
- Notes.
- Payments.
- Split bills.
- Order transfers.
- Order cancellation.
- Receipt printing.

### POS layout

Use a professional three-section layout when screen space allows.

Left:
- Categories.
- Search.
- Product filters.

Center:
- Product grid.
- Product images.
- Price.
- Availability.

Right:
- Current order.
- Quantity controls.
- Modifier summary.
- Subtotal.
- Discount.
- Tax.
- Service charge.
- Total.

Top:
- Branch.
- Order type.
- Table.
- Cashier.
- Shift.

Bottom:
- Send to kitchen.
- Hold.
- Clear.
- Payment.

### POS requirements

- Fast item selection.
- Keyboard shortcuts.
- Touch support.
- Search.
- Item customization.
- Quantity controls.
- Remove items.
- Notes.
- Order validation.
- Payment.
- Receipt.
- Clear error handling.

### POS order management

Support:
- New order.
- Existing table order.
- Held order.
- Order continuation.
- Order transfer.
- Bill splitting.
- Order cancellation according to permissions.

### Discounts

Support:
- Percentage discount.
- Fixed amount discount.
- Item discount.
- Order discount.

Discount permissions must be enforced.

Record:
- Discount type.
- Amount.
- Reason.
- User.
- Timestamp.

Prevent discounts from exceeding configured limits.

### POS performance

Optimize for fast operations.

Avoid page reloads during routine POS operations.

---

## 17. PAYMENT MANAGEMENT

Build a payment abstraction layer.

### Payment methods

- Cash.
- Mobile money.
- Card.
- Bank transfer.
- Manual digital payment.
- Configurable payment methods.

### Payment features

- Payment recording.
- Payment attempts.
- Payment confirmation.
- Payment references.
- Payment status.
- Partial payments.
- Multiple payments per order.
- Split payments.
- Refund records.
- Reconciliation.

### Payment statuses

- Pending.
- Processing.
- Successful.
- Failed.
- Cancelled.
- Refunded.
- Partially refunded.

### Payment integrity

Payments must not be marked successful solely based on client-side responses.

For external payment providers:
- Validate provider responses.
- Verify webhook signatures.
- Validate amounts.
- Validate currencies.
- Validate order references.
- Prevent duplicate webhook processing.
- Maintain payment logs.
- Implement reconciliation.

### Mobile money architecture

Design an extensible integration architecture for:
- M-Pesa.
- Airtel Money.
- Mixx by Yas.
- HaloPesa.
- Aggregators.

Do not hardcode provider credentials.

Store credentials securely.

Implement provider interfaces.

Do not fake integrations when actual credentials are unavailable.

Use sandbox environments where available.

---

## 18. KITCHEN DISPLAY SYSTEM

Develop a real-time Kitchen Display System.

### Kitchen stations

Support:
- Kitchen.
- Grill.
- Bar.
- Bakery.
- Dessert.
- Custom stations.

### Station routing

Items should be routed according to configurable preparation stations.

Example:
- Coffee → Bar.
- Cocktails → Bar.
- Main dishes → Kitchen.
- Desserts → Dessert station.

### Kitchen order card

Display:
- Order number.
- Table.
- Order type.
- Items.
- Quantities.
- Modifiers.
- Notes.
- Order time.
- Elapsed time.
- Priority.
- Status.

### Kitchen workflow

- New.
- Accepted.
- Preparing.
- Ready.
- Completed.

Support item-level status.

### Kitchen features

- Sound alerts.
- Full-screen display.
- Touch-friendly controls.
- Order timers.
- Station filters.
- Priority orders.
- Ready notification.
- Completion notification
### 18. KITCHEN DISPLAY SYSTEM (CONTINUED)

Additional features:
- Sound alerts for incoming orders.
- Full-screen mode.
- Order timers.
- Station filters.
- Priority orders.
- Ready notifications.
- Completion notifications.
- Item-level completion.
- Order-level completion.
- Realtime updates.
- Connection status.
- Reconnection synchronization.
- Historical orders.
- Performance metrics.

### Kitchen operational rules

- Kitchen staff should not have access to financial administration unless explicitly authorized.
- Kitchen users must not modify item prices.
- Kitchen staff must not change payment records.
- Kitchen updates must be auditable.
- Completed items must retain their status history.
- Reconnected clients must synchronize with the latest server state.

Build a dedicated kitchen display interface, not a repurposed POS screen.

---

## 19. BAR DISPLAY SYSTEM

Develop a separate Bar Display System or a configurable station within the Kitchen Display System.

The system must support:
- Bar orders.
- Cocktail orders.
- Juice orders.
- Beverage orders.
- Coffee orders.
- Custom station routing.

### Bar order workflow

- New.
- Accepted.
- Preparing.
- Ready.
- Completed.

### Bar display features

- Order number.
- Table number.
- Item.
- Quantity.
- Modifiers.
- Preparation notes.
- Timer.
- Priority.
- Status.

Allow authorized restaurant administrators to configure bar stations and assign menu items to them.

The bar interface should use large, touch-friendly controls.

---

## 20. RECEIPT PRINTING SYSTEM

Develop a configurable receipt printing system.

Support:
- 80mm thermal printers.
- 58mm printers where feasible.
- Browser printing.
- Print-friendly HTML.
- POS receipt printing.
- Kitchen tickets.
- Bar tickets.
- Bill printing.
- Reprinting.

### Receipt content

- Restaurant name.
- Logo.
- Address.
- Phone.
- Branch.
- Receipt number.
- Order number.
- Table.
- Cashier.
- Date.
- Items.
- Modifiers.
- Quantities.
- Item prices.
- Discounts.
- Tax.
- Service charge.
- Total.
- Payment details.
- Footer.
- Custom messages.

### Receipt settings

Allow restaurant owners to configure:
- Logo.
- Header.
- Footer.
- Receipt width.
- Displayed information.
- Printer preferences.
- Number of copies.
- Kitchen printing configuration.

### Printing architecture

Create reusable print templates.

Do not rely on printing the entire dashboard.

Implement print-specific CSS.

Provide a print preview.

Allow restaurant users to configure supported printers.

Where direct hardware printing requires an external bridge or local agent, document the integration architecture rather than pretending browsers can universally access printers silently.

### Fiscal receipt compliance

Do not claim that ordinary TamuTap receipts are TRA-compliant fiscal receipts.

Keep fiscal receipt integration separate from ordinary restaurant receipt printing.

Design a future fiscal integration module that can integrate with authorized EFD/VFD systems or approved providers, subject to applicable TRA requirements and verification.

---

## 21. CASHIER SHIFTS AND CASH DRAWER MANAGEMENT

Implement cashier shift management.

### Shift opening

Record:
- Cashier.
- Branch.
- POS terminal.
- Opening time.
- Opening cash.
- Notes.

### Shift operations

Track:
- Cash payments.
- Cash refunds.
- Cash expenses.
- Cash additions.
- Cash removals.
- Cash transfers.
- Voided orders.
- Discounts.
- Payment transactions.

### Shift closing

Calculate:
- Opening cash.
- Cash sales.
- Cash refunds.
- Cash expenses.
- Cash additions.
- Cash removals.
- Expected closing cash.
- Actual closing cash.
- Cash variance.
- Non-cash sales.
- Total sales.

### Cash variance

Allow the cashier to record the actual cash amount.

Calculate the variance.

Require explanations for significant variances according to configurable policy.

### Shift controls

- Prevent unauthorized shift closing.
- Restrict active cashier operations where necessary.
- Maintain shift history.
- Support shift reports.
- Audit cash adjustments.
- Support manager approval for exceptional operations.

Financial calculations must be performed server-side.

---

## 22. BILL SPLITTING

Develop a bill-splitting feature.

Support:
- Split equally.
- Split by item.
- Split by amount.
- Split by customer.
- Partial payments.
- Multiple payment methods.

### Split bill workflow

1. Load an existing order.
2. Select splitting method.
3. Assign items or amounts.
4. Calculate individual totals.
5. Apply tax and service charge according to configured rules.
6. Record payments.
7. Track remaining balance.
8. Close order when settlement conditions are satisfied.

Ensure rounding is handled correctly.

Prevent duplicate payment recording.

Maintain payment history.

Do not allow a split bill to cause the total paid amount to exceed the payable amount unless an explicitly configured overpayment policy allows it.

---

## 23. ANALYTICS AND REPORTING

Develop a comprehensive analytics module.

### Dashboard

Display:
- Today's revenue.
- Today's orders.
- Average order value.
- Orders pending.
- Orders preparing.
- Orders ready.
- Orders completed.
- Top-selling items.
- Sales by category.
- Sales by payment method.
- Sales trends.
- Hourly sales.
- Branch performance.

### Reports

Implement:

1. Daily sales report.
2. Weekly sales report.
3. Monthly sales report.
4. Custom date report.
5. Sales by branch.
6. Sales by cashier.
7. Sales by order type.
8. Sales by category.
9. Sales by item.
10. Sales by payment method.
11. Discounts report.
12. Refund report.
13. Voided orders report.
14. Tax report.
15. Service charge report.
16. Cashier shift report.
17. Table utilization report.
18. Order fulfillment report.
19. Kitchen performance report.
20. Inventory report.
21. Stock movement report.
22. Expense report.
23. Profitability report where reliable cost data exists.

### Reporting features

- Date filters.
- Branch filters.
- Cashier filters.
- Order type filters.
- Search.
- Pagination.
- Sorting.
- CSV export.
- Excel export.
- PDF export where appropriate.
- Print.

### Financial reporting rules

Distinguish:
- Gross sales.
- Discounts.
- Net sales.
- Tax.
- Service charge.
- Refunds.
- Payments received.
- Outstanding balances.

Do not treat order totals, cash received, tax and revenue as interchangeable.

Do not calculate profit unless the system has reliable cost data and the report explicitly defines the calculation.

Reports must be tenant-isolated and permission-protected.

---

## 24. INVENTORY MANAGEMENT

Implement inventory as a configurable module that can be activated according to subscription plans.

### Inventory categories

Examples:
- Food.
- Beverages.
- Vegetables.
- Meat.
- Dairy.
- Packaging.
- Cleaning supplies.
- Other.

### Inventory items

Support:
- Item name.
- SKU.
- Barcode.
- Category.
- Unit.
- Cost price.
- Minimum stock.
- Maximum stock.
- Stock tracking.
- Supplier.
- Storage location.
- Branch.
- Active status.

### Units

Support:
- Kilogram.
- Gram.
- Liter.
- Milliliter.
- Piece.
- Bottle.
- Box.
- Pack.
- Carton.
- Other configurable units.

### Inventory balances

Track stock by:
- Tenant.
- Branch.
- Inventory item.
- Storage location.

### Stock movements

Implement a stock ledger.

Movement types:
- Opening balance.
- Purchase receipt.
- Sale consumption.
- Manual adjustment.
- Stock transfer.
- Return.
- Wastage.
- Stock count correction.
- Production.
- Reversal.

Every stock movement must record:
- Item.
- Branch.
- Location.
- Movement type.
- Quantity.
- Unit.
- Reference.
- User.
- Timestamp.
- Reason.

Do not rely solely on manually edited stock balance fields.

Stock balances should be derived from or reconciled with movement records.

### Inventory features

- Stock balance.
- Low stock alerts.
- Stock history.
- Stock adjustments.
- Stock transfers.
- Stock counts.
- Wastage.
- Expiry tracking where relevant.
- Supplier management.
- Purchase orders.
- Goods receipts.

### Stock adjustment controls

Require:
- Adjustment reason.
- User.
- Timestamp.
- Approval where configured.

Inventory adjustments must be auditable.

---

## 25. RECIPE AND MENU ITEM COSTING

Implement recipe-based inventory consumption.

### Recipe

A recipe should contain:
- Menu item.
- Ingredient.
- Quantity.
- Unit.
- Preparation yield.
- Cost.
- Wastage allowance where configured.

### Recipe examples

A burger may contain:
- Bun.
- Beef patty.
- Cheese.
- Lettuce.
- Sauce.

A coffee may contain:
- Coffee.
- Milk.
- Sugar.

### Recipe functionality

- Create recipes.
- Edit recipes.
- Assign ingredients.
- Calculate recipe costs.
- Calculate estimated food cost.
- Calculate cost percentage.
- Calculate estimated gross margin.
- Support different recipes by branch where necessary.

### Recipe consumption

When an eligible order is completed or reaches a configurable consumption trigger:
- Calculate ingredient consumption.
- Create stock movements.
- Update inventory balances.
- Record the order reference.
- Handle cancellations and reversals correctly.

Consumption must be transactional and idempotent.

Do not deduct stock repeatedly when an order is updated or when a webhook/event is retried.

Allow restaurants to configure inventory consumption timing.

---

## 26. SUPPLIER AND PROCUREMENT MANAGEMENT

Develop supplier management.

### Supplier

Support:
- Supplier name.
- Contact person.
- Phone.
- Email.
- Address.
- Tax information where appropriate.
- Notes.
- Status.

### Purchase orders

Support:
- Purchase order number.
- Supplier.
- Branch.
- Created by.
- Order date.
- Expected delivery.
- Status.
- Items.
- Quantities.
- Unit costs.
- Discounts.
- Total.
- Notes.

### Purchase order statuses

- Draft.
- Pending approval.
- Approved.
- Ordered.
- Partially received.
- Received.
- Cancelled.

### Goods receipts

Allow:
- Receiving items.
- Partial receiving.
- Recording received quantities.
- Recording damaged items.
- Recording discrepancies.
- Updating stock.
- Recording cost snapshots.

### Procurement controls

- Approval workflow.
- Supplier history.
- Purchase history.
- Purchase reports.
- Stock update audit.

Do not automatically mark an entire purchase order received when only some items have been received.

---

## 27. EXPENSE MANAGEMENT

Implement operational expense management.

### Expense categories

Examples:
- Rent.
- Utilities.
- Salaries.
- Transport.
- Maintenance.
- Cleaning.
- Marketing.
- Food purchases.
- Other.

### Expense records

Support:
- Expense number.
- Category.
- Amount.
- Currency.
- Branch.
- Date.
- Description.
- Payment method.
- Recorded by.
- Receipt attachment.
- Approval status.

### Expense workflow

- Draft.
- Submitted.
- Approved.
- Rejected.
- Paid.

### Expense controls

- Role-based approval.
- Receipt uploads.
- Audit logs.
- Branch reports.
- Monthly reports.
- Expense export.

Do not expose expenses to unauthorized users.

---

## 28. CUSTOMER MANAGEMENT AND CUSTOMER HISTORY

Implement customer management without making customer registration mandatory for every QR order.

### Customer information

Optional fields:
- Name.
- Phone.
- Email.
- Preferred language.
- Notes.
- Customer identifier.

### Customer functionality

- Customer registration.
- Customer search.
- Customer history.
- Previous orders.
- Spending history where permitted.
- Customer notes.
- Loyalty-ready architecture.

### Customer privacy

- Collect only necessary information.
- Avoid mandatory personal data for anonymous QR ordering where it is not required.
- Implement access controls.
- Implement data retention policies.
- Protect customer records.
- Support appropriate deletion, anonymization and data access procedures in accordance with applicable law.

---

## 29. RESERVATION MANAGEMENT

Implement restaurant reservations as an optional module.

### Reservation

Support:
- Customer name.
- Phone.
- Email.
- Branch.
- Table.
- Date.
- Time.
- Guest count.
- Notes.
- Status.

### Reservation statuses

- Pending.
- Confirmed.
- Checked in.
- Seated.
- Completed.
- Cancelled.
- No show.

### Reservation features

- Reservation calendar.
- Table availability.
- Reservation management.
- Customer notifications.
- Table assignment.
- Check-in.
- Cancellation.

Avoid table double-booking.

Validate reservation availability server-side.

---

## 30. NOTIFICATIONS

Develop a notification architecture.

### Notification channels

- In-app.
- Email.
- SMS.
- WhatsApp integration where supported.
- Web notifications where appropriate.

### Notification events

- New order.
- Order confirmation.
- Order ready.
- Payment confirmation.
- Refund.
- Low stock.
- Subscription expiry.
- Subscription payment.
- Reservation confirmation.
- Reservation reminder.
- Staff invitation.
- Password reset.
- System alert.

### Notification settings

Allow tenant administrators to configure:
- Notification preferences.
- Recipients.
- Branch.
- Notification types.

Implement queues where appropriate.

Do not send duplicate notifications when events are retried.

---

## 31. SUBSCRIPTION AND BILLING

Develop SaaS subscription management.

### Subscription plans

Allow platform administrators to define:
- Plan name.
- Description.
- Monthly price.
- Annual price.
- Trial period.
- Branch limits.
- User limits.
- Menu item limits.
- Storage limits.
- Module availability.
- API availability.
- Support level.

### Subscription lifecycle

- Trial.
- Active.
- Past due.
- Grace period.
- Suspended.
- Cancelled.
- Expired.

### Subscription functionality

- Subscribe.
- Upgrade.
- Downgrade.
- Renew.
- Cancel.
- Invoice.
- Payment history.
- Grace period.
- Plan enforcement.
- Subscription reminders.

### Feature enforcement

Feature access must be checked server-side.

Do not simply hide restricted features in the frontend.

### Subscription billing

Design the billing system to support:
- Manual payments.
- Bank transfers.
- Mobile money.
- Automated payments where supported.

Maintain billing records independently from restaurant order payment records.

---

## 32. SYSTEM SETTINGS

Develop configurable system settings.

### Platform settings

- Platform name.
- Logo.
- Branding.
- Default currency.
- Default language.
- Timezone.
- Email settings.
- Notification settings.
- Maintenance mode.
- Subscription defaults.
- Security settings.

### Restaurant settings

- Restaurant branding.
- Branch.
- Currency.
- Timezone.
- Tax.
- Service charge.
- Receipt settings.
- POS settings.
- Kitchen settings.
- Order settings.
- Table settings.
- Menu settings.
- Payment settings.
- Business hours.
- Staff permissions.

Settings must be validated.

Sensitive settings must not be exposed through public APIs.

---

## 33. AUDIT LOGGING

Implement a reliable audit log system.

Audit:
- Login.
- Logout.
- Failed login.
- Staff creation.
- Staff modification.
- Role changes.
- Permission changes.
- Menu price changes.
- Menu item changes.
- Order cancellation.
- Refund.
- Discount.
- Cash adjustment.
- Inventory adjustment.
- Stock transfer.
- Subscription changes.
- Settings changes.
- Payment configuration.
- Branch changes.

Audit records should contain:
- Tenant.
- Branch where applicable.
- User.
- Action.
- Entity type.
- Entity ID.
- Timestamp.
- IP where appropriate.
- Context.
- Reason where appropriate.
- Before/after data where safe.

Do not log passwords, secret keys, payment credentials or sensitive authentication tokens.

Protect audit records against unauthorized alteration.

Provide audit reports with permission controls.

---

## 34. API ARCHITECTURE

Develop an API-ready architecture.

Use Laravel API endpoints for integrations and future mobile apps.

### API capabilities

- Authentication.
- Restaurant information.
- Branch information.
- Menus.
- Menu categories.
- Menu items.
- Modifiers.
- Tables.
- QR resolution.
- Order creation.
- Order status.
- Payments.
- Reports where authorized.

### API standards

- Consistent JSON response structure.
- Validation errors.
- Authorization.
- Rate limiting.
- Versioning.
- Pagination.
- Logging.
- Idempotency.
- Documentation.

### API response format

Use a consistent format.

Successful response example:

{
  "success": true,
  "message": "Order created successfully",
  "data": {},
  "meta": {}
}

Error response example:

{
  "success": false,
  "message": "Validation failed",
  "errors": {},
  "data": null
}

Do not expose internal exceptions, database queries or stack traces to users.

Use API versioning where appropriate.

---

## 35. REAL-TIME ARCHITECTURE

Implement real-time communication using Laravel Reverb where supported.

### Real-time events

- New order.
- Order update.
- Order cancellation.
- Kitchen status.
- Ready notification.
- Payment update.
- Table status.
- Inventory alert.

### Real-time architecture

Use:
- Laravel events.
- Broadcast events.
- Reverb.
- WebSocket clients.
- AJAX fallback.
- Queue workers.

### Real-time requirements

- Tenant-scoped channels.
- Branch-scoped channels.
- Authorized private channels.
- Public menu channels where appropriate.
- Secure event payloads.
- Reconnection.
- Synchronization.
- Duplicate event protection.

Do not broadcast sensitive payment details.

Do not use unrestricted public channels for internal operations.

If WebSockets are unavailable, implement polling or AJAX fallback for operational continuity.

---

## 36. PWA AND MOBILE-FIRST EXPERIENCE

Build a progressive web application architecture.

### PWA

Support:
- Responsive layouts.
- Installable application experience.
- Web manifest.
- App icons.
- Service worker where appropriate.
- Basic offline handling.
- Fast loading.

### Offline strategy

Initially, offline support should be limited to safe and practical functions.

Do not claim that all POS, payment or inventory operations are safely offline unless they have a properly implemented offline synchronization architecture.

### Mobile UX

Optimize:
- POS.
- Kitchen.
- Menu management.
- Orders.
- Table management.
- Reports.

Use mobile navigation where appropriate.

Avoid desktop-only layouts.

---

## 37. SECURITY REQUIREMENTS

Implement security throughout the system.

Follow applicable OWASP guidance.

### Authentication security

- Secure password hashing.
- Login rate limiting.
- Session security.
- Password reset security.
- MFA support.
- Session invalidation.
- CSRF protection.

### Application security

- SQL injection protection.
- XSS protection.
- CSRF protection.
- Secure file uploads.
- Authorization.
- Tenant isolation.
- Input validation.
- Output escaping.
- Rate limiting.
- Secure headers.
- HTTPS.
- Secure cookies.
- API security.
- Webhook verification.

### Financial security

- Audit financial operations.
- Prevent duplicate transactions.
- Validate payments.
- Restrict refunds.
- Restrict discounts.
- Restrict voids.
- Maintain transaction history.
- Protect cashier shifts.

### File security

Validate:
- File type.
- File size.
- File extension.
- MIME type.

Store files securely.

Prevent executable uploads.

### Security testing

Test:
- Cross-tenant access.
- IDOR.
- Authentication bypass.
- Privilege escalation.
- CSRF.
- XSS.
- SQL injection.
- Rate limiting.
- File upload attacks.
- Payment webhook attacks.
- Session vulnerabilities.

---

## 38. TANZANIA COMPLIANCE AND LOCALIZATION

Prepare TamuTap for the Tanzanian market.

### Localization

Support:
- TZS.
- English.
- Kiswahili.
- Tanzania phone number formats.
- Tanzania timezone.
- Tanzanian business workflows.

### Payments

Design for local mobile money providers and local payment aggregators.

Do not assume provider APIs are available without verification.

### Tax and fiscal systems

Allow configurable tax rules.

Do not hardcode tax rates as permanent business rules.

Maintain tax snapshots on orders.

Fiscal integration must be treated as a separate integration requiring confirmation of current regulatory and technical requirements.

### Privacy

Review applicable Tanzanian data protection legislation, regulations and obligations.

Implement:
- Privacy-aware customer data collection.
- Appropriate access controls.
- Data retention.
- Security safeguards.
- Consent management where required.
- Data export.
- Data deletion or anonymization where legally appropriate.

Do not claim legal compliance merely because these features exist.

---

## 39. DATABASE DESIGN

Create a well-structured MySQL database.

Use:
- Migrations.
- Foreign keys.
- Indexes.
- Unique constraints.
- Composite constraints where practical.
- Transactional operations.

Use appropriate data types.

### Financial data

Use DECIMAL types for monetary values.

Do not use FLOAT or DOUBLE for monetary amounts.

### Tenant ownership

Tenant-owned tables must have explicit tenant ownership fields where applicable.

Use tenant-aware relationship validation.

### Historical snapshots

Orders must preserve:
- Item names.
- Item prices.
- Item quantities.
- Modifiers.
- Modifier prices.
- Tax.
- Discounts.
- Service charges.
- Currency.
- Branch information as appropriate.

Historical orders must not change when menus, prices or settings are modified.

### Database indexes

Create indexes for common queries, including:
- Tenant.
- Branch.
- Order date.
- Order status.
- Payment status.
- Order number.
- Table.
- Menu category.
- Inventory item.
- Stock movement date.
- Subscription status.

### Schema documentation

Generate:
- ERD.
- Table documentation.
- Relationships.
- Constraints.
- Indexes.
- Migration documentation.

---

## 40. USER INTERFACE AND DESIGN SYSTEM

Build a premium, modern, clean hospitality SaaS UI.

### Design direction

TamuTap should look like a serious commercial SaaS product.

Avoid:
- Generic admin templates.
- Cluttered dashboards.
- Excessive gradients.
- Unnecessary animations.
- Poor spacing.
- Overloaded tables.
- Huge forms.
- Inconsistent typography.
- Low-quality icons.

### Suggested palette

Primary: #0F766E

Primary dark: #115E59

Accent: #F59E0B

Success: #16A34A

Danger: #DC2626

Background: #F8FAFC

Surface: #FFFFFF

Text: #0F172A

Muted: #64748B

The palette can be refined during design implementation.

### UI requirements

- Responsive.
- Accessible.
- Consistent.
- Touch-friendly.
- Professional.
- Fast.
- Easy to navigate.

### Components

Create reusable:
- Buttons.
- Cards.
- Tables.
- Modals.
- Dropdowns.
- Forms.
- Alerts.
- Toast notifications.
- Badges.
- Pagination.
- Search.
- Filters.
- Loading states.
- Empty states.
- Error states.
- Confirmation dialogs.

### UX requirements

- Clear page hierarchy.
- Breadcrumbs.
- Loading indicators.
- AJAX feedback.
- Error feedback.
- Success feedback.
- Validation.
- Responsive sidebar.
- Mobile navigation.
- Accessible labels.
- Keyboard navigation where appropriate.

---

## 41. FRONTEND IMPLEMENTATION RULES

Use Laravel Blade templates.

Organize layouts.

Recommended layout structure:

- layouts/platform.blade.php
- layouts/restaurant.blade.php
- layouts/pos.blade.php
- layouts/kitchen.blade.php
- layouts/public-menu.blade.php

Organize reusable partials.

Use dedicated JavaScript files per module.

Do not place the entire application's JavaScript in one file.

Recommended JavaScript structure:

- platform.js
- dashboard.js
- menu.js
- menu-items.js
- tables.js
- qr.js
- orders.js
- pos.js
- kitchen.js
- inventory.js
- reports.js
- payments.js

Use AJAX for routine operational actions.

Use server-side validation for every operation.

Frontend validation should complement, not replace, backend validation.

Use SweetAlert2 for appropriate confirmation dialogs.

Use toast notifications for routine feedback.

Use DataTables where it genuinely improves large tabular data.

Do not use DataTables for the POS product grid or kitchen interface.

---

## 42. BACKEND IMPLEMENTATION RULES

Use a clean Laravel architecture.

Recommended organization:

Controllers:
- Handle HTTP requests.
- Validate requests.
- Authorize.
- Delegate business logic.
- Return appropriate responses.

Services:
- Implement business logic.
- Coordinate transactions.
- Manage complex workflows.

Models:
- Relationships.
- Casts.
- Appropriate scopes.
- Model-level behavior where suitable.

Policies:
- Authorization.

Form Requests:
- Validation.

Events:
- Domain events.

Listeners:
- Side effects.

Jobs:
- Background processing.

Repositories:
- Use only where they provide meaningful abstraction; avoid unnecessary repository patterns.

Do not create unnecessarily complicated architecture.

Do not put all business logic into controllers.

Do not create controllers with hundreds of lines.

Do not create giant services containing unrelated modules.

---

## 43. ERROR HANDLING

Implement consistent error handling.

Handle:
- Validation errors.
- Unauthorized access.
- Tenant resolution errors.
- Missing records.
- Duplicate requests.
- Payment failures.
- Webhook failures.
- Database errors.
- Network failures.
- Real-time failures.
- File upload errors.

Display user-friendly error messages.

Log technical errors securely.

Do not expose:
- Stack traces.
- SQL queries.
- Passwords.
- API keys.
- Internal file paths.
- Secrets.

---

## 44. PERFORMANCE AND SCALABILITY

Optimize the system.

### Database

- Index frequently queried columns.
- Avoid N+1 queries.
- Use eager loading.
- Use pagination.
- Optimize reports.
- Use database transactions.
- Avoid unnecessarily large result sets.

### Application

- Cache appropriately.
- Use queues.
- Optimize assets.
- Compress images.
- Avoid unnecessary page reloads.
- Avoid excessive polling.
- Use WebSockets where appropriate.

### Reports

Use efficient SQL queries.

Use appropriate caching.

Avoid loading millions of records into application memory.

### Scalability

The application should be designed for progressive scaling.

Do not prematurely implement microservices.

---

## 45. TESTING STRATEGY

Create a comprehensive testing suite.

### Unit tests

Test:
- Pricing.
- Discounts.
- Tax calculations.
- Service charge.
- Modifier calculations.
- Order totals.
- Bill splitting.
- Payment allocation.
- Stock consumption.
- Recipe costing.

### Feature tests

Test:
- Authentication.
- Tenant onboarding.
- Branch management.
- Menu management.
- QR resolution.
- Customer orders.
- POS.
- Kitchen.
- Payments.
- Reports.
- Subscriptions.

### Tenant isolation tests

Create at least two independent tenants.

Verify that Tenant A cannot access Tenant B's:
- Orders.
- Payments.
- Staff.
- Menu.
- Branches.
- Tables.
- Inventory.
- Reports.
- Customers.
- Files.
- Subscriptions.

Test tenant isolation using:
- Browser requests.
- API requests.
- AJAX.
- URL manipulation.
- Query parameters.
- Background jobs.

### Payment tests

Test:
- Successful payment.
- Failed payment.
- Duplicate webhook.
- Invalid webhook.
- Wrong amount.
- Wrong currency.
- Refund.
- Partial refund.
- Reconciliation.

### POS tests

Test:
- Order creation.
- Modifiers.
- Discounts.
- Payments.
- Split bills.
- Receipt printing.
- Order cancellation.
- Shift closing.

### Kitchen tests

Test:
- Order routing.
- Status updates.
- Item completion.
- Reconnection.
- Duplicate event handling.

### Inventory tests

Test:
- Stock receipt.
- Consumption.
- Adjustment.
- Transfer.
- Count.
- Wastage.
- Reversal.

### Automated testing

Use Laravel testing tools.

Maintain reliable automated test coverage for critical business logic and security.

---

## 46. SEEDING AND DEMO ENVIRONMENT

Create realistic demo data.

### Demo tenant

Create a fictional restaurant called:

The Saola Bistro

Create:
- One restaurant.
- Two branches.
- Service areas.
- Tables.
- Categories.
- Menu items.
- Modifiers.
- Staff.
- Sample orders.
- Sample payments.
- Sample kitchen activity.
- Inventory.
- Suppliers.
- Recipes.

Create demo accounts for:
- Platform administrator.
- Restaurant owner.
- Manager.
- Cashier.
- Kitchen staff.
- Inventory manager.

Use documented development credentials only.

Never use demo credentials in production.

---

## 47. DEVELOPMENT ENVIRONMENT

Provide a complete development setup.

### Requirements

- PHP.
- Composer.
- Laravel.
- MySQL.
- Node.js.
- NPM.
- Redis where needed.
- Reverb where needed.

### Documentation

Create:
- README.md.
- Installation guide.
- Environment configuration guide.
- Database setup guide.
- Migration guide.
- Seeding guide.
- Queue guide.
- Reverb guide.
- Deployment guide.
- Backup guide.
- Troubleshooting guide.

Provide clear installation commands.

---

## 48. DEPLOYMENT ARCHITECTURE

Prepare the application for production deployment.

### Production environment

- Ubuntu VPS.
- Nginx.
- PHP-FPM.
- MySQL.
- Redis.
- Laravel queue workers.
- Laravel scheduler.
- Reverb.
- HTTPS.
- Backups.
- Monitoring.

### Deployment requirements

- Environment configuration.
- Secure secrets.
- Database migration.
- Queue worker management.
- Scheduler.
- Reverb management.
- Storage permissions.
- HTTPS.
- Logging.
- Backup.
- Restore procedures.
- Monitoring.

### Backup strategy

Implement or document:
- Daily database backups.
- File backups.
- Offsite storage.
- Retention policy.
- Backup verification.
- Restoration testing.

Do not assume a backup is reliable until restoration has been tested.

---

## 49. IMPLEMENTATION ROADMAP

Develop the platform progressively.

Do not attempt to generate the entire application in a single code-generation response.

Implement the following phases.

### PHASE 1 — FOUNDATION

- Laravel project setup.
- Database setup.
- Authentication.
- Application layouts.
- Design system.
- Tenant architecture.
- Tenant middleware.
- Tenant isolation.
- Platform administrator.
- Roles and permissions.
- Audit logging foundation.

Deliver:
- Working project.
- Authentication.
- Platform dashboard.
- Tenant management.
- Security foundation.

### PHASE 2 — RESTAURANT MANAGEMENT

- Tenant onboarding.
- Restaurant management.
- Branch management.
- Business hours.
- Settings.
- Staff.
- Permissions.
- Branch switching.

Deliver:
- Complete restaurant onboarding.

### PHASE 3 — MENU MANAGEMENT

- Categories.
- Items.
- Images.
- Variants.
- Modifiers.
- Availability.
- Branch pricing.

Deliver:
- Complete menu management.

### PHASE 4 — TABLE AND QR

- Service areas.
- Tables.
- Table management.
- QR codes.
- QR generation.
- QR printing.
- Public QR resolution.

Deliver:
- Functional table management and QR system.

### PHASE 5 — CUSTOMER DIGITAL MENU

- Public restaurant menu.
- Categories.
- Search.
- Item detail.
- Modifiers.
- Cart.
- Checkout.
- Order submission.
- Order tracking.

Deliver:
- Functional customer ordering experience.

### PHASE 6 — ORDER MANAGEMENT

- Order engine.
- Order statuses.
- Order history.
- Order management.
- Order cancellation.
- Order notes.
- Idempotency.

Deliver:
- Complete order management.

### PHASE 7 — POS

- POS interface.
- Dine-in.
- Takeaway.
- Counter orders.
- Modifiers.
- Discounts.
- Bill splitting.
- Payments.
- Cashier shifts.

Deliver:
- Working POS.

### PHASE 8 — KITCHEN AND BAR

- Kitchen display.
- Station routing.
- Realtime.
- Kitchen statuses.
- Bar display.
- Timers.
- Sound.
- Reconnection.

Deliver:
- Operational kitchen and bar system.

### PHASE 9 — PAYMENT AND RECEIPTS

- Payment ledger.
- Payment methods.
- Manual mobile money.
- Payment architecture.
- Refunds.
- Receipt printing.
- Payment reconciliation.

Deliver:
- Complete payment and receipt workflow.

### PHASE 10 — REPORTS

- Dashboard.
- Sales.
- Orders.
- Payments.
- Cashier.
- Discounts.
- Refunds.
- Branch reports.
- Export.

Deliver:
- Complete reporting module.

### PHASE 11 — INVENTORY

- Inventory items.
- Stock.
- Stock movements.
- Transfers.
- Adjustments.
- Stock counts.
- Wastage.
- Suppliers.

Deliver:
- Complete inventory foundation.

### PHASE 12 — RECIPES AND PROCUREMENT

- Recipes.
- Costing.
- Stock consumption.
- Purchase orders.
- Goods receipts.
- Supplier reports.

Deliver:
- Recipe costing and procurement.

### PHASE 13 — EXPENSES AND CUSTOMERS

- Expense management.
- Expense approvals.
- Customer management.
- Customer history.

Deliver:
- Operational management features.

### PHASE 14 — RESERVATIONS AND NOTIFICATIONS

- Reservations.
- Table allocation.
- Notification architecture.
- Email.
- SMS integration architecture.

Deliver:
- Reservations and notification system.

### PHASE 15 — SUBSCRIPTIONS

- SaaS plans.
- Feature restrictions.
- Subscription management.
- Billing.
- Renewal.
- Expiration.
- Platform reporting.

Deliver:
- Commercial SaaS billing foundation.

### PHASE 16 — SECURITY AND QUALITY

- Security audit.
- Tenant isolation audit.
- Performance.
- Testing.
- Mobile.
- UX.
- Error handling.
- Realtime reliability.
- Backup verification.

Deliver:
- Release candidate.

### PHASE 17 — PILOT

Deploy to pilot restaurants.

Collect:
- Feedback.
- Bugs.
- Performance.
- POS usability.
- Kitchen workflow.
- Menu usability.
- Payment issues.

Deliver:
- Stable production release.

---

## 50. AI CODING AGENT WORKING RULES

Follow these instructions throughout development.

### Rule 1: Inspect before building

If an existing codebase is provided:
- Inspect the project.
- Identify the framework.
- Inspect existing migrations.
- Inspect routes.
- Inspect controllers.
- Inspect models.
- Inspect layouts.
- Inspect installed packages.
- Identify existing functionality.

Do not overwrite existing functionality blindly.

### Rule 2: Plan before implementation

Before implementing a phase:
- Identify requirements.
- Identify database changes.
- Identify dependencies.
- Identify routes.
- Identify controllers.
- Identify services.
- Identify views.
- Identify JavaScript.
- Identify security requirements.
- Identify tests.

### Rule 3: Work phase by phase

Do not implement all modules simultaneously.

Complete the current phase before moving to the next phase.

### Rule 4: Build functional features

Do not create static buttons.

Every button must perform a valid action or be clearly disabled with an explanation.

Every form must have validation.

Every CRUD operation must be functional.

### Rule 5: Use AJAX appropriately

Use AJAX for:
- POS operations.
- Table operations.
- Order updates.
- Menu availability.
- Kitchen status.
- Filters.
- Search.
- Modals.
- Routine CRUD operations where appropriate.

Use normal page navigation where AJAX is unnecessary.

### Rule 6: Security first

Never bypass:
- Tenant isolation.
- Authorization.
- Validation.
- CSRF protection.
- Financial controls.

### Rule 7: Database integrity

Use:
- Transactions.
- Foreign keys.
- Constraints.
- Indexes.
- Idempotency.

### Rule 8: Maintainability

Write readable code.

Use meaningful naming.

Avoid:
- Giant controllers.
- Giant JavaScript files.
- Repeated business logic.
- Unnecessary dependencies.
- Hardcoded secrets.
- Hardcoded tenant IDs.

### Rule 9: Testing

After implementing a feature:
- Run relevant tests.
- Fix errors.
- Verify database behavior.
- Verify authorization.
- Verify tenant isolation.
- Verify UI behavior.

Do not claim a feature is complete if it has not been implemented or verified.

### Rule 10: Documentation

Document:
- Architecture.
- Database.
- API.
- Configuration.
- Deployment.
- Security.
- Features.

### Rule 11: Maintain project continuity

Maintain a development progress document.

Create:

`docs/DEVELOPMENT_PROGRESS.md`

It must contain:
- Current phase.
- Completed features.
- Incomplete features.
- Database tables created.
- Routes created.
- Controllers created.
- Services created.
- Views created.
- Tests completed.
- Known bugs.
- Next implementation task.

Update this document at the end of each phase.

### Rule 12: Avoid premature completion

Do not mark a module complete merely because its interface exists.

A module is complete only when:
- Database integration is complete.
- Backend logic is implemented.
- UI is implemented.
- Authorization is implemented.
- Validation is implemented.
- Error handling is implemented.
- Relevant tests pass.

---

## 51. REQUIRED PROJECT DOCUMENTATION

Maintain the following documents:

1. `docs/01_PRODUCT_REQUIREMENTS.md`
2. `docs/02_SYSTEM_ARCHITECTURE.md`
3. `docs/03_DATABASE_DESIGN.md`
4. `docs/04_UI_UX_DESIGN.md`
5. `docs/05_API_DOCUMENTATION.md`
6. `docs/06_SECURITY_DOCUMENTATION.md`
7. `docs/07_TESTING_STRATEGY.md`
8. `docs/08_DEPLOYMENT_GUIDE.md`
9. `docs/09_BUSINESS_AND_PRICING.md`
10. `docs/10_DEVELOPMENT_PROGRESS.md`

Update documents when significant implementation changes occur.

---

## 52. FINAL PRODUCT EXPECTATION

TamuTap must become a professional restaurant operating platform.

A restaurant owner should be able to:

1. Register.
2. Create a restaurant.
3. Configure branches.
4. Add staff.
5. Create categories.
6. Create menu items.
7. Configure modifiers.
8. Create tables.
9. Generate QR codes.
10. Print QR codes.
11. Allow customers to scan QR codes.
12. Receive customer orders.
13. Process POS orders.
14. Send orders to kitchen.
15. Track preparation.
16. Manage bar orders.
17. Accept payments.
18. Print receipts.
19. Manage cashier shifts.
20. Manage inventory.
21. Manage recipes.
22. Manage suppliers.
23. Record expenses.
24. Manage customers.
25. Manage reservations.
26. View reports.
27. Manage subscription.
28. Manage restaurant settings.

The SaaS administrator should be able to:

1. Manage tenants.
2. Manage subscriptions.
3. Manage plans.
4. Manage platform users.
5. Manage tenant status.
6. View platform analytics.
7. Manage support.
8. Monitor operational activity.
9. Manage platform settings.

The system must be:
- Secure.
- Multi-tenant.
- Reliable.
- Responsive.
- Maintainable.
- Scalable.
- Commercially viable.
- Easy to use.
- Suitable for Tanzanian restaurant businesses.

---

# FINAL INSTRUCTION TO THE AI DEVELOPMENT AGENT

Start by analyzing the development environment and confirming the available tools, versions, existing codebase and database.

Then begin PHASE 1.

Do not jump to PHASE 2 until PHASE 1 is implemented, tested and documented.

Do not provide only explanations or sample code.

Implement the actual application files, migrations, models, controllers, services, routes, Blade templates, JavaScript, CSS and tests as required.

When a phase is complete, provide a concise implementation report covering:

- What was implemented.
- Files created or modified.
- Database migrations.
- Routes.
- Features.
- Tests.
- Test results.
- Known limitations.
- Remaining work.
- Next phase.

If a technical issue prevents implementation, explain the issue, investigate it, provide a practical solution and continue where possible.

The goal is to build TamuTap into a real, production-ready restaurant SaaS platform, not merely a prototype.

**Begin with PHASE 1: FOUNDATION.**