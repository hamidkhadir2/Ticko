<?php
declare(strict_types=1);

/*
 * Ticko – Adm-01 Benutzerverwaltung (F03, F14, S11)
 * Admin legt Benutzer an, ändert Rollen, aktiviert/deaktiviert.
 * Benutzer werden nicht gelöscht, sondern deaktiviert (Tickets bleiben erhalten).
 */

require __DIR__ . '/../src/bootstrap.php';

$benutzer = anmeldung_pflicht(['admin']);
$rollen = sql('SELECT id, name FROM roles ORDER BY id')->fetchAll();
$rollenNachName = array_column($rollen, 'id', 'name');

$werte = ['name' => '', 'email' => '', 'rolle' => 'employee'];
$fehler = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
	csrf_pruefen();
	$aktion = post_text('aktion');

	if ($aktion === 'anlegen') {
		$werte = ['name' => post_text('name'), 'email' => mb_strtolower(post_text('email')), 'rolle' => post_text('rolle')];
		$start = $_POST['startpasswort'] ?? '';

		if ($werte['name'] === '' || laenge($werte['name']) > 100) {
			$fehler['name'] = 'Bitte einen Namen eingeben (max. 100 Zeichen).';
		}
		if (!filter_var($werte['email'], FILTER_VALIDATE_EMAIL) || laenge($werte['email']) > 255) {
			$fehler['email'] = 'Bitte eine gültige E-Mail-Adresse eingeben.';
		} elseif (sql('SELECT 1 FROM users WHERE email = ?', [$werte['email']])->fetch()) {
			$fehler['email'] = 'Diese E-Mail ist bereits vergeben.';
		}
		if (!isset($rollenNachName[$werte['rolle']])) {
			$fehler['rolle'] = 'Bitte eine Rolle wählen.';
		}
		if (!is_string($start) || laenge($start) < 15 || laenge($start) > 64) {
			$fehler['start'] = 'Das Startpasswort braucht 15 bis 64 Zeichen.';
		}

		if ($fehler === []) {
			sql(
				'INSERT INTO users (role_id, name, email, password_hash, must_change_password) VALUES (?, ?, ?, ?, 1)',
				[$rollenNachName[$werte['rolle']], $werte['name'], $werte['email'], password_hash($start, PASSWORD_ARGON2ID)]
			);
			protokollieren($benutzer['id'], 'user_created');
			meldung('success', 'Benutzer ' . $werte['name'] . ' wurde angelegt. Das Passwort muss beim ersten Login geändert werden.');
			weiterleiten('admin_benutzer.php');
		}
	}

	if ($aktion === 'status' || $aktion === 'rolle') {
		$zielId = post_int('user_id');
		$ziel = $zielId ? sql('SELECT id, name, is_active FROM users WHERE id = ?', [$zielId])->fetch() : false;

		if ($ziel === false) {
			meldung('error', 'Benutzer nicht gefunden.');
		} elseif ((int) $ziel['id'] === $benutzer['id']) {
			meldung('error', 'Das eigene Konto kann hier nicht geändert werden.');   // sonst sperrt sich der Admin aus
		} elseif ($aktion === 'status') {
			$neu = (int) $ziel['is_active'] === 1 ? 0 : 1;
			sql('UPDATE users SET is_active = ? WHERE id = ?', [$neu, $ziel['id']]);
			protokollieren($benutzer['id'], $neu ? 'user_activated' : 'user_deactivated');
			meldung('success', $ziel['name'] . ($neu ? ' wurde aktiviert.' : ' wurde deaktiviert.'));
		} else {
			$rolle = post_text('rolle');
			if (!isset($rollenNachName[$rolle])) {
				meldung('error', 'Ungültige Rolle.');
			} else {
				sql('UPDATE users SET role_id = ? WHERE id = ?', [$rollenNachName[$rolle], $ziel['id']]);
				protokollieren($benutzer['id'], 'role_changed');
				meldung('success', 'Rolle von ' . $ziel['name'] . ' ist jetzt ' . ROLLE_LABEL[$rolle] . '.');
			}
		}
		weiterleiten('admin_benutzer.php');
	}
}

// Suche nach Name oder E-Mail, seitenweise Anzeige
$suche = is_string($_GET['q'] ?? null) ? trim($_GET['q']) : '';
$basis = 'FROM users u JOIN roles r ON r.id = u.role_id';
$suchWerte = [];
if ($suche !== '') {
	$basis .= ' WHERE (u.name LIKE :suche OR u.email LIKE :suche2)';
	$suchWerte[':suche'] = $suchWerte[':suche2'] = '%' . $suche . '%';
}
$seiten = seiten_daten((int) sql("SELECT COUNT(*) $basis", $suchWerte)->fetchColumn(), PRO_SEITE_VERWALTUNG);
$liste = sql(
	"SELECT u.id, u.name, u.email, u.is_active, u.must_change_password, r.name AS rolle
	 $basis
	 ORDER BY u.is_active DESC, u.name, u.id" . sql_limit($seiten),
	$suchWerte
)->fetchAll();

$seitenTitel = 'Benutzerverwaltung';
$aktuelleSeite = 'admin_benutzer.php';
require __DIR__ . '/../includes/header.php';
?>
<div class="container">
	<?= meldung_ausgeben() ?>
	<div class="page-head">
		<h1>Benutzerverwaltung</h1>
		<form class="inline-form" action="admin_benutzer.php" method="get" role="search">
			<label class="sr-only" for="q">Benutzer durchsuchen</label>
			<input class="search" type="search" id="q" name="q" value="<?= e($suche) ?>" placeholder="Name oder E-Mail …" maxlength="100" data-sofortfilter="Benutzer" autocomplete="off">
			<button class="btn btn-secondary btn-small" type="submit">Suchen</button>
		</form>
	</div>

	<div class="grid-detail">
		<div class="tabelle-spalte">
		<div class="card card-table table-wrap">
			<table class="data">
				<caption class="sr-only">Alle Benutzer</caption>
				<thead><tr><th scope="col">Name · Status</th><th scope="col">Rolle</th><th scope="col"><span class="sr-only">Aktion</span></th></tr></thead>
				<tbody>
				<?php if ($liste === []): ?>
					<tr><td colspan="3" class="cell-empty">Keine Benutzer zu „<?= e($suche) ?>“ gefunden.</td></tr>
				<?php endif; ?>
				<?php foreach ($liste as $u): $eigenes = (int) $u['id'] === $benutzer['id']; ?>
					<tr>
						<td>
							<div class="name-zeile">
								<strong><?= e($u['name']) ?></strong>
								<?= (int) $u['is_active'] === 1 ? '<span class="badge badge-resolved">Aktiv</span>' : '<span class="badge badge-closed">Deaktiviert</span>' ?>
							</div>
							<div class="muted small"><?= e($u['email']) ?></div>
							<?php if ((int) $u['must_change_password'] === 1): ?><div class="muted small">Passwortwechsel offen</div><?php endif; ?>
						</td>
						<td>
							<?php if ($eigenes): ?>
								<?= e(ROLLE_LABEL[$u['rolle']]) ?> <span class="muted small">(du)</span>
							<?php else: ?>
								<form class="inline-form" action="admin_benutzer.php" method="post">
									<?= csrf_feld() ?>
									<input type="hidden" name="user_id" value="<?= (int) $u['id'] ?>">
									<label class="sr-only" for="rolle-<?= (int) $u['id'] ?>">Rolle von <?= e($u['name']) ?></label>
									<select id="rolle-<?= (int) $u['id'] ?>" name="rolle">
										<?php foreach (ROLLE_LABEL as $wert => $text): ?>
											<option value="<?= e($wert) ?>"<?= $wert === $u['rolle'] ? ' selected' : '' ?>><?= e($text) ?></option>
										<?php endforeach; ?>
									</select>
									<button type="submit" class="btn btn-secondary btn-small" name="aktion" value="rolle">Ändern<span class="sr-only">: Rolle von <?= e($u['name']) ?></span></button>
								</form>
							<?php endif; ?>
						</td>
						<td class="zelle-aktion">
							<?php if (!$eigenes): ?>
								<form action="admin_benutzer.php" method="post"<?= (int) $u['is_active'] === 1 ? ' data-bestaetigen="' . e($u['name']) . ' wirklich deaktivieren?"' : '' ?>>
									<?= csrf_feld() ?>
									<input type="hidden" name="user_id" value="<?= (int) $u['id'] ?>">
									<button type="submit" class="btn btn-secondary btn-small" name="aktion" value="status"><?= (int) $u['is_active'] === 1 ? 'Deaktivieren' : 'Aktivieren' ?><span class="sr-only">: <?= e($u['name']) ?></span></button>
								</form>
							<?php endif; ?>
						</td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>
		</div>
		<?= blaettern($seiten, ['q' => $suche]) ?>
		</div>

		<form class="card panel" action="admin_benutzer.php" method="post" novalidate>
			<h2 class="panel-titel">Benutzer anlegen</h2>
			<?= csrf_feld() ?>
			<div class="field<?= isset($fehler['name']) ? ' has-error' : '' ?>">
				<label for="name">Name <span aria-hidden="true">*</span></label>
				<input type="text" id="name" name="name" maxlength="100" required autocomplete="off" value="<?= e($werte['name']) ?>" aria-describedby="name-h">
				<span class="hint" id="name-h"><?= e($fehler['name'] ?? '') ?></span>
			</div>
			<div class="field<?= isset($fehler['email']) ? ' has-error' : '' ?>">
				<label for="mail">E-Mail <span aria-hidden="true">*</span></label>
				<input type="email" id="mail" name="email" maxlength="255" required autocomplete="off" placeholder="name@ticko.local" value="<?= e($werte['email']) ?>" aria-describedby="mail-h">
				<span class="hint" id="mail-h"><?= e($fehler['email'] ?? '') ?></span>
			</div>
			<div class="field<?= isset($fehler['rolle']) ? ' has-error' : '' ?>">
				<label for="rolle">Rolle <span aria-hidden="true">*</span></label>
				<select id="rolle" name="rolle">
					<?php foreach (ROLLE_LABEL as $wert => $text): ?>
						<option value="<?= e($wert) ?>"<?= $wert === $werte['rolle'] ? ' selected' : '' ?>><?= e($text) ?></option>
					<?php endforeach; ?>
				</select>
			</div>
			<div class="field<?= isset($fehler['start']) ? ' has-error' : '' ?>">
				<label for="start">Startpasswort <span aria-hidden="true">*</span></label>
				<input type="text" id="start" name="startpasswort" minlength="15" maxlength="64" required autocomplete="off" aria-describedby="start-h">
				<span class="hint" id="start-h"><?= e($fehler['start'] ?? 'Mind. 15 Zeichen. Muss beim ersten Login geändert werden.') ?></span>
			</div>
			<button type="submit" class="btn btn-primary btn-block" name="aktion" value="anlegen">Benutzer anlegen</button>
		</form>
	</div>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
