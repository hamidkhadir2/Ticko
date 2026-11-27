<?php
declare(strict_types=1);

/*
 * Ticko – Login-02 Passwort ändern
 * Pflicht beim ersten Login (S8). Mindestlänge 15 Zeichen (S2, NIST).
 */

$seitenTitel = 'Passwort ändern';
$benutzer = null;
$fehler = isset($_GET['fehler']);

require __DIR__ . '/../includes/header.php';
?>
<div class="container">
	<div class="card card-narrow">
		<a class="logo" href="login.php" style="margin-bottom:24px"><span class="logo-mark" aria-hidden="true"></span>Ticko</a>
		<h1 style="margin-bottom:4px">Passwort ändern</h1>
		<p class="muted" style="margin:0 0 24px">Bitte vergib vor dem ersten Arbeiten ein eigenes Passwort.</p>

		<form action="passwort_aendern.php" method="post" novalidate>
			<input type="hidden" name="csrf_token" value="">
			<div class="field">
				<label for="alt">Aktuelles Passwort</label>
				<input type="password" id="alt" name="alt" autocomplete="current-password" required>
			</div>
			<div class="field<?= $fehler ? ' has-error' : '' ?>">
				<label for="neu">Neues Passwort</label>
				<input type="password" id="neu" name="neu" autocomplete="new-password" minlength="15" required aria-describedby="neu-hinweis">
				<span class="hint" id="neu-hinweis"><?= $fehler ? 'Das Passwort ist zu kurz – mindestens 15 Zeichen.' : 'Mindestens 15 Zeichen. Ein Satz ist leichter zu merken.' ?></span>
			</div>
			<div class="field">
				<label for="neu2">Neues Passwort wiederholen</label>
				<input type="password" id="neu2" name="neu2" autocomplete="new-password" required>
			</div>
			<button type="submit" class="btn btn-primary btn-block">Passwort speichern</button>
		</form>
	</div>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
