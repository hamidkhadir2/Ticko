<?php
declare(strict_types=1);

/*
 * Ticko – Datenschutzerklärung (öffentlich, auch ohne Anmeldung erreichbar)
 * Beschreibt die Verarbeitung, die der Code tatsächlich durchführt
 * (Tabellen users, tickets, comments, ticket_history, ticket_gelesen,
 *  login_attempts, activity_log; Session-Cookie TICKOSESSID).
 * Firmendaten sind fiktive Beispieldaten (Ausbildungsprojekt).
 */

require __DIR__ . '/../src/bootstrap.php';

$benutzer = aktueller_benutzer();
$seitenTitel = 'Datenschutz';
$oeffentlicheSeite = true;
require __DIR__ . '/../includes/header.php';
?>
<div class="container">
	<?php if ($benutzer === null): ?>
		<a class="back-link" href="login.php">← Zur Anmeldung</a>
	<?php endif; ?>
	<div class="page-head"><h1>Datenschutzerklärung</h1></div>

	<article class="card rechtstext">
		<p class="hinweis-beispiel">Ticko ist ein Ausbildungsprojekt. Firmen- und Kontaktangaben sind <strong>fiktive Beispieldaten</strong>. Die Beschreibung der Datenverarbeitung entspricht dem, was die Anwendung tatsächlich speichert.</p>

		<nav aria-label="Inhalt" class="rechtstext-inhalt">
			<ol>
				<li><a href="#verantwortlich">Verantwortliche Stelle</a></li>
				<li><a href="#daten">Welche Daten wir verarbeiten</a></li>
				<li><a href="#zwecke">Zwecke und Rechtsgrundlagen</a></li>
				<li><a href="#cookies">Cookies</a></li>
				<li><a href="#empfaenger">Empfänger und externe Dienste</a></li>
				<li><a href="#dauer">Speicherdauer</a></li>
				<li><a href="#sicherheit">Sicherheit</a></li>
				<li><a href="#rechte">Ihre Rechte</a></li>
			</ol>
		</nav>

		<h2 id="verantwortlich">1. Verantwortliche Stelle</h2>
		<p>
			Musterfirma GmbH, Musterstraße 12, 30159 Hannover<br>
			E-Mail: it-service@musterfirma.example · Telefon: +49 511 000000-0
		</p>
		<p><strong>Datenschutzbeauftragte:</strong> Erika Musterfrau, datenschutz@musterfirma.example</p>

		<h2 id="daten">2. Welche Daten wir verarbeiten</h2>
		<table class="data rechtstext-tabelle">
			<caption class="sr-only">Verarbeitete Daten</caption>
			<thead><tr><th scope="col">Bereich</th><th scope="col">Daten</th></tr></thead>
			<tbody>
				<tr><td>Benutzerkonto</td><td>Name, dienstliche E-Mail-Adresse, Rolle (Mitarbeiter, IT-Support, Admin), Kontostatus, Passwort nur als Hash (Argon2id), Anlagedatum</td></tr>
				<tr><td>Tickets</td><td>Betreff, Beschreibung, Kategorie, Priorität, Status, Ersteller, zuständige Person, Zeitstempel</td></tr>
				<tr><td>Kommentare</td><td>Nachrichtentext, Verfasser, Zeitpunkt, Kennzeichen „interne Notiz“ (nur für IT sichtbar)</td></tr>
				<tr><td>Verlauf</td><td>Statuswechsel eines Tickets mit Person und Zeitpunkt</td></tr>
				<tr><td>Lesestatus</td><td>Wann Sie ein Ticket zuletzt geöffnet haben – für die Anzeige „neu“ und „ungelesen“</td></tr>
				<tr><td>Anmeldeversuche</td><td>E-Mail-Adresse, IP-Adresse, Zeitpunkt, Erfolg ja/nein</td></tr>
				<tr><td>Sicherheitsprotokoll</td><td>Benutzer, Aktion (z. B. Anmeldung, Abmeldung, Passwortänderung), IP-Adresse, Zeitpunkt</td></tr>
			</tbody>
		</table>

		<h2 id="zwecke">3. Zwecke und Rechtsgrundlagen</h2>
		<ul>
			<li><strong>Bearbeitung von IT-Anfragen</strong> (Konto, Tickets, Kommentare, Verlauf, Lesestatus): zur Durchführung des Beschäftigungsverhältnisses, Art. 6 Abs. 1 lit. b DSGVO in Verbindung mit Art. 88 DSGVO.</li>
			<li><strong>Schutz vor Missbrauch</strong> (Anmeldeversuche, Sperre nach <?= (int) LOGIN_MAX_VERSUCHE ?> Fehlversuchen für <?= (int) LOGIN_SPERRE_MINUTEN ?> Minuten, Sicherheitsprotokoll): berechtigtes Interesse an der Sicherheit unserer IT-Systeme, Art. 6 Abs. 1 lit. f DSGVO, sowie Art. 32 DSGVO.</li>
		</ul>
		<p>Eine Leistungs- oder Verhaltenskontrolle der Beschäftigten über Ticko findet nicht statt.</p>

		<h2 id="cookies">4. Cookies</h2>
		<p>Ticko setzt ausschließlich ein technisch notwendiges Sitzungs-Cookie (<code>TICKOSESSID</code>). Es hält Sie angemeldet und wird beim Schließen des Browsers gelöscht; nach <?= (int) (SESSION_TIMEOUT / 60) ?> Minuten Inaktivität endet die Sitzung automatisch. Das Cookie ist mit <code>HttpOnly</code> und <code>SameSite=Lax</code> geschützt. Eine Einwilligung ist nach § 25 Abs. 2 Nr. 2 TDDDG nicht erforderlich. Es gibt keine Analyse-, Werbe- oder Tracking-Cookies.</p>

		<h2 id="empfaenger">5. Empfänger und externe Dienste</h2>
		<p>Die Daten sind nur für berechtigte Personen innerhalb der Musterfirma GmbH sichtbar: Mitarbeitende sehen ihre eigenen Tickets, der IT-Support und die Administration alle Tickets. Ticko bindet keine externen Dienste ein – Schriften, Skripte und Grafiken werden vom eigenen Server geladen. Es findet keine Übermittlung in Drittländer statt.</p>

		<h2 id="dauer">6. Speicherdauer</h2>
		<ul>
			<li>Benutzerkonten: für die Dauer des Beschäftigungsverhältnisses; danach wird das Konto deaktiviert und gelöscht.</li>
			<li>Tickets, Kommentare und Verlauf: solange sie für die IT-Betreuung benötigt werden, höchstens 3 Jahre nach Abschluss des Tickets.</li>
			<li>Anmeldeversuche: werden nach <?= (int) frist('LOGIN_LOG_TAGE', 30) ?> Tagen automatisch gelöscht. Für die Sperre nach Fehlversuchen werden nur die letzten <?= (int) LOGIN_SPERRE_MINUTEN ?> Minuten benötigt.</li>
			<li>Sicherheitsprotokoll: Die IP-Adresse wird nach <?= (int) frist('IP_ANONYM_TAGE', 90) ?> Tagen automatisch unkenntlich gemacht, der Eintrag selbst nach <?= (int) frist('AKTIVITAET_LOG_TAGE', 365) ?> Tagen gelöscht. Die längere Frist dient der Aufklärung von Sicherheitsvorfällen, die oft erst spät bemerkt werden (Art. 5 Abs. 2 und Art. 32 DSGVO).</li>
		</ul>

		<h2 id="sicherheit">7. Sicherheit</h2>
		<p>Passwörter werden nur als Argon2id-Hash gespeichert. Alle Formulare sind gegen CSRF geschützt, Datenbankabfragen verwenden Prepared Statements, und eine Content-Security-Policy verhindert das Nachladen fremder Inhalte.</p>

		<h2 id="rechte">8. Ihre Rechte</h2>
		<p>Sie haben das Recht auf Auskunft (Art. 15 DSGVO), Berichtigung (Art. 16), Löschung (Art. 17), Einschränkung der Verarbeitung (Art. 18), Datenübertragbarkeit (Art. 20) und Widerspruch gegen Verarbeitungen auf Grundlage berechtigter Interessen (Art. 21). Wenden Sie sich dazu an die Datenschutzbeauftragte.</p>
		<p>Außerdem können Sie sich bei einer Datenschutz-Aufsichtsbehörde beschweren (Art. 77 DSGVO), zum Beispiel bei der Landesbeauftragten für den Datenschutz Niedersachsen.</p>

		<p class="muted small">Stand: Dezember 2026</p>
	</article>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
