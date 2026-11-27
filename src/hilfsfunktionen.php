<?php
declare(strict_types=1);

/*
 * Ticko – kleine Hilfsfunktionen für die Ausgabe
 */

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
function datum_kurz(string $datum, string $heute = '2026-11-27'): string
{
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
