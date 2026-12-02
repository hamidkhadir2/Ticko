<?php
declare(strict_types=1);

/*
 * Ticko – Abmelden (nur per POST mit CSRF-Token, S4)
 */

require __DIR__ . '/../src/bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
	weiterleiten('dashboard.php');
}
csrf_pruefen();
abmelden();
meldung('success', 'Du hast dich abgemeldet.');
weiterleiten('login.php');
