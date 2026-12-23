# Architecture

CyberFit is a classic server-rendered PHP application with small AJAX endpoints for dynamic behaviour. There is no framework and no build step: the browser loads HTML and CSS, and JavaScript only handles interactive parts such as filters and async actions.

## Request flow

```text
Browser
  |
  |  HTTP request
  v
public/index.php  ->  public/php/main_pages/<role>/<page>.php
  |
  |  database/config.php  (bootstrap)
  |    - security headers and HTTPS redirect
  |    - hardened session (HttpOnly, Secure, SameSite)
  |    - Composer autoloader and CSRF helper
  |    - PDO SQLite connection, migrations and seed
  v
HTML response
```

AJAX calls from the pages go to small scripts under `public/php/ajax/`, which reuse the same bootstrap and return JSON.

## Layers

- **Bootstrap:** `database/config.php` is required by every page. It applies security headers, starts the session, loads the autoloader and CSRF helper, and connects to SQLite. It also runs idempotent migrations and seeds the database when it is empty.
- **Pages:** `public/php/main_pages/` is organised by role: `all_users/`, `members/`, `trainers/` and `admins/`. Each page handles its own request, queries the database through PDO and renders HTML.
- **Endpoints:** `public/php/ajax/` holds the small JSON endpoints used by the pages (enroll, reserve, book, toggle favourite, manage the catalog, and so on).
- **Shared includes:** `public/php/includes/` holds the CSRF helper and the navigation bar.

## Data model

The schema is normalised to Boyce-Codd Normal Form. The main tables are:

- **Accounts:** `User`, and the role tables `Member`, `Trainer` and `Admin`, which reference a user.
- **Plans and skills:** `PlanTier`, `Specialization`, `Certification`, `TrainerSpecialization`.
- **Catalog and schedule:** `ClassCatalog`, `ClassSession`, `ClassEnrollment`, `ClassWaitlist`, `IndividualSession`.
- **Gym:** `Equipment`, `EquipmentUsageLog`.
- **Engagement:** `Review`, `MemberFavourite`.

`ClassSession` references a catalog entry and a trainer and carries the start and end times and a capacity, so enrollment can be bounded by capacity. `ClassWaitlist` mirrors enrollments for full classes. `IndividualSession` models personal training bookings between a member and a trainer.

## Security model

Security was a first-class concern and is documented in [quality.md](./quality.md). In short:

- Every query uses PDO prepared statements, which removes SQL injection.
- Every state-changing request carries a CSRF token validated on the server.
- Output is escaped before it reaches the page, and rich text is sanitised with HTMLPurifier, which prevents stored XSS.
- Sessions use HttpOnly, Secure and SameSite cookies, and responses set strict security headers.
- File uploads and paths are validated to prevent path traversal.

## Design notes

- The self-provisioning database keeps setup to a single command, which is useful for demos and for the CI smoke test.
- AJAX endpoints return JSON and reuse the same bootstrap, so validation and authentication stay consistent across the app.
