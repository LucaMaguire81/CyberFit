# CyberFit

[![CI](https://github.com/LucaMaguire81/CyberFit/actions/workflows/ci.yml/badge.svg)](https://github.com/LucaMaguire81/CyberFit/actions/workflows/ci.yml)
[![License: MIT](https://img.shields.io/badge/License-MIT-blue.svg)](./LICENSE)

A gym management web application: members book classes and personal training, trainers manage their schedule, and admins run the catalog.

> Team project for the Web Languages and Technologies course at FEUP (LEIC, 2026), built by a team of three. Plain PHP, SQLite and vanilla JavaScript, no framework.

## Screenshots

![CyberFit landing page, member reservations, trainer dashboard and admin dashboard](./assets/hero.png)

![CyberFit personal training booking, equipment, admin class catalog and login](./assets/gallery.png)

## Overview

CyberFit is a full web application for running a fitness center. It has three roles. Members browse the class schedule, enroll and cancel enrollments, book personal training, reserve equipment and leave reviews. Trainers manage their profile and class schedule and see analytics for their classes. Admins manage members, trainers, the class catalog and the equipment, and get gym-wide metrics.

The project was built from scratch with no framework, so it doubles as a study of the core web stack: request handling, sessions, authentication, a relational schema and SQL, the HTTP API between the pages and the server, and the security concerns that come with all of it.

## Features

- **Accounts:** register, log in and out, and edit a profile (name, username, password, profile photo).
- **Members:** browse and filter classes by type, trainer, day and time, enroll and cancel subject to capacity, join a waitlist when a class is full, view trainer profiles, check equipment availability, reserve equipment by time slot, book personal training, choose a membership plan, favourite classes and leave ratings and reviews.
- **Trainers:** manage a public profile (bio, specializations, certifications), view their class rosters, manage their schedule and see a class analytics dashboard.
- **Admins:** manage members and trainers (create, update, deactivate), manage the class catalog and assign trainers, manage equipment, promote a user to admin, and see a gym-wide analytics dashboard.
- **Extras:** equipment reservation, personal training bookings, class waitlist, favourite classes, and admin and trainer analytics dashboards.

## Tech stack

- **Backend:** PHP 8 with PDO, SQLite.
- **Frontend:** HTML5, CSS3, vanilla JavaScript.
- **Security:** prepared statements, CSRF tokens, output escaping, HTMLPurifier, hardened session cookies and security headers.
- **Tooling:** Composer and a GitHub Actions CI that lints and smoke-tests the app.

## Getting started

```bash
cd public
php -d extension=pdo_sqlite -d extension=sqlite3 -S localhost:9000
```

Then open `http://localhost:9000`. The SQLite database is created and seeded with test data automatically on the first request.

## Test credentials

- **Admin:** `admin` / `p4s5w0rd`
- **Member:** `member` / `1234`
- **Trainer:** `trainer` / `1234`
- **Member and trainer:** `carlos.m` / `1234` and `mariana.l` / `1234`

## Architecture

![CyberFit class diagram](./docs/LTW_Class_diagram.svg)

The app is plain PHP: each page is a script that bootstraps the shared configuration (session, security headers, database, CSRF), renders HTML and talks to the server through small AJAX endpoints under `public/php/ajax/`. All database access uses PDO with prepared statements. See [docs/architecture.md](./docs/architecture.md) for the layers and the data model.

## Team

CyberFit was built by three students at FEUP:

- [@LucaMaguire81](https://github.com/LucaMaguire81) (me)
- [@Pedro0605](https://github.com/Pedro0605)
- [@Nosh4dow](https://github.com/Nosh4dow)

## My role

I contributed the largest share of the project, focused on:

- **Security:** the hardening work that protects the site against SQL injection, XSS, CSRF and path traversal (prepared statements, output escaping, CSRF tokens, secure sessions and headers).
- **Admin area:** the admin dashboard to view users, edit profiles, promote users to admin and delete accounts.
- **Profiles:** the member and trainer profile pages, the profile picture upload and the profile edit flow.
- **Accounts:** the login, signup and logout flows and the shared configuration module.
- **Site:** the About Us page, the project logo, the membership plan selection and several rounds of bug fixing, CSS validation and folder organisation.

See [docs/my-contributions.md](./docs/my-contributions.md) for the full breakdown.

## Design decisions and trade-offs

- **No framework:** writing plain PHP makes every line explainable, at the cost of doing routing, sessions and security by hand.
- **PDO with prepared statements:** the main defence against SQL injection, applied consistently in every query.
- **CSRF tokens on state-changing requests:** forms and AJAX calls carry a token, which blocks cross-site requests that mutate data.
- **Output escaping plus HTMLPurifier:** user content is escaped on output, and rich text is sanitised, to prevent stored XSS.
- **Self-provisioning database:** the app runs idempotent migrations and seeds test data on the first request, so it starts with a single command and no setup.

## Documentation

- [Architecture](./docs/architecture.md): layers, data model and security model.
- [Features](./docs/features.md): a tour of the main flows.
- [My contributions](./docs/my-contributions.md): what I built, by area.
- [Quality](./docs/quality.md): security measures and the CI pipeline.

## Repository layout

```text
.
├── public/
│   ├── index.php            # entry point
│   ├── css/ js/ images/
│   └── php/
│       ├── main_pages/      # pages per role (all_users, members, trainers, admins)
│       ├── ajax/            # server endpoints used by the pages
│       └── includes/        # shared CSRF helper and navigation
├── database/                # schema, seed and bootstrap configuration
├── docs/                    # diagrams and documentation
└── vendor/                  # Composer dependencies (HTMLPurifier)
```

## License

Released under the MIT License. See [LICENSE](./LICENSE).
