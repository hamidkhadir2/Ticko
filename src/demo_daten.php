<?php
declare(strict_types=1);

/*
 * Ticko – Demo-Daten für das Frontend (Sprint 1)
 * Gleiche Inhalte wie in install.php / seed.sql.
 * Wird später durch PDO-Abfragen auf die Datenbank ersetzt.
 */

$demoBenutzer = [
	1 => ['id' => 1, 'name' => 'Elif Admin',   'email' => 'admin@ticko.local',        'rolle' => 'admin',    'aktiv' => true],
	2 => ['id' => 2, 'name' => 'Murat Yilmaz', 'email' => 'murat.yilmaz@ticko.local', 'rolle' => 'support',  'aktiv' => true],
	3 => ['id' => 3, 'name' => 'Lena Becker',  'email' => 'lena.becker@ticko.local',  'rolle' => 'support',  'aktiv' => true],
	4 => ['id' => 4, 'name' => 'Sabine Klein', 'email' => 'sabine.klein@ticko.local', 'rolle' => 'employee', 'aktiv' => true],
	5 => ['id' => 5, 'name' => 'Jonas Weber',  'email' => 'jonas.weber@ticko.local',  'rolle' => 'employee', 'aktiv' => true],
	6 => ['id' => 6, 'name' => 'Anna Schmidt', 'email' => 'anna.schmidt@ticko.local', 'rolle' => 'employee', 'aktiv' => true],
	7 => ['id' => 7, 'name' => 'Tom Alt',      'email' => 'tom.alt@ticko.local',      'rolle' => 'employee', 'aktiv' => false],
];

$demoKategorien = [
	1 => ['id' => 1, 'name' => 'Hardware',       'beschreibung' => 'PC, Drucker, Monitor, Maus, Tastatur'],
	2 => ['id' => 2, 'name' => 'Software',       'beschreibung' => 'Programme, Lizenzen, Updates'],
	3 => ['id' => 3, 'name' => 'Netzwerk',       'beschreibung' => 'WLAN, LAN, VPN, Internet'],
	4 => ['id' => 4, 'name' => 'Konto & Zugang', 'beschreibung' => 'Passwort, Berechtigungen, E-Mail-Konto'],
	5 => ['id' => 5, 'name' => 'Sonstiges',      'beschreibung' => 'Alles, was in keine andere Kategorie passt'],
];

$demoTickets = [
	1043 => ['id' => 1043, 'user_id' => 5, 'assigned_to' => 2,    'category_id' => 3, 'subject' => 'Server-Ausfall Warenwirtschaft',      'priority' => 'critical', 'status' => 'in_progress', 'updated_at' => '2026-11-27 09:15:00', 'description' => 'Die Warenwirtschaft ist für die ganze Abteilung nicht erreichbar.'],
	1042 => ['id' => 1042, 'user_id' => 4, 'assigned_to' => 2,    'category_id' => 1, 'subject' => 'Drucker im 2. OG druckt nicht',       'priority' => 'medium',   'status' => 'waiting',     'updated_at' => '2026-11-27 09:25:00', 'description' => 'Seit heute Morgen kommt beim Drucken die Meldung „Offline“. Neustart hat nicht geholfen.'],
	1040 => ['id' => 1040, 'user_id' => 6, 'assigned_to' => null, 'category_id' => 4, 'subject' => 'Zugriff auf Laufwerk Marketing',      'priority' => 'medium',   'status' => 'open',        'updated_at' => '2026-11-26 14:20:00', 'description' => 'Ich brauche Lesezugriff auf das Laufwerk M: für das neue Projekt.'],
	1039 => ['id' => 1039, 'user_id' => 4, 'assigned_to' => 2,    'category_id' => 3, 'subject' => 'VPN-Zugang funktioniert nicht',       'priority' => 'high',     'status' => 'in_progress', 'updated_at' => '2026-11-27 08:12:00', 'description' => 'Im Homeoffice kommt beim VPN die Meldung „Authentifizierung fehlgeschlagen“.'],
	1036 => ['id' => 1036, 'user_id' => 5, 'assigned_to' => 3,    'category_id' => 2, 'subject' => 'Excel stürzt beim Öffnen ab',         'priority' => 'medium',   'status' => 'in_progress', 'updated_at' => '2026-11-26 11:00:00', 'description' => 'Seit dem Update stürzt Excel bei jeder Datei mit Makros ab.'],
	1034 => ['id' => 1034, 'user_id' => 5, 'assigned_to' => null, 'category_id' => 3, 'subject' => 'Kein Internet im Besprechungsraum B', 'priority' => 'high',     'status' => 'open',        'updated_at' => '2026-11-26 08:40:00', 'description' => 'Im Raum B verbindet sich kein Laptop mit dem WLAN.'],
	1031 => ['id' => 1031, 'user_id' => 4, 'assigned_to' => null, 'category_id' => 1, 'subject' => 'Neue Maus benötigt',                  'priority' => 'low',      'status' => 'open',        'updated_at' => '2026-11-25 10:15:00', 'description' => 'Die linke Maustaste reagiert nur noch manchmal.'],
	1025 => ['id' => 1025, 'user_id' => 4, 'assigned_to' => 3,    'category_id' => 4, 'subject' => 'Passwort für E-Mail vergessen',       'priority' => 'medium',   'status' => 'resolved',    'updated_at' => '2026-11-23 10:30:00', 'description' => 'Ich komme nicht mehr in mein E-Mail-Konto.'],
	1020 => ['id' => 1020, 'user_id' => 5, 'assigned_to' => 2,    'category_id' => 1, 'subject' => 'Monitor flackert',                    'priority' => 'low',      'status' => 'closed',      'updated_at' => '2026-11-21 09:00:00', 'description' => 'Der zweite Monitor flackert alle paar Minuten.'],
];

// Verlauf von Ticket #1042 (Antworten, System-Eintrag, interne Notiz)
$demoVerlauf1042 = [
	['typ' => 'antwort', 'autor' => 'Sabine K.', 'zeit' => '09:02', 'text' => 'Seit heute Morgen kommt beim Drucken die Meldung „Offline“. Neustart hat nicht geholfen.'],
	['typ' => 'system',  'autor' => 'System',    'zeit' => '09:20', 'text' => 'Status: Offen → In Bearbeitung · zugewiesen an Murat Y.'],
	['typ' => 'intern',  'autor' => 'Murat Y.',  'zeit' => '09:21', 'text' => 'Treiber ist aktuell, Netzwerkkabel prüfen.'],
	['typ' => 'antwort', 'autor' => 'Murat Y.',  'zeit' => '09:25', 'text' => 'Ist am Drucker ein grünes Licht zu sehen? Bitte kurz antworten.'],
	['typ' => 'system',  'autor' => 'System',    'zeit' => '09:25', 'text' => 'Status: In Bearbeitung → Wartend · Rückfrage'],
];

/*
 * Nur für die Vorschau ohne Login: ?als=employee|support|admin
 * wählt den Demo-Benutzer. Später kommt der Benutzer aus der Session.
 */
function demo_benutzer(string $standardRolle): array
{
	global $demoBenutzer;
	$rollen = ['employee' => 4, 'support' => 2, 'admin' => 1];   // Sabine, Murat, Elif
	$rolle = $_GET['als'] ?? $standardRolle;
	if (!array_key_exists($rolle, $rollen)) {                     // Weißliste
		$rolle = $standardRolle;
	}
	return $demoBenutzer[$rollen[$rolle]];
}
