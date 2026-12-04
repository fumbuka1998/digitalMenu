
# TamuTap
# User Acceptance Testing & Pilot Deployment Plan

| Document Attribute | Details |
|---|---|
| Document Title | User Acceptance Testing & Pilot Deployment Plan |
| Product Name | TamuTap |
| Document ID | SS-UAT-010 |
| Version | 1.0 |
| Status | Draft for Implementation |
| Date | 18 November 2026 |
| Document Type | Testing and Pilot Deployment |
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
| Related Document 09 | SS-OPS-009 — Operations, Maintenance & Customer Support Manual |

---

# 1. Introduction

## 1.1 Purpose

The purpose of this document is to define the User Acceptance Testing (UAT) and pilot deployment activities required to verify that TamuTap is suitable for real restaurant operations.

UAT will validate the system from the perspective of restaurant owners, managers, cashiers, waiters, kitchen staff, and platform administrators.

The pilot will validate the system under real business conditions before general commercial release.

## 1.2 Objectives

The objectives are to:

1. Verify that implemented features satisfy approved requirements.
2. Confirm that restaurant staff can use the system without developer assistance.
3. Validate QR menu and customer ordering.
4. Validate POS workflows.
5. Validate kitchen order processing.
6. Validate payment recording and reconciliation.
7. Validate cashier shifts.
8. Verify branch and tenant isolation.
9. Test the system using real devices and restaurant networks.
10. Identify usability problems.
11. Measure performance and reliability.
12. Collect feedback from pilot restaurants.
13. Obtain formal acceptance before production launch.

## 1.3 Scope

The UAT covers the initial TamuTap MVP:

- Platform administration.
- Tenant registration.
- Restaurant profile management.
- Branch management.
- User accounts and permissions.
- Menu categories.
- Menu items.
- Modifiers and options.
- Tables and QR codes.
- Public QR menu.
- Customer cart and ordering.
- POS.
- Order management.
- Kitchen display.
- Payment recording.
- Refund handling.
- Cashier shifts.
- Operational receipts.
- Reports.
- Subscription management.
- Notifications.
- Audit logs.
- Tenant security.

Advanced inventory, delivery management, loyalty, reservations, mobile applications, and fiscal integrations are outside the initial MVP acceptance scope unless separately approved.

## 1.4 Testing Principles

- Test actual user workflows, not only individual screens.
- Use realistic restaurant data.
- Verify financial calculations independently.
- Test tenant isolation explicitly.
- Test both successful and unsuccessful workflows.
- Test using desktop, tablet, and mobile devices.
- Record all defects.
- Do not approve unresolved critical defects.
- Require restaurant representatives to participate in acceptance.

---

# 2. UAT Governance

## 2.1 UAT Participants

| Participant | Responsibility |
|---|---|
| Product Owner | Overall acceptance decision |
| Project Manager | UAT coordination |
| Technical Lead | Technical issue resolution |
| QA Engineer | Test execution and evidence |
| Restaurant Owner | Business workflow acceptance |
| Restaurant Manager | Operational acceptance |
| Cashier | POS and payment testing |
| Waiter | Table and order testing |
| Kitchen Staff | Kitchen workflow testing |
| Platform Administrator | SaaS administration testing |
| Support Representative | Support and incident workflow testing |

## 2.2 Responsibilities

### Product Owner

- Approves UAT scope.
- Reviews business-critical defects.
- Approves changes to acceptance criteria.
- Makes the final release recommendation.

### QA Engineer

- Prepares test data.
- Executes test cases.
- Records actual results.
- Captures evidence.
- Tracks defects.
- Produces the UAT report.

### Restaurant Representative

- Performs assigned workflows.
- Confirms operational suitability.
- Reports usability issues.
- Signs acceptance documents.

### Development Team

- Investigates defects.
- Fixes approved issues.
- Provides test builds.
- Supports regression testing.
- Maintains release records.

---

# 3. UAT Environments

## 3.1 Environment Separation

UAT must be performed in a controlled environment separate from production.

| Environment | Purpose |
|---|---|
| Development | Developer implementation |
| Testing / QA | Internal functional and regression testing |
| UAT | Restaurant user acceptance |
| Staging | Production-like release verification |
| Production | Live restaurant operations |

## 3.2 UAT Environment Requirements

The UAT environment should provide:

- HTTPS.
- Production-like application configuration.
- Separate test database.
- Separate storage.
- Separate payment test credentials where applicable.
- Working queue workers.
- Working realtime service.
- Test email or notification configuration.
- Sample restaurant accounts.
- Test QR codes.
- Logging and monitoring.
- Backup capability.

Never use real customer payment credentials or expose production secrets in UAT.

## 3.3 Supported Devices

Test at minimum:

| Device | Test Purpose |
|---|---|
| Android smartphone | Public QR menu and ordering |
| iPhone | Public QR menu and ordering |
| Windows laptop | Restaurant administration and POS |
| Mac laptop | Administration and reporting |
| Android tablet | POS and kitchen display |
| Thermal printer | Receipt printing |
| External display | Kitchen display |

The exact supported browser versions must be defined in the release compatibility policy.

## 3.4 Network Conditions

Test under:

- Stable broadband.
- Restaurant Wi-Fi.
- Mobile data.
- Slow mobile connection.
- Temporary network interruption.
- Reconnection after disconnection.

The system must handle temporary connection loss without silently duplicating orders or payments.

---

# 4. Test Data Preparation

## 4.1 Sample Restaurants

Create at least three separate tenants for UAT.

| Tenant | Restaurant | Type | Purpose |
|---|---|---|---|
| TENANT-A | Saola Café | Café | QR and table ordering |
| TENANT-B | Mlimani Restaurant | Full-service restaurant | POS and kitchen |
| TENANT-C | Dar Fast Food | Fast food | Takeaway and counter sales |

These are fictional test businesses.

## 4.2 Branch Data

Create:

- Saola Café — City Centre Branch.
- Saola Café — Mikocheni Branch.
- Mlimani Restaurant — Main Branch.
- Dar Fast Food — Main Branch.

The same tenant must be able to manage multiple authorized branches without exposing another tenant's data.

## 4.3 Sample Menu

### Categories

| Category | Example Items |
|---|---|
| Breakfast | Spanish Omelette, Pancakes |
| Main Course | Chicken Rice, Beef Pilau |
| Fast Food | Chicken Burger, Beef Burger |
| Beverages | Water, Soda, Fresh Juice |
| Desserts | Chocolate Cake, Ice Cream |

### Example Menu Prices

All values below are illustrative UAT data in TZS.

| Item | Price |
|---|---:|
| Chicken Rice | 12,000 |
| Beef Pilau | 10,000 |
| Chicken Burger | 9,000 |
| Fresh Juice | 5,000 |
| Water | 2,000 |
| Chocolate Cake | 6,000 |

## 4.4 Modifier Examples

Chicken Burger:

- Regular: No additional charge.
- Extra Cheese: +2,000 TZS.
- Extra Chicken: +3,000 TZS.

Fresh Juice:

- Small: No additional charge.
- Large: +2,000 TZS.

## 4.5 Test Users

Create separate user accounts for:

- Platform Super Admin.
- Platform Support Agent.
- Restaurant Owner.
- Restaurant Manager.
- Branch Manager.
- Cashier.
- Waiter.
- Kitchen Staff.
- Accountant.

Each account must have only the permissions necessary for its role.

---

# 5. UAT Test Execution Process

## 5.1 Test Lifecycle

```mermaid
flowchart TD
    A[Approve UAT Scope] --> B[Prepare Environment]
    B --> C[Prepare Test Data]
    C --> D[Brief Restaurant Users]
    D --> E[Execute Test Cases]
    E --> F[Record Results]
    F --> G{Test Passed?}
    G -->|Yes| H[Continue Testing]
    G -->|No| I[Create Defect]
    I --> J[Fix Defect]
    J --> K[Regression Test]
    K --> E
    H --> L[Calculate Acceptance]
    L --> M{Acceptance Criteria Met?}
    M -->|Yes| N[UAT Sign-Off]
    M -->|No| I
    N --> O[Pilot Go-Live Approval]
```

## 5.2 Test Case Statuses

| Status | Meaning |
|---|---|
| Not Run | Test has not started |
| Passed | Expected result achieved |
| Failed | Actual result differs from expected |
| Blocked | Test cannot proceed |
| Not Applicable | Test is outside the approved scope |
| Retest Required | Fix has been provided and needs verification |

## 5.3 Test Evidence

Evidence may include:

- Screenshots.
- Screen recordings.
- Browser console output.
- Application logs.
- API responses.
- Database verification.
- Printed receipts.
- Reconciliation reports.
- Signed test forms.

Evidence must not contain real passwords, payment secrets, or unnecessary personal data.

---

# 6. Functional UAT Test Cases

## 6.1 Authentication and Access Control

| Test ID | Test Scenario | Expected Result | Priority |
|---|---|---|---|
| UAT-AUTH-001 | Login using valid credentials | User successfully logs in | Critical |
| UAT-AUTH-002 | Login using invalid password | Access denied with safe message | High |
| UAT-AUTH-003 | Login using inactive account | Access denied | High |
| UAT-AUTH-004 | Logout | Session is invalidated | High |
| UAT-AUTH-005 | Access protected page without login | Redirect or unauthorized response | Critical |
| UAT-AUTH-006 | Cashier accesses restricted settings | Access denied | Critical |
| UAT-AUTH-007 | User changes password | Password updated securely | High |
| UAT-AUTH-008 | Expired session attempts action | Authentication required again | High |
| UAT-AUTH-009 | User attempts unauthorized branch access | Access denied | Critical |
| UAT-AUTH-010 | User attempts another tenant's resource | Access denied | Critical |

## 6.2 Tenant and Branch Management

| Test ID | Test Scenario | Expected Result | Priority |
|---|---|---|---|
| UAT-TEN-001 | Create a new tenant | Tenant created successfully | Critical |
| UAT-TEN-002 | Update tenant profile | Changes saved | High |
| UAT-TEN-003 | Create first branch | Branch created | Critical |
| UAT-TEN-004 | Create additional branch | Branch linked to correct tenant | High |
| UAT-TEN-005 | View branch list | Only authorized branches shown | Critical |
| UAT-TEN-006 | Suspend tenant | Tenant access follows suspension policy | Critical |
| UAT-TEN-007 | Reactivate tenant | Permitted access restored | High |
| UAT-TEN-008 | Attempt cross-tenant branch access | Access denied | Critical |

## 6.3 Menu Management

| Test ID | Test Scenario | Expected Result | Priority |
|---|---|---|---|
| UAT-MENU-001 | Create category | Category saved | High |
| UAT-MENU-002 | Create menu item | Item saved | Critical |
| UAT-MENU-003 | Update item price | New price appears for new orders | Critical |
| UAT-MENU-004 | Disable menu item | Item unavailable for new orders | High |
| UAT-MENU-005 | Upload valid image | Image uploaded and displayed | Medium |
| UAT-MENU-006 | Upload unsupported file | File rejected safely | High |
| UAT-MENU-007 | Create modifier group | Modifier group saved | High |
| UAT-MENU-008 | Select required modifier | Required selection enforced | High |
| UAT-MENU-009 | Select multiple options beyond limit | Validation prevents invalid selection | High |
| UAT-MENU-010 | Change menu price after an order | Historical order price remains unchanged | Critical |

## 6.4 Tables and QR Codes

| Test ID | Test Scenario | Expected Result | Priority |
|---|---|---|---|
| UAT-QR-001 | Create dining table | Table created | High |
| UAT-QR-002 | Generate table QR | Unique valid QR generated | Critical |
| UAT-QR-003 | Scan QR using Android | Correct public menu opens | Critical |
| UAT-QR-004 | Scan QR using iPhone | Correct public menu opens | Critical |
| UAT-QR-005 | Revoke QR token | Old QR no longer provides access | High |
| UAT-QR-006 | Use invalid QR token | Safe error displayed | High |
| UAT-QR-007 | Use QR belonging to another tenant | No cross-tenant data exposure | Critical |
| UAT-QR-008 | Regenerate QR | New token works and old token follows revocation policy | High |

## 6.5 Customer QR Ordering

| Test ID | Test Scenario | Expected Result | Priority |
|---|---|---|---|
| UAT-ORD-001 | Open public menu | Correct restaurant menu shown | Critical |
| UAT-ORD-002 | Add menu item to cart | Item added | Critical |
| UAT-ORD-003 | Change quantity | Cart recalculates correctly | High |
| UAT-ORD-004 | Select modifiers | Correct modifier price applied | Critical |
| UAT-ORD-005 | Submit valid order | Order created once | Critical |
| UAT-ORD-006 | Submit empty cart | Submission rejected | High |
| UAT-ORD-007 | Submit unavailable item | Order rejected or item handled according to policy | Critical |
| UAT-ORD-008 | Submit duplicate request | Duplicate order prevented through idempotency | Critical |
| UAT-ORD-009 | Lose connection during submission | User receives safe status and can reconcile | Critical |
| UAT-ORD-010 | View order status | Correct order status displayed | High |
| UAT-ORD-011 | Submit malicious price value | Server ignores client-supplied pricing | Critical |
| UAT-ORD-012 | Submit invalid quantity | Validation rejects request | High |

## 6.6 POS Testing

| Test ID | Test Scenario | Expected Result | Priority |
|---|---|---|---|
| UAT-POS-001 | Cashier opens POS | POS loads with authorized branch data | Critical |
| UAT-POS-002 | Create dine-in order | Order created | Critical |
| UAT-POS-003 | Create takeaway order | Order created | Critical |
| UAT-POS-004 | Create counter order | Order created | High |
| UAT-POS-005 | Add multiple items | Totals calculated correctly | Critical |
| UAT-POS-006 | Apply authorized discount | Discount calculated correctly | High |
| UAT-POS-007 | Apply unauthorized discount | Access denied | Critical |
| UAT-POS-008 | Change quantity before submission | Correct total calculated | High |
| UAT-POS-009 | Cancel eligible order | Cancellation recorded | High |
| UAT-POS-010 | Create order after temporary network loss | No unintended duplicate | Critical |

## 6.7 Kitchen Display System

| Test ID | Test Scenario | Expected Result | Priority |
|---|---|---|---|
| UAT-KDS-001 | Send order to kitchen | Ticket appears | Critical |
| UAT-KDS-002 | Display order items | Correct items and quantities appear | Critical |
| UAT-KDS-003 | Display special instructions | Instructions visible | High |
| UAT-KDS-004 | Mark item preparing | Item status updated | High |
| UAT-KDS-005 | Mark item ready | Ready status visible | Critical |
| UAT-KDS-006 | Notify POS about ready order | Updated status available | High |
| UAT-KDS-007 | Disconnect realtime service | Reconnection and reconciliation work | Critical |
| UAT-KDS-008 | Refresh kitchen display | Existing active tickets remain visible | Critical |
| UAT-KDS-009 | Access another tenant's kitchen channel | Access denied | Critical |

## 6.8 Payment Testing

Initial MVP payment methods:

- Cash.
- Manual mobile money recording.
- Bank transfer recording.

Automatic payment-provider integration must be tested separately once the relevant provider integration is implemented and credentials are available.

| Test ID | Test Scenario | Expected Result | Priority |
|---|---|---|---|
| UAT-PAY-001 | Record full cash payment | Payment recorded | Critical |
| UAT-PAY-002 | Record manual mobile money payment | Reference saved | Critical |
| UAT-PAY-003 | Record bank transfer | Reference saved | High |
| UAT-PAY-004 | Record partial payment | Outstanding balance correct | Critical |
| UAT-PAY-005 | Record final payment | Order payment state becomes paid | Critical |
| UAT-PAY-006 | Record amount exceeding balance | Rejected or handled by approved overpayment policy | Critical |
| UAT-PAY-007 | Submit duplicate payment request | Duplicate prevented | Critical |
| UAT-PAY-008 | Record unauthorized refund | Access denied | Critical |
| UAT-PAY-009 | Process authorized refund | Refund transaction recorded | Critical |
| UAT-PAY-010 | Refund amount greater than refundable balance | Rejected | Critical |
| UAT-PAY-011 | View payment history | Correct transaction history shown | High |
| UAT-PAY-012 | Reconcile cashier payments | Totals match transaction records | Critical |

Payment records must not be silently overwritten or deleted.

## 6.9 Cashier Shift Testing

| Test ID | Test Scenario | Expected Result | Priority |
|---|---|---|---|
| UAT-SHIFT-001 | Open shift | Shift opened | Critical |
| UAT-SHIFT-002 | Enter opening cash | Opening amount saved | High |
| UAT-SHIFT-003 | Record transactions during shift | Transactions linked correctly | Critical |
| UAT-SHIFT-004 | Close shift | Closing details saved | Critical |
| UAT-SHIFT-005 | Calculate cash discrepancy | Discrepancy calculated correctly | Critical |
| UAT-SHIFT-006 | Attempt unauthorized shift closure | Access denied | High |
| UAT-SHIFT-007 | Open second prohibited active shift | Business rule enforced | High |

## 6.10 Receipt Printing

| Test ID | Test Scenario | Expected Result | Priority |
|---|---|---|---|
| UAT-REC-001 | Generate receipt | Receipt generated | High |
| UAT-REC-002 | Print using 80mm printer | Layout fits printer width | High |
| UAT-REC-003 | Print using 58mm printer if supported | Layout fits supported width | Medium |
| UAT-REC-004 | Reprint historical receipt | Original transaction details preserved | High |
| UAT-REC-005 | Display payment method | Correct payment information shown | High |
| UAT-REC-006 | Display order reference | Reference is correct | High |

Important: TamuTap's ordinary operational receipt must not be presented as a TRA fiscal receipt unless an approved fiscal integration has been implemented and validated.

## 6.11 Reporting

| Test ID | Test Scenario | Expected Result | Priority |
|---|---|---|---|
| UAT-REP-001 | Generate daily sales report | Correct daily totals | Critical |
| UAT-REP-002 | Generate monthly sales report | Correct period totals | High |
| UAT-REP-003 | Filter by branch | Only selected branch data shown | Critical |
| UAT-REP-004 | Filter by cashier | Correct cashier transactions shown | High |
| UAT-REP-005 | View refund report | Refunds correctly included | High |
| UAT-REP-006 | Export report | Export matches displayed authorized data | High |
| UAT-REP-007 | Access another tenant's report | Access denied | Critical |

## 6.12 Subscription Testing

| Test ID | Test Scenario | Expected Result | Priority |
|---|---|---|---|
| UAT-SUB-001 | Assign subscription plan | Plan assigned | High |
| UAT-SUB-002 | Activate trial | Trial period begins | High |
| UAT-SUB-003 | Renew subscription | Expiry updated | Critical |
| UAT-SUB-004 | Apply grace period | Access follows configured policy | High |
| UAT-SUB-005 | Suspend expired tenant | Suspension rules applied | High |
| UAT-SUB-006 | Reactivate tenant | Access restored | High |
| UAT-SUB-007 | Exceed plan branch limit | Limit enforced | High |
| UAT-SUB-008 | Change subscription plan | Features and limits updated correctly | High |

---

# 7. Security Acceptance Testing

Security tests are mandatory before production approval.

## 7.1 Tenant Isolation

The QA team must verify that:

- Tenant A cannot view Tenant B orders.
- Tenant A cannot access Tenant B payments.
- Tenant A cannot access Tenant B staff.
- Tenant A cannot access Tenant B reports.
- Tenant A cannot access Tenant B uploaded private files.
- Tenant A cannot subscribe to another tenant's realtime channels.
- A branch user cannot access unauthorized branches.
- Public QR tokens cannot expose unrelated tenant data.

## 7.2 Authorization

Test:

- Direct URL access.
- Manipulated resource identifiers.
- Unauthorized API requests.
- Unauthorized exports.
- Unauthorized payment actions.
- Unauthorized refund actions.
- Unauthorized administrative actions.

## 7.3 Input Validation

Test:

- Invalid quantities.
- Negative prices.
- Excessively long text.
- Invalid image uploads.
- Malicious HTML.
- SQL injection attempts.
- Invalid JSON.
- Unexpected fields.
- Oversized requests.

## 7.4 Session and Authentication Security

Test:

- Session expiration.
- Logout invalidation.
- Login throttling.
- Password reset.
- Access after account deactivation.
- Permission changes during active sessions.
- CSRF protection on state-changing browser requests.

## 7.5 Security Acceptance Rule

Any confirmed cross-tenant data exposure, unauthorized financial action, or authentication bypass is an automatic UAT failure until resolved and successfully retested.

---

# 8. Financial Calculation Verification

## 8.1 Calculation Requirements

All monetary calculations must use decimal-safe database and application representations.

Floating-point arithmetic must not be used for authoritative financial totals.

## 8.2 Example Calculation

Test order:

| Item | Quantity | Unit Price | Total |
|---|---:|---:|---:|
| Chicken Rice | 2 | 12,000 | 24,000 |
| Fresh Juice | 2 | 5,000 | 10,000 |
| Water | 1 | 2,000 | 2,000 |
| **Subtotal** | | | **36,000** |

Apply discount of 2,000 TZS:

- Subtotal: 36,000 TZS.
- Discount: 2,000 TZS.
- Total: 34,000 TZS.
- Amount paid: 20,000 TZS.
- Outstanding balance: 14,000 TZS.

Expected:

- Subtotal = 36,000.
- Total = 34,000.
- Amount paid = 20,000.
- Balance = 14,000.

## 8.3 Modifier Calculation

Chicken Burger:

- Base price: 9,000.
- Extra Cheese: 2,000.
- Extra Chicken: 3,000.
- Quantity: 2.

Unit price including modifiers = 14,000.

Total = 28,000 TZS.

The server must independently validate all modifier prices.

## 8.4 Historical Price Verification

After an order is created:

1. Record its item price.
2. Change the menu price.
3. Reopen the historical order.
4. Confirm that the original order price remains unchanged.

This test is critical for financial integrity.

---

# 9. Performance and Reliability Testing

## 9.1 Performance Targets

Initial targets:

| Operation | Target |
|---|---|
| Dashboard load | Under 3 seconds |
| QR menu load | Under 3 seconds |
| POS order submission | Under 3 seconds |
| Kitchen event delivery | Under 2 seconds |
| Ordinary report | Under 5 seconds |
| API ordinary response | Under 2 seconds for typical requests |

These targets must be evaluated using representative test conditions.

## 9.2 Load Testing Scenarios

Simulate:

- 10 concurrent restaurant users.
- 25 concurrent restaurant users.
- 50 concurrent restaurant users.
- 100 concurrent public QR menu users.
- 25 simultaneous order submissions.
- Multiple branches operating concurrently.

These are initial test scenarios, not guaranteed production capacity.

## 9.3 Reliability Scenarios

Test:

- Temporary database connection failure.
- Redis interruption.
- Queue worker restart.
- Reverb disconnection.
- Browser refresh during order submission.
- Mobile network interruption.
- Server restart.
- Expired user session.
- Duplicate API requests.

## 9.4 Recovery Requirements

After service restoration:

- Existing orders must remain available.
- Payment records must remain intact.
- No duplicate financial transaction should be created.
- Queue jobs must be processed safely.
- Kitchen displays must reconcile active orders.
- Users must receive clear feedback.

---

# 10. Pilot Restaurant Selection

## 10.1 Pilot Objectives

The pilot should establish whether TamuTap is suitable for daily restaurant operations.

It should evaluate:

- Ease of use.
- Operational reliability.
- QR menu adoption.
- POS usability.
- Kitchen workflow efficiency.
- Payment recording.
- Reporting accuracy.
- Staff satisfaction.
- Customer feedback.
- Willingness to pay.

## 10.2 Recommended Pilot Participants

Start with five restaurants.

| Pilot | Business Type | Key Validation |
|---|---|---|
| Pilot 01 | Café | QR menu and table ordering |
| Pilot 02 | Medium Restaurant | Full POS and kitchen workflow |
| Pilot 03 | Fast Food | Takeaway and counter orders |
| Pilot 04 | Lounge / Bar | Busy service and multiple order handling |
| Pilot 05 | Hotel Restaurant | Multiple users and branch-style operations |

Restaurants should be selected based on willingness to participate, operational diversity, and availability of staff to provide feedback.

## 10.3 Pilot Eligibility

Each restaurant should:

- Have an accountable owner or manager.
- Agree to participate.
- Have reliable access to a supported device.
- Provide realistic menu data.
- Assign staff for training.
- Agree to report issues.
- Participate in feedback sessions.
- Understand that the system is in a controlled pilot.

---

# 11. Pilot Deployment Plan

## 11.1 Pilot Phases

| Phase | Activities | Duration |
|---|---|---|
| Phase 1 | Internal UAT and fixes | 1 week |
| Phase 2 | Restaurant onboarding | 1 week |
| Phase 3 | Supervised pilot | 2 weeks |
| Phase 4 | Extended live pilot | 2 weeks |
| Phase 5 | Evaluation and release decision | 1 week |

Total indicative pilot period: 7 weeks.

The timeline is a planning estimate and may change based on defects and restaurant readiness.

## 11.2 Phase 1 — Internal UAT

Activities:

- Execute all critical test cases.
- Verify tenant isolation.
- Verify order and payment integrity.
- Verify QR workflows.
- Verify POS.
- Verify kitchen.
- Verify reporting.
- Complete regression testing.

Exit criteria:

- No unresolved critical defects.
- No unresolved high-severity security defects.
- Core business workflows pass.

## 11.3 Phase 2 — Restaurant Onboarding

Activities:

- Register pilot tenants.
- Create branches.
- Upload menus.
- Generate QR codes.
- Create staff accounts.
- Configure POS.
- Configure kitchen devices.
- Train restaurant staff.

Exit criteria:

- Restaurant configuration completed.
- Staff training completed.
- Test order successfully processed.
- Restaurant owner approves readiness.

## 11.4 Phase 3 — Supervised Pilot

The TamuTap team should monitor restaurant operations closely.

Activities:

- Observe real order processing.
- Monitor POS errors.
- Review kitchen delays.
- Verify payments.
- Collect feedback.
- Provide support.
- Record defects.

No critical unresolved issue should be ignored because the system is in a pilot.

## 11.5 Phase 4 — Extended Pilot

Activities:

- Allow regular restaurant usage.
- Reduce direct developer involvement.
- Review system availability.
- Review support tickets.
- Measure performance.
- Review customer satisfaction.
- Verify reports and reconciliation.

## 11.6 Phase 5 — Evaluation

Evaluate:

- Functional acceptance.
- Reliability.
- Performance.
- Usability.
- Security.
- Restaurant satisfaction.
- Support workload.
- Commercial viability.

Produce a formal pilot evaluation report.

---

# 12. Pilot Success Metrics

## 12.1 Product Metrics

| Metric | Proposed Target |
|---|---|
| Successful critical UAT cases | 100% |
| Total UAT cases passed | At least 95% |
| Critical unresolved defects | 0 |
| High unresolved defects | 0, unless formally accepted with mitigation |
| Successful order creation | At least 99% during measured pilot transactions |
| Duplicate order incidents | 0 confirmed incidents |
| Incorrect financial transaction incidents | 0 confirmed incidents |
| Tenant isolation violations | 0 |
| Pilot restaurant onboarding | 100% of selected restaurants |
| Staff training completion | 100% of designated staff |

Targets should be reviewed against actual pilot conditions and measurement methodology.

## 12.2 Business Metrics

Measure:

- Number of orders processed.
- QR menu scans.
- QR-originated orders.
- POS-originated orders.
- Average order processing time.
- Average kitchen preparation time.
- Number of active restaurant users.
- Support requests per tenant.
- Weekly active tenants.
- Subscription conversion.
- Restaurant retention intention.

## 12.3 User Satisfaction

After the pilot, ask participants to rate:

- Ease of use.
- POS speed.
- QR menu experience.
- Kitchen display usefulness.
- Payment workflow.
- Reporting usefulness.
- System reliability.
- Overall satisfaction.

Use a consistent rating scale, such as 1–5.

Also collect open-ended feedback.

---

# 13. Defect Management

## 13.1 Defect Severity

| Severity | Definition | Release Impact |
|---|---|---|
| Critical | Data leakage, payment corruption, system-wide outage | Blocks release |
| High | Core workflow unavailable or serious security defect | Blocks release unless formally resolved |
| Medium | Feature malfunction with workaround | Review before release |
| Low | Minor UI or usability issue | May be deferred |

## 13.2 Defect Lifecycle

```mermaid
stateDiagram-v2
    [*] --> Reported
    Reported --> Triaged
    Triaged --> Assigned
    Assigned --> InProgress
    InProgress --> Fixed
    Fixed --> Retesting
    Retesting --> Verified
    Retesting --> Reopened
    Reopened --> InProgress
    Verified --> Closed
    Closed --> [*]
```

## 13.3 Defect Record

Every defect should contain:

- Defect ID.
- Title.
- Environment.
- Tenant and branch context where relevant.
- Steps to reproduce.
- Expected result.
- Actual result.
- Severity.
- Priority.
- Screenshot or evidence.
- Browser/device.
- Assigned developer.
- Fix version.
- Retest result.

## 13.4 Defect Priority

The team should prioritize:

1. Security defects.
2. Data loss or corruption.
3. Incorrect financial calculations.
4. Duplicate orders or payments.
5. Core POS and ordering failures.
6. Kitchen workflow failures.
7. Reporting discrepancies.
8. Minor UI problems.

---

# 14. Go-Live Readiness

## 14.1 Technical Readiness

- [ ] Production environment configured.
- [ ] HTTPS enabled.
- [ ] Database configured.
- [ ] Redis configured.
- [ ] Queue workers operational.
- [ ] Reverb operational.
- [ ] Backups operational.
- [ ] Backup restoration tested.
- [ ] Monitoring operational.
- [ ] Error reporting operational.
- [ ] Production secrets secured.
- [ ] Deployment procedure verified.
- [ ] Rollback procedure tested.

## 14.2 Security Readiness

- [ ] Tenant isolation verified.
- [ ] RBAC verified.
- [ ] Authentication tested.
- [ ] API authorization tested.
- [ ] Security headers configured.
- [ ] File uploads validated.
- [ ] QR token security tested.
- [ ] Rate limiting enabled.
- [ ] Audit logs operational.
- [ ] Security review completed.
- [ ] Critical vulnerabilities resolved.

## 14.3 Business Readiness

- [ ] Subscription plans configured.
- [ ] Tenant onboarding ready.
- [ ] Restaurant training completed.
- [ ] Support channels available.
- [ ] Incident escalation assigned.
- [ ] Privacy documentation reviewed.
- [ ] Terms and conditions approved.
- [ ] Operational procedures approved.
- [ ] Customer communication prepared.

## 14.4 Product Readiness

- [ ] Public QR menu tested.
- [ ] Customer ordering tested.
- [ ] POS tested.
- [ ] Kitchen tested.
- [ ] Payment recording tested.
- [ ] Refund handling tested.
- [ ] Cashier shifts tested.
- [ ] Receipt printing tested.
- [ ] Reports tested.
- [ ] Subscription restrictions tested.

---

# 15. Production Go-Live Procedure

## 15.1 Pre-Deployment

1. Approve release version.
2. Review unresolved defects.
3. Confirm backup.
4. Confirm rollback plan.
5. Confirm deployment window.
6. Notify affected users where applicable.
7. Freeze unapproved production changes.

## 15.2 Deployment

1. Deploy approved release.
2. Install production dependencies.
3. Apply reviewed database migrations.
4. Clear and rebuild appropriate caches.
5. Restart queue workers safely.
6. Restart or verify Reverb.
7. Verify storage permissions.
8. Verify application health.
9. Verify HTTPS.
10. Execute smoke tests.

## 15.3 Smoke Tests

Immediately after deployment:

- Platform login.
- Restaurant login.
- Tenant selection.
- Branch selection.
- Public QR menu.
- Test order.
- POS order.
- Kitchen ticket.
- Payment recording in approved test conditions.
- Receipt generation.
- Report access.
- Realtime event.
- Background job.

## 15.4 Go-Live Approval

Production launch requires approval from:

- Product Owner.
- Technical Lead.
- QA Lead.
- Operations Representative.

The launch must not proceed when a critical security or financial integrity issue remains unresolved.

---

# 16. Rollback Plan

## 16.1 Rollback Triggers

Rollback should be considered when:

- Production login fails broadly.
- Order creation is unavailable.
- Financial transactions are corrupted.
- Cross-tenant data exposure is detected.
- Database migrations cause serious failures.
- Core services cannot recover within the approved incident window.

## 16.2 Rollback Procedure

1. Declare the deployment incident.
2. Stop additional deployment activity.
3. Assess database and application state.
4. Preserve logs and evidence.
5. Restore the previous application release where safe.
6. Restore database backups only when required and after impact assessment.
7. Verify application health.
8. Verify order and payment integrity.
9. Notify affected stakeholders.
10. Record the incident.

Database rollback must be handled carefully. Reverting application code does not automatically mean database restoration is safe.

Use backward-compatible migrations where practical.

---

# 17. UAT Acceptance Criteria

TamuTap can be accepted for controlled commercial release when:

1. All critical test cases pass.
2. At least 95% of applicable test cases pass.
3. No unresolved critical defects remain.
4. No unresolved high-severity security defects remain.
5. Tenant isolation tests pass.
6. Order calculations are verified.
7. Payment recording and refund workflows pass.
8. POS workflows pass.
9. Kitchen workflows pass.
10. QR ordering passes.
11. Cashier reconciliation passes.
12. Reports produce accurate results.
13. Backup and recovery are verified.
14. Monitoring is operational.
15. Restaurant training is complete.
16. Support procedures are ready.
17. Pilot participants approve the core workflows.
18. The Product Owner approves release.

Any formally accepted exception must have a documented business justification, risk assessment, owner, and mitigation plan.

---

# 18. UAT Sign-Off Template

## 18.1 Test Summary

| Field | Value |
|---|---|
| Project | TamuTap |
| Document | SS-UAT-010 |
| UAT Environment | |
| Release Version | |
| Testing Start Date | |
| Testing End Date | |
| Total Test Cases | |
| Passed | |
| Failed | |
| Blocked | |
| Not Applicable | |
| Critical Defects Open | |
| High Defects Open | |
| Final Result | |

## 18.2 Acceptance Decision

Select one:

- [ ] Accepted.
- [ ] Accepted with documented exceptions.
- [ ] Rejected.
- [ ] Further testing required.

## 18.3 Signatures

| Role | Name | Signature | Date |
|---|---|---|---|
| Product Owner | | | |
| QA Lead | | | |
| Technical Lead | | | |
| Restaurant Owner | | | |
| Operations Manager | | | |

---

# 19. Pilot Restaurant Feedback Form

## Restaurant Information

| Field | Value |
|---|---|
| Restaurant Name | |
| Restaurant Type | |
| Branch | |
| Pilot Start Date | |
| Pilot End Date | |
| Respondent Role | |

## Feedback Questions

Rate each area from 1 to 5.

| Area | Rating |
|---|---|
| Ease of learning | |
| POS usability | |
| QR menu experience | |
| Customer ordering | |
| Kitchen display | |
| Payment recording | |
| Reports | |
| System reliability | |
| Support quality | |
| Overall satisfaction | |

## Open Feedback

1. What worked best?
2. What caused difficulties?
3. Which features saved time?
4. Which workflows need improvement?
5. Did customers understand QR ordering?
6. Would you continue using TamuTap?
7. Would you pay for the service?
8. What price range would be reasonable?
9. What feature is most important next?

---

# 20. Pilot Evaluation Report Structure

After the pilot, produce a report containing:

1. Executive Summary.
2. Pilot Objectives.
3. Participating Restaurants.
4. Pilot Duration.
5. System Version.
6. UAT Results.
7. Functional Defects.
8. Security Findings.
9. Performance Results.
10. Order Processing Statistics.
11. Payment Reconciliation Results.
12. Restaurant Feedback.
13. Support Ticket Analysis.
14. Commercial Feedback.
15. Risks and Limitations.
16. Recommended Improvements.
17. Go-Live Recommendation.
18. Approval.

---

# 21. Final Release Decision

The final decision must use evidence from:

- Internal QA.
- User acceptance tests.
- Security tests.
- Pilot performance.
- Operational readiness.
- Restaurant feedback.
- Defect records.

Possible decisions:

### Decision A — Approved

The system meets the acceptance criteria and may proceed to the approved commercial release.

### Decision B — Conditional Approval

The system may proceed under documented limitations and risk controls, with an approved corrective action plan.

This must not be used to bypass critical security or financial integrity requirements.

### Decision C — Rejected

The system requires additional development, testing, or pilot validation before release.

---

# 22. Conclusion

User acceptance testing is the final opportunity to validate TamuTap from the perspective of the businesses that will depend on it every day.

The system must be more than technically functional. It must be practical for restaurant owners, simple for waiters, reliable for cashiers, useful for kitchen staff, and manageable for platform administrators.

The pilot must demonstrate that:

- Orders are processed accurately.
- Payments are recorded correctly.
- Kitchen staff receive orders reliably.
- Restaurants can manage their menus.
- QR ordering works across supported devices.
- Tenant information remains isolated.
- Reports are trustworthy.
- Restaurant staff can operate the system.
- Support and recovery processes are ready.

Commercial release should only proceed after the team has collected sufficient evidence that TamuTap is reliable, secure, usable, and commercially ready.

---

# 23. Document Approval

| Role | Name | Signature | Date |
|---|---|---|---|
| Prepared By | TamuTap Development Team | | |
| Reviewed By | QA Lead | | |
| Reviewed By | Technical Lead | | |
| Reviewed By | Operations Manager | | |
| Approved By | Product Owner | | |

**Document ID:** SS-UAT-010  
**Document Version:** 1.0  
**Product:** TamuTap  
**Status:** Draft for Implementation
