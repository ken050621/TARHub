# TARHub

TARHub is a web-based university society management system for TAR UMT. It is intended to improve coordination between student societies and university administration by bringing society activities, members, events, finance, sponsorships, and reports into one platform.

The project is being developed as a pure PHP application using MySQL. The application is organized using the Model-View-Controller (MVC) architecture, with an ORM planned for database access. A PHP framework such as Laravel is not required for this project.

## Repository contents

```text
TARHub/
├── TARHub/                  # Main PHP application
│   ├── app/                 # Application source code
│   │   ├── Controllers/     # Request and page controllers
│   │   ├── Entities/        # Domain entity objects (User, Society, Member, etc.)
│   │   ├── Integrations/    # Outbound REST API web service clients
│   │   ├── Mappers/         # Data Mapper ORM classes
│   │   ├── Models/          # Legacy/shared model classes
│   │   ├── Patterns/        # Behavioral & structural design patterns (State, Chain of Responsibility)
│   │   ├── Security/        # Session, RBAC, CSRF, and encryption guards
│   │   ├── Services/        # Reusable business logic
│   │   └── Views/           # PHP/HTML user-interface pages
│   ├── core/                # Router, autoloader, database, session, and MVC base classes
│   ├── config/              # Application and database configuration
│   ├── database/            # Database setup and sample data
│   │   ├── migrations/      # Scripts for creating or changing tables
│   │   └── seeders/         # Scripts for inserting initial/demo data
│   ├── public/              # Public entry point and browser-accessible assets
│   ├── routes/              # URL-to-controller route definitions
│   ├── storage/             # Logs, uploads, generated files, and temporary files
│   └── nbproject/           # NetBeans project configuration
├── module5-prototype/       # Frontend prototype for the society finance module
│   ├── assets/css/          # Prototype stylesheets
│   ├── assets/js/           # Prototype JavaScript
│   └── *.html               # Prototype pages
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
- Module 5 (Society Treasury & Financial Clearance): implemented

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