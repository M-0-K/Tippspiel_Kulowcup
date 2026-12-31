<?php

require_once __DIR__ . '/../default/layout.php';
require_once __DIR__ . '/../../script/benutzer.php';

$fehler = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim((string) ($_POST['username'] ?? ''));
    $passwort = trim((string) ($_POST['pw'] ?? ''));

    $barkeeperPasswort = config('BARKEEPER_PASSWORD');
    $adminPasswort = config('ADMIN_PASSWORD');
    if ($barkeeperPasswort === '' || $adminPasswort === '') {
        error_log('Missing environment configuration for login');
        http_response_code(500);
        exit('Server configuration error');
    }

    if ($username === 'Barkeeper' && hash_equals($barkeeperPasswort, $passwort)) {
        anmelden(['login' => 'Barkeeper']);
        weiterleiten('../uservalidation/uservalidation.php');
    }
    if ($username === 'Admin' && hash_equals($adminPasswort, $passwort)) {
        anmelden(['login' => 'ok', 'isadmin' => true]);
        weiterleiten('../adminuebersicht/adminuebersicht.php');
    }

    $user = findeBenutzer(db(), $username);
    if ($user === null || !password_verify($passwort, $user['Password'])) {
        $fehler = 'Benutzername oder Kennwort ist falsch.';
    } elseif ((int) $user['Enabled'] !== 1) {
        $fehler = 'Das Konto ist noch nicht freigeschaltet!';
    } else {
        anmelden(['login' => 'ok', 'Userid' => $user['Userid']]);
        weiterleiten('../tippen/tippen.php');
    }
}

zeigeSeite('Login', __DIR__ . '/login_content.php', [], ['fehler' => $fehler]);
