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
