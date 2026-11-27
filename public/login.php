<?php
declare(strict_types=1);

/*
 * Ticko – Login-01 Anmelden
 * Frontend-Stand: zeigt Formular und Fehlerzustand (?fehler=1).
 * Die Prüfung mit password_verify() folgt im Backend (F01, S6, S7).
 */

$seitenTitel = 'Anmelden';
$benutzer = null;   // keine Navigation auf der Login-Seite
$fehler = isset($_GET['fehler']);

require __DIR__ . '/../includes/header.php';
?>
<div class="container">
	<div class="card card-narrow">
		<a class="logo" href="login.php" style="margin-bottom:24px"><span class="logo-mark" aria-hidden="true"></span>Ticko</a>
		<h1 style="margin-bottom:4px">Anmelden</h1>
		<p class="muted" style="margin:0 0 24px">Internes IT-Ticketsystem</p>

		<?php if ($fehler): ?>
			<!-- Einheitliche Meldung: verrät nicht, ob die E-Mail existiert (S7) -->
			<div class="alert alert-error" role="alert">E-Mail oder Passwort falsch.</div>
		<?php endif; ?>

		<form action="login.php" method="post" novalidate>
			<input type="hidden" name="csrf_token" value="">
			<div class="field">
				<label for="email">E-Mail</label>
				<input type="email" id="email" name="email" autocomplete="email" required placeholder="name@ticko.local">
			</div>
			<div class="field">
				<label for="passwort">Passwort</label>
				<input type="password" id="passwort" name="passwort" autocomplete="current-password" required>
			</div>
			<button type="submit" class="btn btn-primary btn-block">Anmelden</button>
		</form>
		<p class="muted" style="font-size:.75rem;margin:16px 0 0">Kein Konto? Konten werden von der IT (Admin) angelegt.</p>
	</div>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
