<?php

require_once __DIR__ . '/spiele.php';

// So viele gedachte ausgeglichene Spiele zählen bei jedem Team mit. Ohne sie hätte ein Team
// nach einem einzigen Sieg 100 %. Rückwirkend über alle erfassten Spiele war 5 am treffsichersten.
const PROGNOSE_GLAETTUNG = 5;

/**
 * Siegwahrscheinlichkeit aus den bisherigen Bilanzen, Summe ist 1.
 * Eine Bilanz ist ['spiele' => int, 'siege' => float], ein Unentschieden zählt als halber Sieg.
 *
 * @return array{a: float, remis: float, b: float}
 */
function siegchance(array $bilanzA, array $bilanzB, int $spieleGesamt, int $remisGesamt): array
{
    $staerke = fn (array $bilanz): float =>
        ($bilanz['siege'] + PROGNOSE_GLAETTUNG / 2) / ($bilanz['spiele'] + PROGNOSE_GLAETTUNG);
    $a = $staerke($bilanzA);
    $b = $staerke($bilanzB);

    // Startwert 10 % Unentschieden, solange es kaum Spiele gibt
    $remis = ($remisGesamt + 1) / ($spieleGesamt + 10);
    $anteilA = $a * (1 - $b) / ($a * (1 - $b) + $b * (1 - $a));

    return ['a' => (1 - $remis) * $anteilA, 'remis' => $remis, 'b' => (1 - $remis) * (1 - $anteilA)];
}

/**
 * Siegchancen aller Spiele eines Turniers. In jede Prognose fließen nur Spiele ein, die davor
 * lagen, damit sie sich nach dem Abpfiff nicht am eigenen Ergebnis bedient.
 *
 * @param array $spiele alle Spiele in zeitlicher Reihenfolge
 * @return array Spielid => Chance, ohne Spiele, deren Teams noch nicht feststehen
 */
function berechneSiegchancen(array $spiele, int $turnierId): array
{
    $leer = ['spiele' => 0, 'siege' => 0.0];
    $bilanzen = [];
    $spieleGesamt = 0;
    $remisGesamt = 0;
    $chancen = [];

    foreach ($spiele as $spiel) {
        $a = $spiel['MA'];
        $b = $spiel['MB'];
        // Team 0 ist der Platzhalter "-"
        if (!$a || !$b) {
            continue;
        }
        $bilanzen[$a] ??= $leer;
        $bilanzen[$b] ??= $leer;

        if ((int) $spiel['Tunier'] === $turnierId) {
            $chancen[$spiel['Spielid']] = siegchance($bilanzen[$a], $bilanzen[$b], $spieleGesamt, $remisGesamt)
                + ['spieleA' => $bilanzen[$a]['spiele'], 'spieleB' => $bilanzen[$b]['spiele']];
        }

        if ((int) $spiel['Status'] !== STATUS_BEENDET || $spiel['ToreA'] === null || $spiel['ToreB'] === null) {
            continue;
        }
        $siegA = (($spiel['ToreA'] <=> $spiel['ToreB']) + 1) / 2;
        $bilanzen[$a]['spiele']++;
        $bilanzen[$a]['siege'] += $siegA;
        $bilanzen[$b]['spiele']++;
        $bilanzen[$b]['siege'] += 1 - $siegA;
        $spieleGesamt++;
        $remisGesamt += $siegA === 0.5 ? 1 : 0;
    }

    return $chancen;
}

/**
 * Wie oft auf Sieg A, Unentschieden und Sieg B getippt wurde: Spielid => Anzahlen.
 */
function getTippverteilung(PDO $db, int $turnierId): array
{
    $stmt = $db->prepare(
        'SELECT t.Spielid, SUM(t.ToreA > t.ToreB) AS a, SUM(t.ToreA = t.ToreB) AS remis, SUM(t.ToreA < t.ToreB) AS b
         FROM tipp t
         JOIN spiel s ON s.Spielid = t.Spielid
         WHERE s.Tunier = :tid
         GROUP BY t.Spielid'
    );
    $stmt->execute(['tid' => $turnierId]);

    $verteilung = [];
    foreach ($stmt as $row) {
        $verteilung[$row['Spielid']] = ['a' => (int) $row['a'], 'remis' => (int) $row['remis'], 'b' => (int) $row['b']];
    }

    return $verteilung;
}

/**
 * Tippverteilung und Siegchance je Spiel. chance ist null, solange die Teams nicht feststehen.
 */
function getPrognosen(PDO $db, int $turnierId): array
{
    // Das Winterturnier liegt im Januar und damit vor dem Sommerturnier desselben Jahres
    $spiele = $db->query(
        "SELECT s.Spielid, s.Tunier, s.MA, s.MB, s.ToreA, s.ToreB, s.Status
         FROM spiel s
         JOIN tunier t ON t.Tid = s.Tunier
         ORDER BY t.Jahr, t.Saison = 'Sommer', s.Uhrzeit IS NULL, s.Uhrzeit, s.Spielid"
    )->fetchAll();
    $chancen = berechneSiegchancen($spiele, $turnierId);
    $verteilung = getTippverteilung($db, $turnierId);

    $prognosen = [];
    foreach ($spiele as $spiel) {
        if ((int) $spiel['Tunier'] === $turnierId) {
            $prognosen[] = [
                'spielid' => $spiel['Spielid'],
                'tipps' => $verteilung[$spiel['Spielid']] ?? ['a' => 0, 'remis' => 0, 'b' => 0],
                'chance' => $chancen[$spiel['Spielid']] ?? null,
            ];
        }
    }

    return $prognosen;
}
