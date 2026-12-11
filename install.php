<?php
declare(strict_types=1);

/*
 * =====================================================================
 * Ticko – install.php
 * Legt die komplette Datenbank an: Datenbank, 9 Tabellen und Testdaten.
 *
 * Aufruf (XAMPP):  http://localhost/ticko/install.php?mode=install
 * Neu aufsetzen:   http://localhost/ticko/install.php?mode=reinstall
 *                  (löscht die vorhandene Datenbank "ticko" komplett!)
 * Konsole:         php install.php install   (bzw. reinstall)
 * Fehlt config/config.php, wird sie automatisch aus config.example.php angelegt.
 *
 * Testkonten – Passwort für alle: Ticko-Demo-2026!
 *   Admin        admin@ticko.local
 *   IT-Support   murat.yilmaz@ticko.local, lena.becker@ticko.local
 *   Mitarbeiter  sabine.klein@ticko.local, jonas.weber@ticko.local,
 *                anna.schmidt@ticko.local (muss Passwort beim 1. Login ändern)
 *   Neu (Passwort beim 1. Login ändern):
 *                petra.neumann@ticko.local (Mitarbeiterin), kai.frisch@ticko.local (IT-Support)
 *
 * Demo zurücksetzen: install.php?mode=reinstall oder demo-zuruecksetzen.bat –
 * alle Änderungen (Tickets, Passwörter, Benutzer) gehen verloren, Testdaten wie neu.
 *
 * WICHTIG: Nur lokal benutzen und nach der Installation löschen
 * oder umbenennen – sonst kann jeder die Datenbank neu aufsetzen.
 * =====================================================================
 */

const DEMO_PASSWORT = 'Ticko-Demo-2026!';

// Aufruf im Browser (install.php?mode=install) oder in der Konsole (php install.php install)
$istKonsole = PHP_SAPI === 'cli';
if ($istKonsole) {
	$_GET['mode'] = $argv[1] ?? '';
}
$_GET['mode'] ??= '';

// Sicherheit: Installation nur vom eigenen Rechner aus erlauben
$clientIp = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
if (!in_array($clientIp, ['127.0.0.1', '::1'], true)) {
	http_response_code(403);
	exit('Installation nur lokal erlaubt.');
}

if ($_GET['mode'] !== 'install' && $_GET['mode'] !== 'reinstall') {
	exit($istKonsole
		? "Aufruf: php install.php install   (oder: php install.php reinstall)
"
		: 'Bitte install.php?mode=install aufrufen.');
}

// ---------------------------------------------------------------------
// Konfiguration: config/config.php automatisch aus der Beispieldatei anlegen,
// falls sie fehlt (z. B. direkt nach dem Klonen). Danach gelten deren DB-Werte.
// ---------------------------------------------------------------------
$konfigDatei = __DIR__ . '/config/config.php';
$beispielDatei = __DIR__ . '/config/config.example.php';
$konfigAngelegt = false;
if (!is_file($konfigDatei)) {
	if (!is_file($beispielDatei) || !copy($beispielDatei, $konfigDatei)) {
		exit('config/config.php konnte nicht angelegt werden. Bitte config/config.example.php von Hand nach config/config.php kopieren.');
	}
	$konfigAngelegt = true;
}
require $konfigDatei;

// Die SQL-Anweisungen unten legen die Datenbank „ticko“ an
if (DB_NAME !== 'ticko') {
	exit('install.php legt die Datenbank "ticko" an. Bitte DB_NAME in config/config.php auf "ticko" setzen.');
}

// ---------------------------------------------------------------------
// SQL-Anweisungen (Struktur)
// ---------------------------------------------------------------------

$stmt_01 = <<<SQL
CREATE DATABASE ticko
CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
SQL;

$stmt_02 = <<<SQL
USE ticko;
SQL;

// 1) Rollen für die Zugriffskontrolle
$stmt_03 = <<<SQL
CREATE TABLE roles (
id TINYINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
name VARCHAR(20) NOT NULL,
UNIQUE KEY uq_roles_name (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
SQL;

// 2) Benutzerkonten (werden vom Admin angelegt)
$stmt_04 = <<<SQL
CREATE TABLE users (
id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
role_id TINYINT UNSIGNED NOT NULL,
name VARCHAR(100) NOT NULL,
email VARCHAR(255) NOT NULL,
password_hash VARCHAR(255) NOT NULL,
is_active TINYINT(1) NOT NULL DEFAULT 1,
must_change_password TINYINT(1) NOT NULL DEFAULT 1,
created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
UNIQUE KEY uq_users_email (email),
KEY idx_users_role (role_id),
CONSTRAINT fk_users_role FOREIGN KEY (role_id)
REFERENCES roles(id) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
SQL;

// 3) Ticket-Kategorien
$stmt_05 = <<<SQL
CREATE TABLE categories (
id SMALLINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
name VARCHAR(100) NOT NULL,
description VARCHAR(255) NULL,
UNIQUE KEY uq_categories_name (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
SQL;

// 4) Tickets – zentrale Tabelle
$stmt_06 = <<<SQL
CREATE TABLE tickets (
id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
user_id INT UNSIGNED NOT NULL,
assigned_to INT UNSIGNED NULL,
category_id SMALLINT UNSIGNED NOT NULL,
subject VARCHAR(150) NOT NULL,
description TEXT NOT NULL,
priority ENUM('low','medium','high','critical') NOT NULL DEFAULT 'medium',
status ENUM('open','in_progress','waiting','resolved','closed') NOT NULL DEFAULT 'open',
resolution TEXT NULL,
created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
KEY idx_tickets_user (user_id),
KEY idx_tickets_assigned (assigned_to),
KEY idx_tickets_category (category_id),
KEY idx_tickets_status_priority (status, priority),
CONSTRAINT fk_tickets_user FOREIGN KEY (user_id)
REFERENCES users(id) ON DELETE RESTRICT,
CONSTRAINT fk_tickets_assigned FOREIGN KEY (assigned_to)
REFERENCES users(id) ON DELETE SET NULL,
CONSTRAINT fk_tickets_category FOREIGN KEY (category_id)
REFERENCES categories(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 AUTO_INCREMENT=1030;
SQL;

// 5) Antworten und interne Notizen
$stmt_07 = <<<SQL
CREATE TABLE comments (
id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
ticket_id INT UNSIGNED NOT NULL,
user_id INT UNSIGNED NOT NULL,
message TEXT NOT NULL,
is_internal TINYINT(1) NOT NULL DEFAULT 0,
created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
KEY idx_comments_ticket (ticket_id),
KEY idx_comments_user (user_id),
CONSTRAINT fk_comments_ticket FOREIGN KEY (ticket_id)
REFERENCES tickets(id) ON DELETE CASCADE,
CONSTRAINT fk_comments_user FOREIGN KEY (user_id)
REFERENCES users(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
SQL;

// 6) Verlauf der Statuswechsel
$stmt_08 = <<<SQL
CREATE TABLE ticket_history (
id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
ticket_id INT UNSIGNED NOT NULL,
user_id INT UNSIGNED NOT NULL,
old_status ENUM('open','in_progress','waiting','resolved','closed') NULL,
new_status ENUM('open','in_progress','waiting','resolved','closed') NOT NULL,
changed_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
KEY idx_history_ticket (ticket_id),
CONSTRAINT fk_history_ticket FOREIGN KEY (ticket_id)
REFERENCES tickets(id) ON DELETE CASCADE,
CONSTRAINT fk_history_user FOREIGN KEY (user_id)
REFERENCES users(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
SQL;

// 7) Login-Versuche (Schutz vor Passwort-Raten)
$stmt_09 = <<<SQL
CREATE TABLE login_attempts (
id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
email VARCHAR(255) NOT NULL,
ip VARCHAR(45) NOT NULL,
attempted_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
success TINYINT(1) NOT NULL DEFAULT 0,
KEY idx_login_email_time (email, attempted_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
SQL;

// 8) Sicherheitsprotokoll
$stmt_10 = <<<SQL
CREATE TABLE activity_log (
id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
user_id INT UNSIGNED NULL,
action VARCHAR(100) NOT NULL,
ip VARCHAR(45) NOT NULL,
created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
KEY idx_activity_user (user_id),
CONSTRAINT fk_activity_user FOREIGN KEY (user_id)
REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
SQL;

// 9) Wer hat welches Ticket wann zuletzt geöffnet (für „neu“ / „ungelesen“)
$stmt_11 = <<<SQL
CREATE TABLE ticket_gelesen (
user_id INT UNSIGNED NOT NULL,
ticket_id INT UNSIGNED NOT NULL,
gelesen_am DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
PRIMARY KEY (user_id, ticket_id),
KEY idx_gelesen_ticket (ticket_id),
CONSTRAINT fk_gelesen_user FOREIGN KEY (user_id)
REFERENCES users(id) ON DELETE CASCADE,
CONSTRAINT fk_gelesen_ticket FOREIGN KEY (ticket_id)
REFERENCES tickets(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
SQL;

// ---------------------------------------------------------------------
// Testdaten
// ---------------------------------------------------------------------

$rollen = [
	[1, 'employee'],
	[2, 'support'],
	[3, 'admin'],
];

// id, role_id, name, email, is_active, must_change_password, created_at
$benutzer = [
	[1, 3, 'Elif Admin',   'admin@ticko.local',        1, 0, '2026-11-20 08:00:00'],
	[2, 2, 'Murat Yilmaz', 'murat.yilmaz@ticko.local', 1, 0, '2026-11-20 08:05:00'],
	[3, 2, 'Lena Becker',  'lena.becker@ticko.local',  1, 0, '2026-11-20 08:06:00'],
	[4, 1, 'Sabine Klein', 'sabine.klein@ticko.local', 1, 0, '2026-11-20 08:10:00'],
	[5, 1, 'Jonas Weber',  'jonas.weber@ticko.local',  1, 0, '2026-11-20 08:11:00'],
	[6, 1, 'Anna Schmidt', 'anna.schmidt@ticko.local', 1, 1, '2026-11-26 09:00:00'],
	[7, 1, 'Tom Alt',      'tom.alt@ticko.local',      0, 0, '2026-10-01 09:00:00'],
	// Neue Konten für die Präsentation: Passwort muss beim ersten Login geändert werden
	[8, 1, 'Petra Neumann', 'petra.neumann@ticko.local', 1, 1, '2026-12-09 08:00:00'],
	[9, 2, 'Kai Frisch',    'kai.frisch@ticko.local',    1, 1, '2026-12-09 08:05:00'],
];

$kategorien = [
	[1, 'Hardware',       'PC, Drucker, Monitor, Maus, Tastatur'],
	[2, 'Software',       'Programme, Lizenzen, Updates'],
	[3, 'Netzwerk',       'WLAN, LAN, VPN, Internet'],
	[4, 'Konto & Zugang', 'Passwort, Berechtigungen, E-Mail-Konto'],
	[5, 'Sonstiges',      'Alles, was in keine andere Kategorie passt'],
];

// id, user_id, assigned_to, category_id, subject, description, priority, status, resolution, created_at, updated_at
$tickets = [
	[1031, 4, null, 1, 'Neue Maus benötigt', 'Die linke Maustaste reagiert nur noch manchmal.', 'low', 'open', null, '2026-11-25 10:15:00', '2026-11-25 10:15:00'],
	[1034, 5, null, 3, 'Kein Internet im Besprechungsraum B', 'Im Raum B verbindet sich kein Laptop mit dem WLAN.', 'high', 'open', null, '2026-11-26 08:40:00', '2026-11-26 08:40:00'],
	[1036, 5, 3, 2, 'Excel stürzt beim Öffnen ab', 'Seit dem Update stürzt Excel bei jeder Datei mit Makros ab.', 'medium', 'in_progress', null, '2026-11-26 09:30:00', '2026-11-26 11:00:00'],
	[1039, 4, 2, 3, 'VPN-Zugang funktioniert nicht', 'Im Homeoffice kommt beim VPN die Meldung „Authentifizierung fehlgeschlagen“.', 'high', 'in_progress', null, '2026-11-26 12:05:00', '2026-11-27 08:12:00'],
	[1040, 6, null, 4, 'Zugriff auf Laufwerk Marketing', 'Ich brauche Lesezugriff auf das Laufwerk M: für das neue Projekt.', 'medium', 'open', null, '2026-11-26 14:20:00', '2026-11-26 14:20:00'],
	[1042, 4, 2, 1, 'Drucker im 2. OG druckt nicht', 'Seit heute Morgen kommt beim Drucken die Meldung „Offline“. Neustart hat nicht geholfen.', 'medium', 'waiting', null, '2026-11-27 09:02:00', '2026-11-27 09:25:00'],
	[1043, 5, 2, 3, 'Server-Ausfall Warenwirtschaft', 'Die Warenwirtschaft ist für die ganze Abteilung nicht erreichbar.', 'critical', 'in_progress', null, '2026-11-27 09:10:00', '2026-11-27 09:15:00'],
	[1025, 4, 3, 4, 'Passwort für E-Mail vergessen', 'Ich komme nicht mehr in mein E-Mail-Konto.', 'medium', 'resolved', 'Passwort zurückgesetzt, Mitarbeiterin hat sich erfolgreich angemeldet.', '2026-11-23 09:00:00', '2026-11-23 10:30:00'],
	[1020, 5, 2, 1, 'Monitor flackert', 'Der zweite Monitor flackert alle paar Minuten.', 'low', 'closed', 'HDMI-Kabel getauscht.', '2026-11-20 13:00:00', '2026-11-21 09:00:00'],
];

// ticket_id, user_id, message, is_internal, created_at
$kommentare = [
	[1042, 4, 'Seit heute Morgen kommt beim Drucken die Meldung „Offline“. Neustart hat nicht geholfen.', 0, '2026-11-27 09:02:00'],
	[1042, 2, 'Treiber ist aktuell, Netzwerkkabel prüfen.', 1, '2026-11-27 09:21:00'],
	[1042, 2, 'Ist am Drucker ein grünes Licht zu sehen? Bitte kurz antworten.', 0, '2026-11-27 09:25:00'],
	[1039, 2, 'Bitte einmal abmelden und mit dem neuen Zertifikat anmelden.', 0, '2026-11-27 08:12:00'],
	[1036, 3, 'Fehler tritt nur bei Makro-Dateien auf – Add-in prüfen.', 1, '2026-11-26 11:00:00'],
	[1043, 2, 'Hersteller informiert, Neustart des Servers läuft.', 1, '2026-11-27 09:15:00'],
	[1025, 3, 'Neues Passwort wurde per Telefon mitgeteilt.', 0, '2026-11-23 10:25:00'],
];

// ticket_id, user_id, old_status, new_status, changed_at
$verlauf = [
	[1031, 4, null, 'open', '2026-11-25 10:15:00'],
	[1034, 5, null, 'open', '2026-11-26 08:40:00'],
	[1036, 5, null, 'open', '2026-11-26 09:30:00'],
	[1036, 3, 'open', 'in_progress', '2026-11-26 10:00:00'],
	[1039, 4, null, 'open', '2026-11-26 12:05:00'],
	[1039, 2, 'open', 'in_progress', '2026-11-27 08:00:00'],
	[1040, 6, null, 'open', '2026-11-26 14:20:00'],
	[1042, 4, null, 'open', '2026-11-27 09:02:00'],
	[1042, 2, 'open', 'in_progress', '2026-11-27 09:20:00'],
	[1042, 2, 'in_progress', 'waiting', '2026-11-27 09:25:00'],
	[1043, 5, null, 'open', '2026-11-27 09:10:00'],
	[1043, 2, 'open', 'in_progress', '2026-11-27 09:12:00'],
	[1025, 4, null, 'open', '2026-11-23 09:00:00'],
	[1025, 3, 'open', 'in_progress', '2026-11-23 09:20:00'],
	[1025, 3, 'in_progress', 'resolved', '2026-11-23 10:30:00'],
	[1020, 5, null, 'open', '2026-11-20 13:00:00'],
	[1020, 2, 'open', 'in_progress', '2026-11-20 14:00:00'],
	[1020, 2, 'in_progress', 'resolved', '2026-11-20 16:00:00'],
	[1020, 5, 'resolved', 'closed', '2026-11-21 09:00:00'],
];

// email, ip, attempted_at, success
$loginVersuche = [
	['sabine.klein@ticko.local', '127.0.0.1', '2026-11-27 08:55:00', 0],
	['sabine.klein@ticko.local', '127.0.0.1', '2026-11-27 08:56:00', 1],
	['murat.yilmaz@ticko.local', '127.0.0.1', '2026-11-27 08:58:00', 1],
];

// user_id, action, ip, created_at
$protokoll = [
	[1, 'user_created',     '127.0.0.1', '2026-11-26 09:00:00'],
	[1, 'user_deactivated', '127.0.0.1', '2026-11-26 09:05:00'],
	[4, 'login_failed',     '127.0.0.1', '2026-11-27 08:55:00'],
	[4, 'login_success',    '127.0.0.1', '2026-11-27 08:56:00'],
	[2, 'login_success',    '127.0.0.1', '2026-11-27 08:58:00'],
];

// ---------------------------------------------------------------------
// Verbindung zum MySQL-Server (noch ohne Datenbank)
// ---------------------------------------------------------------------

$dsn = 'mysql:host=' . DB_HOST . ';charset=utf8mb4';

$optionen = [
	PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
	PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
	PDO::ATTR_EMULATE_PREPARES => false,
];

try {
	$pdo = new PDO($dsn, DB_USER, DB_PASS, $optionen);
} catch (PDOException $e) {
	// Im Kurs sichtbar, später protokollieren statt anzeigen
	exit('Datenbankverbindung fehlgeschlagen: ' . $e->getMessage());
}

// Gibt es die Datenbank schon?
$stmt = $pdo->prepare('SELECT SCHEMA_NAME FROM INFORMATION_SCHEMA.SCHEMATA WHERE SCHEMA_NAME = :name');
$stmt->execute([':name' => DB_NAME]);
$vorhanden = $stmt->fetch() !== false;

if ($vorhanden && $_GET['mode'] === 'install') {
	exit('Die Datenbank "' . DB_NAME . '" existiert bereits. '
		. 'Zum Neuaufsetzen install.php?mode=reinstall aufrufen (alle Daten gehen verloren).');
}

try {
	if ($vorhanden) {
		$stmt = $pdo->prepare('DROP DATABASE ticko');
		$stmt->execute();
	}

	// Struktur anlegen
	foreach ([$stmt_01, $stmt_02, $stmt_03, $stmt_04, $stmt_05, $stmt_06,
	          $stmt_07, $stmt_08, $stmt_09, $stmt_10, $stmt_11] as $sql) {
		$stmt = $pdo->prepare($sql);
		$stmt->execute();
	}

	// Testdaten in einer Transaktion: alles oder nichts
	$pdo->beginTransaction();

	$stmt = $pdo->prepare('INSERT INTO roles (id, name) VALUES (?, ?)');
	foreach ($rollen as $zeile) {
		$stmt->execute($zeile);
	}

	// Passwort wird hier sicher gehasht – nie im Klartext gespeichert
	$hash = password_hash(DEMO_PASSWORT, PASSWORD_ARGON2ID);

	$stmt = $pdo->prepare(
		'INSERT INTO users (id, role_id, name, email, password_hash, is_active, must_change_password, created_at)
		 VALUES (:id, :role_id, :name, :email, :hash, :aktiv, :pw_aendern, :erstellt)'
	);
	foreach ($benutzer as [$id, $rolle, $name, $email, $aktiv, $pwAendern, $erstellt]) {
		$stmt->execute([
			':id' => $id, ':role_id' => $rolle, ':name' => $name, ':email' => $email,
			':hash' => $hash, ':aktiv' => $aktiv, ':pw_aendern' => $pwAendern, ':erstellt' => $erstellt,
		]);
	}

	$stmt = $pdo->prepare('INSERT INTO categories (id, name, description) VALUES (?, ?, ?)');
	foreach ($kategorien as $zeile) {
		$stmt->execute($zeile);
	}

	$stmt = $pdo->prepare(
		'INSERT INTO tickets (id, user_id, assigned_to, category_id, subject, description,
		                      priority, status, resolution, created_at, updated_at)
		 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
	);
	foreach ($tickets as $zeile) {
		$stmt->execute($zeile);
	}

	$stmt = $pdo->prepare('INSERT INTO comments (ticket_id, user_id, message, is_internal, created_at) VALUES (?, ?, ?, ?, ?)');
	foreach ($kommentare as $zeile) {
		$stmt->execute($zeile);
	}

	$stmt = $pdo->prepare('INSERT INTO ticket_history (ticket_id, user_id, old_status, new_status, changed_at) VALUES (?, ?, ?, ?, ?)');
	foreach ($verlauf as $zeile) {
		$stmt->execute($zeile);
	}

	$stmt = $pdo->prepare('INSERT INTO login_attempts (email, ip, attempted_at, success) VALUES (?, ?, ?, ?)');
	foreach ($loginVersuche as $zeile) {
		$stmt->execute($zeile);
	}

	$stmt = $pdo->prepare('INSERT INTO activity_log (user_id, action, ip, created_at) VALUES (?, ?, ?, ?)');
	foreach ($protokoll as $zeile) {
		$stmt->execute($zeile);
	}

	// Testdaten gelten als gelesen – rote Zähler erscheinen erst für echte Neuigkeiten
	$stmt = $pdo->prepare('INSERT INTO ticket_gelesen (user_id, ticket_id, gelesen_am)
	                       SELECT u.id, t.id, NOW() FROM users u CROSS JOIN tickets t');
	$stmt->execute();

	$pdo->commit();
} catch (PDOException $e) {
	if ($pdo->inTransaction()) {
		$pdo->rollBack();
	}
	exit('Installation fehlgeschlagen: ' . $e->getMessage());
}

// Kurze Kontrolle: Anzahl der Datensätze je Tabelle
$tabellen = ['roles', 'users', 'categories', 'tickets', 'comments', 'ticket_history', 'login_attempts', 'activity_log', 'ticket_gelesen'];
$ergebnis = [];
foreach ($tabellen as $tabelle) {
	// Tabellenname stammt aus der festen Liste oben (Weißliste), nicht vom Benutzer
	$stmt = $pdo->prepare('SELECT COUNT(*) AS anzahl FROM ' . $tabelle);
	$stmt->execute();
	$ergebnis[$tabelle] = (int) $stmt->fetch()['anzahl'];
}

if ($istKonsole) {
	echo "Installation erfolgreich – Datenbank " . DB_NAME . " angelegt.
";
	if ($konfigAngelegt) {
		echo "config/config.php wurde aus config.example.php angelegt.
";
	}
	foreach ($ergebnis as $tabelle => $anzahl) {
		printf("  %-16s %d
", $tabelle, $anzahl);
	}
	echo "Start: php -S 127.0.0.1:8000 -t public  →  http://127.0.0.1:8000/login.php
";
	echo "Testkonten und Passwort: siehe Kommentar oben in install.php
";
	exit;
}
?>
<!DOCTYPE html>
<html lang="de">
<head>
<meta charset="utf-8">
<title>Ticko – Installation</title>
</head>
<body>
<h1>Installation erfolgreich</h1>
<p>Datenbank <strong><?= htmlspecialchars(DB_NAME) ?></strong> wurde mit allen Tabellen angelegt.</p>
<?php if ($konfigAngelegt): ?>
<p><code>config/config.php</code> wurde automatisch aus <code>config.example.php</code> angelegt.</p>
<?php endif; ?>
<table border="1" cellpadding="6">
	<tr><th>Tabelle</th><th>Datensätze</th></tr>
	<?php foreach ($ergebnis as $tabelle => $anzahl): ?>
	<tr><td><?= htmlspecialchars($tabelle) ?></td><td><?= $anzahl ?></td></tr>
	<?php endforeach; ?>
</table>
<p>Testkonten: siehe Kommentar oben in install.php · Passwort: <code><?= htmlspecialchars(DEMO_PASSWORT) ?></code></p>
<p><strong>Bitte install.php jetzt löschen oder umbenennen.</strong></p>
<p><a href="public/login.php">→ Zur Anmeldung</a></p>
</body>
</html>
