<?php

/**
 * Jahreszeit des Turniers für das Design: 'sommer' oder 'winter'.
 */
function getSaison(PDO $db, int $turnierId): string
{
    $stmt = $db->prepare('SELECT Saison FROM tunier WHERE Tid = :tid');
    $stmt->execute(['tid' => $turnierId]);

    return strtolower((string) $stmt->fetchColumn()) === 'winter' ? 'winter' : 'sommer';
}

function getTuniere(PDO $db): array
{
    $rows = $db->query(
        'SELECT t.Tid, t.Jahr, t.Saison, m.Name, m.Bild,
                EXISTS (SELECT 1 FROM spiel s WHERE s.Tunier = t.Tid) AS used
         FROM tunier t
         LEFT JOIN mannschaft m ON m.Mid = t.Gewinner
         ORDER BY t.Jahr DESC, t.Saison'
    );

    $tuniere = [];
    foreach ($rows as $row) {
        $tuniere[] = [
            'tunierid' => $row['Tid'],
            'jahr' => $row['Jahr'],
            'saison' => $row['Saison'],
            'gewinner' => $row['Name'] ?? '-',
            'used' => $row['used'],
            'logo' => $row['Bild'] ?? 'non.png',
        ];
    }

    return $tuniere;
}
