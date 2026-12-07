<?php
declare(strict_types=1);

/*
 * Ticko – Fehlerseite 404 (Seite nicht gefunden)
 * Wird unter Apache über die RewriteRule in public/.htaccess aufgerufen.
 */

require __DIR__ . '/../src/bootstrap.php';

http_response_code(404);

$benutzer = aktueller_benutzer();
$seitenTitel = 'Seite nicht gefunden';
$oeffentlicheSeite = true;
// Relative Pfade (CSS, Bilder) auch bei tiefen, falschen Adressen richtig auflösen
$basisHref = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/')), '/') . '/';
require __DIR__ . '/../includes/header.php';
?>
<div class="container">
	<div class="page-head"><h1>Seite nicht gefunden</h1></div>
	<div class="card empty">
		<div class="empty-icon" aria-hidden="true">🔎</div>
		<h2>Diese Adresse gibt es in Ticko nicht</h2>
		<p>Vielleicht wurde ein Link falsch eingegeben oder das Ticket existiert nicht mehr.</p>
		<?php if ($benutzer !== null): ?>
			<a class="btn btn-primary" href="dashboard.php">Zum Dashboard</a>
		<?php else: ?>
			<a class="btn btn-primary" href="login.php">Zur Anmeldung</a>
		<?php endif; ?>
	</div>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
