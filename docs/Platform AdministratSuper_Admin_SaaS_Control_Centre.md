
# SS-ADM-023 — Platform Administration, Super Admin & SaaS Control Centre Specification

**Product:** TamuTap  
**Document ID:** SS-ADM-023  
**Document Title:** Platform Administration, Super Admin & SaaS Control Centre Specification  
**Version:** 1.0  
**Status:** Proposed  
**Prepared:** 18 November 2026  
**Classification:** System and Technical Specification  
**Related Documents:** SS-SRS-001 through SS-BIL-022

---

# 1. INTRODUCTION

## 1.1 Purpose

This document defines the requirements for the TamuTap Platform Administration module.

The module provides authorized TamuTap personnel with a centralized interface for managing the SaaS platform.

Platform administrators must be able to manage:

- Restaurant tenants.
- Restaurant branches.
- Platform users.
- Tenant owners.
- Subscription plans.
- Subscription accounts.
- Billing and payments.
- Support requests.
- Platform configurations.
- Feature availability.
- System announcements.
- Security events.
- Audit logs.
- Integration configurations.
- Platform health.
- Usage analytics.

## 1.2 Objectives

The main objectives are:

1. Centralize SaaS administration.
2. Provide visibility into tenant activity.
3. Simplify tenant onboarding and support.
4. Manage subscriptions and platform revenue.
5. Control platform-wide configuration.
6. Protect tenant data through strict access control.
7. Monitor application health.
8. Provide an auditable administration environment.
9. Reduce operational overhead.
10. Support future expansion to multiple countries.

## 1.3 Scope

This module is for TamuTap platform operators.

It is not the restaurant management dashboard.

Restaurant owners and their employees must use their own tenant dashboards.

## 1.4 Administrative Interfaces

TamuTap will have three primary interfaces:

| Interface | Users | Purpose |
|---|---|---|
| Platform Admin | TamuTap internal team | Manage the entire SaaS |
| Restaurant Admin | Restaurant owners/managers | Manage restaurant operations |
| Staff Interface | Cashiers, waiters, kitchen staff | Perform assigned operational tasks |

The platform admin must be logically separated from tenant-facing administration.

---

# 2. PLATFORM ADMIN ARCHITECTURE

## 2.1 Architecture Overview

The platform administration module will be part of the existing Laravel modular monolith.

It will use the same application and database infrastructure while enforcing separate authorization boundaries.

Suggested URL:

`https://app.saolaserve.com/platform`

This is an illustrative URL. Final domain configuration is a deployment decision.

## 2.2 Main Components

1. Platform dashboard.
2. Tenant management.
3. User management.
4. Branch oversight.
5. Subscription management.
6. Billing administration.
7. Payment verification.
8. Support centre.
9. Feature management.
10. Platform settings.
11. Integration management.
12. Notification management.
13. Security centre.
14. Audit centre.
15. System monitoring.
16. Reports and analytics.

## 2.3 Administrative Access

Only explicitly authorized platform users can access platform administration.

A normal restaurant user must never gain platform privileges by changing a URL, request parameter, session value, or tenant role.

Use dedicated platform roles and permissions.

---

# 3. PLATFORM ADMIN ROLES AND PERMISSIONS

## 3.1 Platform Roles

Suggested roles:

### 1. Super Administrator

Full platform administration authority.

Responsibilities:

- Manage platform administrators.
- Configure global settings.
- Manage tenants.
- Manage plans.
- Manage subscriptions.
- Manage billing.
- Manage integrations.
- View security and audit records.
- Configure feature flags.

### 2. Platform Administrator

General platform operations.

Responsibilities:

- Manage tenant accounts.
- Review tenant activity.
- Manage onboarding.
- Handle account lifecycle operations.
- Review platform reports.

### 3. Platform Support Agent

Customer support responsibilities.

Responsibilities:

- Search tenants.
- View authorized tenant information.
- Review support requests.
- Troubleshoot tenant issues.
- Create support notes.
- Escalate technical issues.

Support agents must not automatically receive financial or unrestricted data access.

### 4. Finance Administrator

Financial operations.

Responsibilities:

- Review subscription invoices.
- Verify manual payments.
- Review payment history.
- Manage approved refunds.
- Reconcile payments.
- View financial reports.

### 5. Technical Administrator

Infrastructure and technical operations.

Responsibilities:

- Monitor system health.
- Review integration failures.
- View technical logs.
- Manage technical configurations.
- Monitor queues and realtime services.

### 6. Auditor / Read-Only Administrator

Read-only access to approved platform information.

Responsibilities:

- Review audit logs.
- Review financial history.
- Review administrative changes.
- Generate authorized reports.

## 3.2 Permission Keys

Suggested permissions:

**Dashboard**
- platform.dashboard.view
- platform.analytics.view

**Tenants**
- platform.tenants.view
- platform.tenants.create
- platform.tenants.update
- platform.tenants.verify
- platform.tenants.suspend
- platform.tenants.reactivate
- platform.tenants.close
- platform.tenants.export

**Users**
- platform.users.view
- platform.users.create
- platform.users.update
- platform.users.disable
- platform.users.reset_password
- platform.users.manage_roles

**Subscriptions**
- platform.subscriptions.view
- platform.subscriptions.manage
- platform.subscriptions.cancel

**Billing**
- platform.billing.view
- platform.billing.invoices.manage
- platform.billing.payments.verify
- platform.billing.refunds.approve
- platform.billing.reconciliation.view

**Plans**
- platform.plans.view
- platform.plans.create
- platform.plans.update
- platform.plans.archive

**Support**
- platform.support.view
- platform.support.create
- platform.support.assign
- platform.support.resolve
- platform.support.escalate

**Settings**
- platform.settings.view
- platform.settings.update

**Security**
- platform.security.view
- platform.security.manage

**Audit**
- platform.audit.view
- platform.audit.export

**Integrations**
- platform.integrations.view
- platform.integrations.manage

**System Monitoring**
- platform.system.view
- platform.system.manage

Sensitive permissions must be granted explicitly.

---

# 4. PLATFORM DASHBOARD

## 4.1 Purpose

The dashboard gives the platform team an overview of the entire SaaS business.

It must answer:

- How many restaurants are registered?
- How many are active?
- How many are currently on trial?
- How many subscriptions are overdue?
- How many businesses joined recently?
- How much subscription revenue has been collected?
- How many payments are awaiting verification?
- Are critical platform services operating normally?
- Are there unresolved support issues?

## 4.2 Dashboard Metrics

### Tenant Metrics

- Total registered tenants.
- Active tenants.
- Pending verification.
- Onboarding tenants.
- Trialing tenants.
- Suspended tenants.
- Cancelled tenants.
- Newly registered tenants.

### Subscription Metrics

- Active subscriptions.
- Trial subscriptions.
- Past-due subscriptions.
- Cancelled subscriptions.
- Expired subscriptions.
- Plan distribution.
- Upcoming renewals.

### Financial Metrics

Integrate with SS-BIL-022.

- Monthly recurring revenue.
- Annual recurring revenue.
- Total invoiced.
- Total collected.
- Outstanding invoices.
- Pending payment verification.
- Failed payments.
- Refunds.

Clearly distinguish invoiced amounts from money actually received.

### Operational Metrics

- Orders processed across the platform.
- Active branches.
- Active staff accounts.
- QR menu visits, where tracked.
- Realtime connections.
- Queue backlog.
- Failed background jobs.
- Integration errors.

### System Health

- Application status.
- Database connectivity.
- Redis status.
- Queue worker status.
- Reverb status.
- Storage availability.
- Recent application errors.
- Backup status.

System health indicators must reflect real monitoring results, not static green labels.

## 4.3 Dashboard Filters

Allow authorized users to filter metrics by:

- Date range.
- Subscription plan.
- Tenant status.
- Subscription status.
- Restaurant category.
- Region.
- Payment method.

Regional information should use tenant-supplied business addresses and configured geographic fields.

## 4.4 Dashboard Layout

Suggested interface:

1. Top navigation.
2. Sidebar navigation.
3. KPI cards.
4. Revenue chart.
5. Tenant growth chart.
6. Subscription distribution.
7. Pending payments.
8. Recent registrations.
9. Recent administrative activity.
10. System health summary.

Use Bootstrap 5, responsive cards, Chart.js where appropriate, and AJAX-powered filtering.

---

# 5. TENANT MANAGEMENT

## 5.1 Tenant Directory

The platform team must be able to search and manage all restaurant tenants.

Display:

- Business name.
- Tenant code.
- Tenant slug.
- Owner.
- Email.
- Phone.
- Restaurant category.
- Region.
- Registration date.
- Tenant status.
- Subscription plan.
- Subscription status.
- Number of branches.
- Last activity.

## 5.2 Tenant Search

Support searching by:

- Business name.
- Tenant code.
- Owner name.
- Email.
- Phone.
- Slug.
- Subscription plan.
- Status.
- Region.

Search results must be paginated.

## 5.3 Tenant Details

Each tenant should have a detailed administration page.

Suggested tabs:

1. Overview.
2. Business profile.
3. Owner and users.
4. Branches.
5. Subscription.
6. Billing.
7. Usage.
8. Support history.
9. Activity.
10. Security.
11. Notes.

## 5.4 Tenant Administrative Actions

Authorized administrators may:

- Edit approved business profile information.
- Review onboarding status.
- Verify business details where required.
- Change tenant lifecycle status.
- Suspend tenant access.
- Reactivate eligible tenants.
- View subscription details.
- Review billing history.
- Review support history.
- Export permitted tenant data.

Every sensitive action requires an audit record.

## 5.5 Tenant Suspension

Before suspension:

1. Administrator selects tenant.
2. System displays current tenant and subscription status.
3. Administrator selects suspension reason.
4. Administrator provides explanation.
5. System requests confirmation.
6. System checks required permissions.
7. System performs suspension.
8. System records the action.
9. Tenant receives notification.

Possible reasons:

- Outstanding subscription payments.
- Suspected abuse.
- Security incident.
- Violation of platform terms.
- Tenant-requested suspension.
- Administrative investigation.

Suspension must not delete restaurant data.

## 5.6 Tenant Reactivation

Reactivation requires:

- Valid authorization.
- Resolution of suspension conditions where applicable.
- Status validation.
- Audit record.
- Tenant notification.

Subscription and tenant lifecycle statuses must remain separate.

---

# 6. PLATFORM USER MANAGEMENT

## 6.1 Platform User Directory

Display:

- Name.
- Email.
- Phone.
- Role.
- Account status.
- Last login.
- MFA status.
- Creation date.

## 6.2 Platform Administrator Creation

Only authorized administrators can create platform administrator accounts.

Workflow:

1. Enter user details.
2. Assign platform role.
3. Validate email.
4. Send invitation.
5. User activates account.
6. User sets password.
7. MFA setup is required according to platform policy.
8. Activation is logged.

## 6.3 Account Controls

Authorized administrators can:

- Disable accounts.
- Reactivate accounts.
- Revoke sessions.
- Reset access through a secure process.
- Change roles.
- Review login history.

Administrators must not view existing user passwords.

Password reset must use a secure reset process.

## 6.4 Platform MFA

MFA should be required for:

- Super Administrators.
- Finance Administrators.
- Technical Administrators.
- Other privileged roles according to security policy.

Support secure recovery procedures.

---

# 7. BRANCH OVERSIGHT

The platform team may view branch information across tenants.

Branch information includes:

- Branch name.
- Parent tenant.
- Location.
- Branch manager.
- Number of tables.
- Number of staff.
- Operational status.
- Creation date.

Platform administrators should not routinely manage restaurant tables, menus, or orders on behalf of the restaurant.

Such access must be justified and audited.

---

# 8. SUBSCRIPTION AND BILLING ADMINISTRATION

This section integrates with SS-BIL-022.

Platform finance users should be able to:

- View subscriptions.
- Review subscription changes.
- Review invoices.
- Verify manual payments.
- Review failed payments.
- Approve refunds.
- Review outstanding balances.
- Review payment reconciliation.
- Generate financial reports.

## 8.1 Subscription Administration

Administrative actions:

- Change eligible subscription status.
- Extend a trial with a recorded reason.
- Apply an approved plan change.
- Correct an incorrectly configured billing date.
- Schedule cancellation.
- Reactivate an eligible subscription.

The system must preserve subscription history.

## 8.2 Financial Restrictions

Platform support agents must not automatically have access to:

- Payment verification.
- Refund approval.
- Financial adjustments.
- Invoice voiding.
- Plan pricing changes.

Apply separation of duties.

---

# 9. SUPPORT CENTRE

## 9.1 Purpose

The Support Centre allows TamuTap to manage customer issues.

Support requests may originate from:

- Restaurant owners.
- Restaurant managers.
- Platform monitoring.
- Internal platform staff.

## 9.2 Support Ticket Information

Each ticket should contain:

- Ticket number.
- Tenant.
- Requester.
- Subject.
- Description.
- Category.
- Priority.
- Status.
- Assigned agent.
- Creation date.
- Last update.
- Resolution date.

## 9.3 Ticket Categories

- Account and login.
- Subscription and billing.
- POS problems.
- QR menu.
- Orders.
- Kitchen display.
- Printing.
- Payments.
- Staff management.
- Reports.
- Integration issues.
- Feature requests.
- Security incidents.
- General inquiries.

## 9.4 Ticket Priorities

| Priority | Description |
|---|---|
| Critical | Platform-wide outage or severe security incident |
| High | Major tenant operation affected |
| Medium | Important feature malfunction |
| Low | General question or minor issue |

## 9.5 Ticket Statuses

- Open.
- Assigned.
- In Progress.
- Waiting for Customer.
- Escalated.
- Resolved.
- Closed.

## 9.6 Support Workflow

1. Tenant submits request.
2. System generates ticket number.
3. Ticket enters support queue.
4. Agent reviews the issue.
5. Agent assigns priority.
6. Agent investigates.
7. Agent records updates.
8. Agent escalates if necessary.
9. Resolution is communicated.
10. Ticket is closed.

## 9.7 Support Notes

Internal notes must be distinguishable from customer-visible messages.

Sensitive information must not be included in ordinary support notes.

## 9.8 Support Service Targets

Proposed targets for initial operations:

| Priority | Initial response target |
|---|---|
| Critical | 30 minutes |
| High | 2 business hours |
| Medium | 1 business day |
| Low | 2 business days |

These are proposed operational targets, not contractual guarantees.

---

# 10. CONTROLLED SUPPORT ACCESS TO TENANT ACCOUNTS

## 10.1 Purpose

Support staff may occasionally need to inspect a tenant environment to troubleshoot problems.

This creates a significant security risk and must be controlled.

## 10.2 Recommended Approach

Do not allow unrestricted impersonation.

Use a controlled support-access mechanism.

The workflow should require:

1. Authorized support agent.
2. Tenant selection.
3. Access reason.
4. Required permissions.
5. Duration selection.
6. Approval when the action is sensitive.
7. Access activation.
8. Visible support-access indicator.
9. Automatic expiration.
10. Complete audit record.

## 10.3 Restrictions

Support access must:

- Be read-only by default.
- Be limited to the selected tenant.
- Have a short configurable expiry.
- Avoid revealing passwords.
- Avoid exposing payment credentials.
- Be revocable immediately.
- Record every accessed sensitive resource.
- Clearly identify the support session.

Write operations should require additional authorization.

Platform staff must never use a tenant's password or secretly impersonate its owner.

---

# 11. PLATFORM CONFIGURATION MANAGEMENT

## 11.1 General Settings

Manage:

- Platform name.
- Logo.
- Support email.
- Support phone.
- Default language.
- Default currency.
- Default timezone.
- Public website URL.
- Application URL.
- Terms of service URL.
- Privacy policy URL.

## 11.2 Regional Settings

Initial market configuration:

- Country: Tanzania.
- Default currency: TZS.
- Default timezone: Africa/Dar_es_Salaam.
- Languages: English and Kiswahili.

Future expansion may introduce country-specific settings.

## 11.3 Business Settings

- Trial duration.
- Default billing interval.
- Grace-period duration.
- Registration availability.
- Public plan visibility.
- Tenant verification policy.
- Default tenant limits.

## 11.4 Email and Notification Settings

- Email provider.
- Sender name.
- Sender address.
- SMS provider.
- SMS sender ID.
- Notification templates.
- Notification delivery settings.

Secrets must be encrypted and must never be returned in API responses.

## 11.5 Maintenance Mode

Platform administrators may enable maintenance mode.

Requirements:

- Show a maintenance message.
- Allow designated platform administrators access.
- Preserve health-check endpoints where appropriate.
- Prevent new business transactions when required.
- Avoid interrupting financial transactions midway.
- Notify tenants before planned maintenance.

Maintenance mode must be implemented carefully so it does not create partially completed orders or billing operations.

---

# 12. FEATURE FLAGS AND PLATFORM MODULE CONTROL

## 12.1 Purpose

Feature flags allow controlled activation of features without deploying a new application version.

Examples:

- Inventory management.
- Advanced reports.
- WhatsApp notifications.
- API access.
- Reservations.
- Loyalty.
- Multi-branch management.
- AI analytics.

## 12.2 Feature Flag Scope

Flags may apply to:

- Entire platform.
- Specific subscription plans.
- Individual tenants.
- Specific environments.

## 12.3 Feature Flag Data

Suggested table: `feature_flags`

Fields:

- id
- name
- key
- description
- default_enabled
- environment
- created_at
- updated_at

Suggested table: `feature_flag_assignments`

Fields:

- id
- feature_flag_id
- scope_type
- scope_id
- enabled
- configuration
- effective_from
- effective_until
- created_at

## 12.4 Security

Feature flags must not replace authorization.

A feature being enabled does not mean every user can access it.

Always check both:

1. Feature entitlement.
2. User permission.

---

# 13. SYSTEM ANNOUNCEMENTS

Platform administrators should publish announcements.

Examples:

- Scheduled maintenance.
- New feature release.
- Temporary service interruption.
- Billing policy updates.
- Security advisories.
- General product announcements.

Announcement fields:

- Title.
- Content.
- Language.
- Announcement type.
- Target audience.
- Publication date.
- Expiration date.
- Status.

Target audiences:

- All tenants.
- Selected plans.
- Selected tenants.
- Selected regions.
- Platform administrators only.

Announcements must be integrated with SS-NOT-015.

---

# 14. INTEGRATION MANAGEMENT

This module integrates with SS-INT-016.

Platform administrators may manage:

- Payment provider configurations.
- Email providers.
- SMS providers.
- Storage services.
- Webhook configurations.
- External integration health.

Each integration should display:

- Provider name.
- Integration type.
- Enabled status.
- Environment.
- Last successful request.
- Last failure.
- Error count.
- Connection status.

Credentials must be encrypted at rest.

The platform interface must mask secrets and must not expose them after saving.

Tenant-specific credentials and platform-wide credentials must be clearly separated.

---

# 15. SECURITY CENTRE

## 15.1 Security Dashboard

Display:

- Failed login attempts.
- Suspicious login patterns.
- Privileged account changes.
- MFA status.
- Recent account lockouts.
- Security incidents.
- Unusual API activity.
- Webhook verification failures.
- Administrative access events.

## 15.2 Security Actions

Authorized administrators may:

- Disable compromised platform accounts.
- Revoke user sessions.
- Review suspicious activity.
- Disable compromised integrations.
- Review security incidents.
- Initiate incident response.

Security actions must be logged.

## 15.3 Tenant Security Oversight

Platform administrators may monitor security signals across tenants without gaining unrestricted access to tenant business data.

Security alerts should minimize personal data exposure.

---

# 16. AUDIT CENTRE

This module integrates with SS-LOG-017.

## 16.1 Audit Information

Record:

- Actor.
- Role.
- Action.
- Resource type.
- Resource ID.
- Tenant context, where applicable.
- Timestamp.
- Request ID.
- IP address, where justified.
- User agent, where justified.
- Previous state.
- New state.
- Reason.

## 16.2 Important Audit Events

- Tenant suspension.
- Tenant reactivation.
- Tenant closure.
- Platform user creation.
- Role changes.
- Password reset initiation.
- Session revocation.
- Plan price change.
- Subscription adjustment.
- Payment verification.
- Refund approval.
- Invoice void.
- Feature flag change.
- Integration credential update.
- Support access activation.
- Maintenance mode activation.

## 16.3 Audit Search

Support filters:

- Date range.
- Administrator.
- Action.
- Resource.
- Tenant.
- Event category.

Audit records must not be editable by ordinary administrators.

---

# 17. SYSTEM MONITORING

The platform administration interface should integrate with SS-LOG-017 and SS-DEP-008.

## 17.1 Application Monitoring

Display:

- Application availability.
- HTTP error rates.
- Response times.
- Failed jobs.
- Queue backlog.
- Reverb connectivity.
- Database status.
- Redis status.

## 17.2 Infrastructure Monitoring

Where monitoring integrations are available, display:

- CPU usage.
- Memory usage.
- Disk usage.
- Disk health.
- Network activity.
- Database storage.
- Backup completion.
- SSL certificate expiry.

## 17.3 Background Jobs

Provide:

- Queue status.
- Pending jobs.
- Failed jobs.
- Retry operations.
- Job execution history.

Only authorized technical administrators should retry failed jobs.

Retried jobs must remain idempotent.

## 17.4 System Alerts

Alerts should be generated for:

- Database unavailable.
- Redis unavailable.
- Queue backlog exceeding configured threshold.
- Reverb unavailable.
- Disk space critically low.
- Backup failure.
- Repeated payment webhook failure.
- Unusual error rates.
- SSL certificate nearing expiry.

---

# 18. REPORTING AND ANALYTICS

## 18.1 Platform Business Reports

- Tenant registration report.
- Tenant growth report.
- Subscription report.
- Revenue report.
- Collection report.
- Outstanding invoice report.
- Payment method report.
- Refund report.
- Churn report.
- Trial conversion report.
- Feature usage report.

## 18.2 Operational Reports

- Active branches.
- Active staff accounts.
- Restaurant order volume.
- QR menu usage.
- Support ticket volume.
- Support resolution time.
- System incidents.
- Integration failures.

## 18.3 Data Export

Supported export formats:

- CSV.
- XLSX, where appropriate.
- PDF.

Exports must enforce permissions and tenant data restrictions.

Large exports should run in background jobs.

Every export should have an audit record.

---

# 19. DATABASE DESIGN

The following tables are proposed additions or extensions. Reconcile them against SS-DDD-003 and existing implementation before creating migrations.

## 19.1 platform_users

- id
- user_id
- status
- created_at
- updated_at

This table distinguishes platform accounts from ordinary tenant memberships.

## 19.2 platform_roles

- id
- name
- code
- description
- created_at
- updated_at

## 19.3 platform_permissions

- id
- name
- key
- description
- created_at

## 19.4 platform_role_permissions

- id
- role_id
- permission_id

## 19.5 platform_user_roles

- id
- platform_user_id
- role_id
- assigned_by
- created_at

## 19.6 support_tickets

- id
- ticket_number
- tenant_id
- requester_user_id
- assigned_to
- subject
- description
- category
- priority
- status
- created_at
- updated_at
- resolved_at
- closed_at

## 19.7 support_ticket_messages

- id
- support_ticket_id
- sender_user_id
- message
- visibility
- created_at

Visibility values:

- customer
- internal

## 19.8 support_ticket_attachments

- id
- support_ticket_id
- uploaded_by
- file_path
- original_filename
- mime_type
- file_size
- created_at

## 19.9 support_ticket_events

- id
- support_ticket_id
- actor_user_id
- event_type
- previous_value
- new_value
- created_at

## 19.10 support_access_sessions

- id
- tenant_id
- platform_user_id
- access_reason
- access_scope
- access_mode
- approved_by
- starts_at
- expires_at
- revoked_at
- created_at

## 19.11 platform_announcements

- id
- title
- content
- language
- announcement_type
- target_configuration
- published_at
- expires_at
- status
- created_by
- created_at

## 19.12 platform_settings

- id
- setting_group
- setting_key
- setting_value
- is_sensitive
- updated_by
- updated_at

Sensitive values must be encrypted or stored in a secure secret-management system.

## 19.13 platform_admin_activity

- id
- platform_user_id
- action
- resource_type
- resource_id
- tenant_id
- reason
- request_id
- metadata
- created_at

This table should complement the centralized audit system rather than replace it.

## 19.14 system_incidents

- id
- incident_reference
- title
- description
- severity
- status
- started_at
- resolved_at
- created_by
- created_at

## 19.15 system_incident_updates

- id
- system_incident_id
- update_message
- visibility
- created_by
- created_at

---

# 20. API SPECIFICATION

All endpoints use:

`/api/v1/platform/`

## 20.1 Dashboard

| Method | Endpoint | Purpose |
|---|---|---|
| GET | /dashboard | Platform overview |
| GET | /dashboard/tenants | Tenant metrics |
| GET | /dashboard/revenue | Revenue metrics |
| GET | /dashboard/subscriptions | Subscription metrics |
| GET | /dashboard/system-health | System health |

## 20.2 Tenant Administration

| Method | Endpoint | Purpose |
|---|---|---|
| GET | /tenants | Tenant directory |
| POST | /tenants | Create tenant |
| GET | /tenants/{id} | Tenant details |
| PUT | /tenants/{id} | Update tenant |
| POST | /tenants/{id}/verify | Verify tenant |
| POST | /tenants/{id}/suspend | Suspend tenant |
| POST | /tenants/{id}/reactivate | Reactivate tenant |
| POST | /tenants/{id}/close | Close tenant |
| GET | /tenants/{id}/activity | Tenant activity |
| GET | /tenants/{id}/usage | Tenant usage |

## 20.3 Platform Users

| Method | Endpoint | Purpose |
|---|---|---|
| GET | /users | List platform users |
| POST | /users/invite | Invite administrator |
| GET | /users/{id} | User details |
| PUT | /users/{id} | Update user |
| POST | /users/{id}/disable | Disable account |
| POST | /users/{id}/revoke-sessions | Revoke sessions |
| PUT | /users/{id}/roles | Assign platform roles |

## 20.4 Support

| Method | Endpoint | Purpose |
|---|---|---|
| GET | /support/tickets | Ticket directory |
| POST | /support/tickets | Create ticket |
| GET | /support/tickets/{id} | Ticket details |
| POST | /support/tickets/{id}/assign | Assign agent |
| POST | /support/tickets/{id}/messages | Add message |
| POST | /support/tickets/{id}/resolve | Resolve ticket |
| POST | /support/tickets/{id}/escalate | Escalate ticket |

## 20.5 Settings and Announcements

| Method | Endpoint | Purpose |
|---|---|---|
| GET | /settings | View settings |
| PUT | /settings | Update settings |
| GET | /announcements | List announcements |
| POST | /announcements | Create announcement |
| PUT | /announcements/{id} | Update announcement |
| POST | /announcements/{id}/publish | Publish announcement |

## 20.6 Security and Monitoring

| Method | Endpoint | Purpose |
|---|---|---|
| GET | /security/events | Security events |
| GET | /audit | Audit search |
| GET | /system/health | System health |
| GET | /system/queues | Queue monitoring |
| GET | /system/jobs/failed | Failed jobs |
| POST | /system/jobs/{id}/retry | Retry eligible job |
| GET | /system/incidents | Incident directory |

All routes must enforce platform permissions.

---

# 21. USER INTERFACE REQUIREMENTS

## 21.1 Technology

- Laravel Blade.
- Bootstrap 5.
- JavaScript.
- jQuery.
- AJAX.
- Chart.js.
- DataTables or server-side pagination.
- Laravel Reverb for selected realtime updates.

React or Vue is not required for the initial release.

## 21.2 Admin Layout

Suggested navigation:

**Overview**
- Dashboard.
- Analytics.

**Business Management**
- Tenants.
- Branches.
- Platform Users.

**Subscriptions & Finance**
- Plans.
- Subscriptions.
- Invoices.
- Payments.
- Refunds.
- Reconciliation.

**Customer Operations**
- Support Tickets.
- Announcements.
- Onboarding.

**Platform Configuration**
- General Settings.
- Features.
- Integrations.
- Notifications.

**Security & Monitoring**
- Security Centre.
- Audit Logs.
- System Health.
- Background Jobs.
- Incidents.

## 21.3 UX Requirements

- Responsive desktop and tablet layouts.
- Clear status indicators.
- Searchable tables.
- Server-side pagination.
- Confirmation dialogs for destructive operations.
- Loading indicators.
- Empty states.
- Error handling.
- Toast notifications.
- Consistent date and currency formatting.
- English and Kiswahili support.
- Keyboard-accessible navigation.
- No unnecessary page reloads for routine actions.

## 21.4 Sensitive Actions

Require confirmation for:

- Tenant suspension.
- Tenant closure.
- Platform user disabling.
- Refund approval.
- Invoice voiding.
- Role changes.
- Integration disabling.
- Maintenance mode activation.

High-risk operations should require recent authentication or MFA confirmation.

---

# 22. TESTING REQUIREMENTS

## 22.1 Functional Tests

- Platform admin login.
- Platform role assignment.
- Tenant search.
- Tenant detail view.
- Tenant suspension.
- Tenant reactivation.
- Platform user invitation.
- Subscription management.
- Payment verification.
- Support ticket management.
- Announcement publication.
- Feature flag management.
- Audit search.
- System health display.

## 22.2 Security Tests

- Tenant users cannot access platform routes.
- Support agents cannot approve refunds without permission.
- Finance users cannot manage privileged platform accounts without permission.
- Disabled administrators cannot access protected routes.
- Support access expires automatically.
- Support access cannot cross tenant boundaries.
- Sensitive configuration values are masked.
- Unauthorized users cannot export audit records.
- API requests cannot bypass platform roles.
- Every sensitive action generates an audit event.

## 22.3 Performance Tests

- Tenant directory pagination.
- Dashboard metric aggregation.
- Audit search.
- Large report exports.
- Concurrent platform admin sessions.
- Support ticket search.
- System monitoring data refresh.

---

# 23. ACCEPTANCE CRITERIA

| ID | Requirement |
|---|---|
| ADM-001 | Authorized platform users can access platform administration |
| ADM-002 | Tenant users cannot access platform administration |
| ADM-003 | Platform roles are configurable |
| ADM-004 | Platform permissions are enforced server-side |
| ADM-005 | Dashboard displays platform tenant metrics |
| ADM-006 | Dashboard displays subscription metrics |
| ADM-007 | Dashboard displays financial metrics |
| ADM-008 | Financial metrics distinguish invoiced and collected amounts |
| ADM-009 | Administrators can search tenants |
| ADM-010 | Authorized administrators can view tenant details |
| ADM-011 | Tenant suspension requires a reason |
| ADM-012 | Tenant reactivation is audited |
| ADM-013 | Platform administrators can manage platform users |
| ADM-014 | Platform administrators cannot view user passwords |
| ADM-015 | Platform MFA policy is enforced |
| ADM-016 | Finance permissions are separated from support permissions |
| ADM-017 | Authorized staff can manage support tickets |
| ADM-018 | Internal support notes are not visible to tenants |
| ADM-019 | Support access is limited and auditable |
| ADM-020 | Platform settings are permission-protected |
| ADM-021 | Sensitive configuration values are protected |
| ADM-022 | Feature flags support scoped configuration |
| ADM-023 | Announcements support targeted publication |
| ADM-024 | Integration credentials are protected |
| ADM-025 | Security events are searchable |
| ADM-026 | Administrative actions are audited |
| ADM-027 | System health displays actual monitoring results |
| ADM-028 | Reports support authorized exports |
| ADM-029 | All tenant operations preserve tenant isolation |
| ADM-030 | Critical administrative actions require confirmation and authorization |

---

# 24. IMPLEMENTATION ROADMAP

## Phase 1 — Platform Foundation

- Platform user model.
- Platform roles.
- Platform permissions.
- Platform authentication.
- Admin layout.
- Platform dashboard.

## Phase 2 — Tenant Administration

- Tenant directory.
- Tenant detail pages.
- Tenant search.
- Tenant status management.
- Tenant activity history.

## Phase 3 — Finance Administration

- Subscription overview.
- Invoice management.
- Payment verification.
- Refund management.
- Financial reporting.

## Phase 4 — Support Centre

- Support tickets.
- Ticket assignment.
- Internal notes.
- Customer replies.
- Escalation.

## Phase 5 — Platform Configuration

- General settings.
- Feature flags.
- Announcements.
- Notification settings.
- Integration management.

## Phase 6 — Security and Monitoring

- Security dashboard.
- Audit centre.
- System health.
- Queue monitoring.
- Incident management.

## Phase 7 — Optimization

- Performance improvements.
- Advanced analytics.
- Export improvements.
- Platform-wide operational automation.

---

# 25. MVP SCOPE

The first release should include:

1. Secure platform admin login.
2. Platform roles and permissions.
3. Platform dashboard.
4. Tenant directory.
5. Tenant detail view.
6. Tenant suspension and reactivation.
7. Platform user management.
8. Subscription overview.
9. Invoice and payment administration.
10. Support ticket management.
11. General platform settings.
12. Audit logs.
13. Basic system health monitoring.

Advanced support impersonation, detailed analytics, automated incident management, and complex feature targeting can follow later.

---

# 26. OPEN IMPLEMENTATION DECISIONS

1. Final platform roles.
2. Whether MFA is mandatory for every platform administrator.
3. Whether support agents can receive temporary read-only tenant access.
4. Whether tenant verification is mandatory.
5. Final support response targets.
6. Which monitoring service will provide system metrics.
7. Which error tracking service will be used.
8. Whether platform announcements support SMS.
9. Audit data retention policy.
10. Platform maintenance communication policy.
11. Whether multiple platform administrators can approve high-risk actions.
12. Which reports are available to each platform role.

---

# 27. FINAL DESIGN PRINCIPLES

- Platform administration is separate from restaurant administration.
- Platform privileges are explicitly granted.
- Sensitive actions require authorization and audit records.
- Support access is temporary, limited, and visible.
- Finance responsibilities are separated from support responsibilities.
- Tenant isolation applies to platform operations.
- Platform configuration secrets must remain protected.
- Monitoring indicators must reflect real system health.
- Administrative tools must preserve business and financial records.
- All critical operations must be traceable.

---

# 28. DOCUMENT APPROVAL

| Role | Name | Signature | Date |
|---|---|---|---|
| Product Owner | | | |
| Technical Lead | | | |
| Security Reviewer | | | |
| Operations Reviewer | | | |

**End of Document SS-ADM-023**
