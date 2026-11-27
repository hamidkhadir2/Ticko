<?php
declare(strict_types=1);

/*
 * Ticko – Dash-01 Dashboard (rollenbasiert, F16)
 * Mitarbeiter sieht eigene Kennzahlen, IT-Support/Admin sieht Gesamtzahlen.
 */

require_once __DIR__ . '/../src/demo_daten.php';

$benutzer = demo_benutzer('employee');
$seitenTitel = 'Dashboard';
$aktuelleSeite = 'dashboard.php';

$istMitarbeiter = $benutzer['rolle'] === 'employee';

// Mitarbeiter: nur eigene Tickets; IT/Admin: alle
$tickets = array_filter($demoTickets, fn($t) => !$istMitarbeiter || $t['user_id'] === $benutzer['id']);
$zaehle = fn(callable $bedingung) => count(array_filter($tickets, $bedingung));

if ($istMitarbeiter) {
	$kennzahlen = [
		['wert' => $zaehle(fn($t) => $t['status'] === 'open'),        'text' => 'Offen'],
		['wert' => $zaehle(fn($t) => $t['status'] === 'in_progress'), 'text' => 'In Bearbeitung'],
		['wert' => $zaehle(fn($t) => $t['status'] === 'waiting'),     'text' => 'Wartet auf dich'],
		['wert' => $zaehle(fn($t) => in_array($t['status'], ['resolved', 'closed'], true)), 'text' => 'Gelöst (30 Tage)'],
	];
} else {
	$kennzahlen = [
		['wert' => count($tickets),                                                   'text' => 'Tickets gesamt'],
		['wert' => $zaehle(fn($t) => !in_array($t['status'], ['resolved', 'closed'], true)), 'text' => 'Offen'],
		['wert' => $zaehle(fn($t) => $t['priority'] === 'critical'),                  'text' => 'Kritisch'],
		['wert' => $zaehle(fn($t) => $t['assigned_to'] === null),                     'text' => 'Nicht zugewiesen'],
	];
}

// Zuletzt aktualisiert – neueste zuerst
usort($tickets, fn($a, $b) => strcmp($b['updated_at'], $a['updated_at']));
$zuletzt = array_slice($tickets, 0, 5);

$vorname = explode(' ', $benutzer['name'])[0];

require __DIR__ . '/../includes/header.php';
?>
<div class="container">
	<div class="page-head">
		<h1>Guten Morgen, <?= e($vorname) ?></h1>
		<?php if ($istMitarbeiter): ?>
			<a class="btn btn-primary" href="ticket_neu.php">Neues Ticket</a>
		<?php else: ?>
			<a class="btn btn-primary" href="queue.php">Zur IT-Queue</a>
		<?php endif; ?>
	</div>

	<section class="grid-kpi" aria-label="Kennzahlen">
		<?php foreach ($kennzahlen as $k): ?>
			<div class="card">
				<div class="kpi-value"><?= (int) $k['wert'] ?></div>
				<div class="kpi-label"><?= e($k['text']) ?></div>
			</div>
		<?php endforeach; ?>
	</section>

	<h2 style="margin-bottom:12px">Zuletzt aktualisiert</h2>
	<div class="card card-table table-wrap">
		<table class="data">
			<caption class="sr-only">Zuletzt aktualisierte Tickets</caption>
			<thead><tr><th scope="col">Nr.</th><th scope="col">Betreff</th><th scope="col">Priorität</th><th scope="col">Status</th><th scope="col">Aktualisiert</th></tr></thead>
			<tbody>
			<?php foreach ($zuletzt as $t): ?>
				<tr>
					<td class="ticket-id">#<?= (int) $t['id'] ?></td>
					<td><a class="row-link" href="ticket.php?id=<?= (int) $t['id'] ?>&amp;als=<?= e($benutzer['rolle']) ?>"><?= e($t['subject']) ?></a></td>
					<td><?= prioritaet_badge($t['priority']) ?></td>
					<td><?= status_badge($t['status']) ?></td>
					<td class="muted"><?= e(datum_kurz($t['updated_at'])) ?></td>
				</tr>
			<?php endforeach; ?>
			</tbody>
		</table>
	</div>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
