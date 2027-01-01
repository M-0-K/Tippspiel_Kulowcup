<?php

require_once __DIR__ . '/spiele.php';

const MAX_TORE = 99;

/**
 * Punkte nach Kicktipp-Regeln: 3 Ergebnis, 2 Tordifferenz, 1 Tendenz, sonst 0.
 *
 * @see https://www.kicktip.de/spielregeln.43.0.html
 */
function punkteFuerTipp(int $tippA, int $tippB, int $toreA, int $toreB): int
{
    if ($tippA === $toreA && $tippB === $toreB) {
        return 3;
    }
    if ($tippA - $tippB === $toreA - $toreB) {
        return 2;
    }

    return ($tippA <=> $tippB) === ($toreA <=> $toreB) ? 1 : 0;
}

/**
 * Alle freigeschalteten Benutzer mit ihren Punkten, beste zuerst.
 */
function getRangliste(PDO $db, int $turnierId): array
{
    $rangliste = [];
    foreach ($db->query('SELECT Userid, Username FROM user WHERE Enabled = 1') as $row) {
        $rangliste[$row['Userid']] = [
            'userid' => $row['Userid'],
            'username' => $row['Username'],
            'punkte' => 0,
        ];
    }

    $stmt = $db->prepare(
        'SELECT t.Userid, t.ToreA AS TippA, t.ToreB AS TippB, s.ToreA, s.ToreB
         FROM tipp t
         JOIN spiel s ON s.Spielid = t.Spielid
         WHERE s.Tunier = :tid AND s.Status = :status'
    );
    $stmt->execute(['tid' => $turnierId, 'status' => STATUS_BEENDET]);

    foreach ($stmt as $row) {
        if (isset($rangliste[$row['Userid']])) {
            $rangliste[$row['Userid']]['punkte'] += punkteFuerTipp(
                (int) $row['TippA'],
                (int) $row['TippB'],
                (int) $row['ToreA'],
                (int) $row['ToreB']
            );
        }
    }

    usort($rangliste, fn (array $a, array $b): int => $b['punkte'] <=> $a['punkte']);

    return $rangliste;
}

function getTipps(PDO $db, int $userId): array
{
    $stmt = $db->prepare('SELECT Tippid, Spielid, ToreA, ToreB FROM tipp WHERE Userid = :uid ORDER BY Tippid');
    $stmt->execute(['uid' => $userId]);

    $tipps = [];
    foreach ($stmt as $row) {
        $tipps[] = [
            'tippid' => $row['Tippid'],
            'spielid' => $row['Spielid'],
            'tippA' => $row['ToreA'],
            'tippB' => $row['ToreB'],
        ];
    }

    return $tipps;
}

/**
 * Prüft die Tipps aus dem Browser. Gibt null zurück, wenn etwas davon ungültig ist.
 */
function parseTipps(string $json): ?array
{
    $spiele = json_decode($json, true)['spiele'] ?? null;
    if (!is_array($spiele)) {
        return null;
    }

    $regel = ['options' => ['min_range' => 0, 'max_range' => MAX_TORE]];
    $tipps = [];
    foreach ($spiele as $spiel) {
        $spielId = filter_var($spiel['spielid'] ?? null, FILTER_VALIDATE_INT);
        $toreA = filter_var($spiel['toreA'] ?? null, FILTER_VALIDATE_INT, $regel);
        $toreB = filter_var($spiel['toreB'] ?? null, FILTER_VALIDATE_INT, $regel);
        if ($spielId === false || $toreA === false || $toreB === false) {
            return null;
        }
        $tipps[] = ['spielid' => $spielId, 'toreA' => $toreA, 'toreB' => $toreB];
    }

    return $tipps;
}

/**
 * Speichert oder ändert Tipps. Spiele, die schon laufen, werden übersprungen.
 *
 * @return int Anzahl der gespeicherten Tipps
 */
function speichereTipps(PDO $db, int $userId, array $tipps): int
{
    $status = $db->prepare('SELECT COALESCE(Status, 0) FROM spiel WHERE Spielid = :sid');
    $vorhanden = $db->prepare('SELECT COUNT(*) FROM tipp WHERE Userid = :uid AND Spielid = :sid');
    $update = $db->prepare('UPDATE tipp SET ToreA = :a, ToreB = :b WHERE Userid = :uid AND Spielid = :sid');
    $insert = $db->prepare('INSERT INTO tipp (Spielid, Userid, ToreA, ToreB) VALUES (:sid, :uid, :a, :b)');

    $gespeichert = 0;
    foreach ($tipps as $tipp) {
        $status->execute(['sid' => $tipp['spielid']]);
        $spielStatus = $status->fetchColumn();
        if ($spielStatus === false || (int) $spielStatus !== STATUS_GEPLANT) {
            continue;
        }

        $schluessel = ['uid' => $userId, 'sid' => $tipp['spielid']];
        $vorhanden->execute($schluessel);
        $speichern = $vorhanden->fetchColumn() > 0 ? $update : $insert;
        $speichern->execute($schluessel + ['a' => $tipp['toreA'], 'b' => $tipp['toreB']]);
        $gespeichert++;
    }

    return $gespeichert;
}
