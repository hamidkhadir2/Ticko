<?php
declare(strict_types=1);

/*
 * Ticko – Aufbewahrungsfristen für Protokolle (DSGVO Art. 5 Abs. 1 lit. e: Speicherbegrenzung)
 *
 * Läuft nach jeder erfolgreichen Anmeldung (siehe anmelden() in auth.php) – kein Cron nötig.
 *   login_attempts : nach LOGIN_LOG_TAGE (30) Tagen löschen – die Sperre braucht nur 15 Minuten
 *   activity_log   : IP nach IP_ANONYM_TAGE (90) Tagen auf 0.0.0.0 setzen (Ereignis bleibt erhalten),
 *                    Einträge nach AKTIVITAET_LOG_TAGE (365) Tagen löschen
 * Tickets, Kommentare, Verlauf und Benutzer werden hier NIE angefasst.
 * Die Fristen stehen in config/config.php; fehlen sie dort (ältere config), gelten die Standardwerte.
 */

function frist(string $name, int $standard): int
{
	return defined($name) ? max(1, (int) constant($name)) : $standard;
}

function logs_aufraeumen(): void
{
	try {
		sql(
			'DELETE FROM login_attempts WHERE attempted_at < NOW() - INTERVAL ? DAY',
			[frist('LOGIN_LOG_TAGE', 30)]
		);
		sql(
			"UPDATE activity_log SET ip = '0.0.0.0'
			 WHERE created_at < NOW() - INTERVAL ? DAY AND ip <> '0.0.0.0'",
			[frist('IP_ANONYM_TAGE', 90)]
		);
		sql(
			'DELETE FROM activity_log WHERE created_at < NOW() - INTERVAL ? DAY',
			[frist('AKTIVITAET_LOG_TAGE', 365)]
		);
	} catch (PDOException $e) {
		// Aufräumen darf die Anmeldung nie verhindern – Fehler nur ins Server-Log (S10)
		error_log('Ticko Aufräumen: ' . $e->getMessage());
	}
}
