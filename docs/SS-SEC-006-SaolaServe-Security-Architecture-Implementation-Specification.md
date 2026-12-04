
# SAOLASERVE
# SECURITY ARCHITECTURE & IMPLEMENTATION SPECIFICATION

**Document ID:** SS-SEC-006  
**Version:** 1.0  
**Status:** Development Baseline  
**Date:** 18 November 2026  
**Product:** TamuTap — Digital QR Menu & Live POS SaaS

**Related Documents:**
- SS-SRS-001 — Software Requirements Specification
- SS-SATD-002 — System Architecture & Technical Design
- SS-DDD-003 — Database Design Document
- SS-API-004 — API Specification Document
- SS-UIUX-005 — User Interface & User Experience Design Specification

---

# DOCUMENT CONTROL

| Field | Description |
|---|---|
| Document Title | Security Architecture & Implementation Specification |
| Document ID | SS-SEC-006 |
| Version | 1.0 |
| Product | TamuTap |
| Backend | Laravel |
| Database | MySQL |
| Frontend | Bootstrap 5, JavaScript, jQuery |
| Cache and Queue | Redis |
| Realtime | Laravel Reverb |
| Web Server | Nginx |
| Operating System | Ubuntu Server LTS |
| Deployment | VPS / Cloud Infrastructure |
| Primary Market | Tanzania |

---

# 1. INTRODUCTION

## 1.1 Purpose

This document defines the security architecture, security controls, implementation standards and testing procedures required to protect the TamuTap platform.

It establishes minimum security requirements for developers, system administrators, testers and platform operators.

## 1.2 Security Objectives

TamuTap security must protect:

1. Tenant business information.
2. Restaurant and branch information.
3. User accounts and credentials.
4. Customer personal information.
5. Orders and order history.
6. Payments and financial transactions.
7. Restaurant menu and pricing information.
8. Subscription information.
9. Uploaded files and media.
10. Application infrastructure.
11. API integrations.
12. Realtime communication.

## 1.3 Security Principles

The platform must follow:

- Defense in depth.
- Least privilege.
- Secure by default.
- Fail-safe authorization.
- Separation of duties.
- Zero trust for client-supplied identifiers.
- Strong tenant isolation.
- Secure session management.
- Immutable financial history.
- Continuous security testing.
- Privacy by design.

## 1.4 Security Scope

This document covers:

- Authentication.
- Authorization.
- Multi-tenant security.
- Database security.
- API security.
- Input validation.
- Output encoding.
- Session security.
- CSRF and XSS protection.
- SQL injection prevention.
- File upload protection.
- Payment security.
- Webhook security.
- QR token security.
- Realtime security.
- Infrastructure hardening.
- Logging and monitoring.
- Backup protection.
- Incident response.
- Security testing.

---

# 2. SECURITY ARCHITECTURE

## 2.1 Security Architecture Overview

TamuTap must use multiple security layers.

```mermaid
flowchart TD
    A[Customer / Staff / Administrator] --> B[HTTPS / TLS]
    B --> C[Nginx Security Layer]
    C --> D[Laravel Application]
    D --> E[Authentication]
    E --> F[Authorization / RBAC]
    F --> G[Tenant Isolation]
    G --> H[Validation and Business Rules]
    H --> I[Application Services]
    I --> J[(MySQL Database)]
    I --> K[(Redis)]
    I --> L[Laravel Reverb]
    I --> M[Private File Storage]
    I --> N[Payment Integrations]
    O[Audit and Monitoring] -.-> D
    O -.-> J
    O -.-> C
```

## 2.2 Security Boundaries

The following boundaries must be protected:

| Boundary | Security Requirement |
|---|---|
| Browser to server | HTTPS, secure sessions, CSRF protection |
| API to application | Authentication, validation and rate limiting |
| User to tenant | Membership and tenant authorization |
| Tenant to branch | Branch-level authorization |
| Application to database | Restricted database credentials |
| Application to Redis | Private network and authentication |
| Application to files | Access-controlled storage |
| Application to Reverb | Authenticated channel authorization |
| Application to payment provider | Signed requests and verified callbacks |
| Server to backup storage | Encryption and restricted access |

## 2.3 Trust Boundaries

Never trust:

- Tenant IDs supplied by browsers.
- Branch IDs supplied without authorization checks.
- Order totals submitted by clients.
- Payment status submitted by clients.
- QR tokens without server validation.
- Webhook status without signature verification.
- Uploaded file extensions.
- User-generated HTML.
- Realtime event subscriptions without authorization.

---

# 3. THREAT MODEL

## 3.1 Threat Actors

Potential threat actors include:

1. Malicious external users.
2. Unauthorized customers.
3. Compromised restaurant accounts.
4. Malicious or careless employees.
5. Former employees with retained access.
6. Attackers targeting public QR endpoints.
7. Attackers targeting payment integrations.
8. Compromised third-party dependencies.
9. Unauthorized infrastructure users.

## 3.2 Assets

| Asset | Importance |
|---|---|
| User credentials | Critical |
| Tenant data | Critical |
| Financial records | Critical |
| Payment references | High |
| Customer information | High |
| QR tokens | High |
| API tokens | Critical |
| Database backups | Critical |
| Application secrets | Critical |
| Subscription records | High |

## 3.3 Threat Catalogue

| Threat | Potential Impact | Required Control |
|---|---|---|
| SQL Injection | Database compromise | Parameterized queries and validation |
| XSS | Session or data compromise | Output encoding and CSP |
| CSRF | Unauthorized actions | CSRF protection |
| IDOR | Unauthorized record access | Object-level authorization |
| Tenant leakage | Cross-business data exposure | Tenant isolation |
| Privilege escalation | Unauthorized operations | RBAC and policies |
| Brute force | Account compromise | Rate limiting |
| Credential stuffing | Account compromise | Throttling and MFA options |
| QR abuse | Fake or excessive orders | Token controls and rate limits |
| Payment replay | Duplicate payments | Idempotency and provider event deduplication |
| Webhook forgery | Financial manipulation | Signature verification |
| Malicious upload | Server compromise | File validation and storage isolation |
| Session theft | Account takeover | Secure cookies and session controls |
| Backup theft | Data exposure | Encryption and restricted access |
| Realtime leakage | Unauthorized data exposure | Channel authorization |

## 3.4 Security Assessment Method

Use OWASP guidance and risk-based testing.

Recommended references:

- OWASP Top 10.
- OWASP Application Security Verification Standard.
- OWASP API Security Top 10.
- OWASP Cheat Sheet Series.
- OWASP Web Security Testing Guide.

Use the versions applicable to the project's security assessment date and document the versions used.

---

# 4. AUTHENTICATION SECURITY

## 4.1 Authentication Requirements

Authentication must:

- Verify user identity.
- Protect credentials.
- Prevent brute-force attempts.
- Support secure logout.
- Protect sessions.
- Handle inactive accounts.
- Handle suspended tenants.
- Support password recovery.
- Support optional MFA.
- Record relevant security activity.

## 4.2 Password Policy

Minimum requirements:

- Minimum length of 12 characters.
- Allow long passphrases.
- Do not silently truncate passwords.
- Reject known compromised passwords where a suitable mechanism is available.
- Do not require arbitrary periodic password changes without evidence of compromise.
- Do not store plaintext passwords.
- Never log passwords.

## 4.3 Password Hashing

Use Laravel's supported secure password hashing configuration.

Prefer Argon2id when the production PHP environment supports it appropriately, or use a properly configured bcrypt implementation.

Password hashes must never be returned through APIs.

## 4.4 Login Protection

Implement:

- Rate limiting by account and source where appropriate.
- Temporary throttling after repeated failures.
- Generic login failure messages.
- Suspicious login logging.
- Secure password reset.
- Session regeneration after login.

Avoid permanent account lockouts that attackers could exploit to deny service.

## 4.5 Password Reset

Password reset tokens must:

- Be cryptographically random.
- Expire.
- Be single-use.
- Be stored securely.
- Be invalidated after successful use.

After a password reset, provide an option or policy to revoke existing sessions and tokens.

## 4.6 Multi-Factor Authentication

MFA should be considered for:

- Platform Super Administrators.
- Platform Support.
- Restaurant Owners.
- Users with refund or financial administration privileges.

Possible methods:

- TOTP authenticator applications.
- Recovery codes.
- Additional verification for sensitive operations.

MFA must not be implemented using insecure predictable SMS codes.

## 4.7 Authentication Event Logging

Record:

- Successful login.
- Failed login.
- Logout.
- Password reset request.
- Password reset completion.
- Token creation.
- Token revocation.
- MFA activation and deactivation.
- Suspicious authentication activity.

Do not log passwords, reset tokens or complete authentication credentials.

---

# 5. SESSION SECURITY

## 5.1 Cookie Configuration

Production session cookies must use:

- Secure.
- HttpOnly.
- Appropriate SameSite setting.
- Appropriate session domain.
- Restricted path where applicable.

Use HTTPS throughout production.

## 5.2 Session Management

Implement:

- Session ID regeneration after login.
- Session invalidation on logout.
- Session expiration.
- Secure session storage.
- Session revocation after security-sensitive events.
- Protection against session fixation.

## 5.3 Remember Me

Remember-me functionality must use secure, protected persistent authentication mechanisms.

Avoid long-lived unprotected sessions.

## 5.4 Session Monitoring

Record useful session metadata:

- User ID.
- Login time.
- Last activity.
- IP address where appropriate.
- User agent.
- Session revocation time.

Apply privacy and retention controls to this information.

---

# 6. AUTHORIZATION AND RBAC SECURITY

## 6.1 Authorization Model

TamuTap must use role-based access control with granular permissions.

Role names alone must not be treated as sufficient authorization.

## 6.2 Roles

Initial roles:

- Platform Super Admin.
- Platform Support.
- Restaurant Owner.
- Restaurant Manager.
- Branch Manager.
- Cashier.
- Waiter.
- Kitchen Staff.
- Bar Staff.
- Inventory Manager.
- Accountant.
- Auditor.

## 6.3 Permission Naming

Use consistent permission keys.

Examples:

```text
orders.view
orders.create
orders.update
orders.cancel
orders.send_to_kitchen
orders.complete

payments.view
payments.record
payments.refund

menu.view
menu.manage
menu.items.manage

tables.view
tables.manage

staff.view
staff.manage

reports.view
reports.financial.view

branches.view
branches.manage

settings.view
settings.manage

subscriptions.view
subscriptions.manage
```

## 6.4 Authorization Requirements

Every sensitive operation must:

1. Authenticate the user.
2. Resolve tenant context.
3. Validate tenant membership.
4. Validate branch access.
5. Check the required permission.
6. Validate resource ownership.
7. Execute the business operation.
8. Record the appropriate audit event.

## 6.5 Server-Side Enforcement

Hiding buttons is not security.

The backend must reject unauthorized operations even if the client directly calls the endpoint.

## 6.6 Separation of Duties

Consider requiring different permissions for:

- Recording payments.
- Issuing refunds.
- Applying large discounts.
- Closing cashier shifts.
- Managing staff permissions.
- Changing subscription settings.

Sensitive operations should support configurable approval workflows where justified.

---

# 7. MULTI-TENANT SECURITY

## 7.1 Critical Security Requirement

Tenant isolation is a critical security requirement.

A user belonging to Tenant A must never access Tenant B's private data without an explicitly authorized platform-level process.

## 7.2 Tenant Isolation Model

TamuTap initially uses a shared database and shared schema.

All tenant-owned records must be scoped to the correct tenant.

## 7.3 Tenant Resolution

Tenant context must be derived from:

- Authenticated user membership.
- Validated active tenant selection.
- Validated branch selection.
- Secure public QR token resolution for public operations.

Never trust tenant IDs in request bodies.

## 7.4 Global Tenant Scope

Implement reusable tenant-scoping mechanisms.

However, do not rely exclusively on an ORM global scope.

Use defense in depth:

- Tenant middleware.
- Query scopes.
- Policies.
- Explicit service validation.
- Foreign-key relationships.
- Automated tests.

## 7.5 Branch Isolation

A branch-assigned user must not access another branch unless explicitly authorized.

Every branch-owned operation must verify:

- Branch exists.
- Branch belongs to the active tenant.
- User is assigned or has tenant-wide permission.
- Resource belongs to that branch where applicable.

## 7.6 Cross-Tenant Protection

The following must be tested:

- Orders.
- Payments.
- Refunds.
- Menu items.
- Categories.
- Tables.
- QR codes.
- Staff.
- Branches.
- Reports.
- Files.
- Notifications.
- Audit logs.
- Subscriptions.

## 7.7 Background Jobs

Queued jobs must preserve tenant context.

A job must not depend on an unvalidated tenant ID supplied by an external request.

Before processing:

1. Load the referenced resource.
2. Validate its tenant ownership.
3. Validate relevant branch context.
4. Execute the authorized operation.

## 7.8 Platform Support Access

Platform support access must be:

- Explicitly authorized.
- Limited to necessary tasks.
- Logged.
- Time-limited where practical.
- Restricted from unnecessary financial or personal information.

Support access must not become a hidden bypass around tenant isolation.

---

# 8. API SECURITY

## 8.1 General Requirements

All APIs must:

- Use HTTPS in production.
- Validate requests.
- Authenticate protected operations.
- Authorize resources.
- Apply tenant isolation.
- Apply rate limits.
- Return safe errors.
- Use appropriate HTTP methods.
- Prevent mass assignment.
- Protect sensitive responses.

## 8.2 Object-Level Authorization

Every API resource lookup must verify access.

Example:

An authenticated user requesting `/orders/{order}` must only receive the order if it belongs to an authorized tenant and accessible branch.

## 8.3 Mass Assignment

Never pass unrestricted request data directly into model creation or update operations.

Use validated fields and explicit assignment.

## 8.4 API Tokens

API tokens must:

- Have limited abilities.
- Have appropriate expiration policies.
- Be revocable.
- Be stored using secure token hashing mechanisms.
- Never appear in logs.
- Be issued only to authorized users.

## 8.5 Rate Limiting

Protect:

- Login.
- Password recovery.
- Public menu.
- Public order submission.
- Order tracking.
- Payment operations.
- Refunds.
- Uploads.
- Search.
- Sensitive administrative endpoints.

Rate limits should be configured according to actual operational usage.

## 8.6 API Error Handling

Never expose:

- Stack traces.
- SQL queries.
- Database credentials.
- File system paths.
- Internal service secrets.
- Framework debug information.

Production must have debug mode disabled.

---

# 9. INPUT VALIDATION AND OUTPUT SECURITY

## 9.1 Input Validation

Validate all incoming data using Laravel Form Requests or equivalent validation mechanisms.

Validate:

- Data type.
- Length.
- Format.
- Allowed values.
- Relationships.
- Tenant ownership.
- Branch ownership.
- Financial ranges.
- File types.
- Request structure.

## 9.2 SQL Injection Prevention

Use:

- Eloquent ORM.
- Query Builder parameter binding.
- Parameterized database queries.

Avoid concatenating untrusted input into SQL statements.

For dynamic sorting and column selection, use strict allowlists.

## 9.3 Cross-Site Scripting

Prevent XSS through:

- Blade escaped output.
- Context-aware output encoding.
- Safe frontend rendering.
- Sanitization of intentionally supported rich text.
- Avoiding unsafe HTML insertion.
- Content Security Policy.

Do not use untrusted content directly with jQuery `.html()`.

Prefer safe text insertion such as `.text()` for ordinary text.

## 9.4 Cross-Site Request Forgery

Use Laravel CSRF protection for browser session requests.

Do not disable CSRF globally to make AJAX work.

For external webhooks, use their own authentication and signature validation instead of relying on browser CSRF tokens.

## 9.5 Security Headers

Configure appropriate response headers:

- Strict-Transport-Security.
- Content-Security-Policy.
- X-Content-Type-Options: nosniff.
- Referrer-Policy.
- Permissions-Policy.
- Appropriate frame protection through CSP.

Validate CSP against actual application dependencies before enforcement.

Avoid unnecessarily permissive policies such as unrestricted script sources.

---

# 10. DATABASE SECURITY

## 10.1 Database Access

The application must use a dedicated database account.

Do not use the MySQL root account for normal application operations.

## 10.2 Least Privilege

The application database user should receive only the privileges required by the application.

Migration and administration credentials should be separate from routine runtime credentials where practical.

## 10.3 Database Configuration

- Do not expose MySQL publicly.
- Bind MySQL to a private interface or localhost where possible.
- Restrict firewall access.
- Use strong credentials.
- Protect database configuration.
- Disable unnecessary database accounts.
- Apply security updates.
- Monitor access.

## 10.4 Financial Data Integrity

Financial records must be protected against unauthorized modification.

Requirements:

- Use DECIMAL for monetary values.
- Use database transactions.
- Use foreign keys where practical.
- Preserve original payment records.
- Record refunds separately.
- Record financial adjustments.
- Use appropriate transaction locking.
- Audit sensitive financial actions.

## 10.5 Database Encryption

Evaluate encryption at rest for:

- Database storage.
- Backups.
- Sensitive files.
- Provider credentials.

Encryption must be paired with secure key management.

## 10.6 Sensitive Information

Avoid storing unnecessary personal data.

Never store payment card CVV values or raw card credentials.

Use a compliant payment provider for card processing where card payments are implemented.

---

# 11. PAYMENT SECURITY

## 11.1 Financial Integrity

Payment handling is a critical security area.

The backend must calculate and validate:

- Order totals.
- Discounts.
- Taxes.
- Service charges.
- Amount paid.
- Outstanding balance.
- Refundable balance.

## 11.2 Payment Recording

Every payment must record:

- Payment identifier.
- Tenant.
- Branch.
- Order.
- Amount.
- Currency.
- Method.
- Reference.
- Status.
- Receiving user.
- Timestamp.

## 11.3 Duplicate Payment Prevention

Use idempotency keys and database constraints.

Do not rely only on disabling a checkout button.

## 11.4 Refund Security

Refund operations require:

- Permission validation.
- Original payment validation.
- Refundable balance validation.
- Reason.
- Audit record.
- Transaction-safe processing.

A refund must never exceed the refundable amount.

## 11.5 Payment Provider Security

Future integrations must follow each provider's official security requirements.

Controls include:

- Signed requests where supported.
- Callback signature verification.
- Secure credentials.
- Replay protection.
- Duplicate event detection.
- Transaction reconciliation.
- Secure timeout handling.

Never trust a webhook simply because it reports `success`.

## 11.6 Operational Receipts

Standard TamuTap receipts are operational records.

They must not be presented as certified TRA fiscal receipts.

Any fiscal integration must be separately assessed against applicable Tanzanian requirements.

---

# 12. QR CODE AND PUBLIC ENDPOINT SECURITY

## 12.1 QR Token Requirements

QR tokens must:

- Use cryptographically secure random generation.
- Be sufficiently unpredictable.
- Be unique.
- Be revocable.
- Be scoped to a tenant, branch and table as appropriate.
- Avoid exposing internal sequential IDs.

## 12.2 Public QR Requests

Public requests must validate:

- Token existence.
- Token status.
- Branch status.
- Restaurant status.
- Menu availability.
- Product availability.
- Modifier validity.

## 12.3 Public Order Abuse

Protect against:

- Automated spam orders.
- Excessive requests.
- Duplicate submissions.
- Invalid item IDs.
- Invalid modifier selections.
- Manipulated prices.
- Large order payloads.

Use rate limits and sensible request-size limits.

## 12.4 Order Tracking

Tracking tokens must be unpredictable.

Public tracking responses must reveal only information necessary for the customer to follow their order.

Never expose internal staff details, private payment information or other customers' data.

---

# 13. FILE UPLOAD SECURITY

## 13.1 Supported Files

Initial uploads may include:

- Restaurant logos.
- Menu item images.
- Branch images.
- Other explicitly approved business assets.

## 13.2 Validation

Validate:

- MIME type.
- File extension.
- File size.
- Image dimensions where appropriate.
- File content.

Do not trust the browser-provided MIME type alone.

## 13.3 Storage

- Use generated filenames.
- Store files in controlled directories.
- Prevent execution of uploaded files.
- Use private storage for sensitive documents.
- Separate tenant-owned files logically.
- Restrict direct access to private files.

## 13.4 Image Processing

Where appropriate:

- Re-encode images.
- Strip unnecessary metadata.
- Resize large images.
- Generate thumbnails.
- Compress files.

## 13.5 Download Security

Private file downloads must pass authorization checks.

Never allow a tenant to access another tenant's private uploads through guessed filenames.

---

# 14. REALTIME AND WEBSOCKET SECURITY

## 14.1 Realtime Technology

TamuTap uses Laravel Reverb and Laravel Echo.

## 14.2 Channel Authorization

Private channels must validate:

- User authentication.
- Tenant membership.
- Branch assignment.
- Resource ownership.
- Required permissions.

## 14.3 Sensitive Event Data

Broadcast only the information needed by the receiving interface.

Do not broadcast:

- Password information.
- Authentication tokens.
- Provider secrets.
- Unnecessary customer personal information.
- Full payment credentials.

## 14.4 Public Channels

Public channels must be carefully restricted.

Order tracking channels must use secure, unpredictable identifiers and return only customer-appropriate information.

## 14.5 Reconnection

After reconnecting:

- Revalidate the authenticated context.
- Refresh current state through APIs.
- Reconcile missed updates.
- Resume authorized subscriptions.

---

# 15. REDIS AND QUEUE SECURITY

## 15.1 Redis Access

Redis must not be publicly exposed.

Use:

- Private networking.
- Firewall restrictions.
- Authentication or access controls supported by the deployment.
- Secure configuration.
- Appropriate separation of environments.

## 15.2 Queue Security

Jobs must:

- Validate referenced resources.
- Preserve tenant context.
- Avoid sensitive payloads where possible.
- Use retry policies.
- Avoid unsafe duplicate financial operations.
- Log failures safely.

## 15.3 Failed Jobs

Failed jobs must be monitored.

Do not expose sensitive serialized job data through public administration interfaces.

---

# 16. INFRASTRUCTURE SECURITY

## 16.1 Server Baseline

Recommended production environment:

- Supported Ubuntu LTS.
- Nginx.
- Supported PHP release compatible with the Laravel version.
- MySQL.
- Redis.
- Laravel queue workers.
- Laravel Reverb.
- HTTPS certificates.
- Firewall.
- Monitoring.
- Offsite backups.

## 16.2 Operating System Hardening

Requirements:

- Apply security updates.
- Remove unnecessary packages and services.
- Disable unnecessary ports.
- Use non-root deployment operations.
- Restrict SSH access.
- Use SSH keys where practical.
- Disable password-based SSH where operationally appropriate.
- Restrict administrator accounts.
- Monitor authentication activity.

## 16.3 Firewall

Expose only required ports.

Typical public ports:

| Port | Purpose |
|---|---|
| 80 | HTTP redirect to HTTPS |
| 443 | HTTPS |
| 22 | SSH, restricted by policy |

MySQL, Redis and internal service ports must not be publicly accessible.

## 16.4 Nginx Security

Configure:

- TLS.
- Security headers.
- Request size limits.
- Rate limiting where appropriate.
- Protected application paths.
- Restricted access to hidden files.
- Safe static file handling.
- PHP-FPM socket or private upstream access.

## 16.5 PHP Security

- Disable unnecessary dangerous features where compatible.
- Keep PHP updated.
- Disable production error display.
- Restrict file access where practical.
- Configure upload limits.
- Use secure session settings.
- Monitor PHP-FPM.

## 16.6 Secrets Management

Secrets include:

- APP_KEY.
- Database passwords.
- Mail credentials.
- Payment provider secrets.
- API tokens.
- Reverb credentials.
- Backup encryption keys.

Never commit secrets to Git.

Use protected environment configuration or a suitable secrets manager.

Restrict access to production secrets.

---

# 17. DEPENDENCY AND SOFTWARE SUPPLY CHAIN SECURITY

## 17.1 Dependency Management

Keep dependencies updated.

Review:

- Laravel packages.
- Composer dependencies.
- JavaScript packages.
- Frontend libraries.
- Server packages.

## 17.2 Security Scanning

Use appropriate tools:

- Composer audit.
- npm audit where npm dependencies exist.
- Dependency review.
- Static analysis.
- Secret scanning.
- Vulnerability scanning.

## 17.3 Dependency Policy

Do not install unnecessary packages.

Before adding a dependency, evaluate:

- Maintenance status.
- Security history.
- License.
- Compatibility.
- Package reputation.
- Actual project need.

## 17.4 Deployment Integrity

Production deployment must use controlled source code and approved dependency versions.

Do not deploy unreviewed code directly to production.

---

# 18. LOGGING, AUDIT AND MONITORING

## 18.1 Security Logging

Log relevant events:

- Authentication failures.
- Suspicious access.
- Permission failures.
- Tenant context failures.
- Sensitive administrative actions.
- Payment operations.
- Refund operations.
- QR revocation.
- Webhook verification failures.
- File upload rejection.
- Application security errors.

## 18.2 Audit Log Fields

Suggested fields:

| Field | Description |
|---|---|
| id | Audit identifier |
| tenant_id | Tenant context |
| branch_id | Branch context |
| user_id | Acting user |
| event | Event name |
| entity_type | Affected resource type |
| entity_id | Affected resource |
| description | Event description |
| before | Previous state where appropriate |
| after | New state where appropriate |
| ip_address | Source address where appropriate |
| user_agent | Client information |
| created_at | Timestamp |

## 18.3 Sensitive Data Exclusion

Never log:

- Passwords.
- Full access tokens.
- Payment provider secrets.
- Raw card credentials.
- Password reset tokens.
- Complete authentication cookies.

## 18.4 Monitoring

Monitor:

- Failed logins.
- Repeated authorization failures.
- Unexpected tenant access attempts.
- Abnormal public order volume.
- Payment failures.
- Webhook signature failures.
- Queue failures.
- Database availability.
- Disk space.
- Server resource utilization.
- Backup failures.

## 18.5 Alerting

Important alerts should notify authorized technical operators.

Do not expose security alerts to unauthorized restaurant users.

---

# 19. BACKUP AND DISASTER RECOVERY SECURITY

## 19.1 Backup Requirements

Backups must include:

- Database.
- Application files where appropriate.
- Uploaded media.
- Required configuration.
- Deployment documentation.

## 19.2 Backup Protection

- Encrypt sensitive backups.
- Restrict access.
- Store backups separately from production.
- Protect encryption keys.
- Apply retention policies.
- Monitor backup jobs.

## 19.3 Restore Testing

Perform scheduled restoration tests.

Verify:

- Database integrity.
- Order consistency.
- Payment history.
- Uploaded files.
- Tenant relationships.
- Application startup.

## 19.4 Recovery Objectives

Initial planning targets:

- RPO: 24 hours.
- RTO: 4–8 hours.

These are proposed targets, not guarantees.

The actual RPO depends on backup frequency and recovery architecture.

---

# 20. PRIVACY AND TANZANIA COMPLIANCE

## 20.1 Personal Information

TamuTap may process:

- Customer names.
- Phone numbers.
- Staff information.
- User email addresses.
- Login activity.
- Business contact information.
- Transaction-related information.

## 20.2 Privacy Requirements

The product must establish:

- Privacy notices.
- Purpose limitation.
- Data minimization.
- Appropriate access control.
- Retention schedules.
- Secure processing.
- Data subject request procedures.
- Breach response.
- Vendor and processor responsibilities.

## 20.3 Tanzania Legal Review

Before production deployment, assess applicable requirements under Tanzania's Personal Data Protection Act and relevant regulations.

Verify current obligations with the Personal Data Protection Commission, including:

- Controller and processor responsibilities.
- Registration requirements.
- Data processing requirements.
- Data subject rights.
- Cross-border data transfers.
- Retention.
- Breach notification.
- Security safeguards.

Do not assume that operating a SaaS automatically satisfies these obligations.

Obtain appropriate legal or regulatory advice where necessary.

## 20.4 Tenant Responsibilities

Define whether TamuTap acts as a data processor for restaurant customer information and how restaurant tenants act as controllers or otherwise responsible parties under applicable law.

Document responsibilities contractually.

---

# 21. SECURITY TESTING

## 21.1 Testing Categories

Security testing must include:

1. Authentication testing.
2. Authorization testing.
3. Tenant isolation testing.
4. API security testing.
5. Input validation testing.
6. XSS testing.
7. CSRF testing.
8. SQL injection testing.
9. File upload testing.
10. Payment security testing.
11. Webhook testing.
12. Realtime security testing.
13. Infrastructure testing.
14. Dependency scanning.
15. Backup restoration testing.

## 21.2 Tenant Isolation Test Scenarios

Create Tenant A and Tenant B.

Test:

- Tenant A cannot view Tenant B orders.
- Tenant A cannot update Tenant B menu items.
- Tenant A cannot access Tenant B payments.
- Tenant A cannot retrieve Tenant B staff.
- Tenant A cannot access Tenant B reports.
- Tenant A cannot download Tenant B private files.
- Tenant A cannot subscribe to Tenant B private channels.
- Tenant A cannot use Tenant B QR tokens to access private management data.

All tests must fail safely.

## 21.3 Authorization Test Scenarios

Verify:

- Cashier cannot issue refunds without permission.
- Kitchen staff cannot modify payment records.
- Waiter cannot manage subscriptions.
- Branch manager cannot access unauthorized branches.
- Restaurant owner cannot access another tenant.
- Platform support cannot exceed assigned privileges.

## 21.4 Payment Security Tests

Verify:

- Duplicate payment requests are rejected or safely replayed.
- Invalid payment amounts are rejected.
- Refunds cannot exceed the refundable amount.
- Unauthorized refunds are rejected.
- Forged webhook callbacks are rejected.
- Replayed webhook events are not processed twice.

## 21.5 Recommended Tools

- OWASP ZAP.
- Burp Suite.
- Composer audit.
- Static analysis.
- PHPUnit or Pest.
- Laravel feature tests.
- k6.
- Nmap for authorized infrastructure assessment.
- Server log analysis.

All testing must be performed against systems the organization owns or is explicitly authorized to assess.

---

# 22. INCIDENT RESPONSE

## 22.1 Purpose

Define how TamuTap responds to suspected security incidents.

## 22.2 Incident Types

Examples:

- Unauthorized account access.
- Cross-tenant data exposure.
- Payment manipulation.
- Database compromise.
- Stolen API token.
- Malicious file upload.
- Server compromise.
- Data loss.
- Unauthorized administrator activity.

## 22.3 Response Stages

```mermaid
flowchart TD
    A[Security Alert] --> B[Identify and Classify]
    B --> C[Contain Incident]
    C --> D[Investigate]
    D --> E[Eradicate Threat]
    E --> F[Recover Services]
    F --> G[Validate Integrity]
    G --> H[Document and Review]
```

## 22.4 Immediate Actions

Depending on the incident:

- Disable compromised accounts.
- Revoke exposed tokens.
- Restrict affected services.
- Preserve evidence.
- Rotate exposed credentials.
- Block malicious access.
- Protect backups.
- Notify responsible management.
- Assess tenant and customer impact.

## 22.5 Data Breach Assessment

Assess:

- Data affected.
- Tenants affected.
- Individuals affected.
- Information exposed.
- Duration.
- Likely consequences.
- Applicable notification obligations.

Follow applicable legal and regulatory reporting requirements.

## 22.6 Post-Incident Review

Document:

- Root cause.
- Timeline.
- Impact.
- Containment.
- Recovery.
- Lessons learned.
- Corrective actions.
- Security control improvements.

---

# 23. SECURITY CONFIGURATION BASELINE

## 23.1 Production Configuration

Recommended baseline:

```env
APP_ENV=production
APP_DEBUG=false
APP_URL=https://saolaserve.co.tz

SESSION_SECURE_COOKIE=true
SESSION_HTTP_ONLY=true

LOG_LEVEL=warning
```

Actual environment variables must be checked against the selected Laravel version.

Never copy example values into production without reviewing the full configuration.

## 23.2 Laravel Security Checklist

- [ ] Production debug mode disabled.
- [ ] Secure application key configured.
- [ ] Database credentials protected.
- [ ] Session cookies secured.
- [ ] CSRF protection enabled.
- [ ] Password hashing configured.
- [ ] Authentication throttling enabled.
- [ ] Policies implemented.
- [ ] Tenant middleware implemented.
- [ ] Branch access enforced.
- [ ] API rate limits configured.
- [ ] Upload validation implemented.
- [ ] Security headers configured.
- [ ] Webhook verification implemented when integrations exist.
- [ ] Sensitive logs excluded.
- [ ] Dependencies reviewed.

## 23.3 Server Security Checklist

- [ ] Firewall enabled.
- [ ] SSH access restricted.
- [ ] MySQL not publicly exposed.
- [ ] Redis not publicly exposed.
- [ ] HTTPS enabled.
- [ ] TLS configuration reviewed.
- [ ] Security updates applied.
- [ ] Backups encrypted.
- [ ] Monitoring enabled.
- [ ] Production secrets protected.
- [ ] Unnecessary services disabled.

---

# 24. SECURITY ACCEPTANCE CRITERIA

| ID | Acceptance Criterion |
|---|---|
| SEC-001 | Authentication is implemented securely |
| SEC-002 | Passwords are securely hashed |
| SEC-003 | Login attempts are rate-limited |
| SEC-004 | Session security controls are enabled |
| SEC-005 | Password reset tokens are protected |
| SEC-006 | Role-based authorization is enforced |
| SEC-007 | Branch access is validated |
| SEC-008 | Tenant isolation is enforced |
| SEC-009 | Cross-tenant tests pass |
| SEC-010 | API object-level authorization is enforced |
| SEC-011 | SQL injection protections are implemented |
| SEC-012 | XSS protections are implemented |
| SEC-013 | CSRF protection is enabled |
| SEC-014 | Security headers are configured |
| SEC-015 | File uploads are validated |
| SEC-016 | Private files require authorization |
| SEC-017 | Payment recording is transaction-safe |
| SEC-018 | Duplicate payment processing is prevented |
| SEC-019 | Refund authorization is enforced |
| SEC-020 | QR tokens are secure and revocable |
| SEC-021 | Realtime channels are authorized |
| SEC-022 | Webhook verification is implemented when applicable |
| SEC-023 | Sensitive actions are audited |
| SEC-024 | Secrets are not committed to source control |
| SEC-025 | Production debug mode is disabled |
| SEC-026 | Database and Redis access are restricted |
| SEC-027 | Backups are protected |
| SEC-028 | Backup restoration is tested |
| SEC-029 | Dependency security checks are performed |
| SEC-030 | Incident response procedures are documented |

---

# 25. SECURITY IMPLEMENTATION ROADMAP

## Phase 1: Foundation

- Secure Laravel configuration.
- HTTPS.
- Authentication.
- Password policy.
- Session protection.
- Secrets management.

## Phase 2: Access Control

- RBAC.
- Policies.
- Tenant context.
- Branch access.
- Resource authorization.

## Phase 3: Application Protection

- Input validation.
- XSS prevention.
- CSRF.
- SQL injection prevention.
- File upload controls.
- API rate limiting.

## Phase 4: Financial Security

- Payment integrity.
- Refund permissions.
- Idempotency.
- Transaction locking.
- Financial audit logs.

## Phase 5: Infrastructure Security

- Firewall.
- SSH hardening.
- MySQL restrictions.
- Redis restrictions.
- Backup encryption.
- Monitoring.

## Phase 6: Testing and Operations

- Security testing.
- Dependency scanning.
- Tenant isolation testing.
- Incident response preparation.
- Backup restoration testing.
- Production security review.

---

# 26. FINAL SECURITY PRINCIPLES

TamuTap must treat security as a core product requirement rather than a final deployment activity.

The most critical security priorities are:

1. Prevent cross-tenant data access.
2. Protect authentication credentials.
3. Enforce granular authorization.
4. Protect financial transactions.
5. Prevent unauthorized refunds.
6. Secure public QR ordering.
7. Protect private files.
8. Secure APIs and realtime communication.
9. Protect production infrastructure.
10. Maintain reliable backups and incident response procedures.

Every new feature must undergo a security review before production release.

No feature should bypass tenant isolation, authorization policies, validation or audit requirements for implementation convenience.

---

# 27. DOCUMENT APPROVAL

| Role | Responsibility |
|---|---|
| Product Owner | Approves security requirements |
| Technical Lead | Approves security architecture |
| Backend Developer | Implements application controls |
| Infrastructure Administrator | Implements server controls |
| QA Engineer | Executes security tests |
| Security Reviewer | Reviews security findings |

---

# END OF DOCUMENT

**Document ID:** SS-SEC-006  
**Document Title:** Security Architecture & Implementation Specification  
**Product:** TamuTap
