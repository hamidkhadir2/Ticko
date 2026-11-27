<?php
declare(strict_types=1);

/*
 * Ticko – Queue-01 IT-Queue mit Filtern (F08, F10)
 * Filter: Alle, Offen, Nicht zugewiesen, Mir zugewiesen, Kritisch, Gelöst
 */

require_once __DIR__ . '/../src/demo_daten.php';

$benutzer = demo_benutzer('support');
$seitenTitel = 'IT-Queue';
$aktuelleSeite = 'queue.php';

$istGeloest = fn($t) => in_array($t['status'], ['resolved', 'closed'], true);
$filterListe = [
	'alle'           => ['Alle',             fn($t) => true],
	'offen'          => ['Offen',            fn($t) => !$istGeloest($t)],
	'unzugewiesen'   => ['Nicht zugewiesen', fn($t) => $t['assigned_to'] === null],
	'mir'            => ['Mir zugewiesen',   fn($t) => $t['assigned_to'] === $benutzer['id']],
	'kritisch'       => ['Kritisch',         fn($t) => $t['priority'] === 'critical'],
	'geloest'        => ['Gelöst',           fn($t) => $istGeloest($t)],
];

// Filter nur aus der Weißliste
$filter = $_GET['filter'] ?? 'offen';
if (!array_key_exists($filter, $filterListe)) {
	$filter = 'offen';
}

$tickets = array_filter($demoTickets, $filterListe[$filter][1]);
// Kritische zuerst, dann neueste
$rang = ['critical' => 0, 'high' => 1, 'medium' => 2, 'low' => 3];
usort($tickets, fn($a, $b) => [$rang[$a['priority']], $b['updated_at']] <=> [$rang[$b['priority']], $a['updated_at']]);

require __DIR__ . '/../includes/header.php';
?>
<div class="container">
	<div class="page-head"><h1>IT-Queue</h1></div>

	<ul class="tabs" aria-label="Filter">
		<?php foreach ($filterListe as $wert => [$text, $bedingung]): ?>
			<li><a href="?filter=<?= e($wert) ?>&amp;als=<?= e($benutzer['rolle']) ?>"<?= $filter === $wert ? ' aria-current="true"' : '' ?>><?= e($text) ?><span class="count">(<?= count(array_filter($demoTickets, $bedingung)) ?>)</span></a></li>
		<?php endforeach; ?>
	</ul>

	<div class="card card-table table-wrap">
		<table class="data">
			<caption class="sr-only">Tickets – Filter <?= e($filterListe[$filter][0]) ?></caption>
			<thead><tr><th scope="col">Nr.</th><th scope="col">Betreff</th><th scope="col">Erstellt von</th><th scope="col">Priorität</th><th scope="col">Status</th><th scope="col">Zugewiesen</th><th scope="col"><span class="sr-only">Aktion</span></th></tr></thead>
			<tbody>
			<?php if (count($tickets) === 0): ?>
				<tr><td colspan="7" class="muted" style="text-align:center;padding:32px">Keine Tickets in diesem Filter.</td></tr>
			<?php endif; ?>
			<?php foreach ($tickets as $t): ?>
				<tr>
					<td class="ticket-id">#<?= (int) $t['id'] ?></td>
					<td><a class="row-link" href="ticket.php?id=<?= (int) $t['id'] ?>&amp;als=<?= e($benutzer['rolle']) ?>"><?= e($t['subject']) ?></a><div class="muted" style="font-size:.75rem"><?= e($demoKategorien[$t['category_id']]['name']) ?> · <?= e(datum_kurz($t['updated_at'])) ?></div></td>
					<td><?= e($demoBenutzer[$t['user_id']]['name']) ?></td>
					<td><?= prioritaet_badge($t['priority']) ?></td>
					<td><?= status_badge($t['status']) ?></td>
					<td class="muted"><?= $t['assigned_to'] ? e($demoBenutzer[$t['assigned_to']]['name']) : '–' ?></td>
					<td>
						<?php if ($t['assigned_to'] === null): ?>
							<form action="queue.php" method="post">
								<input type="hidden" name="csrf_token" value="">
								<input type="hidden" name="ticket_id" value="<?= (int) $t['id'] ?>">
								<button type="submit" class="btn btn-secondary btn-small">Mir zuweisen</button>
							</form>
						<?php endif; ?>
					</td>
				</tr>
			<?php endforeach; ?>
			</tbody>
		</table>
	</div>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
