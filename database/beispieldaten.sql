-- =====================================================================
-- Ticko – zusätzliche Beispieldaten zum Ausprobieren
-- Ergänzt die Grunddaten aus seed.sql (wird danach eingespielt).
-- Feste ID-Bereiche, damit beispieldaten_entfernen.sql alles sauber löscht:
--   Benutzer 101–108 · Kategorien 101–107 · Tickets 2001–2030
-- Neue Konten nutzen dasselbe Test-Passwort wie die Konten aus seed.sql.
-- =====================================================================
SET NAMES utf8mb4;

START TRANSACTION;

-- ---------- Benutzer (Rollen: 1 = Mitarbeiter, 2 = IT-Support) ----------
INSERT INTO users (id, role_id, name, email, password_hash, is_active, must_change_password, created_at)
SELECT n.id, n.role_id, n.name, n.email, u.password_hash, n.aktiv, n.wechsel, n.erstellt
FROM (
  SELECT 101 AS id, 1 AS role_id, 'Laura Hoffmann'    AS name, 'laura.hoffmann@ticko.local'    AS email, 1 AS aktiv, 0 AS wechsel, '2026-11-10 09:00:00' AS erstellt UNION ALL
  SELECT 102, 1, 'Felix Wagner',      'felix.wagner@ticko.local',      1, 0, '2026-11-10 09:05:00' UNION ALL
  SELECT 103, 2, 'Daniel Fischer',    'daniel.fischer@ticko.local',    1, 0, '2026-11-10 09:10:00' UNION ALL
  SELECT 104, 1, 'Mehmet Demir',      'mehmet.demir@ticko.local',      1, 0, '2026-11-11 08:30:00' UNION ALL
  SELECT 105, 1, 'Julia Schulz',      'julia.schulz@ticko.local',      1, 0, '2026-11-11 08:35:00' UNION ALL
  SELECT 106, 1, 'Katharina Neumann', 'katharina.neumann@ticko.local', 1, 0, '2026-11-12 10:00:00' UNION ALL
  SELECT 107, 1, 'Paul Richter',      'paul.richter@ticko.local',      1, 1, '2026-12-05 14:00:00' UNION ALL
  SELECT 108, 1, 'Nina Krüger',       'nina.krueger@ticko.local',      0, 0, '2026-11-03 09:00:00'
) n
JOIN users u ON u.email = 'sabine.klein@ticko.local';

-- ---------- Kategorien ----------
INSERT INTO categories (id, name, description) VALUES
  (101, 'Drucker & Scanner',       'Drucken, Scannen, Toner, Papierstau'),
  (102, 'Telefonie',               'Festnetz, Headset, Rufumleitung'),
  (103, 'Mobilgeräte',             'Diensthandy, Tablet, Einrichtung'),
  (104, 'E-Mail & Kalender',       'Outlook, Postfach, Termine, Verteiler'),
  (105, 'Videokonferenz',          'Teams, Kamera, Mikrofon, Bildschirm teilen'),
  (106, 'Zugangskarten & Gebäude', 'Chipkarte, Türzugang, Parkplatz'),
  (107, 'Berechtigungen',          'Zugriff auf Ordner, Programme und Laufwerke');

-- ---------- Tickets ----------
-- Spalten: id, Ersteller, Zuständig, Kategorie, Betreff, Beschreibung, Priorität, Status, Lösung, erstellt, geändert
INSERT INTO tickets (id, user_id, assigned_to, category_id, subject, description, priority, status, resolution, created_at, updated_at) VALUES
  (2001, 4,   3,    101, 'Scanner speichert keine PDF-Dateien mehr', 'Beim Scannen am Gerät im 1. OG kommt keine Datei im Ordner „Scans“ an.', 'medium', 'closed', 'Zielordner war nach der Umstellung voll. Alte Scans archiviert und Speicherplatz erhöht.', '2026-11-16 08:40:00', '2026-11-18 11:20:00'),
  (2002, 102, 2,    104, 'Kalender wird auf dem Handy nicht synchronisiert', 'Termine, die ich am PC eintrage, erscheinen nicht auf dem Diensthandy.', 'medium', 'closed', 'Konto auf dem Handy neu verbunden, Synchronisation läuft wieder.', '2026-11-16 10:15:00', '2026-11-17 16:05:00'),
  (2003, 104, 103,  102, 'Headset knackt bei Telefonaten', 'Seit gestern knackt das Headset, Kunden verstehen mich schlecht.', 'low', 'closed', 'Headset getauscht, altes Gerät zur Reklamation.', '2026-11-17 09:00:00', '2026-11-19 10:30:00'),
  (2004, 5,   3,    107, 'Zugriff auf Ordner „Einkauf“ benötigt', 'Ich übernehme ab Montag Aufgaben im Einkauf und brauche Lesezugriff.', 'medium', 'closed', 'Leserecht nach Freigabe durch die Abteilungsleitung eingerichtet.', '2026-11-17 13:30:00', '2026-11-19 09:10:00'),
  (2005, 105, 2,    105, 'Bildschirm teilen in Teams funktioniert nicht', 'Beim Teilen sehen die anderen nur einen schwarzen Bildschirm.', 'high', 'resolved', 'Grafiktreiber aktualisiert, Hardwarebeschleunigung in Teams ausgeschaltet.', '2026-11-18 08:20:00', '2026-11-20 14:45:00'),
  (2006, 106, 103,  106, 'Chipkarte öffnet Tür zum Lager nicht', 'Meine Karte funktioniert überall, nur nicht an der Lagertür.', 'medium', 'closed', 'Karte für den Bereich Lager freigeschaltet.', '2026-11-18 11:00:00', '2026-11-19 08:30:00'),
  (2007, 4,   2,    2,   'Excel-Makros sind gesperrt', 'In der Vorlage für die Monatsabrechnung laufen die Makros nicht mehr.', 'high', 'resolved', 'Vorlage in einen vertrauenswürdigen Speicherort verschoben.', '2026-11-19 09:45:00', '2026-11-21 10:00:00'),
  (2008, 4,   3,    3,   'WLAN im Besprechungsraum A bricht ab', 'Alle paar Minuten verliert der Laptop die Verbindung.', 'medium', 'closed', 'Access Point neu gestartet und Kanal geändert.', '2026-11-19 14:10:00', '2026-11-21 09:00:00'),
  (2009, 102, 103,  103, 'Neues Diensthandy einrichten', 'Ich habe ein neues Handy bekommen und brauche E-Mail und Kalender darauf.', 'low', 'closed', 'Gerät eingerichtet, E-Mail, Kalender und Authenticator übertragen.', '2026-11-20 08:30:00', '2026-11-21 15:00:00'),
  (2010, 104, 2,    1,   'Monitor flackert', 'Der rechte Bildschirm flackert, vor allem am Nachmittag.', 'medium', 'waiting', NULL, '2026-11-20 10:00:00', '2026-11-26 09:15:00'),
  (2011, 105, 3,    4,   'Passwort läuft ab – Änderung nicht möglich', 'Die Meldung kommt jeden Morgen, aber die Änderung schlägt fehl.', 'high', 'resolved', 'Kennwortrichtlinie erklärt: mindestens 15 Zeichen. Änderung danach erfolgreich.', '2026-11-21 08:05:00', '2026-11-21 11:40:00'),
  (2012, 6,   103,  101, 'Toner im Drucker 2. OG fast leer', 'Der Drucker zeigt „Toner niedrig“, Ausdrucke werden blass.', 'low', 'closed', 'Neuer Toner eingesetzt, Ersatz bestellt.', '2026-11-23 09:20:00', '2026-11-24 10:00:00'),
  (2013, 106, 2,    104, 'Gemeinsames Postfach „Bewerbungen“ fehlt', 'Seit dem Update sehe ich das Postfach nicht mehr in Outlook.', 'medium', 'in_progress', NULL, '2026-11-24 08:50:00', '2026-12-02 13:10:00'),
  (2014, 4,   NULL, 5,   'Kaffeemaschine zeigt Fehler im Display', 'Vielleicht falsche Stelle, aber wer ist für die Maschine zuständig?', 'low', 'open', NULL, '2026-11-24 12:00:00', '2026-11-24 12:00:00'),
  (2015, 102, 3,    105, 'Kamera wird in Teams nicht erkannt', 'Die eingebaute Kamera funktioniert in anderen Programmen, in Teams nicht.', 'medium', 'waiting', NULL, '2026-11-25 09:30:00', '2026-12-01 16:20:00'),
  (2016, 4,   2,    3,   'VPN trennt sich nach 10 Minuten', 'Im Homeoffice bricht die VPN-Verbindung regelmäßig ab.', 'high', 'in_progress', NULL, '2026-11-25 17:45:00', '2026-12-03 09:00:00'),
  (2017, 104, NULL, 107, 'Zugriff auf Projektlaufwerk „Messe 2027“', 'Für die Messeplanung brauche ich Schreibrechte auf dem Projektlaufwerk.', 'medium', 'open', NULL, '2026-11-26 10:10:00', '2026-11-26 10:10:00'),
  (2018, 105, 103,  1,   'Docking-Station lädt Laptop nicht', 'Bildschirme gehen, aber der Akku wird nicht geladen.', 'medium', 'in_progress', NULL, '2026-11-27 08:15:00', '2026-12-04 11:30:00'),
  (2019, 5,   NULL, 2,   'Lizenz für PDF-Programm abgelaufen', 'Beim Öffnen kommt die Meldung, dass die Testversion abgelaufen ist.', 'medium', 'open', NULL, '2026-11-28 09:00:00', '2026-11-28 09:00:00'),
  (2020, 106, 2,    1,   'Laptop startet nicht mehr', 'Nach dem Update bleibt der Bildschirm schwarz, nur die Lüfter laufen.', 'critical', 'in_progress', NULL, '2026-12-01 07:55:00', '2026-12-04 15:40:00'),
  (2021, 4,   NULL, 3,   'Server-Laufwerk „Vertrieb“ nicht erreichbar', 'Das ganze Vertriebsteam kann seit 8 Uhr nicht auf das Laufwerk zugreifen.', 'critical', 'open', NULL, '2026-12-07 08:05:00', '2026-12-07 08:05:00'),
  (2022, 102, 3,    104, 'E-Mails mit Anhang kommen nicht an', 'Kunden schreiben, dass meine Mails mit Angeboten nicht ankommen.', 'high', 'waiting', NULL, '2026-12-02 10:20:00', '2026-12-04 14:00:00'),
  (2023, 104, NULL, 102, 'Rufumleitung auf Handy einrichten', 'Während meiner Außentermine sollen Anrufe aufs Handy gehen.', 'low', 'open', NULL, '2026-12-03 11:00:00', '2026-12-03 11:00:00'),
  (2024, 6,   103,  103, 'Tablet für Außendienst benötigt', 'Für die Kundentermine nächste Woche brauche ich ein Tablet.', 'medium', 'in_progress', NULL, '2026-12-03 14:30:00', '2026-12-05 09:20:00'),
  (2025, 105, NULL, 101, 'Papierstau im Drucker Erdgeschoss', 'Papierstau lässt sich nicht beheben, Klappe geht nicht auf.', 'medium', 'open', NULL, '2026-12-04 09:10:00', '2026-12-04 09:10:00'),
  (2026, 4,   NULL, 105, 'Mikrofon in Besprechungsraum B zu leise', 'Teilnehmer online verstehen uns kaum.', 'medium', 'open', NULL, '2026-12-04 13:45:00', '2026-12-04 13:45:00'),
  (2027, 106, 2,    4,   'Zwei-Faktor-App auf neuem Handy', 'Ich habe ein neues privates Handy und komme nicht mehr in mein Konto.', 'high', 'in_progress', NULL, '2026-12-05 08:00:00', '2026-12-05 10:30:00'),
  (2028, 4,   NULL, 106, 'Parkplatzkarte funktioniert nicht', 'Die Schranke öffnet sich mit meiner Karte nicht mehr.', 'low', 'open', NULL, '2026-12-05 08:40:00', '2026-12-05 08:40:00'),
  (2029, 107, NULL, 4,   'Erster Login – Zugangsdaten unklar', 'Ich bin neu und weiß nicht, wo ich mein Startpasswort ändern kann.', 'medium', 'open', NULL, '2026-12-05 15:10:00', '2026-12-05 15:10:00'),
  (2030, 5,   NULL, 1,   'Tastatur: einige Tasten reagieren nicht', 'Die Tasten E und R reagieren nur bei starkem Druck.', 'low', 'open', NULL, '2026-12-06 09:30:00', '2026-12-06 09:30:00');

-- ---------- Verlauf: passend zum jeweiligen Status ----------
INSERT INTO ticket_history (ticket_id, user_id, old_status, new_status, changed_at)
SELECT id, user_id, NULL, 'open', created_at FROM tickets WHERE id BETWEEN 2001 AND 2030;

INSERT INTO ticket_history (ticket_id, user_id, old_status, new_status, changed_at)
SELECT id, assigned_to, 'open', 'in_progress', created_at + INTERVAL 1 HOUR
FROM tickets WHERE id BETWEEN 2001 AND 2030 AND status <> 'open';

INSERT INTO ticket_history (ticket_id, user_id, old_status, new_status, changed_at)
SELECT id, assigned_to, 'in_progress', 'waiting', updated_at
FROM tickets WHERE id BETWEEN 2001 AND 2030 AND status = 'waiting';

INSERT INTO ticket_history (ticket_id, user_id, old_status, new_status, changed_at)
SELECT id, assigned_to, 'in_progress', 'resolved', IF(status = 'closed', updated_at - INTERVAL 3 HOUR, updated_at)
FROM tickets WHERE id BETWEEN 2001 AND 2030 AND status IN ('resolved', 'closed');

INSERT INTO ticket_history (ticket_id, user_id, old_status, new_status, changed_at)
SELECT id, user_id, 'resolved', 'closed', updated_at
FROM tickets WHERE id BETWEEN 2001 AND 2030 AND status = 'closed';

-- ---------- Nachrichten und interne Notizen (is_internal = 1) ----------
INSERT INTO comments (ticket_id, user_id, message, is_internal, created_at) VALUES
  (2005, 2,   'Tritt das bei allen Besprechungen auf oder nur bei bestimmten?', 0, '2026-11-18 09:30:00'),
  (2005, 105, 'Bei allen, egal ob intern oder mit Kunden.', 0, '2026-11-18 10:05:00'),
  (2005, 2,   'Bekanntes Problem mit dem alten Grafiktreiber.', 1, '2026-11-20 14:30:00'),
  (2007, 2,   'Ich verschiebe die Vorlage in einen freigegebenen Ordner. Bitte danach testen.', 0, '2026-11-21 09:40:00'),
  (2010, 2,   'Bitte einmal ein anderes Kabel testen. Ich habe eines an Ihren Platz gelegt.', 0, '2026-11-26 09:15:00'),
  (2010, 2,   'Falls das Kabel nicht hilft: Monitor tauschen, Ersatz liegt im Lager.', 1, '2026-11-26 09:20:00'),
  (2011, 3,   'Das neue Passwort braucht mindestens 15 Zeichen. Ein Satz aus mehreren Wörtern ist am einfachsten.', 0, '2026-11-21 09:10:00'),
  (2011, 105, 'Hat geklappt, danke!', 0, '2026-11-21 11:30:00'),
  (2013, 2,   'Ich prüfe die Berechtigung auf dem Postfach und melde mich.', 0, '2026-11-24 10:00:00'),
  (2013, 2,   'Berechtigung war korrekt, Problem liegt am Outlook-Profil.', 1, '2026-12-02 13:10:00'),
  (2014, 4,   'Ich weiß, das ist eigentlich kein IT-Thema – aber vielleicht wisst ihr, wer zuständig ist?', 0, '2026-11-24 12:05:00'),
  (2015, 3,   'Welche Teams-Version ist installiert? Bitte unter „Einstellungen > Info“ nachsehen und hier eintragen.', 0, '2026-12-01 16:20:00'),
  (2016, 2,   'Passiert das auch im WLAN zu Hause oder nur mit dem Hotspot?', 0, '2026-11-26 08:30:00'),
  (2016, 4,   'Nur im WLAN zu Hause, mit dem Hotspot läuft es stabil.', 0, '2026-11-26 12:15:00'),
  (2016, 2,   'Vermutlich Energiesparmodus des WLAN-Adapters. Treiber-Update ist geplant.', 1, '2026-12-03 09:00:00'),
  (2018, 103, 'Ich bringe heute Nachmittag ein anderes Netzteil vorbei.', 0, '2026-12-04 11:30:00'),
  (2020, 2,   'Ich hole den Laptop ab. Bis dahin steht ein Leihgerät bereit.', 0, '2026-12-01 08:30:00'),
  (2020, 2,   'BIOS-Update abgebrochen – Gerät muss neu aufgesetzt werden. Daten liegen im Netz.', 1, '2026-12-04 15:40:00'),
  (2021, 4,   'Wichtig: Wir haben heute Nachmittag eine Kundenpräsentation!', 0, '2026-12-07 08:10:00'),
  (2022, 3,   'Können Sie mir die Adresse eines betroffenen Kunden schicken? Dann prüfe ich das Protokoll.', 0, '2026-12-04 14:00:00'),
  (2024, 103, 'Tablet ist bestellt und kommt voraussichtlich Mittwoch.', 0, '2026-12-05 09:20:00'),
  (2027, 2,   'Bitte kurz anrufen, dann richten wir die App gemeinsam neu ein.', 0, '2026-12-05 10:30:00');

-- ---------- Gelesen-Status: ältere Tickets gelten als gelesen ----------
-- Neue Antworten bleiben ungelesen, damit die roten Zähler etwas zeigen.
INSERT INTO ticket_gelesen (user_id, ticket_id, gelesen_am)
SELECT u.id, t.id, t.updated_at + INTERVAL 1 HOUR
FROM tickets t
JOIN users u ON u.id IN (1, 2, 3, 103) OR u.id = t.user_id
WHERE t.id BETWEEN 2001 AND 2030 AND t.updated_at < '2026-12-01'
ON DUPLICATE KEY UPDATE gelesen_am = VALUES(gelesen_am);

COMMIT;
