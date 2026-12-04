
# SAOLASERVE
# NOTIFICATION, MESSAGING & COMMUNICATION SYSTEM SPECIFICATION

| Document Information | Details |
|---|---|
| Product Name | TamuTap |
| Document Title | Notification, Messaging & Communication System Specification |
| Document ID | SS-NOT-015 |
| Version | 1.0 |
| Status | Development Planning Baseline |
| Date | 18 November 2026 |
| Prepared For | Saola Company Limited |
| Product Type | Multi-Tenant Digital QR Menu & Live POS SaaS |
| Initial Market | Tanzania |
| Backend | Laravel |
| Database | MySQL |
| Frontend | Bootstrap 5, JavaScript, jQuery, AJAX |
| Realtime | Laravel Reverb, Laravel Echo, Redis |

## 1. DOCUMENT PURPOSE

This document defines the functional and technical requirements for the TamuTap notification and communication subsystem.

The subsystem will deliver notifications and messages to:

- Restaurant owners.
- Restaurant managers.
- Branch managers.
- Cashiers.
- Waiters.
- Kitchen staff.
- Bar staff.
- Accountants.
- Platform administrators.
- Restaurant customers.

Notifications must support both internal restaurant operations and external communication.

Examples include:

- A new QR order has been submitted.
- A waiter has accepted an order.
- Kitchen staff have started preparing an order.
- An order is ready for collection.
- A customer has received an order confirmation.
- A restaurant subscription is about to expire.
- A payment has been recorded.
- A refund has been approved.
- A cashier shift has closed.
- A security-sensitive action has occurred.

## 2. REFERENCE DOCUMENTS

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

## 3. OBJECTIVES

The notification subsystem must:

1. Deliver important operational alerts in real time.
2. Keep users informed about relevant business events.
3. Support in-app notifications.
4. Support email notifications.
5. Support SMS integration.
6. Provide an integration path for WhatsApp Business messaging.
7. Support customer order status updates.
8. Support configurable notification preferences.
9. Prevent duplicate messages.
10. Maintain message delivery records.
11. Respect tenant and branch boundaries.
12. Provide notification history.
13. Support retries for temporary delivery failures.
14. Protect personal information.
15. Allow administrators to monitor communication costs.

## 4. COMMUNICATION CHANNELS

TamuTap will support multiple communication channels.

### 4.1 In-app notifications

<badge color="success">MVP</badge>

Notifications displayed inside the TamuTap web application.

Examples:
- New order received.
- Order cancelled.
- Payment recorded.
- Subscription warning.
- Staff invitation.
- New employee added.
- Security alert.

Features:
- Notification bell.
- Unread count.
- Notification dropdown.
- Notification history.
- Mark as read.
- Mark all as read.
- Notification links to relevant records.
- Real-time updates.

### 4.2 Real-time operational alerts

<badge color="success">MVP</badge>

These alerts are intended for users currently using the application.

Examples:
- Kitchen receives a new order.
- Waiter receives a table order.
- Cashier receives an order requiring payment.
- Manager receives a cancellation alert.

Technology:
- Laravel Events.
- Laravel Broadcasting.
- Laravel Reverb.
- Laravel Echo.
- Redis where appropriate.

Realtime alerts must remain separate from durable notification records.

A WebSocket message may fail to reach a disconnected browser. The database remains the source of truth.

### 4.3 Email notifications

<badge color="warning">MVP / Provider dependent</badge>

Email will be used for:

- Staff invitations.
- Password reset.
- Account verification.
- Subscription notices.
- Important security notifications.
- Export completion.
- Administrative announcements.

Email provider selection must consider:
- Delivery reliability.
- Domain authentication.
- Pricing.
- API support.
- Bounce handling.
- Tanzania and international delivery.

### 4.4 SMS notifications

<badge color="info">Post-MVP integration</badge>

SMS can support:
- Customer order updates.
- Staff invitations.
- Important subscription alerts.
- Security verification.
- Urgent business notifications.

Potential Tanzania-focused providers should be evaluated based on:
- Official API documentation.
- Sender ID availability.
- Delivery reports.
- Pricing.
- Regulatory requirements.
- Reliability.
- Support.

Provider availability and commercial terms must be verified before implementation.

### 4.5 WhatsApp Business messaging

<badge color="info">Future integration</badge>

Potential uses:
- Order confirmation.
- Ready-for-collection message.
- Restaurant contact information.
- Reservation updates if reservations are introduced.
- Customer service communication.
- Subscription reminders.

Use an approved WhatsApp Business Platform integration or authorized provider.

Do not assume ordinary personal WhatsApp accounts can be used as an automated business messaging API.

WhatsApp templates, customer opt-in, applicable conversation rules and provider charges must be respected.

### 4.6 Push notifications

<badge color="info">Future integration</badge>

Future web and mobile applications may support:
- Browser push notifications.
- Android notifications.
- iOS notifications.

Potential technology:
- Firebase Cloud Messaging.
- Web Push.
- Native mobile push services.

Push notifications must be optional and permission-based.

## 5. NOTIFICATION ARCHITECTURE

### 5.1 Architecture overview

The notification system will use an event-driven architecture.

Example:

Order Created
    |
    v
OrderCreated Event
    |
    v
Notification Dispatcher
    |
    +--------------------+
    |                    |
    v                    v
In-App Notification   Realtime Broadcast
    |                    |
    v                    v
Database Record       Browser Alert
    |
    +--------------------+
    |                    |
    v                    v
Email Job             SMS Job
    |
    v
External Provider

The actual channels used depend on the event, recipient, preferences and configured integrations.

### 5.2 Core components

Recommended components:

- NotificationController.
- NotificationService.
- NotificationDispatcher.
- NotificationPreferenceService.
- NotificationTemplateService.
- NotificationDeliveryService.
- NotificationChannelManager.
- NotificationRetryService.
- NotificationAuditService.
- EmailProviderService.
- SmsProviderService.
- WhatsAppProviderService.
- PushNotificationService.

### 5.3 Architecture principles

- Business events trigger notifications.
- Notification delivery is asynchronous where appropriate.
- Database records provide durable history.
- Realtime events are not the only source of truth.
- External provider failures must not corrupt business transactions.
- Every delivery attempt should be traceable.
- Tenant and branch access must be checked.
- Notification preferences must be respected.

## 6. NOTIFICATION CATEGORIES

### 6.1 Order notifications

Examples:
- New order received.
- Order accepted.
- Order preparation started.
- Order ready.
- Order served.
- Order completed.
- Order cancelled.
- Order delayed.

### 6.2 Payment notifications

Examples:
- Payment recorded.
- Payment partially completed.
- Payment completed.
- Payment failed.
- Refund requested.
- Refund approved.
- Refund completed.

Payment notifications must reflect verified payment states.

A customer payment initiation must not be described as a successful payment before confirmation.

### 6.3 Kitchen notifications

Examples:
- New kitchen ticket.
- New item added to an existing order.
- Item preparation started.
- Item ready.
- Urgent order.
- Order cancellation.

### 6.4 Staff notifications

Examples:
- Staff invitation.
- New staff member added.
- Role changed.
- Branch assignment changed.
- Account suspended.
- Shift reminder.

### 6.5 Subscription notifications

Examples:
- Trial started.
- Trial ending soon.
- Subscription payment due.
- Payment received.
- Subscription renewed.
- Subscription grace period started.
- Subscription suspended.
- Subscription reactivated.

### 6.6 Security notifications

Examples:
- Password changed.
- New login detected where configured.
- MFA configuration changed.
- Account recovery initiated.
- Sensitive permission changed.
- Unauthorized access attempt threshold reached.

Do not send excessive alerts for ordinary unsuccessful login attempts.

### 6.7 Platform notifications

Examples:
- System maintenance scheduled.
- New feature announcement.
- Platform service interruption.
- Important policy update.

Platform-wide announcements must be distinguishable from restaurant-specific operational notifications.

## 7. RECIPIENT RESOLUTION

The system must determine the correct recipients for every event.

### 7.1 Recipient types

- Individual user.
- Restaurant owner.
- Restaurant manager.
- Branch manager.
- Users with specific permissions.
- Kitchen staff.
- Cashiers.
- Waiters.
- Customer associated with an order.
- Platform administrator.

### 7.2 Recipient selection rules

Examples:

| Event | Recipient |
|---|---|
| New branch order | Authorized branch operational users |
| Kitchen ticket created | Authorized kitchen users |
| Order cancellation | Relevant kitchen and operational users |
| Payment recorded | Authorized cashier and relevant manager |
| Refund requested | Users authorized to review refunds |
| Subscription expiring | Restaurant owner and authorized billing users |
| Staff invitation | Invited employee |
| Security-sensitive change | Affected account and authorized administrators |

### 7.3 Branch-aware delivery

A notification related to Branch A must not be delivered to unauthorized staff assigned only to Branch B.

Platform support users must not automatically receive restaurant operational notifications.

### 7.4 Customer recipients

Customer messages must use verified contact information or a contact method provided during the order.

Do not expose customer contact information to unrelated staff or tenants.

## 8. NOTIFICATION PRIORITY

Each notification should have a priority.

| Priority | Meaning | Example |
|---|---|---|
| Critical | Requires immediate attention | Security or severe operational incident |
| High | Important operational action | Order cancellation |
| Normal | Routine business activity | New order |
| Low | Informational | Feature announcement |

Priority determines:
- Visual emphasis.
- Sound behavior where enabled.
- Delivery urgency.
- Retry policy.
- Retention policy where applicable.

Avoid using critical priority for ordinary events.

## 9. IN-APP NOTIFICATION EXPERIENCE

### 9.1 Notification bell

The main application header should include:

- Bell icon.
- Unread count.
- Notification dropdown.
- Link to notification history.

### 9.2 Notification dropdown

Each item should display:
- Notification title.
- Short message.
- Time.
- Read/unread status.
- Relevant icon.
- Link to the associated record.

### 9.3 Notification history

Users should be able to:
- View previous notifications.
- Filter by category.
- Filter by read/unread status.
- Mark notifications as read.
- Mark all as read.
- Open associated orders or records.

### 9.4 Empty state

Example:

"You are all caught up. New notifications will appear here."

### 9.5 Realtime behavior

When a notification is created:
- Update the unread count.
- Add it to the dropdown.
- Optionally display a toast.
- Play a sound only when the user has enabled it.
- Avoid showing duplicate alerts after reconnecting.

## 10. CUSTOMER ORDER COMMUNICATION

### 10.1 Purpose

Customers using the public QR menu should receive useful order information without needing an account.

### 10.2 Customer order flow

1. Customer scans QR code.
2. Customer views the menu.
3. Customer submits an order.
4. System confirms order creation.
5. Customer receives an order reference.
6. Restaurant accepts or processes the order.
7. Customer may view order progress.
8. Customer receives an appropriate completion or collection update.

### 10.3 Customer communication channels

MVP:
- Browser order confirmation.
- Public order tracking page using a secure token.

Future:
- SMS.
- WhatsApp.
- Push notifications.

### 10.4 Customer message examples

**Order received**

"Your order #SS-1024 has been received by the restaurant."

**Order confirmed**

"Your order #SS-1024 has been confirmed."

**Preparing**

"Your order is being prepared."

**Ready**

"Your order is ready. Please collect it from the counter."

**Cancelled**

"Your order has been cancelled. Please contact the restaurant if you need assistance."

Messages must reflect actual order states.

### 10.5 Public order tracking

Customer tracking must use an unguessable token.

Requirements:
- Token must be generated securely.
- Token must not expose internal database IDs.
- Token must be revocable.
- Access must be limited to the relevant order.
- Sensitive customer and payment information must not be displayed.
- Rate limits must be enforced.

## 11. MESSAGE TEMPLATES

### 11.1 Template architecture

Store reusable templates rather than hardcoding messages throughout controllers.

Recommended template fields:

- Template key.
- Channel.
- Language.
- Subject.
- Body.
- Active status.
- Version.
- Created by.
- Updated by.

### 11.2 Supported languages

Initial languages:
- English.
- Kiswahili.

Each supported message should have an approved translation.

### 11.3 Template variables

Examples:

- `{{restaurant_name}}`
- `{{customer_name}}`
- `{{order_number}}`
- `{{order_status}}`
- `{{branch_name}}`
- `{{amount}}`
- `{{currency}}`
- `{{expiry_date}}`
- `{{support_contact}}`

Variables must be escaped appropriately.

Do not evaluate templates as executable code.

### 11.4 Example English template

Subject:

Your TamuTap Order Has Been Received

Body:

Hello {{customer_name}},

Your order {{order_number}} at {{restaurant_name}} has been received.

You can follow its progress using your order tracking page.

Thank you.

### 11.5 Example Kiswahili template

Subject:

Oda Yako Imepokelewa

Body:

Habari {{customer_name}},

Oda yako {{order_number}} katika {{restaurant_name}} imepokelewa.

Unaweza kufuatilia hatua ya oda yako kupitia ukurasa wa ufuatiliaji.

Asante kwa kutumia huduma zetu.

### 11.6 Template management

Authorized administrators may:
- View templates.
- Edit permitted templates.
- Preview messages.
- Select language.
- Activate or deactivate templates.
- Test a template.

Financial and security templates should require additional review before activation.

## 12. NOTIFICATION PREFERENCES

### 12.1 Purpose

Users should control non-essential notifications.

### 12.2 Preference options

Possible preferences:

- In-app notifications.
- Email notifications.
- SMS notifications.
- WhatsApp notifications.
- Sound alerts.
- Browser push alerts.

### 12.3 Preference categories

Users may configure:
- Order notifications.
- Kitchen notifications.
- Payment notifications.
- Subscription notifications.
- Marketing announcements.
- Security notifications.

### 12.4 Mandatory notifications

Some security, transactional or legally required communications may not be disabled where applicable.

However, mandatory email or SMS delivery should be enabled only when the channel is properly configured and legally permitted.

### 12.5 Preference enforcement

Preference checks must occur on the server.

Hiding a notification in the browser does not constitute a valid preference enforcement mechanism.

## 13. EMAIL INTEGRATION

### 13.1 Email use cases

- Account verification.
- Password reset.
- Staff invitation.
- Subscription notices.
- Export completion.
- Security notifications.
- Support communication.

### 13.2 Email provider interface

Use a provider-independent abstraction.

Example:

`EmailProviderInterface`

Potential methods:
- send()
- sendTemplate()
- getDeliveryStatus()
- processBounce()

This allows providers to be changed without rewriting business logic.

### 13.3 Email reliability

The system should support:
- Queue-based delivery.
- Retry policy.
- Bounce tracking where available.
- Provider error handling.
- Delivery logs.
- Rate limits.

### 13.4 Domain configuration

Before production email sending:
- Configure SPF.
- Configure DKIM.
- Configure DMARC.
- Verify sending domain.
- Monitor bounce and complaint rates.

### 13.5 Security

Do not include:
- Passwords.
- Session tokens.
- Private payment credentials.
- Sensitive internal error messages.

Invitation and password-reset links must use secure, expiring tokens.

## 14. SMS INTEGRATION

### 14.1 Provider architecture

Use a provider abstraction:

`SmsProviderInterface`

Methods:
- sendMessage()
- getDeliveryStatus()
- validateWebhook()
- processDeliveryReport()

### 14.2 Provider evaluation

Before selecting a Tanzania SMS provider, assess:

- API documentation.
- Sender ID registration.
- Delivery reports.
- Bulk messaging support.
- Unit pricing.
- API authentication.
- Webhook support.
- Customer support.
- Regulatory compliance.

### 14.3 SMS delivery status

Suggested statuses:

- Pending.
- Queued.
- Submitted.
- Delivered.
- Failed.
- Expired.
- Unknown.

A provider accepting an API request does not necessarily mean the SMS was delivered.

### 14.4 SMS cost control

- Set monthly limits.
- Track messages per tenant.
- Track provider costs.
- Prevent repeated sends.
- Limit marketing messages.
- Require appropriate consent.
- Alert administrators about abnormal usage.

## 15. WHATSAPP BUSINESS INTEGRATION

### 15.1 Future integration objectives

Enable restaurants to communicate with customers through approved WhatsApp Business channels.

### 15.2 Potential functionality

- Order confirmation.
- Order-ready alerts.
- Customer support.
- Restaurant contact details.
- Promotional messages with appropriate consent.
- Reservation updates in a future release.

### 15.3 Integration requirements

- Approved business account.
- Authorized API provider.
- Approved message templates where required.
- Customer opt-in.
- Delivery status tracking.
- Rate limits.
- Provider error handling.
- Secure webhook validation.

### 15.4 Tenant configuration

Each restaurant must have its own approved messaging configuration where the business model and provider support it.

Do not expose one restaurant's WhatsApp credentials to another tenant.

### 15.5 Cost management

Track:
- Tenant.
- Message type.
- Provider.
- Message reference.
- Delivery status.
- Cost where available.
- Billing allocation.

Provider pricing and messaging rules must be reviewed before commercial activation.

## 16. REALTIME EVENT ARCHITECTURE

### 16.1 Technology

Recommended stack:
- Laravel Broadcasting.
- Laravel Reverb.
- Laravel Echo.
- Redis.
- Authenticated private channels.

### 16.2 Event examples

| Event | Purpose |
|---|---|
| OrderCreated | New order alert |
| OrderStatusChanged | Order progress |
| KitchenTicketCreated | Kitchen notification |
| KitchenItemReady | Item ready |
| PaymentRecorded | Payment alert |
| RefundStatusChanged | Refund alert |
| NotificationCreated | Update notification UI |
| SubscriptionStatusChanged | Subscription alert |

### 16.3 Channel design

Suggested channel names:

- `private-tenant.{tenantId}.notifications`
- `private-tenant.{tenantId}.branch.{branchId}.orders`
- `private-tenant.{tenantId}.branch.{branchId}.kitchen`
- `private-user.{userId}.notifications`

Channel authorization must verify:
- Authenticated user.
- Tenant membership.
- Branch assignment.
- Required permission.

Do not authorize channels using only a client-provided tenant or branch identifier.

### 16.4 Reconnection behavior

When a browser reconnects:
- Fetch unread notifications from the API.
- Reconcile the unread count.
- Refresh relevant order state.
- Avoid duplicate toast messages.
- Resume authorized subscriptions.

The WebSocket connection must not be treated as the permanent record of business events.

## 17. NOTIFICATION DELIVERY AND RETRY MANAGEMENT

### 17.1 Delivery workflow

1. Business event occurs.
2. Notification rule is evaluated.
3. Recipients are resolved.
4. User preferences are checked.
5. Notification record is created.
6. Delivery jobs are dispatched.
7. Provider response is recorded.
8. Delivery status is updated.
9. Failed jobs follow retry rules.
10. Permanent failures are recorded.

### 17.2 Retry strategy

Use bounded retries with increasing delay.

Example:

- Attempt 1: Immediately.
- Attempt 2: After 1 minute.
- Attempt 3: After 5 minutes.
- Attempt 4: After 15 minutes.

The final strategy should depend on channel and provider behavior.

Do not retry permanent failures indefinitely.

### 17.3 Duplicate prevention

Use unique delivery references or idempotency keys.

A single business event should not generate repeated customer messages because of:
- Queue retries.
- Webhook retries.
- Browser refreshes.
- Duplicate event dispatch.

### 17.4 Failure handling

When delivery fails:
- Record failure reason.
- Retry if appropriate.
- Notify operational administrators for serious provider issues.
- Do not reverse the original business transaction.
- Do not report a message as delivered without confirmation.

## 18. DATABASE DESIGN

Recommended logical entities:

### 18.1 `notifications`

Suggested columns:

- id
- uuid
- tenant_id nullable
- branch_id nullable
- user_id
- category
- priority
- title
- message
- action_url nullable
- related_type nullable
- related_id nullable
- read_at nullable
- created_at
- updated_at

### 18.2 `notification_preferences`

Suggested columns:

- id
- tenant_id nullable
- user_id
- category
- channel
- enabled
- created_at
- updated_at

### 18.3 `notification_templates`

Suggested columns:

- id
- tenant_id nullable
- template_key
- channel
- locale
- subject nullable
- body
- version
- is_active
- created_at
- updated_at

### 18.4 `notification_deliveries`

Suggested columns:

- id
- tenant_id nullable
- notification_id nullable
- event_key
- recipient
- channel
- provider
- provider_message_id nullable
- status
- attempt_count
- cost_amount nullable
- currency nullable
- last_error nullable
- sent_at nullable
- delivered_at nullable
- created_at
- updated_at

### 18.5 `notification_events`

Optional event tracking table:

- id
- tenant_id nullable
- event_key
- event_type
- aggregate_type
- aggregate_id
- payload
- processed_at
- created_at

The final implementation should reconcile these logical entities with the approved database document and avoid unnecessary duplication.

### 18.6 Database rules

- Tenant-scoped records must include tenant context.
- Index recipient and read status.
- Index delivery status.
- Avoid storing unnecessary personal data.
- Use retention policies.
- Protect provider identifiers.
- Avoid logging secrets.

## 19. API SPECIFICATION

Suggested routes under `/api/v1`.

### 19.1 User notification routes

```text
GET    /notifications
GET    /notifications/unread-count
GET    /notifications/{notification}
PATCH  /notifications/{notification}/read
POST   /notifications/mark-all-read
DELETE /notifications/{notification}
```

### 19.2 Preference routes

```text
GET    /notification-preferences
PUT    /notification-preferences
```

### 19.3 Template administration

```text
GET    /notification-templates
POST   /notification-templates
GET    /notification-templates/{template}
PUT    /notification-templates/{template}
POST   /notification-templates/{template}/preview
POST   /notification-templates/{template}/test
```

### 19.4 Delivery administration

```text
GET    /notification-deliveries
GET    /notification-deliveries/{delivery}
POST   /notification-deliveries/{delivery}/retry
```

Administrative endpoints must be permission-protected.

### 19.5 Webhooks

Potential routes:

```text
POST /webhooks/email/{provider}
POST /webhooks/sms/{provider}
POST /webhooks/whatsapp/{provider}
```

Webhook requirements:
- Verify provider signature.
- Validate event authenticity.
- Reject replayed events.
- Deduplicate provider events.
- Store relevant delivery updates.
- Never trust a webhook merely because its URL is difficult to guess.

## 20. SECURITY AND PRIVACY REQUIREMENTS

The notification subsystem must:

1. Enforce tenant isolation.
2. Enforce branch-level recipient restrictions.
3. Protect customer contact information.
4. Validate external provider webhooks.
5. Encrypt provider credentials at rest where appropriate.
6. Use HTTPS.
7. Protect invitation tokens.
8. Prevent unauthorized template editing.
9. Escape user-controlled template values.
10. Avoid sensitive information in logs.
11. Restrict message delivery endpoints.
12. Apply rate limits.
13. Maintain audit trails.
14. Respect customer consent and communication preferences.

Privacy and messaging obligations applicable in Tanzania must be assessed before activating SMS, email marketing or WhatsApp campaigns.

## 21. COMMUNICATION COST MANAGEMENT

### 21.1 Cost categories

Potential operating costs include:

- Email provider charges.
- SMS provider charges.
- WhatsApp messaging charges.
- Push notification infrastructure.
- Storage and queue processing.

### 21.2 Cost tracking

Track:

- Provider.
- Tenant.
- Channel.
- Message category.
- Number of messages.
- Delivery result.
- Provider cost.
- Billing period.

### 21.3 Commercial options

TamuTap may choose one of the following approaches:

**Option A — Included allowance**

Each subscription plan includes a monthly message allowance.

**Option B — Pay as you go**

Restaurants pay for external messages consumed.

**Option C — Hybrid**

Basic in-app alerts are included, while SMS and WhatsApp usage is billed separately.

Recommended initial approach: Hybrid.

The actual pricing and included allowances should be determined after provider cost verification and pilot usage measurement.

## 22. NOTIFICATION ANALYTICS

Platform administrators should be able to monitor:

- Messages generated.
- Messages sent.
- Delivery success rate.
- Delivery failure rate.
- Retry count.
- Provider response time.
- Cost per channel.
- Cost per tenant.
- Abnormal message volume.

Restaurant administrators should see relevant usage information for their own tenant.

Do not expose platform-wide provider costs or another tenant's communication usage to restaurant users.

## 23. TESTING REQUIREMENTS

### 23.1 Functional tests

- New notification creation.
- Read/unread behavior.
- Notification history.
- Unread count.
- Notification preferences.
- Realtime delivery.
- Order status alerts.
- Kitchen alerts.
- Payment alerts.
- Subscription reminders.
- Email templates.
- SMS delivery status.
- WhatsApp delivery status when integrated.

### 23.2 Reliability tests

- Queue retry.
- Worker restart.
- Duplicate event dispatch.
- Provider timeout.
- Provider rejection.
- Webhook retry.
- Realtime disconnect.
- Realtime reconnection.
- Expired invitation.
- Large notification volume.

### 23.3 Security tests

- Cross-tenant notification access.
- Unauthorized branch notifications.
- Unauthorized template modification.
- Invalid webhook signature.
- Replayed webhook.
- Unauthorized export or delivery log access.
- Template injection.
- Excessive message sending.

## 24. MVP IMPLEMENTATION ROADMAP

### Phase 1 — In-app notifications

- Notification database model.
- Notification service.
- Notification bell.
- Unread counter.
- Notification dropdown.
- Notification history.
- Mark as read.
- Basic event integration.

### Phase 2 — Realtime notifications

- Laravel Reverb.
- Laravel Echo.
- Private channels.
- Tenant authorization.
- Branch authorization.
- Order events.
- Kitchen events.
- Reconnection handling.

### Phase 3 — Email

- Email provider abstraction.
- Domain authentication.
- Staff invitations.
- Password and account messages.
- Subscription messages.
- Delivery logging.

### Phase 4 — SMS

- Provider evaluation.
- Provider integration.
- Delivery callbacks.
- Usage tracking.
- Cost controls.
- Customer order updates.

### Phase 5 — WhatsApp and push

- WhatsApp Business integration.
- Template management.
- Customer opt-in.
- Browser push.
- Mobile push.
- Advanced communication analytics.

## 25. ACCEPTANCE CRITERIA

| ID | Acceptance Criteria |
|---|---|
| NOT-001 | Users receive in-app notifications. |
| NOT-002 | Unread count updates correctly. |
| NOT-003 | Users can view notification history. |
| NOT-004 | Users can mark notifications as read. |
| NOT-005 | Users can mark all notifications as read. |
| NOT-006 | New notifications can appear in realtime. |
| NOT-007 | Realtime channels enforce tenant authorization. |
| NOT-008 | Branch notifications respect staff assignments. |
| NOT-009 | Order events trigger the appropriate notifications. |
| NOT-010 | Kitchen events trigger the appropriate alerts. |
| NOT-011 | Payment alerts reflect verified payment states. |
| NOT-012 | Notification preferences are enforced server-side. |
| NOT-013 | Email messages use reusable templates. |
| NOT-014 | Email delivery failures are recorded. |
| NOT-015 | External provider failures do not corrupt business transactions. |
| NOT-016 | Duplicate messages are prevented where idempotency is required. |
| NOT-017 | Provider delivery statuses are tracked when supported. |
| NOT-018 | Customer tracking links use secure tokens. |
| NOT-019 | SMS and WhatsApp messages require appropriate configuration and consent. |
| NOT-020 | Provider credentials are protected. |
| NOT-021 | Webhooks are authenticated and deduplicated. |
| NOT-022 | Communication usage can be monitored. |
| NOT-023 | Tenant communication data is isolated. |
| NOT-024 | Notification activities are auditable. |

## 26. OPEN IMPLEMENTATION DECISIONS

Before full implementation, confirm:

1. Selected email provider.
2. Selected Tanzania SMS provider.
3. Whether SMS is included in any subscription plan.
4. Whether WhatsApp is enabled during the first commercial release.
5. Whether customer phone numbers are required for QR orders.
6. Which notifications are mandatory.
7. Notification retention period.
8. Maximum notification volume per tenant.
9. Whether restaurants can customize customer messages.
10. Whether platform administrators can send platform-wide announcements.
11. Whether customer marketing messages are included in scope.
12. Final message pricing and usage limits.

## 27. FINAL DESIGN PRINCIPLES

The TamuTap notification subsystem must be reliable, secure, tenant-aware and cost-conscious.

The most important principles are:

- Send the right notification to the right person.
- Use realtime alerts for operational speed.
- Use database records for durable notification history.
- Never confuse a queued message with a delivered message.
- Never allow provider failures to damage restaurant transactions.
- Protect tenant and customer information.
- Make external messaging costs measurable.
- Respect communication preferences and consent.

## 28. DOCUMENT APPROVAL

| Role | Name | Signature | Date |
|---|---|---|---|
| Product Owner | __________________ | __________________ | __________ |
| Technical Lead | __________________ | __________________ | __________ |
| QA/Test Owner | __________________ | __________________ | __________ |
| Business Representative | __________________ | __________________ | __________ |

---

**END OF DOCUMENT — SS-NOT-015**

**Next Document:** Document 16 — SS-INT-016: Third-Party Integrations & External Services Specification.
