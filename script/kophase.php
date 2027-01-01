<?php

require_once __DIR__ . '/spiele.php';
require_once __DIR__ . '/tabellen.php';

const VON_HAND = 'Von Hand eintragen';

const KO_NAMEN = [
    'VF' => 'Viertelfinale',
    'HF' => 'Halbfinale',
    'U9' => 'Spiel um Platz 9',
    'U7' => 'Spiel um Platz 7',
    'U5' => 'Spiel um Platz 5',
    'U3' => 'Spiel um Platz 3',
    'TF' => 'Finale',
];

/**
 * Berechnet, wer nach Gruppentabelle und bisherigen KO-Ergebnissen in welches KO-Spiel gehört.
 *
 * @param array $spiele alle Spiele eines Turniers in zeitlicher Reihenfolge, siehe ladeTurnierspiele()
 * @return array je KO-Spiel: spielid, name, a und b (siehe loeseQuelle, dazu 'eingetragen' als Team-Id oder null)
 */
function berechneKoPhase(array $spiele): array
{
    $jePhase = [];
    foreach ($spiele as $spiel) {
        $jePhase[$spiel['Phase']][] = $spiel;
    }
    $quellen = koQuellen($jePhase);
    $gruppen = gruppenStand($jePhase);
    $jeId = array_column($spiele, null, 'Spielid');

    $ergebnis = [];
    foreach (KO_NAMEN as $phase => $name) {
        foreach ($jePhase[$phase] ?? [] as $i => $spiel) {
            $quelle = $quellen[$phase][$i] ?? [null, null];
            $ergebnis[] = [
                'spielid' => (int) $spiel['Spielid'],
                'name' => koName($phase, $i, count($jePhase[$phase])),
                'a' => loeseQuelle($quelle[0], $gruppen, $jeId) + ['eingetragen' => teamOderNull($spiel['MA'])],
                'b' => loeseQuelle($quelle[1], $gruppen, $jeId) + ['eingetragen' => teamOderNull($spiel['MB'])],
            ];
        }
    }

    return $ergebnis;
}

function koName(string $phase, int $index, int $anzahl): string
{
    return KO_NAMEN[$phase] . ($anzahl > 1 ? ' ' . ($index + 1) : '');
}

/**
 * Team 0 ist der Platzhalter "-", den der Admin zum Leeren auswählt.
 */
function teamOderNull(int|string|null $teamId): ?int
{
    return (int) $teamId === 0 ? null : (int) $teamId;
}

/**
 * Woher die Teams jedes KO-Spiels kommen: phase => Liste von [Quelle A, Quelle B].
 * So wurden die bisherigen Turniere gespielt. Für andere Formate (mehr als zwei Gruppen,
 * unübliche Anzahl an KO-Spielen) gibt es keine Regel, dort trägt der Admin von Hand ein.
 */
function koQuellen(array $jePhase): array
{
    $gruppen = array_values(array_filter(['A', 'B', 'C', 'D'], fn (string $g): bool => isset($jePhase[$g])));
    $platz = fn (string $gruppe, int $platz): array => ['art' => 'platz', 'gruppe' => $gruppe, 'platz' => $platz];
    $aus = fn (string $art, string $phase, int $index): array => [
        'art' => $art,
        'spielid' => $jePhase[$phase][$index]['Spielid'],
        'name' => koName($phase, $index, count($jePhase[$phase])),
    ];
    $anzahlVF = count($jePhase['VF'] ?? []);
    $anzahlHF = count($jePhase['HF'] ?? []);

    if ($gruppen === ['A', 'B']) {
        $quellen = [
            'HF' => [[$platz('A', 1), $platz('B', 2)], [$platz('B', 1), $platz('A', 2)]],
            'U5' => [[$platz('A', 3), $platz('B', 3)]],
            'U7' => [[$platz('A', 4), $platz('B', 4)]],
            'U9' => [[$platz('A', 5), $platz('B', 5)]],
        ];
        if ($anzahlVF === 2) {
            // Die Gruppensieger warten im Halbfinale, die Verlierer spielen um Platz 5
            $quellen['VF'] = [[$platz('A', 2), $platz('B', 3)], [$platz('A', 3), $platz('B', 2)]];
            $quellen['HF'] = [[$platz('A', 1), $aus('sieger', 'VF', 1)], [$aus('sieger', 'VF', 0), $platz('B', 1)]];
            $quellen['U5'] = [[$aus('verlierer', 'VF', 1), $aus('verlierer', 'VF', 0)]];
        } elseif ($anzahlVF > 0) {
            $quellen = [];
        }
    } elseif ($gruppen === ['A'] && $anzahlVF === 0) {
        $quellen = [
            'HF' => [[$platz('A', 1), $platz('A', 4)], [$platz('A', 2), $platz('A', 3)]],
            'U5' => [[$platz('A', 5), $platz('A', 6)]],
            'U7' => [[$platz('A', 7), $platz('A', 8)]],
            'U9' => [[$platz('A', 9), $platz('A', 10)]],
        ];
    } else {
        $quellen = [];
    }

    if ($anzahlHF === 2) {
        $quellen['U3'] = [[$aus('verlierer', 'HF', 0), $aus('verlierer', 'HF', 1)]];
        $quellen['TF'] = [[$aus('sieger', 'HF', 0), $aus('sieger', 'HF', 1)]];
    } else {
        unset($quellen['HF']);
    }

    return $quellen;
}

/**
 * @return array Gruppe => ['teams' => Tabelle, 'fertig' => bool]
 */
function gruppenStand(array $jePhase): array
{
    $stand = [];
    foreach (['A', 'B'] as $gruppe) {
        $spiele = $jePhase[$gruppe] ?? [];
        $beendet = array_values(array_filter($spiele, 'istGewertet'));
        $stand[$gruppe] = [
            'teams' => baueGruppentabellen($beendet)[0]['teams'] ?? [],
            'fertig' => $spiele !== [] && count($beendet) === count($spiele),
        ];
    }

    return $stand;
}

function istGewertet(array $spiel): bool
{
    return (int) $spiel['Status'] === STATUS_BEENDET
        && $spiel['ToreA'] !== null && $spiel['ToreB'] !== null
        && $spiel['AMid'] !== null && $spiel['BMid'] !== null;
}

/**
 * @return array{quelle: string, team: ?int, fest: bool, hinweis: ?string}
 *         fest = das Team steht endgültig fest, sonst ist es nur der aktuelle Zwischenstand
 */
function loeseQuelle(?array $quelle, array $gruppen, array $spieleJeId): array
{
    if ($quelle === null) {
        return ['quelle' => VON_HAND, 'team' => null, 'fest' => false, 'hinweis' => null];
    }

    if ($quelle['art'] === 'platz') {
        $gruppe = $gruppen[$quelle['gruppe']];
        $index = $quelle['platz'] - 1;
        $team = $gruppe['teams'][$index] ?? null;

        return [
            'quelle' => "{$quelle['platz']}. Gruppe {$quelle['gruppe']}",
            'team' => $team['teamId'] ?? null,
            'fest' => $team !== null && $gruppe['fertig'],
            'hinweis' => $gruppe['fertig'] ? gleichstand($gruppe['teams'], $index) : null,
        ];
    }

    $spiel = $spieleJeId[$quelle['spielid']];
    $ergebnis = [
        'quelle' => ($quelle['art'] === 'sieger' ? 'Sieger ' : 'Verlierer ') . $quelle['name'],
        'team' => null,
        'fest' => false,
        'hinweis' => null,
    ];
    if (!istGewertet($spiel)) {
        return $ergebnis;
    }
    if ((int) $spiel['ToreA'] === (int) $spiel['ToreB']) {
        $ergebnis['hinweis'] = $quelle['name'] . ' endete unentschieden, bitte von Hand eintragen';
        return $ergebnis;
    }
    $siegerA = $spiel['ToreA'] > $spiel['ToreB'];
    $ergebnis['team'] = teamOderNull($siegerA === ($quelle['art'] === 'sieger') ? $spiel['MA'] : $spiel['MB']);
    $ergebnis['fest'] = $ergebnis['team'] !== null;

    return $ergebnis;
}

/**
 * Bei gleichen Punkten, gleicher Differenz und gleichen Toren sortiert die Tabelle nur nach Namen.
 */
function gleichstand(array $teams, int $index): ?string
{
    if (!isset($teams[$index])) {
        return null;
    }
    $wert = fn (array $team): array => [$team['punkte'], $team['differenz'], $team['tore']];
    $gleich = [];
    foreach ($teams as $i => $team) {
        if ($i !== $index && $wert($team) === $wert($teams[$index])) {
            $gleich[] = $team['name'];
        }
    }

    return $gleich === [] ? null : 'Gleichstand mit ' . implode(', ', $gleich) . ', bitte prüfen';
}

function ladeTurnierspiele(PDO $db, int $turnierId): array
{
    $stmt = $db->prepare(
        'SELECT s.Spielid, s.Phase, s.ToreA, s.ToreB, s.Status, s.MA, s.MB,
                a.Mid AS AMid, a.Name AS AName, a.Abkuerzung AS AAbk, a.Bild AS ABild,
                b.Mid AS BMid, b.Name AS BName, b.Abkuerzung AS BAbk, b.Bild AS BBild
         FROM spiel s
         LEFT JOIN mannschaft a ON a.Mid = s.MA
         LEFT JOIN mannschaft b ON b.Mid = s.MB
         WHERE s.Tunier = :tid
         ORDER BY s.Uhrzeit, s.Spielid'
    );
    $stmt->execute(['tid' => $turnierId]);

    return $stmt->fetchAll();
}

function getKoPhase(PDO $db, int $turnierId): array
{
    return berechneKoPhase(ladeTurnierspiele($db, $turnierId));
}

/**
 * Setzt bei noch offenen KO-Plätzen statt "-" ein, woher das Team kommt, z. B. "1. Gruppe A".
 *
 * @param array $spiele aus getSpiele()
 * @param array $koPhase aus getKoPhase()
 */
function ergaenzeHerkunft(array $spiele, array $koPhase): array
{
    $koJeSpiel = array_column($koPhase, null, 'spielid');
    foreach ($spiele as &$spiel) {
        $ko = $koJeSpiel[$spiel['sid']] ?? null;
        foreach (['mA' => 'a', 'mB' => 'b'] as $mannschaft => $seite) {
            if ($ko === null || $ko[$seite]['quelle'] === VON_HAND || (int) $spiel[$mannschaft]['mid'] !== 0) {
                continue;
            }
            $spiel[$mannschaft]['name'] = $ko[$seite]['quelle'];
            $spiel[$mannschaft]['abkuerzung'] = str_replace(['Halbfinale', 'Viertelfinale'], ['HF', 'VF'], $ko[$seite]['quelle']);
        }
    }

    return $spiele;
}

/**
 * Trägt feststehende Teams in KO-Spiele ein, die noch nicht begonnen haben.
 *
 * @param bool $ueberschreiben false lässt von Hand eingetragene Teams stehen
 * @return int Anzahl der geänderten Plätze
 */
function trageKoPhaseEin(PDO $db, int $turnierId, bool $ueberschreiben): int
{
    $spiele = ladeTurnierspiele($db, $turnierId);
    $status = array_column($spiele, 'Status', 'Spielid');

    $geaendert = 0;
    foreach (berechneKoPhase($spiele) as $koSpiel) {
        if ((int) $status[$koSpiel['spielid']] !== STATUS_GEPLANT) {
            continue;
        }
        foreach (['A' => $koSpiel['a'], 'B' => $koSpiel['b']] as $seite => $platz) {
            $frei = $platz['eingetragen'] === null || $ueberschreiben;
            if ($platz['fest'] && $frei && $platz['eingetragen'] !== $platz['team']) {
                setzeMannschaft($db, $koSpiel['spielid'], $seite, $platz['team']);
                $geaendert++;
            }
        }
    }

    return $geaendert;
}
