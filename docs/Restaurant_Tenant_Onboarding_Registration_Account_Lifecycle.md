
# SAOLASERVE
# RESTAURANT TENANT ONBOARDING, REGISTRATION & ACCOUNT LIFECYCLE SPECIFICATION

| Document Information | Details |
|---|---|
| Product Name | TamuTap |
| Document Title | Restaurant Tenant Onboarding, Registration & Account Lifecycle Specification |
| Document ID | SS-ONB-021 |
| Version | 1.0 |
| Status | Development Planning Baseline |
| Date | 18 November 2026 |
| Prepared For | Saola Company Limited |
| Product Type | Multi-Tenant Digital QR Menu & Live POS SaaS |
| Initial Market | Tanzania |
| Backend | Laravel |
| Database | MySQL |
| Frontend | Bootstrap 5, JavaScript, jQuery, AJAX |
| Authentication | Laravel Authentication / Sanctum where applicable |
| Subscription | TamuTap SaaS Subscription System |

---

# 1. DOCUMENT PURPOSE

This document defines the onboarding and account lifecycle requirements for restaurants using TamuTap.

It describes how a restaurant becomes a registered tenant, how its initial branch and owner account are created, how restaurant information is configured, and how the restaurant becomes operational.

The document also defines how TamuTap manages tenant accounts throughout their lifecycle.

Objectives:

1. Provide a simple restaurant registration experience.
2. Create secure tenant accounts.
3. Verify restaurant owner email and phone details where required.
4. Configure restaurant profiles.
5. Create the initial branch.
6. Assign the restaurant owner.
7. Set up subscription and trial plans.
8. Guide restaurant owners through initial configuration.
9. Support additional branches.
10. Support staff invitations.
11. Support menu and QR configuration.
12. Track onboarding progress.
13. Handle subscription expiry and suspension.
14. Support account reactivation.
15. Support tenant cancellation and closure.
16. Maintain tenant data security throughout the lifecycle.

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
| SS-LGL-020 | Legal, Regulatory Compliance, Privacy & Data Protection Requirements |

# 3. KEY DEFINITIONS

| Term | Definition |
|---|---|
| Platform | TamuTap SaaS application |
| Platform Administrator | TamuTap internal administrator |
| Tenant | A restaurant business registered on TamuTap |
| Tenant Owner | User responsible for the restaurant account |
| Branch | A physical restaurant location |
| Staff Member | Employee invited to use the platform |
| Onboarding | Initial account configuration process |
| Trial | Temporary access to selected subscription features |
| Subscription | Paid or free service plan |
| Tenant Lifecycle | Complete journey from registration to closure |
| Activation | Enabling the tenant for normal operations |
| Suspension | Temporarily restricting tenant operations |
| Closure | Ending a tenant account and processing its data according to applicable policy |

# 4. ONBOARDING OVERVIEW

## 4.1 Registration journey

The standard onboarding journey:

```text
VISIT SAOLASERVE WEBSITE
          |
          v
CLICK GET STARTED
          |
          v
CREATE OWNER ACCOUNT
          |
          v
VERIFY EMAIL / PHONE
          |
          v
REGISTER RESTAURANT
          |
          v
CREATE INITIAL BRANCH
          |
          v
SELECT SUBSCRIPTION PLAN
          |
          v
CONFIGURE RESTAURANT
          |
          v
ADD MENU CATEGORIES
          |
          v
ADD MENU ITEMS
          |
          v
CONFIGURE TABLES
          |
          v
GENERATE QR CODES
          |
          v
INVITE STAFF
          |
          v
COMPLETE ONBOARDING
          |
          v
ACTIVATE RESTAURANT
```

Some steps may be completed later.

The platform should allow restaurant owners to save progress rather than forcing them to complete every configuration step during registration.

# 5. TENANT REGISTRATION

## 5.1 Registration entry point

A visitor can start registration from:

- TamuTap marketing website.
- Pricing page.
- Registration page.
- Approved invitation or sales onboarding link.

The registration interface must clearly explain that creating an account creates a restaurant workspace.

## 5.2 Registration form

Required or conditionally required fields:

| Field | Required | Description |
|---|---|---|
| Owner full name | Yes | Restaurant owner's name |
| Email address | Yes | Account email |
| Phone number | Yes | Contact number |
| Password | Yes | Secure password |
| Confirm password | Yes | Password confirmation |
| Restaurant name | Yes | Business display name |
| Restaurant type | Yes | Business category |
| Country | Yes | Default Tanzania |
| Preferred language | Yes | English or Kiswahili |
| Currency | Yes | Default TZS |
| Terms acceptance | Yes | Agreement to applicable terms |
| Privacy notice acknowledgement | As applicable | Acknowledgement of privacy information |

Business registration identifiers should be collected only when justified by the service, legal obligations or verification requirements.

## 5.3 Restaurant types

Suggested categories:

- Restaurant.
- Café.
- Fast food.
- Bar.
- Lounge.
- Hotel restaurant.
- Bakery.
- Food court.
- Takeaway.
- Other.

Restaurant type may be used to customize the initial setup experience.

## 5.4 Registration validation

Validate:
- Email format.
- Email uniqueness according to account policy.
- Phone format.
- Password strength.
- Required fields.
- Terms acceptance.
- Valid restaurant category.
- Supported country and currency.
- Duplicate registration attempts.

Normalize email addresses and phone numbers before uniqueness checks.

## 5.5 Registration security

- Apply rate limiting.
- Protect against automated registrations.
- Use secure password hashing.
- Verify email addresses.
- Protect account creation endpoints.
- Prevent tenant enumeration.
- Use CSRF protection for browser forms.
- Avoid exposing whether an email belongs to an existing account unnecessarily.

# 6. OWNER ACCOUNT CREATION

## 6.1 Owner user

The person registering a restaurant becomes its initial owner.

The owner must receive the appropriate tenant-level permissions.

## 6.2 Owner role

Suggested role:

`restaurant_owner`

The owner may be permitted to:
- Manage restaurant profile.
- Manage branches.
- Manage staff.
- Manage menu.
- Manage QR codes.
- View orders.
- Manage POS settings.
- View reports.
- Manage subscriptions.
- Manage billing contacts.
- Configure integrations.
- Access authorized data exports.

## 6.3 Ownership protection

Requirements:

- Every tenant must have at least one active owner.
- An owner must not accidentally remove their own last administrative access.
- Ownership transfer must be authorized and audited.
- Platform support must not silently change ownership without an approved procedure.
- Account recovery must verify the legitimate owner.

## 6.4 Ownership transfer

A transfer process should include:

1. Select the new owner.
2. Verify the new owner's identity.
3. Confirm acceptance.
4. Confirm transfer authority.
5. Change ownership.
6. Update memberships and permissions.
7. Record the event.
8. Notify affected parties.

# 7. EMAIL AND PHONE VERIFICATION

## 7.1 Email verification

The system should send a verification link.

The link must:
- Use a secure random token.
- Expire.
- Be single-use.
- Be stored securely.
- Be invalidated after successful verification.

## 7.2 Phone verification

Phone verification may use an OTP through an approved SMS provider.

Requirements:
- Expiring OTP.
- Attempt limits.
- Resend limits.
- Rate limiting.
- Secure verification storage.
- Audit records.

Phone verification must be implemented only after the SMS provider and delivery costs have been evaluated.

## 7.3 Verification policy

The platform must define which operations require verification.

Suggested policy:

| Operation | Email Verified | Phone Verified |
|---|---|---|
| Complete basic registration | Recommended | Not necessarily |
| Start onboarding | Required | Optional initially |
| Invite staff | Required | Not required |
| Activate paid subscription | Required | As risk policy requires |
| Configure sensitive integrations | Required | Additional verification may be required |
| Recover account | Required or alternative secure process | As applicable |

# 8. TENANT CREATION

## 8.1 Tenant creation process

After successful registration validation, create the tenant and its initial relationships.

Suggested transaction:

1. Create tenant record.
2. Create owner user if not already created.
3. Create owner membership.
4. Assign owner role.
5. Create default tenant settings.
6. Create initial branch.
7. Create branch settings.
8. Assign branch access.
9. Create onboarding progress record.
10. Create initial subscription or trial record.
11. Commit transaction.

Do not create a partially configured tenant if a critical database operation fails.

## 8.2 Tenant identifier

Use a public UUID or ULID for tenant-facing references.

Do not expose sequential internal database identifiers unnecessarily.

## 8.3 Tenant slug

A tenant may receive a unique slug.

Example:

`kilimanjaro-coffee`

Slug rules:
- Lowercase.
- URL-safe.
- Unique.
- Reserved words prohibited.
- Changes controlled.
- Old public references handled safely.

The slug must not be treated as a security credential.

## 8.4 Default tenant configuration

Initial settings may include:

- Currency: TZS.
- Timezone: Africa/Dar_es_Salaam.
- Language: en or sw.
- Date format.
- Time format.
- Tax display settings.
- Receipt preferences.
- Ordering settings.
- Notification preferences.

All settings must be configurable where the product supports them.

# 9. INITIAL BRANCH CREATION

## 9.1 Purpose

Every restaurant tenant must have at least one branch for its initial operations.

## 9.2 Branch form

Suggested fields:

| Field | Description |
|---|---|
| Branch name | Display name |
| Branch code | Internal reference |
| Country | Country |
| Region | Region |
| District | District |
| City | City |
| Street/address | Physical location |
| Phone | Branch contact |
| Email | Branch contact |
| Opening hours | Operating schedule |
| Status | Active/inactive |

## 9.3 Default branch

The initial branch may inherit:
- Restaurant name.
- Restaurant contact details.
- Default timezone.
- Currency.
- Language.

The owner must be able to edit the branch profile.

## 9.4 Branch uniqueness

Branch codes must be unique within the relevant tenant.

A branch must always belong to its tenant.

# 10. SUBSCRIPTION AND TRIAL ACTIVATION

## 10.1 Subscription selection

The owner may select an available subscription plan.

Initial commercial plan proposals from SS-BRD-011:

| Plan | Indicative Monthly Price |
|---|---:|
| Free | TSh 0 |
| Starter | TSh 15,000 |
| Growth | TSh 35,000 |
| Business | TSh 65,000 |
| Enterprise | From TSh 120,000 |

These are proposed business assumptions, not validated market prices.

The platform must use the actual configured plan and pricing records rather than hardcoding prices in application code.

## 10.2 Trial model

TamuTap may offer a configurable trial.

Possible configuration:
- Trial duration.
- Included features.
- Branch limits.
- Staff limits.
- Order limits.
- Storage limits.
- Upgrade options.

The trial duration must be configurable by platform administrators.

## 10.3 Trial activation

When a trial is activated:
- Record trial start.
- Record trial end.
- Record selected plan.
- Record included features.
- Apply applicable limits.
- Notify the owner.

## 10.4 Trial expiry

Before trial expiry:
- Notify the owner.
- Display expiry date.
- Provide upgrade instructions.
- Explain consequences of expiry.

After expiry:
- Apply the configured grace policy.
- Restrict only features defined by subscription policy.
- Preserve tenant data according to the approved policy.

Do not automatically delete a restaurant's business data when its trial expires.

## 10.5 Payment failure

If subscription payment fails:
- Record the failed attempt.
- Do not mark the subscription as paid.
- Notify the owner.
- Allow retry.
- Apply the configured grace period.
- Maintain a clear subscription status.

# 11. ONBOARDING WIZARD

## 11.1 Purpose

A guided onboarding wizard helps restaurant owners configure the platform.

The wizard should display progress and allow users to return to incomplete steps.

## 11.2 Recommended steps

### Step 1 — Restaurant profile

Collect:
- Restaurant name.
- Logo.
- Restaurant type.
- Contact information.
- Description.

### Step 2 — Branch configuration

Collect:
- Branch name.
- Location.
- Address.
- Contact details.
- Opening hours.

### Step 3 — Menu categories

Examples:
- Breakfast.
- Main dishes.
- Drinks.
- Desserts.
- Snacks.

### Step 4 — Menu items

Collect:
- Item name.
- Description.
- Price.
- Category.
- Image.
- Availability.

### Step 5 — Modifiers

Examples:
- Size.
- Extra cheese.
- Extra sauce.
- Drink options.
- Preparation preferences.

### Step 6 — Tables

Add:
- Table number.
- Table name.
- Seating capacity.
- QR configuration.

### Step 7 — QR setup

Generate:
- Branch QR code.
- Individual table QR codes where supported.
- Printable QR materials.

### Step 8 — Staff invitations

Invite:
- Cashiers.
- Waiters.
- Kitchen staff.
- Managers.

### Step 9 — POS configuration

Configure:
- Receipt format.
- Order types.
- Payment methods.
- Cashier settings.

### Step 10 — Review and activation

Display a summary of setup progress and remaining tasks.

## 11.3 Progress tracking

Show:
- Completed steps.
- Incomplete steps.
- Optional steps.
- Required steps.
- Estimated next action.

Do not require optional features to be configured before the restaurant can begin basic operations.

# 12. ONBOARDING CHECKLIST

Suggested checklist:

| Task | Required for Basic Activation |
|---|---|
| Verify owner email | Yes |
| Add restaurant profile | Yes |
| Create initial branch | Yes |
| Add at least one menu category | Yes |
| Add at least one menu item | Yes |
| Configure ordering settings | Yes |
| Generate public QR menu | Yes |
| Configure payment methods | According to intended workflow |
| Add tables | Only for dine-in QR workflow |
| Invite staff | No |
| Upload restaurant logo | No |
| Configure modifiers | No |
| Configure advanced receipt settings | No |

The platform should support multiple onboarding templates depending on restaurant type.

# 13. STAFF INVITATION AND ONBOARDING

## 13.1 Invitation workflow

```text
OWNER OPENS STAFF MANAGEMENT
          |
          v
ENTERS STAFF DETAILS
          |
          v
SELECTS ROLE
          |
          v
SELECTS BRANCH ACCESS
          |
          v
SEND INVITATION
          |
          v
STAFF RECEIVES INVITATION
          |
          v
ACCEPTS INVITATION
          |
          v
SETS PASSWORD
          |
          v
ACCOUNT ACTIVATED
```

## 13.2 Invitation fields

- Full name.
- Email.
- Phone, if required.
- Role.
- Branch access.
- Invitation expiry.
- Invitation status.

## 13.3 Invitation security

Invitation tokens must:
- Be unpredictable.
- Be single-use.
- Expire.
- Be stored securely.
- Be invalidated after acceptance or cancellation.

## 13.4 Staff account lifecycle

Staff accounts may be:
- Invited.
- Pending.
- Active.
- Suspended.
- Deactivated.

Removing branch access must not automatically delete historical audit information.

# 14. MULTI-BRANCH ONBOARDING

## 14.1 Adding branches

A restaurant owner may add branches according to subscription limits and permissions.

## 14.2 Branch setup

Every branch may have:
- Branch manager.
- Staff members.
- Tables.
- QR codes.
- Operating hours.
- Kitchen settings.
- Receipt settings.
- Local operational configuration.

## 14.3 Shared and branch-specific information

Shared:
- Tenant profile.
- Subscription.
- Global menu definitions where configured.
- Tenant-level policies.

Branch-specific:
- Branch address.
- Branch staff assignments.
- Branch tables.
- Branch orders.
- Branch cashier shifts.
- Branch-specific availability.
- Branch-specific reports.

## 14.4 Branch subscription limits

Subscription enforcement must use configured plan features.

Example:
- Free: 1 branch.
- Starter: 1 branch.
- Growth: 3 branches.
- Business: 10 branches.
- Enterprise: configurable.

These are illustrative limits and must be finalized through the commercial model.

# 15. TENANT ACTIVATION

## 15.1 Activation conditions

A tenant may be activated when:
- Registration is valid.
- Required owner verification is complete.
- Initial branch exists.
- Minimum onboarding requirements are complete.
- A valid trial or subscription exists.
- No security or compliance hold prevents activation.

## 15.2 Activation workflow

1. Validate tenant status.
2. Validate owner membership.
3. Validate initial branch.
4. Validate subscription status.
5. Validate required setup.
6. Apply plan limits.
7. Enable permitted services.
8. Record activation timestamp.
9. Notify owner.

## 15.3 Activation status

Suggested statuses:
- Draft.
- Pending Verification.
- Onboarding.
- Active.
- Restricted.
- Suspended.
- Closure Requested.
- Closed.

Subscription status must remain a separate state machine.

For example, a tenant may be active while its subscription is in a grace period.

# 16. TENANT ACCOUNT LIFECYCLE

## 16.1 Lifecycle diagram

```text
       REGISTRATION
             |
             v
           DRAFT
             |
             v
     PENDING VERIFICATION
             |
             v
         ONBOARDING
             |
             v
           ACTIVE
             |
       +-----+------+
       |            |
       v            v
    RESTRICTED   CLOSURE REQUESTED
       |
       v
    SUSPENDED
       |
       v
   REACTIVATION
       |
       v
      ACTIVE

CLOSURE REQUESTED
       |
       v
  DATA EXPORT / REVIEW
       |
       v
      CLOSED
```

## 16.2 Draft

A registration has started but required account creation steps are incomplete.

## 16.3 Pending Verification

The owner or registration details require verification.

## 16.4 Onboarding

The tenant exists but initial configuration is incomplete.

## 16.5 Active

The tenant is permitted to use subscribed platform features.

## 16.6 Restricted

Some functionality is limited due to subscription, security, operational or policy conditions.

The exact restriction reason must be recorded.

## 16.7 Suspended

Tenant operations are disabled or significantly restricted.

Possible reasons:
- Subscription non-payment.
- Security incident.
- Suspected abuse.
- Contractual breach.
- Legal requirement.
- Administrative action.

## 16.8 Closure Requested

The tenant has requested account termination.

## 16.9 Closed

The account has been closed according to approved legal, contractual and data retention procedures.

# 17. SUSPENSION MANAGEMENT

## 17.1 Suspension reasons

- Subscription overdue.
- Repeated payment failure.
- Fraud or abuse.
- Security compromise.
- Legal requirement.
- Customer-requested suspension.
- Administrative action.

## 17.2 Suspension behavior

When suspended:
- Prevent new tenant operational activity according to the reason.
- Preserve required historical records.
- Prevent unauthorized access.
- Preserve authorized data export capability where appropriate.
- Provide an explanation to the owner where legally permitted.
- Record suspension reason and actor.

## 17.3 Subscription-related restrictions

Possible restrictions:
- Prevent new orders.
- Disable additional branches.
- Disable selected advanced features.
- Restrict new staff invitations.
- Restrict selected administrative actions.

The platform must define these rules explicitly.

## 17.4 Security suspension

A security suspension may require stronger restrictions than a payment suspension.

For example, compromised owner accounts may require immediate session revocation and credential reset.

# 18. REACTIVATION

## 18.1 Reactivation conditions

A tenant may be reactivated after:
- Payment issue resolution.
- Subscription renewal.
- Security remediation.
- Administrative approval.
- Other suspension conditions being satisfied.

## 18.2 Reactivation process

1. Identify suspension reason.
2. Verify resolution.
3. Verify subscription status where applicable.
4. Verify owner authorization.
5. Restore permitted access.
6. Recalculate applicable plan limits.
7. Record reactivation.
8. Notify owner.

Do not automatically reactivate a security-suspended account simply because payment has been completed.

# 19. TENANT CANCELLATION AND CLOSURE

## 19.1 Cancellation request

A tenant owner may request closure.

The platform must:
- Verify owner authorization.
- Explain cancellation consequences.
- Identify outstanding obligations.
- Provide applicable data export options.
- Explain retention requirements.
- Record the request.

## 19.2 Closure review

Before closure:
- Review active subscriptions.
- Review outstanding invoices.
- Review pending refunds.
- Review open support cases.
- Review active integrations.
- Review legal retention obligations.
- Review data export requests.

## 19.3 Data export

Where required by contract or applicable law, provide an appropriate export before final deletion.

Possible export:
- Restaurant profile.
- Branches.
- Menu data.
- Tables.
- Orders.
- Order items.
- Payments.
- Refunds.
- Cashier shifts.
- Relevant reports.

Exports must be protected and delivered only to authorized recipients.

## 19.4 Data deletion

Deletion must follow SS-LGL-020 and the approved retention policy.

Some records may need to be retained for:
- Tax requirements.
- Financial obligations.
- Legal claims.
- Fraud prevention.
- Other lawful purposes.

## 19.5 Closure confirmation

After closure:
- Revoke access.
- Revoke active sessions.
- Disable integrations.
- Prevent new operations.
- Apply approved retention and deletion procedures.
- Record the final account state.
- Notify the authorized owner.

# 20. TENANT ONBOARDING DATABASE REQUIREMENTS

Final schema must remain consistent with SS-DDD-003.

The following are suggested entities and extensions.

## 20.1 tenant_onboarding

Suggested fields:

| Field | Description |
|---|---|
| id | Primary key |
| tenant_id | Tenant reference |
| current_step | Current onboarding step |
| progress_percentage | Completion percentage |
| status | In progress, completed, skipped |
| started_at | Start time |
| completed_at | Completion time |
| created_at | Record creation |
| updated_at | Last update |

## 20.2 tenant_onboarding_steps

Suggested fields:

- id
- tenant_id
- step_key
- step_name
- is_required
- status
- completed_at
- skipped_at
- metadata

## 20.3 tenant_invitations

Suggested fields:

- id
- tenant_id
- branch_id, where applicable
- email
- phone
- role_id
- token_hash
- invited_by
- expires_at
- accepted_at
- status
- created_at

## 20.4 tenant_lifecycle_events

Suggested fields:

- id
- tenant_id
- actor_id
- event_type
- previous_status
- new_status
- reason
- metadata
- created_at

## 20.5 tenant_closure_requests

Suggested fields:

- id
- tenant_id
- requested_by
- reason
- status
- requested_at
- approved_at
- closed_at
- resolution_notes

Use appropriate foreign keys, indexes, tenant isolation and retention controls.

# 21. SUBSCRIPTION AND TENANT STATE SEPARATION

Tenant status and subscription status must not be represented as one field.

Example:

Tenant status:
`active`

Subscription status:
`past_due`

A restaurant may remain temporarily operational under an approved grace period.

Another example:

Tenant status:
`suspended`

Subscription status:
`active`

This may occur because of a security or legal suspension.

Maintain independent state machines.

# 22. TENANT NOTIFICATIONS

Notify owners about:

- Registration confirmation.
- Email verification.
- Phone verification where enabled.
- Onboarding reminders.
- Onboarding completion.
- Trial activation.
- Trial expiry reminders.
- Subscription payment success.
- Subscription payment failure.
- Subscription expiry.
- Suspension.
- Reactivation.
- Ownership transfer.
- New branch creation.
- Staff invitation.
- Closure request.
- Closure confirmation.

Notification delivery must follow SS-NOT-015.

Do not expose sensitive account information in SMS or push notifications.

# 23. PLATFORM ADMINISTRATION

## 23.1 Platform admin capabilities

Authorized platform administrators may:

- View tenant registration status.
- Review onboarding progress.
- Verify approved business information where required.
- Activate or suspend tenants.
- Manage subscription exceptions.
- Review tenant lifecycle events.
- Assist with ownership recovery.
- Manage plan configuration.
- Review support requests.
- Process approved closure requests.

## 23.2 Administrative restrictions

Platform administrators must not:
- Access tenant data without authorization.
- Change financial records without a controlled process.
- Bypass audit logging.
- Modify tenant ownership without evidence and approval.
- Access passwords or authentication secrets.
- Export tenant data without an approved purpose.

## 23.3 Administrative audit

Record:
- Actor.
- Tenant.
- Action.
- Previous value.
- New value.
- Reason.
- Timestamp.
- Request or correlation reference.

# 24. ONBOARDING UX REQUIREMENTS

## 24.1 Design principles

The onboarding experience must be:
- Simple.
- Mobile-friendly.
- Responsive.
- Clear.
- Guided.
- Progress-oriented.
- Accessible.
- Available in English and Kiswahili.

## 24.2 UX features

Include:
- Step indicators.
- Save and continue.
- Back navigation.
- Clear validation.
- Helpful examples.
- Skip optional steps.
- Setup completion summary.
- Contextual help.
- Responsive forms.

## 24.3 Empty states

Provide meaningful empty states for:
- No menu categories.
- No menu items.
- No tables.
- No staff.
- No QR codes.
- No orders.

Each empty state should explain the next action.

# 25. ONBOARDING API REQUIREMENTS

Suggested API endpoints, subject to SS-API-004 naming conventions:

## Public registration

```text
POST /api/v1/auth/register
POST /api/v1/auth/verify-email
POST /api/v1/auth/resend-verification
POST /api/v1/auth/verify-phone
```

## Tenant setup

```text
GET    /api/v1/onboarding
GET    /api/v1/onboarding/progress
POST   /api/v1/onboarding/complete-step
POST   /api/v1/onboarding/skip-step
```

## Tenant profile

```text
GET    /api/v1/tenant/profile
POST   /api/v1/tenant/profile
PATCH  /api/v1/tenant/profile
```

## Branches

```text
GET    /api/v1/branches
POST   /api/v1/branches
GET    /api/v1/branches/{branch}
PATCH  /api/v1/branches/{branch}
```

## Staff invitations

```text
POST   /api/v1/staff/invitations
GET    /api/v1/staff/invitations
POST   /api/v1/staff/invitations/{invitation}/resend
POST   /api/v1/staff/invitations/{invitation}/cancel
POST   /api/v1/invitations/accept
```

## Tenant lifecycle

```text
GET    /api/v1/tenant/lifecycle
POST   /api/v1/tenant/suspension-requests
POST   /api/v1/tenant/reactivation-requests
POST   /api/v1/tenant/closure-requests
GET    /api/v1/tenant/closure-requests/{request}
```

All tenant operations must enforce authorization and tenant isolation.

# 26. TESTING REQUIREMENTS

Test the following:

1. Successful registration.
2. Invalid registration.
3. Duplicate email.
4. Duplicate phone according to configured policy.
5. Email verification.
6. Expired verification token.
7. Invalid verification token.
8. Tenant creation.
9. Initial owner assignment.
10. Default branch creation.
11. Tenant transaction rollback.
12. Trial activation.
13. Trial expiry.
14. Subscription payment failure.
15. Onboarding progress persistence.
16. Menu setup.
17. QR generation.
18. Staff invitation.
19. Expired staff invitation.
20. Multi-branch setup.
21. Subscription branch limits.
22. Tenant suspension.
23. Reactivation.
24. Closure request.
25. Data export.
26. Tenant deletion and retention.
27. Unauthorized ownership transfer.
28. Tenant isolation.
29. Administrative audit logs.
30. Concurrent registration attempts.

# 27. ACCEPTANCE CRITERIA

| ID | Acceptance Criteria |
|---|---|
| ONB-001 | A visitor can register a restaurant account. |
| ONB-002 | Registration validates required information. |
| ONB-003 | Owner email verification works. |
| ONB-004 | Verification tokens expire and are single-use. |
| ONB-005 | Tenant creation is transaction-safe. |
| ONB-006 | The initial owner receives the correct role. |
| ONB-007 | An initial branch is created. |
| ONB-008 | Tenant defaults are configured correctly. |
| ONB-009 | A unique public tenant identifier is generated. |
| ONB-010 | Tenant onboarding progress is persisted. |
| ONB-011 | Users can resume incomplete onboarding. |
| ONB-012 | The owner can configure restaurant details. |
| ONB-013 | The owner can configure branch details. |
| ONB-014 | The owner can create menu categories. |
| ONB-015 | The owner can create menu items. |
| ONB-016 | The owner can configure tables. |
| ONB-017 | QR codes can be generated. |
| ONB-018 | The owner can invite staff. |
| ONB-019 | Staff invitations expire securely. |
| ONB-020 | Subscription plans are enforced. |
| ONB-021 | Trial activation is supported. |
| ONB-022 | Trial expiry is handled correctly. |
| ONB-023 | Tenant status and subscription status remain separate. |
| ONB-024 | Tenant suspension is audited. |
| ONB-025 | Tenant reactivation follows authorization rules. |
| ONB-026 | Ownership transfer requires verification. |
| ONB-027 | Closure requests are supported. |
| ONB-028 | Data export is available according to policy. |
| ONB-029 | Retention rules are respected during closure. |
| ONB-030 | Tenant data is isolated throughout onboarding and lifecycle operations. |

# 28. IMPLEMENTATION ROADMAP

## Phase 1 — Registration foundation

- Registration UI.
- Registration API.
- Owner account creation.
- Email verification.
- Tenant creation.
- Initial branch creation.
- Default configuration.

## Phase 2 — Onboarding wizard

- Onboarding progress.
- Restaurant profile.
- Branch setup.
- Menu categories.
- Menu items.
- Table configuration.
- QR setup.

## Phase 3 — Subscription and staff setup

- Plan selection.
- Trial activation.
- Subscription limits.
- Staff invitations.
- Role assignment.
- Branch access.

## Phase 4 — Lifecycle management

- Tenant activation.
- Subscription expiry.
- Suspension.
- Reactivation.
- Ownership transfer.
- Closure requests.

## Phase 5 — Compliance and administration

- Tenant lifecycle audit.
- Data export.
- Retention handling.
- Platform admin workflows.
- Privacy request coordination.

# 29. OPEN IMPLEMENTATION DECISIONS

1. Will registration require email verification before tenant creation?
2. Will phone verification be mandatory for paid accounts?
3. What is the default trial duration?
4. Which features will be available during trial?
5. Can a user own multiple restaurant tenants?
6. Can one email be associated with multiple tenant memberships?
7. Which registration fields are mandatory?
8. What business verification is required?
9. What is the default onboarding sequence?
10. Which onboarding steps are mandatory for activation?
11. What happens to customer QR ordering when a subscription expires?
12. What is the subscription grace period?
13. How long will closed tenant data be retained?
14. How will tenant ownership recovery be verified?
15. Which tenant closure requests require manual review?

# 30. FINAL DESIGN PRINCIPLES

TamuTap onboarding must follow these principles:

- Make registration simple.
- Create tenants securely.
- Give every tenant an authorized owner.
- Create the initial branch automatically.
- Allow owners to save progress.
- Keep onboarding mobile-friendly.
- Separate tenant status from subscription status.
- Enforce subscription limits centrally.
- Maintain tenant isolation.
- Audit important lifecycle actions.
- Preserve legally required records.
- Support controlled data export and closure.
- Avoid unnecessary manual onboarding work.

# 31. DOCUMENT APPROVAL

| Role | Name | Signature | Date |
|---|---|---|---|
| Product Owner | __________________ | __________________ | __________ |
| Technical Lead | __________________ | __________________ | __________ |
| UX/UI Designer | __________________ | __________________ | __________ |
| QA/Test Owner | __________________ | __________________ | __________ |
| Company Representative | __________________ | __________________ | __________ |

---

**END OF DOCUMENT — SS-ONB-021**

**Next Document:** Document 22 — SS-BIL-022: Subscription Billing, Invoicing, Payments & Revenue Management Specification.
