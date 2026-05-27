# CinemaAccess (Hear and See – HAS Captions)

Live demo: https://staging.hearandsee.com.au/

CinemaAccess is a web app that helps people find **accessible cinema sessions** across Australia — including **Open Captions (OC)** and **Subtitled** sessions — by aggregating session data and making it searchable by movie, date, and location.

## Key Features

- **Browse accessible movies**: a movie catalogue with accessible session indicators.
- **Search & filter**: filter movies/sessions by title query, caption type, date, state, and cinema.
- **Movie details page**: see upcoming sessions, cinemas, and caption types for a single movie.
- **Cinemas & sessions listings**: dedicated pages for `/cinemas` and `/sessions`.
- **User accounts**: register/login, password reset, and a user dashboard.
- **Saved items & alerts**: save movies and manage dashboard alerts.
- **Admin dashboard**: manage site content and sessions via `/admin/*` routes.
- **Poster fallback**: optional TMDB integration for resolving missing poster URLs.
- **Spam protection**: Google reCAPTCHA support for auth and contact forms.

## Technologies Used

- **Backend**: PHP 8.2+, CakePHP 5.x
- **Database**: MySQL / MariaDB (schema SQL files included)
- **Dependency management**: Composer
- **Frontend**: Server-rendered CakePHP templates (HTML/CSS/JS)
- **External services (optional)**:
  - Google reCAPTCHA (login/register/contact)
  - TMDB API (poster lookup fallback)

## Setup / Installation (Local)

### Prerequisites

- PHP **8.2+**
- Composer
- MySQL or MariaDB

### Install dependencies

```bash
composer install
```

### Configure local settings

This project uses `config/app_local.php` for local overrides and credentials.

1. Copy the example config:

```bash
cp config/app_local.example.php config/app_local.php
```

2. Update database + service settings inside `config/app_local.php`:
   - **Datasources**: your local MySQL credentials (or set `DATABASE_URL`)
   - **Recaptcha**: `siteKey` and `secretKey` (optional)
   - **Tmdb**: `bearerToken` or `apiKey` (optional)
   - **Contact.adminEmail**: where contact form submissions should go (optional)

### Create the database schema

SQL schema files are provided under `config/schema/`. Import them into your database in this order (adjust as needed for your environment):

- `config/schema/users.sql`
- `config/schema/sessions.sql`
- `config/schema/event_scraper.sql`
- `config/schema/fit3048_event_only_addon.sql` (adds scraper tables; see file header notes)
- `config/schema/i18n.sql` (optional)

Example (MySQL):

```bash
mysql -u <user> -p <database_name> < config/schema/users.sql
mysql -u <user> -p <database_name> < config/schema/sessions.sql
mysql -u <user> -p <database_name> < config/schema/event_scraper.sql
mysql -u <user> -p <database_name> < config/schema/fit3048_event_only_addon.sql
```

### Run the app

```bash
bin/cake server -p 8765
```

Open `http://localhost:8765`.

## Visuals

- **Logo**: `webroot/img/hearandsee_logo.png`
- **UI screenshot/GIF (recommended)**: add a screenshot (e.g. `docs/screenshot.png`) and embed it here:

```md
![CinemaAccess homepage](docs/screenshot.png)
```

## Useful Routes (Quick Reference)

- **Home**: `/`
- **Movies**: `/movies` and `/movies/{slug}`
- **Cinemas**: `/cinemas`
- **Sessions**: `/sessions`
- **Auth**: `/login`, `/register`, `/reset-password/*`
- **Dashboard**: `/dashboard`
- **Admin**: `/admin/dashboard`, `/admin/content`, `/admin/sessions`
- **Contact**: `/contact`
