<?php

require_once __DIR__ . '/../../script/benutzer.php';

/**
 * Prüft die Eingaben und legt das Konto an.
 *
 * @return array{erfolg: bool, fehlerName: string, meldung: string}
 */
function registriere(PDO $db, string $username, string $passwort, string $wiederholung): array
{
    $ergebnis = ['erfolg' => false, 'fehlerName' => '', 'meldung' => ''];

    // Gleiche Regel wie das pattern im Formular, das sich im Browser umgehen lässt
    if (!preg_match('/^[a-zA-Z0-9 ]{4,25}$/D', $username)) {
        $ergebnis['fehlerName'] = 'Der Benutzername muss 4 bis 25 Zeichen lang sein und darf nur Buchstaben und Zahlen enthalten.';
    } elseif (strlen($passwort) < 4) {
        $ergebnis['meldung'] = 'Passwort zu kurz!';
    } elseif ($passwort !== $wiederholung) {
        $ergebnis['meldung'] = 'Passwörter ungleich!';
    } elseif (findeBenutzer($db, $username) !== null) {
        $ergebnis['meldung'] = 'Der Benutzer existiert bereits.';
    } else {
        legeBenutzerAn($db, $username, $passwort);
        $ergebnis['erfolg'] = true;
        $ergebnis['meldung'] = 'Deine Registrierung war erfolgreich! Nun kannst du dich am Ausschank mit deinem Benutzernamen anmelden.';
    }

    return $ergebnis;
}
