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
$rolle = $benutzer['rolle'];

?>
<header class="sidebar">
	<a class="logo" href="dashboard.php">
		<img class="logo-mark" src="img/logo.svg" alt="" width="32" height="32">
		<span class="logo-text">Ticko</span>
	</a>
	<p class="rolle-chip rolle-chip-<?= e($rolle) ?>"><?= rolle_bild($rolle, 22) ?><?= e(ROLLE_BEREICH[$rolle] ?? '') ?></p>
	<nav aria-label="Hauptnavigation" class="grow">
		<ul class="nav-links">
			<?php foreach ($links as $datei => $text): ?>
				<?php
				// Roter Zähler: IT an der Queue (neue Tickets + Nachrichten), Mitarbeiter an „Meine Tickets“
				$menueZaehler = match ($datei) {
					'queue.php'         => $ungelesenSumme['gesamt'],
					'meine_tickets.php' => $ungelesenSumme['nachrichten'],
					default             => 0,
				};
				?>
				<li><a href="<?= e($datei) ?>"<?= $datei === $aktuelleSeite ? ' aria-current="page"' : '' ?>><?= icon($datei) ?><span><?= e($text) ?></span><?= zaehler($menueZaehler, 'Neuigkeiten') ?></a></li>
			<?php endforeach; ?>
		</ul>
	</nav>
	<div class="nav-user">
		<?= rolle_bild($rolle, 40, 'avatar avatar-' . $rolle) ?>
		<span class="nav-user-text">
			<span class="nav-user-name"><?= e($benutzer['name']) ?></span>
			<span class="nav-user-rolle"><?= e(ROLLE_LABEL[$rolle] ?? '') ?></span>
		</span>
		<!-- Abmelden immer per POST, nie per GET (S4) -->
		<form action="logout.php" method="post">
			<?= csrf_feld() ?>
			<button type="submit" class="link-button">Abmelden</button>
		</form>
	</div>
</header>
