<?php

function istAngemeldet(): bool
{
    return ($_SESSION['KC']['login'] ?? '') === 'ok';
}

function istBarkeeper(): bool
{
    return ($_SESSION['KC']['login'] ?? '') === 'Barkeeper';
}

function istAdmin(): bool
{
    return ($_SESSION['KC']['isadmin'] ?? false) === true;
}

/**
 * Id des angemeldeten Tippers. Admin und Barkeeper haben kein eigenes Konto.
 */
function angemeldeterBenutzer(): ?int
{
    return istAngemeldet() && isset($_SESSION['KC']['Userid']) ? (int) $_SESSION['KC']['Userid'] : null;
}

/**
 * Setzt die Anmeldung und vergibt eine neue Sitzungs-Id (Schutz vor Session Fixation).
 */
function anmelden(array $daten): void
{
    session_regenerate_id(true);
    $_SESSION['KC'] = $daten;
}

function weiterleiten(string $ziel): never
{
    header('Location: ' . $ziel);
    exit;
}

function nurMit(bool $erlaubt): void
{
    if (!$erlaubt) {
        weiterleiten('../login/login.php');
    }
}
