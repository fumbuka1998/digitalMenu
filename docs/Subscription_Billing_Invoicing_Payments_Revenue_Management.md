
# SS-BIL-022 — Subscription Billing, Invoicing, Payments & Revenue Management Specification

**Product:** TamuTap  
**Document ID:** SS-BIL-022  
**Document Title:** Subscription Billing, Invoicing, Payments & Revenue Management Specification  
**Version:** 1.0  
**Status:** Proposed  
**Prepared:** 18 November 2026  
**Document Classification:** Technical and Business Specification  
**Related Documents:** SS-SRS-001, SS-SATD-002, SS-DDD-003, SS-API-004, SS-SEC-006, SS-NOT-015, SS-INT-016, SS-LOG-017, SS-DR-019, SS-LGL-020, SS-ONB-021

---

# 1. INTRODUCTION

## 1.1 Purpose

This document defines the functional and technical requirements for TamuTap's subscription billing and revenue management module.

The module will allow TamuTap to:

- Define and manage subscription plans.
- Charge restaurants for using TamuTap.
- Generate subscription invoices.
- Record and verify subscription payments.
- Manage recurring billing.
- Handle subscription renewals.
- Support upgrades and downgrades.
- Apply discounts and promotional offers.
- Manage refunds and account credits.
- Track overdue invoices.
- Send payment reminders.
- Enforce subscription limits.
- Monitor recurring revenue.
- Generate financial reports.

## 1.2 Scope

This module covers the financial relationship between TamuTap and its restaurant tenants.

It does not replace the restaurant's POS financial management.

## 1.3 Core Financial Separation

| Financial activity | Responsible module |
|---|---|
| Restaurant customer purchases | POS |
| Restaurant customer payments | POS Payments |
| Restaurant customer receipts | POS Receipts |
| TamuTap subscription invoices | Billing |
| Restaurant subscription payments to TamuTap | Billing Payments |
| TamuTap platform revenue | Revenue Management |
| Subscription refunds | Billing |
| Restaurant customer refunds | POS Payments |

The two payment systems must never share financial transaction records simply because both involve payments.

---

# 2. BILLING PRINCIPLES

The following principles govern the implementation:

1. Every invoice must belong to a specific tenant or platform customer.
2. Every subscription must reference a defined subscription plan.
3. Issued invoices must not be silently modified.
4. Every payment must have a unique transaction reference.
5. Payment confirmation must be verified server-side.
6. Payment records must be auditable.
7. Subscription status and tenant lifecycle status must remain separate.
8. Subscription expiry must not automatically delete restaurant data.
9. Financial calculations must use decimal-safe arithmetic.
10. All monetary values must have an explicit currency.
11. All payment operations must support idempotency.
12. Subscription entitlements must be enforced on the server.
13. Financial reports must distinguish billed revenue from collected cash.
14. Refunds must preserve the original payment history.

---

# 3. SUBSCRIPTION PLAN MANAGEMENT

## 3.1 Plan Definition

Platform administrators can create subscription plans.

Each plan should contain:

- Plan name.
- Unique plan code.
- Description.
- Monthly price.
- Annual price.
- Currency.
- Billing interval.
- Trial duration.
- Maximum branches.
- Maximum staff accounts.
- Maximum menu items, if applicable.
- Storage allowance.
- Feature availability.
- Public visibility.
- Plan status.
- Display order.

## 3.2 Proposed Initial Plans

The following prices are business hypotheses from SS-BRD-011. They are not validated market prices.

| Plan | Indicative monthly price |
|---|---:|
| Free | TSh 0 |
| Starter | TSh 15,000 |
| Growth | TSh 35,000 |
| Business | TSh 65,000 |
| Enterprise | From TSh 120,000 |

Prices should be configurable by platform administrators.

The system must not hardcode these prices in controllers or frontend JavaScript.

## 3.3 Plan Features

Example feature configuration:

| Feature | Free | Starter | Growth | Business | Enterprise |
|---|---|---|---|---|---|
| QR Menu | Yes | Yes | Yes | Yes | Yes |
| POS | Limited | Yes | Yes | Yes | Yes |
| Kitchen Display | No | Yes | Yes | Yes | Yes |
| Branches | 1 | 1 | 2 | 5 | Configurable |
| Staff Accounts | 2 | 5 | 15 | 40 | Configurable |
| Sales Reports | Basic | Standard | Advanced | Advanced | Advanced |
| Inventory | No | No | Optional | Yes | Yes |
| Priority Support | No | No | No | Yes | Yes |
| Custom Branding | No | No | No | Optional | Yes |

The final entitlements must be approved before implementation.

## 3.4 Plan Versioning

A plan's current price must not change historical subscription agreements.

When administrators change a plan price:

- Existing issued invoices remain unchanged.
- Existing subscription terms remain unchanged until the applicable renewal or approved change.
- New subscriptions use the current plan version.
- Price changes must be recorded.
- Existing tenants should receive advance communication when their renewal price changes.

Suggested table:

`subscription_plan_versions`

Fields:

- id
- subscription_plan_id
- version_number
- monthly_price
- annual_price
- currency
- feature_configuration
- effective_from
- effective_until
- created_by
- created_at

---

# 4. SUBSCRIPTION MANAGEMENT

## 4.1 Subscription Creation

A subscription can be created during restaurant registration or from the tenant billing dashboard.

The process:

1. Tenant selects a plan.
2. System retrieves the current plan version.
3. System calculates the billing terms.
4. System creates the subscription.
5. System applies an eligible trial.
6. System records the next billing date.
7. System activates the subscription according to its payment or trial status.
8. System calculates applicable feature entitlements.

## 4.2 Subscription Statuses

Subscription status must be independent of tenant lifecycle status.

| Status | Meaning |
|---|---|
| Trialing | Tenant is using a trial |
| Active | Subscription is paid and active |
| Pending Payment | Initial payment has not been confirmed |
| Past Due | An invoice is overdue |
| Grace Period | Temporary access after a payment deadline |
| Paused | Subscription is temporarily paused |
| Cancelled | Subscription has been cancelled |
| Expired | Subscription period has ended |
| Suspended | Subscription access has been restricted |

The platform must define valid state transitions and prevent invalid transitions.

## 4.3 Subscription Lifecycle

Typical lifecycle:

`Pending Payment → Active → Past Due → Grace Period → Suspended`

Alternative:

`Trialing → Active`

Cancellation:

`Active → Cancelled → Expired`

A cancelled subscription may remain usable until the end of its paid billing period, depending on the configured cancellation policy.

## 4.4 Billing Cycle

Supported billing intervals:

- Monthly.
- Annually.

The system must calculate renewal dates correctly.

Examples:

- Monthly subscription beginning 18 January renews according to the defined calendar-month policy.
- Annual subscription beginning 18 January renews on the corresponding anniversary date.

Month-end handling must be explicitly defined. For example, a subscription starting on 31 January should follow a consistent policy for February renewals.

## 4.5 Trial Period

Administrators can configure:

- Trial duration.
- Whether a payment method is required.
- Whether the trial automatically converts.
- Features available during trial.
- Trial extension permissions.

Trial expiry must not delete tenant data.

A tenant whose trial expires should receive notifications and an opportunity to subscribe.

## 4.6 Upgrades

When a tenant upgrades:

1. System identifies the current subscription.
2. System retrieves the new plan version.
3. System calculates any applicable charge.
4. System generates an invoice or adjustment.
5. Payment is collected when required.
6. Entitlements are updated at the configured effective time.
7. The change is recorded in the subscription history.

Proration is configurable.

For the initial MVP, use a simple policy:

- Upgrade takes effect immediately after required payment confirmation.
- The billing period is reset or adjusted according to the selected billing policy.
- The invoice clearly describes the upgrade charge.

## 4.7 Downgrades

Downgrades should normally take effect at the next renewal.

If the new plan has lower limits than current usage, the system must:

- Warn the tenant.
- Identify resources exceeding new limits.
- Prevent new usage beyond the new limits.
- Avoid automatically deleting branches, staff, menu items, or historical records.

## 4.8 Cancellation

Tenants can request cancellation from their billing dashboard.

The cancellation process should:

- Require confirmation.
- Record cancellation reason.
- Record requested cancellation date.
- Record the effective date.
- Send confirmation.
- Preserve invoices and payment history.
- Apply access rules until the effective date.

Platform administrators may cancel a subscription with an audit reason.

---

# 5. INVOICE MANAGEMENT

## 5.1 Invoice Purpose

Invoices document subscription charges payable to TamuTap.

They are separate from restaurant customer sales receipts.

## 5.2 Invoice Information

Each invoice should contain:

- Unique invoice number.
- Tenant/business name.
- Billing contact.
- Business address, where supplied.
- Invoice issue date.
- Due date.
- Billing period.
- Subscription plan.
- Invoice line descriptions.
- Quantity.
- Unit price.
- Discount.
- Applicable taxes, if legally verified and configured.
- Total payable.
- Currency.
- Amount paid.
- Outstanding balance.
- Invoice status.
- Payment instructions.

## 5.3 Invoice Statuses

| Status | Meaning |
|---|---|
| Draft | Invoice is being prepared |
| Issued | Invoice has been issued |
| Partially Paid | Some amount has been received |
| Paid | Full amount has been received |
| Overdue | Due date has passed with balance outstanding |
| Void | Invoice has been invalidated through an authorized process |
| Uncollectible | Approved as not recoverable |

An invoice should not be deleted simply because a tenant has not paid.

## 5.4 Invoice Numbering

Use a unique, sequentially managed numbering policy.

Example:

`SS-INV-2026-000001`

Requirements:

- Unique invoice number.
- No duplicate numbers.
- Transaction-safe allocation.
- Numbering rules configurable by platform.
- Historical invoice numbers preserved.

Do not use an ordinary unprotected `MAX(id) + 1` query for financial numbering.

## 5.5 Invoice Line Items

Example:

| Description | Quantity | Unit price | Total |
|---|---:|---:|---:|
| Growth monthly subscription | 1 | 35,000 | 35,000 |
| Additional branch | 1 | 5,000 | 5,000 |
| Promotional discount | 1 | -5,000 | -5,000 |

Subtotal: TSh 40,000  
Discount: TSh 5,000  
Total: TSh 35,000

This is an illustrative calculation, not an approved pricing policy.

## 5.6 Invoice Integrity

After issuance:

- Do not overwrite line items.
- Do not silently change totals.
- Record authorized voids.
- Use credit notes or adjustment documents for corrections.
- Preserve the original invoice.
- Record who issued, voided, or adjusted it.

## 5.7 Invoice Delivery

Invoices can be delivered through:

- Tenant billing dashboard.
- Email.
- Downloadable PDF.
- Optional SMS notification containing a short payment reminder.

Email and notification delivery status should be recorded separately from invoice status.

A successfully generated PDF does not mean the invoice has been paid.

---

# 6. SUBSCRIPTION PAYMENT MANAGEMENT

## 6.1 Supported Payment Methods

Initial payment methods:

1. Bank transfer.
2. Cash or office collection.
3. Manual mobile money confirmation.
4. Supported mobile money gateway integrations.

Potential Tanzanian payment providers include:

- M-Pesa.
- Airtel Money.
- Mixx by Yas.
- HaloPesa.
- Selcom.
- Pesapal.
- Other providers approved after technical and commercial evaluation.

These providers are an evaluation shortlist, not a guarantee of current API access or eligibility.

Before implementation, verify official documentation, merchant onboarding, transaction fees, settlement arrangements, supported currencies, sandbox access, refund capabilities, and webhook security.

## 6.2 MVP Payment Workflow

The initial MVP may support manual payment confirmation.

Example:

1. Tenant opens an outstanding invoice.
2. Tenant chooses a payment method.
3. System displays payment instructions.
4. Tenant submits payment reference and optional evidence.
5. System records a pending payment.
6. Platform finance administrator reviews the payment.
7. Administrator confirms or rejects it.
8. The system records the decision.
9. If confirmed, the invoice balance is recalculated.
10. Subscription status is updated when the invoice is fully settled.

Uploading a screenshot is not proof that money was received.

Administrators must verify the payment using reliable transaction evidence.

## 6.3 Payment Statuses

| Status | Meaning |
|---|---|
| Pending | Awaiting verification |
| Processing | Provider is processing |
| Succeeded | Payment verified |
| Failed | Payment failed |
| Cancelled | Payment cancelled |
| Partially Refunded | Part of payment refunded |
| Refunded | Entire payment refunded |

## 6.4 Payment Data

Every payment should record:

- Payment ID.
- Tenant ID.
- Invoice ID.
- Subscription ID.
- Payment reference.
- Payment method.
- Provider.
- Provider transaction ID.
- Amount.
- Currency.
- Payment status.
- Initiation time.
- Verification time.
- Verified by.
- Provider response reference.
- Failure reason, if applicable.
- Idempotency key.

## 6.5 Partial Payments

The system may allow partial invoice payments if enabled by the platform.

Example:

Invoice: TSh 35,000

First payment: TSh 20,000

Second payment: TSh 15,000

The invoice becomes Paid only when the total verified payments equal the invoice amount after valid adjustments.

The system must prevent overpayment from being silently applied.

## 6.6 Payment Verification

Never trust the frontend redirect as evidence of payment success.

For automated providers:

1. Receive provider callback or webhook.
2. Validate its signature or authentication mechanism.
3. Validate the provider event.
4. Check transaction reference.
5. Verify merchant account.
6. Verify amount.
7. Verify currency.
8. Verify payment status.
9. Check for duplicate processing.
10. Record the verified result.
11. Reconcile invoice balance.
12. Update subscription entitlements when applicable.

All provider integrations must be idempotent.

## 6.7 Payment Reconciliation

The platform should support reconciliation between:

- Internal payment records.
- Provider transaction reports.
- Bank statements.
- Mobile money settlement reports.
- Manual payment confirmations.

Reconciliation should identify:

- Missing payments.
- Duplicate transactions.
- Amount mismatches.
- Currency mismatches.
- Unmatched provider transactions.
- Reversed payments.
- Failed settlements.

Reconciliation differences must be investigated, not automatically overwritten.

---

# 7. REFUNDS AND CREDIT MANAGEMENT

## 7.1 Refund Policy

Refunds may be issued for:

- Duplicate subscription payments.
- Incorrect charges.
- Approved service cancellations.
- Billing errors.
- Other approved commercial reasons.

## 7.2 Refund Workflow

1. Authorized user requests refund.
2. System validates original payment.
3. System checks refundable balance.
4. Administrator reviews request.
5. Refund is approved or rejected.
6. Refund transaction is recorded.
7. Payment and invoice balances are recalculated.
8. Subscription status is reviewed if necessary.
9. Tenant is notified.

## 7.3 Refund Rules

- Refund cannot exceed refundable payment amount.
- A payment may have multiple partial refunds.
- Original payment must remain unchanged.
- Every refund must reference the original payment.
- Refund reason is mandatory.
- Approval and execution are separately auditable.
- Provider refund status must be verified.

## 7.4 Account Credits

The platform may maintain a tenant credit balance.

Example:

Tenant overpays by TSh 5,000.

The extra amount can be:

- Refunded.
- Held as account credit.
- Applied to the next invoice with tenant agreement.

Credit transactions must have a full ledger history.

Suggested credit transaction types:

- Credit issued.
- Credit applied.
- Credit reversed.
- Credit expired, if expiry is supported.

Never maintain a credit balance only as an editable number without corresponding transaction history.

---

# 8. TAXES, FEES AND CURRENCY

## 8.1 Currency

Default currency:

`TZS`

The system should support currency configuration for future regional expansion.

Every financial record must retain its original currency.

## 8.2 Decimal Precision

Use MySQL DECIMAL columns.

Recommended examples:

- Amount: DECIMAL(19,4)
- Unit price: DECIMAL(19,4)
- Exchange rate: DECIMAL(20,8)

Use a consistent currency rounding policy.

Do not use PHP floating-point arithmetic as the authoritative financial calculation mechanism.

## 8.3 Taxes

Tax configuration must be reviewed against applicable Tanzanian law.

The platform must not hardcode VAT or other tax rates without legal and accounting verification.

Support configurable:

- Tax name.
- Tax rate.
- Inclusive or exclusive pricing.
- Effective dates.
- Tax exemption rules, where legally supported.
- Tax calculation snapshots on issued invoices.

## 8.4 Fiscal Compliance Boundary

TamuTap subscription invoices and payment confirmations must not be represented as TRA fiscal receipts unless the required legal and technical certification has been obtained.

Likewise, restaurant operational receipts generated by TamuTap POS must not be represented as certified fiscal receipts.

Fiscal integration is a separate project scope requiring verification.

---

# 9. PAYMENT COLLECTION AND DUNNING

## 9.1 Purpose

Dunning manages overdue invoices and failed recurring payments.

## 9.2 Reminder Schedule

Suggested configurable schedule:

| Event | Action |
|---|---|
| 7 days before due date | Upcoming renewal reminder |
| 3 days before due date | Payment reminder |
| Due date | Invoice due notification |
| 1 day overdue | Overdue reminder |
| 3 days overdue | Second reminder |
| 7 days overdue | Grace-period warning |
| Grace period ends | Subscription restriction notification |

The actual schedule must be configurable.

## 9.3 Retry Policy

For automatic payment methods, retry failed payment attempts according to provider rules and a configurable schedule.

A retry must not create duplicate charges.

Before each retry:

- Check the original transaction.
- Check whether payment succeeded asynchronously.
- Check whether the invoice remains outstanding.
- Check whether the subscription was cancelled.
- Use an idempotency key.

## 9.4 Grace Period

Administrators can configure the grace period.

During grace:

- Tenant can access existing restaurant data.
- POS access may remain active.
- Billing reminders continue.
- New features or additional capacity may be restricted.

After grace:

- Restrict access according to the configured policy.
- Preserve all business data.
- Keep the billing dashboard accessible.
- Allow payment and account recovery.

Never delete restaurant records when a subscription becomes overdue.

---

# 10. SUBSCRIPTION ENTITLEMENTS

## 10.1 Purpose

Entitlements determine which features and resource limits a tenant can use.

## 10.2 Entitlement Examples

- Maximum branches.
- Maximum active staff.
- Maximum menu items.
- Maximum storage.
- Advanced reports.
- Inventory access.
- Kitchen display access.
- Custom branding.
- API access.
- Priority support.

## 10.3 Enforcement

Entitlements must be checked server-side.

Example:

A Starter tenant is allowed one branch.

When attempting to create another branch:

1. Authenticate the user.
2. Resolve tenant context.
3. Load current subscription.
4. Resolve active plan version.
5. Check the branch entitlement.
6. Count active branches.
7. Allow or reject the operation.
8. Return a clear error message.

The frontend may display limits, but frontend checks are not security controls.

## 10.4 Entitlement Caching

Entitlements may be cached in Redis.

Cache keys must include tenant identity and subscription version.

Example:

`tenant:{tenant_id}:entitlements:{subscription_version}`

Invalidate cache after:

- Subscription upgrade.
- Subscription downgrade.
- Renewal.
- Suspension.
- Cancellation.
- Plan configuration change.

Do not use cached subscription data as the authoritative payment record.

---

# 11. DATABASE DESIGN

The following tables are proposed extensions to SS-DDD-003. They must be reconciled with the existing database before creating migrations.

## 11.1 subscription_plans

- id
- name
- code
- description
- is_public
- is_active
- sort_order
- created_at
- updated_at

## 11.2 subscription_plan_versions

- id
- subscription_plan_id
- version_number
- monthly_price
- annual_price
- currency
- trial_days
- feature_configuration
- effective_from
- effective_until
- created_by
- created_at

## 11.3 subscriptions

- id
- tenant_id
- subscription_plan_id
- subscription_plan_version_id
- status
- billing_interval
- currency
- start_date
- current_period_start
- current_period_end
- trial_ends_at
- next_billing_date
- grace_ends_at
- cancelled_at
- cancellation_effective_at
- created_at
- updated_at

## 11.4 invoices

- id
- tenant_id
- subscription_id
- invoice_number
- status
- currency
- issue_date
- due_date
- billing_period_start
- billing_period_end
- subtotal
- discount_total
- tax_total
- total
- amount_paid
- balance_due
- notes
- issued_at
- voided_at
- created_at
- updated_at

## 11.5 invoice_items

- id
- invoice_id
- description
- item_type
- quantity
- unit_price
- discount_amount
- tax_amount
- line_total
- metadata
- created_at

## 11.6 billing_payments

- id
- tenant_id
- invoice_id
- subscription_id
- payment_reference
- payment_method
- provider
- provider_transaction_id
- amount
- currency
- status
- initiated_at
- verified_at
- verified_by
- failure_reason
- idempotency_key
- created_at
- updated_at

## 11.7 billing_refunds

- id
- billing_payment_id
- refund_reference
- amount
- currency
- reason
- status
- requested_by
- approved_by
- provider_refund_reference
- refunded_at
- created_at
- updated_at

## 11.8 tenant_credits

- id
- tenant_id
- currency
- created_at
- updated_at

## 11.9 tenant_credit_transactions

- id
- tenant_id
- invoice_id
- transaction_type
- amount
- currency
- reference
- description
- created_by
- created_at

## 11.10 subscription_events

- id
- tenant_id
- subscription_id
- event_type
- previous_status
- new_status
- event_data
- performed_by
- created_at

## 11.11 billing_adjustments

- id
- tenant_id
- invoice_id
- adjustment_type
- amount
- currency
- reason
- approved_by
- created_at

## 11.12 billing_payment_attempts

- id
- billing_payment_id
- provider
- attempt_number
- request_reference
- response_reference
- status
- failure_reason
- attempted_at
- created_at

## 11.13 Database Integrity Rules

- Use foreign keys where appropriate.
- Use DECIMAL for financial amounts.
- Store currency with financial transactions.
- Preserve issued invoice snapshots.
- Prevent duplicate provider transaction IDs.
- Enforce unique invoice numbers.
- Enforce payment idempotency.
- Do not cascade-delete financial history.
- Apply tenant isolation to all tenant-owned billing data.
- Use database transactions for invoice settlement.
- Maintain append-oriented financial records.

---

# 12. API SPECIFICATION

All endpoints use:

`/api/v1/`

## 12.1 Tenant Billing Endpoints

| Method | Endpoint | Purpose |
|---|---|---|
| GET | /billing/overview | Billing dashboard |
| GET | /billing/plans | Available plans |
| GET | /billing/subscription | Current subscription |
| POST | /billing/subscription | Start subscription |
| POST | /billing/subscription/upgrade | Upgrade plan |
| POST | /billing/subscription/downgrade | Schedule downgrade |
| POST | /billing/subscription/cancel | Request cancellation |
| POST | /billing/subscription/resume | Resume eligible subscription |
| GET | /billing/invoices | List invoices |
| GET | /billing/invoices/{id} | Invoice details |
| GET | /billing/invoices/{id}/pdf | Download invoice |
| POST | /billing/invoices/{id}/payments | Initiate or record payment |
| GET | /billing/payments | Payment history |
| GET | /billing/payments/{id} | Payment details |
| GET | /billing/credits | Account credit balance |
| GET | /billing/transactions | Billing transaction history |

## 12.2 Platform Admin Endpoints

| Method | Endpoint | Purpose |
|---|---|---|
| GET | /platform/billing/dashboard | Platform billing dashboard |
| GET | /platform/billing/plans | List plans |
| POST | /platform/billing/plans | Create plan |
| PUT | /platform/billing/plans/{id} | Update plan |
| POST | /platform/billing/plans/{id}/versions | Create plan version |
| GET | /platform/billing/invoices | Search invoices |
| POST | /platform/billing/invoices/{id}/void | Void invoice |
| GET | /platform/billing/payments | Search payments |
| POST | /platform/billing/payments/{id}/verify | Verify manual payment |
| POST | /platform/billing/payments/{id}/reject | Reject payment |
| POST | /platform/billing/refunds | Create refund request |
| POST | /platform/billing/refunds/{id}/approve | Approve refund |
| GET | /platform/billing/reconciliation | Reconciliation reports |
| POST | /platform/billing/adjustments | Create adjustment |

## 12.3 Payment Webhooks

Provider-specific webhook endpoints should be implemented through the integration adapter architecture.

Example:

`POST /api/v1/webhooks/payments/{provider}`

Requirements:

- Verify provider authenticity.
- Validate payload.
- Prevent replay.
- Enforce idempotency.
- Record provider event.
- Return appropriate acknowledgement.
- Process financial state transitions safely.

Webhook processing must not trust a tenant ID supplied by an unverified client.

---

# 13. NOTIFICATION INTEGRATION

Billing notifications should use SS-NOT-015.

Notification events include:

- Subscription created.
- Trial started.
- Trial ending.
- Invoice issued.
- Invoice due.
- Payment received.
- Payment failed.
- Payment rejected.
- Subscription renewed.
- Subscription upgraded.
- Subscription downgraded.
- Subscription cancelled.
- Subscription suspended.
- Subscription reactivated.
- Refund approved.
- Refund completed.

Channels:

- In-app.
- Email.
- SMS, where enabled and commercially appropriate.

Notification templates should support English and Kiswahili.

Sensitive payment details must not be included in messages.

---

# 14. REVENUE MANAGEMENT DASHBOARD

## 14.1 Platform Dashboard

Platform administrators should see:

- Total active subscriptions.
- Trialing tenants.
- Past-due subscriptions.
- Suspended subscriptions.
- New subscriptions.
- Cancelled subscriptions.
- Monthly recurring revenue.
- Annual recurring revenue.
- Total invoiced amount.
- Total collected amount.
- Outstanding invoices.
- Failed payments.
- Refunds.
- Subscription churn.
- Plan distribution.

## 14.2 Revenue Metrics

### Monthly Recurring Revenue (MRR)

MRR represents normalized recurring subscription value.

For monthly subscriptions, use the monthly recurring amount.

For annual subscriptions:

`MRR = Annual Subscription Price / 12`

MRR should generally exclude:

- One-time setup fees.
- Non-recurring services.
- Uncollected one-time charges.
- Taxes collected on behalf of authorities.

Define treatment of discounts, credits, pauses, and non-standard contracts before reporting.

### Annual Recurring Revenue (ARR)

`ARR = MRR × 12`

ARR is a normalized recurring revenue measure, not proof of cash collected.

### Collection Rate

`Collection Rate = Collected Amount / Amount Due × 100`

The reporting period and treatment of credits, refunds, and partial payments must be consistent.

### Churn Rate

`Customer Churn Rate = Customers Lost During Period / Customers at Start of Period × 100`

The system must define whether cancelled, expired, suspended, and unpaid tenants count as churned.

## 14.3 Financial Reporting

Provide reports for:

- Monthly subscription revenue.
- Annual subscription revenue.
- Collections by payment method.
- Collections by provider.
- Outstanding invoices.
- Refunds.
- Discounts and credits.
- Plan distribution.
- New subscriptions.
- Renewals.
- Cancellations.
- Failed payments.
- Tenant billing history.

All reports should support date filtering and CSV export.

Do not equate issued invoices with cash collected.

---

# 15. PERMISSIONS AND ACCESS CONTROL

Suggested permission keys:

- billing.view
- billing.subscription.view
- billing.subscription.manage
- billing.subscription.cancel
- billing.invoices.view
- billing.invoices.download
- billing.payments.view
- billing.payments.initiate
- billing.payments.verify
- billing.refunds.view
- billing.refunds.request
- billing.refunds.approve
- billing.plans.view
- billing.plans.manage
- billing.revenue.view
- billing.reconciliation.view
- billing.adjustments.manage

## 15.1 Tenant Roles

Restaurant owners should be able to:

- View subscription.
- View invoices.
- Download invoices.
- Initiate payment.
- View payment history.
- Request cancellation.
- View account credits.

Other restaurant roles should not automatically receive access to billing.

## 15.2 Platform Roles

Platform finance administrators may:

- Review payments.
- Verify manual payments.
- Issue refunds according to permission.
- View billing reports.
- Perform reconciliation.

Only authorized platform administrators should manage plans and pricing.

Refund approval and refund execution should be separated where practical.

---

# 16. SECURITY AND FINANCIAL CONTROLS

Requirements:

1. Enforce tenant isolation.
2. Protect billing endpoints with authentication and authorization.
3. Validate invoice ownership before displaying or downloading it.
4. Protect payment initiation against CSRF and replay.
5. Use idempotency keys.
6. Verify provider callbacks.
7. Prevent duplicate payment processing.
8. Preserve original financial records.
9. Log financial state changes.
10. Restrict manual payment verification.
11. Audit all refunds.
12. Protect invoice PDF generation.
13. Never expose provider secrets to frontend code.
14. Encrypt credentials at rest.
15. Never log full payment credentials or authentication secrets.
16. Rate-limit payment and webhook endpoints.
17. Validate currency and amount server-side.
18. Prevent unauthorized invoice downloads.
19. Restrict database access.
20. Back up financial data and test restoration.

Audit events should record actor, action, timestamp, affected record, reason, request ID, and relevant before/after state without storing unnecessary sensitive information.

---

# 17. LARAVEL IMPLEMENTATION STRUCTURE

Suggested module structure:

app/
  Modules/
    Billing/
      Actions/
        CreateSubscriptionAction.php
        GenerateInvoiceAction.php
        IssueInvoiceAction.php
        InitiateBillingPaymentAction.php
        VerifyBillingPaymentAction.php
        ReconcileInvoiceAction.php
        ProcessBillingRefundAction.php
        ApplySubscriptionEntitlementsAction.php
        CalculateProrationAction.php
      Controllers/
        Tenant/
          BillingController.php
          SubscriptionController.php
          InvoiceController.php
          BillingPaymentController.php
        Platform/
          BillingAdminController.php
          BillingPlanController.php
          BillingReportController.php
          BillingReconciliationController.php
      DTOs/
      Enums/
      Events/
      Jobs/
        GenerateRecurringInvoicesJob.php
        ProcessBillingPaymentWebhookJob.php
        SendBillingReminderJob.php
        ReconcileBillingPaymentJob.php
        SuspendOverdueSubscriptionJob.php
      Listeners/
      Models/
      Notifications/
      Policies/
      Requests/
      Resources/
      Services/
      Support/

## 17.1 Scheduled Jobs

Examples:

- Generate recurring invoices.
- Detect overdue invoices.
- Send billing reminders.
- Process trial expirations.
- Apply scheduled downgrades.
- Suspend subscriptions after grace period.
- Reconcile payment transactions.
- Generate monthly revenue summaries.

Scheduled jobs must be safe to run more than once.

Use unique constraints, idempotency and transactions to prevent duplicate invoices or charges.

## 17.2 Financial Transaction Example

When verifying a payment:

1. Begin database transaction.
2. Lock the relevant payment record.
3. Confirm payment is not already processed.
4. Validate the verified amount and currency.
5. Update payment status.
6. Lock the invoice.
7. Recalculate paid amount from verified payments and valid credits/refunds according to the billing ledger.
8. Recalculate outstanding balance.
9. Update invoice status.
10. Update subscription only when applicable.
11. Record audit and subscription events.
12. Commit transaction.
13. Dispatch notifications after commit.

Do not send notifications before the financial transaction commits.

---

# 18. TESTING REQUIREMENTS

## 18.1 Unit Tests

- Plan price calculations.
- Monthly billing date calculations.
- Annual billing date calculations.
- Month-end renewal.
- Discount calculations.
- Tax calculations.
- Proration.
- Invoice balance calculations.
- Credit calculations.
- Refund calculations.
- MRR and ARR calculations.
- Entitlement calculations.

## 18.2 Feature Tests

- Tenant creates subscription.
- Tenant views subscription.
- Tenant downloads invoice.
- Tenant initiates payment.
- Platform verifies manual payment.
- Verified payment settles invoice.
- Partial payment updates balance.
- Refund is approved.
- Refund is rejected.
- Subscription renews.
- Trial expires.
- Subscription becomes overdue.
- Grace period ends.
- Tenant upgrades.
- Tenant schedules downgrade.
- Tenant cancels subscription.
- Tenant resumes an eligible subscription.

## 18.3 Security Tests

- Tenant A cannot access Tenant B invoices.
- Tenant A cannot access Tenant B payments.
- Tenant A cannot access Tenant B subscription.
- Unauthorized users cannot verify payments.
- Unauthorized users cannot approve refunds.
- Duplicate webhooks do not duplicate payments.
- Altered amounts are rejected.
- Altered currency is rejected.
- Invoice downloads enforce authorization.
- Expired subscriptions cannot bypass entitlements.
- Client-side price manipulation is rejected.

## 18.4 Financial Integrity Tests

- Duplicate payment callback.
- Partial payment.
- Overpayment.
- Full refund.
- Partial refund.
- Failed refund.
- Payment reversal.
- Invoice void.
- Credit application.
- Concurrent payment verification.
- Concurrent invoice generation.
- Duplicate recurring billing job execution.

---

# 19. ACCEPTANCE CRITERIA

| ID | Requirement |
|---|---|
| BIL-001 | Platform administrators can create subscription plans |
| BIL-002 | Plans support configurable monthly and annual prices |
| BIL-003 | Plan changes preserve historical price versions |
| BIL-004 | Tenants can view their current subscription |
| BIL-005 | Tenants can view available plans |
| BIL-006 | Tenants can initiate a subscription |
| BIL-007 | Subscription statuses follow valid transitions |
| BIL-008 | Trial periods are configurable |
| BIL-009 | System generates recurring invoices |
| BIL-010 | Invoice numbers are unique |
| BIL-011 | Issued invoices preserve their original financial values |
| BIL-012 | Tenants can download authorized invoices |
| BIL-013 | System supports manual payment submission |
| BIL-014 | Authorized administrators can verify manual payments |
| BIL-015 | Payment verification is idempotent |
| BIL-016 | Duplicate provider callbacks cannot duplicate settlement |
| BIL-017 | Partial payments are supported when enabled |
| BIL-018 | Invoice balances are calculated correctly |
| BIL-019 | Refunds reference original payments |
| BIL-020 | Refund amounts cannot exceed refundable amounts |
| BIL-021 | Account credits have transaction history |
| BIL-022 | Overdue invoices trigger configurable reminders |
| BIL-023 | Grace-period rules are enforced |
| BIL-024 | Subscription restrictions do not delete tenant data |
| BIL-025 | Entitlements are enforced server-side |
| BIL-026 | Tenant billing records are isolated |
| BIL-027 | Platform administrators can view revenue metrics |
| BIL-028 | Reports distinguish billed revenue from collected payments |
| BIL-029 | Financial actions are auditable |
| BIL-030 | POS payments and SaaS billing payments remain separate |

---

# 20. IMPLEMENTATION ROADMAP

## Phase 1 — Billing Foundation

- Database migrations.
- Subscription plans.
- Plan versions.
- Subscription model.
- Subscription status management.
- Tenant billing permissions.

## Phase 2 — Invoice Management

- Invoice generation.
- Invoice numbering.
- Invoice line items.
- Invoice PDF.
- Invoice history.
- Invoice status management.

## Phase 3 — Manual Payment Collection

- Payment submission.
- Payment references.
- Manual verification.
- Payment history.
- Invoice settlement.
- Payment audit.

## Phase 4 — Subscription Lifecycle

- Recurring invoice generation.
- Trial management.
- Renewals.
- Cancellation.
- Upgrade and downgrade.
- Grace periods.
- Suspension and reactivation.

## Phase 5 — Advanced Billing

- Mobile money integration.
- Automated payment verification.
- Refund workflows.
- Account credits.
- Reconciliation.
- Payment retries.

## Phase 6 — Revenue Analytics

- MRR.
- ARR.
- Collections.
- Outstanding balances.
- Churn.
- Subscription reports.
- Financial exports.

---

# 21. MVP SCOPE

The first production release should include:

- Subscription plans.
- Configurable monthly pricing.
- Subscription creation.
- Trial support.
- Subscription status management.
- Invoice generation.
- Invoice PDF.
- Manual bank/mobile money payment submission.
- Manual payment verification.
- Payment history.
- Basic cancellation.
- Overdue reminders.
- Grace period.
- Subscription entitlement enforcement.
- Platform billing dashboard.
- Basic revenue reports.

Advanced provider integrations, automated recurring charging, sophisticated proration, multi-currency settlement, and advanced accounting exports can follow after the MVP.

---

# 22. OPEN IMPLEMENTATION DECISIONS

The following decisions require approval before development:

1. Final subscription plan names and prices.
2. Whether annual billing receives a discount.
3. Trial duration.
4. Whether Free plan is permanent or limited.
5. Grace-period duration.
6. Whether partial payments are allowed.
7. Which mobile money provider is integrated first.
8. Whether payment is manual or automatically collected for the initial release.
9. Refund approval policy.
10. Invoice numbering format.
11. Tax treatment and invoice wording.
12. Upgrade proration policy.
13. Downgrade effective date.
14. Data access rules after cancellation.
15. Accounting export format.

All tax, invoicing, and fiscal compliance decisions require appropriate Tanzanian legal and accounting review.

---

# 23. FINAL DESIGN PRINCIPLES

TamuTap billing must follow these rules:

- Subscription billing is separate from restaurant POS payments.
- Every invoice must preserve its financial history.
- Every payment must be verifiable.
- Every refund must reference its original payment.
- Every subscription must have an auditable lifecycle.
- Every feature limit must be enforced on the backend.
- Every financial calculation must use decimal-safe arithmetic.
- Every tenant's billing information must remain isolated.
- Payment success must never be assumed from a browser redirect.
- Expired subscriptions must not cause business data deletion.
- Revenue reporting must distinguish invoiced amounts from collected cash.
- Fiscal compliance must be treated as a separately verified requirement.

---

# 24. DOCUMENT APPROVAL

| Role | Name | Signature | Date |
|---|---|---|---|
| Product Owner | | | |
| Technical Lead | | | |
| Business Reviewer | | | |
| Finance Reviewer | | | |

**End of Document SS-BIL-022**
