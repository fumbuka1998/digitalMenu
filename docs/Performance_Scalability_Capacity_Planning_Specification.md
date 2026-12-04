
# SAOLASERVE
# PERFORMANCE, SCALABILITY & CAPACITY PLANNING SPECIFICATION

| Document Information | Details |
|---|---|
| Product Name | TamuTap |
| Document Title | Performance, Scalability & Capacity Planning Specification |
| Document ID | SS-PER-018 |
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

This document defines the performance, scalability and capacity requirements for TamuTap.

It establishes the expected performance of the system and provides guidelines for scaling the application as the number of restaurants, branches, staff members, orders and concurrent users increases.

The document covers:

- Application response times.
- POS performance.
- QR menu performance.
- Order processing performance.
- Kitchen display performance.
- Database optimization.
- Redis caching.
- Queue processing.
- Realtime communication.
- Infrastructure sizing.
- Concurrent user capacity.
- Load testing.
- Stress testing.
- Capacity forecasting.
- Performance monitoring.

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

# 3. PERFORMANCE OBJECTIVES

TamuTap must provide a responsive experience for restaurant operations.

The main objectives are:

1. Fast POS operations.
2. Fast QR menu loading.
3. Reliable order submission.
4. Low-latency kitchen updates.
5. Fast menu search.
6. Efficient reporting.
7. Stable database performance.
8. Efficient resource consumption.
9. Support for increasing concurrent users.
10. Ability to scale without redesigning the entire application.

Performance is a core business requirement because delays can directly affect restaurant service.

# 4. SYSTEM WORKLOAD PROFILE

## 4.1 Main user groups

TamuTap workloads originate from:

- Restaurant owners.
- Restaurant managers.
- Cashiers.
- Waiters.
- Kitchen staff.
- Bar staff.
- Accountants.
- Platform administrators.
- Customers scanning QR menus.

## 4.2 Workload categories

| Workload | Typical Operations | Performance Importance |
|---|---|---|
| Public QR menu | View categories and menu items | High |
| Customer ordering | Submit orders and track status | Critical |
| POS | Create and manage orders | Critical |
| Kitchen display | Receive and update tickets | Critical |
| Payment processing | Record and verify payments | Critical |
| Dashboard | Display business summaries | Medium |
| Reports | Generate sales and financial reports | Medium |
| Menu management | Update items and prices | Medium |
| Staff management | Manage accounts and permissions | Medium |
| Platform administration | Manage tenants and subscriptions | Medium |

## 4.3 Peak workload scenarios

The system must consider:

- Lunch rush.
- Dinner rush.
- Weekend traffic.
- Public holidays.
- Special restaurant events.
- Promotional campaigns.
- Multiple branches operating simultaneously.
- Sudden increases in QR menu traffic.

A restaurant may generate a large number of requests within a short period even if its daily traffic is relatively low.

# 5. PERFORMANCE TARGETS

The following targets are proposed engineering objectives. They are not measured guarantees and must be validated through load testing.

## 5.1 Application response targets

| Operation | Target |
|---|---|
| Login | Under 2 seconds |
| Dashboard initial load | Under 3 seconds |
| QR menu initial data response | Under 2 seconds |
| Menu category navigation | Under 1 second |
| Menu item search | Under 1 second |
| POS product selection | Under 500 ms where locally available |
| Add item to cart | Under 300 ms |
| Submit order | Under 3 seconds |
| Update order status | Under 2 seconds |
| Kitchen event delivery | Under 2 seconds |
| Record manual payment | Under 2 seconds |
| Ordinary report generation | Under 5 seconds |
| Notification unread count | Under 1 second |

These measurements should distinguish between server response time and complete browser rendering time.

## 5.2 API performance

Recommended API targets under the defined test workload:

| Metric | Target |
|---|---|
| Common read API p50 | Under 300 ms |
| Common read API p95 | Under 800 ms |
| Common write API p95 | Under 1.5 seconds |
| Critical order API p95 | Under 2 seconds |
| API error rate under normal load | Below 1% |

External provider response time must be measured separately from TamuTap processing time.

## 5.3 Realtime performance

| Operation | Target |
|---|---|
| New kitchen ticket broadcast | Under 2 seconds |
| Order status broadcast | Under 2 seconds |
| Notification broadcast | Under 2 seconds |
| Realtime reconnect | Recover without losing authoritative data |

The database remains the source of truth.

# 6. PERFORMANCE MEASUREMENT PRINCIPLES

Performance testing must define:

- Test environment.
- Application version.
- Database size.
- Number of tenants.
- Number of branches.
- Concurrent users.
- Request mix.
- Test duration.
- Network conditions.
- Cache state.
- Measurement method.

Every reported performance result must include the workload under which it was measured.

Do not report a system as supporting a specific number of users without a repeatable test.

# 7. INITIAL CAPACITY PLANNING

## 7.1 Initial pilot infrastructure

A proposed starting VPS configuration:

| Resource | Proposed Capacity |
|---|---|
| CPU | 2–4 vCPU |
| RAM | 4–8 GB |
| Storage | 80–160 GB SSD |
| Database | MySQL 8+ |
| Cache/Queue | Redis |
| Web server | Nginx |
| Runtime | PHP-FPM |
| Realtime | Laravel Reverb |

This is an initial pilot planning estimate, not a guaranteed capacity specification.

Actual capacity depends on:
- Request volume.
- PHP worker configuration.
- Database workload.
- Queue processing.
- Realtime connections.
- Report generation.
- File storage.
- Traffic patterns.

## 7.2 Infrastructure separation

Initially, the application and database may run on the same VPS to control costs.

As usage increases, consider separating:

1. Web application.
2. Database.
3. Redis.
4. Queue workers.
5. Realtime service.
6. File storage.
7. Monitoring services.

Separation should be introduced when measurements justify the additional operational complexity.

# 8. SCALABILITY STRATEGY

## 8.1 Initial architecture

TamuTap will begin as a modular monolith.

This is recommended because it provides:
- Simpler deployment.
- Lower infrastructure cost.
- Easier development.
- Shared business transactions.
- Fewer operational dependencies.

The system should not introduce microservices merely because it is a SaaS application.

## 8.2 Horizontal scaling

The application should be designed to support multiple application instances.

Possible architecture:

```text
                    INTERNET
                       |
                       v
                  LOAD BALANCER
                       |
             +---------+---------+
             |                   |
             v                   v
        APP SERVER 1        APP SERVER 2
             |                   |
             +---------+---------+
                       |
             +---------+---------+
             |                   |
             v                   v
          MYSQL                REDIS
             |                   |
             |             +-----+------+
             |             |            |
             |             v            v
             |        QUEUE WORKERS   REVERB
             |
             v
       BACKUP / REPLICA
```

This is a future scaling model, not a requirement for the initial pilot.

## 8.3 Stateless application design

Application instances should avoid storing critical user state only in local memory or local files.

Use shared services for:
- Sessions where required.
- Cache.
- Queues.
- Realtime broadcasting.
- Shared file storage.

This allows traffic to be distributed between application instances.

## 8.4 Database scaling

Potential improvements:

- Query optimization.
- Index optimization.
- Connection management.
- Read replicas.
- Database partitioning where justified.
- Archiving historical records.
- Separating analytical workloads.

Read replicas must not be used for operations that require immediate consistency without considering replication lag.

Payment and order writes must use the authoritative database.

# 9. DATABASE PERFORMANCE

## 9.1 Critical tables

The following tables require particular attention:

- tenants.
- branches.
- users.
- memberships.
- menu_categories.
- menu_items.
- restaurant_tables.
- orders.
- order_items.
- kitchen_tickets.
- kitchen_ticket_items.
- payments.
- refunds.
- cashier_shifts.
- notifications.
- audit_logs.

Final table names must follow SS-DDD-003.

## 9.2 Indexing requirements

Indexes should support common filtering and sorting operations.

Examples:

Orders:
- tenant_id.
- branch_id.
- status.
- created_at.
- order_number.

Payments:
- tenant_id.
- branch_id.
- order_id.
- status.
- created_at.
- provider_reference where applicable.

Menu items:
- tenant_id.
- category_id.
- is_available.
- sort_order.

Notifications:
- user_id.
- read_at.
- created_at.

Audit logs:
- tenant_id.
- branch_id.
- actor_user_id.
- action.
- created_at.

Avoid adding indexes without reviewing their effect on writes and storage.

## 9.3 Query optimization

Developers must:

- Avoid N+1 queries.
- Use eager loading appropriately.
- Select only required columns.
- Paginate large collections.
- Avoid unnecessary relationship loading.
- Use database indexes.
- Avoid loading complete historical datasets.
- Review slow queries.
- Use transactions appropriately.

## 9.4 Reporting queries

Reports must not unnecessarily block POS transactions.

For expensive reports:
- Use optimized aggregate queries.
- Apply date filters.
- Limit result sizes.
- Cache suitable summaries.
- Run long exports asynchronously.
- Consider reporting tables or replicas in future.

## 9.5 Transaction management

Critical operations must use transactions.

Examples:
- Creating an order and its items.
- Recording a payment.
- Processing a refund.
- Closing a cashier shift.

Transactions should be short and should not wait for external API calls.

# 10. CACHING STRATEGY

## 10.1 Purpose

Caching reduces repeated database queries and improves response time.

## 10.2 Redis usage

Redis may support:

- Application cache.
- Queue management.
- Rate limiting.
- Realtime broadcasting infrastructure.
- Temporary coordination data.

## 10.3 Suitable cache candidates

Examples:

- Restaurant public profile.
- Branch details.
- Public menu categories.
- Public menu item data.
- Menu display configuration.
- Feature availability.
- Subscription feature definitions.
- Frequently used reference data.

## 10.4 Cache invalidation

When menu information changes:
- Invalidate the relevant menu cache.
- Update the cache version or key.
- Ensure the public QR menu displays the latest published information.

When a price changes:
- New orders must use the latest authoritative price.
- Existing orders must preserve their historical price snapshots.

## 10.5 Cache isolation

Tenant-specific cache keys must include tenant and relevant branch context.

Example:

```text
tenant:{tenant_id}:branch:{branch_id}:menu
tenant:{tenant_id}:settings
tenant:{tenant_id}:dashboard:{date}
```

Never use a shared cache key that could return one restaurant's data to another restaurant.

## 10.6 Cache rules

- MySQL remains the source of truth.
- Cache failures must not corrupt business records.
- Critical financial operations must not rely on cached totals.
- Cache expiration must be configured.
- Sensitive data must not be cached unnecessarily.

# 11. POS PERFORMANCE

## 11.1 Objectives

The POS must remain responsive during busy restaurant periods.

## 11.2 Requirements

- Fast menu loading.
- Fast category switching.
- Fast item selection.
- Immediate local cart updates.
- Responsive modifier selection.
- Fast quantity changes.
- Reliable order submission.
- Fast payment recording.
- Fast receipt display.
- Minimal unnecessary page reloads.

## 11.3 Frontend optimization

Use:
- AJAX for appropriate operations.
- Efficient DOM updates.
- Event delegation.
- Debounced search.
- Lazy loading where useful.
- Pagination or virtualized lists for large datasets where justified.
- Minified production assets.
- Optimized images.

## 11.4 Cart behavior

The POS cart may update locally for a responsive user experience.

However:
- The server must recalculate prices.
- The server must validate modifiers.
- The server must validate discounts.
- The server must calculate totals.
- The server must validate stock if inventory is introduced.

The browser must never be the financial source of truth.

## 11.5 Order submission protection

Prevent duplicate orders caused by:
- Double-clicking.
- Slow network.
- Browser retries.
- Multiple open tabs.
- Repeated AJAX submissions.

Use an idempotency key and server-side enforcement.

# 12. QR MENU PERFORMANCE

## 12.1 Objectives

The public QR menu must load quickly on mobile devices.

## 12.2 Requirements

- Mobile-first rendering.
- Optimized images.
- Compressed assets.
- Minimal JavaScript.
- Efficient API responses.
- Cached public menu data.
- Lazy-loaded images.
- Clear loading indicators.

## 12.3 Network conditions

Test the QR menu under:
- Fast Wi-Fi.
- Ordinary mobile data.
- Slow mobile data.
- High latency.
- Temporary connectivity loss.

The application should provide useful error messages and retry options.

## 12.4 Public traffic management

Public QR endpoints should support:
- Rate limiting.
- Request validation.
- Cache optimization.
- Bot and abuse controls where appropriate.

# 13. KITCHEN DISPLAY PERFORMANCE

## 13.1 Objectives

Kitchen staff must receive new orders and changes without unnecessary delays.

## 13.2 Requirements

- Realtime ticket updates.
- Fast status transitions.
- Minimal page reloads.
- Clear priority indicators.
- Efficient order grouping.
- Automatic refresh or reconciliation.
- Recovery after network disconnection.

## 13.3 Realtime fallback

If the WebSocket connection fails:
- Display connection status.
- Use controlled polling or manual refresh.
- Reconcile against the database.
- Prevent duplicate ticket display.
- Resume realtime updates after reconnection.

## 13.4 Kitchen data loading

Do not repeatedly retrieve every historical order.

Load only:
- Relevant active tickets.
- Relevant branch.
- Relevant preparation status.
- Necessary order item details.

# 14. QUEUE PERFORMANCE

## 14.1 Queue usage

Use Laravel queues for operations that should not delay normal user requests.

Examples:
- Email sending.
- SMS sending.
- Report generation.
- Export generation.
- External provider requests.
- Large file processing.
- Non-critical notifications.

## 14.2 Critical transaction boundaries

Do not queue the core order persistence operation and return a success response before the order has actually been safely created.

A successful order response must represent a persisted order.

## 14.3 Queue configuration

Configure:
- Queue connection.
- Worker count.
- Retry policy.
- Job timeout.
- Retry delay.
- Failed job handling.
- Queue monitoring.

## 14.4 Queue priority

Suggested queue separation:

```text
critical
default
notifications
reports
exports
integrations
```

The final queue design should reflect actual workload and operational requirements.

## 14.5 Queue monitoring

Monitor:
- Queue length.
- Oldest pending job.
- Job processing time.
- Failed jobs.
- Retry count.
- Worker availability.

# 15. REALTIME SCALABILITY

## 15.1 Technology

Initial stack:
- Laravel Reverb.
- Laravel Echo.
- Redis.
- Private authenticated channels.

## 15.2 Connection management

Monitor:
- Concurrent connections.
- Connection creation rate.
- Disconnections.
- Reconnection frequency.
- Broadcast latency.
- Memory usage.

## 15.3 Channel authorization

Realtime subscriptions must enforce:
- Tenant membership.
- Branch assignment.
- User permissions.
- Correct user identity.

## 15.4 Scaling

As usage grows:
- Separate Reverb from the main application server.
- Tune connection and process limits.
- Use shared broadcasting infrastructure as supported.
- Introduce a load balancer where appropriate.
- Test reconnect storms.
- Monitor memory consumption.

Do not assume that adding application servers automatically scales realtime connections.

# 16. IMAGE AND FILE PERFORMANCE

## 16.1 Image optimization

Restaurant menu images should be optimized.

Requirements:
- Resize large images.
- Compress images.
- Use appropriate formats.
- Generate thumbnails.
- Lazy-load non-visible images.
- Limit upload sizes.

## 16.2 Storage delivery

Future improvements may include:
- Object storage.
- CDN delivery.
- Image transformation service.
- Cache-control headers.

## 16.3 Upload processing

Large image processing should be handled asynchronously where practical.

The upload process must provide feedback to the user.

# 17. REPORTING PERFORMANCE

## 17.1 Objectives

Reports must not interfere with active restaurant operations.

## 17.2 Requirements

- Date filters.
- Branch filters.
- Pagination where appropriate.
- Efficient aggregation.
- Query limits.
- Export queues.
- Report generation status.
- Cached summaries where appropriate.

## 17.3 Large reports

For large reports:
1. Validate filters.
2. Create an export job.
3. Process asynchronously.
4. Store the output securely.
5. Notify the authorized user.
6. Provide an expiring download link.
7. Delete temporary files according to retention rules.

## 17.4 Historical accuracy

Reports must use historical transaction records and snapshots.

Do not recalculate historical sales using current menu prices.

# 18. CONCURRENCY AND DATA CONSISTENCY

## 18.1 Concurrent order operations

The system must support multiple employees processing orders simultaneously.

## 18.2 Concurrency controls

Use appropriate:
- Database transactions.
- Row-level locking.
- Unique constraints.
- Idempotency keys.
- Optimistic concurrency where suitable.

## 18.3 Financial concurrency

Payment operations must prevent:
- Duplicate successful payment records.
- Over-refunding.
- Conflicting payment status changes.
- Concurrent refund requests exceeding the refundable balance.

## 18.4 Order status concurrency

Prevent invalid state transitions.

For example, a cancelled order must not accidentally become completed because of an outdated browser request.

Use server-side state validation and concurrency protection.

# 19. MULTI-TENANT CAPACITY ISOLATION

## 19.1 Purpose

One restaurant should not be able to consume excessive resources and negatively affect every other restaurant.

## 19.2 Requirements

Consider limits for:
- API requests.
- Concurrent sessions.
- File uploads.
- Report generation.
- SMS usage.
- External API calls.
- Background jobs.
- Large data exports.

## 19.3 Fair resource usage

The platform may introduce:
- Per-tenant rate limits.
- Per-tenant usage monitoring.
- Queue quotas.
- Export limits.
- Storage limits.
- Subscription-based feature limits.

## 19.4 Noisy-neighbor protection

Monitor tenants with unusually high resource usage.

Apply controls carefully so legitimate restaurant operations are not interrupted unexpectedly.

# 20. CAPACITY PLANNING SCENARIOS

The following scenarios are proposed planning scenarios for testing and infrastructure discussions.

They are not measured production capacity claims.

## 20.1 Scenario A — Pilot

Illustrative workload:
- 5 restaurants.
- 10 branches.
- 50 staff accounts.
- 20–40 concurrent staff users.
- 100–300 QR menu visitors during a busy period.

Purpose:
- Validate core operations.
- Identify inefficient queries.
- Measure actual resource consumption.
- Verify realtime behavior.

## 20.2 Scenario B — Early commercial launch

Illustrative workload:
- 50 restaurants.
- 100 branches.
- 500 staff accounts.
- 100–250 concurrent staff users.
- 1,000 concurrent public QR visitors during a peak period.

Purpose:
- Validate database indexing.
- Measure application worker capacity.
- Measure queue throughput.
- Evaluate Redis and Reverb capacity.

## 20.3 Scenario C — Growth

Illustrative workload:
- 250 restaurants.
- 500 branches.
- 2,500 staff accounts.
- 500–1,000 concurrent staff users.
- 5,000 concurrent public QR visitors during a peak period.

Purpose:
- Evaluate application horizontal scaling.
- Separate database and background workloads.
- Introduce advanced monitoring.
- Evaluate read replicas and object storage.

## 20.4 Scenario D — Large platform

Illustrative workload:
- 1,000 restaurants.
- 2,000 branches.
- 10,000 staff accounts.
- 2,000 concurrent staff users.
- 20,000 concurrent public QR visitors during a peak period.

Purpose:
- Evaluate advanced infrastructure.
- Introduce stronger traffic distribution.
- Consider analytical data separation.
- Evaluate dedicated realtime capacity.
- Review database scaling strategy.

These scenarios define testing ambitions, not guaranteed server limits.

# 21. LOAD TESTING

## 21.1 Purpose

Load testing measures system performance under expected traffic.

## 21.2 Recommended tools

Potential tools:

- k6.
- Apache JMeter.
- Locust.
- Artillery.

Choose one primary load-testing tool initially.

## 21.3 Load testing scenarios

Test:

1. User login.
2. Public QR menu loading.
3. Menu search.
4. Order creation.
5. POS order creation.
6. Payment recording.
7. Kitchen ticket updates.
8. Notification delivery.
9. Dashboard requests.
10. Sales reports.
11. Realtime connections.
12. Concurrent order processing.

## 21.4 Load testing stages

### Stage 1 — Baseline

Test with low traffic to establish normal performance.

### Stage 2 — Expected load

Simulate anticipated peak traffic.

### Stage 3 — High load

Increase concurrent users above the expected workload.

### Stage 4 — Stress test

Continue increasing traffic until performance degrades or the system reaches its safe limit.

### Stage 5 — Recovery

Reduce traffic and observe how quickly the system returns to normal.

# 22. STRESS AND SOAK TESTING

## 22.1 Stress testing

Identify:
- Maximum sustainable throughput.
- Failure point.
- Resource bottlenecks.
- Queue saturation.
- Database connection limits.
- Realtime connection limits.

## 22.2 Soak testing

Run realistic workloads continuously for an extended period.

Identify:
- Memory leaks.
- Growing queue backlogs.
- Connection leaks.
- Increasing database size.
- Resource exhaustion.
- Performance degradation over time.

## 22.3 Recovery testing

Verify that the system recovers after:
- Worker restart.
- Redis restart.
- Reverb restart.
- Application restart.
- Temporary database interruption.
- Network interruption.

# 23. PERFORMANCE MONITORING

Performance monitoring must align with SS-LOG-017.

Track:

- Response-time percentiles.
- Request throughput.
- Error rates.
- Database query time.
- CPU.
- RAM.
- Disk.
- Redis.
- Queue backlog.
- Realtime connections.
- External provider latency.

Recommended monitoring tools to evaluate:

- Prometheus.
- Grafana.
- Laravel Telescope for controlled development environments.
- Laravel Horizon for Redis queue monitoring.
- Sentry or an alternative for error tracking.

Do not expose development tools such as Telescope publicly in production without strict access controls.

# 24. PERFORMANCE OPTIMIZATION PRIORITIES

Recommended order of work:

1. Measure actual performance.
2. Fix slow database queries.
3. Add appropriate indexes.
4. Remove N+1 queries.
5. Optimize large API responses.
6. Optimize frontend assets.
7. Introduce suitable caching.
8. Move long-running tasks to queues.
9. Optimize reports.
10. Tune PHP-FPM and web server settings.
11. Separate services when justified.
12. Introduce horizontal scaling when necessary.

Avoid premature infrastructure complexity.

# 25. PERFORMANCE ACCEPTANCE CRITERIA

| ID | Acceptance Criteria |
|---|---|
| PER-001 | Common application operations meet approved response-time targets under the defined workload. |
| PER-002 | QR menus load efficiently on mobile devices. |
| PER-003 | POS interactions remain responsive during peak operations. |
| PER-004 | Order submission is reliably persisted before success is reported. |
| PER-005 | Duplicate order submissions are prevented. |
| PER-006 | Kitchen updates meet approved realtime latency targets. |
| PER-007 | WebSocket failure does not cause loss of order data. |
| PER-008 | Critical financial operations use authoritative database records. |
| PER-009 | Database queries are indexed appropriately. |
| PER-010 | N+1 query problems are controlled. |
| PER-011 | Cache keys enforce tenant isolation. |
| PER-012 | Cache invalidation keeps menu data accurate. |
| PER-013 | Queue workers process background jobs reliably. |
| PER-014 | Queue backlog can be monitored. |
| PER-015 | Long-running reports do not unnecessarily block POS operations. |
| PER-016 | Large exports are processed asynchronously. |
| PER-017 | Concurrent order operations preserve data consistency. |
| PER-018 | Payment processing prevents duplicate transactions. |
| PER-019 | Refund operations prevent over-refunding. |
| PER-020 | System resource utilization can be monitored. |
| PER-021 | Load testing is performed before major production releases. |
| PER-022 | Recovery after service interruption is tested. |
| PER-023 | Tenant resource usage can be monitored. |
| PER-024 | Infrastructure scaling decisions are supported by measurements. |
| PER-025 | Performance regression tests are included in release validation. |

# 26. IMPLEMENTATION ROADMAP

## Phase 1 — Performance foundation

- Establish baseline metrics.
- Optimize common database queries.
- Add important indexes.
- Implement request timing.
- Implement structured performance logs.
- Review frontend asset sizes.

## Phase 2 — POS and QR optimization

- Optimize menu loading.
- Optimize POS interactions.
- Implement safe menu caching.
- Optimize order creation.
- Implement idempotency.
- Test mobile network conditions.

## Phase 3 — Queue and realtime optimization

- Configure Redis queues.
- Separate appropriate job queues.
- Configure worker monitoring.
- Optimize Reverb.
- Implement realtime fallback.
- Test concurrent kitchen operations.

## Phase 4 — Load testing

- Establish repeatable k6 or JMeter tests.
- Test expected pilot workload.
- Test expected launch workload.
- Test high-load behavior.
- Test recovery.

## Phase 5 — Growth infrastructure

When justified by measured demand:
- Separate database.
- Separate Redis.
- Add application instances.
- Introduce load balancing.
- Introduce object storage.
- Consider read replicas.
- Expand observability.

# 27. OPEN IMPLEMENTATION DECISIONS

Before production capacity planning is finalized, confirm:

1. Initial VPS provider and actual hardware specification.
2. Expected number of pilot restaurants.
3. Expected peak concurrent staff users.
4. Expected public QR traffic.
5. Expected orders per restaurant per day.
6. Expected menu image storage requirements.
7. Database growth assumptions.
8. Realtime connection targets.
9. Queue processing targets.
10. Load-testing tool.
11. Monitoring stack.
12. Infrastructure upgrade thresholds.
13. Backup storage requirements.
14. Whether application and database will initially share one server.

# 28. FINAL DESIGN PRINCIPLES

TamuTap must follow these performance principles:

- Measure before scaling.
- Optimize the database before buying unnecessary infrastructure.
- Keep POS operations fast.
- Keep QR menus mobile-friendly.
- Keep kitchen communication reliable.
- Protect financial consistency.
- Use caching carefully.
- Use queues for appropriate background work.
- Keep tenant resource usage isolated.
- Test peak workloads.
- Scale infrastructure based on measured demand.
- Avoid premature microservices.

# 29. DOCUMENT APPROVAL

| Role | Name | Signature | Date |
|---|---|---|---|
| Product Owner | __________________ | __________________ | __________ |
| Technical Lead | __________________ | __________________ | __________ |
| Infrastructure Engineer | __________________ | __________________ | __________ |
| QA/Test Owner | __________________ | __________________ | __________ |

---

**END OF DOCUMENT — SS-PER-018**

**Next Document:** Document 19 — SS-DR-019: Backup, Disaster Recovery & Business Continuity Plan.
