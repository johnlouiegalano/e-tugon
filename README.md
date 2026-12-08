# e-Tugon: Barangay Community Service Request & Tracking System

**e-Tugon** is a mobile-responsive Progressive Web Application (PWA) for community service request reporting, triage, field dispatch, and transparent incident tracking built for **Barangay Dahican, City of Mati, Davao Oriental**.

Developed for **ITP 133 – Systems Integration and Architecture** by **Team Camino (BSIT 3-D)**, **Davao Oriental State University (DOrSU)**.

- **Live Production URL:** [https://etugon-dahican.asia](https://etugon-dahican.asia)

---

## Tech Stack

- **Backend:** PHP `8.5.12`, Laravel `13.42.0`, Laravel Breeze
- **Frontend:** Blade templates, Tailwind CSS, Alpine.js, Vite `8.3.8`, Chart.js `4.4.1`, Leaflet.js, QRCode, PWA Service Worker (`sw.js`)
- **Database:** MySQL `8.4.3` (3NF across `9` core tables + `8` framework tables); SQLite in-memory (`:memory:`) for PHPUnit
- **Cloud & Security:** Railway Docker (`php:8.5-cli`), Persistent Volume (`/app/storage/app`), Cloudflare Free DNS (Full SSL/TLS)
- **Integrations:** Brevo HTTPS Email API v3 (`BrevoTransport`), Traccar Cloud SMS Gateway (`SmsGatewayService`)
- **Testing & Audits:** PHPUnit (`119` passing tests, `1,943` assertions), `composer audit` (`0` CVEs), `npm audit` (`0` vulnerabilities)

### Brand Palette (`tailwind.config.js`)

- `etugon-navy`: `#1A2F65`
- `etugon-blue`: `#3F6AAE`
- `etugon-gold`: `#EAA635`
- `etugon-red`: `#991834`

---

## Key Features

### 1. Public Portal & Tracker

- **Landing Page (`/`):** Mobile-first hero portal featuring live community request and resolution counters, service workflow overview, and a prominent **`911` emergency banner** directing life-threatening emergencies to immediate response hotlines.
- **Public Request Tracker (`/track`):** Look up tickets across **`7` community service categories** (`Broken Streetlight`, `Clogged Drainage / Canal`, `Waste Dump / Sanitation`, `Road Hazard / Obstruction`, `Noise Complaint`, `Public Safety`, `Other`) using **non-sequential `ETG-YYYY-XXXXX`** reference numbers that prevent ticket enumeration.
- **Privacy-Safe Transparency:** Public tracking results display current status, `Before` and `After` photo proofs, and the status history timeline with **masked PII** to protect resident identity and contact details.
- **SEO & Mobile PWA Experience:** Dynamic XML sitemap (`/sitemap.xml`), installable PWA service worker (`sw.js`), and a responsive **`5`-tab mobile bottom navigation dock** for one-handed smartphone navigation.

### 2. Security & Onboarding

- **Private Purok Clearance Storage:** Resident self-registration (`/register`) requires a valid **Purok Clearance** (`jpg`, `jpeg`, `png`, `pdf`, max 2 MB) stored on the **private `local` disk** (`storage/app/private`) and streamed strictly to authorized Barangay Staff or the Administrator (`/staff/residents/{user}/clearance`).
- **RA 10173 Data Privacy Modal:** Interactive **Data Privacy Act of 2012 (RA 10173)** consent modal enforced prior to account creation (`privacy_accepted_at`).
- **6-Digit Email OTP via Brevo (`/verify-otp`):** Newly registered residents (and accounts restored from the Recycle Bin) must verify a 10-minute **6-digit Email OTP** sent over HTTPS via Brevo Email API v3 (`BrevoTransport`) before entering the Barangay Staff approval queue (`/pending-approval`).
- **6-Digit SMS OTP Phone Lock on `/profile`:** Updating a verified Philippine mobile number (`09XXXXXXXXX`) on `/profile` is gated by a **6-digit SMS OTP** (`/profile/phone/send-otp`, `/profile/phone/verify-otp`) dispatched via Traccar Cloud SMS Gateway (`SmsGatewayService`).
- **RBAC & Account Guards:** Role-based route protection via `CheckRole`, active/verified enforcement via `EnsureActiveVerifiedAccount`, mandatory first-login credential rotation for invited personnel via `EnsurePasswordChanged`, and single-administrator `.env` locking via `ADMIN_EMAIL` (`User::isPrimaryAdmin()`).
- **HTTP Hardening & Proxy Trust:** `SecurityHeaders` middleware (`X-Frame-Options: SAMEORIGIN`, `X-Content-Type-Options: nosniff`, `Referrer-Policy: strict-origin-when-cross-origin`, `Permissions-Policy`, and `Strict-Transport-Security` over HTTPS), granular `throttle` rate limiters (`10,1` auth, `6,1` OTP/credential resets, `30,1` public tracker), and hardened **`REMOTE_ADDR` `trustProxies`** configuration that honors forwarded scheme/port headers while ignoring spoofed `X-Forwarded-Host` headers.
- **Instant Session Revocation & Seeder Guard:** Suspending, deactivating, rejecting, or deleting an account immediately purges active rows from the `sessions` table. In production, `DatabaseSeeder` enforces the **`ADMIN_INITIAL_PASSWORD` guard** (requiring `ADMIN_EMAIL` and a strong initial secret of at least 12 characters while preserving updated credentials across container redeploys).

### 3. Role-Based Dashboards

| Role | Portal / Route | Capabilities |
| :--- | :--- | :--- |
| **Resident** | `/resident/dashboard` | KPI summary strip, submit service requests (`ETG-YYYY-XXXXX`) with interactive Leaflet.js GPS pin-drop (`latitude`/`longitude`), `Before` photo preview, Purok QR location prefill (`?purok=`), offline draft auto-save/restore (`localStorage`), personal ticket timeline tracking, SMS updates, and in-app notification bell. |
| **Barangay Staff** | `/staff/dashboard` | KPI summary strip, inspect private Purok Clearances and Approve/Reject verified resident registrations, filter and triage incoming requests, dispatch tickets to active Tanod / Crew with priority (`Low`, `Medium`, `High`), GPS map preview, and field instructions, Reopen/Reject tickets, generate **Printable Purok QR Posters**, and invite Barangay Personnel alongside an Active Personnel Directory. |
| **Tanod / Crew** | `/tanod/dashboard` | Field responder portal displaying assigned tickets, dispatch instructions, Leaflet.js incident GPS map pins, and `Before` photos; submit status transitions (`In Progress`, `Unable to Complete`, `Resolved`) with field remarks and `After` completion photo proofs (triggering resident SMS & in-app alerts), with automatic task locking once resolved or closed. |
| **Barangay Official** | `/official/dashboard` | Read-only Executive Analytics dashboard featuring 4 KPI cards (including Resolution Rate), Chart.js **Requests by Service Category** bar chart and **Requests by Status** doughnut chart, Category Breakdown share table, and one-click CSV report export (`/official/export-csv`). |
| **Administrator** | `/admin/dashboard` | System governance console with KPI strip, **User & Role Management** (role filter pills, live search, pagination, inline role/status updates), **Service Categories** enable/disable toggles, **Maintenance Mode (`503`)** toggle with custom notice and admin bypass, **Registration Pause** toggle, **Printable Purok QR Posters** generator, **Recent Audit Logs**, **Personnel Invitations**, and a **3-second countdown soft-delete modal** backed by an **OTP-gated 30-day Recycle Bin** (restore triggers mandatory 6-digit Email OTP re-verification; safe permanent deletion guards foreign-key history and cleans up stored files). |

---

## Database Schema Overview

e-Tugon uses a Third Normal Form (**3NF**) relational schema on **MySQL `8.4.3`** consisting of **`9` core application tables** and **`8` Laravel framework tables** (`migrations`, `password_reset_tokens`, `sessions`, `cache`, `cache_locks`, `jobs`, `job_batches`, `failed_jobs`), with in-memory SQLite used for isolated automated testing.

### Core 3NF Application Tables (`9`)

1. `roles` — Role definitions (`Administrator`, `Barangay Official`, `Barangay Staff`, `Tanod / Crew`, `Resident`).
2. `users` — Resident and barangay personnel accounts (`role_id`, normalized `contact_number`, `purok`, private `purok_clearance_path`, `avatar_path`, Email/SMS OTP verification columns, `privacy_accepted_at`, `must_change_password`, `account_status`, and `deleted_at` soft-delete timestamp).
3. `categories` — Seeded barangay service categories (`7` default categories) with `is_active` availability toggle.
4. `service_requests` — Community service tickets (`ETG-YYYY-XXXXX` non-sequential `reference_number`, `resident_id`, `category_id`, `title`, `description`, `location`, `latitude`, `longitude`, `priority`, `status`, and `is_offline_sync`).
5. `assignments` — Barangay Staff-to-Tanod dispatch records, assigned responder reference, and field instructions.
6. `status_history` — Immutable chronological audit trail of ticket status transitions, actor references, and remarks.
7. `attachments` — Uploaded `Before` and `After` photo proof metadata linked to service requests.
8. `notifications` — In-app resident and responder alerts paired with outbound SMS dispatch logs.
9. `audit_logs` — Administrative and security event trail (`USER_UPDATE`, `USER_MOVED_TO_BIN`, `USER_RESTORED`, `USER_FORCE_DELETED`, `PERSONNEL_INVITED`, `CATEGORY_TOGGLE`, `MAINTENANCE_ENABLED`, `MAINTENANCE_DISABLED`, `REGISTRATION_PAUSED`, `REGISTRATION_REOPENED`, `RESIDENT_APPROVED`, `RESIDENT_REJECTED`, `TICKET_SUBMIT`, `TICKET_DISPATCH`, `TICKET_STATUS_UPDATE`).

### Automated Maintenance & Daily Backup Schedule (`routes/console.php`)

- **Daily Database Backup (`php artisan db:backup`):** Scheduled daily via `Schedule::command('db:backup')->daily()`, writing timestamped SQL/SQLite backups to `storage/app/backups` (persisted on Railway's `/app/storage/app` volume) and automatically pruning backup artifacts older than `14` days.
- **Daily Recycle Bin Pruning (`php artisan model:prune`):** Scheduled daily via `Schedule::command('model:prune')->daily()` to permanently prune soft-deleted user accounts after the `30`-day Recycle Bin grace period.

---

## Local Setup & Installation

### Prerequisites

- PHP `8.5+` (compatible with PHP `^8.3`)
- Composer `2.x`
- Node.js `22+` & npm
- MySQL `8.4+` (or SQLite for local development)

### Installation Steps

1. **Clone the repository and install PHP & frontend dependencies:**
   ```bash
   git clone https://github.com/johnlouiegalano/e-tugon.git
   cd e-tugon
   composer install
   npm install
   ```

2. **Create and configure your `.env` file:**
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```
   Configure your database connection, primary administrator credentials, Brevo email API key, and Traccar SMS gateway key in `.env` (replace placeholders with your own strong secrets):
   ```env
   APP_NAME="e-Tugon"
   APP_ENV=local
   APP_URL=http://localhost:8000

   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=e_tugon
   DB_USERNAME=root
   DB_PASSWORD=<your-database-secret>

   ADMIN_EMAIL=admin@etugon-dahican.asia
   ADMIN_INITIAL_PASSWORD=<your-strong-min-12-char-admin-secret>

   MAIL_MAILER=brevo
   MAIL_FROM_ADDRESS="noreply@etugon-dahican.asia"
   MAIL_FROM_NAME="${APP_NAME}"
   BREVO_API_KEY=<your-brevo-api-key>

   SMS_PROVIDER=traccar
   SMS_TRACCAR_URL=https://www.traccar.org/sms/
   SMS_API_KEY=<your-traccar-sms-api-key>
   SMS_SENDER_NAME=e-Tugon
   ```

3. **Run database migrations, seed initial roles/categories/accounts, and link public storage:**
   ```bash
   php artisan migrate --seed
   php artisan storage:link
   ```

4. **Compile production frontend assets and start the local server:**
   ```bash
   npm run build
   php artisan serve
   ```
   *(For active frontend development with Vite HMR, run `npm run dev` alongside `php artisan serve`.)*

---

## Testing & Verification

Run the full automated PHPUnit test suite (executes against an isolated in-memory SQLite database configured in `phpunit.xml`):

```bash
php artisan test
```

- **Latest Test Suite Result:** `119` passed (`1,943` assertions)
- **Dependency Security Audits:**
  ```bash
  composer audit   # 0 CVEs
  npm audit        # 0 vulnerabilities
  ```

### Feature Test Suites (`tests/Feature/`)

- `BrevoMailTransportTest.php` — Brevo HTTPS Email API v3 (`BrevoTransport`) JSON payload formatting, `api-key` authentication headers, sender/recipient serialization, and HTTP failure handling
- `SecurityHardeningTest.php` — `SecurityHeaders` assertions, OTP/auth/tracker rate limiting (`429`), private Purok Clearance access control, RBAC isolation, masked public PII, and instant session revocation
- `GpsAndSmsNotificationTest.php` — Leaflet.js GPS coordinate persistence (`latitude`/`longitude`) and Traccar Cloud SMS Gateway (`SmsGatewayService`) dispatch notifications and phone verification flows
- `RailwayDeploymentReadinessTest.php` — `/up` healthcheck, `REMOTE_ADDR` trusted proxy HTTPS & HSTS handling, spoofed `X-Forwarded-Host` rejection, and production `ADMIN_INITIAL_PASSWORD` seeder enforcement
- `AdminDashboardTest.php` — Single-admin `.env` lock, user role/status management, category toggles, KPI metrics, and audit logs
- `UserRecycleBinTest.php` — 30-day soft deletion, primary admin delete protection, OTP-gated account restoration, FK-safe permanent deletion, and `model:prune` cleanup
- `MaintenanceModeTest.php` — `503` Maintenance Mode toggle, custom public notice rendering, and Administrator bypass
- `RegistrationControlTest.php` — Resident registration pause/reopen controls and guest notice handling
- `PurokQrTest.php` — Printable Purok QR Poster generator and sanitized `?purok=` query prefill on registration and resident request forms
- `PwaSupportTest.php` — Web app manifest, service worker (`sw.js`), and mobile PWA navigation shell verification
- `PublicTrackerTest.php` & `WelcomePageTest.php` — Landing page metrics, `911` emergency banner, `/sitemap.xml`, non-sequential `ETG-YYYY-XXXXX` lookup, and masked PII rendering
- `ServiceRequestTest.php`, `ResidentDashboardTest.php`, `StaffDashboardTest.php`, `TanodDashboardTest.php`, & `OfficialDashboardTest.php` — End-to-end ticket lifecycle, dispatch, photo proofs, task locking, Chart.js analytics, and CSV export
- `PersonnelInvitationTest.php` & `ProfileTest.php` — Personnel onboarding, mandatory password change guard, SMS-verified phone number updates, and profile protections
- `MilestoneGapClosureTest.php` & `Auth/` — Automated `db:backup` retention, registration Purok Clearance & RA 10173 validation, Email OTP verification, login, and password reset workflows
