<div align="right">

**English** · [Bahasa Indonesia](README.id.md)

</div>

# Sipenmaru: new-student admission with zoning, achievement and affirmation tracks

[![Laravel](https://img.shields.io/badge/Laravel-FF2D20?style=flat-square&logo=laravel&logoColor=white)](#tech-stack)
[![Livewire](https://img.shields.io/badge/Livewire-4E56A6?style=flat-square&logo=livewire&logoColor=white)](#tech-stack)
[![MySQL](https://img.shields.io/badge/MySQL-4479A1?style=flat-square&logo=mysql&logoColor=white)](#tech-stack)
[![WhatsApp](https://img.shields.io/badge/WhatsApp-25D366?style=flat-square&logo=whatsapp&logoColor=white)](#tech-stack)

Sipenmaru manages the new-student admission (PPDB) of one school: online registration, document verification, zoning-distance calculation, ranking per track with quotas, announcements and re-registration. Applicants fill in data and upload documents, the committee verifies, the system computes distance and ranking per track against quotas, results are announced at the set time, and those accepted re-register. Every step can be explained and re-run, so a parent who doubts the result can be shown exactly how it was reached. Built as a thesis project with its documentation.

**Product form:** a web application (an applicant portal and a committee panel), with a full thesis documentation pack. Applicants mostly use phones on mobile networks and the committee uses laptops at school, so the portal is server-rendered and light.

## Table of contents

- [Background](#background)
- [Roles and permissions](#roles-and-permissions)
- [Features](#features)
- [Benefits](#benefits)
- [Design reference](#design-reference)
- [Architecture](#architecture)
- [Tech stack](#tech-stack)
- [Data model](#data-model)
- [Key flows](#key-flows)
- [Security and reliability](#security-and-reliability)
- [Testing](#testing)
- [Development phases](#development-phases)
- [Customization](#customization)
- [Status](#status)
- [Getting started](#getting-started)
- [Author](#author)

## Background

Students need an application with algorithms that can be explained and tested. School committees compute rankings in spreadsheets: distances are estimated by eye, documents pile up in chat and folders, and applicants find it hard to believe the result is fair. A single wrong formula in a cell can move a child out of a seat, and nobody can show afterwards how the number was produced.

Staged selection per track with quotas, geographic distance and ranking rules is a real algorithmic problem. Results must be auditable and reproducible: the same inputs must always give the same ranking, and any correction must leave a trace. That suits the testing and discussion chapters of a thesis, and it suits a school that wants to defend its decisions.

## Roles and permissions

One client per installation (one school), not multi-tenant. Roles are access control inside that one school, enforced on the server. Hiding a menu in the interface is never the control. Children's data is personal data and is limited to the roles that need it.

| Role | Who | Can | Cannot |
| --- | --- | --- | --- |
| **Admin** | School admission lead or IT staff | Configure waves, tracks, quotas, weights, required documents and templates; manage users; run and lock the ranking; open the announcement; correct data with a reason; export reports; read the audit log | Edit or delete the audit log, change a locked ranking in place, see a password |
| **Committee** | Admission committee members | View all registrations, review ranking previews, correct coordinates and grades with a reason, decide edge cases (tie, quota transfer) under the admin's rules, print reports | Change configuration, manage users, lock or announce the ranking, delete registrations |
| **Verifier** | Staff who check documents | See the documents and data needed to verify in their queue, accept or reject a document with a reason, request a re-upload | See other applicants' unrelated data, see ranking positions before they are published, edit grades or coordinates |
| **Applicant** | The student or parent | Create one account, fill in and save the draft, upload documents, choose the track within the period, check own status, print own proofs, re-register if accepted | See other applicants, change data after submission without the committee, see the ranking before the announcement |
| **Public visitor** (no login) | Anyone | Read the schedule and requirements, check a result with the registration number and date of birth after the announcement opens | See any list of applicants, check results before the announcement, see documents |

Sensitive actions (correct a coordinate or grade, change a track after submission, lock a ranking, regenerate a locked ranking, open the announcement, drop an applicant after the re-registration deadline) require a stated reason and are always written to the audit log with who, what, why and when.

## Features

**Registration**
- An applicant account with NISN and email or phone verification; one active registration per applicant, and a NISN already used by another account is refused with a clear message, not silently merged.
- A staged form (identity, parents or guardian, address and location, school history, grades, track, documents) with draft saving after each step, so a lost connection does not lose the work.
- The track is chosen once and may be changed only during the registration period; every change is recorded with a note, and a change after submission puts the registration back in verification.
- Wave schedules and deadlines are enforced on the server in the school's time zone; registration or upload after closing is refused even if the page was opened before and is still on screen.
- Duplicate detection: the same NISN, or the same name and date of birth and mother's name, raises a flag for the committee instead of blocking the applicant.
- A registration number is issued at submission and never reused; a printable proof of registration carries it.
- An applicant may withdraw before closing; the registration is kept as `cancelled` and does not take a quota seat.

**Zoning track and distance calculation**
- The home location is marked on a map and compared with the school's coordinates; distance is computed in a straight line (Haversine) and stored together with the method, the coordinates used and the time of calculation, so the number can be reproduced.
- Ranking by shortest distance. On a tie the order follows a configured tie-break chain (for example older age, then earlier registration time), and the rule that decided each tie is stored.
- Coordinates outside a plausible region, a pin placed in the sea or far from the address, or a distance that differs sharply from the address-based estimate are flagged for the committee. The committee may correct with a recorded reason; the original value is kept.
- Proof of address (family card) is required for the zoning track, and a move too recently before registration (a configured number of months) is flagged, as the rules of the school may require.
- A distance rounded for display never replaces the stored precise value used for ranking.

**Achievement track**
- Score from the average report grade (configured semesters) plus the weight of competition certificates by level (school, district, province, national, international) and rank, with all weights from configuration.
- Only verified certificates count; the committee can cap how many certificates are counted and the maximum weight per level.
- Report grades are entered by the applicant and checked against the uploaded report scan by the verifier; a mismatch is a rejected document with a reason, not a silent edit.
- Tie-breaks are configured (for example higher grade average, then higher certificate weight, then registration time).

**Affirmation track**
- Proof of participation in an aid programme or a special condition; the list of conditions and the required documents for each come from configuration.
- Each condition has its own validity check (for example a card with an expiry date); an expired proof is rejected.
- Ranking inside the track follows the configured rule, for example the earliest verified registration, or distance as a tie-break.

**Tracks, quotas and transfer**
- One applicant enters only one track. The quota per track is set by the admin, as a count or a percentage of total seats.
- An unfilled quota can be moved to another track under a configured rule and order; the transfer is a recorded event with the numbers before and after, never a silent edit of a quota.
- The applicant sees only their own position and status, and the public only sees results after the announcement.

**Document verification**
- A verification queue with a status per document: pending, accepted, or rejected with a reason chosen from a list plus free text; the applicant is notified and asked to re-upload only the rejected document.
- File size and type limits, content-type checks on the server (not just the extension), virus-scan hook through an adapter when enabled, and image normalisation for previews.
- A preview for the verifier inside the panel; files are never reachable by a direct URL.
- Verifiers get work by queue and a document claimed by one verifier is locked for others for a short time, so two people do not decide the same document.
- Every decision is recorded with actor and time; a second look is possible for disputed documents, and the final decision is the committee's.
- A registration becomes `verified` only when every required document for its track is accepted.

**Ranking, quotas and announcement**
- Ranking is recomputed with one command (or one button for the admin) and produces a snapshot: the inputs used, the configuration version, the order, the status of each applicant and the time. A locked snapshot cannot be edited; a correction means generating a new one with a note.
- Status: accepted, waitlisted (in order) and not accepted. A tie that the rules cannot break is sent to the committee for an explicit decision, recorded in the snapshot.
- The announcement opens at a configured date and time, not before, enforced on the server. Until then, no endpoint returns a result.
- Public result check by registration number and date of birth, rate limited so that data cannot be guessed; an unknown pair gets the same answer as a wrong one.
- A result page for the applicant with the status, the track, the position (if the school wants it shown) and the next steps.

**Re-registration**
- Accepted applicants must re-register before a deadline, uploading the documents the school requires for enrolment.
- Those who miss the deadline are dropped by a scheduled job at the exact time, and the seat goes to the next waitlisted applicant, who gets a shorter deadline. The chain continues until the quota is full or the waitlist is empty.
- A proof of re-registration is printed as a PDF with a verification code and a QR code that the school can check.
- An applicant who declines the seat can say so, which frees the seat immediately.

**Notifications**
- Email, and WhatsApp links or an adapter when enabled, for: account verification, document rejected, registration verified, announcement open, waitlist promoted and deadline reminders.
- Every message is queued and retried; a failed channel never blocks the flow, and the applicant can always see the same information in the portal.

**Reports and administration**
- Number of registrations per wave and track, verification progress, quota fill, ranking snapshot export (CSV and PDF) and an anomaly list (coordinates, duplicates, rejected documents).
- Import of the school's reference data (zones, school list) from CSV with a preview and per-row validation.
- Backups and an immutable audit log that can be filtered by user, action and date.

**Thesis documentation pack:** requirements specification, ERD, use cases, selection flow diagram, discussion of the distance and ranking algorithms, and test cases.

## Benefits

**For the student (thesis author):** an application with a selection algorithm that can be explained and tested, with documentation ready to defend.

**For the client:** fair, auditable ranking, orderly documents, and no spreadsheets. Every decision can be explained to a parent.

**For applicants:** a clear status at each step and results they can check themselves, without queueing at the school.

## Design reference

Follows `../../refrensi-design/web/landing-enerly-saas-nonprofit.png` for the applicant portal. What the image shows: a spacious white background, a navigation bar with centred links and an orange pill button ("Register"), a small announcement pill above the headline, a big two-line serif headline, a short paragraph, a large orange button with an arrow ("Schedule your demo today!"), a row of logos and a misty particle image at the bottom. Borrowed: a portal home with an announcement of the wave schedule, a serif headline, a single orange "Register" button and a row of tracks in place of the logos. The committee panel uses simple tables with the same accent. A style reference, not a copy.

## Architecture

```mermaid
flowchart LR
    A["Browser<br/>applicants, committee"] --> B["Laravel + Livewire"] --> C[("MySQL")]
    B --> D["Selection engine<br/>distance, score, ranking, quota"]
    B --> E["Job queue<br/>recompute, email, deadlines"]
    B --> F["File storage, DomPDF"]
    B --> G["Email / WhatsApp adapter"]
    H["Leaflet / OSM in the browser"] --> I["Home coordinates"] --> B
```

The selection engine is plain PHP classes with no framework dependency in the calculation, so distance, score and ranking can be unit tested and explained on their own.

## Tech stack

The committee uses laptops at school, while many applicants open it on phones over mobile networks. Campus environments and cheap hosting generally support PHP and MySQL, so it is easy to deploy and maintain.

| Layer | Technology | Why |
| --- | --- | --- |
| UI | Laravel Livewire with Blade | Dynamic interaction (staged form, live queue) without a separate SPA; light on phones. |
| Backend | Laravel (PHP) | Built-in validation, job queues, scheduler and access policies; common on campuses and cheap hosting. |
| Database | MySQL, one database per order | Widely available on cheap hosting; transactions and row locks for quota and ranking. Not multi-tenant. |
| Map | Leaflet with OpenStreetMap | Home marking without a paid map key. |
| Files | Private local storage on the server | Small load; files served only through an authorised route. |
| Queue and scheduler | Laravel database queue and scheduler | Ranking recompute, email and deadline jobs without a new service. |
| PDF | DomPDF | Registration and re-registration proofs. |
| Integration | Email or WhatsApp through an adapter | Can be switched off by configuration. |
| Tests | PHPUnit through Laravel, SQLite in memory for the starter tests | Repeatable and fast in CI. |

## Data model

Applicant, Registration, Track, Wave, Document, Verification, Certificate, ReportGrade, Coordinate, Distance, Ranking, RankingSnapshot, Quota, QuotaTransfer, Announcement, Reregistration, Notification, User, Role, AuditLog.

## Key flows

- **Registration:** `draft`, `submitted`, `in verification`, `verified` or `rejected` (re-upload returns to verification), `ranked`, `accepted`, `waitlisted` or `not accepted`, `re-registration`, `enrolled`; branches `dropped` after the deadline and `cancelled` by the applicant before closing.
- **Document:** `pending`, `accepted` or `rejected` with a reason, then `re-uploaded` back to `pending`.
- **Ranking:** `computed`, `reviewed` by the committee, `locked`, `announced`; a correction after locking creates a new snapshot with a note.
- **Waitlist promotion:** a seat frees (dropped, declined), the next waitlisted applicant is notified with a deadline, and the chain continues.
- **Announcement:** closed until the configured time; opening is itself an audited action.

## Security and reliability

- Children's personal data and documents are limited per role and checked on the server; files cannot be reached by a direct URL.
- Deadlines and quotas are enforced on the server; a locked ranking cannot be changed, only regenerated with a note.
- Rate limiting on the public result check and on login so data and passwords cannot be guessed.
- Uploads are validated by content type and size, stored outside the web root and renamed.
- Passwords are hashed; sessions are short and can be revoked; admin accounts can require a second factor.
- The audit log is append-only: coordinate, grade, track and status corrections, ranking lock, announcement.
- Ranking recompute is idempotent and runs in a transaction; a failure leaves the previous snapshot intact.
- Daily backup with retention, and a restore that is actually tested.

## Testing

- Unit tests for Haversine distance (including known city pairs and the same point), achievement score and weights, and every tie-break rule.
- Ranking with quotas, quota transfer, waitlist promotion chains and a tie the rules cannot break.
- A concurrency test of registrations and uploads near the deadline, and of two verifiers claiming the same document.
- The announcement cannot be opened early and returns nothing before the set time.
- Cross-role access tests for every role against every sensitive route, and file access without authorisation.
- Malicious and oversized files, and a file whose extension does not match its content.
- Repeating a ranking with the same inputs gives the same snapshot.
- Documented test cases for the defence.

## Development phases

1. Accounts, the registration form, draft saving and file upload.
2. Document verification and zoning-distance calculation.
3. Achievement and affirmation tracks, ranking, quotas and the announcement.
4. Re-registration, waitlist promotion, notifications, reports and audit.

## Customization

School name, logo, colours, school coordinates, tracks and quotas, achievement weights, tie-break rules, wave schedules, required documents per track, rejection reasons, notification templates and proof templates, through configuration, not by editing core code.

## Status

The project skeleton is installed and builds: a Laravel application with Livewire (`backend/`), passing starter tests and CI. Features are not implemented yet.

## Getting started

### Requirements

- PHP 8.4+ and Composer
- SQLite (default for development) or MySQL 8.4+ (production)

### Install and run

```bash
cd backend
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate
php artisan serve          # http://127.0.0.1:8000  (health check: /up)
```

For MySQL, set `DB_CONNECTION=mysql`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME` and `DB_PASSWORD` in `.env`, create the database, then run `php artisan migrate`.

### Tests

```bash
cd backend && php artisan test
```

### Deployment

Run the application with PHP-FPM behind Nginx and a MySQL database. Containerisation is done by hand on the VPS and is not part of this repository.

## Author

**Rizky Eka Haryadi**  
[GitHub](https://github.com/Rizky28eka) · [LinkedIn](https://www.linkedin.com/in/rizky28eka/) · [Portfolio](https://heyeka.io)
