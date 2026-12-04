
# SS-INV-026 — Restaurant Inventory, Stock & Procurement Management Specification

**Product:** TamuTap  
**Document ID:** SS-INV-026  
**Document Title:** Restaurant Inventory, Stock & Procurement Management Specification  
**Version:** 1.0  
**Status:** Proposed  
**Prepared:** 18 November 2026  
**Classification:** Functional and Technical Specification  
**Related Documents:** SS-SRS-001, SS-SATD-002, SS-DDD-003, SS-API-004, SS-SEC-006, SS-NOT-015, SS-INT-016, SS-LOG-017, SS-PER-018, SS-ANA-025, SS-MBR-028

---

# 1. INTRODUCTION

## 1.1 Purpose

This document defines the Restaurant Inventory, Stock and Procurement Management module for TamuTap.

The module will allow restaurants to manage:

- Raw ingredients.
- Food supplies.
- Beverages.
- Packaging materials.
- Cleaning supplies.
- Other consumables.
- Stock purchases.
- Supplier records.
- Recipe ingredients.
- Stock consumption.
- Wastage.
- Stock transfers.
- Stock adjustments.
- Inventory valuation.

The objective is to connect restaurant sales with stock management so restaurant owners can understand how much stock they have, where it is located, how it is consumed and when it needs replenishment.

## 1.2 Business Objectives

1. Reduce stock shortages.
2. Reduce unnecessary purchases.
3. Monitor ingredient consumption.
4. Reduce food wastage.
5. Improve purchasing accountability.
6. Track supplier prices.
7. Estimate food and beverage costs.
8. Connect POS sales with ingredient consumption.
9. Improve stock valuation.
10. Provide reliable inventory reports.

## 1.3 Scope

The module includes:

- Inventory item management.
- Inventory categories.
- Units of measurement.
- Stock locations.
- Supplier management.
- Purchase orders.
- Goods receiving.
- Stock ledger.
- Recipe and ingredient management.
- Automatic stock consumption.
- Manual stock adjustments.
- Stock transfers.
- Wastage management.
- Stock counts.
- Reorder levels.
- Inventory valuation.
- Procurement analytics.

## 1.4 Out of Scope for Initial MVP

The following may be implemented later:

- Advanced warehouse management.
- Supplier portals.
- Automated supplier ordering.
- Barcode hardware integrations.
- RFID.
- AI-based demand forecasting.
- Advanced manufacturing and production planning.
- Direct bank or supplier payment automation.

---

# 2. USER ROLES AND PERMISSIONS

## 2.1 Restaurant Owner

Can access all inventory functions permitted by the subscription.

## 2.2 Inventory Manager

Can:

- Create inventory items.
- Record stock movements.
- Manage stock counts.
- Manage suppliers.
- Create purchase orders.
- Receive goods.
- View stock reports.

## 2.3 Restaurant Manager

Can review inventory activity and authorize selected operations.

## 2.4 Branch Manager

Can manage stock at assigned branches.

## 2.5 Kitchen Staff

May view relevant ingredient information and report stock usage or wastage according to permissions.

## 2.6 Accountant

Can view purchase records, stock valuation and authorized financial reports.

## 2.7 Cashier

Does not automatically receive inventory-management permissions.

## 2.8 Suggested Permission Keys

- `inventory.dashboard.view`
- `inventory.items.view`
- `inventory.items.create`
- `inventory.items.update`
- `inventory.items.delete`
- `inventory.stock.view`
- `inventory.stock.adjust`
- `inventory.stock.transfer`
- `inventory.stock.count`
- `inventory.stock.approve`
- `inventory.suppliers.view`
- `inventory.suppliers.manage`
- `inventory.purchase_orders.view`
- `inventory.purchase_orders.create`
- `inventory.purchase_orders.approve`
- `inventory.goods_receive`
- `inventory.recipes.view`
- `inventory.recipes.manage`
- `inventory.wastage.manage`
- `inventory.reports.view`
- `inventory.reports.export`

All permissions must be enforced through Laravel policies and server-side authorization.

---

# 3. INVENTORY ARCHITECTURE

## 3.1 Inventory Item

An inventory item represents a physical resource used or consumed by a restaurant.

Examples:

| Item | Category | Unit |
|---|---|---|
| Rice | Grains | kg |
| Cooking oil | Oils | litre |
| Chicken | Meat | kg |
| Tomatoes | Vegetables | kg |
| Sugar | Dry goods | kg |
| Bottled water | Beverages | bottle |
| Soda | Beverages | bottle |
| Takeaway box | Packaging | piece |

## 3.2 Inventory Item Types

Support:

- Ingredient.
- Beverage.
- Packaging.
- Consumable.
- Finished product.
- Other.

## 3.3 Inventory Categories

Examples:

- Meat.
- Seafood.
- Vegetables.
- Fruits.
- Grains.
- Dairy.
- Oils.
- Spices.
- Beverages.
- Packaging.
- Cleaning materials.

Categories must be tenant-owned.

## 3.4 Inventory Item Fields

Each item should support:

- Name.
- SKU.
- Barcode, optional.
- Category.
- Description.
- Item type.
- Base unit.
- Purchase unit.
- Conversion factor.
- Minimum stock.
- Reorder level.
- Preferred supplier.
- Average purchase cost.
- Current stock quantity.
- Expiry tracking flag.
- Batch tracking flag.
- Active status.

SKU should be unique within the tenant where configured.

---

# 4. UNITS OF MEASUREMENT

## 4.1 Purpose

Inventory items may be purchased and consumed using different units.

Examples:

- Rice purchased in 25 kg bags but consumed in grams.
- Cooking oil purchased in 5-litre containers but consumed in millilitres.
- Eggs purchased by tray but consumed by piece.

## 4.2 Supported Units

### Weight

- Kilogram (kg).
- Gram (g).
- Milligram (mg), where appropriate.

### Volume

- Litre (L).
- Millilitre (ml).

### Count

- Piece.
- Packet.
- Bottle.
- Can.
- Tray.
- Box.
- Carton.
- Bag.

## 4.3 Conversion Rules

Every inventory item must have a base unit.

Example:

Rice:

- Purchase unit: 25 kg bag.
- Base unit: gram.
- Conversion: 25,000 grams per bag.

Cooking oil:

- Purchase unit: 5-litre container.
- Base unit: millilitre.
- Conversion: 5,000 ml per container.

Conversions must be explicit and validated.

Do not assume all packages have identical quantities unless configured.

## 4.4 Precision

Use DECIMAL quantities.

Example:

`DECIMAL(18,6)`

Do not use floating-point arithmetic for stock quantities or costs.

---

# 5. STOCK LOCATIONS

## 5.1 Purpose

Restaurants may store stock in different locations.

Examples:

- Main store.
- Kitchen.
- Bar.
- Cold room.
- Dry store.
- Branch warehouse.

## 5.2 Location Fields

- Name.
- Branch.
- Description.
- Location type.
- Active status.
- Created by.

## 5.3 Location Rules

- Every stock movement must identify its source and/or destination where applicable.
- Stock locations belong to a tenant.
- Branch-specific locations must belong to the appropriate branch.
- A user must not transfer stock between unauthorized branches.

---

# 6. SUPPLIER MANAGEMENT

## 6.1 Purpose

Maintain supplier records and track purchasing history.

## 6.2 Supplier Information

- Supplier name.
- Business name.
- Contact person.
- Phone number.
- Email.
- Address.
- Tax identification information, where lawfully required.
- Payment terms.
- Notes.
- Active status.

## 6.3 Supplier Operations

Users should be able to:

- Add suppliers.
- Edit suppliers.
- View supplier details.
- Disable suppliers.
- Review purchase history.
- Review outstanding supplier balances where accounts payable is implemented.

## 6.4 Supplier Item Catalogue

Allow mapping inventory items to supplier-specific:

- Supplier SKU.
- Purchase unit.
- Purchase price.
- Minimum order quantity.
- Typical delivery time.
- Last purchase date.

Supplier prices should preserve historical purchase records.

---

# 7. PURCHASE ORDER MANAGEMENT

## 7.1 Purpose

Purchase orders record planned purchases before goods are received.

## 7.2 Purchase Order Lifecycle

Statuses:

- Draft.
- Submitted.
- Approved.
- Partially Received.
- Fully Received.
- Cancelled.
- Closed.

## 7.3 Purchase Order Creation

Fields:

- Purchase order number.
- Supplier.
- Branch.
- Receiving location.
- Order date.
- Expected delivery date.
- Currency.
- Items.
- Quantities.
- Unit costs.
- Discounts.
- Taxes, where applicable.
- Additional charges.
- Notes.
- Created by.
- Approved by.

## 7.4 Approval Workflow

Suggested workflow:

1. Inventory manager creates a purchase order.
2. Purchase order remains Draft.
3. User submits it for approval.
4. Authorized manager reviews it.
5. Manager approves or rejects it.
6. Approved purchase order is sent to supplier.
7. Goods are received against the purchase order.

Approval thresholds should be configurable.

## 7.5 Purchase Order Number

Example:

`PO-2026-000001`

Numbers must be generated safely and uniquely within the agreed tenant numbering policy.

## 7.6 Purchase Order Controls

- Prevent unauthorized approval.
- Prevent editing fully received purchase orders.
- Record revisions.
- Preserve historical prices.
- Allow partial deliveries.
- Support cancellation with a reason.
- Do not create stock merely by approving a purchase order.

---

# 8. GOODS RECEIVING

## 8.1 Purpose

Goods receiving records stock physically delivered by suppliers.

## 8.2 Receiving Workflow

1. Open an approved purchase order.
2. Record received quantities.
3. Record rejected quantities.
4. Inspect goods.
5. Record damaged goods.
6. Record batch and expiry information where required.
7. Confirm the receiving location.
8. Submit the receiving record.
9. Update stock through ledger transactions.

## 8.3 Goods Receiving Fields

- Receiving reference.
- Purchase order.
- Supplier.
- Branch.
- Stock location.
- Delivery date.
- Received by.
- Supplier delivery note.
- Received items.
- Accepted quantities.
- Rejected quantities.
- Unit costs.
- Batch numbers.
- Expiry dates.
- Notes.

## 8.4 Partial Receiving

A purchase order may be received in multiple deliveries.

Example:

Ordered: 100 kg rice.

First delivery: 60 kg.

Second delivery: 40 kg.

The purchase order should remain Partially Received after the first delivery and become Fully Received after the final accepted quantity is recorded.

## 8.5 Receiving Controls

- Prevent receiving more than the allowed ordered quantity unless over-receiving is authorized.
- Preserve receiving history.
- Require reasons for rejected goods.
- Prevent duplicate goods-receiving submissions.
- Use database transactions for stock updates.
- Record stock ledger entries.

---

# 9. STOCK LEDGER

## 9.1 Purpose

The stock ledger is the authoritative history of inventory movements.

Every stock change must be traceable.

## 9.2 Movement Types

- Opening Balance.
- Purchase Receipt.
- Sale Consumption.
- Stock Transfer Out.
- Stock Transfer In.
- Stock Adjustment Increase.
- Stock Adjustment Decrease.
- Wastage.
- Return to Supplier.
- Customer Return, where applicable.
- Stock Count Correction.
- Reversal.

## 9.3 Ledger Fields

- id
- tenant_id
- branch_id
- inventory_item_id
- stock_location_id
- movement_type
- quantity_in
- quantity_out
- unit_cost
- total_cost
- reference_type
- reference_id
- movement_reason
- created_by
- occurred_at
- created_at

## 9.4 Ledger Principles

1. Never silently delete confirmed stock movements.
2. Corrections should use reversal or adjustment transactions.
3. Record who performed each movement.
4. Record the source document.
5. Keep quantity and cost history.
6. Enforce tenant and location ownership.
7. Reconcile stock balances against the ledger.

## 9.5 Current Stock

Current stock should be calculated from confirmed movements or maintained through carefully controlled balance summaries.

A summary table may be used for performance.

It must be possible to rebuild the balance from ledger records.

---

# 10. RECIPE AND INGREDIENT MANAGEMENT

## 10.1 Purpose

Recipes connect menu products to inventory ingredients.

This is essential for automatic stock deduction.

## 10.2 Example Recipe

Menu product: Chicken Pilau.

| Ingredient | Quantity | Unit |
|---|---:|---|
| Rice | 200 | g |
| Chicken | 150 | g |
| Cooking oil | 20 | ml |
| Onion | 30 | g |
| Spices | 10 | g |

The recipe describes the expected ingredients consumed for one serving.

## 10.3 Recipe Fields

- Menu item.
- Recipe name.
- Version.
- Serving quantity.
- Preparation instructions.
- Ingredient list.
- Ingredient quantities.
- Ingredient units.
- Optional wastage allowance.
- Effective date.
- Active status.

## 10.4 Recipe Versioning

If a restaurant changes its recipe:

- Create a new version.
- Preserve the previous version.
- Define which version applies to new sales.
- Avoid changing historical consumption records.

## 10.5 Menu Modifiers

Some menu modifiers affect ingredient consumption.

Example:

A customer selects:

- Extra cheese.
- Extra chicken.
- No onions.

The recipe engine should support ingredient adjustments for these options.

Modifier rules must be explicitly configured.

Do not assume every modifier corresponds to stock consumption.

---

# 11. AUTOMATIC STOCK CONSUMPTION

## 11.1 Purpose

Automatically reduce stock when qualifying restaurant sales occur.

## 11.2 Consumption Trigger

The restaurant must configure the stock deduction trigger.

Recommended default:

Deduct inventory when an order reaches the configured confirmed or preparation-start status, according to the restaurant's operational policy.

The selected trigger must be consistent across POS and QR ordering.

## 11.3 Example

A customer orders:

2 Chicken Pilau.

Recipe quantity per serving:

- Rice: 200 g.
- Chicken: 150 g.
- Oil: 20 ml.

Total expected consumption:

- Rice: 400 g.
- Chicken: 300 g.
- Oil: 40 ml.

## 11.4 Consumption Calculation

`Total Ingredient Consumption = Recipe Quantity × Ordered Quantity`

Apply configured modifier adjustments and unit conversions.

## 11.5 Cancellation Handling

If an order is cancelled after stock consumption:

- Do not automatically restore stock in every case.
- Evaluate whether preparation has started.
- Allow authorized users to record recoverable stock or wastage.
- Preserve the original consumption transaction.
- Record any reversal or recovery as a separate movement.

## 11.6 Duplicate Prevention

Use an idempotent inventory consumption reference tied to the qualifying order event.

The same order event must not deduct stock twice.

## 11.7 Insufficient Stock

Support configurable policies:

- Warn and allow sale.
- Block sale.
- Allow authorized override.

The system should not silently allow negative stock if the tenant has disabled negative inventory.

## 11.8 Asynchronous Processing

For operations where immediate stock deduction is not required, use queues.

However, stock availability checks and sales must follow a consistent transaction policy to avoid overselling.

---

# 12. STOCK TRANSFERS

## 12.1 Purpose

Transfer inventory between authorized stock locations.

Examples:

- Main store to kitchen.
- Main store to bar.
- One branch to another.

## 12.2 Transfer Lifecycle

- Draft.
- Submitted.
- Approved.
- In Transit.
- Partially Received.
- Completed.
- Cancelled.

## 12.3 Transfer Fields

- Transfer reference.
- Source location.
- Destination location.
- Requested items.
- Quantities.
- Requested by.
- Approved by.
- Dispatched by.
- Received by.
- Dispatch timestamp.
- Receiving timestamp.
- Notes.

## 12.4 Transfer Accounting

A completed transfer must:

- Reduce stock at the source.
- Increase stock at the destination.
- Preserve the same total quantity across the transfer, subject to documented loss or rejection.

In-transit stock must be represented clearly where the workflow requires it.

Cross-branch transfers must be explicitly authorized.

---

# 13. WASTAGE MANAGEMENT

## 13.1 Purpose

Record stock lost through spoilage, damage, preparation mistakes or other operational causes.

## 13.2 Wastage Reasons

- Expired.
- Spoiled.
- Damaged.
- Burnt during preparation.
- Preparation mistake.
- Spillage.
- Theft or suspected loss.
- Other.

## 13.3 Wastage Fields

- Item.
- Location.
- Quantity.
- Unit cost.
- Total cost.
- Reason.
- Description.
- Recorded by.
- Approved by.
- Timestamp.
- Supporting attachment, optional.

## 13.4 Approval

High-value wastage may require manager approval.

Thresholds should be configurable.

## 13.5 Wastage Reports

Display:

- Wasted quantities.
- Wastage value.
- Wastage by item.
- Wastage by category.
- Wastage by branch.
- Wastage by reason.
- Wastage trends.

Wastage must be a separate movement and must not be hidden inside normal sales consumption.

---

# 14. STOCK COUNTS AND ADJUSTMENTS

## 14.1 Purpose

Allow restaurants to compare physical stock against system balances.

## 14.2 Stock Count Workflow

1. Create a stock count session.
2. Select branch and location.
3. Select items.
4. Record physical quantities.
5. Calculate variance.
6. Review differences.
7. Submit for approval.
8. Post approved adjustments.
9. Generate a count report.

## 14.3 Count Types

- Full stock count.
- Category stock count.
- Selected-item count.
- Cycle count.

## 14.4 Stock Variance

`Stock Variance = Physical Quantity - System Quantity`

Positive variance means excess physical stock.

Negative variance means missing physical stock.

## 14.5 Approval Controls

Material differences should require approval.

The system must record:

- System quantity at count time.
- Counted quantity.
- Variance.
- Reason.
- Approver.
- Adjustment reference.

## 14.6 Concurrent Operations

The system must account for stock movements occurring while a count is in progress.

Use a documented snapshot or cutoff strategy so the final adjustment does not overwrite legitimate sales, purchases or transfers.

---

# 15. EXPIRY AND BATCH MANAGEMENT

## 15.1 Purpose

Track inventory batches and expiry dates for perishable products.

## 15.2 Batch Fields

- Batch number.
- Inventory item.
- Supplier.
- Receiving reference.
- Quantity received.
- Remaining quantity.
- Purchase cost.
- Manufacturing date, optional.
- Expiry date.
- Stock location.

## 15.3 Expiry Alerts

Notify authorized users about:

- Items approaching expiry.
- Items expiring today.
- Expired stock.

Suggested alert intervals:

- 30 days.
- 14 days.
- 7 days.
- 1 day.

These intervals must be configurable.

## 15.4 Stock Consumption Policy

Support:

- FIFO: First In, First Out.
- FEFO: First Expired, First Out.

FEFO is recommended for perishable inventory.

The selected policy should be applied consistently when a recipe consumes tracked batches.

---

# 16. REORDER LEVELS AND LOW-STOCK ALERTS

## 16.1 Purpose

Help restaurants identify when items need replenishment.

## 16.2 Item Settings

Each item may define:

- Minimum stock.
- Reorder point.
- Preferred reorder quantity.
- Preferred supplier.
- Lead time.

## 16.3 Low-Stock Calculation

`Available Stock = On-Hand Stock - Reserved Stock`

`Reorder Trigger = Available Stock <= Reorder Point`

Reserved stock must only be used where reservation is implemented.

## 16.4 Alerts

- Low stock.
- Out of stock.
- Expiring stock.
- Expired stock.
- Pending purchase delivery.

Notifications should use SS-NOT-015.

## 16.5 Suggested Reorder List

Display:

- Item.
- Current stock.
- Reorder level.
- Suggested quantity.
- Preferred supplier.
- Last purchase price.

Suggested quantities are recommendations and should not automatically create purchase orders without approval.

---

# 17. INVENTORY VALUATION AND COSTING

## 17.1 Purpose

Estimate the financial value of stock held by a restaurant.

## 17.2 Costing Methods

Support a defined costing method:

- Weighted Average Cost.
- FIFO.

The initial implementation should select one costing method and apply it consistently.

Recommended MVP approach: weighted average cost for simpler operational costing, while retaining batch-level information where expiry tracking is enabled.

A future version may add full FIFO valuation.

## 17.3 Weighted Average Cost

Example:

Existing stock:

10 kg at TSh 5,000 per kg.

New purchase:

10 kg at TSh 6,000 per kg.

New weighted average:

`(10 × 5,000 + 10 × 6,000) / 20 = TSh 5,500 per kg`

## 17.4 Inventory Valuation

`Inventory Value = Quantity On Hand × Applicable Unit Cost`

## 17.5 Important Controls

- Use decimal-safe arithmetic.
- Preserve purchase costs.
- Record valuation adjustments.
- Reconcile ledger and balance values.
- Define treatment for returns and damaged goods.
- Do not describe estimated ingredient costs as audited accounting profit.

---

# 18. FOOD COST AND MENU PROFITABILITY

## 18.1 Purpose

Estimate the ingredient cost of menu products.

## 18.2 Recipe Cost

`Recipe Cost = Sum of Ingredient Quantity × Ingredient Unit Cost`

## 18.3 Example

Chicken Pilau:

| Ingredient | Quantity | Cost |
|---|---:|---:|
| Rice | 200 g | TSh 600 |
| Chicken | 150 g | TSh 1,500 |
| Oil | 20 ml | TSh 200 |
| Onion and spices | Combined | TSh 300 |

Estimated ingredient cost:

TSh 2,600.

If the selling price is TSh 7,000:

`Estimated Food Cost Percentage = (2,600 / 7,000) × 100`

= 37.14%.

## 18.4 Reporting

Display:

- Selling price.
- Estimated recipe cost.
- Estimated gross contribution.
- Food cost percentage.

Clearly identify estimates.

These figures do not represent complete profit because labour, utilities, rent, tax, delivery fees and other operating expenses may not be included.

## 18.5 Historical Costing

Use the applicable recipe and cost information at the time of sale.

Do not recalculate historical order profitability using today's ingredient prices unless the report is explicitly labelled as a current-cost simulation.

---

# 19. DATABASE DESIGN

Proposed tables must be reconciled with SS-DDD-003 before implementation.

Every tenant-owned table must include `tenant_id`.

Branch-scoped records must include `branch_id` where appropriate.

## 19.1 inventory_categories

- id
- tenant_id
- name
- description
- parent_id
- status
- created_at
- updated_at

## 19.2 inventory_units

- id
- tenant_id
- name
- abbreviation
- unit_type
- precision_scale
- created_at
- updated_at

## 19.3 inventory_items

- id
- tenant_id
- category_id
- name
- sku
- barcode
- item_type
- base_unit_id
- purchase_unit_id
- conversion_factor
- reorder_level
- minimum_stock
- average_cost
- track_expiry
- track_batches
- allow_negative_stock
- status
- created_at
- updated_at

## 19.4 stock_locations

- id
- tenant_id
- branch_id
- name
- location_type
- description
- status
- created_at
- updated_at

## 19.5 inventory_suppliers

- id
- tenant_id
- supplier_name
- contact_person
- phone
- email
- address
- tax_identifier
- payment_terms
- status
- created_at
- updated_at

## 19.6 supplier_items

- id
- tenant_id
- supplier_id
- inventory_item_id
- supplier_sku
- purchase_unit_id
- conversion_factor
- last_purchase_price
- minimum_order_quantity
- lead_time_days
- created_at
- updated_at

## 19.7 purchase_orders

- id
- tenant_id
- branch_id
- supplier_id
- purchase_order_number
- status
- order_date
- expected_delivery_date
- currency_code
- subtotal
- discount_total
- tax_total
- additional_charges
- grand_total
- created_by
- approved_by
- approved_at
- notes
- created_at
- updated_at

## 19.8 purchase_order_items

- id
- tenant_id
- purchase_order_id
- inventory_item_id
- description
- ordered_quantity
- received_quantity
- unit_id
- unit_cost
- discount_amount
- tax_amount
- line_total
- created_at
- updated_at

## 19.9 goods_receipts

- id
- tenant_id
- branch_id
- purchase_order_id
- supplier_id
- stock_location_id
- receipt_number
- supplier_delivery_reference
- received_by
- received_at
- status
- notes
- created_at
- updated_at

## 19.10 goods_receipt_items

- id
- tenant_id
- goods_receipt_id
- purchase_order_item_id
- inventory_item_id
- received_quantity
- accepted_quantity
- rejected_quantity
- unit_cost
- batch_number
- expiry_date
- created_at
- updated_at

## 19.11 stock_movements

- id
- tenant_id
- branch_id
- inventory_item_id
- stock_location_id
- movement_type
- quantity_in
- quantity_out
- unit_cost
- total_cost
- reference_type
- reference_id
- idempotency_key
- created_by
- occurred_at
- created_at

## 19.12 stock_balances

- id
- tenant_id
- branch_id
- inventory_item_id
- stock_location_id
- quantity_on_hand
- average_unit_cost
- updated_at

Unique key:

`tenant_id + stock_location_id + inventory_item_id`

## 19.13 inventory_recipes

- id
- tenant_id
- menu_item_id
- recipe_name
- version_number
- serving_quantity
- status
- effective_from
- effective_until
- created_by
- created_at
- updated_at

## 19.14 inventory_recipe_items

- id
- tenant_id
- recipe_id
- inventory_item_id
- quantity_required
- unit_id
- wastage_percentage
- created_at
- updated_at

## 19.15 inventory_recipe_modifiers

- id
- tenant_id
- recipe_id
- menu_modifier_id
- inventory_item_id
- quantity_adjustment
- unit_id
- adjustment_type
- created_at
- updated_at

## 19.16 stock_transfers

- id
- tenant_id
- source_branch_id
- destination_branch_id
- source_location_id
- destination_location_id
- transfer_number
- status
- requested_by
- approved_by
- dispatched_at
- received_at
- created_at
- updated_at

## 19.17 stock_transfer_items

- id
- tenant_id
- stock_transfer_id
- inventory_item_id
- requested_quantity
- dispatched_quantity
- received_quantity
- unit_id
- created_at
- updated_at

## 19.18 stock_counts

- id
- tenant_id
- branch_id
- stock_location_id
- count_number
- status
- count_started_at
- count_completed_at
- created_by
- approved_by
- approved_at
- created_at
- updated_at

## 19.19 stock_count_items

- id
- tenant_id
- stock_count_id
- inventory_item_id
- system_quantity_snapshot
- counted_quantity
- variance_quantity
- reason
- created_at
- updated_at

## 19.20 inventory_wastage

- id
- tenant_id
- branch_id
- stock_location_id
- inventory_item_id
- quantity
- unit_cost
- total_cost
- wastage_reason
- description
- recorded_by
- approved_by
- created_at
- updated_at

## 19.21 inventory_batches

- id
- tenant_id
- inventory_item_id
- stock_location_id
- supplier_id
- goods_receipt_id
- batch_number
- received_quantity
- remaining_quantity
- unit_cost
- manufactured_at
- expiry_date
- created_at
- updated_at

## 19.22 inventory_alerts

- id
- tenant_id
- branch_id
- inventory_item_id
- alert_type
- alert_message
- status
- created_at
- resolved_at

## 19.23 Database Integrity Rules

- Use foreign keys.
- Use appropriate composite indexes.
- Prevent cross-tenant relationships.
- Use database transactions for stock posting.
- Protect stock balances against concurrent updates.
- Preserve immutable posted stock movements.
- Use reversal records for corrections.
- Maintain consistent units.
- Prevent duplicate consumption events.
- Ensure purchase receipt quantities cannot silently exceed approved limits.

---

# 20. API SPECIFICATION

Base path:

`/api/v1/tenant/inventory/`

## 20.1 Inventory Items

| Method | Endpoint | Purpose |
|---|---|---|
| GET | /items | List inventory items |
| POST | /items | Create item |
| GET | /items/{id} | Item details |
| PUT | /items/{id} | Update item |
| DELETE | /items/{id} | Disable/archive item |

## 20.2 Stock

| Method | Endpoint | Purpose |
|---|---|---|
| GET | /stock | Stock balances |
| GET | /stock/movements | Movement history |
| POST | /stock/adjustments | Request adjustment |
| POST | /stock/transfers | Create transfer |
| POST | /stock/counts | Create stock count |
| POST | /stock/counts/{id}/submit | Submit stock count |

## 20.3 Suppliers

| Method | Endpoint | Purpose |
|---|---|---|
| GET | /suppliers | List suppliers |
| POST | /suppliers | Create supplier |
| GET | /suppliers/{id} | Supplier details |
| PUT | /suppliers/{id} | Update supplier |

## 20.4 Purchasing

| Method | Endpoint | Purpose |
|---|---|---|
| GET | /purchase-orders | List orders |
| POST | /purchase-orders | Create purchase order |
| GET | /purchase-orders/{id} | Order details |
| POST | /purchase-orders/{id}/submit | Submit |
| POST | /purchase-orders/{id}/approve | Approve |
| POST | /purchase-orders/{id}/cancel | Cancel |

## 20.5 Goods Receiving

| Method | Endpoint | Purpose |
|---|---|---|
| GET | /goods-receipts | List receipts |
| POST | /goods-receipts | Record delivery |
| GET | /goods-receipts/{id} | Receipt details |
| POST | /goods-receipts/{id}/confirm | Confirm receiving |

## 20.6 Recipes

| Method | Endpoint | Purpose |
|---|---|---|
| GET | /recipes | List recipes |
| POST | /recipes | Create recipe |
| GET | /recipes/{id} | Recipe details |
| PUT | /recipes/{id} | Update recipe |
| POST | /recipes/{id}/activate | Activate recipe |

## 20.7 Reports

| Method | Endpoint | Purpose |
|---|---|---|
| GET | /reports/stock | Stock report |
| GET | /reports/movements | Movement report |
| GET | /reports/valuation | Stock valuation |
| GET | /reports/wastage | Wastage report |
| GET | /reports/purchases | Purchase report |
| GET | /reports/low-stock | Low-stock report |
| GET | /reports/expiry | Expiry report |
| GET | /reports/food-cost | Recipe cost report |

All endpoints must enforce tenant, branch and location access.

---

# 21. USER INTERFACE REQUIREMENTS

## 21.1 Inventory Dashboard

Display:

- Total inventory items.
- Total stock value.
- Low-stock items.
- Out-of-stock items.
- Expiring items.
- Recent stock movements.
- Recent purchases.
- Wastage summary.

## 21.2 Inventory Item Management

Provide:

- Item listing.
- Search.
- Category filter.
- Branch/location filter.
- Item creation.
- Unit configuration.
- Reorder settings.
- Supplier mapping.
- Item details.
- Movement history.

## 21.3 Purchasing Interface

Provide:

- Supplier selection.
- Purchase order form.
- Item selection.
- Quantity and unit.
- Cost calculation.
- Approval workflow.
- Delivery tracking.
- Goods receiving.

## 21.4 Recipe Editor

Allow authorized users to:

- Select a menu product.
- Add ingredients.
- Set quantities.
- Configure units.
- Add modifier adjustments.
- Review estimated cost.
- Save recipe versions.

## 21.5 Stock Count Interface

Support a simple interface suitable for use on phones and tablets inside kitchens and storage areas.

Provide:

- Item search.
- Physical quantity entry.
- Variance calculation.
- Count completion.
- Approval.

## 21.6 Technology

- Laravel Blade.
- Bootstrap 5.
- jQuery.
- AJAX.
- JavaScript.
- Chart.js for reporting.
- Server-side pagination.
- Responsive tables and forms.

---

# 22. NOTIFICATIONS

Integrate with SS-NOT-015.

Notification events:

- Low stock.
- Out of stock.
- Expiring stock.
- Expired stock.
- Purchase order awaiting approval.
- Purchase order approved.
- Purchase order rejected.
- Goods received.
- Stock transfer dispatched.
- Stock transfer received.
- Stock count awaiting approval.
- Unusual stock adjustment.

Notification recipients must be configurable by role and branch.

Avoid excessive alerts by supporting deduplication and configurable thresholds.

---

# 23. PERFORMANCE AND RELIABILITY

1. Use database transactions for all confirmed stock postings.
2. Protect balances from concurrent updates.
3. Use idempotency for order consumption.
4. Index tenant, branch, item and location references.
5. Use pagination for movement history.
6. Use queues for appropriate background calculations.
7. Keep POS order submission responsive.
8. Monitor inventory posting failures.
9. Make stock balances rebuildable.
10. Test high-volume stock movements.

Follow SS-PER-018.

---

# 24. SECURITY AND AUDIT

Requirements:

- Strict tenant isolation.
- Branch and location authorization.
- Role-based permissions.
- Approval controls.
- Audit trail for stock adjustments.
- Audit trail for purchase approvals.
- Audit trail for goods receiving.
- Protected supplier information.
- Protected inventory exports.
- Validated quantities and unit conversions.
- Protection against duplicate stock posting.
- No unauthorized stock movement deletion.

Follow SS-SEC-006 and SS-LOG-017.

---

# 25. TESTING REQUIREMENTS

## 25.1 Functional Tests

- Create inventory item.
- Configure units.
- Create supplier.
- Create purchase order.
- Approve purchase order.
- Receive goods.
- Receive partial delivery.
- Record rejected goods.
- Create recipe.
- Calculate recipe cost.
- Deduct stock from sale.
- Record wastage.
- Transfer stock.
- Count stock.
- Approve stock adjustment.
- Generate inventory reports.
- Generate expiry alerts.

## 25.2 Inventory Integrity Tests

- Duplicate order events do not deduct stock twice.
- Partial goods receipts do not overstate stock.
- Cancelled orders follow configured recovery rules.
- Reversals preserve movement history.
- Concurrent sales do not create incorrect balances.
- Stock transfers preserve quantity.
- Unit conversions produce correct quantities.
- Batch consumption does not exceed remaining quantities.

## 25.3 Security Tests

- Tenant A cannot view Tenant B inventory.
- Branch users cannot access unauthorized branches.
- Unauthorized staff cannot approve purchases.
- Unauthorized staff cannot adjust stock.
- Private supplier data is protected.
- Inventory exports are permission-controlled.

---

# 26. ACCEPTANCE CRITERIA

| ID | Requirement |
|---|---|
| INV-001 | Authorized users can create inventory items |
| INV-002 | Inventory categories are supported |
| INV-003 | Units of measurement are configurable |
| INV-004 | Unit conversions are accurate |
| INV-005 | Stock locations are supported |
| INV-006 | Supplier management is available |
| INV-007 | Purchase orders can be created |
| INV-008 | Purchase orders support approval |
| INV-009 | Partial goods receiving is supported |
| INV-010 | Confirmed receiving updates stock |
| INV-011 | Every stock movement is recorded |
| INV-012 | Stock balances can be reconciled |
| INV-013 | Recipes can be linked to menu products |
| INV-014 | Recipe versions are preserved |
| INV-015 | Configured sales trigger stock consumption |
| INV-016 | Duplicate consumption events are prevented |
| INV-017 | Stock adjustments are permission-controlled |
| INV-018 | Stock transfers are supported |
| INV-019 | Wastage is recorded separately |
| INV-020 | Stock counts are supported |
| INV-021 | Stock count differences require appropriate approval |
| INV-022 | Batch tracking is supported where enabled |
| INV-023 | Expiry alerts are supported |
| INV-024 | Low-stock alerts are supported |
| INV-025 | Inventory valuation is available |
| INV-026 | Recipe costs can be calculated |
| INV-027 | Inventory reports are available |
| INV-028 | Tenant and branch isolation is enforced |
| INV-029 | Stock transactions are concurrency-safe |
| INV-030 | Stock history remains auditable |

---

# 27. IMPLEMENTATION ROADMAP

## Phase 1 — Inventory Foundation

- Inventory categories.
- Inventory items.
- Units of measurement.
- Stock locations.
- Stock balances.
- Stock ledger.
- Opening balances.

## Phase 2 — Purchasing

- Suppliers.
- Supplier item catalogue.
- Purchase orders.
- Approval workflow.
- Goods receiving.
- Partial deliveries.

## Phase 3 — Recipes and POS Integration

- Recipe management.
- Ingredient mapping.
- Modifier adjustments.
- Stock consumption.
- Cancellation handling.
- Idempotency controls.

## Phase 4 — Stock Control

- Transfers.
- Wastage.
- Stock counts.
- Adjustments.
- Low-stock alerts.

## Phase 5 — Advanced Inventory

- Batch tracking.
- Expiry management.
- FEFO.
- Inventory valuation.
- Food cost analytics.
- Procurement analytics.

---

# 28. MVP SCOPE

Recommended initial release:

1. Inventory item management.
2. Inventory categories.
3. Units of measurement.
4. Stock locations.
5. Suppliers.
6. Purchase orders.
7. Goods receiving.
8. Stock ledger.
9. Manual stock adjustments.
10. Basic inventory reports.

Recipe-based automatic deduction should be introduced after the stock ledger and POS integration have passed integrity testing.

This avoids introducing unreliable stock calculations into restaurant operations.

---

# 29. FUTURE ENHANCEMENTS

- Barcode scanning.
- Mobile stock counting.
- Supplier portal.
- Supplier price comparison.
- Automated purchase recommendations.
- AI demand forecasting.
- Advanced FIFO valuation.
- Recipe production planning.
- Kitchen production batches.
- Multi-warehouse management.
- Procurement approvals by financial thresholds.
- Integration with accounting software.
- Integration with supplier ordering platforms.

---

# 30. OPEN IMPLEMENTATION DECISIONS

1. Final costing method.
2. Whether negative stock is allowed.
3. Default stock deduction trigger.
4. Whether stock consumption is synchronous or queued for each workflow.
5. Purchase approval thresholds.
6. Stock count approval thresholds.
7. Batch tracking requirements.
8. Expiry alert intervals.
9. Whether inventory is included in all subscription plans.
10. Whether cross-branch stock transfers are included in the first release.
11. Whether supplier balances and accounts payable are included.
12. How taxes and additional purchase costs affect inventory valuation.

---

# 31. FINAL DESIGN PRINCIPLES

- The stock ledger is the authoritative movement history.
- Every confirmed stock movement must be traceable.
- Recipe consumption must be based on explicit configuration.
- POS sales must not create duplicate stock deductions.
- Stock transfers must preserve quantity.
- Wastage must be separately recorded.
- Financial and quantity calculations must use decimal-safe arithmetic.
- Historical purchases and costs must remain available.
- Inventory operations must respect tenant and branch boundaries.
- The system should remain usable by restaurant employees without advanced accounting knowledge.

---

# 32. DOCUMENT APPROVAL

| Role | Name | Signature | Date |
|---|---|---|---|
| Product Owner | | | |
| Technical Lead | | | |
| Inventory Reviewer | | | |
| Finance Reviewer | | | |

**End of Document SS-INV-026**
