<?php
declare(strict_types=1);

/*
 * Ticko – „Neu“ und „ungelesen“ (rote Zähler)
 * Grundlage: Tabelle ticket_gelesen (wer hat welches Ticket wann zuletzt geöffnet).
 *
 * IT (Support/Admin):
 *   neu         = offenes Ticket eines anderen, das ich noch nie geöffnet habe
 *   nachrichten = Kommentare anderer seit meinem letzten Öffnen (auch interne)
 * Mitarbeiter:
 *   nachrichten = öffentliche Antworten anderer auf meine Tickets seit dem letzten Öffnen
 */

// Ticket als gelesen markieren (beim Anzeigen von ticket.php)
function ticket_als_gelesen(int $benutzerId, int $ticketId): void
{
	sql(
		'INSERT INTO ticket_gelesen (user_id, ticket_id, gelesen_am) VALUES (?, ?, NOW())
		 ON DUPLICATE KEY UPDATE gelesen_am = NOW()',
		[$benutzerId, $ticketId]
	);
}

/**
 * Liefert nur Tickets mit Neuigkeiten: [ticketId => ['neu' => bool, 'nachrichten' => int]]
 */
function ungelesen_je_ticket(array $benutzer): array
{
	$id = (int) $benutzer['id'];

	if (ist_it($benutzer)) {
		$zeilen = sql(
			"SELECT t.id,
			        (g.ticket_id IS NULL AND t.user_id <> :ich1 AND t.status NOT IN ('resolved','closed')) AS neu,
			        (SELECT COUNT(*) FROM comments c
			          WHERE c.ticket_id = t.id AND c.user_id <> :ich2
			            AND g.ticket_id IS NOT NULL AND c.created_at > g.gelesen_am) AS nachrichten
			 FROM tickets t
			 LEFT JOIN ticket_gelesen g ON g.ticket_id = t.id AND g.user_id = :ich3
			 HAVING neu = 1 OR nachrichten > 0",
			[':ich1' => $id, ':ich2' => $id, ':ich3' => $id]
		)->fetchAll();
	} else {
		$zeilen = sql(
			"SELECT t.id, 0 AS neu,
			        (SELECT COUNT(*) FROM comments c
			          WHERE c.ticket_id = t.id AND c.user_id <> :ich1 AND c.is_internal = 0
			            AND c.created_at > COALESCE(g.gelesen_am, t.created_at)) AS nachrichten
			 FROM tickets t
			 LEFT JOIN ticket_gelesen g ON g.ticket_id = t.id AND g.user_id = :ich2
			 WHERE t.user_id = :ich3
			 HAVING nachrichten > 0",
			[':ich1' => $id, ':ich2' => $id, ':ich3' => $id]
		)->fetchAll();
	}

	$ergebnis = [];
	foreach ($zeilen as $z) {
		$ergebnis[(int) $z['id']] = ['neu' => (int) $z['neu'] === 1, 'nachrichten' => (int) $z['nachrichten']];
	}
	return $ergebnis;
}

// Summen für Navigation und Dashboard
function ungelesen_summen(array $jeTicket): array
{
	$neu = 0;
	$nachrichten = 0;
	foreach ($jeTicket as $info) {
		$neu += $info['neu'] ? 1 : 0;
		$nachrichten += $info['nachrichten'];
	}
	return ['neu' => $neu, 'nachrichten' => $nachrichten, 'gesamt' => $neu + $nachrichten];
}

// Roter Kreis mit weißer Zahl; Text für Screenreader steht daneben (nicht nur Farbe, N3)
function zaehler(int $anzahl, string $bedeutung, bool $immerZeigen = false): string
{
	if ($anzahl <= 0 && !$immerZeigen) {
		return '';
	}
	$klasse = $anzahl > 0 ? 'zaehler' : 'zaehler zaehler-null';
	$anzeige = $anzahl > 99 ? '99+' : (string) $anzahl;
	return '<span class="' . $klasse . '" aria-hidden="true">' . $anzeige . '</span>'
		. '<span class="sr-only">' . $anzahl . ' ' . e($bedeutung) . '</span>';
}

// Markierung in Tabellenzeilen: „NEU“ und/oder Zahl ungelesener Nachrichten
function ungelesen_markierung(int $ticketId, array $jeTicket): string
{
	$info = $jeTicket[$ticketId] ?? null;
	if ($info === null) {
		return '';
	}
	$html = '';
	if ($info['neu']) {
		$html .= '<span class="neu-marke">Neu</span>';
	}
	if ($info['nachrichten'] > 0) {
		$html .= zaehler($info['nachrichten'], $info['nachrichten'] === 1 ? 'neue Nachricht' : 'neue Nachrichten');
	}
	return $html;
}
