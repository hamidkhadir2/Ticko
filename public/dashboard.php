<?php
declare(strict_types=1);

/*
 * Ticko – Dash-01 Dashboard (rollenbasiert, F16)
 * Mitarbeiter: eigene Kennzahlen · IT-Support/Admin: Gesamtzahlen
 */

require __DIR__ . '/../src/bootstrap.php';

$benutzer = anmeldung_pflicht();
$istIt = ist_it($benutzer);

if ($istIt) {
	$z = sql(
		"SELECT COUNT(*) AS gesamt,
		        SUM(status NOT IN ('resolved','closed')) AS offen,
		        SUM(priority = 'critical' AND status NOT IN ('resolved','closed')) AS kritisch,
		        SUM(assigned_to IS NULL AND status NOT IN ('resolved','closed')) AS unzugewiesen
		 FROM tickets"
	)->fetch();
	$kennzahlen = [
		[$z['gesamt'], 'Tickets gesamt'],
		[$z['offen'], 'Offen'],
		[$z['kritisch'], 'Kritisch'],
		[$z['unzugewiesen'], 'Nicht zugewiesen'],
	];
	$liste = sql(
		'SELECT id, subject, priority, status, updated_at FROM tickets ORDER BY updated_at DESC LIMIT 5'
	)->fetchAll();
} else {
	$z = sql(
		"SELECT SUM(status = 'open') AS offen,
		        SUM(status = 'in_progress') AS bearbeitung,
		        SUM(status = 'waiting') AS wartend,
		        SUM(status IN ('resolved','closed') AND updated_at > NOW() - INTERVAL 30 DAY) AS geloest
		 FROM tickets WHERE user_id = ?",
		[$benutzer['id']]
	)->fetch();
	$kennzahlen = [
		[$z['offen'], 'Offen'],
		[$z['bearbeitung'], 'In Bearbeitung'],
		[$z['wartend'], 'Wartet auf dich'],
		[$z['geloest'], 'Gelöst (30 Tage)'],
	];
	$liste = sql(
		'SELECT id, subject, priority, status, updated_at FROM tickets WHERE user_id = ? ORDER BY updated_at DESC LIMIT 5',
		[$benutzer['id']]
	)->fetchAll();
}

$stunde = (int) date('G');
$gruss = $stunde < 11 ? 'Guten Morgen' : ($stunde < 18 ? 'Guten Tag' : 'Guten Abend');
$vorname = explode(' ', $benutzer['name'])[0];

$seitenTitel = 'Dashboard';
$aktuelleSeite = 'dashboard.php';
require __DIR__ . '/../includes/header.php';
?>
<div class="container">
	<?= meldung_ausgeben() ?>
	<div class="page-head">
		<h1><?= e($gruss) ?>, <?= e($vorname) ?></h1>
		<?php if ($istIt): ?>
			<a class="btn btn-primary" href="queue.php">Zur IT-Queue</a>
		<?php else: ?>
			<a class="btn btn-primary" href="ticket_neu.php">Neues Ticket</a>
		<?php endif; ?>
	</div>

	<section class="grid-kpi" aria-label="Kennzahlen">
		<?php foreach ($kennzahlen as [$wert, $text]): ?>
			<div class="kpi">
				<span class="kpi-label"><?= e($text) ?></span>
				<span class="kpi-value<?= $text === 'Kritisch' && (int) $wert > 0 ? ' kpi-kritisch' : '' ?>"><?= (int) $wert ?></span>
			</div>
		<?php endforeach; ?>
	</section>

	<!-- Neuigkeiten: roter Zähler für neue Tickets (nur IT-Support, nicht Admin) -->
	<?php if ($benutzer['rolle'] === 'support'): ?>
		<section class="neuigkeiten" aria-label="Neuigkeiten">
			<a class="neuigkeit" href="queue.php?filter=unzugewiesen"><?= icon('ticket_neu.php') ?><span>Neue Tickets</span><?= zaehler($ungelesenSumme['neu'], 'neue Tickets', true) ?></a>
		</section>
	<?php endif; ?>

	<h2 class="mb-sm">Zuletzt aktualisiert</h2>
	<?php if ($liste === []): ?>
		<div class="card empty">
			<div class="empty-icon" aria-hidden="true">🎫</div>
			<h2>Noch keine Tickets</h2>
			<p>Wenn etwas nicht funktioniert, melde es hier – die IT kümmert sich darum.</p>
			<a class="btn btn-primary" href="ticket_neu.php">Erstes Ticket erstellen</a>
		</div>
	<?php else: ?>
		<div class="card card-table table-wrap">
			<table class="data">
				<caption class="sr-only">Zuletzt aktualisierte Tickets</caption>
				<thead><tr><th scope="col">Nr.</th><th scope="col">Betreff</th><th scope="col">Priorität</th><th scope="col">Status</th><th scope="col">Aktualisiert</th></tr></thead>
				<tbody>
				<?php foreach ($liste as $t): ?>
					<tr>
						<td class="ticket-id">#<?= (int) $t['id'] ?></td>
						<td><a class="row-link" href="ticket.php?id=<?= (int) $t['id'] ?>"><?= e($t['subject']) ?></a><?= ungelesen_markierung((int) $t['id'], $ungelesen) ?></td>
						<td><?= prioritaet_badge($t['priority']) ?></td>
						<td><?= status_badge($t['status']) ?></td>
						<td class="muted"><?= e(datum_kurz($t['updated_at'])) ?></td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>
		</div>
	<?php endif; ?>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
