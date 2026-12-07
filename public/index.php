<?php
declare(strict_types=1);

/*
 * Ticko – Startseite: leitet je nach Anmeldung weiter
 */

require __DIR__ . '/../src/bootstrap.php';

weiterleiten(aktueller_benutzer() === null ? 'login.php' : 'dashboard.php');
