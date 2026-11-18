# e-Tugon: Barangay Community Service Request & Tracking System

**e-Tugon** is a web-based community service request, dispatch, and
incident-tracking platform built with **Laravel 13**, **Tailwind CSS**, and
**Alpine.js** for **Barangay Dahican, City of Mati, Davao Oriental**.

It streamlines how residents report neighborhood issues (broken streetlights,
clogged drainage, waste dumping, road hazards, noise complaints, public safety
concerns), how Barangay Staff verify residents and dispatch Tanod/maintenance
crews, how Officials analyze service delivery metrics, and how the System
Administrator manages users, categories, audit trails, and a 30-day account
recycle bin.

---

## Tech Stack

- **Backend:** PHP `^8.3` (tested on PHP `8.5.12`), Laravel Framework `^13.17`,
  Laravel Breeze `^2.4`
- **Frontend:** Blade templates, Tailwind CSS `^3.1` (`@tailwindcss/forms`),
  Alpine.js `^3.4`, Vite `^8.0`, Chart.js `4.4.1`
- **Database:** SQLite (default local/testing) or MySQL/MariaDB via Eloquent ORM
  & Migrations
- **Testing:** PHPUnit `^12.5` (`54` passing tests)

### Brand Palette (`tailwind.config.js`)

- `etugon-navy`: `#1A2F65`
- `etugon-blue`: `#3F6AAE`
- `etugon-gold`: `#EAA635`
- `etugon-red`: `#991834`

---

## Key Features

### 1. Public Portal & Request Tracking

- **Landing Page (`/`):** Hero introduction, quick navigation, and workflow
  overview for residents and staff.
- **Public Request Tracker (`/track`):** Anyone can look up a ticket using its
  `ETG-YYYY-XXXXX` reference number to inspect current status, `Before` and
  `After` photo proofs, and the complete status history timeline.

### 2. Resident Onboarding, OTP Verification & Security

- **Resident Self-Registration (`/register`):** Collects Full Name (First,
  Middle, Last), Philippine mobile number, Purok, mandatory **Purok Clearance**
  attachment (`jpg`, `jpeg`, `png`, `pdf`, max 2MB), and **Data Privacy Act
  (RA 10173)** consent (`privacy_accepted`).
- **Philippine Mobile Normalization (`App\Support\PhilippineMobileNumber`):**
  Live client-side sanitization (`resources/js/ph-mobile.js`) and server-side
  validation enforcing 11-digit `09XXXXXXXXX` or `+639XXXXXXXXX` formats,
  normalized to `09XXXXXXXXX`.
- **6-Digit Email OTP Verification (`/verify-otp`):** Newly registered residents
  (and accounts restored from the Recycle Bin) receive a 6-digit OTP expiring in
  10 minutes (`OtpVerificationMail`). Access to protected dashboards is gated by
  `DashboardController::redirectByRole()` and `CheckRole` until OTP verification
  is completed.
- **Staff Approval Gate (`/pending-approval`):** Self-registered residents
  remain in `Pending Approval` status until Barangay Staff or the Administrator
  approve or reject their Purok Clearance.
- **Single-Admin `.env` Lock (`ADMIN_EMAIL`):** `User::isPrimaryAdmin()` and
  `CheckRole` exclusively lock the `Administrator` role and admin routes to the
  email configured in `ADMIN_EMAIL` (`config('app.admin_email')`). Promoting
  other users to `Administrator` or modifying/deleting the Primary Admin is
  blocked.

### 3. Role-Based Dashboards & Workflows

| Role                  | Portal / Route        | Capabilities                                                                                                                                                                                                                                                                                                                                                                                                                 |
| :-------------------- | :-------------------- | :--------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| **Resident**          | `/resident/dashboard` | 3-card KPI strip, submit service requests (`ETG-YYYY-XXXXX`) with `Before` photo preview, save/auto-restore offline drafts via `localStorage` (`etugon_offline_draft`), inspect personal request statuses, and manage an in-app notification bell with unread counts.                                                                                                                                                        |
| **Barangay Staff**    | `/staff/dashboard`    | 4-card KPI strip, review and Approve/Reject verified resident Purok Clearances, filter incoming requests by status, dispatch requests to active Tanod / Crew with priority (`Low`, `Medium`, `High`) and field instructions, Reopen/Reject tickets, and invite Barangay Personnel (`Tanod / Crew`, `Barangay Official`, `Barangay Staff`) alongside an **Active Personnel Directory**.                                       |
| **Tanod / Crew**      | `/tanod/dashboard`    | View assigned tasks and field instructions, inspect `Before` photos, update status (`In Progress`, `Unable to Complete`, `Resolved`) with remarks and `After` completion photo proof, and view notifications. Tasks are automatically locked once `Resolved`, `Unable to Complete`, or `Rejected`.                                                                                                                           |
| **Barangay Official** | `/official/dashboard` | Read-only Executive Analytics portal with 4 KPIs (including Resolution Rate), Chart.js **Requests by Service Category** bar chart and **Requests by Status** doughnut chart, Category Breakdown share table, and one-click CSV report export (`/official/export-csv`).                                                                                                                                                       |
| **Administrator**     | `/admin/dashboard`    | 4-card KPI strip, **User & Role Management** (fixed-width columns, compact role filter pills `All`/`SA`/`BS`/`BO`/`T/C`/`R`, live search, 5-per-page client-side pagination, inline role/status updates, and soft delete), **Service Categories** enable/disable toggles, **Recent Audit Logs** (latest 30 entries), **Recycle Bin (30-Day Grace Period)**, and **Invite Personnel** with an **All System Users Directory**. |

### 4. 30-Day User Recycle Bin & Auto-Delete Modal

- **Soft Deletes & Auto-Pruning:** `User` uses `SoftDeletes` and `Prunable`.
  `User::prunable()` targets accounts trashed for 30 or more days, scheduled
  daily in `routes/console.php` via `Schedule::command('model:prune')->daily()`.
- **Restore with Mandatory Re-Verification:** Restoring an account
  (`POST /admin/users/{id}/restore`) clears `email_verified_at`, generates a new
  10-minute 6-digit OTP, emails `OtpVerificationMail`, and logs `USER_RESTORED`.
  Upon verifying the new OTP, `Active` users are routed straight to their
  dashboard (`OtpVerificationController::verify()`).
- **Safe Permanent Deletion:** Force-deleting an account
  (`DELETE /admin/users/{id}/force`) catches foreign-key `QueryException` errors
  gracefully when the user is linked to historical tickets, assignments, or
  status history records.
- **Branded 3-Second Auto-Delete Confirmation Modal:** Both soft-delete
  (`Delete`) and permanent-delete (`Delete Forever`) buttons open a custom modal
  displaying the target user's name and email, grace-period details, a live
  `3 → 2 → 1 → 0` countdown with an animated progress bar, **Cancel** (stops
  timer), and **Delete Now** (submits immediately).

---

## Database Schema Overview

Migrations in `database/migrations/`:

- `users` (with `role_id`, `first_name`, `middle_name`, `last_name`,
  `contact_number`, `purok`, `purok_clearance_path`, `otp_code`,
  `otp_expires_at`, `privacy_accepted_at`, `account_status`, and `deleted_at`)
- `roles` (`Administrator`, `Barangay Official`, `Barangay Staff`,
  `Tanod / Crew`, `Resident`)
- `categories` (7 seeded community service categories with `is_active` flag)
- `service_requests` (`ETG-YYYY-XXXXX` reference numbers, priority, status,
  offline sync flag)
- `assignments` (Staff-to-Tanod dispatch records and field instructions)
- `status_history` (immutable audit trail of ticket status transitions)
- `attachments` (`Before` and `After` photo proof files)
- `notifications` (in-app alerts for residents and assigned Tanods)
- `audit_logs` (administrative and security events such as `USER_UPDATE`,
  `USER_MOVED_TO_BIN`, `USER_RESTORED`, `USER_FORCE_DELETED`,
  `PERSONNEL_INVITED`, `CATEGORY_TOGGLE`, `TICKET_SUBMIT`, `TICKET_DISPATCH`,
  `TICKET_STATUS_UPDATE`, `RESIDENT_APPROVED`, `RESIDENT_REJECTED`)

---

## Local Setup & Installation

### Prerequisites

- PHP `^8.3`
- Composer
- Node.js & npm

### Steps

1. **Clone and install dependencies:**
   ```bash
   git clone https://github.com/johnlouiegalano/e-tugon.git
   cd e-tugon
   composer install
   npm install
   ```

2. **Configure environment:**
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```
   Update `.env` with your primary admin email (required to unlock Administrator
   login/access) and mail settings:
   ```env
   APP_NAME="e-Tugon"
   ADMIN_EMAIL=admin@etugon.test
   ```
   > **Note:** In `local` and `testing` environments when `MAIL_MAILER=log`, the
   > 6-digit OTP is also surfaced on `/verify-otp` as a development convenience
   > while emails are logged to `storage/logs/laravel.log`.

3. **Run migrations, seed sample data, and link storage:**
   ```bash
   php artisan migrate --seed
   php artisan storage:link
   ```

4. **Build frontend assets and run the app:**
   ```bash
   npm run build
   php artisan serve
   ```
   For active frontend development with HMR, run `npm run dev` alongside
   `php artisan serve` (or use `composer run dev`).

---

## Seeded Demo Accounts

All accounts created by `DatabaseSeeder` use the password **`password`** (update
`ADMIN_EMAIL` in `.env` to match the Administrator email if needed):

| Role                  | Email                                         | Password   |
| :-------------------- | :-------------------------------------------- | :--------- |
| **Administrator**     | `ADMIN_EMAIL` (fallback: `admin@etugon.test`) | `password` |
| **Barangay Official** | `official@etugon.test`                        | `password` |
| **Barangay Staff**    | `staff@etugon.test`                           | `password` |
| **Tanod / Crew**      | `tanod@etugon.test`                           | `password` |
| **Resident**          | `resident@etugon.test`                        | `password` |

_(Invited personnel accounts created via the **Invite Barangay Personnel** form
are provisioned with default password `123456` and emailed via
`PersonnelInvitationMail`.)_

---

## Testing & Verification

Run the automated test suite (uses an in-memory SQLite database via
`phpunit.xml`):

```bash
php artisan test
```

Verify routes, Blade views, scheduled pruning, and production asset builds:

```bash
php artisan route:list
php artisan schedule:list
php artisan view:cache
php artisan view:clear
npm run build
```

Test suites live under `tests/Feature/`:

- `AdminDashboardTest.php` — Single-admin lock, role/status updates, category
  toggles, KPIs, and audit log rendering
- `UserRecycleBinTest.php` — Soft deletion, Primary Admin delete protection,
  login blocking, restore + new 6-digit OTP email, OTP re-verification gate,
  force-delete FK handling, and 30-day `model:prune`
- `PersonnelInvitationTest.php` — Personnel invitation validation, role
  restrictions, email delivery, and directory display
- `ResidentDashboardTest.php` — Resident portal, notification bell, and service
  request submission
- `OfficialDashboardTest.php` — Executive analytics charts and CSV export
- `ServiceRequestTest.php` — Dispatch, status transitions, photo proof uploads,
  Tanod task lock, and public tracking
- `ProfileTest.php` — Profile field locks, PH mobile normalization, and account
  deletion
- `Auth/` — Authentication, registration, Purok Clearance validation, OTP
  verification, and password workflows
