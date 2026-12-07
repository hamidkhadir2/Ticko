<?php
declare(strict_types=1);

/*
 * Ticko – Beispiel-Konfiguration
 * Kopieren nach config/config.php und Werte anpassen.
 * config/config.php steht in .gitignore und kommt NIE ins Repository (S9).
 */

const DB_HOST = '127.0.0.1';
const DB_NAME = 'ticko';
const DB_USER = 'root';
const DB_PASS = '';

// Sitzung: Abmeldung nach 30 Minuten ohne Aktivität (S6)
const SESSION_TIMEOUT = 30 * 60;

// Schutz vor Passwort-Raten: 5 Fehlversuche → 15 Minuten Sperre (S7)
const LOGIN_MAX_VERSUCHE = 5;
const LOGIN_SPERRE_MINUTEN = 15;

// Aufbewahrungsfristen für Protokolle in Tagen (DSGVO: Speicherbegrenzung) – siehe src/aufraeumen.php
const LOGIN_LOG_TAGE = 30;         // login_attempts löschen
const IP_ANONYM_TAGE = 90;         // IP-Adressen im activity_log anonymisieren
const AKTIVITAET_LOG_TAGE = 365;   // activity_log löschen
