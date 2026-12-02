# Ticko – Anforderungsdefinition

Gruppe Ticko · Elhameh Zendehdel Baher, Hamid Khadir · Agiles Web-Programmierprojekt · Stand 24.11.2026

## 1. Projektüberblick

Ticko ist ein internes Ticketsystem für Unternehmen (PHP + MySQL, erste Projektidee): Mitarbeiter melden IT-Probleme als Ticket, der IT-Support bearbeitet sie, der Admin verwaltet Benutzer und Kategorien.

| Rolle (DB-Wert) | Hauptaufgabe |
|---|---|
| Mitarbeiter (employee) | Tickets erstellen und verfolgen |
| IT-Support (support) | Tickets übernehmen, beantworten, lösen |
| Admin (admin) | Benutzer, Kategorien, Gesamtüberblick |

Team: Elhameh Zendehdel Baher (Person A: Benutzer, Sicherheit, Dashboards) · Hamid Khadir (Person B: Ticket-Workflow). Rollen PO / Scrum Master noch festlegen.

Nicht in v1.0 (Won't): Dateianhänge, dynamische Rechteverwaltung, Passwort-Reset durch Admin, E-Mail-Versand.

## 2. Pflichtanforderungen des Dozenten

Alle Pflichtpunkte sind durch Ticko abgedeckt; offen ist nur die Abstimmung zu Registrierung und Gruppengröße.

| Vorgabe | Umsetzung in Ticko |
|---|---|
| Mind. 6–7 Seiten | 8 Seiten (Abschnitt 4) |
| Benutzerregistrierung | Admin legt Konten an, Pflicht-Passwortwechsel beim 1. Login |
| 4–5 verbundene Tabellen | 6 Kerntabellen + 2 Sicherheitstabellen (Abschnitt 5) |
| SELECT, INSERT, UPDATE, DELETE | Ticket-Liste, Ticket erstellen, Status ändern, Kategorie löschen |
| Zusatzfunktion | Ticket-Workflow mit Queue, Filter, Suche |
| HTML, CSS, JS / PHP / MySQL / XAMPP | genau dieser Stack |
| Includes (Header, Footer, Navigation, DB) | header.php, footer.php, nav.php, db.php |
| Kommentare im Code | Kommentar je Datei und Funktion |
| Web-Sicherheit | 14 Maßnahmen S1–S14 (Abschnitt 6), eigene Folie im Vortrag |
| Agil, Trello, GitHub | 3 Sprints, Trello-Board, ein Repo |

> **WICHTIG:** Offene Fragen an den Dozenten: Ist „Registrierung durch Admin“ als Benutzerregistrierung akzeptiert? Ist ein Zweierteam mit reduziertem Umfang erlaubt?

## 3. Funktionale Anforderungen

22 Anforderungen: 17 Must, 3 Should, 2 Could. Must zuerst, Should/Could nur bei Restzeit.

| ID | Anforderung | Rolle | Prio | Sprint | Wer |
|---|---|---|---|---|---|
| F01 | Login / Logout mit Session | alle | Must | 1 | A |
| F02 | Zugriffskontrolle für 3 Rollen (RBAC) | alle | Must | 1 | A |
| F03 | Admin legt Benutzer an (Name, E-Mail, Rolle, Initialpasswort) | Admin | Must | 1 | A |
| F04 | Ticket erstellen (Betreff, Beschreibung, Kategorie, Priorität) | Mitarbeiter | Must | 1 | B |
| F05 | Meine Tickets (nur eigene, neueste zuerst) | Mitarbeiter | Must | 1 | B |
| F06 | Ticketdetails mit Verlauf | alle | Must | 1 | B |
| F07 | Eingabevalidierung und Fehlermeldungen | alle | Must | 1 | A+B |
| F08 | IT-Queue mit Filtern (Alle, Offen, Nicht zugewiesen, Mir zugewiesen, Kritisch, Gelöst) | Support, Admin | Must | 2 | B |
| F09 | Statuswechsel nur auf erlaubten Wegen (Open → In Progress → Waiting → Resolved → Closed) | Support | Must | 2 | B |
| F10 | „Mir zuweisen“, keine doppelte Zuweisung | Support | Must | 2 | B |
| F11 | Priorität ändern (inkl. Kritisch) | Support, Admin | Must | 2 | B |
| F12 | Antworten beider Seiten + interne Notizen (nur IT/Admin) | alle | Must | 2 | B |
| F13 | Lösung beim Schließen erfassen; Historie automatisch | Support | Must | 2 | B |
| F14 | Benutzerverwaltung: Liste, bearbeiten, Rolle, aktivieren/deaktivieren | Admin | Must | 2 | A |
| F15 | Kategorienverwaltung: anlegen, bearbeiten, löschen | Admin | Must | 2 | A |
| F16 | Rollenbasiertes Dashboard (gesamt, offen, kritisch, nicht zugewiesen) | alle | Must | 3 | A |
| F17 | Passwort ändern, Pflicht beim ersten Login | alle | Must | 3 | A |
| F18 | Suche mit Berechtigungsfilter | alle | Should | 3 | B |
| F19 | Anderem Techniker zuweisen | Support, Admin | Should | 3 | B |
| F20 | Benutzerinfos im Ticket anzeigen | Support | Should | 3 | B |
| F21 | Benachrichtigungen in der Anwendung | alle | Could | 3 | A |
| F22 | Einfacher Report (Diagramm) + Aktivitätsprotokoll-Ansicht | Admin | Could | 3 | A |

## 4. Seiten

| \# | Seite | Rolle | Anforderungen |
|---|---|---|---|
| 1 | Login + Passwort ändern | alle | F01, F17 |
| 2 | Dashboard | alle | F16, F21 |
| 3 | Ticket erstellen | Mitarbeiter | F04, F07 |
| 4 | Meine Tickets | Mitarbeiter | F05, F18 |
| 5 | Ticketdetails + Verlauf | alle | F06, F09–F13, F19, F20 |
| 6 | IT-Queue mit Filtern | Support, Admin | F08, F18 |
| 7 | Benutzerverwaltung | Admin | F03, F14, F22 |
| 8 | Kategorienverwaltung | Admin | F15 |

## 5. Datenbank

Neun Tabellen in 3NF (7 Kern + 2 Sicherheit); tickets ist das Zentrum und verweist auf Benutzer und Kategorie. Seit Version 0.9.0 ergänzt: ticket_gelesen.

| Tabelle | Wichtige Spalten | Beziehung |
|---|---|---|
| roles | id, name (employee / support / admin) | 1 : n users |
| users | id, role_id, name, email (unique), password_hash, is_active, must_change_password, created_at | n : 1 roles |
| categories | id, name, description | 1 : n tickets |
| tickets | id, user_id, assigned_to (NULL), category_id, subject, description, priority, status, resolution, created_at, updated_at | n : 1 users, categories |
| comments | id, ticket_id, user_id, message, is_internal, created_at | n : 1 tickets, users |
| ticket_history | id, ticket_id, user_id, old_status, new_status, changed_at | n : 1 tickets, users |
| ticket_gelesen | user_id + ticket_id (zusammengesetzter PK), gelesen_am – für „neu“ / ungelesene Nachrichten | n : 1 users, tickets |
| login_attempts | id, email, ip, attempted_at, success (für S7) | – |
| activity_log | id, user_id (NULL), action, ip, created_at (für S11) | n : 1 users |

CRUD für die Präsentation: SELECT Meine Tickets · INSERT Ticket erstellen · UPDATE Status ändern · DELETE Kategorie löschen (nur ohne Tickets).

## 6. Sicherheit

Sicherheit folgt OWASP Top 10:2025, OWASP ASVS 5.0 und NIST SP 800-63B-4; alle Punkte sind Must und kommen auf eine eigene Folie der Abschlusspräsentation.

| ID | Anforderung | Maßnahme |
|---|---|---|
| S1 | Keine SQL Injection | Nur PDO Prepared Statements, ERRMODE_EXCEPTION, EMULATE_PREPARES aus |
| S2 | Sichere Passwörter (NIST 800-63B-4) | password_hash(PASSWORD_ARGON2ID); min. 15 Zeichen, max. ≥ 64; keine Zwangsregeln (Ziffer/Sonderzeichen); Leerzeichen und Umlaute erlaubt; Blockliste häufiger Passwörter; Einfügen erlaubt |
| S3 | Kein XSS | Jede Ausgabe mit htmlspecialchars($s, ENT_QUOTES, 'UTF-8'); in JS textContent statt innerHTML |
| S4 | Kein CSRF | Zufälliges Token (random_bytes) in jedem POST-Formular, Prüfung mit hash_equals; ändernde Aktionen nie per GET |
| S5 | Zugriffskontrolle (Deny by default) | Rolle nur aus Session/DB, nie aus Formular; auf jeder Seite serverseitig geprüft; Besitzprüfung bei jeder Ticket-ID (IDOR); interne Notizen per SQL ausgefiltert |
| S6 | Sichere Session | session_regenerate_id(true) nach Login; Cookie HttpOnly, Secure, SameSite=Lax; Timeout nach 30 Min Inaktivität; Logout zerstört Session; deaktivierte Benutzer sofort ausgeloggt |
| S7 | Schutz vor Passwort-Raten | Einheitliche Meldung „E-Mail oder Passwort falsch“; nach 5 Fehlversuchen 15 Min Sperre (Tabelle login_attempts) |
| S8 | Erster Login | Bis zum Passwortwechsel ist nur die Seite „Passwort ändern“ erreichbar |
| S9 | Sichere Konfiguration | DB-Zugangsdaten in config.php außerhalb von htdocs bzw. .env (in .gitignore, .env.example im Repo); eigener DB-Benutzer mit minimalen Rechten statt root; display_errors=Off; declare(strict_types=1) |
| S10 | Fehler sicher behandeln | Fail secure (bei Fehler Zugriff verweigern); Nutzer sieht allgemeine Meldung, Details nur im error_log |
| S11 | Sicherheitsprotokoll | Login ok/fehlgeschlagen, Passwortwechsel, Rollenänderung, Deaktivierung mit Zeit, Benutzer, IP – ohne Passwörter, Zeilenumbrüche entfernt |
| S12 | Eingaben serverseitig prüfen | Allowlist für Status, Priorität, Kategorie-ID; Längen: Betreff ≤ 150, Beschreibung ≤ 5000 Zeichen; E-Mail mit filter_var |
| S13 | Sicherheits-Header | CSP: default-src 'self'; object-src 'none'; frame-ancestors 'none'; dazu X-Content-Type-Options: nosniff, Referrer-Policy; keine Inline-Skripte (addEventListener) |
| S14 | Datenschutz (DSGVO) | Nur nötige Daten (Name, E-Mail, Rolle); Schriften und Icons lokal, keine externen CDNs oder Tracker; kurzer Datenschutzhinweis im Footer |

## 7. Benutzerfreundlichkeit und Qualität

| ID | Anforderung | Umsetzung |
|---|---|---|
| N1 | Responsive | Nutzbar ab 360 px; Raster 4/8/12 Spalten; Abstände im 8-px-Raster |
| N2 | Barrierefreiheit WCAG 2.2 AA | Kontrast Text ≥ 4.5:1, Bedienelemente/Fokus ≥ 3:1; sichtbarer Fokus; alles per Tastatur; Klickziele ≥ 24×24 px (Ziel 44) |
| N3 | Farbe nie allein | Status und Priorität als Badge mit Text + Icon, nicht nur Farbe |
| N4 | Formulare | Label über dem Feld; autocomplete (email, current-password, new-password); Fehler am Feld mit Lösungshinweis; Eingaben bleiben erhalten; Button nach Klick gesperrt |
| N5 | Zustände jeder Seite | Leer (z. B. „Noch keine Tickets“ + Button), Fehler, Erfolg (Bestätigung mit Ticketnummer) |
| N6 | Klare Aktionen | Eine Primäraktion pro Seite; Löschen/Deaktivieren nur mit Bestätigung und nicht neben harmlosen Buttons |
| N7 | Sprache der Nutzer | Status-Labels auf Deutsch („Offen“, „In Bearbeitung“, „Wartend“, „Gelöst“, „Geschlossen“) statt DB-Werten |
| N8 | Codequalität | PSR-12, Kommentare je Datei/Funktion, Includes, keine Duplikate |
| N9 | Startbar | README: Start mit XAMPP + SQL-Import in unter 10 Minuten; Testkonten für alle 3 Rollen |
| N10 | Versionierung | GitHub, kleine Commits, früh und regelmäßig mergen |

## 8. User Stories mit Akzeptanzkriterien

#### US1 (F01) · Sprint 1

Als Benutzer möchte ich mich einloggen, damit ich nur meine Funktionen sehe.

Akzeptanzkriterien: Falsche Daten → einheitliche Meldung, nach 5 Fehlversuchen Sperre (S7); nach Login Weiterleitung zum Dashboard der Rolle; Logout beendet Session.

#### US2 (F03) · Sprint 1

Als Admin möchte ich Benutzer anlegen, damit Kollegen Ticko nutzen können.

Akzeptanzkriterien: E-Mail eindeutig; Rolle Pflicht; Passwort mit Argon2id gehasht; Passwortwechsel beim 1. Login (S8).

#### US3 (F04) · Sprint 1

Als Mitarbeiter möchte ich ein Ticket erstellen, damit mein IT-Problem gelöst wird.

Akzeptanzkriterien: Betreff und Beschreibung Pflicht; Status startet mit „Open“; Ticketnummer wird angezeigt.

#### US4 (F05) · Sprint 1

Als Mitarbeiter möchte ich meine Tickets sehen, damit ich den Status verfolgen kann.

Akzeptanzkriterien: Nur eigene Tickets; neueste zuerst; keine Tickets → „Noch keine Tickets“.

#### US5 (F08, F10) · Sprint 2

Als IT-Support möchte ich offene Tickets filtern und übernehmen, damit nichts liegen bleibt.

Akzeptanzkriterien: Filter liefern richtige Menge; „Mir zuweisen“ nur bei nicht zugewiesenen Tickets; danach „In Progress“.

#### US6 (F12, F13) · Sprint 2

Als IT-Support möchte ich antworten, intern notieren und lösen, damit der Fall dokumentiert ist.

Akzeptanzkriterien: Interne Notiz für Mitarbeiter unsichtbar; „Resolved“ nur mit Lösungstext; jeder Statuswechsel in der Historie.

## 9. Definition of Done

- [ ] Akzeptanzkriterien erfüllt und von der anderen Person getestet
- [ ] Code kommentiert, PSR-12, Includes genutzt
- [ ] Sicherheitsregeln S1–S14 eingehalten, Seite mit fremder Ticket-ID getestet
- [ ] Leer-, Fehler- und Erfolgszustand vorhanden, per Tastatur bedienbar
- [ ] In main auf GitHub gemergt, läuft unter XAMPP
- [ ] Desktop und Handy geprüft
- [ ] Trello-Karte nach „Done“ verschoben
- [ ] Beide können den Code im Abschlussgespräch erklären
