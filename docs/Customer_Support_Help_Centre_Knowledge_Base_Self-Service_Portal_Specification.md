
# SS-SUP-024 — Customer Support, Help Centre, Knowledge Base & Self-Service Portal Specification

**Product:** TamuTap  
**Document ID:** SS-SUP-024  
**Document Title:** Customer Support, Help Centre, Knowledge Base & Self-Service Portal Specification  
**Version:** 1.0  
**Status:** Proposed  
**Prepared:** 18 November 2026  
**Classification:** Functional and Technical Specification  
**Related Documents:** SS-SRS-001 through SS-ADM-023

---

# 1. INTRODUCTION

## 1.1 Purpose

This document defines the requirements for the TamuTap Customer Support and Help Centre module.

The module provides restaurant tenants with self-service resources and direct access to support.

Customers should be able to:

- Find answers to common questions.
- Read tutorials.
- Follow step-by-step instructions.
- Watch training videos.
- Learn how to use TamuTap.
- Search troubleshooting guides.
- Submit support tickets.
- Track support requests.
- Communicate with support agents.
- Report technical problems.
- Suggest new features.
- Access announcements and service updates.

## 1.2 Objectives

1. Improve customer experience.
2. Reduce repetitive support requests.
3. Help restaurants become productive quickly.
4. Provide accessible English and Kiswahili documentation.
5. Centralize customer support.
6. Track and measure support performance.
7. Build a reusable knowledge base.
8. Support future growth in Tanzania and other markets.

## 1.3 Scope

The module covers:

- Public Help Centre.
- Authenticated tenant Help Centre.
- Knowledge base.
- FAQ management.
- Video tutorials.
- Troubleshooting guides.
- Support ticket creation.
- Ticket tracking.
- Customer-agent communication.
- Feedback and satisfaction surveys.
- Support analytics.

It integrates with the Support Centre defined in SS-ADM-023.

---

# 2. USER TYPES

## 2.1 Restaurant Owner

Can:

- Browse help articles.
- Search FAQs.
- Submit support tickets.
- View tickets belonging to their tenant.
- Reply to support agents.
- Rate resolved support requests.
- Access onboarding guides.

## 2.2 Restaurant Manager

Can perform support activities according to assigned permissions.

## 2.3 Restaurant Staff

May access public help articles and selected tenant-specific resources.

Ticket submission must depend on tenant permissions.

## 2.4 Support Agent

Can:

- Manage assigned tickets.
- Search knowledge base.
- Reply to customers.
- Attach approved support documents.
- Suggest new articles.
- Escalate unresolved issues.

## 2.5 Knowledge Base Administrator

Can:

- Create articles.
- Edit articles.
- Manage categories.
- Publish content.
- Archive outdated articles.
- Manage translations.
- Review article performance.

## 2.6 Platform Super Administrator

Has full control over help centre configuration and support permissions.

---

# 3. HELP CENTRE ARCHITECTURE

The Help Centre should be accessible from multiple locations.

## 3.1 Public Help Centre

Suggested URL:

`https://help.saolaserve.com`

Features:

- Public articles.
- FAQs.
- Getting-started guides.
- Product tutorials.
- Contact information.
- Service announcements.
- Search.

Public articles should not expose private tenant information.

## 3.2 Tenant Help Centre

Accessible from the restaurant dashboard.

Example:

`/help`

Features:

- Tenant-specific guidance.
- Subscription-related help.
- POS instructions.
- QR menu tutorials.
- Kitchen display tutorials.
- Support ticket creation.
- Existing ticket history.

## 3.3 Platform Admin Help Management

Accessible from:

`/platform/help-centre`

Features:

- Article management.
- Category management.
- FAQ management.
- Translation management.
- Video management.
- Publication workflow.
- Analytics.

---

# 4. KNOWLEDGE BASE MANAGEMENT

## 4.1 Purpose

The knowledge base stores structured information that teaches users how to use TamuTap and solve common problems.

## 4.2 Article Categories

Suggested categories:

### Getting Started
- What is TamuTap?
- Creating a restaurant account.
- Setting up a restaurant profile.
- Adding the first branch.
- Inviting employees.

### Menu Management
- Creating menu categories.
- Adding menu items.
- Uploading food images.
- Configuring prices.
- Managing item availability.
- Creating modifiers and extras.

### QR Menu
- Generating QR codes.
- Downloading QR codes.
- Printing QR codes.
- Assigning QR codes to tables.
- Testing the customer ordering experience.

### POS
- Opening the POS.
- Creating an order.
- Adding menu items.
- Applying discounts.
- Handling dine-in orders.
- Handling takeaway orders.
- Recording payments.
- Printing receipts.

### Kitchen Display
- Opening kitchen display.
- Receiving orders.
- Updating preparation status.
- Completing kitchen tickets.
- Handling delayed orders.

### Payments
- Recording cash payments.
- Recording mobile money payments.
- Handling partial payments.
- Recording refunds.
- Understanding payment reports.

### Staff Management
- Creating staff accounts.
- Assigning roles.
- Managing permissions.
- Disabling staff accounts.

### Reports
- Daily sales reports.
- Monthly sales reports.
- Product performance.
- Cashier reports.
- Payment reports.

### Billing and Subscription
- Understanding subscription plans.
- Viewing invoices.
- Paying subscription invoices.
- Upgrading plans.
- Cancelling subscriptions.

### Troubleshooting
- QR code does not open.
- Printer is not responding.
- Kitchen screen is not updating.
- Login problems.
- Internet connection issues.
- Payment verification problems.

## 4.3 Article Structure

Every article should support:

- Title.
- Slug.
- Short description.
- Main content.
- Category.
- Language.
- Featured image.
- Optional video.
- Estimated reading time.
- Author.
- Publication status.
- Publication date.
- Last updated date.
- Related articles.
- Search keywords.
- User feedback.

## 4.4 Article Status

- Draft.
- Under Review.
- Published.
- Archived.

Only published articles should be visible to ordinary customers.

## 4.5 Article Editor

The platform should provide an easy content editor.

Supported content:

- Headings.
- Paragraphs.
- Numbered steps.
- Bullet lists.
- Images.
- Videos.
- Links.
- Code snippets.
- Warning messages.
- Informational callouts.
- Tables.

Use a safe rich-text editor or controlled Markdown editor.

Sanitize user-generated and administrator-provided HTML before rendering.

## 4.6 Article Versioning

Maintain article revisions.

Each revision should record:

- Article ID.
- Version number.
- Content.
- Updated by.
- Update reason.
- Created date.

This allows administrators to recover previous versions and investigate incorrect instructions.

---

# 5. FAQ MANAGEMENT

## 5.1 Purpose

FAQs provide short answers to common customer questions.

Examples:

**Q: Do customers need to install an application to scan the QR menu?**

A: No. Customers can scan the QR code using their phone camera and open the menu in a browser.

**Q: Can I manage multiple restaurant branches?**

A: This depends on your active subscription plan and assigned permissions.

**Q: Can I use TamuTap without a kitchen display?**

A: Yes, where your subscription and restaurant configuration permit it. Orders can be managed through the available order management interface.

**Q: Does TamuTap automatically produce TRA fiscal receipts?**

A: Ordinary TamuTap operational receipts are not automatically certified TRA fiscal receipts. Fiscal functionality requires a separately verified integration.

## 5.2 FAQ Fields

- Question.
- Answer.
- Category.
- Language.
- Display order.
- Visibility.
- Publication status.
- Created by.
- Updated by.

## 5.3 FAQ Search

Users should be able to search using ordinary language.

Search examples:

- How do I print a receipt?
- How can I add another branch?
- Why is my QR code not opening?
- How do I change food prices?
- How do I pay my subscription?

Search results should prioritize relevant published articles and FAQs.

---

# 6. ENGLISH AND KISWAHILI SUPPORT

## 6.1 Language Requirements

The Help Centre should support:

- English.
- Kiswahili.

## 6.2 Translation Management

Each article may have separate language versions.

Suggested relationship:

`knowledge_articles → knowledge_article_translations`

A translated article must preserve its relationship with the original article.

## 6.3 Language Fallback

If an article is unavailable in the selected language:

1. Search for an available translated version.
2. If unavailable, show the default language version.
3. Clearly indicate that the displayed content is not available in the selected language.

Do not silently display incorrect or incomplete translations.

## 6.4 Content Quality

Technical instructions must be reviewed before publication.

Kiswahili translations should use clear, practical language suitable for restaurant owners and employees.

---

# 7. VIDEO TUTORIALS

## 7.1 Purpose

Video tutorials help restaurant employees understand practical workflows.

## 7.2 Proposed Videos

1. Creating your TamuTap account.
2. Setting up your restaurant.
3. Adding menu categories.
4. Adding food items.
5. Generating QR codes.
6. Printing table QR codes.
7. Receiving customer orders.
8. Using the POS.
9. Managing kitchen orders.
10. Recording payments.
11. Printing receipts.
12. Reviewing sales reports.
13. Managing employees.
14. Managing subscriptions.

## 7.3 Video Requirements

Each video should support:

- Title.
- Description.
- Language.
- Thumbnail.
- Video source.
- Duration.
- Category.
- Publication status.
- Related articles.

Videos may be hosted through a suitable video provider or managed storage.

Do not store large video files directly in MySQL.

---

# 8. SUPPORT TICKET INTEGRATION

This module uses the support ticket system in SS-ADM-023.

## 8.1 Ticket Creation

A tenant user should be able to submit a ticket from the Help Centre.

Required information:

- Subject.
- Category.
- Description.
- Priority suggestion.
- Optional attachments.

The system should automatically associate the ticket with:

- Tenant.
- Requesting user.
- Current branch, where relevant.
- Application area.
- Submission timestamp.

Users should not be required to provide information already available from their authenticated account.

## 8.2 Ticket Categories

- Login and account.
- Menu.
- QR ordering.
- POS.
- Kitchen display.
- Printer.
- Payment.
- Billing.
- Subscription.
- Reports.
- Staff management.
- Technical issue.
- Feature request.
- Other.

## 8.3 Ticket Priority

Users may suggest urgency, but the support team should determine final priority.

## 8.4 Ticket Status

- Open.
- Assigned.
- In Progress.
- Waiting for Customer.
- Escalated.
- Resolved.
- Closed.

## 8.5 Ticket Communication

Customers should be able to:

- View ticket details.
- Reply to support.
- Upload permitted attachments.
- View support responses.
- Receive notifications.
- Close eligible tickets.

Internal agent notes must never be exposed to customers.

## 8.6 Ticket Number

Example:

`SS-SUP-2026-000001`

Ticket numbering must be unique and transaction-safe.

---

# 9. ATTACHMENT MANAGEMENT

## 9.1 Supported Files

Suggested initial formats:

- JPG.
- JPEG.
- PNG.
- PDF.
- TXT.

Additional formats may be introduced after security review.

## 9.2 Upload Restrictions

Configure:

- Maximum file size.
- Maximum attachment count.
- Allowed MIME types.
- Allowed extensions.
- File scanning requirements.

Never trust the filename extension alone.

## 9.3 Storage

Use private storage for support attachments.

Download must require authorization.

Do not expose private attachment storage paths through public URLs.

## 9.4 Security

- Validate file contents.
- Generate safe stored filenames.
- Restrict executable uploads.
- Scan files where scanning infrastructure is available.
- Enforce tenant ownership.
- Apply retention policies.
- Log sensitive downloads.

---

# 10. CUSTOMER FEEDBACK

## 10.1 Article Feedback

At the end of an article:

Was this article helpful?

- Yes.
- No.

Optional feedback:

- What was missing?
- What should we improve?

## 10.2 Ticket Satisfaction

After a ticket is resolved, request customer feedback.

Suggested rating:

1. Very dissatisfied.
2. Dissatisfied.
3. Neutral.
4. Satisfied.
5. Very satisfied.

Optional comment.

## 10.3 Support Metrics

Measure:

- Average first response time.
- Average resolution time.
- Ticket volume.
- Reopened tickets.
- Customer satisfaction.
- Article helpfulness.
- Most searched terms.
- Searches with no results.

Feedback should be linked to the relevant article or ticket.

---

# 11. SEARCH SYSTEM

## 11.1 Search Scope

Search across:

- Articles.
- FAQs.
- Tutorials.
- Troubleshooting guides.
- Video titles.
- Approved public announcements.

## 11.2 Search Features

- Keyword search.
- Category filtering.
- Language filtering.
- Relevance ranking.
- Suggested searches.
- Related articles.
- Recent searches, where appropriate.

## 11.3 Search Analytics

Record:

- Search term.
- Language.
- Result count.
- Selected result.
- Timestamp.

Avoid collecting unnecessary personal information.

## 11.4 No-Result Experience

When no results are found:

- Suggest related terms.
- Show popular articles.
- Offer ticket submission.
- Explain how to contact support.

---

# 12. NOTIFICATIONS

Integrate with SS-NOT-015.

Notify users about:

- Ticket created.
- Ticket assigned.
- Agent reply.
- Customer reply.
- Ticket escalated.
- Ticket resolved.
- Ticket closed.
- Article updates, where subscribed.
- Important service announcements.

Channels:

- In-app.
- Email.
- SMS where configured and appropriate.

Do not include sensitive support information in SMS notifications.

---

# 13. SUPPORT WORKFLOW AND SERVICE LEVELS

## 13.1 Support Workflow

1. Customer searches the Help Centre.
2. Customer reads an article or FAQ.
3. If unresolved, customer creates a ticket.
4. System categorizes the request.
5. Support agent reviews it.
6. Agent investigates.
7. Agent responds.
8. Customer provides additional information if required.
9. Agent resolves the issue.
10. Customer receives a satisfaction survey.
11. Ticket is closed.

## 13.2 Proposed Service Targets

Use the proposed targets from SS-ADM-023:

| Priority | Initial response target |
|---|---|
| Critical | 30 minutes |
| High | 2 business hours |
| Medium | 1 business day |
| Low | 2 business days |

These are internal planning targets until formally approved and included in customer service terms.

## 13.3 Escalation

Escalate when:

- A platform-wide outage occurs.
- A financial transaction is affected.
- A security issue is suspected.
- A tenant cannot process orders.
- The response target is exceeded.
- An agent cannot resolve the issue.

---

# 14. DATABASE DESIGN

Proposed tables, subject to reconciliation with SS-DDD-003 and SS-ADM-023.

## 14.1 knowledge_categories

- id
- parent_id
- name
- slug
- description
- display_order
- is_active
- created_at
- updated_at

## 14.2 knowledge_articles

- id
- category_id
- author_id
- slug
- status
- visibility
- featured_image
- published_at
- created_at
- updated_at

## 14.3 knowledge_article_translations

- id
- knowledge_article_id
- language_code
- title
- short_description
- content
- meta_title
- meta_description
- created_at
- updated_at

Unique constraint:

`knowledge_article_id + language_code`

## 14.4 knowledge_article_versions

- id
- knowledge_article_id
- version_number
- content_snapshot
- changed_by
- change_reason
- created_at

## 14.5 knowledge_article_feedback

- id
- knowledge_article_id
- tenant_id
- user_id
- is_helpful
- comment
- created_at

## 14.6 knowledge_faqs

- id
- category_id
- question
- answer
- language_code
- display_order
- status
- created_at
- updated_at

## 14.7 knowledge_videos

- id
- category_id
- title
- description
- language_code
- video_provider
- video_reference
- thumbnail_path
- duration_seconds
- status
- created_at
- updated_at

## 14.8 knowledge_search_logs

- id
- tenant_id
- user_id
- search_term
- language_code
- results_count
- selected_article_id
- created_at

## 14.9 support_ticket_satisfaction

- id
- support_ticket_id
- tenant_id
- user_id
- rating
- comment
- submitted_at

## 14.10 Database Rules

- Use foreign keys.
- Index article slugs.
- Index article categories.
- Index language codes.
- Index ticket references.
- Protect tenant feedback ownership.
- Use soft deletion where appropriate.
- Preserve historical revisions.
- Avoid storing large video content in the database.

Support ticket tables already defined in SS-ADM-023 should be reused rather than duplicated.

---

# 15. API SPECIFICATION

Base paths:

Public Help Centre:

`/api/v1/help/`

Authenticated tenant Help Centre:

`/api/v1/tenant/help/`

Platform management:

`/api/v1/platform/help/`

## 15.1 Public Endpoints

| Method | Endpoint | Purpose |
|---|---|---|
| GET | /articles | Published articles |
| GET | /articles/{slug} | Article details |
| GET | /categories | Article categories |
| GET | /faqs | Published FAQs |
| GET | /videos | Video tutorials |
| GET | /search | Search knowledge base |
| POST | /articles/{id}/feedback | Article feedback |

## 15.2 Tenant Endpoints

| Method | Endpoint | Purpose |
|---|---|---|
| GET | /tickets | Tenant tickets |
| POST | /tickets | Create ticket |
| GET | /tickets/{id} | Ticket details |
| POST | /tickets/{id}/messages | Reply |
| POST | /tickets/{id}/attachments | Upload attachment |
| POST | /tickets/{id}/close | Close eligible ticket |
| POST | /tickets/{id}/satisfaction | Submit rating |

## 15.3 Platform Endpoints

| Method | Endpoint | Purpose |
|---|---|---|
| GET | /articles | Article management |
| POST | /articles | Create article |
| PUT | /articles/{id} | Update article |
| POST | /articles/{id}/publish | Publish article |
| POST | /articles/{id}/archive | Archive article |
| GET | /categories | Manage categories |
| POST | /categories | Create category |
| PUT | /categories/{id} | Update category |
| GET | /faqs | Manage FAQs |
| POST | /faqs | Create FAQ |
| PUT | /faqs/{id} | Update FAQ |
| GET | /videos | Manage tutorials |
| POST | /videos | Create video record |
| GET | /analytics | Help Centre analytics |

All platform endpoints must enforce platform permissions.

---

# 16. USER INTERFACE REQUIREMENTS

## 16.1 Public Help Centre

Suggested layout:

- Header with TamuTap branding.
- Search bar.
- Popular topics.
- Category cards.
- Featured articles.
- Video tutorials.
- FAQs.
- Contact support.
- Footer.

## 16.2 Tenant Help Centre

Suggested layout:

- Search.
- Getting started.
- Popular guides.
- Video tutorials.
- My support tickets.
- Submit support request.
- Recent announcements.

## 16.3 Article Page

Display:

- Article title.
- Category.
- Language.
- Estimated reading time.
- Last updated date.
- Article content.
- Related articles.
- Helpful/not helpful feedback.
- Contact support option.

## 16.4 Platform Knowledge Base Admin

Features:

- Article listing.
- Search.
- Category filters.
- Language filters.
- Article editor.
- Translation editor.
- Preview.
- Publish.
- Archive.
- Revision history.
- Feedback analytics.

## 16.5 Technology

- Laravel Blade.
- Bootstrap 5.
- jQuery.
- AJAX.
- JavaScript.
- Responsive design.
- Optional rich-text editor.
- Optional video embedding.

The interface should work on mobile phones, tablets, and desktop browsers.

---

# 17. SECURITY AND PRIVACY

Requirements:

1. Public articles must not expose private information.
2. Tenant tickets must enforce tenant ownership.
3. Internal notes must remain private.
4. Support attachments must require authorization.
5. Article editing requires platform permissions.
6. Published article content must be sanitized.
7. Uploads must be validated.
8. Ticket submissions must be rate-limited.
9. Support access must be audited.
10. Feedback must not expose unnecessary personal information.
11. Search logs must follow data-retention rules.
12. Customer communication must follow applicable privacy requirements.

Integrate with SS-SEC-006 and SS-LGL-020.

---

# 18. TESTING REQUIREMENTS

## 18.1 Functional Tests

- Public article browsing.
- Article search.
- FAQ browsing.
- Video browsing.
- English article rendering.
- Kiswahili article rendering.
- Translation fallback.
- Article feedback.
- Ticket submission.
- Ticket replies.
- Ticket attachments.
- Ticket satisfaction rating.
- Article publication.
- Article archiving.
- Article revision history.

## 18.2 Security Tests

- Tenant A cannot view Tenant B tickets.
- Tenant users cannot view internal support notes.
- Unauthorized users cannot publish articles.
- Private attachments cannot be accessed publicly.
- Invalid file uploads are rejected.
- Unpublished articles are not publicly accessible.
- Unauthorized API calls are rejected.

## 18.3 Performance Tests

- Article search.
- Large article listings.
- Concurrent ticket submissions.
- Video thumbnail loading.
- Knowledge base filtering.
- Large support attachment uploads.

---

# 19. ACCEPTANCE CRITERIA

| ID | Requirement |
|---|---|
| SUP-001 | Public Help Centre is accessible without tenant login |
| SUP-002 | Tenant Help Centre is available inside the dashboard |
| SUP-003 | Users can browse knowledge categories |
| SUP-004 | Users can search published articles |
| SUP-005 | Articles support English and Kiswahili |
| SUP-006 | Articles support publication status |
| SUP-007 | Article revisions are preserved |
| SUP-008 | FAQs can be managed by authorized administrators |
| SUP-009 | Video tutorials can be listed |
| SUP-010 | Users can submit article feedback |
| SUP-011 | Users can submit support tickets |
| SUP-012 | Tickets are automatically associated with tenant context |
| SUP-013 | Users can view their authorized ticket history |
| SUP-014 | Customers can reply to support agents |
| SUP-015 | Internal notes are never exposed to customers |
| SUP-016 | Support attachments are protected |
| SUP-017 | Ticket notifications are delivered through configured channels |
| SUP-018 | Customers can rate resolved tickets |
| SUP-019 | Help Centre search analytics are available |
| SUP-020 | Unsuccessful searches can lead users to support |
| SUP-021 | Article publication requires authorization |
| SUP-022 | Article HTML is safely rendered |
| SUP-023 | Tenant ticket isolation is enforced |
| SUP-024 | Support performance metrics are available |
| SUP-025 | Help Centre works on mobile and desktop |

---

# 20. IMPLEMENTATION ROADMAP

## Phase 1 — Knowledge Base Foundation

- Database migrations.
- Article categories.
- Article management.
- English and Kiswahili support.
- Public Help Centre.
- Search.

## Phase 2 — FAQ and Tutorials

- FAQ management.
- Video tutorial management.
- Article feedback.
- Related articles.

## Phase 3 — Support Integration

- Tenant ticket creation.
- Ticket history.
- Ticket replies.
- Attachment handling.
- Notifications.

## Phase 4 — Platform Support Management

- Knowledge base administration.
- Article approval.
- Translation management.
- Support analytics.
- Ticket satisfaction reporting.

## Phase 5 — Improvements

- Advanced search.
- Popular searches.
- Search recommendations.
- Improved video learning experience.
- Self-service troubleshooting flows.

---

# 21. MVP SCOPE

The initial release should include:

1. Public Help Centre.
2. Tenant Help Centre.
3. Article categories.
4. Article creation and editing.
5. English and Kiswahili content support.
6. FAQ management.
7. Basic article search.
8. Support ticket submission.
9. Ticket history.
10. Ticket replies.
11. In-app notifications.
12. Basic support analytics.

Advanced search recommendations, automated troubleshooting, extensive video hosting, and AI-powered support can follow later.

---

# 22. FUTURE ENHANCEMENTS

Potential future capabilities:

- AI-powered Help Centre assistant.
- Automated ticket categorization.
- Suggested answers based on knowledge articles.
- WhatsApp customer support.
- Interactive onboarding tutorials.
- Guided troubleshooting.
- Screen recording attachments.
- Customer community forum.
- Public product status page.
- Context-aware help inside POS and kitchen interfaces.

AI-generated answers must use approved documentation and should not make unsupported claims about payments, account access, or financial transactions.

---

# 23. OPEN IMPLEMENTATION DECISIONS

1. Final Help Centre domain.
2. Whether the Help Centre is public from launch.
3. Rich-text editor selection.
4. Video hosting provider.
5. Maximum attachment size.
6. Whether staff can create tickets.
7. Article review and approval process.
8. Support response targets.
9. Search implementation.
10. Whether AI assistance is introduced after the initial release.
11. Article translation workflow.
12. Help Centre data-retention policy.

---

# 24. FINAL DESIGN PRINCIPLES

- Make help accessible without requiring unnecessary support interaction.
- Write practical instructions for real restaurant workflows.
- Support both English and Kiswahili.
- Keep tenant support records isolated.
- Protect private attachments.
- Never expose internal support notes.
- Preserve knowledge article history.
- Measure customer satisfaction.
- Make the support process easy to follow.
- Build self-service capabilities before introducing complex AI automation.

---

# 25. DOCUMENT APPROVAL

| Role | Name | Signature | Date |
|---|---|---|---|
| Product Owner | | | |
| Technical Lead | | | |
| Support Lead | | | |
| Security Reviewer | | | |

**End of Document SS-SUP-024**
