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
require_once __DIR__ . '/../script/kophase.php';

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

$koSpiel = fn (int $id, string $phase, ?int $a = null, ?int $b = null, ?int $toreA = null, ?int $toreB = null): array => [
    'Spielid' => $id, 'Phase' => $phase, 'ToreA' => $toreA, 'ToreB' => $toreB, 'MA' => $a, 'MB' => $b,
    'Status' => $toreA === null ? STATUS_GEPLANT : STATUS_BEENDET,
    'AMid' => $a, 'AName' => "Team $a", 'AAbk' => "T$a", 'ABild' => 'non.png',
    'BMid' => $b, 'BName' => "Team $b", 'BAbk' => "T$b", 'BBild' => 'non.png',
];
// Jeder gegen jeden, das Team mit der kleineren Nummer gewinnt 1:0
$gruppe = function (string $phase, array $teams) use ($koSpiel): array {
    $spiele = [];
    foreach ($teams as $i => $a) {
        foreach (array_slice($teams, $i + 1) as $b) {
            $spiele[] = $koSpiel($a * 100 + $b, $phase, $a, $b, 1, 0);
        }
    }
    return $spiele;
};
$paarungen = fn (array $koPhase): array => array_column(
    array_map(fn (array $s): array => [$s['name'], [$s['a']['team'], $s['b']['team']]], $koPhase), 1, 0
);
$koPlan = [$koSpiel(1, 'HF'), $koSpiel(2, 'HF'), $koSpiel(3, 'U3'), $koSpiel(4, 'TF')];

$ko = berechneKoPhase([...$gruppe('A', [1, 2, 3, 4, 5, 6]), ...$koPlan]);
pruefe('Eine Gruppe: Halbfinale 1-4 und 2-3', [
    'Halbfinale 1' => [1, 4], 'Halbfinale 2' => [2, 3], 'Spiel um Platz 3' => [null, null], 'Finale' => [null, null],
], $paarungen($ko));
pruefe('Nach der Gruppenphase stehen die Teams fest', true, $ko[0]['a']['fest']);

$zwei = [...$gruppe('A', [1, 2, 3, 4]), ...$gruppe('B', [5, 6, 7, 8])];
$ko = berechneKoPhase([...$zwei, ...$koPlan, $koSpiel(5, 'U5'), $koSpiel(6, 'U7')]);
pruefe('Zwei Gruppen: über Kreuz und Platzierungsspiele', [
    'Halbfinale 1' => [1, 6], 'Halbfinale 2' => [5, 2], 'Spiel um Platz 7' => [4, 8],
    'Spiel um Platz 5' => [3, 7], 'Spiel um Platz 3' => [null, null], 'Finale' => [null, null],
], $paarungen($ko));

$ko = berechneKoPhase([...$zwei, $koSpiel(1, 'HF', 1, 6, 0, 2), $koSpiel(2, 'HF', 5, 3, 4, 1), $koSpiel(3, 'U3'), $koSpiel(4, 'TF')]);
pruefe('Finale und Platz 3 folgen den eingetragenen Halbfinals', [[1, 3], [6, 5]], array_values(array_slice($paarungen($ko), 2)));

$ko = berechneKoPhase([...$zwei, $koSpiel(1, 'HF', 1, 6, 2, 2), $koSpiel(2, 'HF', 5, 2, 4, 1), $koSpiel(3, 'U3'), $koSpiel(4, 'TF')]);
pruefe('Unentschieden im Halbfinale wird nicht geraten', [null, 5], $paarungen($ko)['Finale']);
pruefe('... sondern gemeldet', true, str_contains((string) $ko[3]['a']['hinweis'], 'unentschieden'));

$ko = berechneKoPhase([$koSpiel(10, 'A', 1, 2, 1, 0), $koSpiel(11, 'A', 1, 3), ...$koPlan]);
pruefe('Vor Ende der Gruppenphase ist es nur ein Zwischenstand', [1, false], [$ko[0]['a']['team'], $ko[0]['a']['fest']]);

$ko = berechneKoPhase([$koSpiel(10, 'A', 1, 2, 1, 1), $koSpiel(11, 'A', 3, 4, 0, 0), ...$koPlan]);
pruefe('Gleichstand wird gemeldet', 'Gleichstand mit Team 2, bitte prüfen', $ko[0]['a']['hinweis']);

$ko = berechneKoPhase([...$zwei, $koSpiel(20, 'VF'), $koSpiel(21, 'VF', 3, 6, 0, 1), ...$koPlan]);
pruefe('Mit Viertelfinale warten die Gruppensieger im Halbfinale', [[2, 7], [3, 6], [1, 6], [null, 5]], array_values(array_slice($paarungen($ko), 0, 4)));

$ko = berechneKoPhase([...$zwei, ...$gruppe('C', [9, 10]), ...$koPlan]);
pruefe('Unbekanntes Format: nichts raten', [null, null], $paarungen($ko)['Halbfinale 1']);

$offen = ['mid' => 0, 'name' => '-', 'abkuerzung' => '-'];
$fest = ['mid' => 5, 'name' => 'Team 5', 'abkuerzung' => 'T5'];
$herkunft = fn (array $koPhase): array => array_map(
    fn (array $s): array => [$s['mA']['name'], $s['mB']['name']],
    ergaenzeHerkunft([['sid' => 1, 'mA' => $offen, 'mB' => $fest], ['sid' => 3, 'mA' => $offen, 'mB' => $offen]], $koPhase)
);
pruefe('Unbekanntes Format: offene Plätze bleiben leer', [['-', 'Team 5'], ['Verlierer Halbfinale 1', 'Verlierer Halbfinale 2']], $herkunft($ko));
$ko = berechneKoPhase([...$gruppe('A', [1, 2, 3, 4]), ...$koPlan]);
pruefe('Offene KO-Plätze zeigen ihre Herkunft', ['1. Gruppe A', 'Team 5'], $herkunft($ko)[0]);

$db = new PDO('sqlite::memory:', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_NUM]);
$db->exec('CREATE TABLE spiel (Spielid INTEGER, MA INTEGER, MB INTEGER, ToreA INTEGER, ToreB INTEGER, Status INTEGER)');
$db->exec('INSERT INTO spiel VALUES (1, 5, 6, NULL, NULL, 0)');
$stand = fn (): array => array_map('intval', $db->query('SELECT MA, ToreA, ToreB, Status FROM spiel')->fetch());
pruefe('Geplantes Spiel: weder Tore noch Beenden', [false, false], [setzeTore($db, 1, 'A', 3), spielBeenden($db, 1)]);
pruefe('Geplantes Spiel: Team ändern und starten', [true, true], [setzeMannschaft($db, 1, 'A', 7), spielStarten($db, 1)]);
pruefe('Laufendes Spiel: Tor zählt', true, setzeTore($db, 1, 'A', 2));
pruefe('Laufendes Spiel: kein Neustart, kein Teamwechsel', [false, false], [spielStarten($db, 1), setzeMannschaft($db, 1, 'A', 5)]);
pruefe('Laufendes Spiel lässt sich beenden', true, spielBeenden($db, 1));
pruefe('Beendetes Spiel ist gesperrt', [false, false, false, false], [
    spielStarten($db, 1), spielBeenden($db, 1), setzeTore($db, 1, 'A', 9), setzeMannschaft($db, 1, 'A', 5),
]);
pruefe('Das Ergebnis bleibt erhalten', [7, 2, 0, STATUS_BEENDET], $stand());

echo $fehler === 0 ? "\nAlle Tests bestanden.\n" : "\n$fehler Tests fehlgeschlagen.\n";
exit($fehler === 0 ? 0 : 1);
