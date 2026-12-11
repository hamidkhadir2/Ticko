<?php
declare(strict_types=1);

/*
 * Ticko – kleine Hilfsfunktionen für die Ausgabe
 */

// Adresse einer statischen Datei mit Versionsnummer (Änderungszeitpunkt).
// So darf der Browser CSS/JS lange cachen und lädt sie trotzdem neu, sobald sie sich ändern.
function asset_url(string $pfad): string
{
	$datei = __DIR__ . '/../public/' . $pfad;
	return $pfad . '?v=' . (is_file($datei) ? filemtime($datei) : 0);
}

// Sichere Ausgabe gegen XSS (S3)
function e(?string $text): string
{
	return htmlspecialchars($text ?? '', ENT_QUOTES, 'UTF-8');
}

// Deutsche Bezeichnungen für die ENUM-Werte aus der Datenbank (N7)
const STATUS_LABEL = [
	'open'        => 'Offen',
	'in_progress' => 'In Bearbeitung',
	'waiting'     => 'Wartend',
	'resolved'    => 'Gelöst',
	'closed'      => 'Geschlossen',
];

const PRIORITAET_LABEL = [
	'low'      => 'Niedrig',
	'medium'   => 'Mittel',
	'high'     => 'Hoch',
	'critical' => 'Kritisch',
];

const ROLLE_LABEL = [
	'employee' => 'Mitarbeiter',
	'support'  => 'IT-Support',
	'admin'    => 'Admin',
];

// Bereichsname je Rolle – zeigt dem Benutzer, in welchem Bereich er arbeitet
const ROLLE_BEREICH = [
	'employee' => 'Mitarbeiter-Bereich',
	'support'  => 'Support-Bereich',
	'admin'    => 'Admin-Bereich',
];

// Feste SVG-Pfade für Icons (keine Benutzereingaben, daher ohne Escaping sicher)
const ICON_PFADE = [
	'dashboard.php'        => 'M4 4h7v7H4z M13 4h7v4h-7z M13 10h7v10h-7z M4 13h7v7H4z',
	'meine_tickets.php'    => 'M4 7a2 2 0 0 1 2-2h12a2 2 0 0 1 2 2v2a2 2 0 0 0 0 4v2a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2v-2a2 2 0 0 0 0-4z M10 5v12',
	'ticket_neu.php'       => 'M12 3a9 9 0 1 0 0 18a9 9 0 1 0 0-18z M12 8v8 M8 12h8',
	'queue.php'            => 'M3 13l3-8h12l3 8 M3 13v6h18v-6 M3 13h5l1 3h6l1-3h5',
	'admin_benutzer.php'   => 'M9 11a3.5 3.5 0 1 0 0-7a3.5 3.5 0 1 0 0 7z M2.5 20c.6-3.4 3.2-5.5 6.5-5.5s5.9 2.1 6.5 5.5 M16 4.5a3.3 3.3 0 0 1 0 6.3 M18.5 14.8c1.7.8 2.8 2.6 3 5.2',
	'admin_kategorien.php' => 'M3 12V4h8l10 10-8 8z M7.5 8a.5.5 0 1 0 0 .01',
	'employee'             => 'M12 12a4 4 0 1 0 0-8a4 4 0 1 0 0 8z M4.5 20.5c.9-3.8 3.9-6 7.5-6s6.6 2.2 7.5 6',
	'support'              => 'M4 14v-2a8 8 0 0 1 16 0v2 M3 14h3v5H3z M18 14h3v5h-3z M19.5 19c0 1.5-2 2.5-5 2.5',
	'admin'                => 'M12 3l7.5 3v5.5c0 4.6-3.2 8.2-7.5 9.5-4.3-1.3-7.5-4.9-7.5-9.5V6z M9 12l2.2 2.2L15.5 10',
	'nachricht'            => 'M4 5h16v11H9l-5 4z M8 9.5h8 M8 12.5h5',
	'zuweisen'             => 'M9 11a3.5 3.5 0 1 0 0-7a3.5 3.5 0 1 0 0 7z M2.5 20c.6-3.4 3.2-5.5 6.5-5.5 1.6 0 3 .5 4.2 1.3 M18.5 13v7 M15 16.5h7',
];

// Runder Rollen-Avatar (wie ein Profilbild): hell = Mitarbeiter, mittel = Support, dunkel = Admin
function rolle_bild(string $rolle, int $groesse = 24, string $klasse = 'rolle-bild'): string
{
	$datei = isset(ROLLE_LABEL[$rolle]) ? $rolle : 'employee';
	return '<img class="' . e($klasse) . '" src="img/rolle-' . $datei . '.svg" alt="" width="' . $groesse . '" height="' . $groesse . '">';
}

function icon(string $name): string
{
	$pfad = ICON_PFADE[$name] ?? ICON_PFADE['dashboard.php'];
	return '<svg class="icon" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="' . $pfad . '"/></svg>';
}

// Badge mit Text + Symbol, nie nur Farbe (N3)
function status_badge(string $status): string
{
	$text = STATUS_LABEL[$status] ?? $status;
	return '<span class="badge badge-' . e($status) . '">' . e($text) . '</span>';
}

function prioritaet_badge(string $prioritaet): string
{
	$text = PRIORITAET_LABEL[$prioritaet] ?? $prioritaet;
	return '<span class="badge prio badge-' . e($prioritaet) . '">' . e($text) . '</span>';
}

// Datum kurz anzeigen: „heute 09:12“, „gestern“ oder „25.11.2026“
function datum_kurz(string $datum): string
{
	$heute = date('Y-m-d');
	$zeit = strtotime($datum);
	$tag = date('Y-m-d', $zeit);
	if ($tag === $heute) {
		return 'heute ' . date('H:i', $zeit);
	}
	if ($tag === date('Y-m-d', strtotime($heute . ' -1 day'))) {
		return 'gestern';
	}
	return date('d.m.Y', $zeit);
}

// Erlaubte Statuswechsel (F09) – alles andere wird abgelehnt
const ERLAUBTE_UEBERGAENGE = [
	'open'        => ['in_progress'],
	'in_progress' => ['waiting', 'resolved'],
	'waiting'     => ['in_progress'],
	'resolved'    => ['closed', 'in_progress'],
	'closed'      => [],
];

function weiterleiten(string $ziel): never
{
	header('Location: ' . $ziel);
	exit;
}

// Einmal-Meldung für die nächste Seite (Post/Redirect/Get)
function meldung(string $typ, string $text): void
{
	$_SESSION['meldung'] = ['typ' => $typ, 'text' => $text];
}

function meldung_ausgeben(): string
{
	if (empty($_SESSION['meldung'])) {
		return '';
	}
	['typ' => $typ, 'text' => $text] = $_SESSION['meldung'];
	unset($_SESSION['meldung']);
	$klasse = $typ === 'success' ? 'alert-success' : 'alert-error';
	return '<div class="alert ' . $klasse . '" role="' . ($typ === 'success' ? 'status' : 'alert') . '">' . e($text) . '</div>';
}

// Text aus POST holen, getrimmt; nie Arrays annehmen
function post_text(string $name): string
{
	$wert = $_POST[$name] ?? '';
	return is_string($wert) ? trim($wert) : '';
}

function post_int(string $name): ?int
{
	$wert = filter_var($_POST[$name] ?? null, FILTER_VALIDATE_INT);
	return $wert === false ? null : $wert;
}

function laenge(string $text): int
{
	return mb_strlen($text, 'UTF-8');
}

// ---------- Seitenweise Anzeige (Pagination) für lange Tabellen ----------
const PRO_SEITE = 10;
// Verwaltungsseiten (Tabelle + Formular daneben): weniger Zeilen, damit die Seite ohne Scrollen passt
const PRO_SEITE_VERWALTUNG = 6;

// Seite aus ?seite= lesen und auf 1 … letzte Seite begrenzen (ungültige Werte → Seite 1)
function seiten_daten(int $treffer, int $proSeite = PRO_SEITE): array
{
	$seiten = max(1, (int) ceil($treffer / $proSeite));
	$seite = filter_var($_GET['seite'] ?? 1, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
	$seite = min($seite === false ? 1 : $seite, $seiten);
	return ['seite' => $seite, 'seiten' => $seiten, 'treffer' => $treffer, 'pro_seite' => $proSeite, 'offset' => ($seite - 1) * $proSeite];
}

// LIMIT/OFFSET als Ganzzahlen – kommen nie direkt aus Benutzereingaben (S1)
function sql_limit(array $s): string
{
	return ' LIMIT ' . (int) $s['pro_seite'] . ' OFFSET ' . (int) $s['offset'];
}

// Seitennavigation; erscheint nur, wenn es mehr als eine Seite gibt.
// $parameter = übrige GET-Werte (Filter, Suche), damit sie beim Blättern erhalten bleiben.
function blaettern(array $s, array $parameter = []): string
{
	if ($s['seiten'] <= 1) {
		return '';
	}
	$parameter = array_filter($parameter, static fn($wert) => $wert !== '' && $wert !== null);
	$link = static fn(int $n): string => '?' . e(http_build_query($parameter + ['seite' => $n]));
	$seite = $s['seite'];
	$letzte = $s['seiten'];

	// Erste, letzte und die Nachbarn der aktuellen Seite; dazwischen „…“
	$nummern = array_unique([1, $seite - 1, $seite, $seite + 1, $letzte]);
	$nummern = array_values(array_filter($nummern, static fn(int $n) => $n >= 1 && $n <= $letzte));
	sort($nummern);

	$von = $s['offset'] + 1;
	$bis = min($s['offset'] + $s['pro_seite'], $s['treffer']);
	$html = '<nav class="blaettern" aria-label="Seiten">'
		. '<p class="blaettern-info">' . $von . '–' . $bis . ' von ' . $s['treffer'] . '</p><ul>';

	$html .= $seite > 1
		? '<li><a href="' . $link($seite - 1) . '" rel="prev"><span aria-hidden="true">‹</span> Zurück</a></li>'
		: '<li><span class="aus" aria-hidden="true">‹ Zurück</span></li>';
	$vorher = 0;
	foreach ($nummern as $n) {
		if ($n - $vorher > 1) {
			$html .= '<li><span class="luecke" aria-hidden="true">…</span></li>';
		}
		$html .= $n === $seite
			? '<li><a href="' . $link($n) . '" aria-current="page"><span class="sr-only">Seite </span>' . $n . '</a></li>'
			: '<li><a href="' . $link($n) . '"><span class="sr-only">Seite </span>' . $n . '</a></li>';
		$vorher = $n;
	}
	$html .= $seite < $letzte
		? '<li><a href="' . $link($seite + 1) . '" rel="next">Weiter <span aria-hidden="true">›</span></a></li>'
		: '<li><span class="aus" aria-hidden="true">Weiter ›</span></li>';
	return $html . '</ul></nav>';
}
