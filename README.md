# Ticko
Ticko is a web-based IT Helpdesk and Ticket Management System that enables employees to report IT issues and allows IT Support teams to manage, assign, and resolve support tickets efficiently.

## So funktioniert es

**Mitarbeiter** melden ein IT-Problem als Ticket (Kategorie und Priorität wählen,
Problem beschreiben) und verfolgen den Status unter „Meine Tickets“.
**IT-Support** sieht alle Tickets in der IT-Queue, übernimmt sie, antwortet mit
Kommentaren und internen Notizen und setzt den Status bis „Gelöst“.
**Admin** verwaltet Benutzer und Kategorien und behält die Übersicht.
Ausführliche Anleitung: [docs/Benutzerhandbuch.md](docs/Benutzerhandbuch.md)

### Screenshots

![Ticko Dashboard des IT-Supports](docs/screenshots/dashboard.jpg)

*Dashboard: offene, kritische und nicht zugewiesene Tickets auf einen Blick.*

![Ticko IT-Queue](docs/screenshots/ticket-queue.jpg)

*IT-Queue: alle Tickets mit Priorität und Status.*

![Ticko Anmeldung](docs/screenshots/login.jpg)

*Anmeldung mit Demo-Konto (siehe Installation unten).*

## Requirements

- PHP 8.1 or newer (tested with XAMPP 8.2: PHP 8.2, MariaDB 10.4)
- MySQL 8 or MariaDB 10.4+

## Installation (local)

One step, like before – `install.php` sets everything up:

1. Copy the project to `C:\xampp\htdocs\ticko` and start **Apache** and **MySQL** in XAMPP.
2. Open **`http://localhost/ticko/install.php?mode=install`**
   - creates `config/config.php` automatically from `config/config.example.php` (if missing),
   - creates the database `ticko` with 9 tables and demo data.
3. Click **„Zur Anmeldung“** (or open `http://localhost/ticko/public/login.php`) and log in with a demo account –
   e-mail addresses and the shared demo password are in the comment at the top of `install.php` (local use only).
4. Delete or rename `install.php` afterwards.

Opening the app before installing shows a page *„Ticko ist noch nicht eingerichtet“* with a button that starts the installation.

**Without XAMPP's Apache (PHP built-in server)** – run in the project folder:

```
php install.php install
php -S 127.0.0.1:8000 -t public
```

then open `http://127.0.0.1:8000/login.php`.

**Notes**
- Different database login (not `root` without password)? Adjust `config/config.php` and run the installation again.
- `mode=reinstall` (or `php install.php reinstall`) deletes the existing `ticko` database and rebuilds it – needed after pulling a version with database changes (e.g. table `ticket_gelesen` in 0.9.0). Alternative: phpMyAdmin → *Import* → `database/ticko_install.sql`.
- `config/config.php` holds the credentials and is never committed (`.gitignore`).

## Documentation

- `docs/Benutzerhandbuch.md` – user guide: what each role (employee, IT support, admin) can do
- `docs/Ticko_Datenbank-Handbuch_DE-FA.pdf` – database handbook (German/Persian), `docs/ER-Diagramm.png`
- `docs/Anforderungen.md`, `docs/Projektphasen.md` – requirements and project phases
- `tests/last/LIESMICH.md` – load test with Apache JMeter (profiles for 10 / 50 / 100 / 1000 users)
- `tests/werkzeuge/LIESMICH.md` – automated checks: all pages & roles, accessibility tree, responsive overflow, Core Web Vitals, CSS regression

## Project structure

```
Ticko/
├── public/              Web root – the only folder the web server exposes
│   ├── *.php            Pages (login, dashboard, queue, ticket, admin, legal, 404)
│   ├── css/ js/ fonts/ img/
│   ├── .htaccess        Apache: caching, gzip, custom 404
│   └── robots.txt       Internal system – not indexed
├── includes/            Shared page parts: header, navigation, footer
├── src/                 Application logic: bootstrap, DB (PDO), auth, CSRF, helpers,
│                        unread counters, log retention
├── config/              config.example.php (template) – config.php is created by install.php, never committed
├── database/            schema.sql, seed.sql, ticko_install.sql (alternative to install.php)
├── docs/                User guide, requirements, ER diagram, database handbook
├── tests/last/          JMeter load test
├── tests/werkzeuge/     Automated checks (Python + Node, no dependencies)
└── install.php          One-step installation (config + database + demo data)
```

## Security & quality (summary)

- PDO prepared statements only, output escaped with `htmlspecialchars`, CSRF tokens on every form
- Passwords: Argon2id, minimum 15 characters (NIST SP 800-63B); login lock after 5 failed attempts
- Role checks on the server for every page; employees can only open their own tickets
- Security headers (CSP without `unsafe-inline`, X-Frame-Options, nosniff, Referrer-Policy), `noindex`
- WCAG 2.2 AA: keyboard, screen reader labels, contrast, reduced motion, pause animations
- GDPR: no external services, automatic log retention (see `src/aufraeumen.php`), legal pages
