-- =====================================================================
-- Ticko – Beispieldaten aus beispieldaten.sql wieder entfernen
-- Löscht nur die festen ID-Bereiche; die Grunddaten aus seed.sql bleiben.
-- =====================================================================
SET NAMES utf8mb4;

START TRANSACTION;

-- Spuren der Beispielkonten in echten Tickets entfernen (FK = RESTRICT)
DELETE FROM comments       WHERE user_id BETWEEN 101 AND 108;
DELETE FROM ticket_history WHERE user_id BETWEEN 101 AND 108;
UPDATE tickets SET assigned_to = NULL WHERE assigned_to BETWEEN 101 AND 108 AND id NOT BETWEEN 2001 AND 2099;

-- Beispiel-Tickets und Tickets, die Beispielkonten später selbst erstellt haben
-- (Nachrichten, Verlauf und Gelesen-Status gehen per CASCADE mit)
DELETE FROM tickets WHERE id BETWEEN 2001 AND 2099 OR user_id BETWEEN 101 AND 108;

-- Tickets in Beispiel-Kategorien verhindern das Löschen (RESTRICT) – vorher nach „Sonstiges“
UPDATE tickets SET category_id = 5 WHERE category_id BETWEEN 101 AND 107;
DELETE FROM categories WHERE id BETWEEN 101 AND 107;

DELETE FROM login_attempts WHERE email IN (SELECT email FROM users WHERE id BETWEEN 101 AND 108);
DELETE FROM users WHERE id BETWEEN 101 AND 108;

COMMIT;
