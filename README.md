# TARHub — TAR UMT Society & Campus Event Hub

TARHub is a centralized web-based university society and campus event platform for TAR UMT. Built with **pure PHP 8.4**, **Doctrine ORM 3**, **MySQL 8.0**, and a strict **Model-View-Controller (MVC)** architecture, it brings together society discovery, real-time community group chat, event proposals & approvals, HMAC-signed QR ticketing & door check-in, and society treasury & OCR-assisted expense claims in one unified portal.

---

## Quick Start: Clone & Run on Your Device

### Option 1: Docker Desktop (Recommended — Fastest & Zero Manual Config)

**Prerequisites:** [Git](https://git-scm.com/) and [Docker Desktop](https://www.docker.com/products/docker-desktop/) (running).

```bash
# 1. Clone the repository
git clone https://github.com/TerryMoo369/TARHub.git
cd TARHub

# 2. (Optional) Configure external API keys (Geoapify / Stripe) or custom ports
# Create a .env file in the repository root if needed:
# GEOAPIFY_API_KEY=your_geoapify_key
# TARHUB_APP_PORT=8000
# TARHUB_PMA_PORT=8081

# 3. Build and start all services (Apache/PHP 8.4 + Tesseract OCR, MySQL 8.0, phpMyAdmin)
docker compose up -d --build
```

Wait ~15–30 seconds on the very first run while `docker/entrypoint.sh` automatically:
1. Creates `TARHub/storage/receipts/` and generates a valid 32-byte `base64:` `TARHub/config/encryption.key`.
2. Syncs all 33 Doctrine ORM 3 tables into MySQL (`php TARHub/bin/doctrine.php orm:schema-tool:update --force`).
3. Seeds demo categories, campus venues, societies, events, and test accounts (`php TARHub/scripts/seed.php`).

**Open the app in your browser:**
- **TARHub Web App:** `http://localhost:8000`
- **phpMyAdmin:** `http://localhost:8081` (User: `tarhub`, Password: `tarhub_secret`)
- **MySQL 8.0 (from host tools):** `127.0.0.1:3307` (DB: `tarhub`, User: `tarhub`, Password: `tarhub_secret`)

**Useful Docker Commands:**
```bash
# Watch startup / seed logs
docker logs -f tarhub-app

# Stop containers (keeps database data)
docker compose down

# Full fresh reset (wipes MySQL volume and re-seeds cleanly)
docker compose down -v
docker compose up -d --build

# Run PHPUnit test suite inside container
docker exec tarhub-app php TARHub/vendor/bin/phpunit TARHub/tests/TarhubCoreTest.php
```

---

### Option 2: Local Setup Without Docker (XAMPP / Local PHP 8.4 + MySQL)

**Prerequisites:** PHP 8.4+ (`pdo_mysql`, `mbstring`, `openssl`, `curl`, `bcmath`, `fileinfo`, `gd`), [Composer](https://getcomposer.org/), and MySQL 8.0+ / MariaDB 10.4+.

```bash
# 1. Clone and install PHP dependencies
git clone https://github.com/TerryMoo369/TARHub.git
cd TARHub/TARHub
composer install

# 2. Generate a valid 32-byte AES-256-GCM encryption key
php -r "file_put_contents('config/encryption.key', 'base64:' . base64_encode(random_bytes(32)));"

# 3. Create database `tarhub` in MySQL (utf8mb4_unicode_ci) and configure local DB credentials
# Copy TARHub/config/database.example.php -> TARHub/config/database.local.php (gitignored)

# 4. Sync Doctrine ORM 3 schema and seed demo data
php bin/doctrine.php orm:schema-tool:update --force
php scripts/seed.php

# 5. Start the built-in PHP server
php -S 127.0.0.1:8000 -t public
```

Then open `http://localhost:8000` in your browser.

---

### Seeded Demo Accounts (Default Password: `password`)

| Role | Name | Email | Access Scope |
| --- | --- | --- | --- |
| **System Admin / DSA** | TAR UMT Admin | `admin@tarc.edu.my` | Admin portal (`/admin`), society approvals, venues, categories, Stage 2 reconciliation sign-off |
| **Society Owner** | Loh Sin Yung | `owner@student.tarc.edu.my` | CS Society Owner — full Manage Society portal, QR Door Scanner, Treasury, vault decryption |
| **Co-Organizer** | Lee Kai Sheng | `coorg@student.tarc.edu.my` | CS Society Co-Organizer — event management, budgets, sponsorships, claim reviews |
| **Student Member** | Moo Tai Seng | `student@student.tarc.edu.my` | Active CS Society member & Music Club owner — Home feed, Community SSE chat, bookmarks, claims |
| **Student Member** | Lee Jun Hong | `newbie@student.tarc.edu.my` | Sports & Fitness member — event discovery, RSVP, digital QR ticket wallet |

---

### Troubleshooting

- **Port `8000` or `8081` already in use:** Override the port in `.env` (e.g., `TARHUB_APP_PORT=8005` or `TARHUB_PMA_PORT=8082`) and run `docker compose up -d`.
- **`Invalid encryption.key format; expected base64-encoded 32-byte key`:** Delete `TARHub/config/encryption.key` and restart (`docker compose restart app`), or regenerate it using the PHP one-liner in Option 2 Step 2.
- **After `git pull` with new entity changes:** Sync the database schema without losing data:
  ```bash
  docker exec tarhub-app php TARHub/bin/doctrine.php orm:schema-tool:update --force
  ```

---

## Repository contents

```text
TARHub/
├── Dockerfile               # PHP 8.4 + Apache + Composer + Tesseract 5.5 OCR image
├── docker-compose.yml       # Unified app + MySQL 8.0 + phpMyAdmin stack
├── docker/entrypoint.sh     # Auto keygen, Doctrine schema sync & idempotent seeding
├── TARHub/                  # Main pure-PHP 8.4 MVC + Doctrine ORM 3 application
│   ├── bin/doctrine.php     # Doctrine ORM CLI runner
│   ├── config/              # Bootstrap, DB, security, and local gitignored overrides
│   ├── public/              # Front controller (index.php) & static CSS/JS/assets
│   ├── scripts/             # Idempotent demo seeders & code guardrail checker
│   ├── src/
│   │   ├── Controller/      # Web & IFA-compliant REST API (/api/v1/*) controllers
│   │   ├── Core/            # View renderer, Clock, InternalApiClient, Session
│   │   ├── DTO/             # Request & IfaResponseDTO data transfer objects
│   │   ├── Entity/          # 33 Doctrine ORM 3 entities (Auth, Discovery, Proposal, Ticketing, Treasury)
│   │   ├── Pattern/         # Unique Design Patterns (Observer, State, Strategy, Chain, Factory)
│   │   ├── Repository/      # Custom Doctrine repositories
│   │   ├── Router/          # PHP 8 attribute-based router
│   │   ├── Security/        # Argon2id, per-request CSP nonce, AES-256-GCM, HMAC QR, UploadGuard
│   │   └── Service/         # Domain services across Modules 1–5
│   ├── storage/             # Receipts (outside webroot) & runtime storage
│   ├── tests/               # PHPUnit test suites
│   └── views/               # Clean PHP/HTML MVC view templates
└── README.md                # Project documentation
```

## Folder responsibilities

### `TARHub/app/Controllers`

Contains controllers that receive requests, validate input, call models or services, and select the correct view. Examples include `AuthController.php`, `SocietyController.php`, `EventController.php`, and `ExpenseClaimController.php`.

### `TARHub/app/Entities` & `TARHub/app/Mappers`

Contains domain entities (`User`, `Society`, `Member`, `SocietyAccount`) and Data Mapper ORM classes extending `Core\BaseMapper` that hydrate database rows into PHP objects and persist changes via prepared statements.

### `TARHub/app/Models`

Contains model classes representing database entities. These classes are responsible for ORM-based database operations and relationships, such as events, members, sponsors, and expense claims.

### `TARHub/app/Views`

Contains the PHP/HTML pages displayed to users. Views focus on presentation and should not contain database queries or major business logic.

### `TARHub/app/Services`

Contains reusable business logic that does not belong directly in a controller or model. Examples include authentication, society registration/renewal workflows, financial calculations, report generation, and approval workflows.

### `TARHub/core` & `TARHub/app/Core`

Contains the application foundation, such as the PSR-4 autoloader, router, base controller, base entity/mapper, database connection, session manager, and request helpers.

### `TARHub/config`

Contains configuration files, including database connection settings and application environment settings. Passwords and secret keys should not be committed to GitHub; use gitignored `*.local.php` override files (`database.local.php`, `security.local.php`).

### `TARHub/database`

Contains database-related files. `migrations` creates or updates database tables, while `seeders` inserts initial or demonstration records.

### `TARHub/public`

Contains the public entry point of the application (`index.php`). Browser-accessible CSS, JavaScript, images, and uploaded public resources are placed here.

### `TARHub/routes`

Contains route definitions that map URLs and HTTP methods to controller actions.

### `TARHub/storage`

Contains application-generated files such as logs, uploaded documents, exported reports, and temporary files. Sensitive files should not be publicly accessible.

### `module5-prototype`

Contains the frontend-only prototype for the society finance module. Its pages and styles serve as a visual reference for the PHP views.

## MVC request flow

```text
Browser request
    ↓
Route definition (public/index.php)
    ↓
Controller
    ↓
Service & Data Mapper ORM / Entity layer
    ↓
MySQL / MariaDB database
    ↓
View or JSON API response returned to the client
```

## Development requirements

- PHP 8.2 or later (tested on PHP 8.5) with `pdo_mysql`, `openssl`, and `curl` extensions enabled
- MySQL 8.0+ or MariaDB 10.4+
- A local PHP server such as XAMPP, Laragon, or PHP's built-in development server

### Local database setup

1. Create a MySQL/MariaDB database named `tarhub` (`utf8mb4_unicode_ci`).
2. Copy `TARHub/config/database.example.php` to `TARHub/config/database.local.php` (gitignored) and enter your local MySQL credentials (for example, `'root'` with an empty password on default XAMPP):
   ```php
   <?php
   /**
    * Local database configuration for TARHub (gitignored).
    * Copied from database.example.php with local MySQL credentials.
    */
   return [
       'driver'   => 'mysql',
       'host'     => '127.0.0.1',
       'port'     => 3306,
       'dbname'   => 'tarhub',
       'charset'  => 'utf8mb4',
       'username' => 'root', // or 'tarhub_dev' if created locally
       'password' => '',
   ];
   ```
3. Import the base schema (`TARHub/database/schema.sql`), followed by `TARHub/database/migrations/20261207_module2_event_proposals.sql` and `TARHub/database/migrations/module1_schema.sql`.

## Project status

- Frontend prototype: available in `module5-prototype`
- Pure-PHP MVC structure & Data Mapper ORM: implemented in `TARHub`
- Module 1 (Authentication, Society & Committee Management): implemented
- Module 2 (Event Proposal & Approval): implemented
- Module 5 (Budget, Sponsorship & Financial Claim Management): implemented

## Module 1: Authentication, Society & Committee Management

Module 1 provides centralized authentication, role-scoped session bootstrapping, society registration and annual renewal workflows, member roster approvals, and executive committee role assignments.

### Database & Seeded Accounts

Apply `TARHub/database/migrations/module1_schema.sql` to create the `users`, `societies`, and `society_members` tables (linked to `society_accounts`) and seed default test accounts (default password for all seeded accounts: `password`):

| Role / Context | Email | Student / Staff ID |
| --- | --- | --- |
| Society President (`president`) | `sinyung@student.tarc.edu.my` | `24WMR00001` |
| Society Treasurer (`treasurer`) | `kaisheng@student.tarc.edu.my` | `24WMR00002` |
| Student Member (`ordinary_member`) | `student@student.tarc.edu.my` | `24WMR00003` |
| DSA Officer (`dsa_officer`) | `dsa@tarc.edu.my` | `STF1001` |

### Key Routes & Architecture

- **Authentication & Session Handoff (`/login`, `/register`, `/logout`, `/module1/dashboard`, `/module1/switch-society`):**
  Authenticates users with `password_verify()` and populates `$_SESSION['tarhub_auth']` (`user_id`, `student_id`, `name`, `email`, `account_type`, `role`, `society_id`, and `module1_society_id`) to unlock protected routes across Module 2 and Module 5.
- **Society Registration & Annual Renewal (`/module1/societies`, `/module1/societies/apply`, `/module1/societies/renew`, `/module1/societies/approve`, `/module1/societies/suspend`):**
  Implements the **Behavioral State Pattern** (`App\Patterns\SocietyState\SocietyStateContext` with `PendingState`, `ActiveState`, `RenewalPendingState`, and `SuspendedState`) to enforce valid status transitions and membership eligibility rules.
- **Member Roster & Committee Management (`/module1/members`, `/module1/members/apply`, `/module1/members/approve`, `/module1/members/reject`, `/module1/committee`, `/module1/committee/assign`):**
  Manages student membership applications and assigns executive roles (`president`, `vice_president`, `secretary`, `treasurer`, `committee`, `ordinary_member`).

### Inter-Module Web Services

- **Exposed REST API (`GET /api/v1/committee/verify`):**
  Verifies whether a user holds an active committee position in a given society.
  - **Query Parameters:** `requestID`, `userId`, `societyId`, `timeStamp` (optional: `requiredRole`).
  - **Response:** JSON payload containing `requestID`, `status` (`"S"` for success, `"E"` for validation/error), `timeStamp`, `isAuthorized`, `committeeRole`, and member/society metadata (returns HTTP 200 on valid checks and HTTP 400 on missing/invalid parameters).
- **Consumed Web Service (`App\Integrations\ActivityPointsClient`):**
  Queries Module 4's Activity Points endpoint via cURL (configurable via `TARHUB_ACTIVITY_API_BASE_URL`) to display member soft-skill points and event check-ins on `/module1/members/profile`, with graceful local fallback when the external service is offline.

## Module 2: Event Proposal & Approval

Module 2's `/events` workspace lets society committee members and presidents
submit an event proposal, then records approvals in the required order:
**Society Advisor → Finance → Student Affairs / HEP**. Each approval is
persisted with the actor, role, decision, remarks, and timestamp. The workflow
uses a Chain of Responsibility to route a proposal to its current approver;
each write also requires a scoped Module 1 session and CSRF token. A user
cannot approve their own proposal or access another society's proposal.

Finance approval consumes Module 5's REST API with an HTTP `POST` to
`{TARHUB_CLEARANCE_API_BASE_URL}/api/v1/financial-clearance`. The JSON request
contains `request_id`, `request_timestamp`, `caller_module`,
`external_society_id`, `external_event_id`, and `requested_amount`, and sends
the configured `TARHUB_CLEARANCE_API_TOKEN` as
`X-TARHUB-SERVICE-TOKEN`. Configure the base URL and token through environment
variables or the gitignored `TARHub/config/security.local.php`; do not commit
tokens. The client uses a bounded timeout (default 5 seconds; configurable via
`TARHUB_CLEARANCE_API_TIMEOUT_SECONDS`), requires a valid API response, and
fails closed on configuration, network, HTTP, or JSON errors. A failed
clearance call never records an approval. A valid insufficient-funds response
keeps the proposal pending Finance review and is audited by Module 5.

The Module 5 endpoint returns HTTP 200 for `approved`, 409 for
`insufficient_funds`, 404 for `society_not_found`, and 422 for `invalid_request`.

Apply `TARHub/database/migrations/20261207_module2_event_proposals.sql` to an
existing database, or use the updated `TARHub/database/schema.sql` for a fresh
database. The application uses the `staff_advisor`, `treasurer` or
`finance_officer`, and `student_affairs` or `hep_officer` session roles for
review stages. Student Affairs/HEP reviewers must have the society ID in their
Module 1 session context; cross-society approvals fail closed.

For inter-module event reads, configure a distinct
`TARHUB_EVENT_API_TOKEN` environment variable (or `event_api_token` in the
gitignored `security.local.php`). `GET /api/v1/events/{request_id}` requires
that value in `X-TARHUB-Service-Token`. It returns request/status timestamps
and only includes event details after final approval. Use TLS and keep this
service token private.

Module 4 Activity Points / ticketing remains unintegrated because its API
contract is not present in this repository; no ticket revenue or points data
is produced by Module 2.

## Module 5: Budget, Sponsorship & Financial Claim Management

Module 5 manages society treasury accounts, semester budget allocations, corporate/alumni sponsorships, post-event expense claims, and two-stage financial reconciliation in the unified `TARHub/src/` codebase (PHP 8.4, MySQL 8.0, Doctrine ORM 3, BCMath decimal arithmetic via `App\Utils\MoneyMath`, and Docker Compose). *(The static HTML files in `module5-prototype/` are preserved solely as earlier UI mockups.)*

### Database Entities (`TARHub/src/Entity/Treasury/` — 10 Tables)

| Entity Class | Table Name | Purpose |
| --- | --- | --- |
| `SocietyAccount` | `society_accounts` | Society semester account (`academic_term`, `opening_balance`, `semester_pool_cap`) |
| `EventBudget` | `event_budgets` | Per-event budget ceiling (`ceiling_amount`, `status`: `active` / `released`) linked 1:1 to `Event` |
| `BudgetLineItem` | `budget_line_items` | Expense category splits under an `EventBudget` (unique per budget + category name) |
| `Sponsorship` | `sponsorships` | `cash` or `in_kind` sponsorships (`pledged_amount`, `received_amount`, `status`), masked + AES-GCM encrypted liaison email & bank account |
| `ExpenseClaim` | `expense_claims` | Post-event reimbursement claims (`claim_code`, `category_name`, `amount`, `status`, `category_overrun_warning`, optional masked + encrypted `payout_bank`) |
| `ClaimReceipt` | `claim_receipts` | Uploaded receipt metadata (`original_filename`, `stored_filename`, `mime_type`, `file_size_bytes`, `sha256_checksum`) |
| `ClaimStatusHistory` | `claim_status_history` | Immutable audit trail of every claim state transition (`from_status`, `to_status`, actor, remarks) |
| `TreasuryTransaction` | `treasury_transactions` | Immutable ledger inflows (`sponsorship_inflow`, `ticket_settlement`) and outflows (`claim_reimbursement`) on `bank` / `petty` accounts |
| `ReconciliationSignoff` | `reconciliation_signoffs` | Two-stage owner/admin reconciliation approval bound to a SHA-256 `snapshot_hash` |
| `ClearanceApiLog` | `clearance_api_logs` | Idempotency and decision audit log (`request_id`, balance snapshot, `decision_status`) for the Financial Clearance API |

### Core Functions & Routes (`TreasuryController` & `MemberClaimController`)

1. **Treasury Dashboard (`/manage/{societyId}/treasury?tab=overview`)**
   - Computed by `TreasuryLedgerService::getDashboardMetrics()` using `MoneyMath` (BCMath scale 2).
   - Displays live cash balance (`opening_balance + totalInflows - totalOutflows`, split into Bank and Petty balances), committed claim spend (`approved` + `reimbursed`), pending claims (`submitted` + `amendment_requested`), semester pool reserve, sponsorship pledged vs. verified cash received, receipt verification rate, monthly ledger inflows/outflows, live Module 4 society ticket earnings, and recent `TreasuryTransaction` rows.
2. **Event Budget Allocation (`/manage/{societyId}/treasury?tab=budgets`)**
   - Managed by `BudgetAllocationService` (`POST /manage/{societyId}/treasury/budgets`, `POST /manage/{societyId}/treasury/budgets/{budgetId}/line-items`, `POST /manage/{societyId}/treasury/budgets/{budgetId}/line-items/{itemId}/delete`, and Admin pool cap `POST /admin/accounts/{id}/pool`).
   - Uses `LockMode::PESSIMISTIC_WRITE` (`findForUpdate()`) to prevent active event ceilings from exceeding `society_accounts.semester_pool_cap`, rejects cancelled events and non-positive amounts, and blocks lowering a ceiling below committed claim spend or existing line-item allocations.
   - Deleting an expense category requires client confirmation (`data-portal-confirm`) and server-side validation: `BudgetAllocationService::deleteLineItem()` enforces society ownership (`HTTP 403`) and throws `WebException::conflict` (`HTTP 409`) if any `ExpenseClaim` (by `budgetLineItem` or case-insensitive `category_name`) or `claim_reimbursement` ledger transaction references the category, with `TreasuryController::deleteLineItem()` flashing the explanation back to `?tab=budgets` so historical financial records stay intact. Unused categories delete cleanly without altering the parent event ceiling.
   - Cancelled events release their uncommitted budget ceiling back into the society pool via `POST /api/v1/treasury/events/{eventId}/release-budget` (invoked automatically by Module 3 `ProposalService::cancelEvent()`).
3. **Sponsorship Management (`/manage/{societyId}/treasury?tab=sponsorships`)**
   - Managed by `SponsorshipClaimService` and `CreateSponsorshipRequestDTO` (`POST /manage/{societyId}/treasury/sponsorships`, `POST /manage/{societyId}/treasury/sponsorships/{id}/tranche`, `POST /manage/{societyId}/treasury/sponsorships/{id}/decrypt`).
   - Supports `cash` and `in_kind` sponsorships across statuses `pledged`, `partial`, `paid`, and `cancelled`. Pledged amounts do **not** increase treasury cash until tranches are logged.
   - `logSponsorshipTranche()` runs inside `wrapInTransaction()` under `LockMode::PESSIMISTIC_WRITE` on both `Sponsorship` and `SocietyAccount`, blocks `cancelled` sponsorships and tranches exceeding `pledged_amount`, updates status (`partial` or `paid`), and inserts one `sponsorship_inflow` (`bank`, `inflow`) `TreasuryTransaction`.
4. **Expense Claim Workflow (`/manage/{societyId}/treasury?tab=claims`, `/claims/my`, `/community/{societyId}?tab=claims`)**
   - Organizers review and manage claims in the society portal (`POST /manage/{societyId}/treasury/claims`, `.../claims/{id}/receipts`, `.../claims/{id}/transition`, `.../claims/{id}/decrypt-payout`), while society members submit, upload receipts to, and resubmit amended personal claims via `MemberClaimController` (`GET /claims/my`, `POST /claims/my`, `POST /claims/my/{id}/receipts`, `POST /claims/my/{id}/resubmit`) or inside `/community/{societyId}?tab=claims`.
   - `SponsorshipClaimService` + `ClaimWorkflowGuard` enforce active society membership (`assertActiveMember()`), cumulative non-rejected claims within the event budget ceiling (`sumNonRejectedForBudget()`), optional budget line-item overrun flags (`category_overrun_warning`), and disk cleanup (`unlinkStoredReceipt()`) if DB persistence fails.
   - Approving a claim commits budget ceiling capacity without deducting treasury cash; only transitioning to `reimbursed` checks locked cash balance (`computeLockedCashBalance()`) and writes one `claim_reimbursement` (`bank`, `outflow`) `TreasuryTransaction`. Every transition appends a `ClaimStatusHistory` entry and triggers a Module 2 notification (`POST /api/v1/notifications/dispatch`).
5. **Financial Reconciliation (`/manage/{societyId}/treasury?tab=reconciliation`)**
   - Renders consolidated and per-event (`?event_id=`) P&L summaries combining confirmed cash inflows (`sponsorship_inflow` and `ticket_settlement`), live Module 4 gross ticket revenue, reimbursed outflows, and approved-unpaid commitments.
   - Supports ticket cash settlement (`POST /manage/{societyId}/treasury/ticket-settlement`), which queries Module 4 `GET /api/v1/tickets/revenue/{eventId}` and caps settled deposits at remaining unsettled ticket revenue under pessimistic account locking.
   - Exports formula-neutralized CSV ledgers via `GET /manage/{societyId}/treasury/export` (optional `?event_id=` filter) using `DataMasker::safeCsvCell()` and explicit PHP 8.4 `fputcsv()` escape arguments.
   - Enforces **Two-Stage Snapshot-Bound Sign-Off** (`POST /manage/{societyId}/treasury/signoff`): Stage 1 (`owner`, verified via Module 1 API) records a SHA-256 `snapshot_hash` of all metrics; Stage 2 (`admin`) requires `account_role === 'admin'`, completed Stage 1 sign-off, and exact `hash_equals()` verification against the current snapshot hash.

### Claim State Pattern (`TARHub/src/Pattern/State/`)

- **Classes:** `ClaimStateInterface`, `AbstractClaimState`, `ClaimStateFactory`, `SubmittedState`, `AmendmentRequestedState`, `ApprovedState`, `RejectedState`, and `ReimbursedState`. `ExpenseClaim::setStatus()` throws `LogicException` if called directly instead of `ExpenseClaim::applyStateTransition()`.
- **Allowed Transitions:**
  - `submitted` → `amendment_requested`, `approved`, `rejected`
  - `amendment_requested` → `submitted` *(original claimant only)*, `rejected`
  - `approved` → `reimbursed`
  - `rejected` → *(terminal state)*
  - `reimbursed` → *(terminal state)*
- **Non-Self Review Rule:** `AbstractClaimState::transition()` rejects claim creators attempting to approve, reject, request amendments on, or reimburse their own claims (`HTTP 403`), while `ClaimWorkflowGuard::guardTransitionRules()` verifies organizer authority for review stages.

### Financial Security & Access Control

- **AES-256-GCM Encryption & AAD (`App\Security\AesGcmCipher`):** Sponsorship liaison email, sponsorship bank account, and optional claim payout bank account are encrypted using 12-byte CSPRNG IVs, 16-byte GCM tags, the `base64:`-prefixed 32-byte key in `TARHub/config/encryption.key`, and record-bound AAD (`sponsorship:{sponsorCode}` and `expense_claim:{claimCode}`).
- **Data Masking & Digits-Only Bank Account Validation (`App\Utils\DataMasker`):** Masked strings (`maskBankAccount()`, `maskEmail()`) are stored for default UI display. Both backend DTOs/services (`CreateSponsorshipRequestDTO`, `SubmitClaimRequestDTO`, `SponsorshipClaimService`, `ClaimWorkflowGuard`) and client forms (`data-digits-only` in `TARHub/public/static/js/portal.js` across `treasury_sponsorships.php`, `treasury_claims_panel.php`, `my_claims.php`, and `community_claims.php`) enforce ASCII digits only (`0-9`, max 60 digits) before encryption.
- **Role Permissions & Owner-Only Decryption:** `/manage/{societyId}/treasury*` write actions require active `owner` or `co_organizer` society membership (`SocietyService::assertOrganizer()`), while `admin` users hold read-only dashboard/export access plus pool-cap (`POST /admin/accounts/{id}/pool`) and Stage 2 reconciliation sign-off authority. Decrypting sponsorship or payout bank details requires **strict Society Owner** verification via Module 1 (`TreasuryLedgerService::verifyOwnerViaModule1()`); Co-Organizers receive `HTTP 403`.
- **Receipt Upload Security & Authorized Streaming (`App\Security\FileUploadGuard` & `GET /receipts/{id}`):** Uploads validate `UPLOAD_ERR_OK`, max 5 MB size, null-byte and `..` path traversal rejection, blocked executable/double extensions (`php`, `phtml`, `phar`, `exe`, `js`, `html`, `htm`, `svg`, `htaccess`), `finfo` MIME detection (`application/pdf`, `image/jpeg`, `image/png`), magic-byte signatures (`%PDF-`, JPEG `\xFF\xD8\xFF`, PNG `\x89PNG\r\n\x1A\n`), `getimagesize()` image checks, SHA-256 checksums, and random filenames saved outside webroot in `TARHub/storage/receipts/`. `TreasuryController::streamReceipt()` permits only the claimant, society organizer, or `admin`, setting `X-Content-Type-Options: nosniff`, `Cache-Control: private, no-store, max-age=0`, and `Content-Security-Policy: sandbox` for PDFs.

### Inter-Module IFA Web Services (`X-TARHUB-API-KEY`)

All `/api/v1/*` endpoints in `TARHub/src/Router/Router.php` validate the `X-TARHUB-API-KEY` header against `TARHub/config/security.php` (`internal_api_key` / `TARHUB_INTERNAL_API_KEY`) and enforce IFA tracking metadata (`requestID` or `timeStamp`), returning `IfaResponseDTO` (`status` `"S"`/`"F"`/`"E"`, `requestID`, `timeStamp`, `message`, `data`).

- **Exposed by Module 5 (`App\Controller\Api\TreasuryApiController`):**
  - **`POST /api/v1/financial-clearance`:** Consumed by **Module 3** (`App\Pattern\Chain\FinancialClearanceHandler`) before publishing events with `requested_amount > 0`. Accepts `requestID`/`timeStamp`, `request_id` (max 64 chars), `external_society_id`, optional `external_event_id`, and `requested_amount`. Evaluates `semester_pool_cap - sumReservedCeilings` under `LockMode::PESSIMISTIC_WRITE` with idempotency stored in `clearance_api_logs`. Returns `HTTP 200` with `status: "S"` and `decision_status: "approved"` when funds suffice, or `HTTP 200` with `status: "F"` and `decision_status: "insufficient_funds"` when uncommitted pool funds are insufficient (`ClearanceResultResponseDTO`). Invalid payloads return `HTTP 422`, missing society accounts `HTTP 404`, conflicting `request_id` payload reuse `HTTP 409`, missing IFA headers `HTTP 400`, and bad API keys `HTTP 401`.
  - **`GET /api/v1/clearance-logs`:** Returns the latest 50 `clearance_api_logs` audit records.
  - **`POST /api/v1/treasury/events/{eventId}/release-budget`:** Called by **Module 3** (`App\Service\Proposal\ProposalService::cancelEvent()`) to release uncommitted ceiling balance back to the society pool when a published event is cancelled.
- **Consumed by Module 5 (`App\Core\InternalApiClient`):**
  - **Module 4 Ticket Revenue APIs (`TicketingApiController`):**
    - `GET /api/v1/tickets/revenue/{eventId}` — returns `eventId`, `grossTicketRevenue`, `paidTicketsCount`, and `ticketAmounts` for per-event reconciliation and ticket-settlement limits.
    - `GET /api/v1/tickets/society-earnings/{societyId}` — returns `societyId`, `totalEarnings`, `paidTicketsCount`, and `ticketAmounts` (`SocietyEarningsResponseDTO`) for dashboard and consolidated P&L reporting.
    *(Module 5 consumes these dedicated Module 4 ticket revenue endpoints; it does not consume an Activity Points API.)*
  - **Module 1 Membership Verification (`UserApiController`):** `GET /api/v1/societies/{societyId}/membership-check?userId={uid}` for strict Society Owner checks before vault decryption and Stage 1 sign-off.
  - **Module 2 Notifications (`NotificationApiController`):** `POST /api/v1/notifications/dispatch` on claim state transitions.
  - **Module 3 Published Events (`EventApiController`):** `GET /api/v1/events/published` to populate society events on the treasury portal.

### Module 5 Setup, Seeded Actors & Testing (`TARHub-verify` / Docker)

- **Docker Environment (`docker-compose.yml` & `docker/entrypoint.sh`):** Start the unified stack with `docker compose up -d --build` (serves Apache/PHP 8.4 at `http://localhost:8000`, MySQL 8.0 on port `3307`, and phpMyAdmin at `http://localhost:8081`). On startup, `docker/entrypoint.sh` creates `TARHub/storage/receipts/`, generates a valid `base64:` 32-byte `TARHub/config/encryption.key`, syncs Doctrine tables via `php TARHub/bin/doctrine.php orm:schema-tool:update --force`, and seeds demo records via `php TARHub/scripts/seed.php` on an empty database.
- **Seeded Test Accounts for Module 5 (`TARHub/scripts/seed.php`, password: `password`):**
  - `owner@student.tarc.edu.my` (`user`, CS Society `owner` — full treasury management, vault decryption, Stage 1 sign-off)
  - `coorg@student.tarc.edu.my` (`user`, CS Society `co_organizer` — budgets, sponsorships, claim review/settlement; `HTTP 403` on vault decryption and owner sign-off)
  - `student@student.tarc.edu.my` (`user`, CS Society active `member` & Music Club `owner` — member claims at `/claims/my` and `/community/1?tab=claims`)
  - `admin@tarc.edu.my` (`admin` — semester pool cap updates and Stage 2 reconciliation sign-off)
- **Verification Commands:**
  ```bash
  docker exec tarhub-app php /var/www/html/TARHub/bin/doctrine.php orm:validate-schema
  docker exec tarhub-app php /var/www/html/TARHub/vendor/bin/phpunit --configuration /var/www/html/TARHub/phpunit.xml
  docker exec tarhub-app php /var/www/html/TARHub/vendor/bin/phpunit --configuration /var/www/html/TARHub/phpunit.xml /var/www/html/TARHub/tests/Module5RegressionTest.php
  ```