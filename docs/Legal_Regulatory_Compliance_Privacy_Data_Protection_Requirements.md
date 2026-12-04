
# SAOLASERVE
# LEGAL, REGULATORY COMPLIANCE, PRIVACY & DATA PROTECTION REQUIREMENTS

| Document Information | Details |
|---|---|
| Product Name | TamuTap |
| Document Title | Legal, Regulatory Compliance, Privacy & Data Protection Requirements |
| Document ID | SS-LGL-020 |
| Version | 1.0 |
| Status | Compliance Planning Baseline |
| Date | 18 November 2026 |
| Prepared For | Saola Company Limited |
| Product Type | Multi-Tenant Digital QR Menu & Live POS SaaS |
| Initial Market | Tanzania |
| Primary Jurisdiction | Tanzania Mainland |
| Expansion Jurisdiction | Tanzania Zanzibar and Other Markets |
| Backend | Laravel |
| Database | MySQL |
| Frontend | Bootstrap 5, JavaScript, jQuery, AJAX |

---

# 1. DOCUMENT PURPOSE

This document defines legal, regulatory, privacy and data protection requirements relevant to developing and operating TamuTap.

TamuTap will process information belonging to restaurants, restaurant employees, customers, suppliers and other platform users.

The platform must therefore be designed to support lawful data collection, secure data processing, responsible information sharing, appropriate retention and compliance with applicable Tanzanian legislation.

The objectives are to:

1. Identify applicable legal requirements.
2. Define TamuTap's data protection responsibilities.
3. Define restaurant customer responsibilities.
4. Establish privacy-by-design requirements.
5. Implement data subject rights.
6. Establish data retention and deletion procedures.
7. Address international data transfers.
8. Establish legal requirements for electronic transactions.
9. Separate ordinary POS receipts from fiscal receipts.
10. Establish payment integration compliance boundaries.
11. Maintain appropriate legal agreements.
12. Prepare the platform for future regulatory expansion.

# 2. REFERENCE DOCUMENTS

| Document ID | Document |
|---|---|
| SS-SRS-001 | Software Requirements Specification |
| SS-SATD-002 | System Architecture & Technical Design |
| SS-DDD-003 | Database Design Document |
| SS-API-004 | API Specification Document |
| SS-UIUX-005 | User Interface & User Experience Design Specification |
| SS-SEC-006 | Security Architecture & Implementation Specification |
| SS-TST-007 | Software Testing & Quality Assurance Plan |
| SS-DEP-008 | Deployment, DevOps & Infrastructure Operations Guide |
| SS-OPS-009 | Operations, Maintenance & Customer Support Manual |
| SS-UAT-010 | User Acceptance Testing & Pilot Deployment Plan |
| SS-BRD-011 | Business Requirements, Commercial Model & Product Roadmap |
| SS-IMP-012 | Implementation Roadmap & Sprint Execution Plan |
| SS-REL-013 | Release Management & Change Control Plan |
| SS-MIG-014 | Data Migration, Import & Export Specification |
| SS-NOT-015 | Notification, Messaging & Communication System Specification |
| SS-INT-016 | Third-Party Integrations & External Services Specification |
| SS-LOG-017 | System Logging, Monitoring, Observability & Audit Trail Specification |
| SS-PER-018 | Performance, Scalability & Capacity Planning Specification |
| SS-DR-019 | Backup, Disaster Recovery & Business Continuity Plan |

# 3. LEGAL AND REGULATORY SCOPE

## 3.1 Geographic scope

TamuTap will initially target Tanzania.

The initial compliance assessment focuses on Tanzania Mainland.

Tanzania Zanzibar must receive a separate jurisdictional review before commercial deployment there. Some laws and regulatory responsibilities differ between Mainland Tanzania and Zanzibar.

The Personal Data Protection (Personal Data Collection and Processing) Regulations, 2023 expressly address Mainland Tanzania and Zanzibar, subject to their stated territorial qualifications.

International expansion will require a separate legal assessment for each country.

## 3.2 Relevant legislation and regulatory frameworks

The following are important starting points for legal review.

| Legislation / Framework | Relevance to TamuTap |
|---|---|
| Personal Data Protection Act, 2022 | Collection, processing, protection and transfer of personal data |
| Personal Data Protection Regulations, 2023 | Registration and operational data protection requirements |
| Electronic Transactions Act, Cap. 442 | Electronic transactions and online consumer protection |
| Cybercrimes Act, 2015 | Computer-related offences and electronic evidence |
| National Payment Systems Act, 2015 | Payment systems and payment service regulation |
| Electronic Money Regulations | Electronic money services |
| Tax Administration Act, 2015 | Tax records, fiscal receipts and tax administration |
| Value Added Tax Act, 2014 | VAT and fiscal documentation |
| Companies Act | Company registration and corporate obligations |
| Applicable employment legislation | Staff and employee-related data where relevant |
| Applicable consumer protection requirements | Restaurant and platform customer relationships |

The legal team must review current revised Acts, amendments, regulations and official guidance before launch.

# 4. DATA PROTECTION FRAMEWORK

## 4.1 Personal Data Protection Act

The Personal Data Protection Act, No. 11 of 2022, Cap. 44, establishes the framework governing personal data processing in Tanzania.

The Personal Data Protection Commission (PDPC) is the regulator responsible for overseeing implementation and compliance.

The Act came into force on 1 May 2023.

## 4.2 Regulatory authority

The relevant authority is:

Personal Data Protection Commission (PDPC), Tanzania.

Official website:

https://pdpc.go.tz/

The Commission's responsibilities include:
- Registration of data controllers and processors.
- Monitoring compliance.
- Handling complaints.
- Investigating privacy violations.
- Providing regulatory guidance.
- Overseeing personal data protection requirements.

## 4.3 TamuTap compliance requirement

Before processing personal data commercially, Saola Company Limited must assess and complete the registration obligations applicable to its role as a data controller and/or data processor.

The company must not assume that operating a SaaS platform automatically exempts it from registration.

Registration requirements, documentation, fees and current procedures must be confirmed through the PDPC.

# 5. DATA CONTROLLER AND DATA PROCESSOR RESPONSIBILITIES

## 5.1 Understanding the roles

A data controller determines why and how personal data is processed.

A data processor processes personal data on behalf of a controller and according to its instructions.

TamuTap may perform both roles depending on the activity.

## 5.2 Restaurant customer as data controller

A restaurant generally determines how it uses customer information for its own business operations.

Examples:
- Customer order information.
- Customer phone numbers.
- Reservation details.
- Customer feedback.
- Loyalty records.
- Restaurant marketing lists.

The restaurant may therefore act as the controller for these activities.

## 5.3 TamuTap as data processor

When TamuTap stores and processes restaurant customer information on behalf of a restaurant, it may act as a data processor.

Examples:
- Storing customer orders.
- Processing customer contact details.
- Generating restaurant reports.
- Managing restaurant notifications.
- Providing data export functionality.

TamuTap must follow the restaurant's lawful instructions and applicable processor obligations.

## 5.4 TamuTap as data controller

TamuTap may independently act as a controller when determining purposes and means of processing its own business data.

Examples:
- Restaurant subscription accounts.
- Billing contacts.
- TamuTap website inquiries.
- Sales leads.
- Customer support records.
- Platform security monitoring.
- TamuTap employee records.

The legal classification must be determined per processing activity, not simply by assigning one permanent role to the entire company.

## 5.5 Required data protection agreement

TamuTap must establish a Data Processing Agreement (DPA) with restaurant customers where appropriate.

The agreement should define:

- Parties and their roles.
- Subject matter of processing.
- Purpose of processing.
- Categories of personal data.
- Categories of data subjects.
- Processing duration.
- Controller instructions.
- Security obligations.
- Confidentiality.
- Subprocessors.
- Data breach cooperation.
- Data subject request assistance.
- Data retention.
- Data deletion and return.
- International transfers.
- Audit and compliance cooperation.
- Contract termination.

# 6. PDPC REGISTRATION REQUIREMENTS

## 6.1 Registration assessment

TamuTap must determine the registration category or categories applicable to the company.

The PDPC registration guidance states that a person must not collect or process personal data without registration as a data controller or data processor.

The exact registration requirements must be confirmed against the current official procedure.

## 6.2 Registration preparation

Prepare:

- Company registration documents.
- TIN documentation.
- Applicable financial documentation.
- Data processing descriptions.
- Data protection policies.
- Security controls.
- Data Protection Officer information.
- Required registration forms.
- Applicable fees.

The PDPC currently provides an online registration process.

## 6.3 Data Protection Officer

TamuTap should appoint an appropriately qualified person to coordinate privacy compliance.

Responsibilities may include:

- Monitoring data protection compliance.
- Maintaining processing records.
- Coordinating privacy assessments.
- Supporting data subject requests.
- Coordinating breach response.
- Reviewing vendor data processing agreements.
- Advising management.
- Coordinating PDPC communication.

The precise statutory DPO requirements and qualifications must be confirmed with the PDPC.

## 6.4 Registration records

Maintain:

- Registration application.
- Registration certificate.
- Registration category.
- Registration date.
- Renewal requirements.
- Submitted documents.
- PDPC correspondence.
- Changes to registration information.

# 7. PERSONAL DATA INVENTORY

TamuTap must maintain a data inventory describing the personal data collected and processed.

## 7.1 Restaurant employee information

Examples:

- Full name.
- Email address.
- Phone number.
- User account.
- Assigned branch.
- Role.
- Login activity.
- Employment-related account status.

## 7.2 Restaurant customer information

Examples:

- Name, where collected.
- Phone number, where collected.
- Email, where collected.
- Order details.
- Table assignment.
- Customer preferences, where collected.
- Feedback.
- Loyalty information in future releases.

## 7.3 Restaurant business information

Examples:

- Restaurant name.
- Business address.
- Contact details.
- Subscription details.
- Branch information.
- Billing contacts.
- Business documents.

Some business information may also constitute personal data when it identifies an individual.

## 7.4 Technical information

Examples:

- IP addresses.
- Browser information.
- Device information.
- Session identifiers.
- Authentication activity.
- Security logs.
- API request metadata.

Technical information must not automatically be treated as anonymous.

## 7.5 Data minimization

TamuTap must collect only information necessary for a defined and lawful purpose.

For example, a customer ordering food through a QR menu should not be forced to provide a national identification number unless there is a valid legal requirement for that specific operation.

# 8. LAWFUL DATA COLLECTION

## 8.1 Collection requirements

Before collecting personal data, the platform must provide appropriate information about:

- What information is collected.
- Why it is collected.
- How it will be used.
- Who may receive it.
- Whether providing it is mandatory.
- Applicable rights.
- Relevant retention information.
- How to contact the responsible organization.

## 8.2 Legal basis

The applicable lawful basis must be identified for each processing activity.

Potential bases, subject to the Act and legal advice, include:

- Consent.
- Contractual necessity.
- Legal obligation.
- Other lawful grounds recognized by applicable law.

Consent must not be treated as the automatic legal basis for every operation.

## 8.3 Customer ordering

The QR ordering flow should:

1. Show the restaurant identity.
2. Display menu and pricing information.
3. Collect only required order information.
4. Explain why requested contact information is needed.
5. Display relevant privacy information.
6. Allow customers to review their order.
7. Allow correction before submission.
8. Confirm the order after successful processing.

## 8.4 Marketing consent

Marketing communication must be separated from necessary operational communication.

Examples of operational messages:
- Order confirmation.
- Order-ready notification.
- Payment status.
- Relevant service updates.

Examples of marketing messages:
- Promotions.
- Discounts.
- Special offers.
- Promotional campaigns.

A customer placing an order must not automatically be treated as consenting to unrelated promotional communications.

# 9. PRIVACY NOTICE REQUIREMENTS

TamuTap must publish a privacy notice explaining its personal data processing practices.

Separate notices may be required for:
- TamuTap website visitors.
- Restaurant owners.
- Restaurant staff.
- Restaurant customers.
- Other affected individuals.

## 9.1 Required privacy notice content

The notice should explain:

1. Organization identity.
2. Contact details.
3. Categories of information collected.
4. Collection methods.
5. Processing purposes.
6. Applicable legal bases.
7. Sharing and recipients.
8. Third-party service providers.
9. International transfers.
10. Retention periods or retention criteria.
11. Security practices at an appropriate level.
12. Data subject rights.
13. Complaint procedure.
14. Contact details for privacy requests.
15. Changes to the notice.

## 9.2 Language

The initial privacy notice should be available in:

- English.
- Kiswahili.

Translations must communicate the same meaning and legal obligations.

# 10. DATA SUBJECT RIGHTS

TamuTap must implement procedures that allow the relevant controller or processor to support applicable data subject rights.

PDPC guidance identifies rights including:

- Right to be informed.
- Right of access.
- Right to rectification.
- Right to erasure or destruction.
- Right to restrict processing.
- Right to data portability.
- Right to object.
- Rights relating to automated decision-making.
- Right to complain.
- Right to withdraw consent where applicable.
- Right to compensation where legally established.
- Other rights recognized by applicable law.

## 10.1 Access requests

Authorized personnel must be able to identify and retrieve relevant personal data.

## 10.2 Rectification

Allow correction of inaccurate information.

Record significant changes where necessary for accountability.

## 10.3 Erasure

Support lawful deletion requests.

However, deletion must be evaluated against:
- Legal retention obligations.
- Tax records.
- Financial transaction integrity.
- Fraud prevention.
- Legal claims.
- Other lawful grounds for continued retention.

Do not delete financial records simply because a user requests account deletion where the records must lawfully be retained.

## 10.4 Data portability

Provide appropriate data exports in commonly usable formats.

Possible formats:
- CSV.
- JSON.
- Excel.
- Other suitable formats.

Exports must be restricted to authorized users.

## 10.5 Request workflow

Recommended workflow:

1. Receive request.
2. Record request date.
3. Verify requester identity.
4. Identify the relevant controller.
5. Determine the applicable right.
6. Assess legal exceptions.
7. Retrieve relevant information.
8. Obtain necessary approvals.
9. Respond within the applicable statutory timeframe.
10. Record the outcome.

The statutory response periods and any applicable extensions must be verified against current law.

# 11. PERSONAL DATA RETENTION

## 11.1 Retention principles

Personal data must not be kept indefinitely without a lawful and justified purpose.

Retention periods must reflect:

- Business purpose.
- Legal obligations.
- Tax requirements.
- Contractual obligations.
- Security requirements.
- Legal claims.
- Applicable regulatory guidance.

## 11.2 Proposed retention matrix

The following is an initial technical planning matrix, not a statement of legally prescribed retention periods.

| Data Category | Proposed Policy |
|---|---|
| Active restaurant accounts | While the service remains active |
| Employee accounts | While access is required |
| Closed employee accounts | Retain only as justified |
| Customer order information | According to controller instructions and applicable legal requirements |
| Financial transaction records | According to applicable financial and tax retention requirements |
| Security logs | Defined security retention schedule |
| Temporary files | Delete after processing or defined expiry |
| Export files | Expiring download links and scheduled deletion |
| Marketing preferences | Maintain necessary suppression records |
| Backups | According to approved backup retention policy |

## 11.3 Financial data

Deleting a user account must not automatically delete historical financial transactions.

Financial records should preserve:
- Transaction amount.
- Currency.
- Relevant transaction timestamps.
- Payment references.
- Refund records.
- Required audit information.

Where personal identifiers are no longer necessary, assess whether lawful anonymization or pseudonymization is possible.

# 12. CROSS-BORDER DATA TRANSFERS

## 12.1 Scope

TamuTap may use external services hosted outside Tanzania.

Examples:
- Cloud hosting.
- Object storage.
- Email delivery.
- SMS gateways.
- Monitoring.
- Error tracking.
- Analytics.
- Payment services.

These services may involve international transfers or access to personal data from another country.

## 12.2 Legal assessment

Before transferring personal data outside Tanzania:

1. Identify the information being transferred.
2. Identify the recipient.
3. Identify the destination country.
4. Establish the purpose.
5. Assess the applicable legal requirements.
6. Identify appropriate safeguards.
7. Review the processor agreement.
8. Determine whether a PDPC permit or approval is required.
9. Obtain required authorization before transfer.
10. Maintain evidence of compliance.

PDPC provides a cross-border data transfer permit process.

## 12.3 Infrastructure implications

The technical team must not select overseas cloud storage or analytics services without a data transfer assessment.

A foreign cloud provider must not be assumed to satisfy Tanzanian transfer requirements merely because it offers encryption or international security certifications.

## 12.4 Data residency decision

Before choosing production infrastructure, TamuTap must determine:

- Where production databases will be hosted.
- Where backups will be hosted.
- Where uploaded files will be stored.
- Where logs will be stored.
- Which countries may access support data.
- Whether any tax or sector-specific data localization requirements apply.

The Tax Administration Act contains electronic record/server requirements that require specific legal review for relevant taxable persons. TamuTap must not assume that a foreign-hosted database is suitable for every restaurant customer's tax records.

# 13. DATA PROCESSING AGREEMENTS

## 13.1 Restaurant agreement

The TamuTap subscription agreement must define the service relationship.

It should cover:
- Subscription plan.
- Fees.
- Billing.
- Service availability.
- Support.
- Service limitations.
- Customer responsibilities.
- Data ownership.
- Data processing.
- Confidentiality.
- Security.
- Liability.
- Termination.
- Data export.
- Data deletion.
- Dispute resolution.

## 13.2 Subprocessor agreement

Third-party service providers that process personal data must be assessed and governed by appropriate contractual terms.

Examples:
- Cloud hosting providers.
- Email providers.
- SMS providers.
- File storage providers.
- Monitoring providers.

## 13.3 Vendor register

Maintain a vendor register containing:

| Field | Description |
|---|---|
| Vendor | Provider name |
| Service | Purpose of integration |
| Country | Relevant processing location |
| Data categories | Information shared |
| Processing role | Controller or processor as applicable |
| Agreement | Contract status |
| Security review | Assessment status |
| Transfer assessment | Required review |
| Status | Active, suspended or terminated |

# 14. DATA BREACH MANAGEMENT

## 14.1 Definition

A personal data breach may involve:
- Unauthorized access.
- Unauthorized disclosure.
- Accidental loss.
- Destruction.
- Alteration.
- Exposure.
- Other compromise of personal data.

## 14.2 Examples

TamuTap incidents may include:

1. One restaurant accessing another restaurant's data.
2. Public exposure of customer order records.
3. Unauthorized database access.
4. Exposed API credentials.
5. Lost backup encryption keys.
6. Misconfigured cloud storage.
7. Unauthorized disclosure by support staff.
8. Compromised employee accounts.

## 14.3 Breach response procedure

```text
BREACH DETECTED
       |
       v
RECORD INCIDENT
       |
       v
CONTAIN THE INCIDENT
       |
       v
ASSESS DATA AND IMPACT
       |
       v
IDENTIFY AFFECTED PARTIES
       |
       v
LEGAL / PRIVACY ASSESSMENT
       |
       v
REQUIRED REGULATORY NOTIFICATION
       |
       v
DATA SUBJECT NOTIFICATION
       |
       v
REMEDIATION
       |
       v
POST-INCIDENT REVIEW
```

## 14.4 Notification

The responsible legal and privacy personnel must determine notification obligations under applicable law.

Do not invent or assume a statutory deadline.

Maintain procedures to:
- Notify the PDPC where legally required.
- Notify affected individuals where legally required.
- Cooperate with restaurant controllers.
- Preserve evidence.
- Record remedial actions.

## 14.5 Breach register

Maintain:
- Incident reference.
- Discovery date.
- Incident description.
- Affected systems.
- Data categories.
- Affected tenants.
- Number of affected individuals, where known.
- Containment actions.
- Risk assessment.
- Notifications.
- Remediation.
- Closure approval.

# 15. ELECTRONIC TRANSACTIONS AND ONLINE CONSUMER PROTECTION

## 15.1 Electronic Transactions Act

TamuTap must consider the Electronic Transactions Act, Cap. 442.

The Act recognizes electronic transactions and includes requirements relating to online consumer protection.

## 15.2 Online supplier information

Where a restaurant offers goods or services electronically, the online ordering experience should support disclosure of:

- Supplier's full name.
- Legal status.
- Place of business.
- Contact information.
- Description of goods or services.
- Prices.
- Payment mechanism.
- Other relevant information.

The exact responsibility for disclosures must be allocated between TamuTap and each restaurant.

## 15.3 Order review

Before a customer submits an order, provide an opportunity to:

- Review selected items.
- Review quantities.
- Review modifiers.
- Review prices.
- Review applicable charges.
- Correct mistakes.
- Withdraw before submission.

## 15.4 Electronic order confirmation

After successful submission, provide an appropriate confirmation.

It should include:
- Order reference.
- Restaurant identity.
- Ordered items.
- Relevant totals.
- Submission time.
- Current order status where available.

## 15.5 Terms and conditions

TamuTap must publish its own terms of service.

Restaurants should have their own customer-facing terms where appropriate.

The platform must clearly distinguish:
- TamuTap as technology provider.
- Restaurant as supplier of food and services.
- Payment provider as payment service provider.

# 16. TAX, TRA AND FISCAL RECEIPTS

## 16.1 Critical distinction

TamuTap must distinguish between:

1. An operational POS receipt.
2. A payment confirmation.
3. A legally recognized fiscal receipt or invoice.

These are not automatically equivalent.

A TamuTap-generated receipt must not be represented as an official TRA fiscal receipt unless it has been produced through a legally compliant fiscal mechanism.

## 16.2 Tax Administration Act

The Tax Administration Act contains requirements relating to tax records and fiscal receipts.

Relevant obligations may include:
- Maintaining business records.
- Maintaining tax-related documentation.
- Issuing fiscal receipts.
- Using approved electronic fiscal devices or applicable authorized systems.
- Meeting applicable record retention requirements.

The specific obligations applicable to each restaurant depend on its tax status and current law.

## 16.3 Operational receipt

The MVP may generate an operational receipt containing:

- TamuTap restaurant identity.
- Branch.
- Order number.
- Order date and time.
- Ordered items.
- Quantities.
- Unit prices.
- Discounts.
- Total amount.
- Payment method.
- Payment status.

It must carry a clear distinction, for example:

"Operational POS Receipt — Not a TRA Fiscal Receipt"

The exact wording and presentation should receive legal review.

## 16.4 Fiscal integration roadmap

Future fiscal integration must be treated as a separate regulated implementation project.

Before implementation:

1. Review current TRA requirements.
2. Determine the applicable fiscal device or system model.
3. Identify approved integration methods.
4. Confirm provider authorization where applicable.
5. Review technical specifications.
6. Confirm certification or approval requirements.
7. Implement fiscal transaction records.
8. Test fiscal numbering and receipt generation.
9. Test tax calculations.
10. Obtain required approval before commercial representation.

## 16.5 Tax configuration

TamuTap may support restaurant-configurable tax information for operational reporting.

However:
- Tax rates must not be hardcoded permanently.
- Tax calculations must be reviewed against current law.
- Tax configuration must not imply TRA approval.
- Fiscal reporting must remain distinct from ordinary POS reporting.

# 17. PAYMENT SYSTEM COMPLIANCE

## 17.1 Regulatory framework

Payment services in Tanzania are regulated under the National Payment Systems framework.

The Bank of Tanzania supervises payment systems and relevant payment service providers.

## 17.2 TamuTap payment model

The initial TamuTap model should be a software platform that records and coordinates payments through authorized providers.

Initial payment methods:
- Cash.
- Manual mobile money confirmation.
- Bank transfer confirmation.
- Approved payment gateway integrations.

## 17.3 Regulatory boundary

TamuTap must not assume that it can operate a payment service simply because it can technically accept payment requests.

Before offering services involving:
- Holding customer funds.
- Operating a wallet.
- Issuing electronic money.
- Processing or settling payments as a provider.
- Providing regulated payment services.

Obtain a legal assessment of the applicable Bank of Tanzania licensing and approval requirements.

## 17.4 Payment gateway integrations

Use appropriately authorized providers.

Before integration, verify:
- Provider licensing status.
- Merchant eligibility.
- Contractual terms.
- Supported payment methods.
- API availability.
- Settlement procedures.
- Refund procedures.
- Fees.
- Webhook security.
- Reconciliation procedures.

## 17.5 Payment security

Never store:
- Customer mobile money PINs.
- Banking passwords.
- Full card security codes.
- Other prohibited payment credentials.

Do not treat screenshots or browser redirects as proof of successful payment.

Verify provider responses using the approved integration mechanism.

## 17.6 Financial separation

Maintain clear separation between:

- Restaurant sales.
- Restaurant payments.
- Refunds.
- TamuTap subscription revenue.
- Payment provider fees.
- Settlement records.

TamuTap subscription charges must not be mixed with restaurant customer sales.

# 18. COMPANY AND COMMERCIAL REQUIREMENTS

## 18.1 Company operations

Saola Company Limited must maintain appropriate corporate records and commercial documentation.

This may include:
- Company registration.
- TIN.
- Applicable business licences.
- Tax registration and filing obligations.
- Corporate bank account.
- Accounting records.
- Employment records where relevant.
- Commercial contracts.

Exact requirements depend on the company's actual business activities and applicable laws.

## 18.2 Commercial documentation

Prepare:

1. SaaS subscription agreement.
2. Privacy notice.
3. Data Processing Agreement.
4. Acceptable Use Policy.
5. Support policy.
6. Service Level Agreement where offered.
7. Refund and cancellation policy.
8. Cookie and tracking notice where applicable.
9. Website terms and conditions.
10. Vendor and subprocessor agreements.

## 18.3 Subscription billing

Clearly disclose:
- Plan price.
- Billing frequency.
- Applicable taxes.
- Renewal conditions.
- Trial period.
- Cancellation procedure.
- Suspension policy.
- Refund policy.
- Feature limits.

# 19. CONSUMER AND RESTAURANT RESPONSIBILITIES

## 19.1 Restaurant responsibilities

Restaurants using TamuTap should be responsible for:

- Accurate menu descriptions.
- Accurate prices.
- Accurate availability.
- Food and service delivery.
- Appropriate customer disclosures.
- Applicable fiscal receipts.
- Lawful customer data collection.
- Customer complaints.
- Restaurant-specific tax obligations.

## 19.2 TamuTap responsibilities

TamuTap should be responsible for:

- Providing the contracted software service.
- Protecting platform data.
- Enforcing tenant isolation.
- Maintaining security controls.
- Providing technical support.
- Managing subscriptions.
- Supporting data export.
- Providing incident communication.
- Maintaining contractual and privacy documentation.

Contract wording must not attempt to exclude legal responsibilities that cannot lawfully be excluded.

# 20. COOKIES AND ONLINE TRACKING

## 20.1 Cookie inventory

Document cookies and similar technologies used by:

- Authentication.
- Session management.
- CSRF protection.
- Preferences.
- Analytics.
- Marketing.
- Third-party integrations.

## 20.2 Cookie requirements

The platform should:
- Explain relevant cookie use.
- Avoid unnecessary tracking.
- Protect authentication cookies.
- Configure Secure and HttpOnly attributes where appropriate.
- Apply suitable SameSite settings.
- Provide required choices where legally applicable.

Do not use analytics or advertising cookies without assessing applicable privacy and consent requirements.

# 21. CHILDREN'S PERSONAL DATA

TamuTap is primarily a restaurant business platform.

However, children may interact with restaurant QR menus or ordering interfaces.

Requirements:
- Do not collect unnecessary children's information.
- Avoid unnecessary identity information.
- Do not introduce child profiling without legal review.
- Assess consent and guardian requirements where applicable.
- Restrict marketing practices involving children.
- Review children's data processing before introducing loyalty or customer profile features.

# 22. SECURITY AND PRIVACY BY DESIGN

The engineering team must implement privacy controls throughout the system.

## 22.1 Required controls

- Tenant isolation.
- Branch-level authorization.
- Least privilege.
- Encryption in transit.
- Secure credential management.
- Access logging.
- Audit trails.
- Data minimization.
- Secure backups.
- Retention enforcement.
- Export controls.
- Secure deletion procedures.
- Incident response.

## 22.2 Privacy impact assessment

Before introducing a high-risk feature, perform a privacy assessment.

Examples:
- Customer profiling.
- Location tracking.
- Large-scale analytics.
- Loyalty profiles.
- Automated decision-making.
- Sensitive personal data collection.
- New international data transfers.

Where required, complete the relevant formal assessment and consult the PDPC.

## 22.3 Development requirements

Developers must:
- Avoid logging passwords and tokens.
- Avoid exposing customer records in public APIs.
- Restrict support access.
- Use anonymized test data where practical.
- Prevent production data from being copied into development environments without appropriate authorization and safeguards.

# 23. DATA SUBJECT REQUEST MODULE

TamuTap should provide internal administrative functionality to manage privacy requests.

## 23.1 Request categories

- Access.
- Rectification.
- Erasure.
- Restriction.
- Portability.
- Objection.
- Consent withdrawal.
- Complaint.
- Other applicable requests.

## 23.2 Proposed database structure

### privacy_requests

Suggested fields:

| Field | Purpose |
|---|---|
| id | Internal primary key |
| public_id | Public reference |
| tenant_id | Relevant tenant where applicable |
| requester_type | Customer, employee, owner or other |
| requester_reference | Internal requester reference |
| request_type | Type of request |
| description | Request description |
| status | Current status |
| assigned_to | Responsible user |
| received_at | Request date |
| due_at | Applicable target or legal deadline |
| resolved_at | Resolution date |
| resolution_notes | Outcome |

### privacy_request_events

Suggested fields:
- id
- privacy_request_id
- actor_id
- event_type
- event_description
- created_at

Access must be restricted because privacy requests may contain sensitive information.

# 24. COMPLIANCE MANAGEMENT MODULE

TamuTap internal platform administration should support compliance management.

## 24.1 Features

- Vendor register.
- Subprocessor register.
- Privacy request register.
- Data breach register.
- Retention policy register.
- Consent preference records.
- Data processing activity register.
- Compliance document storage.
- PDPC registration records.
- Compliance review dates.

## 24.2 Important distinction

The compliance management module is an internal administrative tool.

It does not automatically make TamuTap legally compliant.

Compliance depends on actual organizational procedures, legal obligations, security controls and operational conduct.

# 25. AUDIT AND RECORD KEEPING

Maintain evidence of:

- Registration.
- Privacy notice versions.
- User consent where applicable.
- Data processing agreements.
- Vendor assessments.
- Data subject requests.
- Breach incidents.
- Security reviews.
- Retention decisions.
- International transfer assessments.
- Legal approvals.
- Fiscal integration approvals.

Records must be protected against unauthorized modification and deletion.

# 26. LEGAL COMPLIANCE ACCEPTANCE CRITERIA

| ID | Acceptance Criteria |
|---|---|
| LGL-001 | Applicable legal requirements have been reviewed. |
| LGL-002 | PDPC registration obligations have been assessed. |
| LGL-003 | Required PDPC registration has been completed before applicable processing. |
| LGL-004 | Data controller and processor roles are documented. |
| LGL-005 | A data processing agreement is available for restaurant customers where required. |
| LGL-006 | A privacy notice is published. |
| LGL-007 | Privacy notices are available in English and Kiswahili. |
| LGL-008 | Data collection purposes are documented. |
| LGL-009 | Personal data collection is minimized. |
| LGL-010 | Marketing preferences are separate from operational notifications. |
| LGL-011 | Data subject request procedures are documented. |
| LGL-012 | Access requests can be processed securely. |
| LGL-013 | Rectification requests can be handled. |
| LGL-014 | Erasure requests consider lawful retention requirements. |
| LGL-015 | Data export functionality respects authorization. |
| LGL-016 | Data retention rules are documented. |
| LGL-017 | Cross-border data transfer requirements are assessed. |
| LGL-018 | Required transfer approvals are obtained before applicable transfers. |
| LGL-019 | Vendor and subprocessor records are maintained. |
| LGL-020 | Data breach procedures are documented. |
| LGL-021 | A data breach register is maintained. |
| LGL-022 | Online ordering supports order review and correction. |
| LGL-023 | Supplier identity and relevant consumer information can be displayed. |
| LGL-024 | Operational receipts are distinguished from fiscal receipts. |
| LGL-025 | Fiscal integration is treated as a separately approved project. |
| LGL-026 | Payment integrations use appropriately authorized providers. |
| LGL-027 | TamuTap does not provide unapproved regulated payment services. |
| LGL-028 | Privacy controls are implemented in application architecture. |
| LGL-029 | Compliance records are protected. |
| LGL-030 | Legal review is completed before commercial launch. |

# 27. IMPLEMENTATION ROADMAP

## Phase 1 — Legal foundation

- Confirm Saola Company Limited corporate documentation.
- Engage a Tanzanian legal adviser.
- Review applicable legislation.
- Assess PDPC registration.
- Identify controller and processor roles.
- Prepare privacy documentation.
- Review hosting and data residency.

## Phase 2 — Contractual compliance

- Prepare subscription agreement.
- Prepare Data Processing Agreement.
- Prepare privacy notice.
- Prepare terms and conditions.
- Prepare acceptable use policy.
- Prepare vendor agreements.
- Prepare customer support policy.

## Phase 3 — Application implementation

- Implement privacy request management.
- Implement consent preferences where applicable.
- Implement data export.
- Implement retention controls.
- Implement audit trails.
- Implement breach register.
- Implement vendor register.
- Implement secure deletion workflows.

## Phase 4 — Regulatory verification

- Confirm PDPC registration status.
- Verify international transfer requirements.
- Verify payment provider regulatory status.
- Verify fiscal integration requirements.
- Review consumer-facing order flows.
- Complete legal sign-off.

## Phase 5 — Commercial launch approval

Before accepting commercial restaurant customers:

- Confirm legal entity readiness.
- Confirm PDPC obligations.
- Confirm required registrations.
- Publish legal documentation.
- Complete vendor assessments.
- Complete security testing.
- Approve customer contracts.
- Approve operational receipt wording.
- Approve payment integration model.

# 28. OPEN LEGAL DECISIONS

The following questions require explicit answers before commercial launch.

1. Is Saola Company Limited registered in the appropriate legal form?
2. What PDPC registration category or categories apply?
3. Who will serve as the responsible Data Protection Officer?
4. What is the approved production data hosting location?
5. Will any personal data be transferred outside Tanzania?
6. What approvals are required for the selected hosting and backup arrangement?
7. What data retention periods apply to restaurant transaction records?
8. What exact privacy disclosures are required in the QR ordering flow?
9. Which payment providers are authorized for the intended integrations?
10. Does the proposed payment model create any licensing obligations?
11. What TRA fiscal integration options are available?
12. What obligations apply to restaurants using TamuTap?
13. What specific requirements differ in Tanzania Zanzibar?
14. What legal obligations apply to future international expansion?
15. What breach notification deadlines and procedures apply?
16. What additional regulatory requirements apply to future loyalty and customer profiling features?

# 29. FINAL LEGAL DESIGN PRINCIPLES

TamuTap must follow these principles:

- Privacy must be part of the architecture.
- Collect only necessary personal data.
- Identify the correct legal role for each processing activity.
- Complete required PDPC registration.
- Protect customer information.
- Provide transparent privacy notices.
- Support applicable data subject rights.
- Control international data transfers.
- Use appropriate legal agreements.
- Keep financial records accurate.
- Do not misrepresent operational receipts as TRA fiscal receipts.
- Use authorized payment service providers.
- Review legal requirements before introducing new regulated features.
- Obtain professional legal advice before commercial launch.

# 30. DOCUMENT APPROVAL

| Role | Name | Signature | Date |
|---|---|---|---|
| Product Owner | __________________ | __________________ | __________ |
| Technical Lead | __________________ | __________________ | __________ |
| Legal Adviser | __________________ | __________________ | __________ |
| Data Protection Officer | __________________ | __________________ | __________ |
| Company Representative | __________________ | __________________ | __________ |

---

**END OF DOCUMENT — SS-LGL-020**

**Next Document:** Document 21 — SS-ONB-021: Restaurant Tenant Onboarding, Registration & Account Lifecycle Specification.
