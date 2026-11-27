<?php
declare(strict_types=1);

/*
 * Ticko – Tkt-01 Ticket erstellen (F04, F07)
 * Zustände für die Vorschau:
 *   ticket_neu.php            → leeres Formular
 *   ticket_neu.php?fehler=1   → Fehler am Feld (Tkt-01-Error)
 *   ticket_neu.php?erfolg=1   → Bestätigung mit Ticketnummer (Tkt-01-Success)
 */

require_once __DIR__ . '/../src/demo_daten.php';

$benutzer = demo_benutzer('employee');
$seitenTitel = 'Ticket erstellen';
$aktuelleSeite = 'ticket_neu.php';

$fehler = isset($_GET['fehler']);
$erfolg = isset($_GET['erfolg']);

require __DIR__ . '/../includes/header.php';
?>
<div class="container">
	<?php if ($erfolg): ?>
		<div class="card card-form empty">
			<div class="empty-icon" aria-hidden="true">✅</div>
			<h1>Ticket #1044 wurde erstellt</h1>
			<p>Der IT-Support kümmert sich darum. Du siehst den Stand jederzeit unter „Meine Tickets“.</p>
			<div class="form-actions" style="justify-content:center">
				<a class="btn btn-primary" href="ticket.php?id=1042">Ticket ansehen</a>
				<a class="btn btn-secondary" href="ticket_neu.php">Weiteres Ticket</a>
			</div>
		</div>
	<?php else: ?>
		<div class="page-head"><h1>Ticket erstellen</h1></div>

		<?php if ($fehler): ?>
			<div class="alert alert-error" role="alert">Bitte prüfe die markierten Felder.</div>
		<?php endif; ?>

		<form class="card card-form" action="ticket_neu.php" method="post" novalidate>
			<input type="hidden" name="csrf_token" value="">

			<div class="field<?= $fehler ? ' has-error' : '' ?>">
				<label for="betreff">Betreff *</label>
				<input type="text" id="betreff" name="betreff" maxlength="150" required
				       placeholder="z. B. Drucker im 2. OG druckt nicht" aria-describedby="betreff-hinweis">
				<span class="hint" id="betreff-hinweis"><?= $fehler ? 'Bitte einen Betreff eingeben (max. 150 Zeichen).' : 'Pflichtfeld · max. 150 Zeichen' ?></span>
			</div>

			<div class="field-row">
				<div class="field">
					<label for="kategorie">Kategorie *</label>
					<select id="kategorie" name="kategorie" required>
						<?php foreach ($demoKategorien as $k): ?>
							<option value="<?= (int) $k['id'] ?>"><?= e($k['name']) ?></option>
						<?php endforeach; ?>
					</select>
				</div>
				<div class="field">
					<label for="prioritaet">Priorität *</label>
					<select id="prioritaet" name="prioritaet" required>
						<?php foreach (PRIORITAET_LABEL as $wert => $text): ?>
							<option value="<?= e($wert) ?>"<?= $wert === 'medium' ? ' selected' : '' ?>><?= e($text) ?></option>
						<?php endforeach; ?>
					</select>
				</div>
			</div>

			<div class="field">
				<label for="beschreibung">Beschreibung *</label>
				<textarea id="beschreibung" name="beschreibung" maxlength="5000" required data-zaehler="beschreibung-zaehler"
				          placeholder="Was ist passiert? Seit wann? Was hast du schon versucht?"></textarea>
				<span class="hint" id="beschreibung-zaehler">0 / 5000 Zeichen</span>
			</div>

			<div class="form-actions">
				<button type="submit" class="btn btn-primary">Ticket erstellen</button>
				<a class="btn btn-secondary" href="dashboard.php">Abbrechen</a>
			</div>
		</form>
	<?php endif; ?>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
