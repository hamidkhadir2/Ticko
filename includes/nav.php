<?php
declare(strict_types=1);

/*
 * Ticko – Hauptnavigation
 * Die Links hängen von der Rolle ab (Mitarbeiter, IT-Support, Admin).
 */

$menue = [
	'employee' => [
		'dashboard.php'      => 'Dashboard',
		'meine_tickets.php'  => 'Meine Tickets',
		'ticket_neu.php'     => 'Ticket erstellen',
	],
	'support' => [
		'dashboard.php'      => 'Dashboard',
		'queue.php'          => 'IT-Queue',
	],
	'admin' => [
		'dashboard.php'          => 'Dashboard',
		'queue.php'              => 'IT-Queue',
		'admin_benutzer.php'     => 'Benutzer',
		'admin_kategorien.php'   => 'Kategorien',
	],
];

$links = $menue[$benutzer['rolle']] ?? [];
?>
<header class="nav">
	<a class="logo" href="dashboard.php"><span class="logo-mark" aria-hidden="true"></span>Ticko</a>
	<nav aria-label="Hauptnavigation" style="flex:1">
		<ul class="nav-links">
			<?php foreach ($links as $datei => $text): ?>
				<li><a href="<?= e($datei) ?>"<?= $datei === $aktuelleSeite ? ' aria-current="page"' : '' ?>><?= e($text) ?></a></li>
			<?php endforeach; ?>
		</ul>
	</nav>
	<div class="nav-user">
		<span><?= e($benutzer['name']) ?> · <?= e(ROLLE_LABEL[$benutzer['rolle']]) ?></span>
		<!-- Abmelden immer per POST, nie per GET (S4) -->
		<form action="logout.php" method="post">
			<input type="hidden" name="csrf_token" value="">
			<button type="submit" class="link-button">Abmelden</button>
		</form>
	</div>
</header>
