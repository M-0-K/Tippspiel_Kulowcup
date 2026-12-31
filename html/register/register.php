<?php

require_once __DIR__ . '/../default/layout.php';
require_once __DIR__ . '/registrierung.php';

$username = '';
$ergebnis = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim((string) ($_POST['uname'] ?? ''));
    $ergebnis = registriere(
        db(),
        $username,
        (string) ($_POST['pw'] ?? ''),
        (string) ($_POST['pw2'] ?? '')
    );
}

zeigeSeite('Registrierung', __DIR__ . '/register_content.php', [], [
    'username' => $username,
    'ergebnis' => $ergebnis,
]);
