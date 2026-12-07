# Ticko – Projektphasen und Zeitplan

Die Phasen folgen dem Software-Lebenszyklus (Analyse → Entwurf → Implementierung → Test → Auslieferung). In Scrum werden Implementierung und Test in jedem Sprint wiederholt; Analyse und Entwurf werden im Backlog Refinement verfeinert.

## Überblick

| Phase | Zeitraum | Ergebnis |
|---|---|---|
| 0\. Initiierung | 23.–24.11. | Team, Ziel und Werkzeuge stehen. |
| 1\. Anforderungsanalyse | 24.–25.11. | priorisiertes Product Backlog. |
| 2\. Entwurf | 25.–26.11. | Bauplan, den beide verstehen und erklären können. |
| 3\. Implementierung in 3 Sprints | 26.11.–09.12. | nach jedem Sprint ein lauffähiges Inkrement. |
| 4\. Test und Qualitätssicherung | laufend, Schwerpunkt 07.–09.12. | Testprotokoll, keine offenen kritischen Fehler. |
| 5\. Auslieferung und Abgabe | 08.–11.12. | vollständige, pünktliche Abgabe. |
| 6\. Präsentation und Abschlussgespräch | 10./11.12. | sichere Präsentation, Fachfragen beantwortet. |

> **WICHTIG:** Feste Termine: Folien v1 09.12. 12:00 · Abgabe 11.12. 00:00 · Folien final 11.12. 11:59 · Präsentation 10./11.12.

### Phase 0: Initiierung · 23.–24.11.

- Gruppe, Mitglieder und Projektidee an den Dozenten senden
- Rollen festlegen: Product Owner, Scrum Master, beide Entwickler
- Trello-Board (To Do / Doing / Done) anlegen, Link senden
- GitHub-Repository mit README, .gitignore, .env.example anlegen
- Offene Fragen klären: Registrierung durch Admin, Zweierteam

**Ergebnis:** Team, Ziel und Werkzeuge stehen.

### Phase 1: Anforderungsanalyse · 24.–25.11.

- Anforderungsdefinition fertig (F01–F22, S1–S14, N1–N10)
- Jede Anforderung als User Story mit Akzeptanzkriterien auf eine Trello-Karte
- Priorisierung MoSCoW und Aufwand S/M/L; Product Backlog geordnet
- Definition of Done gemeinsam beschließen

**Ergebnis:** priorisiertes Product Backlog.

### Phase 2: Entwurf · 25.–26.11.

- ER-Diagramm (8 Tabellen, 3NF) und SQL-Skript schema.sql + seed.sql *(Stand 0.9.0: 9 Tabellen, ticket_gelesen ergänzt)*
- Zustandsdiagramm der Tickets (Open → In Progress → Waiting → Resolved → Closed)
- Berechtigungsmatrix Rolle × Seite × Aktion
- Sitemap und Wireframes der 8 Seiten (Graustufen, echte Inhalte)
- Ordnerstruktur, Namenskonventionen, Farb- und Schriftvariablen (Kontrast AA)
- Sicherheitskonzept S1–S14 in den Code-Rahmen einbauen (db.php, auth.php, csrf.php)

**Ergebnis:** Bauplan, den beide verstehen und erklären können.

### Phase 3: Implementierung in 3 Sprints · 26.11.–09.12.

- Sprint 1 (bis 28.11.): Login/Logout, RBAC, Benutzer anlegen, Ticket erstellen, Meine Tickets, Details – F01–F07
- Sprint 2 (30.11.–04.12.): IT-Queue, Status-Workflow, Zuweisen, Antworten, Notizen, Lösung, Benutzer- und Kategorienverwaltung – F08–F15
- Sprint 3 (07.–09.12.): Dashboards, Passwort ändern, Responsive, Should/Could – F16–F22
- Täglich: Daily (15 Min, 3 Fragen), Trello aktualisieren, kleine Commits
- Jeder Sprint endet mit Review (Demo) und Retrospektive

**Ergebnis:** nach jedem Sprint ein lauffähiges Inkrement.

### Phase 4: Test und Qualitätssicherung · laufend, Schwerpunkt 07.–09.12.

- Testplan: jede User Story mit Testfall (erwartet / tatsächlich / ok)
- Testpyramide: wenige Unit-Tests (PHPUnit) für kritische Logik – Statusübergänge, Validierung, Rechteprüfung; dann Integrationstests je Seite; zuletzt ein End-to-End-Durchlauf Mitarbeiter → IT → Admin
- Rollentests: jede Seite mit allen 3 Rollen aufrufen
- Sicherheitstests: fremde Ticket-ID (IDOR), \<script\> in Feldern (XSS), ' OR 1=1 (SQLi), Formular ohne Token (CSRF), 6 Fehlversuche
- Barrierefreiheit: nur Tastatur, Lighthouse/axe, Kontrast, 360 px
- Code-Review gegenseitig vor jedem Merge

**Ergebnis:** Testprotokoll, keine offenen kritischen Fehler.

### Phase 5: Auslieferung und Abgabe · 08.–11.12.

- Code-Freeze am 08.12., danach nur Bugfixes
- SQL-Export als ZIP, README (Start in \< 10 Min, Testkonten), Kurzbeschreibung 1–2 Seiten PDF
- GitHub: alles gemergt, Tag v1.0.0, CHANGELOG
- Folien: erste Version 09.12. 12:00, finale Version 11.12. 11:59
- Projektabgabe bis 11.12. 00:00

**Ergebnis:** vollständige, pünktliche Abgabe.

### Phase 6: Präsentation und Abschlussgespräch · 10./11.12.

- 10–15 Min: Idee, Live-Demo der 3 Rollen, Technik, DB, Sicherheit, agiler Prozess, Reflexion
- Jede Person präsentiert ihren Teil
- Probe mit Stoppuhr; Backup-Video der Demo
- Abschlussgespräch vorbereiten: eigenen Code und Entscheidungen erklären können

**Ergebnis:** sichere Präsentation, Fachfragen beantwortet.

## Arbeitsweise mit Git

- Branch main ist immer lauffähig; je Funktion ein Branch feature/F04-ticket-erstellen
- Pull Request + Review durch die andere Person, dann Merge – mindestens täglich
- Commit-Nachrichten auf Deutsch, kurz und konkret: „F04: Ticket-Formular mit Validierung“
- Keine Zugangsdaten im Repo; Dokumentation (nur Deutsch) im Ordner docs/

### Vorgeschlagene Ordnerstruktur

    ticko/
    ├── public/            # nur dieser Ordner ist im Web erreichbar
    │   ├── index.php, login.php, dashboard.php, ticket_new.php, ...
    │   ├── css/  js/  fonts/  img/
    ├── includes/          # header.php, footer.php, nav.php
    ├── src/               # db.php, auth.php, csrf.php, validation.php
    ├── config/            # config.php (nicht im Repo), config.example.php
    ├── database/          # schema.sql, seed.sql
    ├── docs/              # Anforderungen.md, ER-Diagramm, Testplan
    ├── README.md
    └── .gitignore
