<?php
/**
 * Tests ohne Abhängigkeiten. Aufruf: php tests/run.php
 */

if (PHP_SAPI !== 'cli') {
    exit;
}

require_once __DIR__ . '/../script/tipps.php';
require_once __DIR__ . '/../script/tabellen.php';
require_once __DIR__ . '/../script/prognose.php';

$fehler = 0;

function pruefe(string $name, mixed $erwartet, mixed $ist): void
{
    global $fehler;
    if ($erwartet === $ist) {
        echo "ok      $name\n";
        return;
    }
    $fehler++;
    echo "FEHLER  $name: erwartet " . json_encode($erwartet) . ', ist ' . json_encode($ist) . "\n";
}

pruefe('Ergebnis richtig gibt 3 Punkte', 3, punkteFuerTipp(2, 1, 2, 1));
pruefe('Tordifferenz richtig gibt 2 Punkte', 2, punkteFuerTipp(3, 2, 2, 1));
pruefe('Unentschieden mit anderem Ergebnis gibt 2 Punkte', 2, punkteFuerTipp(0, 0, 1, 1));
pruefe('Tendenz Heimsieg gibt 1 Punkt', 1, punkteFuerTipp(3, 0, 2, 1));
pruefe('Tendenz Auswärtssieg gibt 1 Punkt', 1, punkteFuerTipp(0, 3, 1, 2));
pruefe('Falsche Tendenz gibt 0 Punkte', 0, punkteFuerTipp(1, 0, 0, 1));
pruefe('Unentschieden getippt, Sieg gespielt gibt 0 Punkte', 0, punkteFuerTipp(1, 1, 2, 1));

pruefe(
    'Gültige Tipps werden zu Zahlen',
    [['spielid' => 5, 'toreA' => 0, 'toreB' => 12]],
    parseTipps('{"spiele":[{"spielid":"5","toreA":"0","toreB":"12"}]}')
);
pruefe('Kaputtes JSON wird abgelehnt', null, parseTipps('{'));
pruefe('Negative Tore werden abgelehnt', null, parseTipps('{"spiele":[{"spielid":1,"toreA":-1,"toreB":0}]}'));
pruefe('Mehr als 99 Tore werden abgelehnt', null, parseTipps('{"spiele":[{"spielid":1,"toreA":100,"toreB":0}]}'));
pruefe('Text statt Zahl wird abgelehnt', null, parseTipps('{"spiele":[{"spielid":"1 OR 1=1","toreA":1,"toreB":0}]}'));

$spiel = fn (int $a, int $b, int $toreA, int $toreB): array => [
    'Phase' => 'A', 'ToreA' => $toreA, 'ToreB' => $toreB,
    'AMid' => $a, 'AName' => "Team $a", 'AAbk' => "T$a", 'ABild' => 'non.png',
    'BMid' => $b, 'BName' => "Team $b", 'BAbk' => "T$b", 'BBild' => 'non.png',
];
$gruppen = baueGruppentabellen([$spiel(1, 2, 0, 0), $spiel(1, 3, 1, 0), $spiel(2, 3, 3, 0)]);
pruefe('Bei Punktgleichheit entscheidet die Tordifferenz', [2, 1, 3], array_column($gruppen[0]['teams'], 'teamId'));
pruefe('Punkte: Sieg 3, Unentschieden 1', [4, 4, 0], array_column($gruppen[0]['teams'], 'punkte'));
pruefe('Tordifferenz', [3, 1, -4], array_column($gruppen[0]['teams'], 'differenz'));

$neu = ['spiele' => 0, 'siege' => 0.0];
$stark = ['spiele' => 10, 'siege' => 9.0];
$chance = siegchance($neu, $neu, 0, 0);
pruefe('Zwei unbekannte Teams sind gleichauf', [45.0, 10.0, 45.0], array_map(fn (float $w): float => round($w * 100, 6), array_values($chance)));
$chance = siegchance($stark, $neu, 100, 10);
pruefe('Das bisher bessere Team ist Favorit', true, $chance['a'] > $chance['b']);
pruefe('Wahrscheinlichkeiten ergeben zusammen 1', 1.0, round(array_sum($chance), 9));
$gespiegelt = siegchance($neu, $stark, 100, 10);
pruefe('Seitenwechsel dreht die Chancen um', round($chance['a'], 9), round($gespiegelt['b'], 9));
$immerSieg = siegchance(['spiele' => 1, 'siege' => 1.0], $neu, 1, 0);
pruefe('Ein einziger Sieg macht noch keinen klaren Favoriten', true, $immerSieg['a'] < 0.6);

$partie = fn (int $id, int $turnier, ?int $a, ?int $b, ?int $toreA, ?int $toreB, int $status): array => [
    'Spielid' => $id, 'Tunier' => $turnier, 'MA' => $a, 'MB' => $b, 'ToreA' => $toreA, 'ToreB' => $toreB, 'Status' => $status,
];
$chancen = berechneSiegchancen([
    $partie(1, 1, 7, 8, 5, 0, STATUS_BEENDET),
    $partie(2, 2, 7, 8, 0, 9, STATUS_BEENDET),
    $partie(3, 2, 7, 8, 3, 0, STATUS_LAEUFT),
    $partie(4, 2, 7, 8, null, null, STATUS_GEPLANT),
    $partie(5, 2, null, 8, null, null, STATUS_GEPLANT),
], 2);
pruefe('Nur Spiele des Turniers mit festen Teams bekommen eine Chance', [2, 3, 4], array_keys($chancen));
pruefe('Das eigene Ergebnis fließt nicht ein', true, $chancen[2]['a'] > $chancen[2]['b']);
pruefe('Laufende Spiele zählen noch nicht', [2, 2], [$chancen[4]['spieleA'], $chancen[4]['spieleB']]);
pruefe('Nach je einem Sieg sind beide gleichauf', round($chancen[4]['a'], 9), round($chancen[4]['b'], 9));

echo $fehler === 0 ? "\nAlle Tests bestanden.\n" : "\n$fehler Tests fehlgeschlagen.\n";
exit($fehler === 0 ? 0 : 1);
