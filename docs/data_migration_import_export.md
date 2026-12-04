
# SAOLASERVE
# DATA MIGRATION, IMPORT & EXPORT SPECIFICATION

| Document Information | Details |
|---|---|
| Product Name | TamuTap |
| Document Title | Data Migration, Import & Export Specification |
| Document ID | SS-MIG-014 |
| Version | 1.0 |
| Status | Development Planning Baseline |
| Date | 18 November 2026 |
| Prepared For | Saola Company Limited |
| Product Type | Multi-Tenant QR Menu & Live POS SaaS |
| Initial Market | Tanzania |
| Primary Currency | TZS |
| Backend | Laravel |
| Database | MySQL |
| Frontend | Bootstrap 5, JavaScript, jQuery, AJAX |

## 1. DOCUMENT PURPOSE

This document defines the requirements for importing, migrating, exporting and validating data within TamuTap.

Restaurants may already maintain their information using:

- Excel spreadsheets.
- CSV files.
- Existing POS systems.
- Printed menus.
- Word documents.
- Other restaurant management applications.
- Manually maintained customer or staff records.

TamuTap must provide a controlled way to onboard this information without requiring restaurants to recreate everything manually.

The system must also allow authorized restaurant owners to export their business information for reporting, backup, portability and operational purposes.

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
| SS-IMP-012 | Implementation Roadmap & Development Plan |
| SS-REL-013 | Release Management & Change Control Plan |

## 3. OBJECTIVES

The migration and data transfer functionality must:

1. Reduce restaurant onboarding time.
2. Support menu imports from spreadsheets.
3. Support table imports.
4. Support controlled staff imports.
5. Validate uploaded information before saving.
6. Detect duplicate records.
7. Provide understandable error messages.
8. Preserve existing tenant data.
9. Prevent cross-tenant data access.
10. Support authorized exports.
11. Provide downloadable import templates.
12. Maintain migration audit records.
13. Support large imports through background processing.
14. Allow customers to retrieve their data in usable formats.

## 4. SCOPE

### 4.1 MVP import functionality

The first version should support:

- Menu categories.
- Menu items.
- Menu item prices.
- Menu item descriptions.
- Modifier groups.
- Modifier options.
- Tables.
- Selected restaurant settings.
- Staff invitations or controlled staff onboarding.

### 4.2 MVP export functionality

The first version should support:

- Menu categories.
- Menu items.
- Modifier groups and options.
- Tables.
- Order summaries.
- Order item details.
- Payment summaries.
- Cashier shift summaries.
- Basic sales reports.
- Staff lists, subject to permissions.

### 4.3 Future functionality

Potential future extensions:

- Inventory records.
- Suppliers.
- Purchase orders.
- Recipe definitions.
- Stock balances.
- Customer records.
- Historical sales migration.
- Existing POS transaction migration.
- Accounting exports.
- Automated integration with external POS platforms.

Historical financial migration requires a separate reconciliation process and must not be treated as ordinary menu import.

## 5. SUPPORTED FILE FORMATS

### 5.1 Import formats

Initial supported formats:

| Format | Extension | Priority |
|---|---|---|
| CSV | `.csv` | MVP |
| Excel | `.xlsx` | MVP if supported by the selected import library |
| Excel 97–2003 | `.xls` | Optional |
| JSON | `.json` | Future/API integration |

### 5.2 Export formats

Initial supported formats:

| Format | Extension | Purpose |
|---|---|---|
| CSV | `.csv` | Spreadsheet compatibility |
| Excel | `.xlsx` | Business reporting |
| PDF | `.pdf` | Printable reports |
| JSON | `.json` | Technical data portability |

Export formats should be selected based on the type of information.

For example:
- Menu data: CSV or Excel.
- Sales reports: PDF or Excel.
- Structured system data: JSON.

### 5.3 File encoding

CSV imports should support UTF-8.

The importer should handle:
- Kiswahili characters.
- English text.
- Currency values.
- Quoted text.
- Commas inside descriptions.
- Line breaks inside quoted cells.

## 6. DATA IMPORT ARCHITECTURE

### 6.1 Import workflow

The import process follows these stages:

1. User selects an import type.
2. User downloads the appropriate template.
3. User prepares the file.
4. User uploads the file.
5. System validates file type and size.
6. System parses the uploaded data.
7. System performs structural validation.
8. System performs business validation.
9. System detects duplicates.
10. System generates an import preview.
11. User confirms the import.
12. System processes valid records.
13. System records failures.
14. System generates an import summary.
15. User downloads the error report if required.

### 6.2 Import architecture

Recommended components:

- ImportController.
- ImportRequest.
- ImportService.
- ImportJob.
- ImportParser.
- ImportValidator.
- DuplicateDetectionService.
- ImportPreviewService.
- ImportResultService.
- ImportAuditService.

Use background jobs for imports that may take significant time.

### 6.3 Import status

Recommended statuses:

| Status | Meaning |
|---|---|
| Uploaded | File uploaded successfully |
| Validating | Structural and business validation running |
| Awaiting Confirmation | Preview ready for user approval |
| Queued | Import accepted and waiting for processing |
| Processing | Records being imported |
| Completed | All accepted records imported |
| Completed With Errors | Some records failed |
| Failed | Import could not be completed |
| Cancelled | Import cancelled before completion |

## 7. IMPORT USER INTERFACE

### 7.1 Import dashboard

Provide a dedicated import page within restaurant administration.

Suggested navigation:

`Settings → Data Management → Import`

The page should display:

- Import type.
- Upload file.
- Download template.
- Previous imports.
- Import status.
- Number of processed records.
- Number of successful records.
- Number of failed records.
- Error report download.
- Import date.
- User who initiated the import.

### 7.2 Import wizard

Recommended user experience:

**Step 1 — Select data type**

Examples:
- Menu items.
- Categories.
- Modifiers.
- Tables.
- Staff.

**Step 2 — Download template**

Provide an example file with clear column headings and sample data.

**Step 3 — Upload file**

Allow drag-and-drop and file selection.

**Step 4 — Preview**

Show:
- Total rows.
- Valid rows.
- Invalid rows.
- Duplicate rows.
- Warnings.

**Step 5 — Confirm**

Require confirmation before committing records.

**Step 6 — Results**

Display the import summary and provide an error report.

### 7.3 UX requirements

- Display file upload progress.
- Display clear validation messages.
- Prevent repeated submissions.
- Do not lose import context after page refresh.
- Allow users to review errors.
- Make the process usable on tablets and desktop computers.
- Use plain language rather than database terminology.

## 8. MENU CATEGORY IMPORT

### 8.1 Purpose

Allow restaurant administrators to import their existing menu categories.

Example categories:

- Breakfast.
- Main Meals.
- Beverages.
- Snacks.
- Desserts.
- Fresh Juice.

### 8.2 Template structure

Recommended CSV columns:

| Column | Required | Description |
|---|---|---|
| category_name | Yes | Category name |
| description | No | Category description |
| display_order | No | Display position |
| is_active | No | Active status |

### 8.3 Sample data

```csv
category_name,description,display_order,is_active
Breakfast,Morning meals,1,1
Main Meals,Lunch and dinner,2,1
Beverages,Drinks and refreshments,3,1
Desserts,Sweet dishes,4,1
```

### 8.4 Validation

- Category name is required.
- Category name must not exceed configured length.
- Display order must be numeric when supplied.
- Active status must use an accepted value.
- Duplicate category names must be detected within the relevant restaurant scope.

### 8.5 Duplicate policy

Default behavior:

- Existing matching category: report as duplicate.
- Do not create a second category automatically.
- Allow the user to choose an approved duplicate handling strategy where supported.

## 9. MENU ITEM IMPORT

### 9.1 Purpose

Allow restaurant owners to upload their menu items in bulk.

### 9.2 Template structure

Recommended CSV columns:

| Column | Required | Description |
|---|---|---|
| category_name | Yes | Existing or imported category |
| item_name | Yes | Menu item name |
| description | No | Item description |
| price | Yes | Selling price |
| currency | No | Currency code |
| sku | No | Internal item reference |
| is_available | No | Availability |
| is_featured | No | Featured status |
| preparation_notes | No | Kitchen instructions |

### 9.3 Sample data

```csv
category_name,item_name,description,price,currency,sku,is_available,is_featured
Breakfast,Chapati,Freshly prepared chapati,1500,TZS,CH001,1,0
Breakfast,Tea,Hot milk tea,2000,TZS,TE001,1,0
Main Meals,Chicken Rice,Rice served with chicken,10000,TZS,CR001,1,1
Beverages,Fresh Juice,Seasonal fruit juice,4000,TZS,FJ001,1,0
```

### 9.4 Validation rules

- Item name is required.
- Price must be a valid non-negative decimal.
- Currency must be supported.
- Category must exist or be included in the same approved import process.
- SKU must be unique within its defined scope when provided.
- Availability must use accepted values.
- Featured status must use accepted values.
- Text lengths must respect database limits.
- Item names must be checked for duplicates.

### 9.5 Money handling

Money must be stored using DECIMAL database columns.

The import process must:
- Parse decimal values safely.
- Reject malformed amounts.
- Avoid floating-point calculations.
- Apply the restaurant's currency rules.
- Preserve the entered amount accurately.

Example:

`15000.00`

Do not silently convert an invalid amount into zero.

### 9.6 Category mapping

If the imported category does not exist:

- Mark the row invalid, or
- Offer an approved option to create missing categories before importing items.

Never assign an item to another tenant's category.

### 9.7 Item image import

MVP recommendation:

Do not initially require image URLs inside the spreadsheet.

Allow administrators to upload item images separately through menu management.

A future bulk-image import feature may support:
- Image ZIP archives.
- SKU-based image matching.
- Filename validation.
- Duplicate image detection.

External image URLs must not be fetched automatically without SSRF protection and explicit user authorization.

## 10. MODIFIER GROUP IMPORT

### 10.1 Purpose

Allow restaurants to import item customization options.

Examples:
- Food size.
- Extra toppings.
- Drink size.
- Additional ingredients.

### 10.2 Suggested template

Modifier group file:

```csv
item_sku,group_name,is_required,min_selections,max_selections
CH001,Extra Toppings,0,0,3
CR001,Choose Rice Type,1,1,1
```

Modifier option file:

```csv
item_sku,group_name,option_name,additional_price,is_available
CH001,Extra Toppings,Cheese,1000,1
CH001,Extra Toppings,Extra Sauce,500,1
CR001,Choose Rice Type,Plain Rice,0,1
CR001,Choose Rice Type,Coconut Rice,1500,1
```

### 10.3 Validation

- Referenced item must exist.
- Modifier group name is required.
- Selection limits must be numeric.
- Minimum selections must not exceed maximum selections.
- Additional price must be a valid decimal.
- Required groups must have valid selection rules.
- Modifier option names must not be duplicated within the same group.

### 10.4 Import dependency

Modifier options must not be imported before their parent modifier group and menu item exist.

## 11. TABLE IMPORT

### 11.1 Purpose

Allow restaurants to create their tables in bulk.

### 11.2 Template

```csv
table_name,capacity,branch_code,is_active
Table 01,4,MAIN,1
Table 02,2,MAIN,1
VIP 01,6,MAIN,1
Outdoor 01,4,MAIN,1
```

### 11.3 Validation

- Table name is required.
- Capacity must be a positive integer.
- Branch must belong to the current tenant.
- Table name must be unique within the branch according to the configured naming policy.
- Active status must be valid.

### 11.4 QR generation

QR codes should be generated after table records have been successfully created.

The import process should not require users to manually provide public QR tokens.

Each generated QR token must be unique and securely generated.

## 12. STAFF IMPORT

### 12.1 Purpose

Support controlled onboarding of restaurant employees.

### 12.2 Recommended approach

For security reasons, do not allow administrators to upload passwords in CSV files.

Instead, import staff information and issue invitation links.

### 12.3 Template

```csv
first_name,last_name,email,phone,role,branch_code
John,Joseph,john@example.com,+255700000001,Cashier,MAIN
Mary,Peter,mary@example.com,+255700000002,Waiter,MAIN
```

### 12.4 Validation

- First name is required.
- Last name is required where applicable.
- Email must be valid when supplied.
- Phone must follow accepted validation rules.
- Role must be recognized.
- Branch must belong to the current tenant.
- Existing users must be handled through explicit account-linking rules.
- Importer cannot assign permissions they are not authorized to grant.

### 12.5 Invitation process

1. Validate staff information.
2. Check whether an account already exists.
3. Create or associate the authorized account.
4. Create tenant membership.
5. Assign permitted role and branch.
6. Generate secure invitation token.
7. Send invitation through configured communication channel.
8. Require the employee to set their own password.

Never email passwords or include credentials in exported files.

## 13. IMPORT VALIDATION FRAMEWORK

### 13.1 Validation layers

Every import must pass through multiple validation layers.

**Layer 1 — File validation**

- Supported extension.
- Maximum file size.
- MIME/content validation.
- File readability.
- Encoding.
- Malicious file detection.

**Layer 2 — Structure validation**

- Required columns.
- Correct column names.
- Duplicate headers.
- Row count.
- Data type compatibility.

**Layer 3 — Field validation**

- Required fields.
- Length restrictions.
- Numeric values.
- Valid email addresses.
- Accepted statuses.

**Layer 4 — Business validation**

- Category ownership.
- Item ownership.
- Branch ownership.
- Modifier relationships.
- Duplicate rules.
- Currency validation.

**Layer 5 — Authorization validation**

- User permission.
- Tenant context.
- Branch access.
- Import type permission.

### 13.2 Error classification

| Error Type | Example |
|---|---|
| FILE_ERROR | Unsupported file format |
| HEADER_ERROR | Missing item_name column |
| REQUIRED_FIELD | Item name missing |
| INVALID_PRICE | Price is not numeric |
| INVALID_CATEGORY | Category not found |
| DUPLICATE_RECORD | Item already exists |
| INVALID_BRANCH | Branch not found |
| PERMISSION_DENIED | User cannot import staff |
| TENANT_MISMATCH | Related record belongs to another tenant |
| SYSTEM_ERROR | Import processing failure |

### 13.3 Error report

Each error report should contain:

- Row number.
- Field name.
- Original value where safe.
- Error code.
- Human-readable explanation.
- Suggested correction.

Example:

| Row | Field | Value | Error |
|---|---|---|---|
| 4 | price | abc | Price must be numeric |
| 7 | category_name | Unknown | Category does not exist |
| 9 | item_name | Chicken Rice | Duplicate item detected |

Avoid exposing internal SQL errors or stack traces to users.

## 14. DUPLICATE DETECTION AND IMPORT POLICIES

### 14.1 Duplicate detection

Possible matching rules:

- Category: normalized name within tenant.
- Menu item: normalized name and category, with SKU where available.
- Modifier group: item and group name.
- Modifier option: group and option name.
- Table: normalized name within branch.
- Staff: verified email or controlled account identifier.

Duplicate detection must not rely solely on case-sensitive string equality.

### 14.2 Import strategies

Provide clearly defined strategies:

**Create only**

- Create new records.
- Skip matching existing records.
- Report duplicates.

**Update existing**

- Update matching records.
- Require explicit field mapping.
- Preserve protected financial and audit information.

**Create and update**

- Create new records.
- Update matching records.
- Report rejected rows.

**Skip duplicates**

- Leave existing records unchanged.
- Continue importing new records.

### 14.3 Default strategy

For initial menu imports, use Create Only and Skip Duplicates as the safest defaults.

Update behavior should be introduced only with explicit preview and confirmation.

### 14.4 Protected information

Ordinary imports must never modify:
- Historical order totals.
- Payment records.
- Refund records.
- Cashier shift history.
- Subscription payment history.
- Audit records.

## 15. IMPORT PREVIEW AND CONFIRMATION

Before processing a large import, show a preview.

Example:

| Import Summary | Count |
|---|---:|
| Total rows | 250 |
| Valid rows | 230 |
| Invalid rows | 10 |
| Duplicate rows | 10 |
| New records expected | 230 |

The preview should clearly explain whether invalid and duplicate rows will be skipped or block the entire import.

### 15.1 Confirmation requirements

The user must confirm:
- Import type.
- Target branch where applicable.
- Duplicate strategy.
- Number of expected records.
- Import action.

### 15.2 Preview expiration

Import previews should expire after a configured period.

If underlying data changes between preview and execution, revalidate affected records before committing.

## 16. IMPORT TRANSACTION AND PROCESSING STRATEGY

### 16.1 Small imports

For small imports:
- Validate all rows.
- Use a database transaction where appropriate.
- Commit successful records.
- Roll back if an atomic import policy requires all-or-nothing behavior.

### 16.2 Large imports

For large imports:
- Use Laravel queues.
- Process in controlled batches.
- Avoid loading the entire file into memory.
- Track progress.
- Store row-level errors.
- Use retry-safe processing.
- Prevent duplicate job execution.

### 16.3 Partial success

The system should support a documented partial-success policy.

Example:
- 100 rows uploaded.
- 90 valid rows.
- 10 invalid rows.
- 90 records successfully created.
- 10 errors available for download.

The user should not need to repeat the entire import because of a small number of invalid rows.

### 16.4 Idempotency

Import processing must protect against:
- Repeated confirmation.
- Duplicate queue jobs.
- Network retries.
- Browser refreshes.
- Worker restarts.

Use an import batch identifier and appropriate unique constraints or processing safeguards.

## 17. IMPORT DATABASE DESIGN

Recommended entities:

### 17.1 `import_batches`

Suggested columns:

- id
- uuid
- tenant_id
- branch_id nullable
- initiated_by
- import_type
- original_filename
- stored_filename
- file_path
- file_size
- file_checksum
- status
- duplicate_strategy
- total_rows
- valid_rows
- invalid_rows
- duplicate_rows
- processed_rows
- successful_rows
- failed_rows
- started_at
- completed_at
- expires_at
- created_at
- updated_at

### 17.2 `import_errors`

Suggested columns:

- id
- import_batch_id
- row_number
- field_name
- error_code
- error_message
- original_value where safe
- created_at

### 17.3 `export_jobs`

Suggested columns:

- id
- uuid
- tenant_id
- branch_id nullable
- requested_by
- export_type
- format
- filters
- status
- file_path
- file_size
- expires_at
- created_at
- completed_at

### 17.4 Database requirements

- Tenant-owned import records must include tenant_id.
- Foreign keys must enforce appropriate relationships.
- Index batch identifiers.
- Restrict access to stored files.
- Use UUID or opaque public identifiers for external references.
- Apply retention rules.
- Avoid storing unnecessary personal information.

These are proposed logical structures and must be reconciled with the approved database design before migrations are created.

## 18. EXPORT FUNCTIONALITY

### 18.1 Purpose

Allow authorized restaurant users to retrieve their business information.

### 18.2 Export dashboard

Navigation:

`Settings → Data Management → Export`

Display:
- Export type.
- Format.
- Selected date range.
- Branch.
- Requested by.
- Export status.
- File expiry.
- Download action.

### 18.3 Export filters

Support relevant filters:

- Date from.
- Date to.
- Branch.
- Order status.
- Payment method.
- Menu category.
- Cashier.
- Export format.

### 18.4 Export permissions

Example permissions:

- `exports.view`
- `exports.create`
- `exports.download`
- `exports.customer_data`
- `exports.financial_data`
- `exports.staff_data`

Access must be checked on the server for every export request and download.

### 18.5 Export data scope

A user assigned to one branch must not export data from unauthorized branches.

Platform administrators must not use tenant export permissions as a substitute for a separately authorized platform-level data access process.

## 19. ORDER AND FINANCIAL EXPORTS

### 19.1 Order export

Suggested columns:

- Order number.
- Branch.
- Order type.
- Table reference.
- Created date.
- Completed date.
- Order status.
- Payment status.
- Subtotal.
- Discount.
- Charges.
- Total.
- Currency.

### 19.2 Order item export

Suggested columns:

- Order number.
- Item name snapshot.
- Quantity.
- Unit price snapshot.
- Modifier summary.
- Item subtotal.
- Item notes where authorized.

### 19.3 Payment export

Suggested columns:

- Payment reference.
- Order number.
- Payment method.
- Amount.
- Currency.
- Payment status.
- Transaction reference.
- Recorded by.
- Payment timestamp.

### 19.4 Refund export

Suggested columns:

- Refund reference.
- Original payment reference.
- Order number.
- Refund amount.
- Reason.
- Status.
- Authorized by.
- Refund timestamp.

### 19.5 Financial integrity

Exports must represent the financial records accurately.

Do not reconstruct historical sales using current menu prices.

Use historical order and payment snapshots.

Refunds must be distinguishable from payments and sales.

## 20. DATA PORTABILITY AND TENANT EXIT

TamuTap should support a controlled tenant data export when a customer ends their subscription or requests a copy of their information.

### 20.1 Tenant export package

A future complete export package may include:

- Restaurant profile.
- Branches.
- Menu categories.
- Menu items.
- Modifier groups.
- Modifier options.
- Tables.
- Staff membership records subject to privacy rules.
- Orders.
- Order items.
- Payments.
- Refunds.
- Cashier shifts.
- Relevant operational records.

### 20.2 Export package structure

Example:

```text
saolaserve-export/
    README.txt
    restaurant-profile.json
    branches.csv
    categories.csv
    menu-items.csv
    modifier-groups.csv
    modifier-options.csv
    tables.csv
    orders.csv
    order-items.csv
    payments.csv
    refunds.csv
    cashier-shifts.csv
    metadata.json
```

### 20.3 Data portability requirements

- Verify the requesting user's authority.
- Record the export request.
- Generate the export securely.
- Provide an expiring download link.
- Prevent unauthorized access.
- Protect personal data.
- Document exclusions.
- Record completion.

### 20.4 Subscription termination

Subscription cancellation or suspension must not automatically cause immediate irreversible data deletion.

Retention and deletion must follow approved contractual, privacy and legal policies.

## 21. FILE SECURITY

### 21.1 Upload security

- Validate file extension.
- Validate actual file content.
- Enforce file-size limits.
- Generate internal filenames.
- Store files outside public web directories.
- Scan uploads where practical.
- Reject executable or unexpected file types.
- Restrict access through authorization checks.

### 21.2 Export security

- Generate files in protected storage.
- Use expiring download URLs or authorized download controllers.
- Prevent predictable public file paths.
- Apply download rate limits.
- Record download activity.
- Delete expired temporary files.

### 21.3 Sensitive information

Do not include:
- Passwords.
- Password hashes.
- Authentication tokens.
- Session identifiers.
- Payment provider secrets.
- Internal security configuration.

## 22. API REQUIREMENTS

Suggested API routes under `/api/v1`.

### 22.1 Import endpoints

```text
GET    /imports/templates
POST   /imports/upload
GET    /imports
GET    /imports/{import}
POST   /imports/{import}/validate
POST   /imports/{import}/confirm
POST   /imports/{import}/cancel
GET    /imports/{import}/errors
```

### 22.2 Export endpoints

```text
GET    /exports
POST   /exports
GET    /exports/{export}
GET    /exports/{export}/download
POST   /exports/{export}/cancel
```

### 22.3 API requirements

- Authenticate protected operations.
- Enforce tenant context.
- Enforce branch permissions.
- Validate all inputs.
- Apply rate limits.
- Use consistent response structures.
- Avoid exposing file storage paths.
- Use idempotency for import confirmation.
- Apply secure file download authorization.

### 22.4 Example import response

```json
{
  "success": true,
  "message": "Import uploaded successfully.",
  "data": {
    "id": "imp_01HXYZ123",
    "status": "uploaded",
    "import_type": "menu_items",
    "filename": "restaurant-menu.csv"
  }
}
```

### 22.5 Example validation response

```json
{
  "success": true,
  "message": "Validation completed.",
  "data": {
    "total_rows": 100,
    "valid_rows": 90,
    "invalid_rows": 5,
    "duplicate_rows": 5,
    "status": "awaiting_confirmation"
  }
}
```

These are illustrative response structures and must be aligned with the standard API envelope in SS-API-004.

## 23. AUDIT AND MONITORING

Record:

- Import initiated.
- Import file uploaded.
- Validation completed.
- Import confirmed.
- Import completed.
- Import failed.
- Export requested.
- Export generated.
- Export downloaded.
- Export expired.
- Import cancelled.

Audit records should include:
- Tenant ID.
- User ID.
- Action.
- Batch or export ID.
- Timestamp.
- Outcome.
- Relevant metadata.

Do not log entire uploaded files or unnecessary sensitive data.

## 24. DATA RETENTION

Define configurable retention policies for:

- Original uploaded files.
- Import preview data.
- Import error reports.
- Completed import records.
- Temporary export files.
- Export job metadata.
- Audit records.

Retention periods must be established through operational, contractual and applicable legal review.

Temporary files should expire automatically.

Financial records must follow their own approved retention policy and must not be deleted simply because an import or export file expires.

## 25. PERFORMANCE REQUIREMENTS

The import/export subsystem should:

- Process small files quickly.
- Use queues for large operations.
- Avoid excessive memory usage.
- Support controlled batch sizes.
- Report progress accurately.
- Avoid blocking restaurant operations.
- Limit simultaneous large exports.
- Use indexed queries.
- Generate large reports asynchronously.

Initial operational targets should be measured during testing.

Suggested initial thresholds for engineering validation:

| Operation | Target |
|---|---|
| Small menu import | Under 30 seconds |
| Import preview | Under 30 seconds for typical small files |
| Large import | Background processing |
| Small CSV export | Under 30 seconds |
| Large export | Background processing |
| Export download | Depends on file size and network |

These are planning targets, not guaranteed service levels.

## 26. TESTING REQUIREMENTS

### 26.1 Import tests

Test:

- Valid CSV.
- Valid Excel.
- Unsupported extension.
- Invalid file content.
- Missing required columns.
- Duplicate headers.
- Invalid prices.
- Missing categories.
- Duplicate menu items.
- Invalid modifiers.
- Invalid branch references.
- Cross-tenant references.
- Staff import authorization.
- Repeated import confirmation.
- Interrupted background jobs.
- Partial import success.

### 26.2 Export tests

Test:

- Menu export.
- Order export.
- Payment export.
- Refund export.
- Date filters.
- Branch filters.
- Permission restrictions.
- Expired download links.
- Unauthorized file access.
- Large export processing.
- Correct historical financial snapshots.

### 26.3 Security tests

Test:

- Cross-tenant import access.
- Cross-tenant export access.
- File path traversal.
- Malicious upload attempts.
- Unauthorized staff imports.
- Expired invitation tokens.
- Unauthorized download attempts.
- Sensitive data leakage.

## 27. IMPLEMENTATION ROADMAP

### Phase 1 — Import foundation

- Create import batch model.
- Create import error model.
- Implement file upload.
- Implement template downloads.
- Implement CSV parser.
- Implement validation framework.
- Implement import preview.

### Phase 2 — Menu import

- Category import.
- Menu item import.
- Duplicate detection.
- Category mapping.
- Import confirmation.
- Error reporting.

### Phase 3 — Operational imports

- Modifier import.
- Table import.
- Staff invitation import.
- Branch mapping.
- Permission validation.

### Phase 4 — Export functionality

- Menu export.
- Order export.
- Payment export.
- Refund export.
- Cashier shift export.
- Report export.

### Phase 5 — Advanced data portability

- Tenant export package.
- Large export jobs.
- Retention automation.
- Historical data migration tools.
- Third-party POS integration.

## 28. MVP ACCEPTANCE CRITERIA

| ID | Acceptance Criteria |
|---|---|
| MIG-001 | Users can download import templates. |
| MIG-002 | Users can upload supported CSV files. |
| MIG-003 | Excel import works if included in the selected implementation. |
| MIG-004 | File types and sizes are validated. |
| MIG-005 | Required columns are validated. |
| MIG-006 | Menu categories can be imported. |
| MIG-007 | Menu items can be imported. |
| MIG-008 | Item prices are validated safely. |
| MIG-009 | Modifier groups and options can be imported. |
| MIG-010 | Tables can be imported. |
| MIG-011 | Staff onboarding imports use invitation-based credentials. |
| MIG-012 | Duplicate records are detected. |
| MIG-013 | Users can preview imports before confirmation. |
| MIG-014 | Import errors are available for review. |
| MIG-015 | Large imports use background processing. |
| MIG-016 | Repeated import confirmation does not create duplicate records. |
| MIG-017 | Tenant isolation is enforced during imports. |
| MIG-018 | Authorized users can export menu information. |
| MIG-019 | Authorized users can export order information. |
| MIG-020 | Authorized users can export financial summaries. |
| MIG-021 | Historical financial values use transaction snapshots. |
| MIG-022 | Unauthorized exports are rejected. |
| MIG-023 | Export files are stored securely. |
| MIG-024 | Temporary export files expire. |
| MIG-025 | Import and export activities are audited. |

## 29. OPEN IMPLEMENTATION DECISIONS

The following decisions require confirmation before full implementation:

1. Whether Excel `.xlsx` import is included in the first MVP release or CSV only.
2. Maximum upload file size.
3. Maximum rows per import.
4. Maximum simultaneous imports per tenant.
5. Final duplicate detection policy.
6. Whether menu updates are permitted through imports.
7. Final invitation delivery channel.
8. Import and export file retention periods.
9. Whether historical order migration is required for pilot restaurants.
10. Whether complete tenant data export is available in the first commercial release.
11. Selected Excel parsing library and its supported file formats.
12. Final export permissions by restaurant role.

## 30. FINAL DESIGN PRINCIPLES

TamuTap's migration and export functionality must make restaurant onboarding easier without compromising the integrity of existing business data.

The system must prioritize:

- Simple spreadsheet templates.
- Clear validation messages.
- Safe imports.
- Duplicate protection.
- Secure file storage.
- Tenant isolation.
- Accurate financial exports.
- Data portability.
- Auditable operations.

The import process must never silently create incorrect business records, and the export process must never expose information to unauthorized users.

## 31. DOCUMENT APPROVAL

| Role | Name | Signature | Date |
|---|---|---|---|
| Product Owner | __________________ | __________________ | __________ |
| Technical Lead | __________________ | __________________ | __________ |
| QA/Test Owner | __________________ | __________________ | __________ |
| Business Representative | __________________ | __________________ | __________ |

---

**END OF DOCUMENT — SS-MIG-014**

**Next Document:** Document 15 — SS-NOT-015: Notification, Messaging & Communication System Specification.
