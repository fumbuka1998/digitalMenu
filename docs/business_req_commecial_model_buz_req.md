
# TamuTap
## Business Requirements, Commercial Model & Product Roadmap

| Document Attribute | Details |
|---|---|
| Document Title | Business Requirements, Commercial Model & Product Roadmap |
| Document ID | SS-BRD-011 |
| Product | TamuTap |
| Version | 1.0 |
| Status | Proposed |
| Date | 18 November 2026 |
| Prepared For | Saola Company Limited |
| Product Category | Restaurant Technology / SaaS |
| Initial Market | Tanzania |
| Primary Currency | Tanzanian Shilling (TZS) |
| Related Documents | SS-SRS-001, SS-SATD-002, SS-DDD-003, SS-API-004, SS-UIUX-005, SS-SEC-006, SS-TST-007, SS-DEP-008, SS-OPS-009, SS-UAT-010 |

---

# 1. Executive Summary

TamuTap is a multi-tenant Software-as-a-Service (SaaS) platform designed to help restaurants, cafés, bars, lounges, fast-food businesses and hotel restaurants digitize their daily operations.

The platform combines:

- Digital QR-code menus.
- Customer self-service ordering.
- Restaurant point-of-sale (POS).
- Table and order management.
- Kitchen Display System (KDS).
- Cashier and payment recording.
- Receipt generation and printing.
- Sales and operational reporting.
- Restaurant branches and staff management.
- Subscription-based SaaS administration.

The initial commercial focus is Tanzania, with Dar es Salaam serving as the first market for customer discovery, pilot deployment and early sales.

TamuTap will initially use a subscription-based revenue model. Additional revenue opportunities include restaurant onboarding, menu digitization, training, customization and optional integrations.

The product will be developed as a modular monolith using Laravel, MySQL, Bootstrap 5, JavaScript, jQuery/AJAX, Redis and Laravel Reverb. This approach provides a practical foundation for launching and maintaining the first commercial version without introducing unnecessary microservice complexity.

## 1.1 Business Vision

To become a trusted restaurant technology platform in Tanzania and eventually East Africa by making restaurant operations more organized, efficient, measurable and accessible.

## 1.2 Business Mission

To provide affordable, practical and easy-to-use digital tools that help hospitality businesses:

1. Serve customers more efficiently.
2. Reduce order communication errors.
3. Improve sales visibility.
4. Manage tables and kitchen workflows.
5. Understand business performance.
6. Deliver modern customer experiences without expensive infrastructure.

## 1.3 Strategic Positioning

TamuTap should be positioned as a restaurant operations platform, not merely a QR menu generator.

Its competitive value comes from connecting the customer-facing digital menu with the restaurant's internal operational workflow.

A customer placing an order through a QR menu should create an actionable order inside the restaurant system. The order should then be visible to authorized staff, the kitchen and management according to the workflow configured by the restaurant.

---

# 2. Business Background and Opportunity

## 2.1 Business Problem

Many restaurants operate using a combination of handwritten orders, printed menus, verbal communication, calculators, spreadsheets and disconnected payment records.

These methods can create operational difficulties.

| Business Problem | Potential Consequence |
|---|---|
| Manual order taking | Incorrect orders and communication delays |
| Printed menus | Reprinting costs when prices or items change |
| Poor order visibility | Staff struggle to track preparation progress |
| Disconnected kitchen communication | Delayed or forgotten orders |
| Manual sales calculations | Reporting errors |
| Limited sales reporting | Management cannot easily evaluate performance |
| Poor cashier accountability | Difficulties reconciling payments and shifts |
| Multiple branches using different processes | Inconsistent operations |
| No digital customer menu | Less convenient customer experience |
| Limited operational records | Difficulties investigating disputes |

These problems are business hypotheses that must be validated through interviews and observation. Not every restaurant experiences all of them.

## 2.2 Proposed Business Solution

TamuTap will provide one connected platform for restaurant operations.

The intended workflow is:

1. Restaurant management configures its restaurant profile, branches, menu and tables.
2. The system generates QR codes for configured tables or restaurant locations.
3. Customers scan a QR code and view the digital menu.
4. Customers select products, quantities and available modifiers.
5. The customer submits an order.
6. The restaurant receives the order in its operational interface.
7. Authorized staff confirm and process the order.
8. Kitchen staff receive the relevant preparation items.
9. Staff update preparation progress.
10. The order is served or collected.
11. Payments are recorded and reconciled.
12. Management reviews sales and operational reports.

The exact ordering and payment workflow must remain configurable because restaurants have different operating procedures.

## 2.3 Business Opportunity

TamuTap will investigate demand among:

- Independent restaurants.
- Small and medium-sized cafés.
- Fast-food outlets.
- Bars and lounges.
- Hotel restaurants.
- Restaurant groups with multiple branches.

The opportunity is not based on an assumed market-size figure. Market size, willingness to pay and competitor penetration must be established through primary research.

## 2.4 Initial Geographic Strategy

**Phase 1:** Dar es Salaam.

**Phase 2:** Other Tanzanian urban markets, subject to pilot results and support capacity.

**Phase 3:** Regional expansion into selected East African markets after localization, payment and regulatory requirements are assessed.

---

# 3. Business Objectives

## 3.1 Primary Objectives

| ID | Objective | Measurement |
|---|---|---|
| BO-001 | Launch a commercially usable restaurant SaaS platform | Production release completed |
| BO-002 | Acquire initial restaurant customers | Number of activated tenants |
| BO-003 | Generate recurring revenue | Monthly Recurring Revenue (MRR) |
| BO-004 | Reduce manual order handling | Customer and restaurant workflow feedback |
| BO-005 | Improve order visibility | Order tracking and kitchen workflow usage |
| BO-006 | Support multiple restaurant branches | Active branches using the platform |
| BO-007 | Maintain tenant data isolation | Zero confirmed cross-tenant data exposure |
| BO-008 | Establish sustainable customer support | Support response and resolution measurements |
| BO-009 | Improve customer retention | Monthly and annual retention |
| BO-010 | Build a scalable product foundation | Successful load, security and reliability tests |

## 3.2 Initial Business Targets

The following are planning targets, not guaranteed outcomes.

| Metric | Initial Target |
|---|---:|
| Pilot restaurants | 5 |
| Pilot duration | Approximately 7 weeks |
| Pilot restaurants converting to paid accounts | At least 3 |
| Critical UAT cases passed | 100% |
| Critical production defects at launch | 0 |
| Confirmed tenant isolation failures | 0 |
| Duplicate financial transactions caused by system defects | 0 |
| Initial paying customers after launch | 5–10 |
| Initial commercial review period | 90 days |

Targets should be revised using actual pilot findings.

---

# 4. Target Customers and Market Segmentation

## 4.1 Primary Customer Segments

### Segment A: Small Cafés

Typical characteristics:

- Limited staff.
- Small menus.
- Relatively simple table service.
- Owner or manager directly supervises daily operations.
- May have limited IT experience.

Needs:

- Digital menus.
- Simple QR ordering.
- Basic POS.
- Daily sales reports.
- Easy menu updates.

Recommended initial package: Starter.

### Segment B: Medium-Sized Restaurants

Typical characteristics:

- Multiple waiters and cashiers.
- Several tables.
- More menu categories.
- Dedicated kitchen staff.
- Higher order volume than a small café.

Needs:

- QR ordering.
- Table management.
- POS.
- Kitchen Display System.
- Staff permissions.
- Cashier shifts.
- Sales reporting.

Recommended initial package: Growth.

### Segment C: Fast-Food Businesses

Typical characteristics:

- High order turnover.
- Takeaway and counter orders.
- Repeated menu items.
- Pressure to process orders quickly.

Needs:

- Fast POS workflow.
- Kitchen order tracking.
- Takeaway order management.
- Receipt printing.
- Sales summaries.

Recommended initial package: Growth or Business.

### Segment D: Bars and Lounges

Typical characteristics:

- Table-based service.
- Food and beverage menus.
- Multiple staff roles.
- Different ordering and serving workflows.

Needs:

- Table management.
- QR menus.
- Order updates.
- Kitchen and bar preparation workflows.
- Cashier management.
- Sales reports.

Recommended initial package: Growth or Business.

### Segment E: Hotel Restaurants

Typical characteristics:

- Restaurant operations connected to a broader hospitality business.
- Potentially multiple service areas.
- More complex staff permissions.
- Possible room-service requirements.

Needs:

- Multiple branches or service locations.
- Role-based permissions.
- Detailed reports.
- Operational controls.
- Potential future hotel/PMS integration.

Recommended package: Business or Enterprise, depending on validated requirements.

### Segment F: Restaurant Groups

Typical characteristics:

- Multiple outlets.
- Central management.
- Different branch managers.
- Consolidated reporting requirements.

Needs:

- Multi-branch management.
- Central menu controls.
- Branch-specific pricing and availability.
- Consolidated reporting.
- Centralized user administration.

Recommended package: Business or Enterprise.

## 4.2 Customer Personas

| Persona | Responsibility | Main Concern | TamuTap Value |
|---|---|---|---|
| Restaurant Owner | Business ownership | Sales, costs and visibility | Business reports and centralized management |
| Restaurant Manager | Daily operations | Staff and order coordination | Operational dashboard |
| Cashier | Payment processing | Accurate transactions | POS and cashier shift management |
| Waiter | Customer service | Fast and accurate ordering | Table and order management |
| Kitchen Staff | Food preparation | Clear incoming orders | Kitchen Display System |
| Accountant | Financial review | Reliable records | Payment and sales reports |
| SaaS Administrator | Platform operations | Tenants and subscriptions | Platform administration |

## 4.3 Customer Selection Criteria

Early customers should be selected based on:

- Willingness to participate in product testing.
- A clearly identifiable operational problem.
- A manager or owner willing to support implementation.
- Access to staff who will use the system.
- Reliable internet access for the initial pilot.
- Willingness to provide feedback.
- Ability to pay for the service if the pilot succeeds.

Do not select pilot restaurants based only on their size or popularity.

---

# 5. Stakeholder Requirements

| Stakeholder | Business Requirement |
|---|---|
| TamuTap Management | Revenue, growth, customer retention and operational control |
| Platform Administrator | Manage tenants, plans, subscriptions and platform settings |
| Restaurant Owner | Manage restaurant operations and view business performance |
| Restaurant Manager | Manage daily operations and staff |
| Cashier | Process orders and record payments |
| Waiter | Create and manage customer orders |
| Kitchen Staff | View and update preparation tasks |
| Customers | View menus and submit orders conveniently |
| Accountant | Access authorized financial reports |
| Support Personnel | Resolve customer issues without violating tenant privacy |
| Payment Providers | Securely exchange payment information where integrations are enabled |

## 5.1 Stakeholder Access Principles

1. Restaurant customers must not access internal restaurant administration.
2. Restaurant staff must only access authorized functions.
3. Tenant users must not access another tenant's records.
4. Branch-level restrictions must be enforced where configured.
5. Platform support access must be controlled and auditable.
6. Financial information must be restricted according to assigned permissions.

---

# 6. Product Scope and Business Priorities

## 6.1 MVP Scope

The Minimum Viable Product must provide a complete usable restaurant workflow.

| Module | MVP Requirement | Priority |
|---|---|---|
| SaaS Administration | Manage tenants and subscriptions | Must Have |
| Tenant Management | Restaurant registration and configuration | Must Have |
| Branch Management | Create and manage branches | Must Have |
| Staff Management | Users, roles and permissions | Must Have |
| Menu Categories | Create and organize categories | Must Have |
| Menu Items | Create, edit, activate and deactivate items | Must Have |
| Modifiers | Configure sizes, extras and options | Must Have |
| Table Management | Configure tables and service locations | Must Have |
| QR Code Management | Generate and revoke QR codes | Must Have |
| Public QR Menu | Mobile-friendly customer menu | Must Have |
| Customer Ordering | Cart and order submission | Must Have |
| POS | Dine-in, takeaway and counter orders | Must Have |
| Order Management | Track order lifecycle | Must Have |
| Kitchen Display | Display and update preparation items | Must Have |
| Payment Recording | Cash, manual mobile money and bank payment records | Must Have |
| Receipt Printing | Operational 80mm receipt support | Must Have |
| Sales Reports | Basic sales and payment summaries | Must Have |
| Cashier Shifts | Open, close and reconcile shifts | Should Have |
| Audit Logging | Record important actions | Must Have |
| Subscription Controls | Enforce plan limits and account status | Must Have |
| Notifications | Operational order notifications | Should Have |

The MVP must not be released with incomplete tenant isolation, order integrity or financial transaction handling.

## 6.2 Post-MVP Scope

The following features should be introduced after the core platform is stable.

| Feature | Business Value | Priority |
|---|---|---|
| Inventory Management | Track stock and consumption | High |
| Supplier Management | Organize supplier records | High |
| Purchase Orders | Control purchasing | High |
| Recipe and Ingredient Management | Calculate ingredient usage | High |
| Advanced Analytics | Improve management decisions | Medium |
| Customer Loyalty | Encourage repeat visits | Medium |
| Reservations | Manage table bookings | Medium |
| Delivery Management | Support delivery operations | Medium |
| WhatsApp Notifications | Improve customer communication | Medium |
| Customer Feedback | Collect service feedback | Medium |
| Mobile Application | Improve staff and customer access | Medium |
| Multi-location Analytics | Consolidated reporting | High |
| Automated Mobile Money Integration | Reduce manual payment recording | High |
| Accounting Integrations | Improve financial workflows | Medium |
| AI Business Insights | Provide analytical assistance | Medium |

## 6.3 Explicitly Excluded from Initial MVP

Unless approved through a formal change request, the following are excluded:

- Full hotel property management system.
- Full accounting software.
- Payroll processing.
- Advanced supply-chain management.
- Automated tax or fiscal device integration.
- Native Android and iOS applications.
- Complex franchise management.
- AI-based demand forecasting.
- Automated delivery fleet management.

## 6.4 Fiscal Receipt Boundary

TamuTap operational receipts must not be represented as official TRA fiscal receipts.

Any future Electronic Fiscal Device (EFD), Virtual Fiscal Device (VFD) or other TRA-related integration must be treated as a separate business and technical workstream.

Before offering such functionality, Saola Company Limited must verify:

- Applicable TRA requirements.
- Approved integration mechanisms.
- Provider or certification requirements.
- Commercial costs.
- Security and audit obligations.
- Legal responsibilities.

---

# 7. Competitive Positioning and Differentiation

## 7.1 Competitive Categories

TamuTap may compete with or be compared against:

1. Traditional paper-based restaurant operations.
2. Standalone QR menu services.
3. POS applications.
4. Restaurant management platforms.
5. Custom-built restaurant systems.
6. International restaurant SaaS platforms.
7. Locally developed hospitality software.

This is a category-level landscape, not a verified ranking of named competitors.

## 7.2 Proposed Differentiators

### A. Connected Restaurant Workflow

The QR menu, ordering, POS and kitchen should operate as connected modules rather than disconnected tools.

### B. Tanzania-First Commercialization

The product should consider:

- TZS as the default currency.
- English and Kiswahili interfaces.
- Tanzanian restaurant workflows.
- Local customer support.
- Manual mobile money payment recording.
- Future local payment integrations.
- Local hosting and connectivity considerations.

### C. Affordable Entry Point

A small restaurant should be able to start with essential features and upgrade when operational needs increase.

### D. Multi-Branch Readiness

Restaurant groups should be able to manage multiple branches without creating separate unrelated accounts.

### E. Practical Implementation

TamuTap should prioritize usability and reliable daily workflows rather than overwhelming small businesses with unnecessary features.

## 7.3 Competitor Research Requirements

Before finalizing pricing and positioning, conduct a structured competitor review.

| Research Area | Information to Collect |
|---|---|
| Product | Core capabilities |
| QR Ordering | Customer ordering process |
| POS | Sales and cashier functions |
| Kitchen | Preparation workflow |
| Pricing | Subscription and setup costs |
| Payment | Supported payment methods |
| Branches | Multi-branch capability |
| Reporting | Available analytics |
| Language | English and Kiswahili support |
| Support | Local availability and response |
| Integrations | Payment, accounting and delivery |
| Limitations | Missing or difficult workflows |

Do not claim that TamuTap is cheaper, faster or more feature-rich than a competitor without current evidence.

---

# 8. Commercial Business Model

## 8.1 Primary Revenue Model

TamuTap will primarily use recurring SaaS subscriptions.

Restaurants pay monthly or annually for access to platform features according to their selected plan.

## 8.2 Additional Revenue Streams

| Revenue Stream | Description |
|---|---|
| Monthly Subscription | Recurring access fee |
| Annual Subscription | Prepaid annual access |
| Setup Fee | Initial restaurant configuration |
| Menu Digitization | Entering menu items, descriptions and prices |
| Staff Training | Training restaurant personnel |
| Customization | Approved tenant-specific work |
| Additional Branches | Paid branch capacity where applicable |
| Premium Support | Enhanced support package |
| Integration Services | Approved external system integrations |
| Enterprise Agreements | Negotiated commercial contracts |

## 8.3 Revenue Principles

1. Subscription revenue should become the main predictable income source.
2. Setup and training fees should cover genuine implementation effort.
3. Custom development must not silently become part of a standard subscription.
4. Every plan must clearly define included features and limits.
5. Pricing changes must be communicated to affected customers.
6. Existing customer subscription terms must be respected.
7. Annual discounts must be financially sustainable.

---

# 9. Proposed Subscription Plans and Pricing

## 9.1 Pricing Strategy

The following prices are initial hypotheses for customer validation.

They are not confirmed market prices.

| Plan | Proposed Monthly Price | Target Customer |
|---|---:|---|
| Free | TSh 0 | Very small businesses testing the product |
| Starter | TSh 15,000 | Small cafés and simple restaurants |
| Growth | TSh 35,000 | Medium restaurants |
| Business | TSh 65,000 | Larger restaurants and multi-workflow businesses |
| Enterprise | From TSh 120,000 | Restaurant groups and advanced requirements |

All prices should be reviewed after interviews and pilot feedback.

## 9.2 Proposed Feature Matrix

| Feature | Free | Starter | Growth | Business | Enterprise |
|---|---:|---:|---:|---:|---:|
| Digital Menu | Yes | Yes | Yes | Yes | Yes |
| QR Codes | Limited | Yes | Yes | Yes | Yes |
| Menu Items | 10 | 30 | 100 | 300 | Negotiated |
| Branches | 1 | 1 | 1 | 3 | Negotiated |
| Staff Accounts | 2 | 3 | 8 | 20 | Negotiated |
| Customer QR Ordering | Limited | Yes | Yes | Yes | Yes |
| POS | Limited | Basic | Full | Full | Full |
| Kitchen Display | No | Basic | Yes | Yes | Yes |
| Table Management | Limited | Yes | Yes | Yes | Yes |
| Cashier Shifts | No | Basic | Yes | Yes | Yes |
| Basic Reports | Yes | Yes | Yes | Yes | Yes |
| Advanced Reports | No | No | Limited | Yes | Yes |
| Audit Logs | Limited | Basic | Yes | Yes | Yes |
| Priority Support | No | No | No | Limited | Yes |
| Custom Integrations | No | No | No | Optional | Negotiated |

**Important:** The limits above are proposed commercial packaging, not fixed technical constraints. They must be configurable through the subscription and feature-entitlement system.

## 9.3 Free Plan Strategy

The Free plan should encourage adoption without making paid plans unnecessary.

Possible restrictions:

- One branch.
- Limited menu items.
- Limited staff accounts.
- Basic reports.
- No advanced analytics.
- No premium support.
- Optional visible TamuTap branding.

The Free plan must not compromise tenant security or system reliability.

## 9.4 Annual Billing

Proposed annual billing approach:

- Charge for 10 or 11 months while providing 12 months of access, subject to margin validation.
- Offer annual invoices and clear renewal dates.
- Notify customers before renewal.
- Define cancellation and refund conditions in the commercial agreement.

Do not implement automatic annual renewal without an approved customer authorization and clear billing terms.

## 9.5 Setup and Onboarding Fees

Possible one-time services:

| Service | Proposed Pricing Approach |
|---|---|
| Basic Account Setup | Free or included in selected plans |
| Menu Digitization | Quoted based on number of items |
| QR Printing | Charged according to printing and delivery costs |
| On-site Training | Charged according to location and duration |
| Data Migration | Quoted after assessment |
| Custom Integration | Separate statement of work |

Prices should be established after measuring the actual staff time and delivery costs.

---

# 10. Subscription Lifecycle and Billing Requirements

## 10.1 Subscription Lifecycle

A tenant subscription should support:

1. Trial.
2. Active.
3. Past Due.
4. Grace Period.
5. Suspended.
6. Cancelled.
7. Expired.

The subscription lifecycle must be controlled by the platform, not manually inferred from payment records.

## 10.2 Proposed Trial Policy

Initial proposal:

- 14-day trial.
- Access to selected Growth features.
- No payment card requirement for initial local onboarding.
- Trial expiration reminders.
- Clear conversion process to a paid plan.

Trial duration and features should be tested with pilot customers.

## 10.3 Payment and Renewal

The system must support:

- Monthly subscription billing.
- Annual subscription billing.
- Manual payment confirmation during initial operations.
- Payment reference recording.
- Invoice generation.
- Payment history.
- Subscription renewal.
- Payment failure handling.
- Grace-period handling.
- Upgrade and downgrade workflows.

Future automatic payment integrations must use verified provider APIs and appropriate payment reconciliation.

## 10.4 Proposed Grace Period

Initial proposal: 7 days after a subscription payment becomes overdue.

During the grace period:

- Existing authorized staff may continue using core operational features.
- Restaurant owners receive reminders.
- Subscription status remains visible.
- New paid-plan upgrades may be restricted if payment is outstanding.

After the grace period, suspension rules should be applied.

## 10.5 Suspension Principles

Suspension must not mean deleting customer data.

When a subscription is suspended:

- Tenant data remains preserved.
- Restaurant access is restricted according to policy.
- The owner can view billing information and resolve payment issues.
- Platform administrators can restore access after payment verification.
- Audit logs retain subscription changes.

## 10.6 Upgrade and Downgrade Rules

When upgrading:

- Apply the new plan after successful payment or approved billing action.
- Update entitlements.
- Preserve existing records.

When downgrading:

- Check whether current usage exceeds the destination plan's limits.
- Explain any restrictions before applying the downgrade.
- Do not silently delete branches, users, menu items or historical transactions.
- Define when the downgrade becomes effective.

## 10.7 Refund and Cancellation Policy

A commercial refund policy must be approved before public launch.

It should define:

- Refund eligibility.
- Proration rules, if applicable.
- Duplicate payments.
- Failed service periods.
- Customer cancellation.
- Provider payment fees.
- Dispute handling.
- Data retention after cancellation.

---

# 11. Customer Acquisition Strategy

## 11.1 Initial Sales Approach

The first customers should be acquired through direct engagement rather than relying entirely on digital advertising.

Recommended initial channels:

1. Direct restaurant visits.
2. Referrals from restaurant owners.
3. Demonstrations to managers.
4. Hospitality and restaurant business networks.
5. Partnerships with local IT consultants.
6. Digital marketing.
7. Social media demonstrations.
8. Restaurant-focused events.

## 11.2 Direct Sales Process

| Stage | Activity | Expected Output |
|---|---|---|
| 1. Prospecting | Identify suitable restaurants | Prospect list |
| 2. Initial Contact | Introduce TamuTap | Meeting opportunity |
| 3. Discovery | Understand restaurant workflow | Requirements notes |
| 4. Demonstration | Show QR menu, POS and kitchen workflow | Product evaluation |
| 5. Proposal | Present plan and onboarding | Commercial proposal |
| 6. Agreement | Confirm pricing and responsibilities | Signed agreement |
| 7. Onboarding | Configure restaurant | Active tenant |
| 8. Training | Train staff | Trained users |
| 9. Follow-up | Review usage and issues | Improvement actions |
| 10. Renewal | Review value and subscription | Retained customer |

## 11.3 Sales Demonstration

A standard demonstration should show one complete restaurant workflow.

Suggested demonstration:

1. Create a restaurant.
2. Create a branch.
3. Add menu categories.
4. Add menu items and prices.
5. Configure a table.
6. Generate a QR code.
7. Scan the QR code using a phone.
8. Add products to the cart.
9. Submit a customer order.
10. Show the order in the restaurant dashboard.
11. Show the kitchen ticket.
12. Update preparation status.
13. Record payment.
14. Print an operational receipt.
15. Show the sales report.

The demonstration should use realistic sample restaurant data.

## 11.4 Referral Programme

Possible future referral model:

- Existing customer refers another restaurant.
- Referred restaurant completes onboarding and pays.
- Referring customer receives an approved subscription credit or service benefit.

Referral rewards must be accounted for as a marketing cost.

---

# 12. Customer Onboarding and Retention

## 12.1 Onboarding Objectives

A restaurant should be able to move from registration to operational use with minimal technical assistance.

## 12.2 Onboarding Workflow

| Step | Activity | Responsible Party |
|---|---|---|
| 1 | Confirm restaurant information | TamuTap/Owner |
| 2 | Create tenant account | Platform Administrator |
| 3 | Configure branch | Owner/Manager |
| 4 | Configure tables and service areas | Manager |
| 5 | Add menu categories and items | Owner/Manager |
| 6 | Configure modifiers | Manager |
| 7 | Generate QR codes | Manager/TamuTap |
| 8 | Create staff accounts | Owner/Manager |
| 9 | Configure cashier and kitchen workflow | Manager |
| 10 | Test sample orders | TamuTap/Restaurant |
| 11 | Train employees | TamuTap |
| 12 | Confirm go-live readiness | Owner/Manager |

## 12.3 Onboarding Deliverables

Each onboarded restaurant should receive:

- Restaurant administrator account.
- Configured restaurant profile.
- Configured branch.
- Digital menu.
- QR codes.
- Staff accounts.
- Initial operational training.
- User guide.
- Support contact details.
- Subscription information.

## 12.4 Retention Strategy

Customer retention should be based on measurable business value.

Recommended activities:

- Monthly usage review.
- Regular customer feedback.
- Training for new employees.
- Fast support for operational problems.
- Product improvement based on real usage.
- Transparent subscription billing.
- Regular backup and reliability reviews.
- Customer communication before major changes.

## 12.5 Customer Health Indicators

| Indicator | Possible Warning |
|---|---|
| No login for 14 days | Low engagement |
| No orders processed | Product not operational |
| Repeated failed orders | Workflow or technical problem |
| Repeated support requests | Usability or reliability problem |
| Subscription overdue | Churn risk |
| QR menu not updated | Low adoption |
| Kitchen module unused | Incomplete implementation |

These indicators should help support teams identify customers who need assistance. They should not automatically trigger account suspension.

---

# 13. Marketing Strategy and Brand Positioning

## 13.1 Core Message

**TamuTap — Smarter Restaurant Operations.**

Alternative message:

**From QR Menu to Kitchen. One Connected Restaurant Platform.**

## 13.2 Marketing Themes

### Theme A: Modern Customer Experience

Show customers scanning a QR code, browsing a digital menu and placing orders.

### Theme B: Better Restaurant Operations

Demonstrate how orders move from customer to staff to kitchen.

### Theme C: Business Visibility

Show owners how they can understand sales and operational activity.

### Theme D: Local Business Enablement

Communicate that TamuTap is designed with Tanzanian restaurant workflows and business realities in mind.

## 13.3 Recommended Marketing Assets

- Product website.
- Product demonstration video.
- QR menu demonstration.
- Restaurant onboarding brochure.
- Pricing page.
- Frequently Asked Questions.
- Customer testimonials.
- Case studies.
- Social media content.
- Sales presentation.
- Product screenshots.

## 13.4 Website Requirements

The marketing website should include:

1. Home page.
2. Features.
3. How it works.
4. Pricing.
5. Industries served.
6. Demo request.
7. Contact information.
8. FAQs.
9. Privacy policy.
10. Terms of service.

The marketing website and restaurant application should have separate security and deployment considerations where appropriate.

---

# 14. Cost Structure and Operating Assumptions

## 14.1 Cost Categories

| Cost Category | Examples |
|---|---|
| Infrastructure | VPS, storage, backups |
| Domain and DNS | Domain renewal and DNS services |
| Development | Developer time and software maintenance |
| Monitoring | Availability and error monitoring |
| Messaging | SMS, email and WhatsApp services |
| Payment Processing | Provider transaction charges |
| Support | Customer support and training |
| Marketing | Advertising, demonstrations and sales |
| Administration | Business operations and compliance |
| Security | Testing, monitoring and incident response |
| Printing | QR labels and onboarding materials |

## 14.2 Initial Infrastructure Planning

An initial pilot may use a VPS with approximately:

- 2–4 vCPU.
- 4–8 GB RAM.
- 80–160 GB SSD.

These are preliminary sizing assumptions, not capacity guarantees.

Actual infrastructure requirements must be established through load testing and production monitoring.

## 14.3 Cost Control Principles

1. Begin with a modular monolith.
2. Avoid unnecessary microservices.
3. Monitor database growth.
4. Use queues for appropriate background work.
5. Optimize image storage and delivery.
6. Maintain tested backups.
7. Monitor Redis and worker usage.
8. Review infrastructure costs monthly.
9. Avoid adding paid third-party services before validating their business value.

## 14.4 Provider Fees

SMS, WhatsApp, payment gateway, mobile money and other provider charges must be confirmed using current commercial quotations and official documentation.

Do not assume that a provider's advertised fee is the final cost. Consider:

- Transaction charges.
- Monthly charges.
- Setup fees.
- Taxes.
- Settlement costs.
- Minimum transaction amounts.
- Refund charges.
- Integration and maintenance costs.

---

# 15. Financial Model and Unit Economics

## 15.1 Financial Modelling Principles

The financial model must distinguish:

- Revenue.
- Direct service costs.
- Operating expenses.
- Taxes.
- Cash flow.
- Customer acquisition costs.
- One-time implementation revenue.
- Recurring subscription revenue.

A large number of registered restaurants does not necessarily mean the business is profitable.

## 15.2 Monthly Recurring Revenue

MRR is the recurring subscription revenue expected in a month.

Formula:

MRR = Sum of active monthly subscription values

Example:

| Plan | Customers | Monthly Price | MRR |
|---|---:|---:|---:|
| Starter | 10 | TSh 15,000 | TSh 150,000 |
| Growth | 10 | TSh 35,000 | TSh 350,000 |
| Business | 5 | TSh 65,000 | TSh 325,000 |
| Enterprise | 1 | TSh 120,000 | TSh 120,000 |
| **Total** | **26** | | **TSh 945,000** |

This is an illustrative scenario, not a sales forecast.

## 15.3 Annual Recurring Revenue

ARR = MRR × 12

Using the illustrative MRR above:

ARR = TSh 945,000 × 12

ARR = TSh 11,340,000

This assumes the monthly recurring revenue remains stable for the full year. Actual ARR must account for churn, upgrades, downgrades and billing changes.

## 15.4 Average Revenue Per Account

ARPA = Total recurring revenue / Number of paying accounts

For the illustrative scenario:

ARPA = TSh 945,000 / 26

ARPA ≈ TSh 36,346 per month

## 15.5 Gross Margin

Gross Margin = (Revenue - Direct Cost of Service) / Revenue × 100

Direct costs may include:

- Hosting allocated to customer service.
- Messaging charges.
- Payment processing costs absorbed by TamuTap.
- Direct support and service delivery costs, depending on the accounting policy.

## 15.6 Customer Acquisition Cost

CAC = Sales and Marketing Acquisition Cost / Number of New Paying Customers

Example:

If TSh 300,000 is spent acquiring 10 paying customers:

CAC = TSh 30,000 per customer.

This is an illustration only.

## 15.7 Customer Lifetime Value

A simplified LTV estimate can be calculated using:

LTV = Average Monthly Revenue per Customer × Gross Margin × Average Customer Lifetime in Months

The estimate should only be used when sufficient retention data exists.

Avoid using an assumed lifetime to justify excessive marketing expenditure.

## 15.8 Break-Even Analysis

Break-even customer count can be estimated using:

Break-even Customers = Monthly Fixed Costs / Average Monthly Contribution per Customer

Where:

Average Monthly Contribution per Customer = Average Monthly Revenue per Customer - Variable Monthly Cost per Customer

Example:

Assume:

- Monthly fixed operating costs: TSh 600,000.
- Average subscription revenue per customer: TSh 35,000.
- Variable monthly service cost per customer: TSh 5,000.

Contribution per customer:

TSh 35,000 - TSh 5,000 = TSh 30,000.

Break-even customers:

TSh 600,000 / TSh 30,000 = 20 customers.

This example excludes taxes, financing costs, one-time costs and other possible expenses. Replace every assumption with actual company figures.

## 15.9 Illustrative Revenue Scenarios

| Scenario | Paying Customers | Assumed Average Monthly Revenue | Monthly Revenue |
|---|---:|---:|---:|
| Early | 10 | TSh 25,000 | TSh 250,000 |
| Developing | 30 | TSh 35,000 | TSh 1,050,000 |
| Growing | 75 | TSh 40,000 | TSh 3,000,000 |
| Established | 150 | TSh 45,000 | TSh 6,750,000 |

These scenarios demonstrate the relationship between customers and revenue. They are not predictions or commitments.

## 15.10 Financial Reporting Requirements

Management should review monthly:

- MRR.
- ARR.
- New subscriptions.
- Renewals.
- Churn.
- Upgrades.
- Downgrades.
- Outstanding payments.
- Refunds.
- Direct operating costs.
- Marketing costs.
- Gross margin.
- Net operating result.
- Cash flow.

---

# 16. Go-To-Market Strategy

## 16.1 Market Entry Strategy

The first launch should focus on a small number of restaurants in Dar es Salaam.

The objective is to validate the product, pricing, onboarding and support model before scaling.

## 16.2 Stage 1: Preparation

Activities:

- Complete MVP development.
- Complete security and UAT testing.
- Prepare the marketing website.
- Prepare demonstration data.
- Prepare sales materials.
- Finalize terms and privacy documentation.
- Prepare customer support procedures.
- Prepare onboarding checklist.

Exit criteria:

- Critical UAT cases passed.
- No unresolved critical defects.
- Production backup and recovery procedures verified.
- Tenant isolation tests passed.
- Pilot agreement prepared.

## 16.3 Stage 2: Pilot

Select approximately five restaurants:

1. One café.
2. One medium-sized restaurant.
3. One fast-food business.
4. One bar or lounge.
5. One hotel restaurant, if its operational requirements fit the MVP.

The pilot should test different workflows rather than only similar businesses.

## 16.4 Stage 3: Commercial Launch

After successful pilot completion:

- Finalize subscription plans.
- Confirm onboarding fees.
- Publish pricing.
- Start direct sales.
- Convert pilot customers where appropriate.
- Publish approved customer testimonials.
- Begin structured customer acquisition.

## 16.5 Stage 4: Growth

Activities:

- Expand prospecting.
- Develop referral programmes.
- Build local partnerships.
- Improve onboarding efficiency.
- Add validated product features.
- Expand into other Tanzanian cities when support capacity allows.

---

# 17. Ninety-Day Business Launch Plan

The following plan assumes the MVP is sufficiently developed to enter final preparation. If development is incomplete, the schedule must be adjusted.

| Period | Focus | Activities | Deliverables |
|---|---|---|---|
| Days 1–15 | Business Preparation | Finalize positioning, interview restaurants, validate pricing assumptions | Interview findings and commercial draft |
| Days 16–30 | Pilot Recruitment | Recruit pilot restaurants, prepare agreements and onboarding | Pilot customer list |
| Days 31–45 | Pilot Deployment | Configure restaurants, train staff, observe real workflows | Active pilot tenants |
| Days 46–60 | Evaluation | Review usage, issues, customer feedback and reliability | Pilot evaluation report |
| Days 61–75 | Commercial Readiness | Refine pricing, onboarding and support | Final launch package |
| Days 76–90 | Initial Sales | Begin structured commercial sales and customer acquisition | First commercial cohort |

## 17.1 Weekly Management Review

Management should review:

- Product readiness.
- Customer feedback.
- Active pilot restaurants.
- Operational incidents.
- Sales opportunities.
- Revenue.
- Costs.
- Outstanding decisions.
- Risks and mitigation progress.

## 17.2 Launch Decision

Do not proceed to broad commercial launch if:

- Critical security defects remain.
- Tenant isolation is not proven.
- Financial records can be corrupted.
- Orders are regularly lost or duplicated.
- Backups cannot be restored.
- Support procedures are unavailable.
- Customer terms and privacy information are incomplete.

---

# 18. Product Roadmap

## 18.1 Roadmap Principles

1. Deliver a complete operational workflow before adding advanced features.
2. Prioritize customer problems over attractive but unvalidated features.
3. Protect tenant isolation and financial integrity.
4. Build reusable modules.
5. Use pilot feedback to determine priorities.
6. Avoid promising release dates before technical assessment.
7. Separate committed releases from exploratory ideas.

## 18.2 Proposed Roadmap

| Phase | Indicative Period | Product Focus |
|---|---|---|
| Phase 0 | Foundation | Architecture, tenancy, authentication, database and security |
| Phase 1 | MVP | Menu, QR, ordering, POS, kitchen, payments and receipts |
| Phase 2 | Pilot | UAT, reliability, onboarding and reporting improvements |
| Phase 3 | Commercial Release | Subscription management, billing, support and sales readiness |
| Phase 4 | Operational Expansion | Inventory, suppliers, purchasing and recipes |
| Phase 5 | Customer Engagement | Loyalty, reservations, feedback and delivery workflows |
| Phase 6 | Integrations | Payment automation, WhatsApp and accounting integrations |
| Phase 7 | Advanced Platform | Mobile applications, AI analytics and enterprise capabilities |

The periods are indicative. Actual release dates should be approved through sprint planning.

## 18.3 Phase 0 — Foundation

Deliverables:

- Laravel application foundation.
- Multi-tenant architecture.
- Tenant isolation.
- Authentication.
- RBAC.
- Branch management.
- Audit logging.
- Database migrations.
- CI and test environment.
- Deployment baseline.

Exit criteria:

- Tenant isolation tests pass.
- Core authentication and authorization work.
- Database integrity is verified.
- Deployment and rollback procedures are documented.

## 18.4 Phase 1 — MVP

Deliverables:

- Restaurant profile.
- Menu categories and items.
- Modifiers.
- Tables and QR codes.
- Public QR menu.
- Customer ordering.
- POS.
- Order lifecycle.
- Kitchen display.
- Payment recording.
- Receipt printing.
- Basic reports.
- Subscription entitlements.

Exit criteria:

- End-to-end restaurant workflow works.
- Critical business scenarios pass.
- Financial totals are verified.
- Kitchen updates are reliable.
- Operational users can complete their tasks.

## 18.5 Phase 2 — Pilot Improvements

Deliverables:

- Pilot feedback improvements.
- Performance tuning.
- Better operational reporting.
- UX refinements.
- Improved error handling.
- Customer onboarding documentation.
- Support procedures.

Exit criteria:

- Pilot success metrics are reviewed.
- Critical defects are resolved.
- Customer feedback is documented.
- Management approves commercial readiness.

## 18.6 Phase 3 — Commercial Release

Deliverables:

- Public pricing.
- Subscription billing workflows.
- Customer onboarding.
- Support management.
- Marketing website.
- Sales demonstration environment.
- Commercial agreements.
- Production monitoring.

Exit criteria:

- Subscription lifecycle works.
- Customer support is operational.
- Billing records can be reconciled.
- Commercial terms are approved.

## 18.7 Phase 4 — Inventory and Procurement

Potential modules:

- Ingredients.
- Stock items.
- Units of measurement.
- Suppliers.
- Purchase orders.
- Goods received.
- Stock adjustments.
- Stock transfers.
- Recipes.
- Ingredient consumption.
- Stock valuation.
- Low-stock alerts.

Inventory should integrate with POS and completed orders through carefully defined business rules.

## 18.8 Phase 5 — Customer Engagement

Potential modules:

- Customer profiles.
- Loyalty points.
- Customer feedback.
- Reservations.
- Delivery orders.
- Promotional campaigns.
- Customer notifications.

Customer data collection must be limited to legitimate purposes and comply with applicable privacy requirements.

## 18.9 Phase 6 — Integrations

Potential integrations:

- Mobile money providers.
- Payment aggregators.
- WhatsApp Business.
- SMS providers.
- Email services.
- Accounting software.
- Hotel systems.
- Delivery services.

Each integration requires technical, commercial, legal and security assessment.

## 18.10 Phase 7 — Advanced Platform

Potential capabilities:

- Native mobile applications.
- AI-assisted sales analysis.
- Demand forecasting.
- Menu performance recommendations.
- Multi-branch intelligence.
- Advanced enterprise reporting.
- Franchise administration.

AI-generated insights should be presented as recommendations, not guaranteed financial outcomes.

---

# 19. Business KPIs and Performance Measurement

## 19.1 Acquisition KPIs

| KPI | Definition |
|---|---|
| Leads | Number of potential customers identified |
| Qualified Leads | Prospects meeting target customer criteria |
| Demonstrations | Completed product demonstrations |
| Conversion Rate | Paying customers divided by qualified opportunities |
| CAC | Cost of acquiring a paying customer |
| New Customers | New paying tenants during a period |

## 19.2 Revenue KPIs

| KPI | Definition |
|---|---|
| MRR | Monthly Recurring Revenue |
| ARR | Annualized Recurring Revenue |
| ARPA | Average Revenue Per Account |
| Expansion Revenue | Revenue from upgrades and additional services |
| Churned Revenue | Recurring revenue lost through cancellation or downgrade |
| Outstanding Receivables | Amount due but not yet collected |

## 19.3 Retention KPIs

| KPI | Definition |
|---|---|
| Customer Churn | Percentage of paying customers lost during a period |
| Renewal Rate | Percentage of eligible subscriptions renewed |
| Active Tenants | Tenants actively using the system |
| Feature Adoption | Usage of key product modules |
| Support Requests | Customer issues submitted |
| Customer Satisfaction | Customer feedback measurement |

## 19.4 Product KPIs

| KPI | Measurement |
|---|---|
| Order Success Rate | Successfully created orders / attempted valid submissions |
| Duplicate Order Rate | Duplicate orders identified |
| Kitchen Delivery Latency | Time between order acceptance and kitchen visibility |
| Payment Reconciliation Accuracy | Correctly reconciled payment records |
| Application Availability | Availability over the measurement period |
| Error Rate | Failed requests relative to total requests |
| QR Menu Usage | Menu visits and customer interactions |

## 19.5 Suggested Initial Targets

These targets should be validated during the pilot.

| Metric | Proposed Target |
|---|---:|
| Critical UAT pass rate | 100% |
| Overall applicable UAT pass rate | At least 95% |
| Critical production defects | 0 |
| Confirmed tenant data leakage | 0 |
| Duplicate order incidents caused by application defects | 0 |
| Payment reconciliation discrepancies caused by application defects | 0 |
| Pilot customer satisfaction | At least 80% positive feedback |
| Pilot-to-paid conversion | At least 3 of 5, where commercially appropriate |

---

# 20. Operational and Business Risks

| Risk ID | Risk | Impact | Mitigation |
|---|---|---|---|
| R-001 | Restaurants are unwilling to pay | Low revenue | Validate pricing before launch |
| R-002 | Customers prefer existing workflows | Low adoption | Demonstrate measurable operational value |
| R-003 | Internet connectivity problems | Operational disruption | Optimize workflows and document recovery procedures |
| R-004 | Staff resist using the system | Low adoption | Practical training and simple UX |
| R-005 | Incorrect menu setup | Wrong orders and prices | Menu verification before go-live |
| R-006 | Payment reconciliation problems | Financial disputes | Append-oriented payment records and reconciliation |
| R-007 | Tenant data exposure | Severe trust and legal impact | Tenant isolation and security testing |
| R-008 | Excessive infrastructure costs | Reduced margin | Monitoring and capacity planning |
| R-009 | High customer support workload | Operating cost increase | Better onboarding and self-service documentation |
| R-010 | Competitors offer similar features | Pricing pressure | Focus on workflow quality and local execution |
| R-011 | Payment provider integration delays | Delayed automation | Start with manual payment recording |
| R-012 | Regulatory non-compliance | Legal and operational impact | Obtain appropriate professional guidance |
| R-013 | Customer churn | Revenue loss | Usage monitoring and customer success |
| R-014 | Scope expansion | Delayed release | Formal change control |
| R-015 | Poor backup recovery | Data loss | Regular restore testing |

## 20.1 Risk Review Frequency

- Critical risks: weekly during development and pilot.
- High risks: monthly.
- Medium risks: quarterly.
- Low risks: during scheduled reviews.

Critical production incidents must be handled immediately under the incident management procedures.

---

# 21. Legal, Privacy and Compliance Considerations

TamuTap must be operated with appropriate attention to Tanzanian laws and regulatory obligations.

The following areas require formal review before commercial launch.

## 21.1 Personal Data Protection

Review applicable requirements under Tanzania's Personal Data Protection Act and related regulations.

Determine:

- Whether Saola Company Limited must register as a data controller, processor or both.
- What obligations apply to restaurant customer data.
- How restaurant tenants and TamuTap divide responsibilities.
- Whether consent or another lawful basis is required for particular processing.
- Data retention and deletion requirements.
- Data subject rights.
- Cross-border data transfer obligations.
- Security incident notification requirements.
- Required contractual terms.

Confirm applicable requirements with the Personal Data Protection Commission (PDPC) or qualified legal advisers.

## 21.2 Terms of Service

Prepare terms covering:

- Account registration.
- Subscription plans.
- Payment obligations.
- Acceptable use.
- Customer responsibilities.
- Data ownership.
- Service availability.
- Suspension and termination.
- Liability limitations.
- Support boundaries.
- Dispute resolution.

## 21.3 Privacy Policy

Explain:

- Data collected.
- Purpose of processing.
- Data sharing.
- Data storage.
- Retention.
- Security measures.
- Customer rights.
- Contact and complaint procedures.

## 21.4 Payment and Fiscal Compliance

Verify applicable requirements before offering automated payment processing or fiscal integrations.

TamuTap must not imply that ordinary operational receipts replace legally required fiscal receipts.

## 21.5 Commercial Documentation

Prepare:

- Customer subscription agreement.
- Data processing agreement where required.
- Acceptable use policy.
- Privacy policy.
- Service-level description.
- Refund and cancellation policy.
- Pilot participation agreement.

---

# 22. Business Change Management

## 22.1 Change Control

Any change affecting scope, price, subscription entitlements, customer obligations or launch commitments must be documented.

## 22.2 Change Request Process

1. Submit change request.
2. Describe business reason.
3. Identify affected customers.
4. Assess development effort.
5. Assess financial impact.
6. Assess security and privacy implications.
7. Obtain approval.
8. Update relevant documentation.
9. Schedule implementation.
10. Test and release.

## 22.3 Pricing Change Control

Pricing changes must include:

- Reason for change.
- Effective date.
- Affected plans.
- Existing customer treatment.
- Communication plan.
- Updated marketing materials.
- Updated subscription configuration.

---

# 23. Business Requirements Register

| Requirement ID | Requirement | Priority | Acceptance Condition |
|---|---|---|---|
| BR-001 | Support multiple restaurant tenants | Must Have | Multiple restaurants operate independently |
| BR-002 | Provide subscription plans | Must Have | Admin can configure and assign plans |
| BR-003 | Support monthly subscriptions | Must Have | Monthly billing records are maintained |
| BR-004 | Support restaurant onboarding | Must Have | Restaurant can be configured and activated |
| BR-005 | Support multiple branches | Must Have | Authorized users can manage branches |
| BR-006 | Provide QR menu ordering | Must Have | Customer can submit a valid order |
| BR-007 | Provide restaurant POS | Must Have | Staff can create and manage POS orders |
| BR-008 | Provide kitchen workflow | Must Have | Kitchen receives and updates relevant items |
| BR-009 | Record payments | Must Have | Payments are recorded and reconciled |
| BR-010 | Generate operational receipts | Must Have | Receipt can be displayed and printed |
| BR-011 | Provide business reports | Must Have | Authorized users can view relevant reports |
| BR-012 | Enforce plan limits | Must Have | Usage is checked against entitlements |
| BR-013 | Support customer onboarding | Must Have | Setup process is documented and repeatable |
| BR-014 | Provide customer support | Must Have | Support requests can be received and tracked |
| BR-015 | Support English and Kiswahili | Should Have | Main customer-facing workflows support both languages |
| BR-016 | Support future payment integrations | Should Have | Payment architecture allows approved providers |
| BR-017 | Support inventory expansion | Future | Inventory modules can integrate with sales |
| BR-018 | Support enterprise customers | Future | Enterprise configuration can be negotiated |
| BR-019 | Provide privacy and compliance controls | Must Have | Applicable requirements are reviewed and implemented |
| BR-020 | Provide reliable backup and recovery | Must Have | Restore procedure is tested |

---

# 24. Commercial Validation Research Plan

The pricing and market assumptions in this document must be tested before final commercial approval.

## 24.1 Restaurant Interviews

Conduct structured interviews with approximately 15–25 restaurants across the target segments.

This is a proposed research sample, not a statistically representative market survey.

## 24.2 Interview Topics

1. How are customer orders currently received?
2. How are orders communicated to the kitchen?
3. How are printed menus updated?
4. How are sales recorded?
5. How are cash and mobile money payments reconciled?
6. What are the most time-consuming daily activities?
7. Does the restaurant currently use a POS?
8. Which restaurant software is currently used, if any?
9. What limitations does the current process have?
10. Would QR ordering solve a meaningful problem?
11. Which features would be essential?
12. Who would approve a software purchase?
13. What monthly software budget is realistic?
14. Would the restaurant pay a setup fee?
15. What level of support would be expected?

Avoid asking only whether someone likes the idea. Ask about actual current behavior, costs and purchasing decisions.

## 24.3 Pricing Validation

Present several pricing options and observe willingness to pay.

Test:

- TSh 15,000 monthly.
- TSh 35,000 monthly.
- TSh 65,000 monthly.
- Enterprise pricing based on actual requirements.

Record:

- Preferred plan.
- Rejected price points.
- Expected features.
- Setup fee acceptance.
- Payment frequency preference.
- Main purchasing objection.

## 24.4 Validation Output

Produce a research report containing:

- Number of businesses interviewed.
- Business types represented.
- Current software usage.
- Main operational problems.
- Feature demand.
- Price sensitivity.
- Purchasing authority.
- Competitor references.
- Recommended changes to pricing and product scope.

---

# 25. Open Business Decisions

The following decisions require management approval.

| Decision ID | Decision | Proposed Direction | Status |
|---|---|---|---|
| BD-001 | Initial market | Dar es Salaam | Proposed |
| BD-002 | Initial pricing | Five subscription tiers | Requires validation |
| BD-003 | Free plan | Limited feature access | Proposed |
| BD-004 | Trial period | 14 days | Proposed |
| BD-005 | Grace period | 7 days | Proposed |
| BD-006 | Annual discount | 1–2 months equivalent | Requires financial review |
| BD-007 | Setup fees | Charge for selected services | Proposed |
| BD-008 | Pilot size | Five restaurants | Proposed |
| BD-009 | Pilot-to-paid target | At least three restaurants | Proposed |
| BD-010 | Default language | English, with Kiswahili support | Proposed |
| BD-011 | Default currency | TZS | Proposed |
| BD-012 | Initial payment recording | Cash and manual payment records | Proposed |
| BD-013 | Automated payment integration | Post-MVP | Proposed |
| BD-014 | Fiscal integration | Separate workstream | Proposed |
| BD-015 | Regional expansion | After Tanzanian validation | Proposed |

---

# 26. Implementation Dependencies

The commercial strategy depends on successful delivery of the technical and operational foundation.

| Dependency | Related Document |
|---|---|
| Functional requirements | SS-SRS-001 |
| System architecture | SS-SATD-002 |
| Database design | SS-DDD-003 |
| API contracts | SS-API-004 |
| UI/UX design | SS-UIUX-005 |
| Security implementation | SS-SEC-006 |
| Testing and QA | SS-TST-007 |
| Deployment and infrastructure | SS-DEP-008 |
| Operations and support | SS-OPS-009 |
| User acceptance and pilot | SS-UAT-010 |

No commercial commitment should override essential security, reliability or data-integrity requirements.

---

# 27. Final Business Acceptance Criteria

This document is considered approved for business planning when:

- [ ] TamuTap's business vision is approved.
- [ ] Initial customer segments are confirmed.
- [ ] MVP scope is approved.
- [ ] Post-MVP features are separated from launch commitments.
- [ ] Pricing hypotheses are documented.
- [ ] Customer interview plan is approved.
- [ ] Pilot recruitment criteria are agreed.
- [ ] Customer onboarding responsibilities are defined.
- [ ] Commercial cost categories are identified.
- [ ] Financial assumptions are documented.
- [ ] Business KPIs are agreed.
- [ ] Customer support requirements are established.
- [ ] Legal and privacy review is assigned.
- [ ] Go-to-market responsibilities are assigned.
- [ ] Product roadmap is reviewed.
- [ ] Open business decisions are assigned to responsible persons.

---

# 28. Recommended Immediate Actions

The following activities should be completed before broad commercial launch.

| No. | Action | Expected Output |
|---|---|---|
| 1 | Interview target restaurants | Validated customer problems |
| 2 | Review named competitors | Competitor comparison |
| 3 | Test proposed subscription prices | Pricing validation report |
| 4 | Recruit pilot restaurants | Confirmed pilot participants |
| 5 | Complete MVP development | Operational platform |
| 6 | Complete UAT and security testing | Release readiness evidence |
| 7 | Prepare customer agreements | Commercial documentation |
| 8 | Prepare marketing website | Public product presence |
| 9 | Prepare onboarding materials | Repeatable onboarding |
| 10 | Establish support process | Operational customer support |
| 11 | Confirm infrastructure and operating costs | Initial unit economics |
| 12 | Approve commercial launch | Management go-live decision |

---

# 29. Conclusion

TamuTap should be developed and commercialized as a connected restaurant operations platform.

The initial strategy is to establish a reliable product in Dar es Salaam, validate the real operational needs of restaurants, prove willingness to pay and build a repeatable onboarding and support process.

The product should prioritize:

1. Reliable QR menu and ordering.
2. Effective POS operations.
3. Clear kitchen workflows.
4. Accurate payment and sales records.
5. Secure multi-tenant architecture.
6. Affordable and understandable subscription plans.
7. Practical customer onboarding.
8. Sustainable recurring revenue.

Advanced modules should be introduced only when customer evidence, technical readiness and commercial viability justify them.

The long-term success of TamuTap will depend not only on the number of features delivered, but on whether restaurants consistently use the platform and recognize measurable value from it.

---

# 30. Document Approval

| Role | Name | Signature | Date |
|---|---|---|---|
| Prepared By | TamuTap Product Team | | |
| Reviewed By | Technical Lead | | |
| Reviewed By | Business/Commercial Lead | | |
| Approved By | Company Management | | |

**Document ID:** SS-BRD-011  
**Version:** 1.0  
**Status:** Proposed  
**End of Document**
