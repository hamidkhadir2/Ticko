<?php
declare(strict_types=1);

/*
 * Ticko – Anmeldung, Sitzung und Zugriffskontrolle
 * S5 Deny by default · S6 sichere Session · S7 Sperre · S8 erster Login · S11 Protokoll
 */

function session_starten(): void
{
	session_set_cookie_params([
		'lifetime' => 0,
		'path'     => '/',
		'secure'   => !empty($_SERVER['HTTPS']),   // auf HTTPS-Servern immer true
		'httponly' => true,
		'samesite' => 'Lax',
	]);
	session_name('TICKOSESSID');
	session_start();

	// Timeout nach Inaktivität
	if (isset($_SESSION['letzte_aktivitaet']) && time() - $_SESSION['letzte_aktivitaet'] > SESSION_TIMEOUT) {
		$_SESSION = [];
		session_regenerate_id(true);
		$_SESSION['meldung'] = ['typ' => 'error', 'text' => 'Du wurdest wegen Inaktivität abgemeldet.'];
	}
	$_SESSION['letzte_aktivitaet'] = time();
}

function client_ip(): string
{
	return $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
}

function protokollieren(?int $userId, string $aktion): void
{
	sql('INSERT INTO activity_log (user_id, action, ip) VALUES (?, ?, ?)', [$userId, $aktion, client_ip()]);
}

// Ist die E-Mail wegen zu vieler Fehlversuche gesperrt?
function login_gesperrt(string $email): bool
{
	$anzahl = sql(
		'SELECT COUNT(*) FROM login_attempts
		 WHERE email = ? AND success = 0 AND attempted_at > NOW() - INTERVAL ' . LOGIN_SPERRE_MINUTEN . ' MINUTE',
		[$email]
	)->fetchColumn();
	return (int) $anzahl >= LOGIN_MAX_VERSUCHE;
}

/*
 * Prüft E-Mail und Passwort. Rückgabe: true bei Erfolg.
 * Fehlermeldung ist bewusst immer gleich (verrät nicht, ob es die E-Mail gibt).
 */
function anmelden(string $email, string $passwort): bool
{
	if (login_gesperrt($email)) {
		return false;
	}

	$benutzer = sql(
		'SELECT id, password_hash, is_active FROM users WHERE email = ?',
		[$email]
	)->fetch();

	$ok = $benutzer !== false
		&& (int) $benutzer['is_active'] === 1
		&& password_verify($passwort, $benutzer['password_hash']);

	sql('INSERT INTO login_attempts (email, ip, success) VALUES (?, ?, ?)', [$email, client_ip(), $ok ? 1 : 0]);

	if (!$ok) {
		protokollieren($benutzer['id'] ?? null, 'login_failed');
		return false;
	}

	// Neue Session-ID gegen Session Fixation (S6)
	session_regenerate_id(true);
	$_SESSION['user_id'] = (int) $benutzer['id'];
	protokollieren((int) $benutzer['id'], 'login_success');

	// Aufbewahrungsfristen durchsetzen: alte Protokolle löschen bzw. IP anonymisieren
	logs_aufraeumen();
	return true;
}

function abmelden(): void
{
	if (isset($_SESSION['user_id'])) {
		protokollieren($_SESSION['user_id'], 'logout');
	}
	$_SESSION = [];
	session_regenerate_id(true);
}

// Angemeldeten Benutzer immer frisch aus der DB laden – Rolle nie aus dem Formular (S5)
function aktueller_benutzer(): ?array
{
	static $benutzer = false;
	if ($benutzer === false) {
		$benutzer = null;
		if (isset($_SESSION['user_id'])) {
			$zeile = sql(
				'SELECT u.id, u.name, u.email, u.is_active, u.must_change_password, r.name AS rolle
				 FROM users u JOIN roles r ON r.id = u.role_id
				 WHERE u.id = ?',
				[$_SESSION['user_id']]
			)->fetch();
			if ($zeile !== false && (int) $zeile['is_active'] === 1) {
				$zeile['id'] = (int) $zeile['id'];
				$benutzer = $zeile;
			} else {
				$_SESSION = [];   // deaktiviert oder gelöscht → abmelden
			}
		}
	}
	return $benutzer;
}

/*
 * Am Anfang jeder geschützten Seite aufrufen.
 * $rollen = erlaubte Rollen, z. B. ['support', 'admin']. Leer = alle angemeldeten.
 */
function anmeldung_pflicht(array $rollen = []): array
{
	$benutzer = aktueller_benutzer();
	if ($benutzer === null) {
		weiterleiten('login.php');
	}

	// Bis zum Passwortwechsel nur „Passwort ändern“ erreichbar (S8)
	if ((int) $benutzer['must_change_password'] === 1 && basename($_SERVER['SCRIPT_NAME']) !== 'passwort_aendern.php') {
		weiterleiten('passwort_aendern.php');
	}

	if ($rollen !== [] && !in_array($benutzer['rolle'], $rollen, true)) {
		http_response_code(403);
		exit('Keine Berechtigung für diese Seite.');
	}
	return $benutzer;
}

function ist_it(array $benutzer): bool
{
	return in_array($benutzer['rolle'], ['support', 'admin'], true);
}
