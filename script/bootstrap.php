<?php
/**
 * Gemeinsamer Start jeder Seite und der API: Fehlerausgabe, Zeitzone, Sitzung.
 */

// Fehler nur ins Log: Ausgaben im Browser würden Weiterleitungen und JSON zerstören
error_reporting(E_ALL);
ini_set('display_errors', '0');

date_default_timezone_set('Europe/Berlin');

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/auth.php';
