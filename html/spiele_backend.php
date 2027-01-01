<?php
/**
 * Zentrale JSON-API. Die Aktion steht im Parameter "action",
 * Lesen läuft über GET, Schreiben über POST.
 */

require_once __DIR__ . '/../script/bootstrap.php';
require_once __DIR__ . '/../script/db_connection.php';
require_once __DIR__ . '/../script/turniere.php';
require_once __DIR__ . '/../script/spiele.php';
require_once __DIR__ . '/../script/tipps.php';
require_once __DIR__ . '/../script/tabellen.php';
require_once __DIR__ . '/../script/prognose.php';
require_once __DIR__ . '/../script/kophase.php';
require_once __DIR__ . '/../script/benutzer.php';

function antworte(array $daten, int $status = 200): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($daten);
    exit;
}

function fehler(string $meldung, int $status): never
{
    antworte(['error' => $meldung], $status);
}

function verlange(bool $erlaubt): void
{
    if (!$erlaubt) {
        fehler('Keine Berechtigung', 403);
    }
}

function verlangeStatus(bool $geaendert): void
{
    if (!$geaendert) {
        fehler('Das Spiel hat inzwischen einen anderen Status', 409);
    }
}

function postZahl(string $name): int
{
    $wert = filter_input(INPUT_POST, $name, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]);
    if ($wert === null || $wert === false) {
        fehler("Parameter $name fehlt oder ist ungültig", 400);
    }

    return $wert;
}

function postSeite(string $name): string
{
    $seite = $_POST[$name] ?? '';
    if ($seite !== 'A' && $seite !== 'B') {
        fehler("Parameter $name fehlt oder ist ungültig", 400);
    }

    return $seite;
}

function lesen(PDO $db, string $action): never
{
    switch ($action) {
        case 'getSpiele':
            $turnierId = gewaehltesTurnier();
            antworte(['Spiele' => ergaenzeHerkunft(getSpiele($db, $turnierId), getKoPhase($db, $turnierId))]);
        case 'getActiveSpiele':
            antworte(['Spiele' => getActiveSpiele($db)]);
        case 'getTuniere':
            antworte(['Tuniere' => getTuniere($db)]);
        case 'getPunkte':
            antworte(['User' => getRangliste($db, aktuellesTurnier())]);
        case 'getGroupTable':
            antworte(['groups' => getGruppentabellen($db, gewaehltesTurnier())]);
        case 'getStatistik':
            $modus = ($_GET['mode'] ?? '') === 'erfasst' ? 'erfasst' : 'gesamt';
            antworte(['Modus' => $modus, 'Statistik' => getStatistiken($db, $modus)]);
        case 'getTipps':
            $userId = angemeldeterBenutzer();
            antworte(['Tipps' => $userId === null ? [] : getTipps($db, $userId)]);
        case 'getPrognosen':
            verlange(istAngemeldet());
            antworte(['Prognosen' => getPrognosen($db, gewaehltesTurnier())]);
        case 'getDisabledUser':
            verlange(istBarkeeper());
            antworte(['User' => getGesperrteBenutzer($db)]);
        case 'getKoPhase':
            verlange(istAdmin());
            antworte(['KoPhase' => getKoPhase($db, gewaehltesTurnier())]);
        case 'getTeams':
            verlange(istAdmin());
            antworte(['Teams' => getTeams($db)]);
        default:
            fehler('Unbekannte Aktion', 404);
    }
}

function schreiben(PDO $db, string $action): never
{
    switch ($action) {
        case 'setTipp':
            $userId = angemeldeterBenutzer();
            verlange($userId !== null);
            $tipps = parseTipps((string) ($_POST['tipps'] ?? ''));
            if ($tipps === null) {
                fehler('Ungültige Tipps', 400);
            }
            antworte(['gespeichert' => speichereTipps($db, $userId, $tipps)]);
        case 'enableUser':
            verlange(istBarkeeper());
            schalteBenutzerFrei($db, postZahl('id'));
            antworte(['ok' => true]);
        case 'updateGame':
            verlange(istAdmin());
            aktualisiereSpiel($db, postZahl('id'), (string) ($_POST['status'] ?? ''));
            antworte(['ok' => true]);
        case 'fillKoPhase':
            verlange(istAdmin());
            antworte(['geaendert' => trageKoPhaseEin($db, postZahl('tunierid'), true)]);
        case 'setTeam':
            verlange(istAdmin());
            verlangeStatus(setzeMannschaft($db, postZahl('id'), postSeite('side'), postZahl('teamid')));
            antworte(['ok' => true]);
        default:
            fehler('Unbekannte Aktion', 404);
    }
}

function aktualisiereSpiel(PDO $db, int $spielId, string $aktion): void
{
    switch ($aktion) {
        case 'activate':
            verlangeStatus(spielStarten($db, $spielId));
            break;
        case 'active':
            verlangeStatus(setzeTore($db, $spielId, postSeite('team'), postZahl('score')));
            break;
        case 'finished':
            verlangeStatus(spielBeenden($db, $spielId));
            trageKoPhaseEin($db, turnierDesSpiels($db, $spielId), false);
            break;
        default:
            fehler('Unbekannter Status', 400);
    }
}

try {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        schreiben(db(), (string) ($_POST['action'] ?? ''));
    }
    lesen(db(), (string) ($_GET['action'] ?? ''));
} catch (PDOException $e) {
    error_log('API ERROR: ' . $e->getMessage());
    fehler('Serverfehler', 500);
}
