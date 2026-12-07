<?php
declare(strict_types=1);

/*
 * Ticko – Tkt-03 Ticketdetails mit Verlauf (F06, F09–F13, F19, F20)
 * Mitarbeiter: nur eigene Tickets, keine internen Notizen.
 * IT-Support/Admin: Status, Priorität, Zuweisung, Lösung, interne Notizen.
 */

require __DIR__ . '/../src/bootstrap.php';

$benutzer = anmeldung_pflicht();
$istIt = ist_it($benutzer);

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$ticket = $id ? sql(
	'SELECT t.*, c.name AS kategorie,
	        e.name AS ersteller_name, e.email AS ersteller_email, er.name AS ersteller_rolle,
	        z.name AS zustaendig_name
	 FROM tickets t
	 JOIN categories c ON c.id = t.category_id
	 JOIN users e ON e.id = t.user_id
	 JOIN roles er ON er.id = e.role_id
	 LEFT JOIN users z ON z.id = t.assigned_to
	 WHERE t.id = ?',
	[$id]
)->fetch() : false;

// Besitzprüfung gegen IDOR (S5): Mitarbeiter sehen nur eigene Tickets
if ($ticket === false || (!$istIt && (int) $ticket['user_id'] !== $benutzer['id'])) {
	http_response_code(404);
	exit('Ticket nicht gefunden.');
}
$id = (int) $ticket['id'];

// Status ändern + Verlauf schreiben (eine Stelle für alle Wechsel)
function status_wechseln(array $ticket, string $neu, int $userId, ?string $loesung = null): void
{
	sql('UPDATE tickets SET status = ?, resolution = COALESCE(?, resolution) WHERE id = ?', [$neu, $loesung, $ticket['id']]);
	sql('INSERT INTO ticket_history (ticket_id, user_id, old_status, new_status) VALUES (?, ?, ?, ?)', [$ticket['id'], $userId, $ticket['status'], $neu]);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
	csrf_pruefen();
	$aktion = post_text('aktion');
	$pdo = db();

	if ($aktion === 'antwort') {
		$text = post_text('antwort');
		$intern = $istIt && post_text('intern') === '1';
		if ($ticket['status'] === 'closed') {
			meldung('error', 'Geschlossene Tickets können nicht mehr beantwortet werden.');
		} elseif ($text === '' || laenge($text) > 5000) {
			meldung('error', 'Bitte eine Nachricht eingeben (max. 5000 Zeichen).');
		} else {
			$pdo->beginTransaction();
			sql('INSERT INTO comments (ticket_id, user_id, message, is_internal) VALUES (?, ?, ?, ?)', [$id, $benutzer['id'], $text, $intern ? 1 : 0]);
			// Antwort des Mitarbeiters auf eine Rückfrage → zurück in Bearbeitung
			if (!$istIt && $ticket['status'] === 'waiting') {
				status_wechseln($ticket, 'in_progress', $benutzer['id']);
			} else {
				sql('UPDATE tickets SET updated_at = NOW() WHERE id = ?', [$id]);
			}
			$pdo->commit();
			meldung('success', $intern ? 'Interne Notiz gespeichert.' : 'Antwort gesendet.');
		}
	}

	if ($aktion === 'bestaetigen' && !$istIt && $ticket['status'] === 'resolved') {
		status_wechseln($ticket, 'closed', $benutzer['id']);
		meldung('success', 'Danke! Das Ticket wurde geschlossen.');
	}

	if ($aktion === 'speichern' && $istIt) {
		$status = post_text('status');
		$prioritaet = post_text('prioritaet');
		$zugewiesen = post_int('zugewiesen');
		$loesung = post_text('loesung');

		$itIds = array_map('intval', sql("SELECT u.id FROM users u JOIN roles r ON r.id = u.role_id WHERE r.name IN ('support','admin') AND u.is_active = 1")->fetchAll(PDO::FETCH_COLUMN));
		$fehlerText = '';

		if (!array_key_exists($prioritaet, PRIORITAET_LABEL)) {
			$fehlerText = 'Ungültige Priorität.';
		} elseif ($zugewiesen !== null && !in_array($zugewiesen, $itIds, true)) {
			$fehlerText = 'Tickets können nur IT-Support oder Admin zugewiesen werden.';
		} elseif ($status !== $ticket['status'] && !in_array($status, ERLAUBTE_UEBERGAENGE[$ticket['status']] ?? [], true)) {
			$fehlerText = 'Dieser Statuswechsel ist nicht erlaubt: ' . (STATUS_LABEL[$ticket['status']] ?? '') . ' → ' . (STATUS_LABEL[$status] ?? $status) . '.';
		} elseif ($status === 'resolved' && $status !== $ticket['status'] && ($loesung === '' || laenge($loesung) > 2000)) {
			$fehlerText = 'Für „Gelöst“ bitte eine Lösung eintragen.';
		}

		if ($fehlerText !== '') {
			meldung('error', $fehlerText);
		} else {
			$pdo->beginTransaction();
			sql('UPDATE tickets SET priority = ?, assigned_to = ? WHERE id = ?', [$prioritaet, $zugewiesen, $id]);
			if ($status !== $ticket['status']) {
				status_wechseln($ticket, $status, $benutzer['id'], $status === 'resolved' ? $loesung : null);
			}
			$pdo->commit();
			meldung('success', 'Änderungen gespeichert.');
		}
	}

	weiterleiten('ticket.php?id=' . $id);   // Post/Redirect/Get
}

// Verlauf: Kommentare und Statuswechsel nach Zeit sortiert
$kommentare = sql(
	'SELECT c.message, c.is_internal, c.created_at AS zeit, u.name AS autor, r.name AS rolle
	 FROM comments c JOIN users u ON u.id = c.user_id JOIN roles r ON r.id = u.role_id
	 WHERE c.ticket_id = ?' . ($istIt ? '' : ' AND c.is_internal = 0'),
	[$id]
)->fetchAll();
$historie = sql(
	'SELECT h.old_status, h.new_status, h.changed_at AS zeit, u.name AS autor
	 FROM ticket_history h JOIN users u ON u.id = h.user_id
	 WHERE h.ticket_id = ?',
	[$id]
)->fetchAll();

$verlauf = [['typ' => 'antwort', 'autor' => $ticket['ersteller_name'], 'rolle' => $ticket['ersteller_rolle'], 'zeit' => $ticket['created_at'], 'text' => $ticket['description']]];
foreach ($kommentare as $k) {
	// erste Nachricht = Beschreibung nicht doppelt zeigen
	if ($k['message'] === $ticket['description']) {
		continue;
	}
	$verlauf[] = ['typ' => $k['is_internal'] ? 'intern' : 'antwort', 'autor' => $k['autor'], 'rolle' => $k['rolle'], 'zeit' => $k['zeit'], 'text' => $k['message']];
}
foreach ($historie as $h) {
	if ($h['old_status'] === null) {
		continue;   // „erstellt“ ist schon durch die Beschreibung sichtbar
	}
	$verlauf[] = ['typ' => 'system', 'autor' => 'System', 'rolle' => '', 'zeit' => $h['zeit'],
		'text' => 'Status: ' . STATUS_LABEL[$h['old_status']] . ' → ' . STATUS_LABEL[$h['new_status']] . ' · ' . $h['autor']];
}
usort($verlauf, fn($a, $b) => strcmp($a['zeit'], $b['zeit']));

$itBenutzer = $istIt ? sql("SELECT u.id, u.name FROM users u JOIN roles r ON r.id = u.role_id WHERE r.name IN ('support','admin') AND u.is_active = 1 ORDER BY u.name")->fetchAll() : [];
$moeglicheStatus = array_merge([$ticket['status']], ERLAUBTE_UEBERGAENGE[$ticket['status']] ?? []);

// Ticket gilt ab jetzt als gelesen (für die roten Zähler)
ticket_als_gelesen((int) $benutzer['id'], $id);

$seitenTitel = '#' . $id . ' ' . $ticket['subject'];
$aktuelleSeite = $istIt ? 'queue.php' : 'meine_tickets.php';
require __DIR__ . '/../includes/header.php';
?>
<div class="container">
	<a class="back-link" href="<?= $istIt ? 'queue.php' : 'meine_tickets.php' ?>">← Zurück zur <?= $istIt ? 'IT-Queue' : 'Übersicht' ?></a>
	<?= meldung_ausgeben() ?>
	<div class="page-head head-start">
		<h1>#<?= $id ?> <?= e($ticket['subject']) ?></h1>
		<?= status_badge($ticket['status']) ?>
		<?= prioritaet_badge($ticket['priority']) ?>
	</div>

	<div class="grid-detail">
		<section class="stack" aria-label="Verlauf">
			<?php foreach ($verlauf as $v): ?>
				<?php if ($v['typ'] === 'system'): ?>
					<!-- Systemereignis: schmale Zeile statt Sprechblase -->
					<p class="message-system"><?= icon('queue.php') ?><span><?= e($v['text']) ?> · <?= e(datum_kurz($v['zeit'])) ?></span></p>
				<?php else: ?>
					<?php
					// IT-Antworten (Support/Admin) sehen anders aus als Nachrichten der Mitarbeiter
					$vonIt = in_array($v['rolle'], ['support', 'admin'], true);
					$klasse = $v['typ'] === 'intern' ? 'message-internal' : ($vonIt ? 'message-it' : 'message-user');
					?>
					<article class="message <?= $klasse ?>">
						<?= rolle_bild($v['rolle'], 36, 'message-avatar') ?>
						<div class="message-body">
							<div class="message-meta">
								<strong><?= e($v['autor']) ?></strong>
								<span class="message-rolle"><?= e(ROLLE_LABEL[$v['rolle']] ?? '') ?></span>
								<?php if ($v['typ'] === 'intern'): ?><span class="message-tag">Interne Notiz · nur IT/Admin</span><?php endif; ?>
								<time><?= e(datum_kurz($v['zeit'])) ?></time>
							</div>
							<div class="message-text"><?= nl2br(e($v['text'])) ?></div>
						</div>
					</article>
				<?php endif; ?>
			<?php endforeach; ?>

			<?php if ($ticket['status'] === 'resolved' && $ticket['resolution']): ?>
				<article class="message message-loesung">
					<div class="message-body">
						<div class="message-meta"><strong>Lösung</strong></div>
						<div class="message-text"><?= nl2br(e($ticket['resolution'])) ?></div>
					</div>
				</article>
			<?php endif; ?>

			<?php if (!$istIt && $ticket['status'] === 'resolved'): ?>
				<form class="card" action="ticket.php?id=<?= $id ?>" method="post">
					<?= csrf_feld() ?>
					<p class="mb-sm">Ist das Problem gelöst? Dann bestätige bitte – das Ticket wird geschlossen.</p>
					<button type="submit" class="btn btn-primary" name="aktion" value="bestaetigen">Lösung bestätigen</button>
				</form>
			<?php endif; ?>

			<?php if ($ticket['status'] !== 'closed'): ?>
				<form class="card" action="ticket.php?id=<?= $id ?>" method="post">
					<?= csrf_feld() ?>
					<div class="field">
						<label for="antwort"><?= $istIt ? 'Antwort schreiben' : 'Antwort an die IT' ?></label>
						<textarea id="antwort" name="antwort" maxlength="5000" required
						          placeholder="<?= $istIt ? 'Nachricht an ' . e(explode(' ', $ticket['ersteller_name'])[0]) . ' …' : 'Deine Nachricht …' ?>"></textarea>
					</div>
					<div class="form-actions actions-between">
						<?php if ($istIt): ?>
							<label class="checkbox"><input type="checkbox" name="intern" value="1"> Als interne Notiz speichern</label>
						<?php else: ?>
							<span></span>
						<?php endif; ?>
						<button type="submit" class="btn btn-primary" name="aktion" value="antwort">Antwort senden</button>
					</div>
				</form>
			<?php else: ?>
				<p class="muted center">Dieses Ticket ist geschlossen.</p>
			<?php endif; ?>
		</section>

		<aside class="card panel" aria-label="Ticketdaten">
			<h2 class="panel-titel">Ticketdaten</h2>
			<?php if ($istIt): ?>
				<form action="ticket.php?id=<?= $id ?>" method="post">
					<?= csrf_feld() ?>
					<div class="field">
						<label for="status">Status</label>
						<select id="status" name="status">
							<?php foreach ($moeglicheStatus as $wert): ?>
								<option value="<?= e($wert) ?>"<?= $wert === $ticket['status'] ? ' selected' : '' ?>><?= e(STATUS_LABEL[$wert]) ?></option>
							<?php endforeach; ?>
						</select>
						<span class="hint">Nur erlaubte Statuswechsel werden angeboten.</span>
					</div>
					<div class="field">
						<label for="prio">Priorität</label>
						<select id="prio" name="prioritaet">
							<?php foreach (PRIORITAET_LABEL as $wert => $text): ?>
								<option value="<?= e($wert) ?>"<?= $wert === $ticket['priority'] ? ' selected' : '' ?>><?= e($text) ?></option>
							<?php endforeach; ?>
						</select>
					</div>
					<div class="field">
						<label for="zustaendig">Zugewiesen an</label>
						<select id="zustaendig" name="zugewiesen">
							<option value="">– nicht zugewiesen –</option>
							<?php foreach ($itBenutzer as $u): ?>
								<option value="<?= (int) $u['id'] ?>"<?= (int) $u['id'] === (int) $ticket['assigned_to'] ? ' selected' : '' ?>><?= e($u['name']) ?></option>
							<?php endforeach; ?>
						</select>
					</div>
					<dl class="detail-list mb-md">
						<dt>Kategorie</dt><dd><?= e($ticket['kategorie']) ?></dd>
						<dt>Erstellt von</dt><dd><?= e($ticket['ersteller_name']) ?> · <?= e($ticket['ersteller_email']) ?></dd>
						<dt>Erstellt am</dt><dd><?= e(date('d.m.Y H:i', strtotime($ticket['created_at']))) ?></dd>
					</dl>
					<div class="field">
						<label for="loesung">Lösung (Pflicht für „Gelöst“)</label>
						<input type="text" id="loesung" name="loesung" maxlength="2000" value="<?= e($ticket['resolution'] ?? '') ?>" placeholder="z. B. Netzwerkkabel ersetzt">
					</div>
					<button type="submit" class="btn btn-primary btn-block" name="aktion" value="speichern">Änderungen speichern</button>
				</form>
			<?php else: ?>
				<dl class="detail-list">
					<dt>Status</dt><dd><?= e(STATUS_LABEL[$ticket['status']]) ?></dd>
					<dt>Priorität</dt><dd><?= e(PRIORITAET_LABEL[$ticket['priority']]) ?></dd>
					<dt>Kategorie</dt><dd><?= e($ticket['kategorie']) ?></dd>
					<dt>Bearbeitet von</dt><dd><?= $ticket['zustaendig_name'] ? e($ticket['zustaendig_name']) : 'noch niemand' ?></dd>
					<dt>Erstellt am</dt><dd><?= e(date('d.m.Y H:i', strtotime($ticket['created_at']))) ?></dd>
				</dl>
			<?php endif; ?>
		</aside>
	</div>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
