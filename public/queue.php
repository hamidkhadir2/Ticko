<?php
declare(strict_types=1);

/*
 * Ticko – Queue-01 IT-Queue mit Filtern (F08, F10, F18)
 */

require __DIR__ . '/../src/bootstrap.php';

$benutzer = anmeldung_pflicht(['support', 'admin']);

// „Mir zuweisen“ – nur wenn noch niemand zugewiesen ist (keine doppelte Zuweisung)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
	csrf_pruefen();
	$ticketId = post_int('ticket_id');
	$ticket = $ticketId ? sql('SELECT id, status, assigned_to FROM tickets WHERE id = ?', [$ticketId])->fetch() : false;

	if ($ticket === false) {
		meldung('error', 'Ticket nicht gefunden.');
	} else {
		$pdo = db();
		$pdo->beginTransaction();
		// Bedingung im UPDATE verhindert Doppelzuweisung, falls zwei gleichzeitig klicken
		$geaendert = sql('UPDATE tickets SET assigned_to = ? WHERE id = ? AND assigned_to IS NULL', [$benutzer['id'], $ticketId])->rowCount();
		if ($geaendert === 1 && $ticket['status'] === 'open') {
			sql("UPDATE tickets SET status = 'in_progress' WHERE id = ?", [$ticketId]);
			sql("INSERT INTO ticket_history (ticket_id, user_id, old_status, new_status) VALUES (?, ?, 'open', 'in_progress')", [$ticketId, $benutzer['id']]);
		}
		$pdo->commit();
		meldung($geaendert === 1 ? 'success' : 'error', $geaendert === 1 ? 'Ticket #' . $ticketId . ' ist jetzt dir zugewiesen.' : 'Das Ticket wurde bereits zugewiesen.');
	}
	weiterleiten('queue.php?filter=mir');
}

// Filter aus einer Weißliste (S12)
$offen = "t.status NOT IN ('resolved','closed')";
$filterListe = [
	'alle'         => ['Alle',             '1 = 1'],
	'offen'        => ['Offen',            $offen],
	'unzugewiesen' => ['Nicht zugewiesen', "t.assigned_to IS NULL AND $offen"],
	'mir'          => ['Mir zugewiesen',   "t.assigned_to = :uid AND $offen"],
	'kritisch'     => ['Kritisch',         "t.priority = 'critical' AND $offen"],
	'geloest'      => ['Gelöst',           "t.status IN ('resolved','closed')"],
];
$filter = $_GET['filter'] ?? 'offen';
if (!is_string($filter) || !array_key_exists($filter, $filterListe)) {
	$filter = 'offen';
}
$suche = is_string($_GET['q'] ?? null) ? trim($_GET['q']) : '';

// Anzahl je Filter – alle sechs Zahlen in EINER Abfrage statt sechs einzelnen.
// Bedingungen und Spaltennamen stammen nur aus der Weißliste oben, nie aus Benutzereingaben.
$spalten = [];
foreach ($filterListe as $wert => [, $bedingung]) {
	$spalten[] = "SUM(CASE WHEN $bedingung THEN 1 ELSE 0 END) AS `$wert`";
}
$zeile = sql('SELECT ' . implode(', ', $spalten) . ' FROM tickets t', [':uid' => $benutzer['id']])->fetch();
$anzahl = array_map('intval', $zeile ?: array_fill_keys(array_keys($filterListe), 0));

$bedingung = $filterListe[$filter][1];
$werte = str_contains($bedingung, ':uid') ? [':uid' => $benutzer['id']] : [];
$basis = "FROM tickets t
            JOIN categories c ON c.id = t.category_id
            JOIN users e ON e.id = t.user_id
            LEFT JOIN users z ON z.id = t.assigned_to
            WHERE $bedingung";
if ($suche !== '') {
	$basis .= ' AND (t.subject LIKE :suche OR e.name LIKE :suche2)';
	$werte[':suche'] = $werte[':suche2'] = '%' . $suche . '%';
}
// Seitenweise: erst zählen, dann nur die aktuelle Seite laden
$seiten = seiten_daten((int) sql("SELECT COUNT(*) $basis", $werte)->fetchColumn());
// Kritische zuerst, dann neueste
$tickets = sql("SELECT t.id, t.subject, t.priority, t.status, t.updated_at, t.assigned_to,
                       c.name AS kategorie, e.name AS ersteller, z.name AS zustaendig
                $basis
                ORDER BY FIELD(t.priority, 'critical', 'high', 'medium', 'low'), t.updated_at DESC, t.id DESC"
	. sql_limit($seiten), $werte)->fetchAll();

$seitenTitel = 'IT-Queue';
$aktuelleSeite = 'queue.php';
require __DIR__ . '/../includes/header.php';
?>
<div class="container">
	<?= meldung_ausgeben() ?>
	<div class="page-head">
		<h1>IT-Queue</h1>
		<form class="inline-form" action="queue.php" method="get" role="search">
			<input type="hidden" name="filter" value="<?= e($filter) ?>">
			<label class="sr-only" for="q">Tickets durchsuchen</label>
			<input class="search" type="search" id="q" name="q" value="<?= e($suche) ?>" placeholder="Betreff oder Name …" maxlength="100" data-sofortfilter autocomplete="off">
			<button class="btn btn-secondary btn-small" type="submit">Suchen</button>
		</form>
	</div>

	<ul class="tabs" aria-label="Filter">
		<?php foreach ($filterListe as $wert => [$text]): ?>
			<li><a href="?filter=<?= e($wert) ?>"<?= $filter === $wert ? ' aria-current="true"' : '' ?>><?= e($text) ?> <span class="count">(<?= $anzahl[$wert] ?>)</span></a></li>
		<?php endforeach; ?>
	</ul>

	<div class="card card-table table-wrap">
		<table class="data">
			<caption class="sr-only">Tickets – Filter <?= e($filterListe[$filter][0]) ?></caption>
			<thead><tr><th scope="col">Nr.</th><th scope="col">Betreff</th><th scope="col">Erstellt von</th><th scope="col">Priorität</th><th scope="col">Status</th><th scope="col">Zugewiesen</th><th scope="col"><span class="sr-only">Aktion</span></th></tr></thead>
			<tbody>
			<?php if ($tickets === []): ?>
				<tr><td colspan="7" class="cell-empty">Keine Tickets in diesem Filter.</td></tr>
			<?php endif; ?>
			<?php foreach ($tickets as $t): ?>
				<tr>
					<td class="ticket-id">#<?= (int) $t['id'] ?></td>
					<td><a class="row-link" href="ticket.php?id=<?= (int) $t['id'] ?>"><?= e($t['subject']) ?></a><?= ungelesen_markierung((int) $t['id'], $ungelesen) ?><div class="muted small"><?= e($t['kategorie']) ?> · <?= e(datum_kurz($t['updated_at'])) ?></div></td>
					<td><?= e($t['ersteller']) ?></td>
					<td><?= prioritaet_badge($t['priority']) ?></td>
					<td><?= status_badge($t['status']) ?></td>
					<td class="muted"><?= $t['zustaendig'] ? e($t['zustaendig']) : '–' ?></td>
					<td>
						<?php if ($t['assigned_to'] === null && !in_array($t['status'], ['resolved', 'closed'], true)): ?>
							<form action="queue.php" method="post">
								<?= csrf_feld() ?>
								<input type="hidden" name="ticket_id" value="<?= (int) $t['id'] ?>">
								<button type="submit" class="btn btn-small btn-zuweisen" data-laedt-text="Wird zugewiesen …"><?= icon('zuweisen') ?><span>Mir zuweisen</span><span class="sr-only">: Ticket #<?= (int) $t['id'] ?></span></button>
							</form>
						<?php endif; ?>
					</td>
				</tr>
			<?php endforeach; ?>
			</tbody>
		</table>
	</div>
	<?= blaettern($seiten, ['filter' => $filter, 'q' => $suche]) ?>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
