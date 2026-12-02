<?php
declare(strict_types=1);

/*
 * Ticko – Kopfbereich jeder Seite
 * Erwartet vor dem Einbinden (nach src/bootstrap.php):
 *   $seitenTitel   – Titel im Browser-Tab
 *   $aktuelleSeite – Dateiname der aktiven Seite (für aria-current)
 *   $benutzer      – angemeldeter Benutzer oder null (Login-Seite)
 */

$seitenTitel ??= 'Ticko';
$aktuelleSeite ??= '';
$benutzer ??= null;
$mitNavigation = $benutzer !== null && (int) $benutzer['must_change_password'] === 0;

$rolle = $benutzer['rolle'] ?? '';

// mit-sidebar: angemeldet · auth-seite: Login / erzwungene Passwortänderung (ohne Menü, eine Bildschirmseite)
// Neuigkeiten für rote Zähler (Navigation, Dashboard, Tabellen)
$ungelesen = $mitNavigation ? ungelesen_je_ticket($benutzer) : [];
$ungelesenSumme = ungelesen_summen($ungelesen);

// $oeffentlicheSeite: Impressum/Datenschutz ohne Anmeldung – schlichtes Layout statt Login-Design
$oeffentlicheSeite ??= false;
$koerperKlassen = [$mitNavigation ? 'mit-sidebar' : ($oeffentlicheSeite ? 'oeffentlich' : 'auth-seite')];
if (isset(ROLLE_LABEL[$rolle])) {
	$koerperKlassen[] = 'rolle-' . $rolle;
}
?>
<!DOCTYPE html>
<html lang="de">
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<title><?= e($seitenTitel) ?> · Ticko</title>
	<link rel="icon" href="img/logo.svg" type="image/svg+xml">
	<link rel="stylesheet" href="css/style.css">
	<script src="js/app.js" defer></script>
</head>
<body class="<?= e(implode(' ', $koerperKlassen)) ?>">
<a class="skip-link" href="#inhalt">Zum Inhalt springen</a>
<?php if ($mitNavigation): ?>
	<?php require __DIR__ . '/nav.php'; ?>
<?php endif; ?>
<main id="inhalt">
<?php if ($mitNavigation): ?>
	<!-- Orientierung: In welchem Bereich und auf welcher Seite bin ich? -->
	<nav class="kontextleiste" aria-label="Brotkrumen">
		<ol class="brotkrumen">
			<li><a class="rolle-chip rolle-chip-<?= e($rolle) ?>" href="dashboard.php"><?= rolle_bild($rolle, 20) ?><?= e(ROLLE_BEREICH[$rolle] ?? '') ?></a></li>
			<?php
			// Unterseite (z. B. Ticket-Detail): übergeordneten Menüpunkt als Zwischenschritt zeigen
			$elternText = $links[$aktuelleSeite] ?? null;
			$istUnterseite = $elternText !== null && basename($_SERVER['SCRIPT_NAME'] ?? '') !== $aktuelleSeite;
			?>
			<?php if ($istUnterseite): ?>
				<li><a href="<?= e($aktuelleSeite) ?>"><?= icon($aktuelleSeite) ?><?= e($elternText) ?></a></li>
			<?php endif; ?>
			<li><span aria-current="page"><?= $istUnterseite ? '' : icon($aktuelleSeite) ?><?= e($seitenTitel) ?></span></li>
		</ol>
	</nav>
<?php endif; ?>
