<?php
declare(strict_types=1);

/*
 * Ticko – Adm-02 Kategorienverwaltung (F15)
 * DELETE-Beispiel: Löschen nur, wenn keine Tickets an der Kategorie hängen.
 */

require __DIR__ . '/../src/bootstrap.php';

$benutzer = anmeldung_pflicht(['admin']);

$bearbeitenId = filter_input(INPUT_GET, 'bearbeiten', FILTER_VALIDATE_INT) ?: null;
$werte = ['name' => '', 'beschreibung' => ''];
$fehler = [];

if ($bearbeitenId) {
	$k = sql('SELECT name, description FROM categories WHERE id = ?', [$bearbeitenId])->fetch();
	if ($k === false) {
		$bearbeitenId = null;
	} else {
		$werte = ['name' => $k['name'], 'beschreibung' => (string) $k['description']];
	}
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
	csrf_pruefen();
	$aktion = post_text('aktion');

	if ($aktion === 'loeschen') {
		$id = post_int('kategorie_id');
		// Bedingung direkt im DELETE – zusätzlich schützt der Fremdschlüssel (RESTRICT)
		$geloescht = sql(
			'DELETE FROM categories WHERE id = ? AND NOT EXISTS (SELECT 1 FROM tickets WHERE category_id = ?)',
			[$id, $id]
		)->rowCount();
		meldung($geloescht === 1 ? 'success' : 'error', $geloescht === 1 ? 'Kategorie gelöscht.' : 'Kategorien mit Tickets können nicht gelöscht werden.');
		weiterleiten('admin_kategorien.php');
	}

	if ($aktion === 'speichern') {
		$id = post_int('kategorie_id');
		$werte = ['name' => post_text('name'), 'beschreibung' => post_text('beschreibung')];

		if ($werte['name'] === '' || laenge($werte['name']) > 100) {
			$fehler['name'] = 'Bitte einen Namen eingeben (max. 100 Zeichen).';
		} elseif (sql('SELECT 1 FROM categories WHERE name = ? AND id <> ?', [$werte['name'], $id ?? 0])->fetch()) {
			$fehler['name'] = 'Diese Kategorie gibt es schon.';
		}
		if (laenge($werte['beschreibung']) > 255) {
			$fehler['beschreibung'] = 'Höchstens 255 Zeichen.';
		}

		if ($fehler === []) {
			if ($id) {
				sql('UPDATE categories SET name = ?, description = ? WHERE id = ?', [$werte['name'], $werte['beschreibung'] ?: null, $id]);
				meldung('success', 'Kategorie gespeichert.');
			} else {
				sql('INSERT INTO categories (name, description) VALUES (?, ?)', [$werte['name'], $werte['beschreibung'] ?: null]);
				meldung('success', 'Kategorie angelegt.');
			}
			weiterleiten('admin_kategorien.php');
		}
		$bearbeitenId = $id;
	}
}

// Suche nach Name oder Beschreibung, seitenweise Anzeige
$suche = is_string($_GET['q'] ?? null) ? trim($_GET['q']) : '';
$bedingung = '';
$suchWerte = [];
if ($suche !== '') {
	$bedingung = ' WHERE (c.name LIKE :suche OR c.description LIKE :suche2)';
	$suchWerte[':suche'] = $suchWerte[':suche2'] = '%' . $suche . '%';
}
$seiten = seiten_daten((int) sql('SELECT COUNT(*) FROM categories c' . $bedingung, $suchWerte)->fetchColumn(), PRO_SEITE_VERWALTUNG);
$liste = sql(
	'SELECT c.id, c.name, c.description, COUNT(t.id) AS anzahl
	 FROM categories c LEFT JOIN tickets t ON t.category_id = c.id' . $bedingung . '
	 GROUP BY c.id, c.name, c.description
	 ORDER BY c.name, c.id' . sql_limit($seiten),
	$suchWerte
)->fetchAll();

$seitenTitel = 'Kategorienverwaltung';
$aktuelleSeite = 'admin_kategorien.php';
require __DIR__ . '/../includes/header.php';
?>
<div class="container">
	<?= meldung_ausgeben() ?>
	<div class="page-head">
		<h1>Kategorienverwaltung</h1>
		<form class="inline-form" action="admin_kategorien.php" method="get" role="search">
			<label class="sr-only" for="q">Kategorien durchsuchen</label>
			<input class="search" type="search" id="q" name="q" value="<?= e($suche) ?>" placeholder="Name oder Beschreibung …" maxlength="100" data-sofortfilter="Kategorien" autocomplete="off">
			<button class="btn btn-secondary btn-small" type="submit">Suchen</button>
		</form>
	</div>

	<div class="grid-detail">
		<div class="tabelle-spalte">
		<div class="card card-table table-wrap">
			<table class="data">
				<caption class="sr-only">Alle Kategorien</caption>
				<thead><tr><th scope="col">Name</th><th scope="col">Beschreibung</th><th scope="col">Tickets</th><th scope="col"><span class="sr-only">Aktionen</span></th></tr></thead>
				<tbody>
				<?php if ($liste === []): ?>
					<tr><td colspan="4" class="cell-empty">Keine Kategorien zu „<?= e($suche) ?>“ gefunden.</td></tr>
				<?php endif; ?>
				<?php foreach ($liste as $k): ?>
					<tr>
						<td class="nowrap"><strong><?= e($k['name']) ?></strong></td>
						<td class="muted zelle-kurz" title="<?= e($k['description']) ?>"><?= e($k['description']) ?></td>
						<td><?= (int) $k['anzahl'] ?></td>
						<td class="nowrap">
							<a class="btn btn-secondary btn-small" href="?bearbeiten=<?= (int) $k['id'] ?>">Bearbeiten<span class="sr-only">: <?= e($k['name']) ?></span></a>
							<?php if ((int) $k['anzahl'] === 0): ?>
								<form action="admin_kategorien.php" method="post" class="inline" data-bestaetigen="Kategorie <?= e($k['name']) ?> wirklich löschen?">
									<?= csrf_feld() ?>
									<input type="hidden" name="kategorie_id" value="<?= (int) $k['id'] ?>">
									<button type="submit" class="btn btn-danger btn-small" name="aktion" value="loeschen">Löschen<span class="sr-only">: <?= e($k['name']) ?></span></button>
								</form>
							<?php else: ?>
								<span class="muted small">nicht löschbar</span>
							<?php endif; ?>
						</td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>
		</div>
		<?= blaettern($seiten, ['q' => $suche]) ?>
		</div>

		<form class="card panel" action="admin_kategorien.php<?= $bearbeitenId ? '?bearbeiten=' . (int) $bearbeitenId : '' ?>" method="post" novalidate>
			<h2 class="panel-titel"><?= $bearbeitenId ? 'Kategorie bearbeiten' : 'Kategorie anlegen' ?></h2>
			<?= csrf_feld() ?>
			<?php if ($bearbeitenId): ?><input type="hidden" name="kategorie_id" value="<?= (int) $bearbeitenId ?>"><?php endif; ?>
			<div class="field<?= isset($fehler['name']) ? ' has-error' : '' ?>">
				<label for="kname">Name <span aria-hidden="true">*</span></label>
				<input type="text" id="kname" name="name" maxlength="100" required value="<?= e($werte['name']) ?>" aria-describedby="kname-h">
				<span class="hint" id="kname-h"><?= e($fehler['name'] ?? '') ?></span>
			</div>
			<div class="field<?= isset($fehler['beschreibung']) ? ' has-error' : '' ?>">
				<label for="kbeschreibung">Beschreibung</label>
				<input type="text" id="kbeschreibung" name="beschreibung" maxlength="255" value="<?= e($werte['beschreibung']) ?>" aria-describedby="kb-h">
				<span class="hint" id="kb-h"><?= e($fehler['beschreibung'] ?? '') ?></span>
			</div>
			<div class="form-actions">
				<button type="submit" class="btn btn-primary" name="aktion" value="speichern">Kategorie speichern</button>
				<?php if ($bearbeitenId): ?><a class="btn btn-secondary" href="admin_kategorien.php">Abbrechen</a><?php endif; ?>
			</div>
			<p class="muted small mt-md">Kategorien mit Tickets können nicht gelöscht werden.</p>
		</form>
	</div>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
