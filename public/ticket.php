<?php
declare(strict_types=1);

/*
 * Ticko – Tkt-03 Ticketdetails mit Verlauf (F06, F09–F13)
 * IT-Support sieht interne Notizen und die Bearbeitungs-Seitenleiste.
 * Mitarbeiter sieht nur öffentliche Antworten (?als=employee).
 */

require_once __DIR__ . '/../src/demo_daten.php';

$benutzer = demo_benutzer('support');
$istIt = $benutzer['rolle'] !== 'employee';

// ID nur als Zahl annehmen (S12)
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT) ?: 1042;
$ticket = $demoTickets[$id] ?? $demoTickets[1042];

$seitenTitel = '#' . $ticket['id'] . ' ' . $ticket['subject'];
$aktuelleSeite = $istIt ? 'queue.php' : 'meine_tickets.php';

$ersteller = $demoBenutzer[$ticket['user_id']];
$zustaendig = $ticket['assigned_to'] ? $demoBenutzer[$ticket['assigned_to']] : null;

// Verlauf: für #1042 vollständig, sonst nur die Beschreibung
$verlauf = $ticket['id'] === 1042 ? $demoVerlauf1042 : [
	['typ' => 'antwort', 'autor' => $ersteller['name'], 'zeit' => date('H:i', strtotime($ticket['updated_at'])), 'text' => $ticket['description']],
];
// Mitarbeiter sehen keine internen Notizen
if (!$istIt) {
	$verlauf = array_filter($verlauf, fn($v) => $v['typ'] !== 'intern');
}

require __DIR__ . '/../includes/header.php';
?>
<div class="container">
	<a class="back-link" href="<?= $istIt ? 'queue.php' : 'meine_tickets.php' ?>">← Zurück zur <?= $istIt ? 'IT-Queue' : 'Übersicht' ?></a>
	<div class="page-head" style="justify-content:flex-start">
		<h1>#<?= (int) $ticket['id'] ?> <?= e($ticket['subject']) ?></h1>
		<?= status_badge($ticket['status']) ?>
		<?= prioritaet_badge($ticket['priority']) ?>
	</div>

	<div class="grid-detail">
		<section class="stack" aria-label="Verlauf">
			<?php foreach ($verlauf as $v): ?>
				<article class="message<?= $v['typ'] === 'system' ? ' message-system' : '' ?><?= $v['typ'] === 'intern' ? ' message-internal' : '' ?>">
					<div class="message-meta"><?= e($v['autor']) ?> · <?= e($v['zeit']) ?></div>
					<div><?= e($v['text']) ?></div>
				</article>
			<?php endforeach; ?>

			<form class="card" action="ticket.php?id=<?= (int) $ticket['id'] ?>" method="post">
				<input type="hidden" name="csrf_token" value="">
				<div class="field">
					<label for="antwort"><?= $istIt ? 'Antwort schreiben' : 'Antwort an die IT' ?></label>
					<textarea id="antwort" name="antwort" maxlength="5000" placeholder="<?= $istIt ? 'Nachricht an ' . e(explode(' ', $ersteller['name'])[0]) . ' …' : 'Deine Nachricht …' ?>"></textarea>
				</div>
				<div class="form-actions" style="align-items:center;justify-content:space-between">
					<?php if ($istIt): ?>
						<label class="checkbox"><input type="checkbox" name="intern" value="1"> Als interne Notiz speichern</label>
					<?php else: ?>
						<span></span>
					<?php endif; ?>
					<button type="submit" class="btn btn-primary">Antwort senden</button>
				</div>
			</form>
		</section>

		<aside class="card" aria-label="Ticketdaten">
			<?php if ($istIt): ?>
				<form action="ticket.php?id=<?= (int) $ticket['id'] ?>" method="post">
					<input type="hidden" name="csrf_token" value="">
					<div class="field">
						<label for="status">Status</label>
						<select id="status" name="status">
							<?php foreach (STATUS_LABEL as $wert => $text): ?>
								<option value="<?= e($wert) ?>"<?= $wert === $ticket['status'] ? ' selected' : '' ?>><?= e($text) ?></option>
							<?php endforeach; ?>
						</select>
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
							<?php foreach ($demoBenutzer as $u): if ($u['rolle'] === 'employee') continue; ?>
								<option value="<?= (int) $u['id'] ?>"<?= $zustaendig && $u['id'] === $zustaendig['id'] ? ' selected' : '' ?>><?= e($u['name']) ?></option>
							<?php endforeach; ?>
						</select>
					</div>
					<dl class="detail-list" style="margin-bottom:16px">
						<dt>Kategorie</dt><dd><?= e($demoKategorien[$ticket['category_id']]['name']) ?></dd>
						<dt>Erstellt von</dt><dd><?= e($ersteller['name']) ?> · <?= e($ersteller['email']) ?></dd>
					</dl>
					<div class="field">
						<label for="loesung">Lösung (Pflicht für „Gelöst“)</label>
						<input type="text" id="loesung" name="loesung" placeholder="z. B. Netzwerkkabel ersetzt">
					</div>
					<div class="stack" style="gap:8px">
						<button type="submit" class="btn btn-primary btn-block" name="aktion" value="speichern">Änderungen speichern</button>
						<button type="submit" class="btn btn-secondary btn-block" name="aktion" value="geloest">Als gelöst markieren</button>
					</div>
				</form>
			<?php else: ?>
				<dl class="detail-list">
					<dt>Status</dt><dd><?= e(STATUS_LABEL[$ticket['status']]) ?></dd>
					<dt>Priorität</dt><dd><?= e(PRIORITAET_LABEL[$ticket['priority']]) ?></dd>
					<dt>Kategorie</dt><dd><?= e($demoKategorien[$ticket['category_id']]['name']) ?></dd>
					<dt>Bearbeitet von</dt><dd><?= $zustaendig ? e($zustaendig['name']) : 'noch niemand' ?></dd>
				</dl>
			<?php endif; ?>
		</aside>
	</div>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
