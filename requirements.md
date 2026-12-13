# TARHub — System Requirements, 5-Module Architecture & File Mapping Specification

**Course:** BMIT3173 Integrative Programming (Assignment 202609)  
**Target Organization:** Tunku Abdul Rahman University of Management and Technology (TAR UMT)  
**Architecture Baseline:** Pure PHP 8.4 (No Framework), MySQL, Strict 7-Layer MVC + **Doctrine ORM 3** (`Controller → DTO → Service → Pattern → Repository → Entity → View`), RESTful JSON Web Services (IFA Compliant), Zero-Refresh AJAX Navigation (`ajax.js`), Impeccable Design System (Unified TARHub Rose `#F64060` · Charcoal `#111318` · Campus Indigo `#335C9E`, Meetup.com-Inspired UX)  
**Code Guardrails:** Every source file ≤ 400 lines · Control-flow nesting ≤ 4 levels · Author header comments on every file  

---

## 1. System Overview & Simplified 2-Account Role Model

**TARHub** is a Meetup.com-inspired campus platform for TAR UMT students, student-led societies, and University Administrators. To keep permissions simple and unambiguous, the database has **only two account types: `User` and `Admin`** (plus unauthenticated `Guest` browsing).

When a `User` creates a society via the **5-Step Society Creation Wizard** (`/societies/create`) and `Admin` approves the submitted proposal, that user **remains a normal `User`** and automatically unlocks the **"Manage Society" portal** (`/manage/{societyId}`) for that specific society. One user may create and manage multiple societies. The Society Owner may also appoint **Co-Organizers** from approved society members to help run events and treasury operations.

### 1.1 Access & Experience Matrix

| Visitor / Account Type | Home Page & Navigation | Core Capabilities & Access Boundaries |
| :--- | :--- | :--- |
| **Guest (No Login)** | **Guest Landing Page** (`GET /`) — Hero banner with editorial illustration, *Events near TAR UMT*, *Upcoming Online Events*, *Join TARHub* CTA, *Explore Top Categories* (20 Meetup-style categories with custom icons), *How TARHub Works*. Minimalist **Auth Header** on `/login` & `/register`. | • Freely browses **Events** (`/events`), **Event Details** (`/events/{id}`), **Societies** (`/societies`), and **Society Details** (`/societies/{id}` — including public upcoming events and a roster limited to display names and society roles).<br>• Uses dual-segment **Keyword + Location** Search Bar (defaults to `All Locations`, worldwide Geoapify autocomplete at `/locations/suggest` with Malaysian results prioritized, strict `AND` matching).<br>• Clicking **Join Society**, **Attend / RSVP**, **Buy Ticket**, or protected routes redirects to `/login?redirect=<target_url>`. |
| **`User` (Logged-In)** | **Logged-In Home Dashboard** (`GET /home`) — Left sidebar (`Profile`, `Going / Saved / Past`, **`Society Communities`** clickable list of joined societies + `Pending Approval`), Top nav (TARHub SVG logo, dual-segment Search Bar, `Start a Society`, `Proposals` badge when drafts/pending exist, `Manage Society` when Owner/Co-Organizer, `Notifications` bell, hover-activated Avatar dropdown with `My Society Communities`, `Profile & Interests`, `My Tickets`, `My Claims` — *no standalone Chat icon*), Main feed (consolidated proposal status banner, `For You`, `From Your Societies`). | • **Society Community Hub (`/community/{societyId}`, `/community` index):** Entered from the `/home` left sidebar or Avatar dropdown for any approved joined society (strict BOLA `403` guard). Provides 4 unified spaces: **Group Chat** (5s AJAX polling), **Society Events** (`Public` & `Members Only`), **Members Directory** (with live search), and **Expense Claims** (submit with Image/PDF receipt + track 4-stage approval status).<br>• **Personal Profile Hub (`/profile`):** 4-tab account workspace for editing details, picking interactive interest tags, viewing joined societies & verified participation, and changing password (`Argon2id`).<br>• **Create & Track Societies:** 5-step wizard (`/societies/create`) and Proposal Tracker (`/societies/proposals` — Edit Draft, Submit for Review, Unsubmit back to Draft, Delete Draft, Edit and Resubmit Rejected Proposal).<br>• **Manage Society Portal (`/manage/{societyId}` — unlocked per approved society):** Persistent left sidebar with Society & Events (`Manage Society`, `Manage Events`, `+ Create Event` modal, `Society Community`) and 5-tab **Treasury & Earnings** suite (`Overview`, `Event Budget Allocation`, `Sponsorship Management`, `Expense Claims & Review`, `Financial Reconciliation & Reports`). |
| **`Admin` (TAR UMT DSA / System Admin)** | **Admin Console** (`/admin`) alongside standard platform views. | • Manage all **`User` accounts** (view, suspend/reactivate).<br>• Review **submitted Society Registration Requests** only (**Draft Privacy Guard:** private `draft` societies are strictly hidden from Admin; Admin can approve, request revision, or reject `pending_approval` proposals with an optional rejection comment).<br>• Set **Society Semester Budget Pool Caps**, manage **Global Categories** & **Campus Venue Registry**, and perform **Stage 2 Admin Financial Reconciliation Sign-Off**. |

### 1.2 Meetup.com Page-to-TARHub Route Mapping

| Reference / Workspace | TARHub Route & Page Name | Access Level |
| :--- | :--- | :--- |
| Guest Landing | `GET /` — **TARHub Guest Landing Page** *(auto-redirects logged-in users to `/home`)* | Guest Only |
| Logged-In Dashboard | `GET /home` — **Personal Feed & Society Communities Sidebar** | Logged-In User |
| Events Search | `GET /events` — **Events Directory** (strict `AND` keyword + location, category, date, mode, access) | Public |
| Societies Search | `GET /societies` — **Societies Directory** | Public |
| Event Details | `GET /events/{id}` — **Event Details** (info, Q&A, verified reviews, sticky RSVP/ticket bar) | Public events are guest-accessible (actions → `/login`). Members-only events require authorized access on both listings and direct URLs. |
| Society Public Page | `GET /societies/{id}` — **Society Details** (about, events, member roster, Join button) | Public (join → `/login`) |
| Society Community Hub | `GET /community/{societyId}` — **Private Member Community** (`chat`, `events`, `members`, `claims`) | Approved Members / Organizers (`403` otherwise) |
| Society Creation Wizard | `GET /societies/create` & `GET /societies/proposals` — **5-Step Wizard & Proposal Tracker** | Logged-In User |
| Manage Society Portal | `GET /manage/{societyId}`, `/manage/{societyId}/events`, `/manage/{societyId}/treasury?tab=*` | Society Owner & Co-Organizers (`403` otherwise) |
| Admin Console | `GET /admin` — **Governance, Users, Submitted Proposals, Venues, Categories, Pool Caps** | Admin Only |

---

## 2. Module & Feature Priority Matrix

| Module owner | Assigned application pages |
| --- | --- |
| 1 · Sin Yung | Login, Register, Profile & Interests, Admin Console |
| 2 · Tai Seng | Guest Home, My Home Feed, Event Search, Event Details, Society Community, Notifications |
| 3 · Yen Hong | Society Directory, Society Details, Create/Edit Society, My Society Proposals, Manage Society, Manage Events |
| 4 · Jun Hong | My Tickets & QR Passes, Scanner Hub, Event Scanner, Manage Promo Codes |
| 5 · Kai Sheng | Society Treasury Dashboard, My Expense Claims |

These 22 pages include shared workflows. Module 1 owns the admin review controls, Module 3 owns proposal decisions and resubmission, and Module 2 delivers notifications. Module 4 handles registration and payment from Event Details. Module 5 handles claims reached through Society Community.

Implementation follows a dependency-first priority order (**P0 → P1 → P2**). Begin with Module 1 in the existing v2 codebase and preserve existing databases. No v1 data migration is required. Verify Module 5 clearance, budget allocation, and budget release alongside Module 3. Deliver the full treasury suite in P2.

| Priority | Module | MoSCoW | Rationale & Dependency Order |
| :---: | :--- | :---: | :--- |
| **P0 (1st)** | **Module 1: Accounts, Authentication and Administration (Sin Yung)** | Must Have | Provides authentication, account access, and the Admin Console used to review submitted society proposals. |
| **P1 (2nd)** | **Module 3: Society Proposal, Society and Event Management (Yen Hong)** | Must Have | Owns the society directory, proposal wizard and tracker, society profiles, membership and organizer portal. Produces published events (`Public` vs `Members Only`) under Admin-approved societies with Campus Venue clash detection and automatic Module 5 budget clearance/allocation. |
| **P1 (3rd)** | **Module 2: Discovery, Community and Notifications (Tai Seng)** | Must Have | Delivers Guest Home (`/`), Logged-In Home (`/home`), dual-segment Search, 20-category Discover, Society Community Hub (`/community/{id}` with Group Chat, Events, Members), and Notification Observer hub. |
| **P1 (4th)** | **Module 4: Ticketing and Attendance (Jun Hong)** | Must Have | Powers event attendance, Members-Only gating, Paid Ticket checkout (generating live Society Earnings), Waitlist automation, and HMAC-SHA256 QR door check-in. |
| **P2 (5th)** | **Module 5: Treasury and Claims (Kai Sheng)** | Must Have | Consumes Module 3 published events and Module 4 live Society Earnings to power the 5-tab Treasury Suite and Society Community member Expense Claims workflow. |

---

## 3. Planned Society Portal Financial Workflow (Module 5)

```mermaid
flowchart TD
    A["1. Admin Approves Society & Configures SocietyAccount Pool Cap"] --> B["2. Owner/Co-Org Publishes Event via Create Event Modal (M3 calls M5 POST /financial-clearance)"]
    B --> C["3. Auto-Allocates EventBudget Row under InnoDB Row Lock"]
    B --> D["4. Students Buy Tickets in M4 -> Live Society Earnings API"]
    C --> E["5. Treasury Overview: Live BCMath Balance + Live M4 Earnings + Cash/In-Kind Sponsorships"]
    C --> F["6. Member Enters /community/{id}?tab=claims -> Submits Claim (Event, Category, Amount, Encrypted Bank, Image/PDF Receipt)"]
    F --> G{"State Pattern Review in /manage/{id}/treasury?tab=claims (Non-Self)"}
    G -- "Amendment Requested" --> F
    G -- "Rejected" --> H["Closed (Terminal State)"]
    G -- "Approved -> Reimbursed" --> I["Auto-Records Settled Outflow in treasury_transactions + ClaimStatusHistory"]
    D --> J["7. Organizer Records Explicit ticket_settlement Bank Deposit"]
    I --> K["8. Financial Reconciliation: Consolidated or Single-Event P&L + CSV Export + Print/PDF"]
    J --> K
    K --> L["9. 2-Stage Sign-Off: 1. Society Owner (Owner Only) -> 2. Admin"]
```

### Workflow Rules
1. **Idempotent Financial Clearance & Auto-Budget Allocation:** Admin configures each approved society's term `SocietyAccount` (`semester_pool_cap` & `opening_balance`). Before publication, Module 3 calls Module 5's `POST /api/v1/financial-clearance` to check the uncommitted semester pool (idempotent per request ID via `ClearanceApiLog`). For `requested_budget > 0`, publication and the `EventBudget` allocation commit together after rechecking the cap under InnoDB row locks. A failed publication leaves the event in draft. Cancellation releases only the uncommitted amount. Approved and reimbursed claims still count against the semester cap.
2. **Event Budget & Line-Item Invariants:** Society Owners/Co-Organizers manage ceilings and category splits (`Category Split / Edit` modal) under InnoDB row locking, enforcing 4 invariants:
   - Total active event ceilings ≤ `SocietyAccount.semesterPoolCap`.
   - Reduced ceiling ≥ committed spend (approved + reimbursed claims).
   - Sum of `BudgetLineItem` allocations ≤ parent `EventBudget` ceiling.
   - Category names unique per event.
3. **Cash vs. Accrual Separation (Society Earnings):** `TreasuryTransaction` is an append-only settled-cash ledger (`opening_balance + settled_inflows − settled_outflows`, computed via BCMath with no mutable balance column). Live Gross Ticket Earnings from Module 4 appear on the Treasury Overview & Reconciliation Matrix; once funds clear into the society bank account, organizers record an explicit `ticket_settlement` cash inflow.
4. **Member-Friendly Claim Submission & Non-Self Review:** Inside `/community/{id}?tab=claims`, members pick an **Event** (clean event title, no internal ceiling jargon), category, amount, description, payout bank account (AES-256-GCM encrypted), and supporting Image/PDF receipt (`storage/receipts/`, streamed via authorized `GET /receipts/{id}`). In `/manage/{id}/treasury?tab=claims`, organizers inspect live Before/After Event Budget Impact, preview zoomed receipts inline, and transition claims via the **State Pattern** (`submitted` → `amendment_requested` / `approved` / `rejected` → `reimbursed`) with **non-self approval** and immutable `ClaimStatusHistory`.
5. **Co-Organizer Visibility vs. Owner-Only Vault & Sign-Off:** Co-Organizers can view all 5 Treasury tabs and manage budgets, sponsorships, and claim reviews, while **Owner-Only** sensitive actions (`Decrypt Banking Details`, `Decrypt Payout Bank`, and `Stage 1 Society Owner Sign-Off`) display a locked `Owner Only` badge and enforce `403 Forbidden` server-side. Decrypted plaintext is fetched via in-memory AJAX `POST` and automatically cleared when the modal closes.
6. **Financial Reconciliation & Audit:** Supports both consolidated semester and single-event (`?event_id=`) P&L reconciliation (separating settled cash outflows from approved-unpaid claims), formula-injection-safe CSV export, Print/Save PDF, and sequential **2-Stage Sign-Off** (`1. Society Owner` → `2. Admin`). Both sign-offs apply to the same report snapshot. If underlying report figures change, the new snapshot requires fresh sign-off from both parties in order.

---

## 4. Detailed 5-Module Specification (Rubric-Aligned)

> **Mandatory Across All 5 Modules (Per BMIT3173 Assignment Rubrics & Report Template):**
> - **MVC + Doctrine ORM 3:** All entity relationships use **ORM Object References** (`#[ORM\ManyToOne]`, `#[ORM\OneToMany]`, `#[ORM\OneToOne]`), never raw integer foreign keys.
> - **Baseline Input Validation:** Enforced across all modules via Request DTOs (not counted toward each module's 2 unique security practices).
> - **Unique Design Patterns:** Each team member must demonstrate at least one pattern unique among team members (MVC and Singleton excluded). Additional patterns may be used where they fit the module.
> - **Unique Security Practices:** Document at least two distinct threat-mitigation pairs per team member. The mitigations claimed for assessment must be unique among team members. Additional practices may be implemented.

---

### Module 1: Accounts, Authentication and Administration (Sin Yung)

- **Implemented Functions:**
  - **FR-M1-01 (Guest Gate & Split-Screen Auth):** Register with Name, unique TAR UMT email (`@student.tarc.edu.my` / `@tarc.edu.my` with live AJAX `GET /auth/check-email` check), Password, and Confirm Password; Login with safe local redirect preservation (`?redirect=...` sanitized via `LocalRedirect`); Logout. Uses minimalist Auth Header.
  - **FR-M1-02 (4-Tab Profile Hub & Password Management):** Manage personal details & bio (`/profile`, live 280-char counter + instant session name sync), choose up to 15 topics via an interactive **Interest Tag Picker**, view joined societies & roles, inspect verified QR event attendance history (via Module 4 API), and change password securely (`POST /profile/password` with `Argon2id` verification and session ID rotation).
  - **FR-M1-05 (Admin Governance Console):** Admin (`/admin`) uses a unified sidebar and 5 interactive KPI cards (`Pending Proposals`, `Registered Users`, `Treasury Accounts`, `Campus Venues`, `Global Categories`) to suspend/reactivate student accounts (with live user search), approve/request revision/reject submitted society proposals with optional remarks, configure society semester budget pool caps, manage campus venues, and manage global categories including **custom PNG/JPG/WEBP icon uploads** (`POST /admin/categories/{id}/icon`) and **safe category deletion** (`POST /admin/categories/{id}/delete`, guarded against categories referenced by events). Suspended accounts lose access on their next request. A revision request sets `revision_requested` and notifies the proposer, who can edit and resubmit. Deactivated venues stay on historical records and cannot be used to publish new on-campus events.
- **ORM Entity Classes (Object References):** `User`. The Admin Console submits review decisions to the Module 3 society workflow.
- **Unique Design Pattern — Factory Method:** `AccountContextFactory` instantiates `GuestContext`, `MemberContext`, `SocietyOwnerContext`, or `AdminContext` to dynamically provide role-scoped navigation capabilities.
- **Software Security (2 Unique Mitigations):**
  1. *Credential Stuffing / Brute-Force Attacks* → `Argon2id` password hashing (`Argon2Hasher`) paired with sliding-window login attempt rate limiting (`LoginRateLimiter`).
  2. *Privilege Escalation / Session Hijacking* → RBAC route/portal middleware + strict `session_regenerate_id(true)` on login/privilege change + `HttpOnly`/`SameSite=Lax` cookies (`SessionManager`).
- **Web Services (IFA):**
  - **Exposes:** `GET /api/v1/users/{userId}/context`.
  - **Consumes:** Module 4 (`GET /api/v1/users/{userId}/event-history`), Module 2 (`POST /api/v1/notifications/dispatch`).

---

### Module 2: Discovery, Community and Notifications (Tai Seng)

- **Implemented Functions:**
  - **FR-M2-01 (Split Guest & Logged-In Home Pages):** Guest Home (`/`) with editorial hero, *Events near TAR UMT*, *Online Events*, 20 *Explore Top Categories* cards with custom icons, and *How TARHub Works*. Logged-In Home (`/home`) with left sidebar (`Going / Saved / Past` + **`Society Communities`** clickable list of joined societies + `Pending Approval`), consolidated proposal banner, `For You`, and `From Your Societies`.
  - **FR-M2-02 (Dual-Segment Search & Directories):** Module 2 supplies search and location controls to its public `/events` directory and the Module 3 `/societies` directory, including dual-segment **Keyword + Location** search (strict `AND` filtering, `All Locations` default, worldwide Geoapify autocomplete via `GET /locations/suggest` with Malaysian results prioritized), category pills, date range, mode (`on-campus` / `online`), and access filters. Both directories use the header search and a category rail. Both rails use the same ordered topics and icons. The first item shows All events with the events icon or All societies with the people icon. Society shortcuts are outside the category rail. The directory uses the header Start a Society action and has no duplicate creation button, keyword field or location form. Day, event type and access dropdowns appear only on Events and indicate active selections. Suggestions are independent of event locations. Offer TAR UMT campuses and Online as quick picks, use the Geoapify free tier within its usage limits with attribution, and accept manual location text when autocomplete is unavailable. A place with no matching events shows an empty result.
  - **FR-M2-03 (Direct 1-Click Bookmarks & Personal Calendar):** Logged-in users bookmark/save both **events** (`POST /events/{id}/bookmark`) and **societies** (`POST /societies/{id}/bookmark`) directly from cards via 1-click JSON AJAX toggles, and track `Going`, `Saved` (both saved events and saved societies), and `Past` items on `/home`.
  - **FR-M2-04 (Society Community Hub & Live Group Chat):** Entered directly from `/home` left sidebar (`GET /community/{societyId}`; legacy `/chat` routes redirect seamlessly). Strictly restricted to **approved members, Society Owners, Co-Organizers, or Admin** (`403 Forbidden` for non-members/pending). Includes:
    - **Group Chat** (`?tab=chat`): Protected room with 5-second AJAX live polling and instant message posting (`POST /community/{id}/chat`).
    - **Society Events** (`?tab=events`): All published `Public` & `Members Only` events hosted by the society with `View & RSVP →`.
    - **Members Directory** (`?tab=members`): Approved members list with role pills (`Society Owner`, `Co-Organizer`, `Member`) and live client-side search.
    - **Expense Claims** (`?tab=claims`): Integrates Module 5's member-only claim submission modal and 2-pane status tracker.
  - **FR-M2-05 (Meetup-Style Event Details, Threaded Q&A, Verified Reviews & Notifications):** Event Details (`/events/{id}`) presents a 2-column Meetup-inspired layout with host society mini-card, confirmed **Attendees** grid, **Threaded Event Q&A** with inline replies (`EventComment.parent`, auto-locked at `end_time + 24h`), QR-verified post-event star ratings & reviews (verified via Module 4 API), **You may also like** related events, right sticky info/community/organizer-scanner rail, and an elevated **Floating Sticky Bottom Action Bar** (with inline promo code input, 1-click save, and Attend/QR Pass CTA). The header notification bell provides a **hover-activated dropdown** (`GET /notifications/recent`, `POST /notifications/read-all`) plus a redesigned `/notifications` inbox with `All`/`New` filters. My Society Proposals is always accessible in the user dropdown.
- **ORM Entity Classes (Object References):** `Category`, `Bookmark` (`user: User`, `event: Event`), `SocietyBookmark` (`user: User`, `society: Society`), `SocietyReview` (`society: Society`, `reviewer: User`), `SocietyPhoto` (`society: Society`, `uploadedBy: User`), `ChatMessage` (`society: Society`, `sender: User`), `EventComment` (`event: Event`, `author: User`, `parent: ?EventComment`), `EventReview` (`event: Event`, `reviewer: User`), `EventPhoto` (`event: Event`, `uploader: User`), `Notification` (`recipient: User`).
- **Unique Design Pattern — Observer:** `NotificationDispatcher` (Subject) notifies attached `InAppNotificationObserver` and `EmailOutboxObserver` whenever `POST /api/v1/notifications/dispatch` is invoked.
- **Software Security (2 Unique Mitigations):**
  1. *Stored & Reflected Cross-Site Scripting (XSS) in Group Chat, Q&A & Reviews* → Strict context-aware output encoding (`htmlspecialchars` UTF-8) + Content Security Policy (`CspHeaders`).
  2. *Unauthorized Community/Chat Eavesdropping & Cross-Group Injection (BOLA)* → Strict server-side active membership authorization guard on every `/community/{id}` and `/chat/{id}` read, poll, and post (`403 Forbidden` for non-members and pending applicants).
- **Web Services (IFA):**
  - **Exposes:** `POST /api/v1/notifications/dispatch` (`USERS | EVENT_ATTENDEES | SOCIETY_MEMBERS`).
  - **Consumes:** Module 1 (`GET /api/v1/users/{userId}/context`), Module 3 (`GET /api/v1/events/published`), Module 4 (`GET /api/v1/attendance/verify`, `GET /api/v1/events/{eventId}/attendees`).

---

### Module 3: Society Proposal, Society and Event Management (Yen Hong)

- **Implemented Functions:**
  - **FR-M3-10 (5-Step Society Creation Wizard & Proposal Tracker):** Any logged-in `User` creates or edits draft societies via `/societies/create` and `/societies/{id}/edit` using an animated clickable **Line-Bar Stepper** (`Name`, `Category`, `Campus`, `About`, `Review`), unified category picker with icons, and sticky **Live Discover Preview** card, and tracks proposals in `/societies/proposals` (status filter pills with inline counts, live search, Edit Draft, Submit for Review, Unsubmit back to Draft, Delete Draft). **Admin Draft Privacy Guard:** Admin only views/controls submitted (`pending_approval`) or reviewed proposals. Drafts remain private to the creator. Creators can edit and resubmit rejected proposals for review. On rejection, the proposer receives an in-app notification containing the admin comment when one was supplied.
  - **FR-M3-11 (Manage Society Portal — Roster, Live Profile Editor & Photo Album):** Users apply to join approved societies (`pending`); Owners/Co-Organizers manage approved societies in `/manage/{societyId}` through 4 dedicated tabs: **Member Roster** (approvals, committee roles, Co-Organizer delegation), **Edit Society Details** (`POST /manage/{societyId}/profile` live editor with real-time Discover preview), **Photo Album** (`POST /manage/{societyId}/photos` & `delete` supporting multi-image batch upload up to 12 photos, accumulative `Ctrl+V` paste queue, Drag & Drop, and Lightbox preview), and **Capacity & Roles**.
  - **FR-M3-01 (Society-Scoped Event Studio & Create Event Modal):** Owners and Co-Organizers of an Admin-approved society manage events in `/manage/{societyId}/events` (event row cards with cover thumbnails, status filter pills, and live search) and create or edit drafts via the structured 3-section **`+ Create Event` modal** in the Manage Society Portal left sidebar.
  - **FR-M3-02 (Audience Access Policy & Pricing):** Configure each event as `Public (All TAR UMT Students)` or `Members Only (Approved Society Members Only)`, `On-Campus` or `Online`, and `Free` or `Paid`. Online events can publish without a campus venue.
  - **FR-M3-03 (Campus Venue Registry & Clash Detection):** Admin maintains the TAR UMT Campus Venue Registry. An on-campus event needs an active venue with sufficient capacity. `VenueClashHandler` rechecks overlaps under a venue row lock before publication. Online events do not reserve a venue slot.
  - **FR-M3-04 (Financial Clearance, Auto-Budget & Cancellation Release):** Publishing validates uncommitted funds via Module 5's idempotent `POST /api/v1/financial-clearance` and commits the `EventBudget` with the publication. Cancelling a published event records the cancellation, notifies attendees (Module 2), and releases the uncommitted budget (`POST /api/v1/treasury/events/{eventId}/release-budget`) in one transaction. Repeating a successful publish or cancel leaves the original result intact.
  - **Society profile (`/societies/{id}`):** Provides **About**, **Events**, **Members**, **Photos** (album gallery with Lightbox), and **Ratings** navigation plus direct **Save Society** and **Copy Link**. The **About** tab displays a complete overview (`About Us` → `Upcoming Events` → `Past Events` → `Ratings & Reviews` → `Photos` + sticky `Organizers` and `Members` avatar grid) with `See all →` links to each dedicated tab. **Ratings** combines direct `SocietyReview` ratings/comments (`POST /societies/{id}/reviews`, create/update/delete via interactive 5-star picker) with verified `EventReview` entries, showing a 5→1 breakdown and star/sort filters.
  - **Universal Drop & Paste Photo Uploads:** All cover photos, category icons, album photos, and receipts support **Drag & Drop**, **Clipboard Paste (`Ctrl+V` / `Cmd+V`)**, and Click to Browse (`cover-photo.js`). JPEG/PNG covers up to 2 MB and 12 megapixels show a live preview before saving. Without a new upload, preserve the existing cover or display a category default on cards and detail pages.
  - **FR-M3-05 (Event Audit Trail):** Every draft creation, publication (with clearance status), and cancellation writes an immutable `EventAuditLog`.
- **ORM Entity Classes (Object References):** `Society`, `SocietyMembership`, `SocietyApprovalLog`, `Event` (`society: Society`, `venue: Venue`, `category: Category`, `createdBy: User`), `Venue`, `EventAuditLog` (`event: Event`, `actor: User`).
- **Unique Design Pattern — Chain of Responsibility:** Routes every publish request sequentially through `SocietyOwnershipHandler` → `VenueClashHandler` → `FinancialClearanceHandler` → `EventPublishHandler`.
- **Software Security (2 Unique Mitigations):**
  1. *Cross-Site Request Forgery (CSRF)* → Synchronizer anti-CSRF tokens (`CsrfGuard`) verified on all state-changing Society Portal and Admin `POST` forms.
  2. *Insecure Direct Object Reference (IDOR)* → Server-side society ownership verification (`SocietyOwnershipHandler` / `SocietyService::assertOrganizer`) preventing cross-society event tampering.
- **Web Services (IFA):**
  - **Exposes:** `GET /api/v1/societies/{societyId}/membership-check`, `GET /api/v1/events/published`, `GET /api/v1/events/{eventId}/policy`.
  - **Consumes:** Module 2 (`POST /api/v1/notifications/dispatch`), Module 5 (`POST /api/v1/financial-clearance`, `POST /api/v1/treasury/events/{eventId}/release-budget`).

---

### Module 4: Ticketing and Attendance (Jun Hong)

- **Implemented Functions:**
  - **FR-M4-01 (Members-Only & Login Gate Enforcement):** Guests clicking Attend/Buy redirect to `/login`; for `members_only` events, the server verifies active membership via Module 3 (`membership-check`) before permitting registration.
  - **FR-M4-02 (Free RSVP & Auto-Waitlist):** One-click RSVP for free events; full events place students on the waitlist. Cancelling a confirmed free RSVP auto-promotes the next waitlisted student, issues their QR ticket, and dispatches a Module 2 notification.
  - **FR-M4-03 (Paid Ticketing, Promos & Earnings):** Supports Standard, Early Bird, and Promo Code pricing (`TicketPricingResolver`). For the demo, use Stripe Checkout and Connect in test mode. Resolve the destination from the event's society using the Stripe connected account ID linked by its owner. After the server verifies Stripe's payment confirmation and matches the paid session, amount, and currency to the order, record the payment and issue the ticket once, even if Stripe sends the notification again. Display the result as **Paid (test)** and exclude test payments from live earnings and treasury totals. For live sales, support static DuitNow QR with manual verification against the receiving account only when the society's provider confirms zero fees. Expose verified live event and society gross ticket earnings to Module 5.
  - **FR-M4-04 (Digital Ticket Wallet & Portal-Scoped QR Door Scanner):** Generates tamper-resistant `HMAC-SHA256` signed QR tickets in a redesigned **Digital Ticket Wallet** (`/tickets` — interactive status KPIs, filter tabs, live search, boarding-pass stub cards, and Boarding-Pass QR Modal) and provides a society-scoped **QR Door Scanner** directly inside the Manage Society Portal (`/manage/{societyId}/scanner`), plus a multi-society hub (`/scanner`) and per-event live camera desk (`/events/{id}/scanner`) with atomic check-in and CSV export.
- **ORM Entity Classes (Object References):** `Registration` (`event: Event`, `user: User`), `Ticket` (`registration: Registration`), `PromoCode` (`event: Event`), `AttendanceLog` (`ticket: Ticket`, `scanner: User`).
- **Unique Design Pattern — Strategy:** Dynamically selects ticket pricing algorithms (`StandardPricingStrategy`, `EarlyBirdPricingStrategy`, `PromoCodePricingStrategy`) via `TicketPricingResolver`.
- **Software Security (2 Unique Mitigations):**
  1. *Ticket Forgery & Replay Attacks* → `HMAC-SHA256` cryptographically signed QR payloads (`QrHmacSigner`) paired with atomic one-time check-in locking (`PESSIMISTIC_WRITE`).
  2. *Client-Side Price & Promo Tampering* → Authoritative server-side recalculation of ticket totals and promo eligibility inside checkout, ignoring client-supplied prices.
- **Web Services (IFA):**
  - **Exposes:** `GET /api/v1/tickets/revenue/{eventId}`, `GET /api/v1/tickets/society-earnings/{societyId}`, `GET /api/v1/attendance/verify?userId={uid}&eventId={eid}`, `GET /api/v1/users/{userId}/event-history`, `GET /api/v1/events/{eventId}/attendees`.
  - **Consumes:** Module 3 (`GET /api/v1/societies/{societyId}/membership-check`), Module 2 (`POST /api/v1/notifications/dispatch`), Module 3 (`GET /api/v1/events/{eventId}/policy`).

---

### Module 5: Treasury and Claims (Kai Sheng)

- **Implemented Functions:**
  - **FR-M5-01 (Treasury Overview & Society Earnings):** 4 KPI cards (Live BCMath Balance, Allocated Event Budgets, Cash Sponsorships, Pending Expense Claims), Monthly Inflows vs. Cash Outflows bar chart, Pool Health utilization donut, Event Budget Snapshots, and explicit `ticket_settlement` bank deposit recording.
  - **FR-M5-02 (Event Budget Allocation & Category Splits):** Budget cards grid, `+ Allocate Event Budget` modal, and per-event **Category Split / Edit** modal (Allocated / Committed / Remaining tiles, ceiling update, dynamic `BudgetLineItem` caps under InnoDB row locking).
  - **FR-M5-03 (Sponsorship Management & Owner-Only Vault):** Masked sponsor directory (`Cash` & `In-Kind`), `+ Add Sponsorship` modal, and **Details** modal with inline Cash Tranche logging and **Society-Owner-only** in-memory AJAX AES-256-GCM decryption (`403` + `Owner Only` badge for Co-Organizers; plaintext cleared on modal close).
  - **FR-M5-04 (Post-Event Expense Claims — Member Community & Organizer Review):**
    - *Member Side (`/community/{id}?tab=claims` & `/claims/my`):* Clean modal (Event selector, Expense Category with suggestions, Amount, Description, AES-256-GCM Payout Bank, Image/PDF receipt upload) + 2-pane status tracker with live receipt preview, additional receipt upload, and amended-claim resubmission.
    - *Organizer Side (`/manage/{id}/treasury?tab=claims`):* 4-stage pipeline counters, 2-pane Master-Detail inspector with live status/search filtering, Before/After Event Budget Impact, inline zoomed receipt preview (`GET /receipts/{id}`), Owner-only payout bank decrypt, State Transition History, and non-self State Pattern transitions.
  - **FR-M5-05 (Financial Reconciliation & Reports):** Consolidated or single-event (`?event_id=`) scope selector, 4 KPI cards, Cash Revenue vs. Outflow & Commitments chart + Composition bars, Profit & Loss & Commitment Statement, Per-Event Reconciliation Matrix, formula-safe CSV export, Print/Save PDF, and sequential **2-Stage Sign-Off** (`1. Society Owner` [Owner-Only] → `2. Admin`).
- **ORM Entity Classes (10 Entities with Object References):** `SocietyAccount`, `EventBudget`, `BudgetLineItem`, `Sponsorship`, `ExpenseClaim`, `ClaimReceipt`, `ClaimStatusHistory`, `TreasuryTransaction`, `ReconciliationSignoff`, `ClearanceApiLog`.
- **Unique Design Pattern — State:** Encapsulates `ExpenseClaim` lifecycle (`SubmittedState`, `AmendmentRequestedState`, `ApprovedState`, `RejectedState`, `ReimbursedState`) via `ClaimStateFactory` with non-self review enforcement and immutable terminal states.
- **Software Security (2 Unique Mitigations):**
  1. *Malicious Receipt File Uploads and Path Traversal* → **Multi-Layer File Verification & Non-Webroot Private Receipt Storage** (`FileUploadGuard`: `finfo` MIME allowlist, raw binary magic-byte inspection, `@getimagesize()`, filename sanitization, 128-bit CSPRNG filenames in `storage/receipts/`, authorized ID-based streaming via `GET /receipts/{id}` with `X-Content-Type-Options: nosniff`, `Cache-Control: private, no-store`, `CSP: sandbox` on PDFs).
  2. *Exposure of Sensitive Sponsorship and Claimant Banking Information* → **AES-256-GCM Authenticated Encryption, Key Isolation, Masking & Authorized Decryption** (`AesGcmCipher` + `DataMasker`: fresh 12-byte IV + 16-byte tag + record-bound AAD, out-of-webroot `config/encryption.key`, masked UI display, Owner-only `POST` AJAX decryption returning `403` for Co-Organizers).
- **Web Services (IFA):**
  - **Exposes:** `POST /api/v1/financial-clearance`, `GET /api/v1/clearance-logs`, `POST /api/v1/treasury/events/{eventId}/release-budget`.
  - **Consumes:** Module 3 (`membership-check`), Module 2 (`notifications/dispatch`), Module 3 (`events/published`), Module 4 (`tickets/revenue/{eventId}`, `tickets/society-earnings/{societyId}`).

> **Future Enhancements (Out of Current Scope):** Event photo gallery upload UI (`EventPhoto` entity already modeled), organizer pinned chat announcements, editing/rescheduling already-published events, and Admin-triggered password resets.

---

## 5. Non-Functional Requirements (NFR)

| ID | Category | Specification |
| :--- | :--- | :--- |
| **NFR-01** | **Architecture & ORM** | Pure PHP 8.4 (no framework) adhering to strict 7-layer MVC (`Controller → DTO → Service → Pattern → Repository → Entity → View`) + **Doctrine ORM 3** with true **Object References** across all entity associations. |
| **NFR-02** | **Code Quality & Maintainability** | Every PHP, CSS, and JS source file is **≤ 400 lines** with control-flow nesting **≤ 4 levels**, verified automatically by `scripts/check_code_specs.php`. Every PHP file includes an author header comment. |
| **NFR-03** | **IFA Web Service Compliance** | Every REST request includes `timeStamp` (`YYYY-MM-DD HH:MM:SS`) or `requestID` plus `X-TARHUB-API-KEY`; every response returns `status` (`S`/`F`/`E`), `timeStamp`, `requestID`, `message`, and `data`. Verified via `test.http`. |
| **NFR-04** | **Security & Privacy** | At least two distinct threat-mitigation pairs per team member, with unique credited mitigations in addition to baseline DTO validation and Doctrine parameterized queries. Secrets stay in gitignored `config/encryption.key` and `*.local.php`. |
| **NFR-05** | **UI/UX & Zero-Refresh Craft** | Built with **Impeccable** design craft (`DESIGN.md`, unified TARHub Rose `#F64060` / Charcoal `#111318` / Campus Indigo `#335C9E` OKLCH tokens in `tokens.css`, WCAG AA contrast), Meetup-inspired responsive layouts, custom icons/illustrations, and zero-refresh AJAX navigation (`ajax.js`). |
| **NFR-06** | **Financial Precision & Integrity** | All monetary computations use **BCMath** (`MoneyMath`, scale 2) and InnoDB ACID transactions with row-level locking (`PESSIMISTIC_WRITE`). |
| **NFR-07** | **Performance & Concurrency** | Pages render in < 300ms locally on XAMPP PHP 8.4 + MySQL. The PHP `cli-server` uses in-process IFA routing (`InternalApiClient`). Apache/XAMPP normally uses cURL HTTP. Module 3 cancellation dispatches the budget release and notification IFA calls through the local router so they share the cancellation transaction. |
| **NFR-08** | **Academic & Verification Readiness** | Complete seed/sync scripts (`scripts/seed.php`, `scripts/sync_categories.php`), PHPUnit test suite (`tests/TarhubCoreTest.php`), and clear per-module file ownership for 5 team members. |

---

## 6. Closed-Loop IFA Web Service Summary

| Module | Exposed REST APIs (JSON, IFA) | Consumed REST APIs (JSON, IFA) |
| :--- | :--- | :--- |
| **Module 1** | `GET /api/v1/users/{userId}/context` | **M4:** `GET /api/v1/users/{userId}/event-history`<br>**M2:** `POST /api/v1/notifications/dispatch` |
| **Module 2** | `POST /api/v1/notifications/dispatch` | **M1:** `GET /api/v1/users/{userId}/context`<br>**M3:** `GET /api/v1/events/published`<br>**M4:** `GET /api/v1/attendance/verify`, `GET /api/v1/events/{eventId}/attendees` |
| **Module 3** | `GET /api/v1/societies/{societyId}/membership-check`<br>`GET /api/v1/events/published`<br>`GET /api/v1/events/{eventId}/policy` | **M2:** `POST /api/v1/notifications/dispatch`<br>**M5:** `POST /api/v1/financial-clearance`, `POST /api/v1/treasury/events/{eventId}/release-budget` |
| **Module 4** | `GET /api/v1/tickets/revenue/{eventId}`<br>`GET /api/v1/tickets/society-earnings/{societyId}`<br>`GET /api/v1/attendance/verify`<br>`GET /api/v1/users/{userId}/event-history`<br>`GET /api/v1/events/{eventId}/attendees` | **M3:** `GET /api/v1/societies/{societyId}/membership-check`<br>**M2:** `POST /api/v1/notifications/dispatch`<br>**M3:** `GET /api/v1/events/{eventId}/policy` |
| **Module 5** | `POST /api/v1/financial-clearance`<br>`GET /api/v1/clearance-logs`<br>`POST /api/v1/treasury/events/{eventId}/release-budget` | **M3:** `GET /api/v1/societies/{societyId}/membership-check`<br>**M2:** `POST /api/v1/notifications/dispatch`<br>**M3:** `GET /api/v1/events/published`<br>**M4:** `GET /api/v1/tickets/revenue/{eventId}`, `GET /api/v1/tickets/society-earnings/{societyId}` |

---

## 7. BMIT3173 Rubric Compliance Checklist (100 Marks)

| Rubric Criterion | Weight | How TARHub v2 Achieves 9–10 / 10 |
| :--- | :---: | :--- |
| **PHP Web Application** | 20% | Pure PHP 8.4 7-layer architecture (Attribute Router, thin Web/API Controllers, DTOs, Services, Repositories, Views), strict ≤ 400 lines/file & ≤ 4 nesting levels. |
| **ORM & MVC (Mandatory)** | *(−15 penalty if missing)* | Full **Doctrine ORM 3** with PHP 8 attributes and **true Object References** across all application entity classes + strict MVC separation. |
| **Design Patterns** | 25% | At least one unique pattern per team member, with Factory Method, Observer, Chain of Responsibility, Strategy, and State as the planned primary patterns. MVC and Singleton are excluded. |
| **Secure Coding Practices** | 20% | At least two distinct threat-mitigation pairs per team member with unique credited mitigations. Baseline DTO input validation applies across all modules. |
| **Web Services (IFA)** | 20% | Full closed-loop bidirectional exposure & consumption across all 5 modules with mandatory `requestID`/`timeStamp` & `status` (`S`/`F`/`E`). |
| **Personal Skills & Report** | 15% | Clear per-module file ownership (Section 8), author headers on every file, automated tests, and seed/check scripts. |

---

## 8. Complete Module-to-File & Function Mapping

All paths below are relative to the `TARHub/` application root.

### 8.1 Core & Shared Platform Infrastructure

| Layer | File Path | Responsibility / Function |
| :--- | :--- | :--- |
| Entrypoint | `public/index.php` | Front controller, Doctrine bootstrap, session/CSP init, controller registration, global error handling |
| Core | `src/Core/Clock.php` | Unified UTC/MYT clock & IFA `YYYY-MM-DD HH:MM:SS` timestamp helper |
| Core | `src/Core/EntityManagerFactory.php` | Doctrine ORM 3 attribute metadata & MySQL PDO connection setup |
| Core | `src/Core/InternalApiClient.php` | IFA JSON REST client (in-process dispatch on `cli-server`, live cURL on Apache/XAMPP) |
| Core | `src/Core/View.php` | Escaped template renderer (`$e`, `$csrf`, single-consume session flashes, layout wrapper) |
| Router | `src/Router/Route.php`, `Path.php`, `Router.php` | PHP 8 `#[Route]` attribute matcher, CSRF/Auth/API-Key middleware guards |
| Base Controllers | `src/Controller/Controller.php`, `src/Controller/Api/ApiController.php` | Shared web helpers (`render`, `buildPortalContext`, AJAX JSON) & IFA JSON base controller |
| Shared DTO & Exception | `src/DTO/Response/IfaResponseDTO.php`, `src/Exception/WebException.php` | Standardized IFA `{status, timeStamp, requestID, message, data}` envelope & typed HTTP exceptions |
| Shared Layout & UI | `views/layout/base.php`, `views/error.php` | Master HTML shell (App / Auth / Wizard headers) & error view |
| Shared Components | `views/_component/navbar.php`, `footer.php`, `flash.php`, `icons.php`, `illustrations.php`, `portal_sidebar.php` | Top navigation bar, footer, snackbars centered below the header that dismiss automatically after 5 seconds, pause on hover or focus, and support manual dismissal with status icons and screen reader announcements, SVG icon & illustration registries, shared Manage Society left sidebar + Create Event modal |
| Shared Styles & JS | `public/static/styles/tokens.css`, `reset.css`, `layout.css`, `components.css`; `public/static/js/app.js`, `ajax.js` | OKLCH design tokens, base layout, reusable UI primitives, header dropdowns, a Start a Society plus button that expands on hover or keyboard focus and shows its label on touch devices, Manage Society in the eligible user’s account menu, zero-refresh AJAX navigation & live chat polling |

### 8.2 Module 1 — Accounts, Authentication and Administration (Sin Yung)

| Layer | File Path | Responsibility / Function |
| :--- | :--- | :--- |
| Web Controllers | `src/Controller/Web/AuthController.php` | Login, Register, Logout, 4-tab Profile Hub (`GET /profile`, `POST /profile`, `POST /profile/password`), and `GET /auth/check-email` live uniqueness API |
| Web Controllers | `src/Controller/Web/AdminController.php` | Admin Console (`/admin`): User suspend/reactivate, submitted society proposal approval (draft-private), pool caps, categories, campus venues |
| API Controller | `src/Controller/Api/UserApiController.php` | Account context endpoint. Module 3 owns the membership-check action in this shared controller. |
| DTOs | `src/DTO/Request/RegisterRequestDTO.php` | Registration input |
| Services | `src/Service/Auth/AuthService.php` | Registration, login, account status, profile updates (with session name sync), and Argon2id password changes |
| Design Pattern (Factory) | `src/Pattern/Factory/AccountContextInterface.php`, `AccountContextFactory.php`, `GuestContext.php`, `MemberContext.php`, `SocietyOwnerContext.php`, `AdminContext.php` | Role-scoped navigation & capability contexts |
| Security | `src/Security/Argon2Hasher.php`, `LoginRateLimiter.php`, `SessionManager.php`, `LocalRedirect.php` | Argon2id hashing, brute-force sliding window, session regeneration & cookie hardening, post-login open-redirect sanitization |
| Repositories | `src/Repository/UserRepository.php` | User lookup |
| Entities | `src/Entity/Auth/User.php` | Platform account |
| Views & Assets | `views/auth/`, `views/_component/profile_general.php`, `profile_societies.php`, `profile_participation.php`, `profile_security.php`, `views/admin/index.php`, `views/_component/admin_proposals.php`, `admin_users.php`, `admin_pools.php`, `admin_categories.php`, `admin_venues.php`, `public/static/styles/auth.css`, `profile.css`, `admin.css` | Account screens, 4-tab Profile Hub, and modularized Admin Console with custom category icons & live user search |

### 8.3 Module 2 — Discovery, Community and Notifications (Tai Seng)

Set `GEOAPIFY_API_KEY` on the PHP server or supply `geoapify_key` in the gitignored `config/locations.local.php` file. Docker Compose forwards the environment variable. The server caps provider calls at 5 per second and 3,000 in a rolling 24-hour period using one file under private `storage/`. Use one key per deployment with a shared storage directory across its PHP workers. The search field keeps campus shortcuts and manual entry available when the key is missing, the provider is unavailable, or the quota is exhausted.

| Layer | File Path | Responsibility / Function |
| :--- | :--- | :--- |
| Web Controllers | `src/Controller/Web/DiscoveryController.php` | Guest Home (`/`), Logged-In Home (`/home`), `/events` search, `/events/{id}` detail, bookmarks, Event Q&A, verified reviews, `/notifications` |
| Web Controllers | `src/Controller/Web/CommunityController.php`, `ChatController.php` | **Society Community Hub** (`/community` index + `/community/{societyId}`: `chat`, `events`, `members`, `claims`), guarded chat polling at `GET /community/{societyId}/chat/messages`, and legacy `/chat` redirects |
| Web Controllers | `src/Controller/Web/LocationSuggestController.php` | `GET /locations/suggest` (TAR UMT campus and Online presets, worldwide Geoapify autocomplete with Malaysia prioritized, and manual entry fallback) |
| API Controller | `src/Controller/Api/NotificationApiController.php` | `POST /api/v1/notifications/dispatch` |
| Services | `src/Service/Discovery/DiscoveryService.php`, `ChatService.php` | Strict `AND` keyword+location event search, personalized `For You` & `From Your Societies` feeds, Q&A 24h lock, verified reviews, BOLA-guarded group chat |
| Services | `src/Service/Discovery/LocationSuggestService.php`, `GeoapifyClient.php`, `GeoapifyQuota.php`, `EventVisibility.php` | Worldwide location suggestions, provider credit limits, preset and manual search fallback, and members-only event access rules |
| Design Pattern (Observer) | `src/Pattern/Observer/NotificationObserverInterface.php`, `NotificationDispatcher.php`, `InAppNotificationObserver.php`, `EmailOutboxObserver.php` | Decoupled multi-channel notification delivery |
| Security | `src/Security/CspHeaders.php` | CSP + security response headers (paired with UTF-8 output encoding & BOLA chat/community guards) |
| Repositories | `src/Repository/ChatMessageRepository.php` | Society chat room message queries |
| Entities | `src/Entity/Discovery/Category.php`, `Bookmark.php`, `SocietyBookmark.php`, `SocietyReview.php`, `SocietyPhoto.php`, `ChatMessage.php`, `EventComment.php`, `EventReview.php`, `EventPhoto.php`, `Notification.php` | Doctrine ORM entities with Object References (including society bookmarks, direct society ratings, society photo albums, and threaded Q&A replies) |
| Views & Assets | `views/discovery/guest_home.php`, `user_home.php`, `events.php`, `detail.php`, `notifications.php`, `chat.php`; `views/community/show.php`; `views/_component/event_card.php`, `society_card.php`, `community_chat.php`, `community_events.php`, `community_members.php`; `public/static/styles/discover.css`, `event-detail.css`, `search.css`, `community.css`, `notification-bell.css`; `public/static/js/search.js`, `notification-bell.js`, `cover-photo.js` | Meetup-style Guest/User Home, Event Details with sticky bar & threaded Q&A, unified Event/Society cards with 1-click Save, Notification Bell hover dropdown, universal Drop/Paste photo uploads, Society Community Hub UI |

### 8.4 Module 3 — Society Proposal, Society and Event Management (Yen Hong)

Existing v2 databases must apply `database/migrations/20261211_society_location.sql` before deploying the updated wizard. Existing societies keep their records and receive the default TAR UMT Setapak location. New databases created from Doctrine metadata already include the column.

Societies with legacy null role quotas are treated as having no role-specific limits. Docker normalizes these records after schema setup. For a database managed outside Docker, apply `database/migrations/20261212_normalize_society_role_quotas.sql` after `20261211_society_capacity_roles.sql`. The repair preserves any configured quotas.

Existing v2 databases must apply `database/migrations/20261211_online_event_venue.sql` before deploying online event creation. It makes the campus venue optional for online events and retains existing venue links. Fresh Doctrine schemas already support the nullable column.

| Layer | File Path | Responsibility / Function |
| :--- | :--- | :--- |
| Web Controllers | `src/Controller/Web/SocietyController.php` | Public Societies directory/detail, 5-step Create Wizard, Proposal Tracker (Edit/Submit/Unsubmit/Delete), Join Society, Manage Society roster & Co-Organizer delegation |
| API Controller | `src/Controller/Api/UserApiController.php` | Society membership-check action |
| Services and DTOs | `src/Service/Auth/SocietyService.php`, `src/Service/Auth/ProposalState/`, `src/Service/Discovery/SocietyProfileService.php`, `src/DTO/Request/CreateSocietyRequestDTO.php`, `src/DTO/Response/MembershipCheckResponseDTO.php` | Proposal lifecycle, membership, organizer authority, live society profile editor, unified society ratings, and multi-photo album uploads |
| Entities and repositories | `src/Entity/Auth/` (Society, SocietyMembership, SocietyApprovalLog), `src/Repository/SocietyRepository.php`, `src/Repository/SocietyMembershipRepository.php` | Society records, roster and proposal decisions |
| Views & Assets | `views/society/` (`index.php`, `detail.php`, `_tab_about.php`, `_profile_events.php`, `_tab_members.php`, `_tab_photos.php`, `_ratings.php`, `create.php`, `proposals.php`, `manage.php`, `_manage_profile.php`, `_manage_photos.php`), `public/static/styles/wizard.css`, `society-profile.css`; `public/static/js/wizard.js`, `society-profile.js` | Society directory, 5-tab Society Details with direct ratings & Lightbox, line-bar wizard with live preview, proposal tracker, and tabbed Manage Society portal |
| Web Controller | `src/Controller/Web/ProposalController.php` | `/manage/{societyId}/events`, create and edit draft events (`POST`), publish draft, cancel & release budget |
| API Controller | `src/Controller/Api/EventApiController.php` | `GET /api/v1/events/published`, `GET /api/v1/events/{eventId}/policy` |
| DTOs | `src/DTO/Request/CreateEventRequestDTO.php`; `src/DTO/Response/EventSummaryResponseDTO.php` | Validated event creation payload & IFA event summary DTO |
| Service | `src/Service/Proposal/ProposalService.php` | Event creation and draft updates, Chain of Responsibility publish pipeline, auto-allocation of `EventBudget`, cancellation + budget release |
| Service | `src/Service/Proposal/VenueService.php` | Campus venue creation and activation controls used by the Admin Console |
| Design Pattern (Chain) | `src/Pattern/Chain/AbstractProposalHandler.php`, `ProposalContext.php`, `SocietyOwnershipHandler.php`, `VenueClashHandler.php`, `FinancialClearanceHandler.php`, `EventPublishHandler.php` | Sequential validation pipeline before publishing |
| Security | `src/Security/CsrfGuard.php` | Synchronizer anti-CSRF token generation, verification, and rotation (paired with IDOR ownership guard) |
| Repository | `src/Repository/EventRepository.php` | Published event listing, society event listing, real-time venue time-slot clash detection |
| Entities | `src/Entity/Proposal/Event.php`, `Venue.php`, `EventAuditLog.php` | Doctrine ORM entities with Object References |
| View | `views/proposal/index.php` *(+ Create Event modal in `views/_component/portal_sidebar.php`)* | Manage Events directory table & global Create Event modal |

### 8.5 Module 4 — Ticketing and Attendance (Jun Hong)

| Layer | File Path | Responsibility / Function |
| :--- | :--- | :--- |
| Web Controller | `src/Controller/Web/TicketingController.php` | Event RSVP/ticket checkout, cancel/forfeit, `/tickets` QR passes, `/manage/{societyId}/scanner` door check-in & CSV export |
| API Controller | `src/Controller/Api/TicketingApiController.php` | `GET /api/v1/tickets/revenue/{eventId}`, `society-earnings/{societyId}`, `attendance/verify`, `users/{userId}/event-history`, `events/{eventId}/attendees` |
| DTO | `src/DTO/Response/SocietyEarningsResponseDTO.php` | IFA society ticket earnings response |
| Service | `src/Service/Ticketing/TicketingService.php` | Members-only gating, server-side pricing, waitlist auto-promotion, atomic QR check-in |
| Design Pattern (Strategy) | `src/Pattern/Strategy/PricingStrategyInterface.php`, `StandardPricingStrategy.php`, `EarlyBirdPricingStrategy.php`, `PromoCodePricingStrategy.php`, `TicketPricingResolver.php` | Dynamic server-side ticket pricing resolution |
| Security | `src/Security/QrHmacSigner.php` | `HMAC-SHA256` QR payload signing & tamper verification |
| Repositories | `src/Repository/RegistrationRepository.php`, `AttendanceLogRepository.php` | User/event registrations, waitlist ordering, attendance verification queries |
| Entities | `src/Entity/Ticketing/Registration.php`, `Ticket.php`, `PromoCode.php`, `AttendanceLog.php` | Doctrine ORM entities with Object References |
| Views | `views/ticketing/my_tickets.php`, `views/ticketing/portal_scanner.php`, `views/ticketing/scanner_hub.php`, `views/ticketing/scanner.php` | Digital Ticket Wallet, portal-scoped QR Door Scanner, multi-society scanner hub, and live event check-in desk |

### 8.6 Module 5 — Treasury and Claims (Kai Sheng)

| Layer | File Path | Responsibility / Function |
| :--- | :--- | :--- |
| Web Controllers | `src/Controller/Web/TreasuryController.php`, `MemberClaimController.php` | 5-tab Treasury dashboard, InnoDB budget/line-item allocation, sponsorships + Owner-only AJAX decrypt, claims review, ticket settlements, 2-stage sign-off, safe CSV export, authorized `GET /receipts/{id}` streaming; member claim submit/attach/resubmit (`/claims/my` & `/community/{id}?tab=claims`) |
| API Controller | `src/Controller/Api/TreasuryApiController.php` | `POST /api/v1/financial-clearance`, `GET /api/v1/clearance-logs`, `POST /api/v1/treasury/events/{eventId}/release-budget` |
| DTOs | `src/DTO/Request/CreateSponsorshipRequestDTO.php`, `SubmitClaimRequestDTO.php`, `FinancialClearanceRequestDTO.php`; `src/DTO/Response/ClearanceResultResponseDTO.php` | Validated sponsorship, claim, and idempotent clearance DTOs |
| Services | `src/Service/Treasury/TreasuryLedgerService.php`, `BudgetAllocationService.php`, `SponsorshipClaimService.php` | Live BCMath ledger & P&L matrix, InnoDB row-locked budget invariants & idempotent clearance, AES-256-GCM sponsorships, receipt upload & State Pattern claim transitions |
| Design Pattern (State) | `src/Pattern/State/ClaimStateInterface.php`, `AbstractClaimState.php`, `ClaimStateFactory.php`, `SubmittedState.php`, `AmendmentRequestedState.php`, `ApprovedState.php`, `RejectedState.php`, `ReimbursedState.php` | Guarded claim lifecycle transitions, non-self approval, irreversible terminal states |
| Security & Utils | `src/Security/AesGcmCipher.php`, `FileUploadGuard.php`; `src/Utils/DataMasker.php`, `MoneyMath.php` | AES-256-GCM + AAD encryption, multi-layer magic-byte receipt verification, UI masking + CSV formula neutralization, BCMath scale-2 arithmetic |
| Repositories | `src/Repository/SocietyAccountRepository.php`, `EventBudgetRepository.php`, `ExpenseClaimRepository.php` | Pessimistic-locked account/budget/claim queries & committed spend aggregation |
| Entities | `src/Entity/Treasury/SocietyAccount.php`, `EventBudget.php`, `BudgetLineItem.php`, `Sponsorship.php`, `ExpenseClaim.php`, `ClaimReceipt.php`, `ClaimStatusHistory.php`, `TreasuryTransaction.php`, `ReconciliationSignoff.php`, `ClearanceApiLog.php` | 10 Doctrine ORM entities with Object References |
| Views & Assets | `views/treasury/dashboard.php`, `my_claims.php`; `views/_component/treasury_overview.php`, `treasury_budgets.php`, `treasury_sponsorships.php`, `treasury_claims_panel.php`, `treasury_reconciliation.php`, `treasury_charts.php`, `community_claims.php`; `public/static/styles/portal.css`; `public/static/js/portal.js` | 5-tab Treasury Suite, member Expense Claims UI (Community & `/claims/my`), portal modals, vault AJAX decryption, 2-pane inspector & print stylesheet |

### 8.7 Automated Tests, Scripts & API Suite

| File Path | Responsibility / Function |
| :--- | :--- |
| `tests/TarhubCoreTest.php` | PHPUnit suite verifying BCMath `MoneyMath`, AES-256-GCM + AAD tamper rejection, `QrHmacSigner`, `TicketPricingResolver` strategies, Claim State transitions & non-self enforcement |
| `scripts/check_code_specs.php` | Automated guardrail enforcing ≤ 400 lines and ≤ 4 control-flow nesting levels across all PHP files |
| `scripts/seed.php` | Idempotent demo data seeder (Admin, Owner, Co-Organizer, Student, Newbie accounts, societies, venues, events, budgets, sponsorships) |
| `scripts/sync_categories.php` | Syncs the 20 Meetup-style categories & custom icons into MySQL |
| `test.http` | Ready-to-run REST Client test suite covering all IFA APIs (Modules 1–5) |
