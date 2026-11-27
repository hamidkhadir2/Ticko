<?php
declare(strict_types=1);

/*
 * Ticko – Adm-01 Benutzerverwaltung (F03, F14)
 * Admin legt Benutzer an, ändert Rollen, aktiviert/deaktiviert.
 */

require_once __DIR__ . '/../src/demo_daten.php';

$benutzer = demo_benutzer('admin');
$seitenTitel = 'Benutzerverwaltung';
$aktuelleSeite = 'admin_benutzer.php';

require __DIR__ . '/../includes/header.php';
?>
<div class="container">
	<div class="page-head"><h1>Benutzerverwaltung</h1></div>

	<div class="grid-detail">
		<div class="card card-table table-wrap">
			<table class="data">
				<caption class="sr-only">Alle Benutzer</caption>
				<thead><tr><th scope="col">Name</th><th scope="col">E-Mail</th><th scope="col">Rolle</th><th scope="col">Status</th><th scope="col"><span class="sr-only">Aktion</span></th></tr></thead>
				<tbody>
				<?php foreach ($demoBenutzer as $u): ?>
					<tr>
						<td><strong><?= e($u['name']) ?></strong></td>
						<td class="muted"><?= e($u['email']) ?></td>
						<td><?= e(ROLLE_LABEL[$u['rolle']]) ?></td>
						<td><?= $u['aktiv'] ? '<span class="badge badge-resolved">Aktiv</span>' : '<span class="badge badge-closed">Deaktiviert</span>' ?></td>
						<td>
							<?php if ($u['id'] !== $benutzer['id']): ?>
								<form action="admin_benutzer.php" method="post" data-bestaetigen="<?= $u['aktiv'] ? 'Benutzer ' . e($u['name']) . ' wirklich deaktivieren?' : '' ?>">
									<input type="hidden" name="csrf_token" value="">
									<input type="hidden" name="user_id" value="<?= (int) $u['id'] ?>">
									<button type="submit" class="btn btn-secondary btn-small"><?= $u['aktiv'] ? 'Deaktivieren' : 'Aktivieren' ?></button>
								</form>
							<?php endif; ?>
						</td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>
		</div>

		<form class="card" action="admin_benutzer.php" method="post" novalidate>
			<h2 style="margin-bottom:16px">Benutzer anlegen</h2>
			<input type="hidden" name="csrf_token" value="">
			<div class="field">
				<label for="name">Name *</label>
				<input type="text" id="name" name="name" maxlength="100" required autocomplete="off">
			</div>
			<div class="field">
				<label for="mail">E-Mail *</label>
				<input type="email" id="mail" name="email" maxlength="255" required autocomplete="off" placeholder="name@ticko.local">
			</div>
			<div class="field">
				<label for="rolle">Rolle *</label>
				<select id="rolle" name="rolle">
					<?php foreach (ROLLE_LABEL as $wert => $text): ?>
						<option value="<?= e($wert) ?>"><?= e($text) ?></option>
					<?php endforeach; ?>
				</select>
			</div>
			<div class="field">
				<label for="start">Startpasswort *</label>
				<input type="text" id="start" name="startpasswort" minlength="15" required autocomplete="off" aria-describedby="start-hinweis">
				<span class="hint" id="start-hinweis">Mind. 15 Zeichen. Muss beim ersten Login geändert werden.</span>
			</div>
			<button type="submit" class="btn btn-primary btn-block">Benutzer anlegen</button>
		</form>
	</div>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
