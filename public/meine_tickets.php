<?php
declare(strict_types=1);

/*
 * Ticko – Tkt-02 Meine Tickets (F05)
 * Nur eigene Tickets, neueste zuerst. Leerer Zustand: ?leer=1 (Tkt-02-Empty).
 */

require_once __DIR__ . '/../src/demo_daten.php';

$benutzer = demo_benutzer('employee');
$seitenTitel = 'Meine Tickets';
$aktuelleSeite = 'meine_tickets.php';

$tickets = array_filter($demoTickets, fn($t) => $t['user_id'] === $benutzer['id']);
if (isset($_GET['leer'])) {
	$tickets = [];
}

// Filter nur gegen eine Weißliste (S12)
$filter = $_GET['filter'] ?? 'alle';
$erlaubt = ['alle' => 'Alle', 'offen' => 'Offen', 'geloest' => 'Gelöst'];
if (!array_key_exists($filter, $erlaubt)) {
	$filter = 'alle';
}
$istGeloest = fn($t) => in_array($t['status'], ['resolved', 'closed'], true);
$gefiltert = array_filter($tickets, fn($t) => match ($filter) {
	'offen'   => !$istGeloest($t),
	'geloest' => $istGeloest($t),
	default   => true,
});
usort($gefiltert, fn($a, $b) => strcmp($b['updated_at'], $a['updated_at']));

require __DIR__ . '/../includes/header.php';
?>
<div class="container">
	<div class="page-head">
		<h1>Meine Tickets</h1>
		<a class="btn btn-primary" href="ticket_neu.php">Neues Ticket</a>
	</div>

	<?php if (count($tickets) === 0): ?>
		<div class="card empty">
			<div class="empty-icon" aria-hidden="true">🎫</div>
			<h2>Noch keine Tickets</h2>
			<p>Wenn etwas nicht funktioniert, melde es hier – die IT kümmert sich darum.</p>
			<a class="btn btn-primary" href="ticket_neu.php">Erstes Ticket erstellen</a>
		</div>
	<?php else: ?>
		<ul class="tabs" aria-label="Filter">
			<?php foreach ($erlaubt as $wert => $text): ?>
				<li><a href="?filter=<?= e($wert) ?>"<?= $filter === $wert ? ' aria-current="true"' : '' ?>><?= e($text) ?></a></li>
			<?php endforeach; ?>
		</ul>
		<div class="card card-table table-wrap">
			<table class="data">
				<caption class="sr-only">Meine Tickets</caption>
				<thead><tr><th scope="col">Nr.</th><th scope="col">Betreff</th><th scope="col">Kategorie</th><th scope="col">Priorität</th><th scope="col">Status</th><th scope="col">Aktualisiert</th></tr></thead>
				<tbody>
				<?php foreach ($gefiltert as $t): ?>
					<tr>
						<td class="ticket-id">#<?= (int) $t['id'] ?></td>
						<td><a class="row-link" href="ticket.php?id=<?= (int) $t['id'] ?>"><?= e($t['subject']) ?></a></td>
						<td class="muted"><?= e($demoKategorien[$t['category_id']]['name']) ?></td>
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
