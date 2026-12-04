
# TamuTap
# Operations, Maintenance & Customer Support Manual

| Document Attribute | Details |
|---|---|
| Document Title | Operations, Maintenance & Customer Support Manual |
| Product Name | TamuTap |
| Document ID | SS-OPS-009 |
| Version | 1.0 |
| Status | Draft for Implementation |
| Date | 18 November 2026 |
| Document Type | Operations and Support |
| Classification | Internal |
| Prepared For | Saola Company Limited |
| Platform | Multi-Tenant Restaurant SaaS |
| Related Document 01 | SS-SRS-001 — Software Requirements Specification |
| Related Document 02 | SS-SATD-002 — System Architecture & Technical Design |
| Related Document 03 | SS-DDD-003 — Database Design Document |
| Related Document 04 | SS-API-004 — API Specification Document |
| Related Document 05 | SS-UIUX-005 — UI/UX Design Specification |
| Related Document 06 | SS-SEC-006 — Security Architecture & Implementation Specification |
| Related Document 07 | SS-TST-007 — Software Testing & Quality Assurance Plan |
| Related Document 08 | SS-DEP-008 — Deployment, DevOps & Infrastructure Operations Guide |

---

# 1. Introduction

## 1.1 Purpose

This document establishes the operational procedures required to run, maintain, and support TamuTap as a commercial Software-as-a-Service (SaaS) platform.

It defines how Saola Company Limited should manage:

- Restaurant registration and onboarding.
- Tenant and branch administration.
- Restaurant configuration.
- Subscription plans and billing administration.
- User and access management.
- Customer support.
- Technical incidents.
- System maintenance.
- Data protection.
- Operational monitoring.
- Service availability.
- Restaurant offboarding.

The document provides consistent procedures for the internal TamuTap operations team and authorized support personnel.

## 1.2 Operational Objectives

The operations team shall:

1. Maintain reliable platform availability.
2. Ensure restaurants can process orders without unnecessary interruption.
3. Protect tenant information.
4. Assist restaurants during onboarding.
5. Monitor subscriptions and account status.
6. Respond to technical problems within defined targets.
7. Maintain accurate operational records.
8. Ensure data backups and recovery procedures work.
9. Communicate incidents effectively.
10. Improve the platform using customer feedback and operational metrics.

## 1.3 Scope

This document covers the operational lifecycle of a restaurant using TamuTap, from registration to onboarding, active usage, support, subscription renewal, suspension, and eventual offboarding.

It also covers internal platform administration and technical operations.

## 1.4 Target Users

| Role | Responsibility |
|---|---|
| Platform Super Admin | Overall platform administration |
| Platform Operations Manager | Daily platform operations |
| Platform Support Agent | Restaurant support |
| Technical Administrator | Infrastructure and technical maintenance |
| Billing Administrator | Subscription and payment administration |
| Restaurant Owner | Restaurant account ownership |
| Restaurant Manager | Restaurant operational management |
| Branch Manager | Branch-level operations |
| Cashier | POS and payment operations |
| Waiter | Table and order operations |
| Kitchen Staff | Food preparation workflow |
| Accountant | Financial reports and reconciliation |

---

# 2. Operational Architecture

## 2.1 Operational Structure

TamuTap operations are divided into four major areas:

1. Platform Operations.
2. Restaurant Operations.
3. Technical Operations.
4. Customer Support.

```mermaid
flowchart TD
    SA[TamuTap Platform]
    SA --> PO[Platform Operations]
    SA --> RO[Restaurant Operations]
    SA --> TO[Technical Operations]
    SA --> CS[Customer Support]

    PO --> TEN[Tenant Management]
    PO --> SUB[Subscriptions]
    PO --> BILL[Billing Administration]

    RO --> BR[Branches]
    RO --> STAFF[Restaurant Staff]
    RO --> ORD[Orders and POS]
    RO --> REP[Reports]

    TO --> INF[Infrastructure]
    TO --> DB[Database]
    TO --> BK[Backups]
    TO --> MON[Monitoring]

    CS --> TICK[Support Tickets]
    CS --> INC[Incident Management]
    CS --> KB[Knowledge Base]
```

## 2.2 Source of Truth

The following systems are authoritative for operational decisions:

| Information | Source of Truth |
|---|---|
| Restaurant information | TamuTap database |
| Branch information | TamuTap database |
| Orders | Orders database records |
| Payments | Payment transaction records |
| Refunds | Refund transaction records |
| Subscription status | Subscription records |
| User permissions | Role and permission records |
| Operational audit | Audit logs |
| Application availability | Monitoring system |
| Deployment version | Approved release records |
| Backup status | Backup records and verification logs |

Support personnel must not rely solely on screenshots, browser state, or cached information when resolving financial or operational disputes.

---

# 3. Platform Administration

## 3.1 Platform Admin Dashboard

The platform administration dashboard should provide a consolidated view of the SaaS business.

### Required Dashboard Metrics

- Total registered tenants.
- Active tenants.
- Trial tenants.
- Suspended tenants.
- Cancelled tenants.
- Total active branches.
- Total platform users.
- Active subscriptions.
- Expired subscriptions.
- Monthly recurring revenue.
- Subscription renewal activity.
- Failed subscription payments.
- Recent platform incidents.
- System health indicators.

### Recommended Dashboard Layout

```text
------------------------------------------------------
TamuTap Platform Administration
------------------------------------------------------
Total Tenants | Active | Trial | Suspended
------------------------------------------------------
Monthly Recurring Revenue
Subscription Renewals
------------------------------------------------------
Recent Tenant Registrations
------------------------------------------------------
Recent Payments and Billing Events
------------------------------------------------------
System Health
------------------------------------------------------
Support Tickets and Incidents
------------------------------------------------------
```

## 3.2 Tenant Administration

Platform administrators should be able to:

- View all tenants.
- Search tenants.
- Filter by status.
- View tenant profiles.
- View registered branches.
- View subscription information.
- View account creation date.
- View account owner.
- View onboarding progress.
- View tenant usage information.
- Suspend or reactivate accounts according to approved procedures.
- Review tenant audit activity.

Platform administrators must not gain unrestricted access to tenant business information merely because they have platform-level permissions.

Sensitive support access must be authorized, logged, limited in duration where practical, and restricted to the minimum information necessary.

## 3.3 Tenant Statuses

Recommended tenant statuses:

| Status | Description |
|---|---|
| Pending | Registration submitted but not activated |
| Trial | Tenant is using an approved trial |
| Active | Tenant is operational |
| Grace Period | Subscription requires renewal but temporary access remains |
| Suspended | Access restricted by an authorized platform action |
| Cancelled | Subscription or account has been cancelled |
| Archived | Tenant has been offboarded and retained under applicable policies |

Tenant status and subscription status should remain separate concepts.

For example, a tenant may have an active subscription while a specific branch is inactive.

## 3.4 Tenant Suspension Procedure

A tenant may be suspended for:

- Confirmed subscription non-payment after applicable grace procedures.
- Serious abuse of the platform.
- Security incidents.
- Fraudulent activity.
- Violation of contractual terms.
- A verified administrative request.

Procedure:

1. Confirm the reason.
2. Check subscription and payment records.
3. Verify the tenant identity.
4. Obtain required approval.
5. Notify the tenant where appropriate.
6. Record the suspension reason.
7. Execute the suspension.
8. Verify that the correct tenant is affected.
9. Record the administrator and timestamp.
10. Provide a documented reactivation path.

Suspension must never accidentally affect another tenant.

## 3.5 Tenant Reactivation

Before reactivation:

- Verify the account owner or authorized requester.
- Confirm the reason for suspension is resolved.
- Confirm subscription requirements.
- Confirm security concerns are addressed.
- Obtain approval where required.
- Restore permitted access.
- Notify the tenant.
- Record the action.

Reactivation must preserve existing business records.

---

# 4. Restaurant Registration and Onboarding

## 4.1 Onboarding Objectives

The onboarding process should enable a restaurant to begin using TamuTap with minimal technical difficulty.

A restaurant should be able to:

1. Register its business.
2. Create its restaurant profile.
3. Add one or more branches according to its plan.
4. Add staff members.
5. Configure menu categories.
6. Add menu items and prices.
7. Configure modifiers and options.
8. Register dining tables.
9. Generate QR codes.
10. Test customer ordering.
11. Configure POS.
12. Configure kitchen workflows.
13. Record payments.
14. Print operational receipts.
15. Access reports.

## 4.2 Onboarding Workflow

```mermaid
flowchart TD
    A[Restaurant Registration] --> B[Verify Contact Details]
    B --> C[Create Tenant]
    C --> D[Assign Subscription]
    D --> E[Create First Branch]
    E --> F[Configure Restaurant Profile]
    F --> G[Add Menu Categories]
    G --> H[Add Menu Items]
    H --> I[Create Tables]
    I --> J[Generate QR Codes]
    J --> K[Create Staff Accounts]
    K --> L[Configure POS and Kitchen]
    L --> M[Test Customer Order]
    M --> N[Train Restaurant Staff]
    N --> O[Go Live]
```

## 4.3 Registration Information

Recommended registration fields:

| Field | Requirement |
|---|---|
| Business Name | Required |
| Restaurant Display Name | Required |
| Business Email | Required where available |
| Contact Phone | Required |
| Country | Required |
| Region | Required |
| District | Recommended |
| Physical Address | Recommended |
| Restaurant Type | Required |
| Account Owner Name | Required |
| Account Owner Email | Required |
| Account Owner Phone | Required |
| Preferred Language | Required |
| Preferred Currency | Required |
| Subscription Plan | Required |

For the initial Tanzania market:

- Default country: Tanzania.
- Default currency: TZS.
- Default timezone: Africa/Dar_es_Salaam.
- Supported languages: English and Kiswahili.

## 4.4 Restaurant Types

Suggested restaurant categories:

- Restaurant.
- Café.
- Fast Food.
- Bar.
- Lounge.
- Hotel Restaurant.
- Bakery.
- Food Court.
- Catering Business.
- Other.

The restaurant type can be used to tailor onboarding templates and menu examples.

## 4.5 Onboarding Checklist

Each tenant should have a trackable onboarding checklist.

- [ ] Business profile completed.
- [ ] Contact information verified.
- [ ] Subscription activated.
- [ ] First branch created.
- [ ] Restaurant logo uploaded.
- [ ] Menu categories created.
- [ ] Menu items created.
- [ ] Item prices reviewed.
- [ ] Modifier groups configured.
- [ ] Dining tables registered.
- [ ] QR codes generated.
- [ ] Staff accounts created.
- [ ] Staff permissions assigned.
- [ ] POS tested.
- [ ] Kitchen display tested.
- [ ] Customer QR ordering tested.
- [ ] Receipt printing tested.
- [ ] Staff training completed.
- [ ] Restaurant approved for go-live.

## 4.6 Onboarding Completion

A tenant should not be marked fully onboarded until the critical operational checks pass.

At minimum:

- A valid menu exists.
- At least one operational branch exists.
- Authorized staff can log in.
- An order can be created.
- An order reaches the kitchen.
- A payment can be recorded.
- An operational receipt can be generated.

---

# 5. Restaurant Configuration Management

## 5.1 Restaurant Profile

Restaurant owners should be able to manage:

- Business name.
- Display name.
- Logo.
- Contact information.
- Address.
- Operating hours.
- Currency.
- Timezone.
- Default language.
- Receipt details.
- Customer-facing information.

Changes to important business details should be logged.

## 5.2 Branch Configuration

Each branch should maintain its own operational settings where applicable.

Examples:

- Branch name.
- Branch address.
- Contact details.
- Operating hours.
- Tables.
- Staff assignments.
- Menu availability.
- POS configuration.
- Kitchen configuration.

Branch users must only access branches they are authorized to manage.

## 5.3 Menu Management

Restaurant administrators should regularly verify:

- Item names.
- Item descriptions.
- Prices.
- Categories.
- Availability.
- Images.
- Modifiers.
- Tax configuration where applicable.
- Branch-specific availability.

Menu prices must be controlled by authorized restaurant personnel.

Changing a menu price must not modify historical order item snapshots.

## 5.4 QR Code Management

QR codes must:

- Reference a valid restaurant or branch context.
- Use secure, unpredictable tokens.
- Be revocable.
- Be replaceable when compromised.
- Avoid exposing internal database identifiers.
- Be tested before printing.

If a QR code is suspected to be compromised:

1. Identify the affected QR token.
2. Revoke the token.
3. Generate a replacement.
4. Test the replacement.
5. Update the physical QR display.
6. Record the event.

---

# 6. Restaurant Daily Operations

## 6.1 Daily Opening Procedure

Restaurant management should complete the following before operations begin:

- Confirm branch is active.
- Confirm staff accounts are accessible.
- Confirm POS availability.
- Confirm menu availability.
- Confirm tables and QR codes.
- Confirm kitchen display availability.
- Confirm printers where used.
- Confirm cashier shift procedures.
- Review outstanding orders.
- Confirm payment recording procedures.

## 6.2 During Business Operations

Staff should:

- Record orders through approved workflows.
- Verify item quantities.
- Confirm modifiers and special instructions.
- Send appropriate orders to the kitchen.
- Update order statuses.
- Record payments accurately.
- Avoid sharing staff accounts.
- Escalate technical issues.
- Follow cashier shift procedures.

## 6.3 Daily Closing Procedure

At the end of business:

1. Review outstanding orders.
2. Complete or appropriately cancel orders.
3. Reconcile recorded payments.
4. Review refunds.
5. Close cashier shifts.
6. Review cash discrepancies.
7. Review cancelled orders.
8. Review discounts.
9. Generate daily reports.
10. Record operational issues.
11. Secure cashier credentials and devices.

The system must preserve the distinction between an operational order record and a financial payment record.

## 6.4 Cashier Shift Management

Cashier shift procedures should include:

- Opening cash balance.
- Cashier identity.
- Shift opening time.
- Transactions recorded.
- Cash payments.
- Manual mobile money payments.
- Bank transfer records.
- Refunds.
- Cash adjustments, where authorized.
- Expected closing balance.
- Actual closing balance.
- Discrepancy.
- Shift closing approval.

Cash discrepancies must be documented rather than silently corrected.

---

# 7. Subscription and Billing Operations

## 7.1 Subscription Management

Platform administrators should manage:

- Subscription plans.
- Plan pricing.
- Billing frequency.
- Trial periods.
- Feature limits.
- Branch limits.
- Staff limits.
- Subscription activation.
- Renewal.
- Grace periods.
- Suspension.
- Cancellation.

Plan changes must not unintentionally remove or destroy tenant business data.

## 7.2 Subscription Statuses

| Status | Description |
|---|---|
| Pending | Awaiting activation |
| Trial | Trial period |
| Active | Paid or otherwise authorized |
| Past Due | Payment requires attention |
| Grace Period | Temporary continuation of access |
| Suspended | Access restricted |
| Cancelled | Subscription cancelled |
| Expired | Subscription period ended |

## 7.3 Billing Workflow

```mermaid
flowchart TD
    A[Subscription Created] --> B[Invoice or Payment Request]
    B --> C[Payment Recorded]
    C --> D{Payment Verified?}
    D -->|Yes| E[Activate or Renew Subscription]
    D -->|No| F[Mark Payment Pending or Failed]
    F --> G[Notify Account Owner]
    G --> H[Grace Period Rules]
    H --> I{Renewed?}
    I -->|Yes| E
    I -->|No| J[Apply Suspension Policy]
```

## 7.4 Payment Verification

Subscription payment records must contain:

- Tenant reference.
- Subscription reference.
- Amount.
- Currency.
- Payment method.
- Payment reference.
- Payment timestamp.
- Verification status.
- Authorized administrator or provider reference.

Never activate a paid subscription solely because a customer submitted a screenshot.

Manual payments must be verified using the appropriate provider or financial records.

## 7.5 Billing Records

Financial records must be auditable.

Do not delete original payment records when correcting mistakes.

Use adjustment, reversal, or refund records according to the approved financial model.

## 7.6 Pricing Administration

Any changes to subscription prices must:

1. Be approved.
2. Be documented.
3. Have an effective date.
4. Be communicated to affected tenants.
5. Preserve historical invoices and subscription transactions.

Existing subscription agreements must be handled according to their contractual terms.

---

# 8. Customer Support Operations

## 8.1 Support Channels

TamuTap may support restaurants through:

- Email.
- Telephone.
- WhatsApp Business.
- In-app support tickets.
- Official support portal.

A support channel must not replace the formal record of an incident or financial dispute.

## 8.2 Support Ticket Categories

| Category | Example |
|---|---|
| Account Access | Cannot log in |
| Restaurant Setup | Difficulty adding branches |
| Menu Management | Cannot update menu |
| QR Ordering | QR code not working |
| POS | Order submission problem |
| Kitchen | Orders not appearing |
| Payments | Payment discrepancy |
| Reports | Incorrect report |
| Subscription | Renewal problem |
| Technical | Application unavailable |
| Feature Request | Request for additional functionality |

## 8.3 Ticket Lifecycle

```mermaid
stateDiagram-v2
    [*] --> Open
    Open --> Assigned
    Assigned --> InProgress
    InProgress --> WaitingForCustomer
    WaitingForCustomer --> InProgress
    InProgress --> Resolved
    Resolved --> Reopened
    Reopened --> InProgress
    Resolved --> Closed
    Closed --> [*]
```

## 8.4 Required Ticket Information

Each support ticket should include:

- Ticket number.
- Tenant identifier.
- Branch identifier where relevant.
- Requester.
- Contact information.
- Category.
- Priority.
- Subject.
- Description.
- Date reported.
- Assigned agent.
- Status.
- Resolution.
- Resolution date.

Avoid collecting unnecessary customer personal data.

## 8.5 Ticket Priority

| Priority | Description | Example |
|---|---|---|
| P1 Critical | Major outage or suspected data breach | Platform unavailable or tenant data exposed |
| P2 High | Core operational function unavailable | POS cannot create orders |
| P3 Medium | Limited functionality affected | Report export fails |
| P4 Low | Minor issue or general request | UI alignment issue |

## 8.6 Initial Support Response Targets

These are proposed service targets, not guaranteed contractual SLAs.

| Priority | Initial Response Target | Target Update Frequency |
|---|---|---|
| P1 Critical | Within 30 minutes during monitored support hours | Every 30–60 minutes |
| P2 High | Within 2 business hours | Every 2–4 business hours |
| P3 Medium | Within 1 business day | Daily |
| P4 Low | Within 2 business days | As agreed |

Actual support coverage hours must be defined and communicated.

## 8.7 Support Agent Responsibilities

Support agents must:

- Verify the requester.
- Identify the tenant.
- Understand the reported problem.
- Request only necessary evidence.
- Avoid requesting passwords.
- Avoid asking customers to share OTPs.
- Record troubleshooting steps.
- Escalate security incidents.
- Communicate realistic expectations.
- Document the resolution.

## 8.8 Support Access to Tenant Data

Support access must be:

- Authorized.
- Tenant-scoped.
- Limited to the necessary purpose.
- Audited.
- Revoked when no longer required.

Support agents must not browse unrelated restaurant records.

---

# 9. Incident Management

## 9.1 Incident Definition

An incident is an event that interrupts or threatens the confidentiality, integrity, availability, or correct operation of TamuTap.

Examples:

- Platform outage.
- Database failure.
- Unauthorized access.
- Tenant data exposure.
- Duplicate payment processing.
- Order processing failure.
- Queue backlog.
- Realtime outage.
- Backup failure.
- Security vulnerability.

## 9.2 Incident Severity

| Severity | Business Impact |
|---|---|
| SEV-1 | Critical platform outage, data breach, or widespread transaction failure |
| SEV-2 | Major functionality unavailable for multiple tenants |
| SEV-3 | Limited tenant or feature impact |
| SEV-4 | Minor defect without material operational disruption |

## 9.3 Incident Response Workflow

```mermaid
flowchart TD
    A[Incident Detected] --> B[Create Incident Record]
    B --> C[Assess Severity]
    C --> D[Assign Incident Owner]
    D --> E[Contain Impact]
    E --> F[Investigate Root Cause]
    F --> G[Implement Fix]
    G --> H[Verify Recovery]
    H --> I[Notify Affected Users]
    I --> J[Post-Incident Review]
    J --> K[Preventive Actions]
```

## 9.4 Incident Record

An incident record must contain:

- Incident ID.
- Start time.
- Detection time.
- Affected service.
- Affected tenants.
- Severity.
- Incident owner.
- Technical findings.
- Business impact.
- Actions taken.
- Recovery time.
- Root cause.
- Preventive actions.

## 9.5 Security Incident Escalation

Suspected security incidents must be escalated immediately to the designated security or technical lead.

Examples:

- Cross-tenant data access.
- Unauthorized administrative access.
- Exposed credentials.
- Suspicious payment activity.
- Malicious file uploads.
- Account takeover.
- Unusual data exports.

Preserve relevant logs and evidence.

Do not delete potentially relevant records during an investigation.

The security team must assess applicable notification and reporting obligations under the relevant Tanzanian legal and regulatory requirements.

## 9.6 Post-Incident Review

A review should identify:

1. What happened?
2. When did it happen?
3. Which services were affected?
4. Which tenants were affected?
5. Why did it happen?
6. How was it detected?
7. How was it resolved?
8. Could it have been prevented?
9. What controls should change?
10. Who owns each corrective action?

The objective is service improvement, not assigning blame.

---

# 10. Technical Operations

## 10.1 Daily Technical Checks

Technical administrators should review:

- Application availability.
- Nginx service status.
- PHP-FPM status.
- MySQL availability.
- Redis availability.
- Queue worker health.
- Reverb service health.
- Disk utilization.
- Memory utilization.
- CPU usage.
- Failed jobs.
- Application error logs.
- Backup completion.

## 10.2 Weekly Technical Checks

- Review slow queries.
- Review failed jobs.
- Review application errors.
- Review security logs.
- Review disk growth.
- Review dependency alerts.
- Verify certificate renewal status.
- Review server resource trends.
- Review pending software updates.

## 10.3 Monthly Technical Checks

- Review infrastructure capacity.
- Review user access.
- Review database growth.
- Review subscription processing.
- Review security configuration.
- Review backup retention.
- Test a restoration procedure.
- Review incident trends.
- Review deployment process.
- Review operational costs.

## 10.4 Failed Queue Jobs

Failed jobs must be investigated.

Procedure:

1. Identify the failed job.
2. Identify its tenant context.
3. Determine whether the job has side effects.
4. Review the error.
5. Verify whether the operation already completed.
6. Correct the root cause.
7. Retry only when safe.
8. Record the outcome.

Do not blindly retry financial jobs.

All payment and order-related background operations must be idempotent.

---

# 11. Data Management and Privacy

## 11.1 Data Ownership

Tenant data must be logically isolated.

The operations team must preserve the separation between restaurants.

A tenant must not access another tenant's:

- Orders.
- Customers.
- Staff.
- Payments.
- Reports.
- Branches.
- Menu configuration.
- Uploaded private files.

## 11.2 Data Correction

Corrections must preserve an audit trail.

Examples:

- Incorrect restaurant profile.
- Incorrect menu item.
- Incorrect price.
- Wrong branch assignment.
- Incorrect payment reference.

Financial records should be corrected through appropriate adjustment or reversal mechanisms.

Do not silently overwrite historical transaction information.

## 11.3 Data Export

Tenant data export should:

- Verify the requester.
- Verify tenant ownership.
- Verify authorization.
- Restrict export scope.
- Record the export event.
- Use secure delivery.
- Apply appropriate expiry to download links.
- Avoid exposing other tenants' records.

## 11.4 Data Retention

Retention periods must be defined for:

- Orders.
- Payments.
- Refunds.
- Audit logs.
- Support tickets.
- Uploaded files.
- Subscription records.
- Account information.
- Backups.

Retention decisions must account for contractual, operational, financial, and applicable legal obligations.

## 11.5 Personal Data Protection

TamuTap must assess its obligations under Tanzania's Personal Data Protection Act and related regulations.

Operational requirements should include:

- Data inventory.
- Purpose limitation.
- Appropriate privacy notices.
- Access controls.
- Data security.
- Data retention policies.
- Data subject request handling.
- Incident handling.
- Processor and service-provider arrangements where applicable.
- Relevant PDPC registration and compliance requirements.

Legal and regulatory obligations must be verified with qualified Tanzanian legal or privacy professionals.

---

# 12. Service-Level Objectives

## 12.1 Purpose

Service-Level Objectives (SLOs) establish measurable expectations for platform performance and reliability.

The following targets are proposed initial objectives and must be validated during the pilot.

## 12.2 Availability Target

| Service | Proposed Initial Target |
|---|---|
| Main Application | 99.5% monthly |
| Restaurant POS | 99.5% monthly |
| Public QR Menu | 99.5% monthly |
| API | 99.5% monthly |
| Realtime Service | 99.0% monthly |

These are internal targets, not customer guarantees.

The calculation method must define planned maintenance, exclusions, and measurement intervals.

## 12.3 Performance Targets

| Operation | Proposed Target |
|---|---|
| Dashboard loading | Under 3 seconds |
| QR menu initial loading | Under 3 seconds |
| POS order submission | Under 3 seconds |
| Kitchen event delivery | Under 2 seconds |
| Ordinary report generation | Under 5 seconds |
| Authentication | Under 3 seconds |

Measure performance using realistic test data and representative network conditions.

## 12.4 Monitoring Metrics

Recommended operational indicators:

- Availability percentage.
- HTTP error rate.
- Average and percentile response time.
- Order creation success rate.
- Payment recording success rate.
- Queue processing delay.
- Realtime event delivery delay.
- Database query latency.
- Failed backup count.
- Support ticket resolution time.

## 12.5 SLA Policy

If TamuTap introduces contractual SLAs:

- Publish service coverage.
- Define measurement.
- Define exclusions.
- Define support hours.
- Define escalation contacts.
- Define incident communication.
- Define service credit rules if offered.

Do not advertise service guarantees that the infrastructure and support team cannot consistently meet.

---

# 13. Restaurant Training and Knowledge Base

## 13.1 Training Objectives

Restaurants should understand how to use the system safely and efficiently.

Training must cover:

- Logging in.
- Managing profiles.
- Creating branches.
- Managing menus.
- Creating tables.
- Printing QR codes.
- Receiving customer orders.
- Processing POS orders.
- Managing kitchen tickets.
- Recording payments.
- Closing cashier shifts.
- Generating reports.
- Managing staff.

## 13.2 Training Materials

Recommended resources:

- Restaurant onboarding guide.
- POS user guide.
- Waiter user guide.
- Kitchen user guide.
- Manager user guide.
- QR code setup guide.
- Payment recording guide.
- Troubleshooting guide.
- Short video tutorials.
- Frequently asked questions.

## 13.3 Knowledge Base Structure

```text
TamuTap Knowledge Base
├── Getting Started
├── Account and Login
├── Restaurant Settings
├── Branch Management
├── Menu Management
├── QR Codes
├── Customer Ordering
├── POS
├── Kitchen Display
├── Payments
├── Cashier Shifts
├── Reports
├── Subscriptions
└── Troubleshooting
```

## 13.4 Knowledge Base Maintenance

Every article should have:

- Title.
- Category.
- Description.
- Instructions.
- Screenshots where useful.
- Last updated date.
- Author or owner.
- Applicable product version.

Outdated instructions should be reviewed and corrected after major releases.

---

# 14. Restaurant Offboarding

## 14.1 Offboarding Triggers

A tenant may be offboarded because of:

- Subscription cancellation.
- Business closure.
- Voluntary account closure.
- Contract termination.
- Legal or regulatory requirements.
- Other approved business reasons.

## 14.2 Offboarding Procedure

1. Receive the request.
2. Verify the requester.
3. Confirm account ownership.
4. Review outstanding billing.
5. Review outstanding operational obligations.
6. Confirm data export requirements.
7. Confirm retention requirements.
8. Disable or schedule account termination.
9. Revoke active sessions and tokens as appropriate.
10. Revoke public QR access where applicable.
11. Record the offboarding event.
12. Apply the approved retention policy.

## 14.3 Data Retention and Deletion

Offboarding must not automatically result in immediate destruction of business records.

The system must distinguish:

- Account suspension.
- Subscription cancellation.
- Tenant archival.
- Data export.
- Data deletion.

Data deletion must follow applicable legal, contractual, and retention requirements.

---

# 15. Operational Reports

## 15.1 Platform Reports

Platform administrators should have access to:

- Tenant registration report.
- Active tenant report.
- Subscription report.
- Revenue report.
- Payment reconciliation report.
- Tenant usage report.
- Branch report.
- Support ticket report.
- Incident report.
- System availability report.

## 15.2 Restaurant Reports

Restaurant users should have access according to their permissions:

- Daily sales.
- Monthly sales.
- Orders.
- Payments.
- Refunds.
- Discounts.
- Cancelled orders.
- Top-selling items.
- Cashier performance.
- Branch performance.
- Shift reconciliation.

## 15.3 Report Access Control

Reports must be restricted by:

- Tenant.
- Branch.
- Role.
- Permission.
- Date range.
- Approved reporting scope.

Exports must follow the same authorization rules as on-screen reports.

---

# 16. Operational Audit Requirements

## 16.1 Auditable Actions

The platform should audit:

- Tenant creation.
- Tenant suspension.
- Tenant reactivation.
- Subscription changes.
- Plan changes.
- User creation.
- User deactivation.
- Role and permission changes.
- Branch configuration.
- Menu price changes.
- QR token revocation.
- Payment recording.
- Refund processing.
- Cash adjustments.
- Data exports.
- Support access.
- Administrative data corrections.

## 16.2 Audit Record Fields

Recommended fields:

| Field | Description |
|---|---|
| ID | Unique audit record |
| Tenant ID | Related tenant |
| Branch ID | Related branch, if applicable |
| Actor ID | User or system actor |
| Action | Operation performed |
| Entity Type | Affected resource |
| Entity ID | Affected resource identifier |
| Before | Relevant previous values |
| After | Relevant new values |
| IP Address | Request source where appropriate |
| User Agent | Client information where appropriate |
| Timestamp | Event time |
| Correlation ID | Related request or workflow |

Do not store unnecessary secrets or sensitive information in audit records.

---

# 17. Support Escalation Matrix

| Issue | First Level | Escalation |
|---|---|---|
| Login problem | Support Agent | Technical Administrator |
| Menu configuration | Support Agent | Restaurant Manager |
| QR code issue | Support Agent | Development Team |
| POS failure | Support Agent | Technical Lead |
| Kitchen updates missing | Support Agent | Backend Developer |
| Payment discrepancy | Billing Support | Finance / Technical Lead |
| Subscription issue | Billing Administrator | Operations Manager |
| Database failure | Technical Administrator | Senior Infrastructure Engineer |
| Security incident | Security Contact | Technical Lead / Management |
| Data exposure | Security Contact | Incident Response Team |
| Full platform outage | Technical Administrator | Technical Lead / Management |

Escalation should be based on business impact, not simply the technical complexity of the issue.

---

# 18. Operational Risk Register

| Risk ID | Risk | Impact | Mitigation |
|---|---|---|---|
| OPS-001 | Server outage | Restaurants cannot use the platform | Monitoring and recovery |
| OPS-002 | Database failure | Loss of operational availability | Backups and recovery testing |
| OPS-003 | Tenant data leakage | Privacy and business impact | Tenant isolation testing |
| OPS-004 | Incorrect payment records | Financial disputes | Reconciliation and audit |
| OPS-005 | Failed queue workers | Delayed background processing | Worker monitoring |
| OPS-006 | Realtime failure | Delayed kitchen updates | Health checks and API fallback |
| OPS-007 | QR code compromise | Unauthorized public access | Token revocation |
| OPS-008 | Subscription errors | Incorrect tenant access | Billing verification |
| OPS-009 | Unauthorized support access | Privacy breach | Scoped access and auditing |
| OPS-010 | Staff account sharing | Weak accountability | Individual accounts and access reviews |
| OPS-011 | Backup failure | Recovery risk | Automated alerts and restore tests |
| OPS-012 | Poor onboarding | Low adoption | Training and onboarding checklist |

---

# 19. Operational KPIs

The operations team should review the following indicators.

| KPI | Measurement |
|---|---|
| Active Tenants | Number of operational tenants |
| New Tenants | New registrations per period |
| Tenant Activation Rate | Activated tenants / registered tenants |
| Onboarding Completion Rate | Completed onboardings / started onboardings |
| Subscription Renewal Rate | Renewed subscriptions / subscriptions due |
| Monthly Recurring Revenue | Recurring subscription revenue |
| Churn Rate | Tenants or subscriptions lost during a period |
| Support First Response Time | Time to initial support response |
| Ticket Resolution Time | Time to resolution |
| Incident Count | Incidents by severity |
| Platform Availability | Measured uptime |
| Order Success Rate | Successful orders / attempted orders |
| Payment Recording Success | Successful payment records / attempts |
| Backup Success Rate | Successful backup jobs / scheduled jobs |

Define each metric consistently before using it for management decisions.

---

# 20. Operational Improvement Process

TamuTap should continuously improve its operations.

The improvement cycle:

1. Collect support feedback.
2. Review incidents.
3. Analyze operational metrics.
4. Identify recurring problems.
5. Prioritize improvements.
6. Create development tasks.
7. Implement changes.
8. Test changes.
9. Release improvements.
10. Measure results.

Common improvement opportunities:

- Simplifying restaurant onboarding.
- Improving POS speed.
- Reducing unnecessary steps for waiters.
- Improving kitchen visibility.
- Improving QR menu loading.
- Improving payment reconciliation.
- Reducing support ticket volume.
- Improving system reliability.

---

# 21. Operational Acceptance Criteria

The operational model is ready for the first commercial pilot when:

1. Platform administration is available.
2. Tenant registration works.
3. Restaurant onboarding is documented.
4. Branch management is operational.
5. Subscription administration is functional.
6. Tenant suspension and reactivation are controlled.
7. Support tickets can be recorded and tracked.
8. Incident management procedures are documented.
9. Technical maintenance procedures are established.
10. Backup monitoring is operational.
11. Tenant data export is appropriately controlled.
12. Tenant offboarding is documented.
13. Audit records are available for critical actions.
14. Restaurant training material exists.
15. Support escalation responsibilities are assigned.
16. Operational KPIs can be measured.
17. Service targets are communicated internally.
18. Security incident escalation is established.

---

# 22. Operational Readiness Checklist

## Platform

- [ ] Platform admin dashboard operational.
- [ ] Tenant management operational.
- [ ] Subscription management operational.
- [ ] Tenant status management operational.
- [ ] Audit logs operational.
- [ ] Platform reports operational.

## Restaurant

- [ ] Restaurant onboarding checklist available.
- [ ] Branch management available.
- [ ] Menu setup guide available.
- [ ] QR code setup guide available.
- [ ] POS training available.
- [ ] Kitchen training available.
- [ ] Cashier training available.
- [ ] Daily opening and closing procedures documented.

## Support

- [ ] Support channels established.
- [ ] Ticket categories configured.
- [ ] Ticket priority definitions established.
- [ ] Support response targets approved.
- [ ] Escalation matrix assigned.
- [ ] Knowledge base established.

## Technical Operations

- [ ] Monitoring active.
- [ ] Backup alerts active.
- [ ] Queue monitoring active.
- [ ] Reverb monitoring active.
- [ ] Incident response documented.
- [ ] Recovery procedure tested.
- [ ] Maintenance schedule assigned.

## Governance

- [ ] Privacy requirements reviewed.
- [ ] Data retention policy approved.
- [ ] Tenant access policy approved.
- [ ] Support access policy approved.
- [ ] Offboarding procedure approved.
- [ ] Service targets reviewed.

---

# 23. Open Operational Decisions

| ID | Decision | Proposed Approach | Status |
|---|---|---|---|
| OPS-OD-001 | Support channels | Email, WhatsApp Business, phone, in-app tickets | To Confirm |
| OPS-OD-002 | Support coverage | Defined business hours with critical escalation | To Confirm |
| OPS-OD-003 | Initial onboarding | Assisted onboarding for pilot restaurants | Proposed |
| OPS-OD-004 | Trial duration | Configurable trial period | To Confirm |
| OPS-OD-005 | Grace period | Configurable subscription grace period | To Confirm |
| OPS-OD-006 | Offboarding retention | Policy-based retention | Required |
| OPS-OD-007 | Data export | Authorized tenant export | Required |
| OPS-OD-008 | Support access | Tenant-scoped and audited | Required |
| OPS-OD-009 | Availability target | 99.5% initial internal target | Proposed |
| OPS-OD-010 | Incident response | Severity-based escalation | Required |
| OPS-OD-011 | Knowledge base | Web-based help centre | Proposed |
| OPS-OD-012 | Customer training | Assisted training plus self-service guides | Proposed |

---

# 24. Conclusion

TamuTap is not only a software application; it is an operational service that restaurants will depend on for daily business activities.

A successful SaaS operation requires reliable infrastructure, consistent restaurant onboarding, controlled billing, effective support, proper incident management, and continuous improvement.

This manual establishes the foundation for operating TamuTap professionally as the platform grows from its initial restaurant pilot into a larger commercial service.

The operations team must prioritize:

- Restaurant satisfaction.
- Service reliability.
- Data protection.
- Accurate financial records.
- Fast incident response.
- Consistent customer support.
- Transparent subscription administration.
- Continuous product improvement.

---

# 25. Document Approval

| Role | Name | Signature | Date |
|---|---|---|---|
| Prepared By | TamuTap Development Team | | |
| Reviewed By | Operations Manager | | |
| Reviewed By | Technical Lead | | |
| Approved By | Product Owner | | |

**Document ID:** SS-OPS-009  
**Document Version:** 1.0  
**Product:** TamuTap  
**Status:** Draft for Implementation
