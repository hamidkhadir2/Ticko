<?php
declare(strict_types=1);

/*
 * Ticko – Kopfbereich jeder Seite
 * Erwartet vor dem Einbinden:
 *   $seitenTitel  – Titel im Browser-Tab
 *   $aktuelleSeite – Dateiname der aktiven Seite (für aria-current)
 *   $benutzer     – angemeldeter Benutzer oder null (Login-Seite)
 */

require_once __DIR__ . '/../src/hilfsfunktionen.php';
require_once __DIR__ . '/../src/demo_daten.php';

$seitenTitel ??= 'Ticko';
$aktuelleSeite ??= '';
$benutzer ??= null;
?>
<!DOCTYPE html>
<html lang="de">
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<title><?= e($seitenTitel) ?> · Ticko</title>
	<link rel="stylesheet" href="css/style.css">
	<script src="js/app.js" defer></script>
</head>
<body>
<a class="skip-link" href="#inhalt">Zum Inhalt springen</a>
<?php if ($benutzer !== null): ?>
	<?php require __DIR__ . '/nav.php'; ?>
<?php endif; ?>
<main id="inhalt">
