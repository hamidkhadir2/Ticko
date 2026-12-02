<?php
declare(strict_types=1);

/*
 * Ticko – wird als Erstes von jeder Seite eingebunden.
 * Lädt Konfiguration und Funktionen, sendet Sicherheits-Header, startet die Session.
 */

$konfig = __DIR__ . '/../config/config.php';
if (!is_file($konfig)) {
	exit('config/config.php fehlt. Bitte config/config.example.php kopieren und anpassen.');
}
require_once $konfig;

require_once __DIR__ . '/hilfsfunktionen.php';
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/csrf.php';
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/ungelesen.php';

// Fehler nie im Browser anzeigen, nur protokollieren (S10)
ini_set('display_errors', '0');
ini_set('log_errors', '1');

// Sicherheits-Header (S13)
header("Content-Security-Policy: default-src 'self'; object-src 'none'; frame-ancestors 'none'; base-uri 'self'; form-action 'self'");
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: strict-origin-when-cross-origin');
header('X-Frame-Options: DENY');

session_starten();
