# ISET Clubs — Student Club Management

Web platform that centralises student-club life at **ISET de Zaghouan**: browse clubs, join them, apply to recruitment campaigns, register for events, leave feedback or a complaint, and let club leaders and administrators manage everything from role-based dashboards.

Built with **Symfony 7.4** (PHP 8.2), Doctrine ORM 3, MySQL and Twig, with a custom French interface.

[![PHP](https://img.shields.io/badge/PHP-8.2%2B-777BB4?logo=php&logoColor=white)](https://www.php.net)
[![Symfony](https://img.shields.io/badge/Symfony-7.4-000000?logo=symfony&logoColor=white)](https://symfony.com)
[![MySQL](https://img.shields.io/badge/MySQL-8-4479A1?logo=mysql&logoColor=white)](https://www.mysql.com)
[![Doctrine](https://img.shields.io/badge/Doctrine-ORM%203-FC6A3C)](https://www.doctrine-project.org)

---

## Features

### For students

- Browse active clubs and upcoming events.
- Register, log in and manage a profile.
- Join a club or leave it.
- Apply to a club's recruitment campaign (CV upload supported).
- Register for events and follow attendance status.
- Leave feedback after an event.
- Submit a complaint and follow its resolution status.
- Receive in-app notifications (single and "mark all as read").

### For club leaders (`ROLE_CHEF_CLUB`, `ROLE_PRESIDENT`, `ROLE_RESPONSABLE`)

- Create a club and submit it for approval.
- Manage members and assign club-level roles.
- Open or close recruitment campaigns and review applications.
- Create events, submit them for approval and manage participants.
- Track attendance and read event feedback.
- Dedicated dashboard per role (president, responsible, student).

### For administrators

- Dashboard with platform-wide statistics.
- Create users and assign roles.
- Moderate club creation requests (approve, reject, suspend).
- Moderate event publication requests.
- Review complaints and applications with status transitions.

---

## Roles and workflow

| Role | Access |
|---|---|
| `ROLE_USER` | Student area, clubs, events, profile |
| `ROLE_CHEF_CLUB` | Club management (inherits `ROLE_USER`) |
| `ROLE_RESPONSABLE` | Responsible dashboard |
| `ROLE_PRESIDENT` | President dashboard |
| `ROLE_ADMIN` | Admin area, user management, moderation |

```mermaid
stateDiagram-v2
    [*] --> pending
    pending --> active: admin approves
    pending --> rejected: admin rejects
    active --> suspended: admin suspends
    suspended --> active: admin reactivates
```

- **Club** statuses: `pending`, `active`, `rejected`, `suspended`.
- **Event** statuses: `pending`, `approved`, `rejected`.
- **Recruitment** statuses: `open`, `closed`.
- **Application** and **complaint** statuses start at `pending` and move through review.

---

## Stack

| Layer | Technology |
|---|---|
| Language | PHP 8.2+ |
| Framework | Symfony 7.4 |
| ORM | Doctrine ORM 3 + Migrations |
| Database | MySQL 8 (MariaDB works) |
| Templates | Twig 3, AssetMapper, Stimulus, Turbo |
| Security | Symfony Security, form login, CSRF tokens |
| Files | CV, club logo and event photo uploads under `public/uploads/` |
| Tests | PHPUnit 11 |

---

## Getting started

### Prerequisites

- PHP 8.2+ with `ctype`, `iconv`, `pdo_mysql`
- Composer 2
- MySQL 8 (or run the provided Docker Compose stack)

### 1. Install

```bash
git clone https://github.com/mouhibbenzina/gestion_des_clubs.git
cd gestion_des_clubs
composer install
cp .env.example .env
```

Edit `.env` and set your database credentials:

```env
DATABASE_URL="mysql://user:password@127.0.0.1:3306/gestion_club_iset?serverVersion=8.0.32&charset=utf8mb4"
```

Generate an application secret and put it in `.env.local`:

```bash
php -r "echo bin2hex(random_bytes(16)), PHP_EOL;"
```

```env
# .env.local — never committed
APP_SECRET=the-generated-value
```

### 2. Create the database

```bash
php bin/console doctrine:database:create
php bin/console doctrine:migrations:migrate
```

### 3. Run

```bash
symfony server:start        # or: php -S 127.0.0.1:8000 -t public
```

Open **http://127.0.0.1:8000**, register an account, then promote it if needed:

```bash
php bin/console app:user:promote you@example.com ROLE_ADMIN
```

> The command name depends on your Symfony version; alternatively update the `roles` column directly in the `user` table.

### Docker (optional)

A `compose.yaml` is included for local services:

```bash
docker compose up -d
```

---

## Project structure

```text
gestion_des_clubs/
├── assets/                 # Stimulus controllers, styles, images
├── config/                 # packages, routes, security
├── migrations/             # Doctrine migrations
├── public/
│   ├── index.php
│   └── uploads/            # cv, logos, event photos (git-ignored content)
├── src/
│   ├── Controller/         # Admin, Club, Evenement, Candidature, ...
│   ├── Entity/             # User, Club, ClubMember, Evenement, ...
│   └── Repository/
├── templates/              # Twig views per domain
├── tests/
└── composer.json
```

### Main domains

`User`, `Club`, `ClubMember`, `Evenement`, `Participation`, `Recrutement`, `Candidature`, `Feedback`, `Reclamation`, `Notification`.

---

## Routes overview

| Area | Prefix | Examples |
|---|---|---|
| Public | `/` | home, club list, event list |
| Auth | `/login`, `/register`, `/logout` | form login, registration |
| Student | `/etudiant`, `/participation`, `/profile` | dashboard, registrations, profile |
| Clubs | `/club` | show, join, leave, manage, recruitment |
| Events | `/evenement` | show, new, edit, participants |
| Applications | `/candidature` | apply, review, status |
| Feedback | `/feedback` | submit and list |
| Complaints | `/reclamation` | submit, status |
| Notifications | `/notifications` | read, read-all |
| Admin | `/admin` | users, roles, pending clubs/events |
| Dashboards | `/president`, `/responsable` | role-specific views |

---

## Security notes

- `.env`, `.env.dev` and `.env.test` are **not** committed; only `.env.example` is.
- Passwords are hashed by Symfony's password hasher.
- Forms are protected by CSRF tokens.
- Uploaded files live outside version control; validate MIME types and sizes in production.
- Restrict `public/uploads/` execution and back it up separately.

---

## Tests

```bash
php bin/phpunit
```

---

Academic project — ISET de Zaghouan, 2025–2026.
