<?php
declare(strict_types=1);

/*
 * Ticko – Tkt-01 Ticket erstellen (F04, F07, S12)
 * INSERT-Beispiel für die Präsentation.
 */

require __DIR__ . '/../src/bootstrap.php';

$benutzer = anmeldung_pflicht(['employee', 'support', 'admin']);
$kategorien = sql('SELECT id, name FROM categories ORDER BY name')->fetchAll();
$kategorieIds = array_map('intval', array_column($kategorien, 'id'));

$werte = ['betreff' => '', 'beschreibung' => '', 'kategorie' => $kategorieIds[0] ?? 0, 'prioritaet' => 'medium'];
$fehler = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
	csrf_pruefen();
	$werte = [
		'betreff'      => post_text('betreff'),
		'beschreibung' => post_text('beschreibung'),
		'kategorie'    => post_int('kategorie') ?? 0,
		'prioritaet'   => post_text('prioritaet'),
	];

	// Serverseitige Prüfung – Allowlists und Längen (S12)
	if ($werte['betreff'] === '' || laenge($werte['betreff']) > 150) {
		$fehler['betreff'] = 'Bitte einen Betreff eingeben (max. 150 Zeichen).';
	}
	if ($werte['beschreibung'] === '' || laenge($werte['beschreibung']) > 5000) {
		$fehler['beschreibung'] = 'Bitte beschreibe das Problem (max. 5000 Zeichen).';
	}
	if (!in_array($werte['kategorie'], $kategorieIds, true)) {
		$fehler['kategorie'] = 'Bitte eine Kategorie wählen.';
	}
	if (!array_key_exists($werte['prioritaet'], PRIORITAET_LABEL)) {
		$fehler['prioritaet'] = 'Bitte eine Priorität wählen.';
	}

	if ($fehler === []) {
		$pdo = db();
		$pdo->beginTransaction();
		sql(
			'INSERT INTO tickets (user_id, category_id, subject, description, priority) VALUES (?, ?, ?, ?, ?)',
			[$benutzer['id'], $werte['kategorie'], $werte['betreff'], $werte['beschreibung'], $werte['prioritaet']]
		);
		$neueId = (int) $pdo->lastInsertId();
		sql('INSERT INTO ticket_history (ticket_id, user_id, old_status, new_status) VALUES (?, ?, NULL, ?)', [$neueId, $benutzer['id'], 'open']);
		$pdo->commit();

		meldung('success', 'Ticket #' . $neueId . ' wurde erstellt. Der IT-Support kümmert sich darum.');
		weiterleiten('ticket.php?id=' . $neueId);
	}
}

$seitenTitel = 'Ticket erstellen';
$aktuelleSeite = 'ticket_neu.php';
require __DIR__ . '/../includes/header.php';
?>
<div class="container">
	<div class="page-head"><h1>Ticket erstellen</h1></div>

	<?php if ($fehler !== []): ?>
		<div class="alert alert-error" role="alert">Bitte prüfe die markierten Felder.</div>
	<?php endif; ?>

	<form class="card card-form" action="ticket_neu.php" method="post" novalidate>
		<?= csrf_feld() ?>

		<div class="field<?= isset($fehler['betreff']) ? ' has-error' : '' ?>">
			<label for="betreff">Betreff <span aria-hidden="true">*</span></label>
			<input type="text" id="betreff" name="betreff" maxlength="150" required value="<?= e($werte['betreff']) ?>"
			       placeholder="z. B. Drucker im 2. OG druckt nicht" aria-describedby="betreff-hinweis">
			<span class="hint" id="betreff-hinweis"><?= e($fehler['betreff'] ?? 'Pflichtfeld · max. 150 Zeichen') ?></span>
		</div>

		<div class="field-row">
			<div class="field<?= isset($fehler['kategorie']) ? ' has-error' : '' ?>">
				<label for="kategorie">Kategorie <span aria-hidden="true">*</span></label>
				<select id="kategorie" name="kategorie" required>
					<?php foreach ($kategorien as $k): ?>
						<option value="<?= (int) $k['id'] ?>"<?= (int) $k['id'] === $werte['kategorie'] ? ' selected' : '' ?>><?= e($k['name']) ?></option>
					<?php endforeach; ?>
				</select>
			</div>
			<div class="field<?= isset($fehler['prioritaet']) ? ' has-error' : '' ?>">
				<label for="prioritaet">Priorität <span aria-hidden="true">*</span></label>
				<select id="prioritaet" name="prioritaet" required>
					<?php foreach (PRIORITAET_LABEL as $wert => $text): ?>
						<option value="<?= e($wert) ?>"<?= $wert === $werte['prioritaet'] ? ' selected' : '' ?>><?= e($text) ?></option>
					<?php endforeach; ?>
				</select>
			</div>
		</div>

		<div class="field<?= isset($fehler['beschreibung']) ? ' has-error' : '' ?>">
			<label for="beschreibung">Beschreibung <span aria-hidden="true">*</span></label>
			<textarea id="beschreibung" name="beschreibung" maxlength="5000" required data-zaehler="beschreibung-zaehler"
			          placeholder="Was ist passiert? Seit wann? Was hast du schon versucht?" aria-describedby="beschreibung-fehler beschreibung-zaehler"><?= e($werte['beschreibung']) ?></textarea>
			<?php if (isset($fehler['beschreibung'])): ?><span class="hint" id="beschreibung-fehler"><?= e($fehler['beschreibung']) ?></span><?php endif; ?>
			<span class="hint" id="beschreibung-zaehler">0 / 5000 Zeichen</span>
		</div>

		<div class="form-actions">
			<button type="submit" class="btn btn-primary">Ticket erstellen</button>
			<a class="btn btn-secondary" href="dashboard.php">Abbrechen</a>
		</div>
	</form>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
