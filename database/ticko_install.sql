-- =====================================================================
-- Ticko – Internes IT-Ticketsystem
-- Datei: schema.sql  (Struktur der Datenbank)
-- DBMS: MySQL 8 / MariaDB 10.4+ (z. B. XAMPP)
-- 9 Tabellen in 3NF: 7 Kerntabellen + 2 Sicherheitstabellen
-- Import: phpMyAdmin → Importieren → schema.sql, danach seed.sql
-- =====================================================================

CREATE DATABASE IF NOT EXISTS ticko
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE ticko;
-- Zeichensatz festlegen: sonst liest z. B. der mysql-Client unter Windows Umlaute falsch
SET NAMES utf8mb4;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS ticket_gelesen, activity_log, login_attempts, ticket_history,
                     comments, tickets, categories, users, roles;
SET FOREIGN_KEY_CHECKS = 1;

-- ---------------------------------------------------------------------
-- 1) roles – Rollen für die Zugriffskontrolle (RBAC)
-- ---------------------------------------------------------------------
CREATE TABLE roles (
  id    TINYINT UNSIGNED NOT NULL AUTO_INCREMENT,
  name  VARCHAR(20)      NOT NULL,              -- employee | support | admin
  PRIMARY KEY (id),
  UNIQUE KEY uq_roles_name (name)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 2) users – Benutzerkonten (werden vom Admin angelegt)
-- ---------------------------------------------------------------------
CREATE TABLE users (
  id                    INT UNSIGNED     NOT NULL AUTO_INCREMENT,
  role_id               TINYINT UNSIGNED NOT NULL,
  name                  VARCHAR(100)     NOT NULL,
  email                 VARCHAR(255)     NOT NULL,
  password_hash         VARCHAR(255)     NOT NULL,   -- password_hash(PASSWORD_ARGON2ID)
  is_active             TINYINT(1)       NOT NULL DEFAULT 1,
  must_change_password  TINYINT(1)       NOT NULL DEFAULT 1,
  created_at            DATETIME         NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_users_email (email),
  KEY idx_users_role (role_id),
  CONSTRAINT fk_users_role FOREIGN KEY (role_id) REFERENCES roles (id)
    ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 3) categories – Ticket-Kategorien (vom Admin verwaltet)
-- ---------------------------------------------------------------------
CREATE TABLE categories (
  id           SMALLINT UNSIGNED NOT NULL AUTO_INCREMENT,
  name         VARCHAR(100)      NOT NULL,
  description  VARCHAR(255)      NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_categories_name (name)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 4) tickets – zentrale Tabelle
-- ---------------------------------------------------------------------
CREATE TABLE tickets (
  id           INT UNSIGNED      NOT NULL AUTO_INCREMENT,
  user_id      INT UNSIGNED      NOT NULL,          -- Ersteller (Mitarbeiter)
  assigned_to  INT UNSIGNED      NULL,              -- zuständiger IT-Support, NULL = nicht zugewiesen
  category_id  SMALLINT UNSIGNED NOT NULL,
  subject      VARCHAR(150)      NOT NULL,
  description  TEXT              NOT NULL,          -- max. 5000 Zeichen (Prüfung in PHP)
  priority     ENUM('low','medium','high','critical')                    NOT NULL DEFAULT 'medium',
  status       ENUM('open','in_progress','waiting','resolved','closed')  NOT NULL DEFAULT 'open',
  resolution   TEXT              NULL,              -- Lösung, Pflicht beim Status „resolved“
  created_at   DATETIME          NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at   DATETIME          NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_tickets_user (user_id),
  KEY idx_tickets_assigned (assigned_to),
  KEY idx_tickets_category (category_id),
  KEY idx_tickets_status_priority (status, priority),
  CONSTRAINT fk_tickets_user     FOREIGN KEY (user_id)     REFERENCES users (id)      ON DELETE RESTRICT,
  CONSTRAINT fk_tickets_assigned FOREIGN KEY (assigned_to) REFERENCES users (id)      ON DELETE SET NULL,
  CONSTRAINT fk_tickets_category FOREIGN KEY (category_id) REFERENCES categories (id) ON DELETE RESTRICT
) ENGINE=InnoDB AUTO_INCREMENT=1030;

-- ---------------------------------------------------------------------
-- 5) comments – Antworten beider Seiten + interne Notizen
-- ---------------------------------------------------------------------
CREATE TABLE comments (
  id           INT UNSIGNED NOT NULL AUTO_INCREMENT,
  ticket_id    INT UNSIGNED NOT NULL,
  user_id      INT UNSIGNED NOT NULL,
  message      TEXT         NOT NULL,
  is_internal  TINYINT(1)   NOT NULL DEFAULT 0,      -- 1 = nur für IT-Support/Admin sichtbar
  created_at   DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_comments_ticket (ticket_id),
  KEY idx_comments_user (user_id),
  CONSTRAINT fk_comments_ticket FOREIGN KEY (ticket_id) REFERENCES tickets (id) ON DELETE CASCADE,
  CONSTRAINT fk_comments_user   FOREIGN KEY (user_id)   REFERENCES users (id)   ON DELETE RESTRICT
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 6) ticket_history – automatischer Verlauf der Statuswechsel
-- ---------------------------------------------------------------------
CREATE TABLE ticket_history (
  id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  ticket_id   INT UNSIGNED NOT NULL,
  user_id     INT UNSIGNED NOT NULL,
  old_status  ENUM('open','in_progress','waiting','resolved','closed') NULL,  -- NULL = neu erstellt
  new_status  ENUM('open','in_progress','waiting','resolved','closed') NOT NULL,
  changed_at  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_history_ticket (ticket_id),
  CONSTRAINT fk_history_ticket FOREIGN KEY (ticket_id) REFERENCES tickets (id) ON DELETE CASCADE,
  CONSTRAINT fk_history_user   FOREIGN KEY (user_id)   REFERENCES users (id)   ON DELETE RESTRICT
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 7) login_attempts – Schutz vor Passwort-Raten (S7: 5 Fehlversuche → 15 Min Sperre)
-- ---------------------------------------------------------------------
CREATE TABLE login_attempts (
  id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  email         VARCHAR(255) NOT NULL,
  ip            VARCHAR(45)  NOT NULL,               -- IPv4 oder IPv6
  attempted_at  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  success       TINYINT(1)   NOT NULL DEFAULT 0,
  PRIMARY KEY (id),
  KEY idx_login_email_time (email, attempted_at)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 8) activity_log – Sicherheitsprotokoll (S11), ohne Passwörter
-- ---------------------------------------------------------------------
CREATE TABLE activity_log (
  id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id     INT UNSIGNED NULL,
  action      VARCHAR(100) NOT NULL,                 -- z. B. login_success, role_changed
  ip          VARCHAR(45)  NOT NULL,
  created_at  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_activity_user (user_id),
  CONSTRAINT fk_activity_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 9) ticket_gelesen – wer hat welches Ticket wann zuletzt geöffnet
--    (Grundlage für „NEU“ und die roten Zähler für ungelesene Nachrichten)
-- ---------------------------------------------------------------------
CREATE TABLE ticket_gelesen (
  user_id     INT UNSIGNED NOT NULL,
  ticket_id   INT UNSIGNED NOT NULL,
  gelesen_am  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (user_id, ticket_id),
  KEY idx_gelesen_ticket (ticket_id),
  CONSTRAINT fk_gelesen_user   FOREIGN KEY (user_id)   REFERENCES users (id)   ON DELETE CASCADE,
  CONSTRAINT fk_gelesen_ticket FOREIGN KEY (ticket_id) REFERENCES tickets (id) ON DELETE CASCADE
) ENGINE=InnoDB;
-- =====================================================================
-- Ticko – Testdaten (seed.sql)  · erst NACH schema.sql importieren
-- Testkonten (alle Rollen), Passwort für alle: Ticko-Demo-2026!
--   Admin       admin@ticko.local
--   IT-Support  murat.yilmaz@ticko.local · lena.becker@ticko.local
--   Mitarbeiter sabine.klein@ticko.local · jonas.weber@ticko.local
--               anna.schmidt@ticko.local (muss Passwort beim 1. Login ändern)
--   Neu, Passwort beim 1. Login ändern: petra.neumann@ticko.local (Mitarbeiterin),
--               kai.frisch@ticko.local (IT-Support)
-- Nur für lokale Entwicklung – Passwörter in Produktion nie so verwenden!
-- =====================================================================
USE ticko;
-- Zeichensatz festlegen: sonst liest z. B. der mysql-Client unter Windows Umlaute falsch
SET NAMES utf8mb4;

INSERT INTO roles (id, name) VALUES
  (1, 'employee'), (2, 'support'), (3, 'admin');

INSERT INTO users (id, role_id, name, email, password_hash, is_active, must_change_password, created_at) VALUES
  (1, 3, 'Elif Admin',   'admin@ticko.local',        '$argon2id$v=19$m=65536,t=4,p=1$U3g1MGpxN0FFbmF1cDJBaA$Flmn/nKFvo5XRKnmyBlS0BIXaxFiugVg81HpGLWhavc', 1, 0, '2026-11-20 08:00:00'),
  (2, 2, 'Murat Yilmaz', 'murat.yilmaz@ticko.local', '$argon2id$v=19$m=65536,t=4,p=1$U3g1MGpxN0FFbmF1cDJBaA$Flmn/nKFvo5XRKnmyBlS0BIXaxFiugVg81HpGLWhavc', 1, 0, '2026-11-20 08:05:00'),
  (3, 2, 'Lena Becker',  'lena.becker@ticko.local',  '$argon2id$v=19$m=65536,t=4,p=1$U3g1MGpxN0FFbmF1cDJBaA$Flmn/nKFvo5XRKnmyBlS0BIXaxFiugVg81HpGLWhavc', 1, 0, '2026-11-20 08:06:00'),
  (4, 1, 'Sabine Klein', 'sabine.klein@ticko.local', '$argon2id$v=19$m=65536,t=4,p=1$U3g1MGpxN0FFbmF1cDJBaA$Flmn/nKFvo5XRKnmyBlS0BIXaxFiugVg81HpGLWhavc', 1, 0, '2026-11-20 08:10:00'),
  (5, 1, 'Jonas Weber',  'jonas.weber@ticko.local',  '$argon2id$v=19$m=65536,t=4,p=1$U3g1MGpxN0FFbmF1cDJBaA$Flmn/nKFvo5XRKnmyBlS0BIXaxFiugVg81HpGLWhavc', 1, 0, '2026-11-20 08:11:00'),
  (6, 1, 'Anna Schmidt', 'anna.schmidt@ticko.local', '$argon2id$v=19$m=65536,t=4,p=1$U3g1MGpxN0FFbmF1cDJBaA$Flmn/nKFvo5XRKnmyBlS0BIXaxFiugVg81HpGLWhavc', 1, 1, '2026-11-26 09:00:00'),
  (7, 1, 'Tom Alt',      'tom.alt@ticko.local',      '$argon2id$v=19$m=65536,t=4,p=1$U3g1MGpxN0FFbmF1cDJBaA$Flmn/nKFvo5XRKnmyBlS0BIXaxFiugVg81HpGLWhavc', 0, 0, '2026-10-01 09:00:00'),
  (8, 1, 'Petra Neumann', 'petra.neumann@ticko.local', '$argon2id$v=19$m=65536,t=4,p=1$U3g1MGpxN0FFbmF1cDJBaA$Flmn/nKFvo5XRKnmyBlS0BIXaxFiugVg81HpGLWhavc', 1, 1, '2026-12-09 08:00:00'),
  (9, 2, 'Kai Frisch',    'kai.frisch@ticko.local',    '$argon2id$v=19$m=65536,t=4,p=1$U3g1MGpxN0FFbmF1cDJBaA$Flmn/nKFvo5XRKnmyBlS0BIXaxFiugVg81HpGLWhavc', 1, 1, '2026-12-09 08:05:00');

INSERT INTO categories (id, name, description) VALUES
  (1, 'Hardware',      'PC, Drucker, Monitor, Maus, Tastatur'),
  (2, 'Software',      'Programme, Lizenzen, Updates'),
  (3, 'Netzwerk',      'WLAN, LAN, VPN, Internet'),
  (4, 'Konto & Zugang','Passwort, Berechtigungen, E-Mail-Konto'),
  (5, 'Sonstiges',     'Alles, was in keine andere Kategorie passt');

-- Tickets in allen Status und Prioritäten
INSERT INTO tickets (id, user_id, assigned_to, category_id, subject, description, priority, status, resolution, created_at, updated_at) VALUES
  (1031, 4, NULL, 1, 'Neue Maus benötigt',             'Die linke Maustaste reagiert nur noch manchmal.',                         'low',      'open',        NULL, '2026-11-25 10:15:00', '2026-11-25 10:15:00'),
  (1034, 5, NULL, 3, 'Kein Internet im Besprechungsraum B', 'Im Raum B verbindet sich kein Laptop mit dem WLAN.',                 'high',     'open',        NULL, '2026-11-26 08:40:00', '2026-11-26 08:40:00'),
  (1036, 5, 3,    2, 'Excel stürzt beim Öffnen ab',    'Seit dem Update stürzt Excel bei jeder Datei mit Makros ab.',              'medium',   'in_progress', NULL, '2026-11-26 09:30:00', '2026-11-26 11:00:00'),
  (1039, 4, 2,    3, 'VPN-Zugang funktioniert nicht',  'Im Homeoffice kommt beim VPN die Meldung „Authentifizierung fehlgeschlagen“.', 'high', 'in_progress', NULL, '2026-11-26 12:05:00', '2026-11-27 08:12:00'),
  (1040, 6, NULL, 4, 'Zugriff auf Laufwerk Marketing', 'Ich brauche Lesezugriff auf das Laufwerk M: für das neue Projekt.',         'medium',   'open',        NULL, '2026-11-26 14:20:00', '2026-11-26 14:20:00'),
  (1042, 4, 2,    1, 'Drucker im 2. OG druckt nicht',  'Seit heute Morgen kommt beim Drucken die Meldung „Offline“. Neustart hat nicht geholfen.', 'medium', 'waiting', NULL, '2026-11-27 09:02:00', '2026-11-27 09:25:00'),
  (1043, 5, 2,    3, 'Server-Ausfall Warenwirtschaft', 'Die Warenwirtschaft ist für die ganze Abteilung nicht erreichbar.',        'critical', 'in_progress', NULL, '2026-11-27 09:10:00', '2026-11-27 09:15:00'),
  (1025, 4, 3,    4, 'Passwort für E-Mail vergessen',  'Ich komme nicht mehr in mein E-Mail-Konto.',                               'medium',   'resolved',    'Passwort zurückgesetzt, Mitarbeiterin hat sich erfolgreich angemeldet.', '2026-11-23 09:00:00', '2026-11-23 10:30:00'),
  (1020, 5, 2,    1, 'Monitor flackert',               'Der zweite Monitor flackert alle paar Minuten.',                           'low',      'closed',      'HDMI-Kabel getauscht.', '2026-11-20 13:00:00', '2026-11-21 09:00:00');

INSERT INTO comments (ticket_id, user_id, message, is_internal, created_at) VALUES
  (1042, 4, 'Seit heute Morgen kommt beim Drucken die Meldung „Offline“. Neustart hat nicht geholfen.', 0, '2026-11-27 09:02:00'),
  (1042, 2, 'Treiber ist aktuell, Netzwerkkabel prüfen.',                    1, '2026-11-27 09:21:00'),
  (1042, 2, 'Ist am Drucker ein grünes Licht zu sehen? Bitte kurz antworten.', 0, '2026-11-27 09:25:00'),
  (1039, 2, 'Bitte einmal abmelden und mit dem neuen Zertifikat anmelden.',  0, '2026-11-27 08:12:00'),
  (1036, 3, 'Fehler tritt nur bei Makro-Dateien auf – Add-in prüfen.',       1, '2026-11-26 11:00:00'),
  (1043, 2, 'Hersteller informiert, Neustart des Servers läuft.',            1, '2026-11-27 09:15:00'),
  (1025, 3, 'Neues Passwort wurde per Telefon mitgeteilt.',                  0, '2026-11-23 10:25:00');

INSERT INTO ticket_history (ticket_id, user_id, old_status, new_status, changed_at) VALUES
  (1031, 4, NULL, 'open', '2026-11-25 10:15:00'),
  (1034, 5, NULL, 'open', '2026-11-26 08:40:00'),
  (1036, 5, NULL, 'open', '2026-11-26 09:30:00'),
  (1036, 3, 'open', 'in_progress', '2026-11-26 10:00:00'),
  (1039, 4, NULL, 'open', '2026-11-26 12:05:00'),
  (1039, 2, 'open', 'in_progress', '2026-11-27 08:00:00'),
  (1040, 6, NULL, 'open', '2026-11-26 14:20:00'),
  (1042, 4, NULL, 'open', '2026-11-27 09:02:00'),
  (1042, 2, 'open', 'in_progress', '2026-11-27 09:20:00'),
  (1042, 2, 'in_progress', 'waiting', '2026-11-27 09:25:00'),
  (1043, 5, NULL, 'open', '2026-11-27 09:10:00'),
  (1043, 2, 'open', 'in_progress', '2026-11-27 09:12:00'),
  (1025, 4, NULL, 'open', '2026-11-23 09:00:00'),
  (1025, 3, 'open', 'in_progress', '2026-11-23 09:20:00'),
  (1025, 3, 'in_progress', 'resolved', '2026-11-23 10:30:00'),
  (1020, 5, NULL, 'open', '2026-11-20 13:00:00'),
  (1020, 2, 'open', 'in_progress', '2026-11-20 14:00:00'),
  (1020, 2, 'in_progress', 'resolved', '2026-11-20 16:00:00'),
  (1020, 5, 'resolved', 'closed', '2026-11-21 09:00:00');

INSERT INTO login_attempts (email, ip, attempted_at, success) VALUES
  ('sabine.klein@ticko.local', '127.0.0.1', '2026-11-27 08:55:00', 0),
  ('sabine.klein@ticko.local', '127.0.0.1', '2026-11-27 08:56:00', 1),
  ('murat.yilmaz@ticko.local', '127.0.0.1', '2026-11-27 08:58:00', 1);

INSERT INTO activity_log (user_id, action, ip, created_at) VALUES
  (1,    'user_created',   '127.0.0.1', '2026-11-26 09:00:00'),
  (1,    'user_deactivated','127.0.0.1','2026-11-26 09:05:00'),
  (4,    'login_failed',   '127.0.0.1', '2026-11-27 08:55:00'),
  (4,    'login_success',  '127.0.0.1', '2026-11-27 08:56:00'),
  (2,    'login_success',  '127.0.0.1', '2026-11-27 08:58:00');

-- Testdaten gelten als gelesen: rote Zähler erst für echte Neuigkeiten
INSERT INTO ticket_gelesen (user_id, ticket_id, gelesen_am)
SELECT u.id, t.id, NOW() FROM users u CROSS JOIN tickets t;
