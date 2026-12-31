<?php

require_once __DIR__ . '/spiele.php';

function getGruppentabellen(PDO $db, int $turnierId): array
{
    $stmt = $db->prepare(
        "SELECT s.Phase, s.ToreA, s.ToreB,
                a.Mid AS AMid, a.Name AS AName, a.Abkuerzung AS AAbk, a.Bild AS ABild,
                b.Mid AS BMid, b.Name AS BName, b.Abkuerzung AS BAbk, b.Bild AS BBild
         FROM spiel s
         JOIN mannschaft a ON a.Mid = s.MA
         JOIN mannschaft b ON b.Mid = s.MB
         WHERE s.Tunier = :tid AND s.Status = :status AND s.Phase IN ('A', 'B')
         ORDER BY s.Spielid"
    );
    $stmt->execute(['tid' => $turnierId, 'status' => STATUS_BEENDET]);

    return baueGruppentabellen($stmt->fetchAll());
}

function baueGruppentabellen(array $spiele): array
{
    $gruppen = [];
    foreach ($spiele as $spiel) {
        $phase = $spiel['Phase'];
        $toreA = (int) $spiel['ToreA'];
        $toreB = (int) $spiel['ToreB'];

        foreach ([['A', $toreA, $toreB], ['B', $toreB, $toreA]] as [$seite, $tore, $gegentore]) {
            $id = $spiel[$seite . 'Mid'];
            $gruppen[$phase][$id] ??= [
                'teamId' => (int) $id,
                'name' => $spiel[$seite . 'Name'],
                'abkuerzung' => $spiel[$seite . 'Abk'],
                'bild' => $spiel[$seite . 'Bild'],
                'spiele' => 0,
                'siege' => 0,
                'unentschieden' => 0,
                'niederlagen' => 0,
                'tore' => 0,
                'gegentore' => 0,
                'differenz' => 0,
                'punkte' => 0,
            ];
            verbucheErgebnis($gruppen[$phase][$id], $tore, $gegentore);
        }
    }

    $ergebnis = [];
    foreach ($gruppen as $phase => $teams) {
        usort($teams, fn (array $a, array $b): int =>
            [$b['punkte'], $b['differenz'], $b['tore']] <=> [$a['punkte'], $a['differenz'], $a['tore']]
            ?: strcasecmp($a['name'], $b['name']));
        $ergebnis[] = ['phase' => $phase, 'teams' => $teams];
    }

    return $ergebnis;
}

function verbucheErgebnis(array &$team, int $tore, int $gegentore): void
{
    $team['spiele']++;
    $team['tore'] += $tore;
    $team['gegentore'] += $gegentore;
    $team['differenz'] += $tore - $gegentore;

    if ($tore > $gegentore) {
        $team['siege']++;
        $team['punkte'] += 3;
    } elseif ($tore === $gegentore) {
        $team['unentschieden']++;
        $team['punkte']++;
    } else {
        $team['niederlagen']++;
    }
}

/**
 * Ewige Tabelle in zwei Modi:
 *  - 'gesamt':  komplette Titelhistorie, auch Teams ohne erfasste Spieldaten.
 *               Die Bilanz stammt nur aus erfassten Turnieren und ist daher unvollständig.
 *  - 'erfasst': nur Teams und Titel aus digital erfassten Turnieren, alle Werte passen zueinander.
 *
 * Ein Titel setzt ein Finale voraus, deshalb gilt immer Finalteilnahmen >= Titel.
 */
function getStatistiken(PDO $db, string $modus): array
{
    if ($modus === 'erfasst') {
        $titelFilter = 'AND t.Tid IN (SELECT Tunier FROM spiel WHERE Status = 2)';
        $zeilenFilter = 'g.TeamId IS NOT NULL';
        $sortierung = 'Punkte DESC, Differenz DESC, Tore DESC';
    } else {
        $titelFilter = '';
        $zeilenFilter = 'g.TeamId IS NOT NULL OR EXISTS (SELECT 1 FROM tunier t WHERE t.Gewinner = m.Mid)';
        $sortierung = 'Gesamttitel DESC, Punkte DESC, Differenz DESC, Tore DESC';
    }
    $titel = "(SELECT COUNT(*) FROM tunier t WHERE t.Gewinner = m.Mid $titelFilter)";
    $titelJeSaison = fn (string $saison): string =>
        "(SELECT COUNT(*) FROM tunier t WHERE t.Gewinner = m.Mid AND t.Saison = '$saison' $titelFilter)";

    return $db->query(
        "SELECT
            m.Mid, m.Name, m.Bild,
            COALESCE(g.Spiele, 0) AS Spiele,
            COALESCE(g.Siege, 0) AS Siege,
            COALESCE(g.Unentschieden, 0) AS Unentschieden,
            COALESCE(g.Niederlagen, 0) AS Niederlagen,
            COALESCE(g.Tore, 0) AS Tore,
            COALESCE(g.Gegentore, 0) AS Gegentore,
            COALESCE(g.Tore, 0) - COALESCE(g.Gegentore, 0) AS Differenz,
            COALESCE(g.Punkte, 0) AS Punkte,
            COALESCE(g.WeisseWesten, 0) AS WeisseWesten,
            COALESCE(g.Teilnahmen, 0) AS Teilnahmen,
            {$titelJeSaison('Sommer')} AS Sommertitel,
            {$titelJeSaison('Winter')} AS Wintertitel,
            $titel AS Gesamttitel,
            GREATEST(COALESCE(g.Finalteilnahmen, 0), $titel) AS Finalteilnahmen
        FROM mannschaft m
        LEFT JOIN (
            SELECT s.TeamId,
                COUNT(s.Spielid) AS Spiele,
                SUM(CASE WHEN s.Tore > s.Gegentore THEN 1 ELSE 0 END) AS Siege,
                SUM(CASE WHEN s.Tore = s.Gegentore THEN 1 ELSE 0 END) AS Unentschieden,
                SUM(CASE WHEN s.Tore < s.Gegentore THEN 1 ELSE 0 END) AS Niederlagen,
                SUM(s.Tore) AS Tore, SUM(s.Gegentore) AS Gegentore,
                SUM(CASE WHEN s.Tore > s.Gegentore THEN 3 WHEN s.Tore = s.Gegentore THEN 1 ELSE 0 END) AS Punkte,
                SUM(CASE WHEN s.Gegentore = 0 THEN 1 ELSE 0 END) AS WeisseWesten,
                COUNT(DISTINCT s.Tunier) AS Teilnahmen,
                SUM(CASE WHEN s.Phase = 'TF' THEN 1 ELSE 0 END) AS Finalteilnahmen
            FROM (
                SELECT MA AS TeamId, ToreA AS Tore, ToreB AS Gegentore, Spielid, Tunier, Phase FROM spiel WHERE Status = 2
                UNION ALL
                SELECT MB AS TeamId, ToreB AS Tore, ToreA AS Gegentore, Spielid, Tunier, Phase FROM spiel WHERE Status = 2
            ) AS s
            GROUP BY s.TeamId
        ) AS g ON g.TeamId = m.Mid
        WHERE $zeilenFilter
        ORDER BY $sortierung"
    )->fetchAll();
}
