<?php
declare(strict_types=1);

/*
 * Ticko – wird als Erstes von jeder Seite eingebunden.
 * Lädt Konfiguration und Funktionen, sendet Sicherheits-Header, startet die Session.
 */

$konfig = __DIR__ . '/../config/config.php';
if (!is_file($konfig)) {
	// Noch nicht installiert (z. B. frisch geklont): freundlicher Hinweis statt Fehlermeldung.
	// install.php legt config/config.php und die Datenbank in einem Schritt an.
	http_response_code(503);
	header('Content-Type: text/html; charset=utf-8');
	exit('<!DOCTYPE html><html lang="de"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">'
		. '<title>Ticko einrichten</title><style>body{font-family:system-ui,sans-serif;max-width:560px;margin:10vh auto;padding:0 16px;color:#172B4D;line-height:1.5}'
		. 'a.knopf{display:inline-block;background:#0052CC;color:#fff;padding:10px 16px;border-radius:3px;text-decoration:none;font-weight:600}'
		. 'code{background:#F4F5F7;padding:2px 5px;border-radius:3px}</style></head><body>'
		. '<h1>Ticko ist noch nicht eingerichtet</h1>'
		. '<p>Die Installation legt die Konfiguration und die Datenbank mit Testdaten in einem Schritt an.</p>'
		. '<p><a class="knopf" href="../install.php?mode=install">Jetzt installieren</a></p>'
		. '<p>Läuft Ticko mit dem eingebauten PHP-Server, im Projektordner ausführen:<br><code>php install.php install</code></p>'
		. '</body></html>');
}
require_once $konfig;

require_once __DIR__ . '/hilfsfunktionen.php';
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/csrf.php';
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/ungelesen.php';
require_once __DIR__ . '/aufraeumen.php';

// Fehler nie im Browser anzeigen, nur protokollieren (S10)
ini_set('display_errors', '0');
ini_set('log_errors', '1');

// Sicherheits-Header (S13)
header("Content-Security-Policy: default-src 'self'; object-src 'none'; frame-ancestors 'none'; base-uri 'self'; form-action 'self'");
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: strict-origin-when-cross-origin');
header('X-Frame-Options: DENY');
header('X-Robots-Tag: noindex, nofollow');   // internes System: nicht indexieren

session_starten();
