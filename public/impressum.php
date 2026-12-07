<?php
declare(strict_types=1);

/*
 * Ticko – Impressum (öffentlich, auch ohne Anmeldung erreichbar)
 * Angaben nach § 5 DDG. Firmendaten sind fiktive Beispieldaten (Ausbildungsprojekt).
 */

require __DIR__ . '/../src/bootstrap.php';

$benutzer = aktueller_benutzer();
$seitenTitel = 'Impressum';
$oeffentlicheSeite = true;
require __DIR__ . '/../includes/header.php';
?>
<div class="container">
	<?php if ($benutzer === null): ?>
		<a class="back-link" href="login.php">← Zur Anmeldung</a>
	<?php endif; ?>
	<div class="page-head"><h1>Impressum</h1></div>

	<article class="card rechtstext">
		<p class="hinweis-beispiel">Ticko ist ein Ausbildungsprojekt. Die Firmen- und Kontaktangaben auf dieser Seite sind <strong>fiktive Beispieldaten</strong>.</p>

		<h2>Angaben gemäß § 5 DDG</h2>
		<p>
			Musterfirma GmbH<br>
			IT-Abteilung – Interner Service Desk<br>
			Musterstraße 12<br>
			30159 Hannover<br>
			Deutschland
		</p>

		<h2>Vertreten durch</h2>
		<p>Geschäftsführung: Max Mustermann</p>

		<h2>Kontakt</h2>
		<dl class="rechtstext-liste">
			<dt>Telefon</dt><dd>+49 511 000000-0</dd>
			<dt>E-Mail</dt><dd>it-service@musterfirma.example</dd>
			<dt>IT-Support (intern)</dt><dd>Durchwahl -100 · Mo–Fr 08:00–17:00 Uhr</dd>
		</dl>

		<h2>Registereintrag</h2>
		<dl class="rechtstext-liste">
			<dt>Registergericht</dt><dd>Amtsgericht Hannover</dd>
			<dt>Registernummer</dt><dd>HRB 000000</dd>
		</dl>

		<h2>Umsatzsteuer-ID</h2>
		<p>Umsatzsteuer-Identifikationsnummer gemäß § 27a UStG: DE000000000</p>

		<h2>Verantwortlich für den Inhalt</h2>
		<p>Leitung IT-Abteilung, Anschrift wie oben</p>

		<h2>Zweck dieser Anwendung</h2>
		<p>Ticko ist ein internes IT-Ticketsystem. Es richtet sich ausschließlich an Beschäftigte der Musterfirma GmbH und ist nicht für die Öffentlichkeit bestimmt. Benutzerkonten werden von der IT-Administration angelegt.</p>

		<h2>Haftung für Inhalte</h2>
		<p>Die Inhalte dieser Anwendung wurden mit Sorgfalt erstellt. Für die Richtigkeit, Vollständigkeit und Aktualität der Inhalte übernehmen wir jedoch keine Gewähr. Inhalte von Tickets und Kommentaren stammen von den jeweiligen Benutzerinnen und Benutzern.</p>

		<p class="muted small">Stand: Dezember 2026</p>
	</article>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
