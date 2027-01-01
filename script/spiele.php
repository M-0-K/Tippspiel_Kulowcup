<?php

const STATUS_GEPLANT = 0;
const STATUS_LAEUFT = 1;
const STATUS_BEENDET = 2;

function getSpiele(PDO $db, int $turnierId): array
{
    return ladeSpiele($db, 's.Tunier = :tid', ['tid' => $turnierId]);
}

function getActiveSpiele(PDO $db): array
{
    return ladeSpiele($db, 's.Status = :status', ['status' => STATUS_LAEUFT]);
}

/**
 * @param string $bedingung fester SQL-Ausdruck aus dem Code, Werte nur über $params
 */
function ladeSpiele(PDO $db, string $bedingung, array $params): array
{
    $stmt = $db->prepare(
        "SELECT s.Spielid, s.Phase, s.ToreA, s.ToreB, s.Status, s.Feld,
                DATE_FORMAT(s.Uhrzeit, '%H:%i') AS Zeit, r.Name AS Schiri,
                a.Mid AS AMid, a.Name AS AName, a.Abkuerzung AS AAbk, a.Bild AS ABild,
                b.Mid AS BMid, b.Name AS BName, b.Abkuerzung AS BAbk, b.Bild AS BBild
         FROM spiel s
         LEFT JOIN mannschaft a ON a.Mid = s.MA
         LEFT JOIN mannschaft b ON b.Mid = s.MB
         LEFT JOIN schiedsrichter r ON r.Sid = s.Schiri_ID
         WHERE $bedingung
         ORDER BY s.Spielid"
    );
    $stmt->execute($params);

    $spiele = [];
    foreach ($stmt as $row) {
        $spiele[] = [
            'sid' => $row['Spielid'],
            'phase' => $row['Phase'],
            'mA' => mannschaftAusZeile($row, 'A'),
            'toreA' => $row['ToreA'],
            'mB' => mannschaftAusZeile($row, 'B'),
            'toreB' => $row['ToreB'],
            'status' => $row['Status'] ?? STATUS_GEPLANT,
            'schiriName' => $row['Schiri'],
            'feld' => $row['Feld'] ?: 1,
            'time' => $row['Zeit'] ?? '00:00',
        ];
    }

    return $spiele;
}

/**
 * Steht die Mannschaft noch nicht fest (z. B. Finale), kommt ein Platzhalter zurück.
 */
function mannschaftAusZeile(array $row, string $seite): array
{
    if ($row[$seite . 'Mid'] === null) {
        return ['mid' => 0, 'name' => '-', 'abkuerzung' => '-', 'bild' => 'non.png'];
    }

    return [
        'mid' => $row[$seite . 'Mid'],
        'name' => $row[$seite . 'Name'],
        'abkuerzung' => $row[$seite . 'Abk'],
        'bild' => $row[$seite . 'Bild'],
    ];
}

function getTeams(PDO $db): array
{
    return $db->query('SELECT Mid, Name, Bild FROM mannschaft ORDER BY Name')->fetchAll();
}

/**
 * Ändert ein Spiel nur, wenn es noch im erwarteten Status ist. Sonst könnte ein Gerät mit
 * veralteter Ansicht ein beendetes Spiel wieder auf 0:0 setzen.
 *
 * @param string $aenderung fester SQL-Ausdruck aus dem Code, Werte nur über $params
 * @param array<string, int> $params
 * @return bool false, wenn das Spiel fehlt oder einen anderen Status hat
 */
function aendereSpiel(PDO $db, int $spielId, int $erwarteterStatus, string $aenderung, array $params): bool
{
    $stmt = $db->prepare("UPDATE spiel SET $aenderung WHERE Spielid = :sid AND COALESCE(Status, 0) = :erwartet");
    foreach ($params + ['sid' => $spielId, 'erwartet' => $erwarteterStatus] as $name => $wert) {
        $stmt->bindValue($name, $wert, PDO::PARAM_INT);
    }
    $stmt->execute();

    return $stmt->rowCount() > 0;
}

function spielStarten(PDO $db, int $spielId): bool
{
    return aendereSpiel($db, $spielId, STATUS_GEPLANT, 'ToreA = 0, ToreB = 0, Status = :neu', ['neu' => STATUS_LAEUFT]);
}

function spielBeenden(PDO $db, int $spielId): bool
{
    return aendereSpiel($db, $spielId, STATUS_LAEUFT, 'Status = :neu', ['neu' => STATUS_BEENDET]);
}

function turnierDesSpiels(PDO $db, int $spielId): int
{
    $stmt = $db->prepare('SELECT Tunier FROM spiel WHERE Spielid = :sid');
    $stmt->execute(['sid' => $spielId]);

    return (int) $stmt->fetchColumn();
}

function setzeTore(PDO $db, int $spielId, string $seite, int $tore): bool
{
    $spalte = spaltenSeite($seite);

    return aendereSpiel($db, $spielId, STATUS_LAEUFT, "Tore$spalte = :tore", ['tore' => $tore]);
}

function setzeMannschaft(PDO $db, int $spielId, string $seite, int $teamId): bool
{
    $spalte = spaltenSeite($seite);

    return aendereSpiel($db, $spielId, STATUS_GEPLANT, "M$spalte = :team", ['team' => $teamId]);
}

/**
 * Die Seite wird Teil des Spaltennamens und darf deshalb nur A oder B sein.
 */
function spaltenSeite(string $seite): string
{
    if ($seite !== 'A' && $seite !== 'B') {
        throw new InvalidArgumentException('Ungültige Seite');
    }

    return $seite;
}
