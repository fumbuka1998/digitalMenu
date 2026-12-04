
# SS-EXT-029 — Future Extensions & Advanced Features Specification

**Product:** TamuTap  
**Document ID:** SS-EXT-029  
**Document Title:** Future Extensions & Advanced Features Specification  
**Version:** 1.0  
**Status:** Proposed  
**Prepared:** 18 November 2026  
**Classification:** Product Strategy & Technical Specification  
**Related Documents:** SS-SRS-001, SS-SATD-002, SS-DDD-003, SS-API-004, SS-SEC-006, SS-BRD-011, SS-IMP-012, SS-INT-016, SS-LOG-017, SS-PER-018, SS-DR-019, SS-LGL-020, SS-SUP-024, SS-ANA-025, SS-INV-026, SS-MOB-027, SS-MBR-028

---

# 1. INTRODUCTION

## 1.1 Purpose

This document establishes the future product extension strategy for TamuTap.

It identifies advanced modules and capabilities that may be developed after the core restaurant management platform is stable.

The document provides:

- Future functional requirements.
- Potential customer value.
- Suggested technical architecture.
- Integration requirements.
- Data model extensions.
- Dependencies.
- Security considerations.
- Implementation priorities.
- Acceptance criteria.

## 1.2 Product Vision

TamuTap aims to become a comprehensive digital operating platform for restaurants and hospitality businesses.

The long-term product should help restaurant owners:

- Manage daily operations.
- Receive and process orders.
- Control inventory.
- Understand business performance.
- Manage customers.
- Increase repeat purchases.
- Coordinate delivery.
- Manage reservations.
- Automate routine work.
- Make better business decisions.

## 1.3 Product Development Philosophy

Do not develop every feature at once.

Every extension must be evaluated based on:

1. Customer demand.
2. Business value.
3. Development cost.
4. Operational complexity.
5. Security implications.
6. Integration requirements.
7. Support requirements.
8. Revenue potential.

The core platform must remain reliable before advanced modules are introduced.

---

# 2. FEATURE CLASSIFICATION

Future features are grouped into the following categories.

| Category | Description |
|---|---|
| Customer Experience | Features directly improving customer interactions |
| Restaurant Operations | Features improving daily restaurant management |
| Revenue Growth | Features supporting sales and customer retention |
| Business Intelligence | Advanced reporting and decision support |
| Automation | Reducing repetitive manual work |
| Integrations | Connecting external systems and services |
| Enterprise | Capabilities for larger restaurant organizations |
| Artificial Intelligence | Intelligent assistance and analysis |

## 2.1 Development Priority

Use the following classifications:

- P1 — High-value extension.
- P2 — Medium-priority extension.
- P3 — Advanced or specialized extension.
- Research — Requires validation before development.

These priorities are proposed and should be reviewed using customer feedback.

---

# 3. TABLE RESERVATION MANAGEMENT

**Priority:** P1  
**Category:** Customer Experience / Restaurant Operations

## 3.1 Purpose

Allow customers to reserve restaurant tables before visiting.

## 3.2 Business Requirements

Customers should be able to:

- View reservation availability.
- Select a date.
- Select a time.
- Select guest count.
- Choose a preferred seating area where supported.
- Submit a reservation request.
- Receive confirmation.
- Modify or cancel reservations according to restaurant policy.

Restaurant staff should be able to:

- View reservations.
- Confirm or reject requests.
- Manage seating availability.
- Assign tables.
- Record walk-in customers.
- Track no-shows.
- Manage reservation status.

## 3.3 Reservation Statuses

- Pending.
- Confirmed.
- Seated.
- Completed.
- Cancelled.
- Rejected.
- No Show.

## 3.4 Reservation Workflow

1. Customer opens the restaurant reservation page.
2. Customer selects date and guest count.
3. System checks available capacity.
4. Customer submits reservation.
5. Restaurant receives notification.
6. Authorized staff confirm or reject.
7. Customer receives the result.
8. Staff assign a table when appropriate.
9. Reservation is marked seated.
10. Reservation is completed after the visit.

## 3.5 Reservation Rules

- Prevent conflicting confirmed reservations.
- Support configurable seating durations.
- Support booking windows.
- Support minimum and maximum guest counts.
- Support cancellation policies.
- Support reservation notes.
- Allow staff-managed reservations.
- Support special dates and closure periods.

A reservation must not guarantee a specific table until the restaurant confirms the assignment.

## 3.6 Suggested Database Tables

- `reservation_settings`
- `reservations`
- `reservation_guests`
- `reservation_tables`
- `reservation_events`
- `reservation_time_slots`
- `reservation_blackout_dates`

All tenant-owned records must include `tenant_id`. Branch-specific reservations must include `branch_id`.

## 3.7 Future Enhancements

- Deposits.
- Reservation fees.
- Automated reminders.
- Waitlists.
- Group reservations.
- Event bookings.
- Customer reservation history.
- Table optimization.

Deposits and fees must integrate with the payment architecture in SS-INT-016 and financial controls in SS-BIL-022 where relevant.

---

# 4. DELIVERY AND TAKEAWAY MANAGEMENT

**Priority:** P1  
**Category:** Customer Experience / Revenue Growth

## 4.1 Purpose

Support restaurant delivery and takeaway workflows.

## 4.2 Delivery Types

- Customer pickup.
- Restaurant-managed delivery.
- Third-party delivery.
- Scheduled delivery.
- Local courier delivery.

## 4.3 Customer Features

Customers may:

- Choose delivery or pickup.
- Enter a delivery address.
- Provide delivery instructions.
- Select a preferred time where supported.
- Track order progress.
- Receive delivery notifications.

## 4.4 Restaurant Features

Staff may:

- Accept or reject delivery orders.
- Configure delivery zones.
- Configure minimum order values.
- Configure delivery fees.
- Assign delivery personnel.
- Track delivery status.
- Record delivery completion.

## 4.5 Delivery Statuses

- Pending.
- Accepted.
- Preparing.
- Ready for Pickup.
- Assigned.
- Picked Up.
- In Transit.
- Delivered.
- Failed.
- Cancelled.

## 4.6 Delivery Zones

A restaurant should be able to define:

- Zone name.
- Coverage area.
- Delivery fee.
- Minimum order amount.
- Estimated delivery time.
- Active status.

Possible future coverage methods:

- Postal or administrative area.
- Radius from branch.
- Polygon on a map.
- Manually maintained delivery locations.

## 4.7 Delivery Personnel

Support:

- Staff delivery drivers.
- External courier assignments.
- Driver contact details.
- Delivery assignment history.
- Delivery status updates.

## 4.8 Suggested Database Tables

- `delivery_settings`
- `delivery_zones`
- `delivery_zone_rules`
- `customer_addresses`
- `deliveries`
- `delivery_assignments`
- `delivery_events`
- `delivery_drivers`
- `delivery_providers`

## 4.9 Integration Requirements

Potential integrations include:

- Mapping and geocoding providers.
- SMS notifications.
- WhatsApp notifications.
- External courier APIs.
- Payment providers.

Provider selection must follow SS-INT-016.

## 4.10 Security and Privacy

- Protect customer addresses.
- Restrict access to delivery information.
- Avoid exposing private addresses in public order URLs.
- Define retention rules for delivery data.
- Require authorized access to driver information.

---

# 5. CUSTOMER RELATIONSHIP MANAGEMENT (CRM)

**Priority:** P1  
**Category:** Customer Experience / Revenue Growth

## 5.1 Purpose

Provide restaurants with customer relationship management capabilities.

## 5.2 Customer Profiles

A customer profile may include:

- Customer name.
- Phone number.
- Email.
- Preferred language.
- Order history.
- Favourite products.
- Last visit.
- Total spending.
- Loyalty information.
- Communication preferences.

## 5.3 Customer Identification

Possible identification methods:

- Phone number.
- Email address.
- Customer account.
- Loyalty identifier.
- Optional guest checkout details.

Customers should not be forced to register an account merely to view a QR menu.

## 5.4 CRM Features

- Customer directory.
- Customer search.
- Purchase history.
- Customer segmentation.
- Customer notes.
- Favourite items.
- Customer activity.
- Repeat-customer reports.
- Customer feedback.
- Marketing preferences.

## 5.5 Customer Segments

Examples:

- New customers.
- Returning customers.
- Frequent customers.
- High-spending customers.
- Inactive customers.
- Customers who frequently order specific categories.

Segmentation must use transparent, configurable criteria.

## 5.6 Suggested Database Tables

- `customers`
- `customer_contacts`
- `customer_addresses`
- `customer_segments`
- `customer_segment_members`
- `customer_notes`
- `customer_preferences`
- `customer_consents`
- `customer_activity_events`

Customer records should support tenant-level ownership and carefully controlled branch-level visibility.

## 5.7 Privacy Requirements

- Collect only necessary customer information.
- Document the purpose of collection.
- Respect marketing preferences and consent requirements.
- Support applicable data subject requests.
- Restrict access to customer profiles.
- Avoid exposing customer information in analytics exports without authorization.

Refer to SS-LGL-020 for legal and privacy review.

---

# 6. LOYALTY AND REWARDS PROGRAMME

**Priority:** P1  
**Category:** Revenue Growth

## 6.1 Purpose

Help restaurants encourage repeat purchases through customer rewards.

## 6.2 Loyalty Models

Support configurable models:

### Points-Based Rewards

Customers earn points based on eligible purchases.

Example:

- Every TSh 1,000 spent earns 1 point.
- 100 points may qualify for a reward.

All rates must be configurable.

### Visit-Based Rewards

Example:

- Buy 5 coffees.
- Receive the 6th coffee free.

### Cashback-Style Rewards

A configurable percentage of eligible purchases is credited to a reward balance.

This is a promotional benefit, not automatically a cash withdrawal entitlement.

### Tier-Based Loyalty

Possible tiers:

- Bronze.
- Silver.
- Gold.
- Platinum.

Each tier may have different benefits.

## 6.3 Loyalty Transactions

Every points adjustment must create a transaction record.

Transaction types:

- Earn.
- Redeem.
- Expire.
- Reverse.
- Manual Adjustment.

Never store only a mutable points balance without transaction history.

## 6.4 Loyalty Rules

- Points are calculated from eligible transactions.
- Cancelled orders must not earn points.
- Refunds must reverse eligible rewards.
- Redemptions must be validated server-side.
- Prevent duplicate reward issuance.
- Support expiration policies.
- Record manual adjustments with an audit reason.

## 6.5 Suggested Database Tables

- `loyalty_programs`
- `loyalty_tiers`
- `loyalty_rules`
- `customer_loyalty_accounts`
- `loyalty_transactions`
- `loyalty_rewards`
- `loyalty_redemptions`
- `loyalty_adjustments`

## 6.6 Future Enhancements

- Referral rewards.
- Birthday rewards.
- Campaign-specific points.
- Shared loyalty across branches.
- Partner rewards.
- Digital loyalty cards.

---

# 7. PROMOTIONS AND CAMPAIGN MANAGEMENT

**Priority:** P1  
**Category:** Revenue Growth

## 7.1 Purpose

Allow restaurant owners to create marketing campaigns and promotional offers.

## 7.2 Promotion Types

- Percentage discount.
- Fixed amount discount.
- Buy one get one.
- Bundle offer.
- Free item.
- Happy-hour pricing.
- Customer-specific offer.
- Loyalty reward offer.

## 7.3 Promotion Configuration

Each promotion should define:

- Name.
- Description.
- Promotion code.
- Start date.
- End date.
- Applicable branches.
- Applicable menu items.
- Minimum purchase.
- Maximum discount.
- Usage limit.
- Customer eligibility.
- Active status.

## 7.4 Promotion Validation

The server must validate:

- Promotion status.
- Validity dates.
- Branch eligibility.
- Product eligibility.
- Usage limits.
- Customer eligibility.
- Discount calculation.

Never trust a discount amount supplied by the browser.

## 7.5 Promotion Audit

Record:

- Created by.
- Approved by where required.
- Modified values.
- Usage history.
- Redemption history.

## 7.6 Suggested Database Tables

- `promotions`
- `promotion_rules`
- `promotion_branches`
- `promotion_items`
- `promotion_codes`
- `promotion_redemptions`
- `promotion_events`

---

# 8. ADVANCED INVENTORY AND PROCUREMENT

**Priority:** P2  
**Category:** Restaurant Operations

This module extends SS-INV-026.

## 8.1 Advanced Capabilities

- Supplier price comparison.
- Automated purchase suggestions.
- Supplier performance analysis.
- Purchase approval workflows.
- Multiple warehouses.
- Central procurement.
- Forecast-based purchasing.
- Batch traceability.
- Advanced expiry management.
- Inventory demand forecasting.
- Stock variance investigation.

## 8.2 Supplier Performance

Track:

- Delivery reliability.
- Average delivery time.
- Purchase price trends.
- Quality issues.
- Rejected deliveries.
- Outstanding supplier invoices.

## 8.3 Purchase Recommendations

Generate recommendations using:

- Current stock.
- Minimum stock levels.
- Recent consumption.
- Sales forecasts.
- Pending purchase orders.
- Supplier lead time.

Recommendations must not automatically create financial commitments without authorization.

## 8.4 Advanced Costing

Possible methods:

- Weighted average cost.
- FIFO.
- Other accounting-approved costing policies where required.

Costing policy must be configured consistently and historical cost records preserved.

## 8.5 Suggested Additional Tables

- `supplier_price_history`
- `supplier_performance_metrics`
- `purchase_approval_workflows`
- `purchase_approvals`
- `warehouse_locations`
- `inventory_forecasts`
- `inventory_reorder_recommendations`
- `inventory_variance_cases`

---

# 9. EMPLOYEE MANAGEMENT AND WORKFORCE SCHEDULING

**Priority:** P2  
**Category:** Restaurant Operations

## 9.1 Purpose

Support employee scheduling and basic workforce management.

## 9.2 Features

- Employee profiles.
- Branch assignments.
- Shift schedules.
- Availability.
- Leave requests.
- Shift swaps.
- Attendance records.
- Late arrival records.
- Overtime summaries.
- Role-based access.

## 9.3 Scheduling

Managers should be able to:

- Create shifts.
- Assign employees.
- Check availability.
- Prevent overlapping shifts.
- Publish schedules.
- Notify employees.
- Record schedule changes.

## 9.4 Attendance

Possible attendance methods:

- Manager confirmation.
- PIN-based check-in.
- Authorized device check-in.
- Optional location-aware attendance.

Location tracking must be transparent, necessary and reviewed for privacy compliance.

## 9.5 Suggested Database Tables

- `employee_profiles`
- `employee_availability`
- `work_shifts`
- `shift_assignments`
- `shift_swap_requests`
- `leave_requests`
- `attendance_records`
- `attendance_events`

## 9.6 Future Payroll Integration

Payroll calculations, statutory deductions and employment compliance should not be assumed to be part of the initial workforce module.

A later payroll integration should be separately researched and legally reviewed.

---

# 10. ADVANCED KITCHEN MANAGEMENT

**Priority:** P2  
**Category:** Restaurant Operations

## 10.1 Kitchen Stations

Support configurable stations:

- Grill.
- Fryer.
- Drinks.
- Bakery.
- Main Kitchen.
- Dessert.

## 10.2 Order Routing

Orders may be routed automatically based on:

- Product category.
- Preparation station.
- Branch.
- Order type.

## 10.3 Preparation Tracking

Track:

- Order received.
- Preparation started.
- Preparation paused.
- Preparation completed.
- Quality check.
- Ready for collection.

## 10.4 Kitchen Performance

Metrics:

- Average preparation time.
- Delayed orders.
- Station workload.
- Orders completed.
- Preparation time by product.

## 10.5 Advanced Features

- Kitchen display customization.
- Sound notifications.
- Priority orders.
- Preparation timers.
- Kitchen capacity management.
- Ingredient shortage warnings.
- Multiple kitchen screens.

---

# 11. CUSTOMER FEEDBACK AND REVIEWS

**Priority:** P2  
**Category:** Customer Experience

## 11.1 Purpose

Collect structured customer feedback about restaurant experiences.

## 11.2 Feedback Channels

- QR receipt feedback.
- Post-order feedback.
- Reservation feedback.
- Customer portal.
- Optional external review links.

## 11.3 Feedback Categories

- Food quality.
- Service.
- Cleanliness.
- Waiting time.
- Value for money.
- Overall experience.

## 11.4 Feedback Management

Authorized restaurant users may:

- View feedback.
- Filter by branch.
- Respond privately.
- Mark issues for follow-up.
- Track complaint resolution.

## 11.5 Privacy

Do not publicly expose customer contact details.

Feedback publication must be controlled and subject to moderation.

## 11.6 Suggested Database Tables

- `customer_feedback`
- `feedback_categories`
- `feedback_responses`
- `feedback_followups`
- `feedback_moderation_events`

---

# 12. ADVANCED ANALYTICS AND BUSINESS INTELLIGENCE

**Priority:** P1/P2  
**Category:** Business Intelligence

This module extends SS-ANA-025.

## 12.1 Advanced Reports

- Revenue trends.
- Sales forecasts.
- Product profitability estimates.
- Food cost trends.
- Branch comparisons.
- Customer retention.
- Repeat purchase rate.
- Promotion performance.
- Supplier cost trends.
- Inventory turnover.
- Cashier performance.
- Peak operating hours.

## 12.2 Sales Forecasting

Use historical sales data to estimate future demand.

Possible inputs:

- Day of week.
- Season.
- Historical orders.
- Product popularity.
- Branch.
- Promotions.
- Special events where reliable data exists.

Forecasts must clearly be labelled as estimates.

## 12.3 Profitability Analysis

Distinguish:

- Gross sales.
- Discounts.
- Refunds.
- Net sales.
- Cost of goods sold.
- Operating expenses.
- Estimated contribution.
- Net profit where all necessary accounting data is available.

Do not label revenue minus ingredient cost as net profit.

## 12.4 Executive Dashboard

For larger customers, provide:

- Organization-wide performance.
- Branch comparison.
- Financial summaries.
- Operational efficiency.
- Customer retention.
- Inventory health.
- Growth indicators.

## 12.5 Data Architecture

Initial approach:

- MySQL transactional records.
- Indexed reporting queries.
- Scheduled aggregates where needed.
- Controlled report exports.

Future approach:

- Reporting warehouse.
- ETL pipelines.
- Historical snapshots.
- Analytical models.
- Advanced BI tools.

A separate data warehouse should only be introduced when reporting workload and business value justify it.

---

# 13. ARTIFICIAL INTELLIGENCE FEATURES

**Priority:** Research / P2 / P3  
**Category:** Artificial Intelligence

## 13.1 Purpose

Use AI to assist restaurant owners and managers with insights, support and routine analysis.

AI must be an assistant, not an uncontrolled authority over financial or operational records.

## 13.2 AI Business Assistant

Possible questions:

- What were my sales yesterday?
- Which products sold best this month?
- Which branch performed best?
- Which products are frequently out of stock?
- What are the busiest hours?
- Which menu items have declining sales?

Responses must be grounded in authorized TamuTap data.

## 13.3 AI Report Summaries

Generate summaries such as:

"Sales increased compared with the previous reporting period. The increase was concentrated in the Masaki branch."

Every summary should include:

- Reporting period.
- Relevant branch scope.
- Source metrics.
- Calculation definitions.
- Any known data limitations.

## 13.4 AI Menu Assistant

Possible features:

- Improve menu descriptions.
- Translate English to Kiswahili.
- Suggest category descriptions.
- Generate promotional copy.
- Improve readability.
- Suggest menu organization.

AI-generated content must be reviewed before publication.

## 13.5 AI Inventory Assistant

Possible capabilities:

- Identify unusually high stock consumption.
- Highlight potential wastage.
- Estimate replenishment requirements.
- Detect unusual purchase price changes.
- Identify recurring stock shortages.

Recommendations must not automatically authorize stock adjustments or purchase orders.

## 13.6 AI Customer Support Assistant

Possible capabilities:

- Answer common product questions.
- Guide users through workflows.
- Search help centre articles.
- Suggest relevant documentation.
- Escalate unresolved issues to support agents.

AI must not independently access private tenant data unless the user is authenticated and authorized for that data.

## 13.7 AI Architecture

Use a provider-independent service layer.

Possible components:

- AI provider adapter.
- Prompt templates.
- Context builder.
- Permission checker.
- Data retrieval service.
- Output validator.
- Usage and cost tracker.
- Audit service.

Do not expose unrestricted database access or arbitrary SQL execution to an AI model.

## 13.8 AI Safety Controls

- Enforce tenant isolation.
- Enforce branch permissions.
- Minimize sensitive context.
- Avoid sending unnecessary personal data to providers.
- Log usage without storing unnecessary sensitive prompts.
- Validate generated recommendations.
- Require human confirmation for important actions.
- Rate-limit AI requests.
- Configure spending limits.

## 13.9 Suggested Tables

- `ai_provider_configurations`
- `ai_usage_records`
- `ai_conversations`
- `ai_messages`
- `ai_prompt_templates`
- `ai_generated_content`
- `ai_recommendations`
- `ai_feedback`

AI conversation retention and external processing require privacy review.

---

# 14. ADVANCED AUTOMATION AND WORKFLOWS

**Priority:** P2  
**Category:** Automation

## 14.1 Purpose

Allow restaurants to automate repetitive activities.

## 14.2 Example Automations

- Notify manager when stock falls below threshold.
- Alert owner when daily sales exceed a target.
- Remind staff about pending orders.
- Notify customers about reservation confirmations.
- Generate daily sales summaries.
- Alert management about unusual refunds.
- Remind managers about expiring inventory.

## 14.3 Workflow Components

A workflow may contain:

1. Trigger.
2. Conditions.
3. Actions.
4. Execution history.
5. Failure handling.

## 14.4 Trigger Examples

- New order.
- Order completed.
- Payment verified.
- Stock threshold reached.
- Reservation created.
- Branch closed.
- Subscription status changed.

## 14.5 Action Examples

- Send notification.
- Create internal task.
- Generate report.
- Alert manager.
- Update non-financial workflow status.

## 14.6 Safety

Workflows must not bypass:

- Permissions.
- Financial approval requirements.
- Payment verification.
- Audit requirements.
- Tenant isolation.

## 14.7 Suggested Tables

- `automation_workflows`
- `automation_triggers`
- `automation_conditions`
- `automation_actions`
- `automation_executions`
- `automation_execution_logs`

---

# 15. WHATSAPP, SMS AND CUSTOMER COMMUNICATION

**Priority:** P1/P2  
**Category:** Integrations

## 15.1 Purpose

Improve customer communication through supported channels.

## 15.2 Potential Features

- Order confirmation.
- Order status notifications.
- Reservation reminders.
- Payment confirmation.
- Promotional messages.
- Customer support conversations.
- Feedback requests.

## 15.3 WhatsApp Integration

Evaluate official WhatsApp Business Platform capabilities.

Potential requirements:

- Business account configuration.
- Approved message templates where required.
- Webhook verification.
- Delivery status tracking.
- Opt-in and opt-out management.
- Message cost tracking.

Avoid unofficial automation methods that may expose customers to account restrictions or unreliable delivery.

## 15.4 SMS Integration

Support provider adapters.

Requirements:

- Sender ID configuration where approved.
- Delivery reports.
- Retry controls.
- Message templates.
- Cost tracking.
- Consent and suppression lists.

## 15.5 Communication Preferences

Customers should be able to manage applicable communication preferences.

Operational notifications and marketing communications must be treated according to their distinct legal and consent requirements.

---

# 16. ACCOUNTING AND FINANCIAL INTEGRATIONS

**Priority:** P2  
**Category:** Enterprise / Integrations

## 16.1 Purpose

Allow restaurants to connect TamuTap with accounting and financial systems.

## 16.2 Potential Capabilities

- Sales summaries.
- Payment reconciliation.
- Expense records.
- Supplier invoices.
- Tax summaries.
- Inventory valuation.
- Journal export.
- Customer balances where supported.

## 16.3 Integration Strategy

Use adapters rather than hardcoding one accounting provider.

Potential integration categories:

- Accounting software.
- Bookkeeping platforms.
- Bank statement imports.
- Payment settlement reports.

## 16.4 Financial Controls

- Do not duplicate financial transactions.
- Preserve source references.
- Track export status.
- Support reconciliation.
- Record failed integrations.
- Require authorization for financial exports.

## 16.5 Fiscal Compliance

Operational POS receipts must not be represented as certified TRA fiscal receipts unless the necessary fiscal compliance requirements and approved integration are satisfied.

Fiscal device or approved fiscal-system integration requires a separate legal and technical assessment.

---

# 17. FRANCHISE MANAGEMENT

**Priority:** P3  
**Category:** Enterprise

## 17.1 Purpose

Support businesses operating through franchise arrangements.

## 17.2 Potential Features

- Franchise directory.
- Franchise ownership records.
- Brand standards.
- Central menu governance.
- Franchise-specific branches.
- Royalty calculation.
- Franchise performance reports.
- Central promotions.
- Franchise agreements and documents.

## 17.3 Architecture Considerations

Franchise relationships may not fit the simple tenant-to-branch model.

A future franchise module may require:

- Parent organization.
- Franchise organization.
- Franchise agreement.
- Brand ownership.
- Franchise reporting scope.
- Financial settlement rules.

This must be designed as a distinct organizational model rather than weakening existing tenant isolation.

## 17.4 Security

Franchise owners must not automatically access private data belonging to other franchisees.

---

# 18. CUSTOMER MOBILE APPLICATION

**Priority:** Research / P3  
**Category:** Customer Experience

## 18.1 Product Strategy

The initial customer experience should remain accessible through QR-enabled web pages and PWA capabilities described in SS-MOB-027.

A dedicated mobile application should only be developed when customer adoption justifies it.

## 18.2 Potential Features

- Restaurant discovery.
- Customer accounts.
- Favourite restaurants.
- Order history.
- Loyalty wallet.
- Reservations.
- Delivery tracking.
- Digital receipts.
- Promotions.
- Customer support.

## 18.3 Technology Options

Potential approaches:

- Flutter.
- Native Android.
- Native iOS.
- PWA enhancements.

The decision must consider:

- Development resources.
- Maintenance cost.
- Platform support.
- Customer demand.
- Push notification requirements.
- App store requirements.

---

# 19. RESTAURANT DISCOVERY AND MARKETPLACE

**Priority:** P3  
**Category:** Revenue Growth

## 19.1 Purpose

Potentially create a customer-facing discovery platform where customers can discover participating restaurants.

## 19.2 Features

- Restaurant directory.
- Search.
- Location filters.
- Cuisine filters.
- Restaurant profiles.
- Menus.
- Opening hours.
- Promotions.
- Reservations.
- Ordering links.

## 19.3 Business Model Options

- Free restaurant listing.
- Sponsored placement.
- Subscription-based enhanced profiles.
- Commission on marketplace orders.

Any marketplace commission model must be commercially validated.

## 19.4 Risks

- Customer acquisition cost.
- Competition with established platforms.
- Restaurant participation.
- Marketplace support.
- Delivery coordination.
- Payment settlement complexity.

Do not make marketplace development a prerequisite for the core SaaS business.

---

# 20. MULTI-CURRENCY AND INTERNATIONAL EXPANSION

**Priority:** P3  
**Category:** Enterprise

## 20.1 Purpose

Prepare TamuTap for future expansion beyond Tanzania.

## 20.2 Capabilities

- Country configuration.
- Currency configuration.
- Localized date and number formats.
- Language configuration.
- Country-specific payment providers.
- Country-specific taxes.
- Localized receipts.
- Regional privacy settings.

## 20.3 Currency Rules

- Store currency codes explicitly.
- Use DECIMAL for money.
- Never assume all branches use TZS forever.
- Do not add different currencies without an explicit conversion policy.
- Preserve the original transaction currency.
- Record exchange rates and conversion timestamps where conversion is performed.

## 20.4 Localization

Potential languages:

- English.
- Kiswahili.
- French.
- Arabic.
- Other market-specific languages.

Translations must be maintained consistently across customer and administration interfaces.

---

# 21. FISCAL AND TAX SYSTEM INTEGRATION

**Priority:** Research / P1 where legally required

## 21.1 Purpose

Evaluate integrations with applicable fiscal systems and tax reporting requirements.

## 21.2 Scope

Potential capabilities:

- Fiscal receipt issuance.
- Fiscal invoice references.
- Transaction submission.
- Fiscal device integration.
- Submission status.
- Error handling.
- Reconciliation.
- Audit trail.

## 21.3 Important Compliance Principle

TamuTap's ordinary operational receipt is not automatically a TRA fiscal receipt.

Before implementing fiscal functionality:

1. Research current TRA requirements.
2. Identify approved systems and device requirements.
3. Confirm applicable restaurant obligations.
4. Confirm technical integration specifications.
5. Verify certification and approval requirements.
6. Obtain professional compliance advice.
7. Test using approved environments.

Never claim fiscal compliance merely because a receipt contains a tax amount or business identification number.

---

# 22. ENTERPRISE SECURITY AND GOVERNANCE EXTENSIONS

**Priority:** P2/P3  
**Category:** Enterprise

## 22.1 Advanced Access Controls

- Single sign-on where appropriate.
- Advanced MFA policies.
- Organization-level security policies.
- IP restrictions where appropriate.
- Session management.
- Central access reviews.

## 22.2 Advanced Audit

- Long-term audit retention.
- Exportable audit reports.
- Privileged action alerts.
- Security event correlation.
- Approval workflows.

## 22.3 Data Governance

- Data classification.
- Retention policies.
- Data export.
- Data deletion workflows.
- Legal hold workflows where required.
- Privacy request management.

These capabilities must align with SS-SEC-006, SS-LOG-017, SS-DR-019 and SS-LGL-020.

---

# 23. PUBLIC DEVELOPER API AND PARTNER ECOSYSTEM

**Priority:** P2/P3  
**Category:** Integrations

## 23.1 Purpose

Allow authorized third parties to integrate with TamuTap.

## 23.2 Potential Features

- API key management.
- OAuth-based authorization where appropriate.
- Webhook subscriptions.
- Partner applications.
- API usage dashboards.
- Rate-limit configuration.
- Developer documentation.
- Sandbox environments.

## 23.3 API Governance

- Version public APIs.
- Document all supported endpoints.
- Enforce tenant permissions.
- Apply rate limits.
- Validate webhook signatures.
- Support idempotency.
- Deprecate APIs through a controlled process.

## 23.4 Webhook Events

Potential events:

- `order.created`
- `order.completed`
- `payment.verified`
- `reservation.confirmed`
- `inventory.low_stock`
- `branch.created`
- `delivery.completed`

## 23.5 Suggested Tables

- `developer_applications`
- `developer_api_credentials`
- `webhook_endpoints`
- `webhook_subscriptions`
- `webhook_deliveries`
- `api_usage_records`

Never expose private tenant information through unrestricted public APIs.

---

# 24. SAOLASERVE MARKETPLACE FOR ADD-ON SERVICES

**Priority:** P3  
**Category:** Commercial Expansion

## 24.1 Purpose

Provide optional services that restaurant customers can purchase.

## 24.2 Potential Add-ons

- Menu digitization.
- Restaurant photography.
- QR menu design.
- Staff training.
- POS hardware setup.
- Thermal printers.
- Kitchen display hardware.
- Advanced analytics.
- Premium support.
- Custom integrations.

## 24.3 Commercial Requirements

Each add-on should define:

- Product description.
- Price.
- Billing method.
- Eligibility.
- Fulfilment process.
- Refund policy.
- Support requirements.

Add-on charges must remain separate from restaurant operational sales.

---

# 25. ADVANCED HARDWARE INTEGRATIONS

**Priority:** P2

## 25.1 Potential Devices

- Thermal receipt printers.
- Barcode scanners.
- Cash drawers.
- Customer displays.
- Kitchen displays.
- POS terminals.
- Weighing scales where appropriate.

## 25.2 Hardware Compatibility

Test hardware against:

- Supported operating systems.
- Browser support.
- Printer drivers.
- Network connectivity.
- USB/Bluetooth compatibility.
- ESC/POS command compatibility where applicable.

## 25.3 Requirements

- Hardware configuration.
- Device registration where necessary.
- Printer status feedback.
- Print job handling.
- Failure recovery.
- Device troubleshooting guides.

Hardware support must be verified on real devices.

Do not promise universal browser-to-printer compatibility.

---

# 26. FUTURE TECHNICAL ARCHITECTURE

## 26.1 Architecture Principles

The core product should remain a modular monolith initially.

Future modules should use defined service boundaries.

Suggested modules:

- Core tenancy.
- Branch management.
- Restaurant operations.
- POS.
- Kitchen.
- Inventory.
- Procurement.
- Reservations.
- Delivery.
- CRM.
- Loyalty.
- Promotions.
- Workforce.
- Analytics.
- AI services.
- Integrations.
- Developer platform.

## 26.2 Integration Pattern

Use service interfaces and adapters.

Example:

```text
Reservation Module
       |
       v
Reservation Service
       |
       v
Availability Service
       |
       v
Branch / Table Services
       |
       v
MySQL
```

External integrations:

```text
TamuTap Module
       |
       v
Integration Adapter
       |
       +---- Payment Provider
       |
       +---- SMS Provider
       |
       +---- WhatsApp Platform
       |
       +---- Accounting Platform
       |
       +---- Mapping Provider
```

## 26.3 Event-Driven Extensions

Use application events for suitable asynchronous workflows.

Examples:

- OrderCompleted.
- ReservationCreated.
- PaymentVerified.
- StockLevelChanged.
- CustomerRegistered.
- DeliveryAssigned.

Use queues for asynchronous work.

Do not make critical financial state depend exclusively on event delivery.

Persist important events or jobs using appropriate transactional patterns, such as an outbox, where reliability requirements justify them.

## 26.4 Service Extraction

Do not extract microservices merely because a new module is introduced.

Consider service extraction only when there is a demonstrated need involving:

- Independent scaling.
- Separate deployment requirements.
- Clear ownership.
- Operational maturity.
- Measurable performance or reliability benefits.

---

# 27. DATA MODEL GOVERNANCE

## 27.1 Schema Extension Rules

Every future module must:

- Use the existing tenant model.
- Include tenant ownership on tenant-owned records.
- Include branch ownership where relevant.
- Define foreign keys.
- Define indexes.
- Define unique constraints.
- Define deletion and retention behavior.
- Define audit requirements.
- Define permissions.

## 27.2 Naming

Use consistent snake_case table and column names.

Use clear module prefixes only where they improve clarity.

## 27.3 Historical Data

Historical transactions must not change unexpectedly when configuration changes.

Examples:

- Product prices.
- Menu descriptions.
- Promotion rules.
- Tax configuration.
- Loyalty rules.
- Supplier costs.

Use snapshots or versioned configuration where necessary.

## 27.4 Migration Strategy

- Use Laravel migrations.
- Avoid destructive changes without a reviewed migration plan.
- Back up before high-risk schema changes.
- Test migrations against representative data.
- Define rollback or recovery procedures.

---

# 28. FEATURE FLAGS AND MODULE ENTITLEMENTS

## 28.1 Purpose

Allow TamuTap to release advanced features progressively.

## 28.2 Feature Flag Examples

- reservations_enabled
- delivery_enabled
- loyalty_enabled
- crm_enabled
- promotions_enabled
- workforce_enabled
- ai_assistant_enabled
- advanced_analytics_enabled
- public_api_enabled
- franchise_management_enabled

## 28.3 Entitlement Rules

A feature may be:

- Available to all tenants.
- Included in selected plans.
- Available as a paid add-on.
- Enabled for pilot customers.
- Enabled only for internal testing.

## 28.4 Enforcement

Feature access must be enforced server-side.

Hiding a menu item in the frontend is not sufficient.

Entitlement checks must be centralized and auditable.

---

# 29. FUTURE FEATURE ROADMAP

The following is a proposed sequencing strategy, not a committed delivery schedule.

| Stage | Feature Group | Priority |
|---|---|---|
| Stage 1 | Core QR Menu, POS, Orders, Kitchen | Foundation |
| Stage 2 | Branch Management and Inventory | Foundation |
| Stage 3 | Advanced Analytics and Support | P1 |
| Stage 4 | Reservations and Customer CRM | P1 |
| Stage 5 | Promotions and Loyalty | P1 |
| Stage 6 | Delivery Management | P1/P2 |
| Stage 7 | Advanced Procurement and Workforce | P2 |
| Stage 8 | Accounting and Hardware Integrations | P2 |
| Stage 9 | AI Assistant and Automation | P2/P3 |
| Stage 10 | Marketplace and Franchise Management | P3 |
| Stage 11 | International Expansion | P3 |

## 29.1 Feature Prioritization Score

A proposed prioritization model:

- Customer demand: 30%.
- Revenue potential: 25%.
- Operational value: 20%.
- Strategic value: 15%.
- Implementation feasibility: 10%.

Score each category from 1 to 5.

This score supports prioritization but does not replace product-owner judgment.

---

# 30. TESTING STRATEGY

Every future module must include:

## 30.1 Functional Testing

- Main user journeys.
- Validation.
- Permissions.
- State transitions.
- Failure handling.
- Notifications.

## 30.2 Integration Testing

- Provider authentication.
- API failures.
- Webhook verification.
- Retry handling.
- Duplicate events.
- Timeout handling.

## 30.3 Security Testing

- Tenant isolation.
- Branch isolation.
- Authorization.
- Input validation.
- File upload security.
- Sensitive data protection.
- API abuse prevention.

## 30.4 Performance Testing

- Expected workload.
- Concurrent users.
- Large datasets.
- Queue processing.
- Realtime events.
- Reporting workloads.

## 30.5 Acceptance Testing

Each extension must have measurable acceptance criteria before release.

---

# 31. OPERATIONAL REQUIREMENTS

Every extension must define:

- Support documentation.
- User training requirements.
- Monitoring.
- Error handling.
- Backup implications.
- Data retention.
- Incident procedures.
- Deployment procedures.
- Rollback procedures.
- Usage analytics.
- Customer communication.

New modules must not introduce operational responsibilities that the team cannot realistically support.

---

# 32. RISKS AND MITIGATION

| Risk | Impact | Mitigation |
|---|---|---|
| Building too many features too early | Delayed core launch | Prioritize customer demand |
| Complex third-party integrations | High maintenance cost | Use adapters and provider evaluation |
| AI incorrect recommendations | Poor business decisions | Human review and source-grounded outputs |
| Customer privacy exposure | Legal and reputational risk | Data minimization and access controls |
| Delivery complexity | Operational failures | Start with simple delivery workflows |
| Inaccurate analytics | Poor management decisions | Define metrics and validate calculations |
| Excessive infrastructure cost | Reduced profitability | Scale based on measured demand |
| Feature fragmentation | Difficult maintenance | Preserve modular architecture |
| Uncontrolled automation | Financial or operational errors | Approval gates and audit trails |
| Hardware incompatibility | Customer dissatisfaction | Real-device compatibility testing |

---

# 33. ACCEPTANCE CRITERIA

This document defines requirements for future extensions rather than declaring those extensions already implemented.

| ID | Requirement |
|---|---|
| EXT-001 | Future modules must follow the approved modular architecture |
| EXT-002 | Every module must enforce tenant isolation |
| EXT-003 | Branch-specific features must enforce branch permissions |
| EXT-004 | Reservations must prevent conflicting confirmed bookings |
| EXT-005 | Delivery workflows must maintain traceable status history |
| EXT-006 | CRM must support controlled customer information access |
| EXT-007 | Loyalty must maintain an auditable transaction ledger |
| EXT-008 | Promotion calculations must be validated server-side |
| EXT-009 | Advanced inventory must preserve stock ledger integrity |
| EXT-010 | Workforce scheduling must prevent unauthorized assignments |
| EXT-011 | Kitchen routing must support configurable preparation stations |
| EXT-012 | Customer feedback must support moderation and privacy controls |
| EXT-013 | Advanced analytics must define metrics consistently |
| EXT-014 | AI responses must respect tenant and branch permissions |
| EXT-015 | AI-generated recommendations must be clearly identified |
| EXT-016 | Automation must preserve authorization and audit controls |
| EXT-017 | Communication integrations must support applicable consent controls |
| EXT-018 | Accounting integrations must support reconciliation |
| EXT-019 | Fiscal integrations must receive separate compliance approval |
| EXT-020 | Franchise functionality must preserve organizational boundaries |
| EXT-021 | Mobile applications must use secure supported APIs |
| EXT-022 | Marketplace features must have validated commercial models |
| EXT-023 | Currency conversion must preserve original transaction values |
| EXT-024 | Hardware support must be verified against tested devices |
| EXT-025 | Public APIs must enforce authentication and rate limits |
| EXT-026 | Feature flags must be enforced server-side |
| EXT-027 | New modules must include automated tests |
| EXT-028 | New modules must include operational documentation |
| EXT-029 | New modules must include deployment and rollback plans |
| EXT-030 | Product extensions must pass an approved release process |

---

# 34. FINAL PRODUCT STRATEGY

TamuTap should evolve in stages.

**Stage 1 — Reliable Restaurant Operations**

Deliver QR menus, customer ordering, POS, kitchen management, tables, payments, receipts and essential reports.

**Stage 2 — Business Management**

Add multi-branch operations, inventory, procurement, advanced reporting and customer support.

**Stage 3 — Customer Growth**

Add reservations, CRM, loyalty, promotions and delivery.

**Stage 4 — Intelligent Operations**

Add automation, forecasting, AI-assisted analytics and advanced business insights.

**Stage 5 — Enterprise Ecosystem**

Add franchise management, developer APIs, marketplace capabilities, accounting integrations and international expansion.

The product should not sacrifice reliability, usability or security to increase the number of available features.

---

# 35. DOCUMENT APPROVAL

| Role | Name | Signature | Date |
|---|---|---|---|
| Product Owner | | | |
| Technical Lead | | | |
| Business Reviewer | | | |
| Operations Reviewer | | | |

**End of Document SS-EXT-029**
