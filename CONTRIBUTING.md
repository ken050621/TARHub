# Contributing to TARHub

This document explains TARHub's folder structure, why code belongs in specific directories, and how to follow the architecture when adding new features or endpoints.

---

## 1. Why TARHub Uses This Folder Structure

1. **Security (Public vs. Private Boundary):** Only `TARHub/public/` is exposed as the web server's `DocumentRoot`. Sensitive files (`config/`, `src/`, `storage/`, `database/`) remain outside the public web root so users cannot directly access PHP source files, `encryption.key`, database credentials, or uploaded receipts.
2. **PSR-4 Autoloading:** In `TARHub/composer.json`, the `App\` namespace maps directly to `TARHub/src/`, and `Tests\` maps to `TARHub/tests/`. Class namespaces **must** match their folder paths (for example, `App\Service\Auth\AuthService` → `TARHub/src/Service/Auth/AuthService.php`), otherwise Composer's autoloader cannot locate them.
3. **Separation of Concerns:** Separating HTTP handling (Controllers), business rules (Services & Patterns), database persistence (Entities & Repositories), and presentation (Views) keeps each file focused, reusable, and testable with PHPUnit.
4. **Module Isolation:** Organizing domain code into module subfolders (`Auth`, `Discovery`, `Proposal`, `Ticketing`, `Treasury`) lets teammates work on Modules 1–5 concurrently with minimal merge conflicts.

---

## 2. Directory Overview

### Top-Level Folders (`TARHub/`)

| Folder | Purpose | Guidelines |
| --- | --- | --- |
| `public/` | **Web entry point (`DocumentRoot`)** | Contains `index.php`, `.htaccess`, and public browser assets (`public/static/styles`, `js`, `images`). Never place secrets or business logic here. |
| `config/` | **Application & environment config** | Contains `bootstrap.php`, `database.php`, `security.php`, and gitignored local overrides (`database.local.php`, `security.local.php`, `encryption.key`). Never commit credentials or tokens. |
| `src/` | **Backend PHP classes (`App\`)** | All application PHP classes organized by architectural layer (see below). |
| `views/` | **HTML/PHP templates** | Page templates grouped by module (`auth/`, `community/`, `discovery/`, `proposal/`, `society/`, `ticketing/`, `treasury/`, `admin/`), shared layouts (`layout/`), and reusable partials (`_component/`). Keep templates focused on presentation—no database queries or heavy business logic. |
| `database/` | **Schema & migrations** | SQL schema definitions and incremental migration scripts (`database/migrations/`). |
| `storage/` | **Runtime & private files** | User uploads (`uploads/`), private financial receipts (`receipts/`), and Doctrine-generated proxies (`proxies/`). |
| `tests/` | **Automated tests (`Tests\`)** | PHPUnit unit and integration test suites. |
| `bin/` & `scripts/` | **CLI & maintenance scripts** | Command-line tools (e.g., Doctrine CLI, seeders, setup scripts). |
| `vendor/` | **Third-party packages** | Managed by Composer (Doctrine ORM, PHPUnit, QR Code library). Never edit files inside `vendor/`. |

### Inside `TARHub/src/` (`App\` Namespace)

| Folder | Role | What Belongs Here |
| --- | --- | --- |
| `Controller/Web/` | Browser page controllers | Reads HTTP/form input, verifies session & CSRF tokens, calls a Service, and renders a template from `views/`. |
| `Controller/Api/` | Inter-module REST API controllers | Handles `/api/v1/*` JSON endpoints, relies on `X-TARHUB-API-KEY` + IFA validation, and returns JSON DTO responses. |
| `Service/` | Business logic (grouped by module) | Orchestrates rules, workflows, database transactions, and inter-module calls so both Web and API controllers reuse the same logic. |
| `Entity/` | Doctrine ORM models (grouped by module) | PHP classes mapped to MySQL tables/columns (one entity per table). Represents domain state, not ad-hoc SQL queries. |
| `Repository/` | Custom database queries | Encapsulates complex Doctrine DQL / QueryBuilder lookups so query logic stays out of Controllers and Services. |
| `DTO/` | Data Transfer Objects (`Request/`, `Response/`) | Strongly typed input/output structures (e.g., `IfaResponseDTO`) for consistent API contracts. |
| `Pattern/` | Design patterns (`Chain/`, `Factory/`, `Observer/`, `State/`, `Strategy/`) | Isolates behavioral and structural patterns (approval chains, society state machine, notification observers, etc.) so workflows stay clean and extensible. |
| `Security/` | Auth & security utilities | Session handling (`SessionManager`), CSRF protection, RBAC, encryption, and CSP headers (`CspHeaders`). |
| `Router/` | Request routing | Maps incoming URLs and HTTP methods to controller actions and enforces internal API key validation (`Router.php`). |
| `Core/` | Shared framework plumbing | View renderer (`View`), internal HTTP client (`InternalApiClient`), and base framework utilities. |
| `Exception/` | Custom exceptions | Domain and HTTP exceptions (e.g., `WebException`) for consistent error handling and status codes. |
| `Utils/` | Pure helper utilities | Stateless formatting, validation, and shared helper functions. |

---

## 3. Request Lifecycle

Every incoming request follows this flow:

```text
Browser / API Client
  → TARHub/public/index.php        (bootstraps config & registers controllers)
  → TARHub/src/Router/Router.php   (matches route & enforces API key / middleware)
  → TARHub/src/Controller/Web|Api  (validates request input)
  → TARHub/src/Service/<Module>    (executes business rules & Pattern/* workflows)
  → TARHub/src/Repository & Entity (persists/queries MySQL via Doctrine ORM)
  → TARHub/views/<module>/*.php    (HTML response) OR TARHub/src/DTO/Response (JSON)
```

---

## 4. Quick Checklist: Where to Put New Code

When implementing a new feature or fix, follow this order:

1. **Database change:** Add or update a Doctrine entity in `TARHub/src/Entity/<Module>/` and add a migration script in `TARHub/database/migrations/`.
2. **Custom query:** Add a repository method in `TARHub/src/Repository/`.
3. **Business logic or workflow:** Add/update a service in `TARHub/src/Service/<Module>/` (and place reusable behavioral/structural pattern classes in `TARHub/src/Pattern/`).
4. **Web page or form endpoint:**
   - Add an action method in `TARHub/src/Controller/Web/`.
   - Register the controller class in `TARHub/public/index.php` if you created a new controller file.
   - Add or update the template in `TARHub/views/<module>/` (using shared partials in `views/_component/` and layouts in `views/layout/`).
5. **REST API endpoint:**
   - Add an action method in `TARHub/src/Controller/Api/`.
   - Define request/response payloads in `TARHub/src/DTO/`.
   - Add a smoke test request to `TARHub/test.http` (including `X-TARHUB-API-KEY`, `requestID`, and `timeStamp`).
6. **Tests:** Add PHPUnit tests under `TARHub/tests/` matching the `Tests\` PSR-4 namespace.

## 5. Git Commits

## 5A. Promo Code Rules

Promo-code changes must keep pricing authoritative on the server. The checkout request carries only the entered code; `TicketingService` validates the event scope, expiry, percentage, per-user limit, and available usage before `TicketPricingResolver` calculates the amount. Paid checkouts reserve a usage slot under a Doctrine pessimistic row lock, consume it only after Stripe confirms payment, and release it when checkout expires, is cancelled, or cannot be created. Free completed registrations consume the reservation in the same transaction.

Organizer promo-code management belongs in `PromoCodeController`, `PromoCodeService`, `PromoCodeRepository`, and the ticketing management view. Add schema changes as a new migration under `TARHub/database/migrations/`; do not edit an applied migration.

After verifying a change, commit it with a message in the form `type(scope): describe the change`. Use a scope when it helps identify the module. Keep unrelated changes in separate commits.

| Type | Use |
| --- | --- |
| `build` | Build system or external dependency changes |
| `ci` | CI configuration and scripts |
| `docs` | Documentation-only changes |
| `feat` | New features |
| `fix` | Bug fixes |
| `perf` | Performance improvements |
| `refactor` | Code restructuring that preserves behavior |
| `style` | Formatting changes that preserve behavior |
| `test` | New or corrected tests |
| `chore` | Routine maintenance |
| `revert` | Revert a previous change |
