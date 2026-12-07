<?php
declare(strict_types=1);

/*
 * Ticko – Tkt-02 Meine Tickets (F05, F18)
 * SELECT-Beispiel: nur eigene Tickets, neueste zuerst, mit Suche.
 */

require __DIR__ . '/../src/bootstrap.php';

$benutzer = anmeldung_pflicht();

// Filter nur aus einer Weißliste (S12)
$filterListe = [
	'alle'    => ['Alle', ''],
	'offen'   => ['Offen', " AND t.status NOT IN ('resolved','closed')"],
	'geloest' => ['Gelöst', " AND t.status IN ('resolved','closed')"],
];
$filter = $_GET['filter'] ?? 'alle';
if (!is_string($filter) || !array_key_exists($filter, $filterListe)) {
	$filter = 'alle';
}
$suche = is_string($_GET['q'] ?? null) ? trim($_GET['q']) : '';

$basis = 'FROM tickets t JOIN categories c ON c.id = t.category_id
          WHERE t.user_id = :uid' . $filterListe[$filter][1];
$werte = [':uid' => $benutzer['id']];
if ($suche !== '') {
	$basis .= ' AND t.subject LIKE :suche';
	$werte[':suche'] = '%' . $suche . '%';
}
// Seitenweise: erst zählen, dann nur die aktuelle Seite laden
$seiten = seiten_daten((int) sql("SELECT COUNT(*) $basis", $werte)->fetchColumn());
$tickets = sql("SELECT t.id, t.subject, t.priority, t.status, t.updated_at, c.name AS kategorie
                $basis ORDER BY t.updated_at DESC, t.id DESC" . sql_limit($seiten), $werte)->fetchAll();

$gesamt = (int) sql('SELECT COUNT(*) FROM tickets WHERE user_id = ?', [$benutzer['id']])->fetchColumn();

$seitenTitel = 'Meine Tickets';
$aktuelleSeite = 'meine_tickets.php';
require __DIR__ . '/../includes/header.php';
?>
<div class="container">
	<?= meldung_ausgeben() ?>
	<div class="page-head">
		<h1>Meine Tickets</h1>
		<a class="btn btn-primary" href="ticket_neu.php">Neues Ticket</a>
	</div>

	<?php if ($gesamt === 0): ?>
		<div class="card empty">
			<div class="empty-icon" aria-hidden="true">🎫</div>
			<h2>Noch keine Tickets</h2>
			<p>Wenn etwas nicht funktioniert, melde es hier – die IT kümmert sich darum.</p>
			<a class="btn btn-primary" href="ticket_neu.php">Erstes Ticket erstellen</a>
		</div>
	<?php else: ?>
		<div class="page-head">
			<ul class="tabs mb-0" aria-label="Filter">
				<?php foreach ($filterListe as $wert => [$text]): ?>
					<li><a href="?filter=<?= e($wert) ?>"<?= $filter === $wert ? ' aria-current="true"' : '' ?>><?= e($text) ?></a></li>
				<?php endforeach; ?>
			</ul>
			<form class="inline-form" action="meine_tickets.php" method="get" role="search">
				<input type="hidden" name="filter" value="<?= e($filter) ?>">
				<label class="sr-only" for="q">Tickets durchsuchen</label>
				<input class="search" type="search" id="q" name="q" value="<?= e($suche) ?>" placeholder="Betreff suchen …" maxlength="100" data-sofortfilter autocomplete="off">
				<button class="btn btn-secondary btn-small" type="submit">Suchen</button>
			</form>
		</div>
		<div class="card card-table table-wrap">
			<table class="data">
				<caption class="sr-only">Meine Tickets</caption>
				<thead><tr><th scope="col">Nr.</th><th scope="col">Betreff</th><th scope="col">Kategorie</th><th scope="col">Priorität</th><th scope="col">Status</th><th scope="col">Aktualisiert</th></tr></thead>
				<tbody>
				<?php if ($tickets === []): ?>
					<tr><td colspan="6" class="cell-empty">Keine Tickets für diese Auswahl.</td></tr>
				<?php endif; ?>
				<?php foreach ($tickets as $t): ?>
					<tr>
						<td class="ticket-id">#<?= (int) $t['id'] ?></td>
						<td><a class="row-link" href="ticket.php?id=<?= (int) $t['id'] ?>"><?= e($t['subject']) ?></a><?= ungelesen_markierung((int) $t['id'], $ungelesen) ?></td>
						<td class="muted"><?= e($t['kategorie']) ?></td>
						<td><?= prioritaet_badge($t['priority']) ?></td>
						<td><?= status_badge($t['status']) ?></td>
						<td class="muted"><?= e(datum_kurz($t['updated_at'])) ?></td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>
		</div>
		<?= blaettern($seiten, ['filter' => $filter, 'q' => $suche]) ?>
	<?php endif; ?>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
