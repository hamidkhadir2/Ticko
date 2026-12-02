<?php
declare(strict_types=1);

/*
 * Ticko – Login-02 Passwort ändern (F17, S2, S8)
 * Pflicht beim ersten Login, danach jederzeit möglich.
 * Regeln nach NIST 800-63B: mind. 15 Zeichen, max. 64, keine Zwangsregeln.
 */

require __DIR__ . '/../src/bootstrap.php';

$benutzer = anmeldung_pflicht();
$fehler = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
	csrf_pruefen();
	$alt  = $_POST['alt']  ?? '';
	$neu  = $_POST['neu']  ?? '';
	$neu2 = $_POST['neu2'] ?? '';

	$hash = sql('SELECT password_hash FROM users WHERE id = ?', [$benutzer['id']])->fetchColumn();

	if (!is_string($alt) || !password_verify($alt, (string) $hash)) {
		$fehler['alt'] = 'Das aktuelle Passwort stimmt nicht.';
	}
	if (!is_string($neu) || laenge($neu) < 15) {
		$fehler['neu'] = 'Das Passwort ist zu kurz – mindestens 15 Zeichen.';
	} elseif (laenge($neu) > 64) {
		$fehler['neu'] = 'Das Passwort ist zu lang – höchstens 64 Zeichen.';
	} elseif (is_string($alt) && $neu === $alt) {
		$fehler['neu'] = 'Das neue Passwort muss sich vom alten unterscheiden.';
	}
	if ($neu !== $neu2) {
		$fehler['neu2'] = 'Die beiden Passwörter stimmen nicht überein.';
	}

	if ($fehler === []) {
		sql(
			'UPDATE users SET password_hash = ?, must_change_password = 0 WHERE id = ?',
			[password_hash($neu, PASSWORD_ARGON2ID), $benutzer['id']]
		);
		protokollieren($benutzer['id'], 'password_changed');
		session_regenerate_id(true);
		meldung('success', 'Dein Passwort wurde geändert.');
		weiterleiten('dashboard.php');
	}
}

$seitenTitel = 'Passwort ändern';
$pflicht = (int) $benutzer['must_change_password'] === 1;
require __DIR__ . '/../includes/header.php';
?>
<div class="container">
	<div class="card card-narrow">
		<a class="logo mb-lg" href="dashboard.php"><img class="logo-mark" src="img/logo.svg" alt="" width="24" height="24">Ticko</a>
		<h1 class="mb-xs">Passwort ändern</h1>
		<p class="muted mb-lg"><?= $pflicht ? 'Bitte vergib vor dem ersten Arbeiten ein eigenes Passwort.' : 'Hier kannst du dein Passwort ändern.' ?></p>

		<?php if ($fehler !== []): ?>
			<div class="alert alert-error" role="alert">Bitte prüfe die markierten Felder.</div>
		<?php endif; ?>

		<form action="passwort_aendern.php" method="post" novalidate>
			<?= csrf_feld() ?>
			<div class="field<?= isset($fehler['alt']) ? ' has-error' : '' ?>">
				<label for="alt">Aktuelles Passwort</label>
				<input type="password" id="alt" name="alt" autocomplete="current-password" required aria-describedby="alt-hinweis">
				<span class="hint" id="alt-hinweis"><?= e($fehler['alt'] ?? '') ?></span>
			</div>
			<div class="field<?= isset($fehler['neu']) ? ' has-error' : '' ?>">
				<label for="neu">Neues Passwort</label>
				<input type="password" id="neu" name="neu" autocomplete="new-password" minlength="15" maxlength="64" required aria-describedby="neu-hinweis">
				<span class="hint" id="neu-hinweis"><?= e($fehler['neu'] ?? 'Mindestens 15 Zeichen. Ein Satz ist leichter zu merken.') ?></span>
			</div>
			<div class="field<?= isset($fehler['neu2']) ? ' has-error' : '' ?>">
				<label for="neu2">Neues Passwort wiederholen</label>
				<input type="password" id="neu2" name="neu2" autocomplete="new-password" required aria-describedby="neu2-hinweis">
				<span class="hint" id="neu2-hinweis"><?= e($fehler['neu2'] ?? '') ?></span>
			</div>
			<button type="submit" class="btn btn-primary btn-block">Passwort speichern</button>
		</form>
		<?php if ($pflicht): ?>
			<form action="logout.php" method="post" class="mt-md center">
				<?= csrf_feld() ?>
				<button type="submit" class="link-button">Abmelden</button>
			</form>
		<?php endif; ?>
	</div>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
