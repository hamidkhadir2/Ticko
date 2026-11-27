<?php
declare(strict_types=1);

/*
 * Ticko – Startseite
 * Frontend-Stand (Sprint 1): Übersicht aller Seiten für die Vorschau.
 * Später: Weiterleitung zu login.php bzw. dashboard.php je nach Session.
 */

$seitenTitel = 'Seitenübersicht';
$benutzer = null;

require __DIR__ . '/../includes/header.php';

$seiten = [
	'Anmeldung' => [
		['login.php', 'Login-01 Anmelden'],
		['login.php?fehler=1', 'Login-01 Anmelden – Fehler'],
		['passwort_aendern.php', 'Login-02 Passwort ändern'],
	],
	'Mitarbeiter' => [
		['dashboard.php?als=employee', 'Dash-01 Dashboard'],
		['ticket_neu.php', 'Tkt-01 Ticket erstellen'],
		['ticket_neu.php?fehler=1', 'Tkt-01 Ticket erstellen – Fehler'],
		['ticket_neu.php?erfolg=1', 'Tkt-01 Ticket erstellt'],
		['meine_tickets.php', 'Tkt-02 Meine Tickets'],
		['meine_tickets.php?leer=1', 'Tkt-02 Meine Tickets – leer'],
		['ticket.php?id=1042&als=employee', 'Tkt-03 Ticketdetails (Mitarbeiter)'],
	],
	'IT-Support' => [
		['dashboard.php?als=support', 'Dash-01 Dashboard (IT-Support)'],
		['queue.php', 'Queue-01 IT-Queue'],
		['ticket.php?id=1042', 'Tkt-03 Ticketdetails (IT-Support)'],
	],
	'Admin' => [
		['dashboard.php?als=admin', 'Dash-01 Dashboard (Admin)'],
		['admin_benutzer.php', 'Adm-01 Benutzerverwaltung'],
		['admin_kategorien.php', 'Adm-02 Kategorienverwaltung'],
	],
];
?>
<div class="container">
	<div class="page-head">
		<a class="logo" href="index.php"><span class="logo-mark" aria-hidden="true"></span>Ticko</a>
		<span class="muted">Frontend-Vorschau · Sprint 1 · Demo-Daten</span>
	</div>
	<div class="grid-kpi">
		<?php foreach ($seiten as $gruppe => $links): ?>
			<section class="card">
				<h2 style="margin-bottom:12px"><?= e($gruppe) ?></h2>
				<ul style="margin:0;padding-left:18px;line-height:2">
					<?php foreach ($links as [$url, $text]): ?>
						<li><a href="<?= e($url) ?>"><?= e($text) ?></a></li>
					<?php endforeach; ?>
				</ul>
			</section>
		<?php endforeach; ?>
	</div>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
