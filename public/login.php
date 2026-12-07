<?php
declare(strict_types=1);

/*
 * Ticko – Login-01 Anmelden (F01, S6, S7)
 */

require __DIR__ . '/../src/bootstrap.php';

// Bereits angemeldet → direkt zum Dashboard
if (aktueller_benutzer() !== null) {
	weiterleiten('dashboard.php');
}

$fehler = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
	csrf_pruefen();
	$email = mb_strtolower(post_text('email'));
	$passwort = $_POST['passwort'] ?? '';

	if ($email === '' || !is_string($passwort) || $passwort === '') {
		$fehler = 'Bitte E-Mail und Passwort eingeben.';
	} elseif (login_gesperrt($email)) {
		$fehler = 'Zu viele Fehlversuche. Bitte in ' . LOGIN_SPERRE_MINUTEN . ' Minuten erneut versuchen.';
	} elseif (anmelden($email, $passwort)) {
		weiterleiten('dashboard.php');   // erster Login → anmeldung_pflicht() leitet zu passwort_aendern.php
	} else {
		// Einheitliche Meldung: verrät nicht, ob die E-Mail existiert
		$fehler = 'E-Mail oder Passwort falsch.';
	}
}

$seitenTitel = 'Anmelden';
$benutzer = null;
require __DIR__ . '/../includes/header.php';
?>
<!-- Dekorative 3D-Szene (nur Optik, für Screenreader ausgeblendet) -->
<div class="szene3d" aria-hidden="true">
	<div class="boden3d"></div>
	<div class="wuerfel3d w1"><span></span><span></span><span></span><span></span><span></span><span></span></div>
	<div class="wuerfel3d w2"><span></span><span></span><span></span><span></span><span></span><span></span></div>
	<div class="wuerfel3d w3"><span></span><span></span><span></span><span></span><span></span><span></span></div>
	<div class="schwebe-ticket t1"><b>#1043</b><i></i><i></i></div>
	<div class="schwebe-ticket t2"><b>#1042</b><i></i><i></i></div>
</div>

<div class="login-buehne">
	<div class="login-karte">
		<a class="logo login-logo" href="login.php"><img class="logo-mark" src="img/logo.svg" alt="" width="40" height="40"><span>Ticko</span></a>
		<h1 class="mb-xs">Anmelden</h1>
		<p class="muted mb-lg">Internes IT-Ticketsystem</p>

		<?= meldung_ausgeben() ?>
		<?php if ($fehler !== ''): ?>
			<div class="alert alert-error" role="alert"><?= e($fehler) ?></div>
		<?php endif; ?>

		<form action="login.php" method="post" novalidate>
			<?= csrf_feld() ?>
			<div class="field">
				<label for="email">E-Mail</label>
				<input type="email" id="email" name="email" autocomplete="email" required maxlength="255"
				       placeholder="name@ticko.local" value="<?= e($email) ?>">
			</div>
			<div class="field">
				<label for="passwort">Passwort</label>
				<input type="password" id="passwort" name="passwort" autocomplete="current-password" required>
			</div>
			<button type="submit" class="btn btn-primary btn-block">Anmelden</button>
		</form>
		<p class="muted small mt-md mb-0">Kein Konto? Konten werden von der IT (Admin) angelegt.</p>
	</div>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
