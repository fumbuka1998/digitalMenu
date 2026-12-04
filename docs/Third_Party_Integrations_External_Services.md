
# SAOLASERVE
# THIRD-PARTY INTEGRATIONS & EXTERNAL SERVICES SPECIFICATION

| Document Information | Details |
|---|---|
| Product Name | TamuTap |
| Document Title | Third-Party Integrations & External Services Specification |
| Document ID | SS-INT-016 |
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

---

# 1. DOCUMENT PURPOSE

This document defines the technical and functional requirements for integrating TamuTap with third-party platforms, APIs, payment gateways, communication services and external business systems.

The integration architecture must allow TamuTap to connect to external providers without tightly coupling its core business logic to any particular provider.

Examples include:

- Mobile money payment providers.
- Bank payment services.
- Payment aggregators.
- Email delivery platforms.
- SMS gateways.
- WhatsApp Business Platform.
- Cloud storage services.
- Analytics platforms.
- Accounting systems.
- Delivery platforms.
- Mapping and location services.
- Future government or fiscal systems, subject to separate requirements and approval.

The integration subsystem must provide:

1. Provider-independent integration architecture.
2. Secure credential management.
3. API request and response handling.
4. Webhook processing.
5. Retry and failure management.
6. Transaction reconciliation.
7. Integration monitoring.
8. Tenant-level configuration.
9. Platform-level provider management.
10. Integration usage and cost tracking.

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

# 3. INTEGRATION ARCHITECTURE

## 3.1 Architectural principles

TamuTap will use a provider-independent integration architecture.

The application must not directly depend on a particular external provider's request format, authentication method or response structure.

For example, the order/payment business logic must not depend directly on whether the restaurant uses Selcom, Pesapal, a bank integration or another payment provider.

Instead, the system will use internal interfaces and provider adapters.

## 3.2 High-level architecture

```text
                    SAOLASERVE APPLICATION
                              |
                              v
                    INTEGRATION SERVICE LAYER
                              |
          +-------------------+-------------------+
          |                   |                   |
          v                   v                   v
    Payment Adapter     Messaging Adapter    Storage Adapter
          |                   |                   |
          v                   v                   v
    Payment Providers   Email/SMS/WhatsApp    Cloud Storage
          |
          v
    External APIs
          |
          v
    Webhook / Callback Handler
          |
          v
    Webhook Verification
          |
          v
    Event Processing
          |
          v
    Internal Business Services
```

## 3.3 Core components

Recommended Laravel components:

- IntegrationManager.
- IntegrationRegistry.
- IntegrationConfigurationService.
- IntegrationCredentialService.
- IntegrationHealthService.
- IntegrationLogger.
- IntegrationWebhookController.
- IntegrationWebhookProcessor.
- IntegrationRetryService.
- IntegrationUsageService.
- ProviderAdapterResolver.

## 3.4 Provider adapter pattern

Every integration should implement a defined internal contract.

Example:

```php
interface IntegrationProviderInterface
{
    public function getProviderName(): string;

    public function validateConfiguration(array $config): bool;

    public function testConnection(): IntegrationHealthResult;

    public function getCapabilities(): array;
}
```

Specialized interfaces should extend this general contract.

For example:

```php
interface PaymentProviderInterface
    extends IntegrationProviderInterface
{
    public function initiatePayment(
        PaymentRequestData $request
    ): PaymentInitiationResult;

    public function verifyPayment(
        string $providerReference
    ): PaymentVerificationResult;

    public function processRefund(
        RefundRequestData $request
    ): RefundResult;
}
```

The exact interface should match each provider's actual capabilities. A provider that does not support refunds must not be forced to implement an unsupported operation.

# 4. INTEGRATION CATEGORIES

The system will organize external integrations into categories.

| Category | Purpose | Priority |
|---|---|---|
| Payment gateways | Accept digital payments | High |
| Email providers | Deliver email | High |
| SMS providers | Send SMS | Medium |
| WhatsApp Business | Customer messaging | Future |
| Cloud storage | Store files and images | Medium |
| Accounting systems | Financial data exchange | Future |
| Delivery platforms | External delivery orders | Future |
| Analytics platforms | Business intelligence | Future |
| Mapping services | Location and distance | Future |
| Fiscal systems | Fiscal receipt integration | Separate project |

# 5. PAYMENT GATEWAY INTEGRATIONS

## 5.1 Objectives

Payment integrations will allow restaurants to receive and track digital payments.

The architecture must support different providers without changing the order management or payment business logic.

## 5.2 Initial payment methods

The MVP should support:

- Cash.
- Manually recorded mobile money payments.
- Bank transfer.
- Other manually recorded payment methods configured by authorized restaurant administrators.

Automatic payment gateway processing should be introduced through separately tested provider integrations.

## 5.3 Tanzania payment ecosystem

Potential providers and services to investigate include:

| Provider / Service | Integration Purpose |
|---|---|
| M-Pesa | Mobile money |
| Airtel Money | Mobile money |
| Mixx by Yas | Mobile money |
| HaloPesa | Mobile money |
| Selcom | Payment aggregation and merchant services |
| Pesapal | Payment processing and aggregation |
| CRDB Lipa Hapa | Bank/merchant payment services |
| NMB merchant services | Bank/merchant payment services |

This list is an evaluation shortlist, not confirmation that every provider offers the required public API, merchant onboarding route or commercial terms.

Before integration, obtain current official documentation and confirm:

- Merchant eligibility.
- API access.
- Supported payment methods.
- Authentication requirements.
- Test environment.
- Production approval.
- Settlement process.
- Transaction charges.
- Refund support.
- Webhook or callback support.
- Reconciliation facilities.

## 5.4 Payment integration workflow

```text
Customer places order
        |
        v
TamuTap creates order
        |
        v
Payment initiation requested
        |
        v
Provider adapter selected
        |
        v
Payment request sent
        |
        v
Provider returns initiation response
        |
        v
Payment remains pending
        |
        v
Provider sends callback OR
TamuTap verifies payment
        |
        v
Signature/authenticity validation
        |
        v
Transaction reference validation
        |
        v
Amount and currency validation
        |
        v
Payment state updated
        |
        v
Order payment summary recalculated
```

## 5.5 Payment states

The internal payment state model must remain consistent across providers.

Suggested states:

- Pending.
- Processing.
- Successful.
- Failed.
- Cancelled.
- Expired.
- Refund Pending.
- Partially Refunded.
- Refunded.

Provider-specific states must be mapped to these internal states.

Unknown provider states must not automatically be treated as successful.

## 5.6 Payment request structure

Example internal request:

```json
{
  "tenant_id": "tenant_uuid",
  "branch_id": "branch_uuid",
  "order_id": "order_uuid",
  "amount": "25000.00",
  "currency": "TZS",
  "payment_method": "mobile_money",
  "customer_phone": "+255700000000",
  "idempotency_key": "pay-order-1024-001"
}
```

The phone number is illustrative.

The system must validate phone number format and provider-specific requirements before sending requests.

## 5.7 Payment provider response

Normalize provider responses:

```json
{
  "provider": "example_provider",
  "provider_reference": "EXT-123456",
  "internal_payment_reference": "PAY-0001024",
  "status": "pending",
  "amount": "25000.00",
  "currency": "TZS",
  "message": "Payment request initiated"
}
```

This is an internal normalized representation, not a real provider response schema.

## 5.8 Payment verification requirements

Before marking a payment successful, verify:

1. Provider authenticity.
2. Transaction reference.
3. Internal payment reference.
4. Amount.
5. Currency.
6. Merchant or account identity.
7. Transaction status.
8. Duplicate processing status.
9. Tenant and order association.

A browser redirect or customer screenshot is not sufficient evidence of payment.

## 5.9 Payment reconciliation

The system must support comparing internal transactions against provider records.

Reconciliation should identify:

- Successful provider payment not recorded internally.
- Internal payment marked successful but provider reports failure.
- Amount mismatch.
- Duplicate provider transaction.
- Unknown provider reference.
- Delayed settlement.
- Refund mismatch.

Authorized administrators should be able to investigate discrepancies.

## 5.10 Refund integration

Refund processing must be provider-aware.

Requirements:

- Verify original payment.
- Verify refundable balance.
- Prevent over-refunding.
- Record refund request.
- Require appropriate permission.
- Submit refund through the provider when supported.
- Verify refund outcome.
- Preserve original payment records.
- Record provider refund reference.

Do not assume all payment providers support API-based refunds.

# 6. PAYMENT SECURITY

The following requirements are mandatory:

- HTTPS for external API calls.
- Secure API credential storage.
- Provider signature verification.
- Webhook replay protection.
- Idempotency.
- Rate limiting.
- Request timeout.
- Amount and currency validation.
- Transaction reference uniqueness.
- Audit logging.
- No storage of card security codes.
- No unnecessary storage of sensitive payment credentials.

Payment operations must use database transactions and appropriate locking to prevent duplicate processing.

Financial amounts must use DECIMAL-compatible representations.

# 7. EMAIL SERVICE INTEGRATIONS

## 7.1 Objectives

Email integrations support transactional and administrative communication.

Use cases:

- Staff invitations.
- Password resets.
- Account verification.
- Subscription reminders.
- Export completion.
- Security alerts.
- Support communication.

## 7.2 Provider architecture

Recommended interface:

```php
interface EmailProviderInterface
{
    public function send(
        EmailMessageData $message
    ): DeliveryResult;

    public function getDeliveryStatus(
        string $providerMessageId
    ): DeliveryStatusResult;
}
```

Provider candidates may include established transactional email services and a properly configured SMTP service.

Provider selection should consider:

- API reliability.
- Deliverability.
- Domain authentication.
- Pricing.
- Bounce handling.
- Suppression management.
- Support.
- Data-processing terms.

## 7.3 Email configuration

The system should support:

- SMTP host.
- SMTP port.
- Encryption method.
- Username.
- Password or API credential.
- Sender name.
- Sender address.
- Reply-to address.

Credentials must never be exposed to frontend JavaScript.

## 7.4 Email delivery tracking

Track:

- Queued.
- Submitted.
- Delivered where confirmed.
- Bounced.
- Rejected.
- Failed.
- Unknown.

A successful SMTP/API submission is not necessarily proof that the recipient received or read the email.

# 8. SMS SERVICE INTEGRATIONS

## 8.1 Objectives

SMS integrations will support customer and operational messaging.

Potential use cases:

- Order confirmation.
- Order-ready message.
- Staff invitation.
- Important subscription notification.
- Account verification where appropriate.

## 8.2 Provider interface

```php
interface SmsProviderInterface
{
    public function send(
        SmsMessageData $message
    ): DeliveryResult;

    public function getDeliveryStatus(
        string $providerMessageId
    ): DeliveryStatusResult;
}
```

## 8.3 Provider evaluation

Evaluate Tanzania-focused providers using:

- API documentation.
- Sender ID registration.
- Delivery reports.
- API authentication.
- Message pricing.
- Bulk delivery support.
- Webhook support.
- Reliability.
- Support arrangements.
- Applicable regulatory requirements.

## 8.4 SMS usage limits

The platform should support:

- Per-tenant limits.
- Monthly usage limits.
- Rate limits.
- Cost tracking.
- Duplicate prevention.
- Abuse detection.
- Optional prepaid message credits.

# 9. WHATSAPP BUSINESS INTEGRATION

## 9.1 Objectives

WhatsApp integration may allow restaurants to communicate with customers through approved business messaging services.

Potential functionality:

- Order confirmations.
- Order progress.
- Ready-for-collection messages.
- Customer support.
- Reservation updates in a future release.

## 9.2 Integration architecture

Use a dedicated WhatsApp provider adapter.

```php
interface WhatsAppProviderInterface
{
    public function sendTemplate(
        WhatsAppTemplateMessageData $message
    ): DeliveryResult;

    public function processWebhook(
        array $payload
    ): WebhookProcessingResult;
}
```

## 9.3 Requirements

- Approved business messaging setup.
- Appropriate customer consent.
- Approved templates where required.
- Secure API credentials.
- Delivery tracking.
- Webhook validation.
- Provider error handling.
- Cost monitoring.
- Tenant-level configuration.

## 9.4 Restrictions

The system must comply with the applicable WhatsApp Business Platform policies.

It must not send unsolicited promotional messages.

Do not use unofficial automation methods that bypass the approved platform.

# 10. CLOUD STORAGE INTEGRATION

## 10.1 Objectives

External storage may be used for:

- Restaurant logos.
- Menu images.
- Staff profile images.
- Export files.
- Reports.
- Generated documents.
- Other approved attachments.

## 10.2 Storage architecture

Laravel filesystem abstraction should be used.

Example storage interface:

```php
interface StorageProviderInterface
{
    public function upload(
        string $path,
        mixed $file
    ): StorageResult;

    public function delete(
        string $path
    ): bool;

    public function temporaryUrl(
        string $path,
        int $expiryMinutes
    ): ?string;
}
```

## 10.3 Storage providers

Potential choices:

- Local VPS storage.
- S3-compatible object storage.
- Other cloud storage providers.

For initial deployment, local storage may be acceptable for selected files, but production backups must be independent of the application server.

## 10.4 Security requirements

- Validate uploaded file type.
- Validate file size.
- Generate safe filenames.
- Prevent executable uploads.
- Restrict private documents.
- Use temporary URLs where supported.
- Enforce tenant access.
- Apply retention policies.
- Back up important files.

# 11. ACCOUNTING SYSTEM INTEGRATIONS

## 11.1 Objectives

Future integrations may allow restaurant owners to export or synchronize financial information with accounting platforms.

Potential functionality:

- Sales summaries.
- Payment summaries.
- Tax-related reports.
- Refund summaries.
- Expenses.
- Cashier reconciliation.
- Settlement records.

## 11.2 Integration principles

Accounting integrations must use normalized financial records.

The system must preserve:
- Original order totals.
- Payment records.
- Refund records.
- Currency.
- Transaction dates.
- Historical snapshots.

Do not recalculate old financial transactions using current menu prices.

## 11.3 Initial approach

For MVP, provide CSV and Excel exports through Document 14 functionality.

Direct accounting API integration can be added after identifying the most relevant platforms used by target restaurants.

## 11.4 Fiscal compliance boundary

TamuTap operational receipts are not automatically TRA fiscal receipts.

Any fiscal integration requires a separate technical, legal and regulatory assessment.

Before implementation, verify:
- Applicable TRA requirements.
- Approved integration mechanisms.
- Certification or approval requirements.
- Fiscal device requirements.
- Data retention obligations.

Do not market an ordinary TamuTap receipt as a compliant fiscal receipt.

# 12. DELIVERY PLATFORM INTEGRATIONS

## 12.1 Future objectives

TamuTap may eventually integrate with external delivery services.

Potential functionality:

- Receive external delivery orders.
- Sync menu availability.
- Receive customer delivery information.
- Track order status.
- Notify restaurant staff.
- Update delivery status.

## 12.2 Architecture

Use a delivery platform adapter.

```php
interface DeliveryPlatformInterface
{
    public function receiveOrder(
        array $payload
    ): ExternalOrderResult;

    public function updateOrderStatus(
        string $externalOrderId,
        string $status
    ): IntegrationResult;

    public function synchronizeMenu(): IntegrationResult;
}
```

## 12.3 Important rules

- External order IDs must be unique within their provider context.
- External orders must map to the correct tenant and branch.
- Menu prices must be validated.
- Duplicate orders must be prevented.
- Order status mapping must be explicit.
- Customer information must be protected.

# 13. MAPS AND LOCATION SERVICES

Future location integrations may support:

- Restaurant location display.
- Branch location.
- Delivery addresses.
- Distance estimates.
- Location-based discovery.
- Delivery route planning.

Potential services include commercial map APIs and open mapping platforms.

Before selecting a provider, evaluate:

- Coverage in Tanzania.
- Accuracy.
- API restrictions.
- Pricing.
- Rate limits.
- Licensing.
- Geocoding quality.

The MVP should not depend on map services for ordinary restaurant operations.

# 14. ANALYTICS AND EXTERNAL DATA SERVICES

Future integrations may support:

- Website analytics.
- Product usage analytics.
- Business intelligence.
- Marketing campaign analytics.
- Operational dashboards.

Requirements:

- Avoid sending customer personal information unnecessarily.
- Support tenant-specific analytics.
- Respect applicable privacy requirements.
- Allow platform administrators to monitor aggregate usage.
- Separate product analytics from financial source-of-truth records.

External analytics must never replace internal order and payment records.

# 15. INTEGRATION CONFIGURATION MANAGEMENT

## 15.1 Configuration levels

Integrations may be configured at:

1. Platform level.
2. Tenant level.
3. Branch level where appropriate.

Examples:

| Integration | Configuration Level |
|---|---|
| Default email provider | Platform |
| Platform SMS account | Platform |
| Restaurant-owned SMS account | Tenant |
| Payment merchant account | Tenant |
| Branch-specific payment configuration | Optional |
| Storage provider | Platform |
| WhatsApp business account | Tenant or platform-managed arrangement |

## 15.2 Integration settings UI

Platform administrators should be able to:

- View available integrations.
- Enable or disable providers.
- Configure platform credentials.
- View provider health.
- View integration errors.
- Monitor usage.
- View webhook activity.

Restaurant administrators should be able to:

- View available integrations.
- Connect supported merchant accounts.
- Test configuration.
- Enable or disable permitted integrations.
- View usage.
- View integration status.

## 15.3 Integration status

Suggested statuses:

- Not Configured.
- Disabled.
- Configured.
- Testing.
- Active.
- Degraded.
- Failed.
- Suspended.

## 15.4 Credential storage

Credentials must:

- Be encrypted at rest where appropriate.
- Never be returned in API responses.
- Never appear in frontend source code.
- Never be written to application logs.
- Be accessible only to authorized backend services.
- Support rotation.
- Be revoked when an integration is disconnected.

# 16. DATABASE DESIGN

Recommended logical entities:

## 16.1 `integration_providers`

Stores provider definitions.

Suggested columns:

- id
- provider_key
- provider_name
- integration_category
- description
- is_available
- created_at
- updated_at

## 16.2 `tenant_integrations`

Stores tenant integration configurations.

Suggested columns:

- id
- uuid
- tenant_id
- branch_id nullable
- provider_id
- configuration_encrypted
- status
- environment
- connected_at nullable
- last_tested_at nullable
- created_at
- updated_at

## 16.3 `integration_credentials`

Optional separate credential storage.

Suggested columns:

- id
- tenant_integration_id
- credential_key
- encrypted_value
- expires_at nullable
- rotated_at nullable
- created_at
- updated_at

## 16.4 `integration_logs`

Suggested columns:

- id
- tenant_id nullable
- tenant_integration_id nullable
- provider_id
- operation
- request_reference
- response_status
- duration_ms
- success
- error_code nullable
- created_at

Do not store full sensitive request or response payloads by default.

## 16.5 `integration_webhooks`

Suggested columns:

- id
- provider_id
- tenant_id nullable
- external_event_id
- event_type
- signature_valid
- processing_status
- received_at
- processed_at nullable
- error_message nullable
- created_at

## 16.6 `integration_usage_records`

Suggested columns:

- id
- tenant_id nullable
- provider_id
- integration_category
- operation
- usage_quantity
- cost_amount nullable
- currency nullable
- usage_period
- created_at

## 16.7 Database rules

- Enforce unique provider keys.
- Enforce unique external event identifiers within the appropriate provider scope.
- Add indexes for tenant and provider lookup.
- Encrypt sensitive credentials.
- Apply retention policies to logs.
- Avoid duplicating payment records already managed by the financial subsystem.
- Reconcile the final schema with SS-DDD-003 before migration.

# 17. API DESIGN

Suggested endpoints under `/api/v1`.

## 17.1 Integration discovery

```text
GET /integrations
GET /integrations/{provider}
```

## 17.2 Tenant integration management

```text
GET    /tenant/integrations
POST   /tenant/integrations
GET    /tenant/integrations/{integration}
PUT    /tenant/integrations/{integration}
DELETE /tenant/integrations/{integration}
POST   /tenant/integrations/{integration}/test
```

## 17.3 Integration monitoring

```text
GET /tenant/integrations/{integration}/health
GET /tenant/integrations/{integration}/logs
GET /tenant/integrations/{integration}/usage
```

## 17.4 Platform administration

```text
GET /platform/integration-providers
POST /platform/integration-providers
PUT /platform/integration-providers/{provider}
GET /platform/integration-logs
GET /platform/integration-health
```

## 17.5 Webhook endpoints

Webhook routes should be provider-specific where necessary.

Example:

```text
POST /webhooks/payments/{provider}
POST /webhooks/email/{provider}
POST /webhooks/sms/{provider}
POST /webhooks/whatsapp/{provider}
POST /webhooks/delivery/{provider}
```

Webhook endpoints must not rely on ordinary browser session authentication.

They must implement provider-specific signature verification and replay protection.

# 18. WEBHOOK PROCESSING ARCHITECTURE

## 18.1 Processing workflow

```text
External Provider
       |
       v
Webhook Endpoint
       |
       v
Read Raw Request
       |
       v
Verify Signature
       |
       v
Validate Provider Event
       |
       v
Check Duplicate Event
       |
       v
Persist Webhook Record
       |
       v
Dispatch Processing Job
       |
       v
Map External Event
       |
       v
Update Internal State
       |
       v
Record Processing Result
```

## 18.2 Webhook requirements

- Verify signatures using the provider's official method.
- Use the raw request body when required for signature validation.
- Validate timestamps where supported.
- Reject expired or replayed requests.
- Deduplicate events.
- Process events asynchronously where appropriate.
- Store processing status.
- Support safe retries.
- Keep a traceable event reference.

## 18.3 Idempotency

Webhook retries must not cause:

- Duplicate successful payments.
- Duplicate refunds.
- Duplicate orders.
- Duplicate customer messages.
- Duplicate accounting entries.

Use provider event IDs and transaction references to identify already processed events.

## 18.4 Webhook response behavior

Return the response required by the provider's official webhook specification.

Where asynchronous processing is supported, acknowledge a valid event only after it has been safely persisted for processing.

# 19. INTEGRATION FAILURE MANAGEMENT

## 19.1 Common failure scenarios

| Failure | Required Behavior |
|---|---|
| Provider unavailable | Retry according to policy |
| API timeout | Record uncertain result and verify before repeating financial action |
| Invalid credentials | Mark integration degraded or failed |
| Invalid webhook signature | Reject and log security event |
| Duplicate webhook | Ignore duplicate business processing |
| Rate limit exceeded | Apply backoff |
| Provider maintenance | Alert administrators |
| Payment status unknown | Keep payment pending until verified |
| Storage upload failure | Report failure and preserve source when safe |
| Email bounce | Record bounce and avoid endless retries |

## 19.2 Circuit breaker

For frequently failing external services, consider a circuit breaker.

Suggested states:

- Closed: normal operation.
- Open: requests temporarily blocked.
- Half-open: limited test requests allowed.

The circuit breaker prevents repeated requests from overwhelming a failing provider.

## 19.3 Manual recovery

Authorized administrators should be able to:

- View failed integration jobs.
- Inspect safe diagnostic information.
- Retry eligible operations.
- Verify uncertain payments.
- Reconcile external transactions.
- Disable an unhealthy integration.

A manual retry must not bypass idempotency or authorization checks.

# 20. RATE LIMITING AND API MANAGEMENT

The system must protect itself and external providers from excessive requests.

Requirements:

- Per-provider rate limits.
- Per-tenant rate limits.
- Per-endpoint limits.
- Queue-based throttling.
- Timeout configuration.
- Request-size limits.
- Connection limits where appropriate.
- Retry backoff.
- Provider quota monitoring.

Respect rate limits documented by each external provider.

# 21. INTEGRATION SECURITY

Security controls include:

1. HTTPS/TLS for all external connections.
2. Secure API credentials.
3. Credential encryption at rest.
4. Least-privilege access.
5. Webhook signature verification.
6. Replay protection.
7. Idempotency.
8. Request and response validation.
9. Timeout protection.
10. Rate limiting.
11. Safe logging.
12. Audit logging.
13. Tenant isolation.
14. Secret rotation.
15. Dependency security.
16. Network access restrictions where practical.

Integration configuration endpoints must be protected by RBAC and object-level authorization.

Never trust a tenant ID supplied by a browser without validating the authenticated user's membership.

# 22. INTEGRATION MONITORING

Platform administrators should monitor:

- Provider availability.
- API response time.
- Success rate.
- Failure rate.
- Webhook processing delay.
- Queue backlog.
- Retry count.
- Provider rate-limit errors.
- Monthly usage.
- Estimated costs.
- Integration status per tenant.

Suggested health classifications:

| Status | Meaning |
|---|---|
| Healthy | Operating normally |
| Degraded | Some failures or elevated latency |
| Unavailable | Provider cannot be reached |
| Misconfigured | Credentials or settings invalid |
| Suspended | Disabled by authorized administration |

# 23. LOGGING AND AUDIT

Log:

- Provider name.
- Tenant reference where applicable.
- Integration operation.
- Internal request reference.
- External transaction reference where safe.
- Response status.
- Processing duration.
- Error classification.
- Retry count.
- Timestamp.

Do not log:

- API secrets.
- Passwords.
- Authentication tokens.
- Full card data.
- Sensitive personal information.
- Unnecessary customer contact details.

Sensitive integration configuration changes must be auditable.

# 24. TESTING REQUIREMENTS

## 24.1 Unit tests

- Provider adapter selection.
- Configuration validation.
- Credential encryption/decryption.
- Response normalization.
- Status mapping.
- Error mapping.
- Idempotency behavior.

## 24.2 Integration tests

- Payment initiation.
- Payment verification.
- Refund processing.
- Email submission.
- SMS submission.
- Storage upload.
- Webhook verification.
- Webhook processing.

Use provider sandbox environments where available.

## 24.3 Failure tests

- Provider timeout.
- Invalid API key.
- Rate limit response.
- Invalid response payload.
- Duplicate webhook.
- Invalid signature.
- Queue retry.
- Connection interruption.
- Partial failure.

## 24.4 Security tests

- Cross-tenant integration access.
- Credential exposure.
- Unauthorized configuration changes.
- Webhook replay.
- Forged payment callback.
- Amount manipulation.
- Duplicate payment processing.
- Unauthorized integration logs.

# 25. MVP AND FUTURE SCOPE

## 25.1 MVP scope

The MVP should prioritize:

- Manual cash payments.
- Manual mobile money payment recording.
- Manual bank payment recording.
- Provider-independent payment architecture.
- Email provider integration.
- Basic storage abstraction.
- Secure webhook foundation.
- Integration logging.
- Basic integration health monitoring.

Automatic payment gateway support should be included only after the selected provider's merchant onboarding, official API documentation and test environment have been verified.

## 25.2 Post-MVP scope

- Automatic mobile money payments.
- Payment aggregator integrations.
- Automated refunds where supported.
- SMS messaging.
- WhatsApp Business.
- Advanced payment reconciliation.
- Cloud object storage.
- Accounting platform integration.
- Delivery platform integration.
- Mapping services.
- Advanced analytics integrations.

## 25.3 Separate project scope

The following require independent discovery and technical approval:

- TRA fiscal integration.
- Government systems.
- Banking core systems.
- Complex ERP synchronization.
- Third-party delivery marketplace integrations.

# 26. IMPLEMENTATION ROADMAP

## Phase 1 — Integration foundation

Tasks:
- Create integration provider registry.
- Create integration configuration service.
- Implement provider interfaces.
- Implement credential protection.
- Implement integration status management.
- Create integration logs.
- Add platform and tenant authorization.

## Phase 2 — Email and storage

Tasks:
- Implement email adapter.
- Configure transactional email.
- Add domain verification.
- Implement storage abstraction.
- Add upload security.
- Add failure logging.

## Phase 3 — Payment integration foundation

Tasks:
- Implement payment provider interface.
- Implement normalized payment requests.
- Implement normalized payment responses.
- Implement webhook handling.
- Add idempotency.
- Add reconciliation support.
- Test against a verified provider sandbox.

## Phase 4 — Tanzania payment integration

Tasks:
- Evaluate available providers.
- Obtain merchant/API access.
- Review official documentation.
- Implement the selected adapter.
- Test payment initiation.
- Test payment verification.
- Test refunds if supported.
- Test settlement and reconciliation.
- Complete security review.

## Phase 5 — SMS and WhatsApp

Tasks:
- Evaluate providers.
- Configure credentials.
- Implement provider adapters.
- Implement delivery tracking.
- Add tenant usage limits.
- Add cost monitoring.
- Validate consent and compliance.

## Phase 6 — Advanced integrations

Tasks:
- Accounting.
- Delivery.
- Analytics.
- Mapping.
- Additional payment providers.
- Additional communication providers.

# 27. ACCEPTANCE CRITERIA

| ID | Acceptance Criteria |
|---|---|
| INT-001 | TamuTap supports a provider-independent integration architecture. |
| INT-002 | Integration providers can be registered and managed. |
| INT-003 | Tenant integrations are isolated. |
| INT-004 | Integration credentials are protected. |
| INT-005 | Authorized administrators can configure integrations. |
| INT-006 | Integration connection tests are supported where applicable. |
| INT-007 | Integration health can be monitored. |
| INT-008 | External API requests use HTTPS. |
| INT-009 | Payment responses are normalized internally. |
| INT-010 | Payment verification checks amount and currency. |
| INT-011 | Duplicate payment processing is prevented. |
| INT-012 | Refunds preserve original financial records. |
| INT-013 | Webhook signatures are verified. |
| INT-014 | Webhook replay is prevented. |
| INT-015 | Duplicate webhook events do not duplicate business actions. |
| INT-016 | External provider failures are logged. |
| INT-017 | Eligible failed operations can be retried safely. |
| INT-018 | API credentials are never exposed to the frontend. |
| INT-019 | Integration usage can be tracked. |
| INT-020 | Provider costs can be recorded where available. |
| INT-021 | Integration logs do not expose secrets. |
| INT-022 | Integration configuration changes are auditable. |
| INT-023 | Email integration supports transactional messages. |
| INT-024 | SMS integration supports delivery tracking where available. |
| INT-025 | Payment reconciliation can identify discrepancies. |
| INT-026 | Integration endpoints enforce authorization. |
| INT-027 | Provider-specific implementations are tested independently. |
| INT-028 | Operational receipts are not misrepresented as TRA fiscal receipts. |

# 28. OPEN IMPLEMENTATION DECISIONS

The following decisions must be made before production integration work:

1. Which email provider will TamuTap use?
2. Which Tanzania payment provider will be integrated first?
3. Will restaurants connect their own merchant accounts or use a platform-managed arrangement?
4. Which SMS provider offers the best commercial and technical fit?
5. Will WhatsApp Business be available in the first commercial release?
6. Which cloud storage provider will be used?
7. What are the integration usage limits for each subscription plan?
8. How will external provider costs be charged to tenants?
9. Which accounting systems are most important to target restaurants?
10. Is direct TRA fiscal integration commercially and technically justified?
11. Which external services require tenant-level configuration?
12. What integration data retention periods are appropriate?

# 29. FINAL DESIGN PRINCIPLES

TamuTap integrations must follow these principles:

- Never tightly couple core business logic to a single external provider.
- Keep internal financial records authoritative.
- Verify external payment events before changing payment states.
- Protect API credentials and customer information.
- Make webhook processing idempotent.
- Record external integration failures.
- Support safe retries and reconciliation.
- Monitor provider performance and operating costs.
- Keep tenant configurations isolated.
- Verify official provider documentation before implementation.
- Introduce new integrations only when they provide measurable business value.

# 30. DOCUMENT APPROVAL

| Role | Name | Signature | Date |
|---|---|---|---|
| Product Owner | __________________ | __________________ | __________ |
| Technical Lead | __________________ | __________________ | __________ |
| Security Reviewer | __________________ | __________________ | __________ |
| Business Representative | __________________ | __________________ | __________ |

---

**END OF DOCUMENT — SS-INT-016**

**Next Document:** Document 17 — SS-LOG-017: System Logging, Monitoring, Observability & Audit Trail Specification.
