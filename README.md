# Ticko
Ticko is a web-based IT Helpdesk and Ticket Management System that enables employees to report IT issues and allows IT Support teams to manage, assign, and resolve support tickets efficiently.

## Requirements

- PHP 8.1 or newer (tested with XAMPP 8.2: PHP 8.2, MariaDB 10.4)
- MySQL 8 or MariaDB 10.4+

## Installation (local)

1. **Create your config file** – it holds the database credentials and is not in the repository (`.gitignore`):

   ```
   copy config\config.example.php config\config.php        (Windows CMD)
   cp config/config.example.php config/config.php            (Git Bash / macOS / Linux)
   ```

   Open `config/config.php` and set `DB_HOST`, `DB_NAME`, `DB_USER`, `DB_PASS`.
   With a default XAMPP setup (`root`, empty password) the example values already work.

   > If you see *„config/config.php fehlt“*, this step is missing.

2. **Create the database** (9 tables + demo data) – choose one:
   - Open `http://localhost/ticko/install.php?mode=install`
     (`mode=reinstall` deletes the existing `ticko` database and rebuilds it), **or**
   - phpMyAdmin → *Import* → `database/ticko_install.sql`.

   After pulling a new version with database changes (e.g. the table `ticket_gelesen` in 0.9.0), rebuild or import again.
   Delete or rename `install.php` after the installation.

3. **Start the app** – either put the project into `C:\xampp\htdocs\ticko` and open
   `http://localhost/ticko/public/login.php`, or use PHP's built-in server from the project folder:

   ```
   php -S 127.0.0.1:8000 -t public
   ```

   then open `http://127.0.0.1:8000/login.php`.

4. **Log in** with a demo account – the e-mail addresses and the shared demo password are listed in the comment at the top of `install.php` (local use only).

## Documentation

- `docs/Benutzerhandbuch.md` – user guide: what each role (employee, IT support, admin) can do
- `docs/Ticko_Datenbank-Handbuch_DE-FA.pdf` – database handbook (German/Persian), `docs/ER-Diagramm.png`
- `docs/Anforderungen.md`, `docs/Projektphasen.md` – requirements and project phases
