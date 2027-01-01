<?php

require_once __DIR__ . '/../../script/bootstrap.php';
require_once __DIR__ . '/../../script/db_connection.php';
require_once __DIR__ . '/../../script/turniere.php';

/**
 * Rahmen jeder Seite: Kopf, Menü, Inhalt, Fuß.
 *
 * @param string   $inhalt  Pfad der *_content.php
 * @param string[] $scripts JavaScript-Dateien relativ zur Seite, in Ladereihenfolge
 * @param array    $daten   Variablen für die Inhaltsdatei
 */
function zeigeSeite(string $titel, string $inhalt, array $scripts = [], array $daten = []): void
{
    $saison = getSaison(db(), aktuellesTurnier());

    include __DIR__ . '/header.php';
    include __DIR__ . '/menu.php';
    (static function (string $__inhalt, array $__daten): void {
        extract($__daten, EXTR_SKIP);
        include $__inhalt;
    })($inhalt, $daten);
    include __DIR__ . '/footer.php';
}

function e(?string $text): string
{
    return htmlspecialchars((string) $text, ENT_QUOTES);
}

/**
 * Hängt den Änderungszeitpunkt an, damit Browser nach einem Update keine alte Datei nutzen.
 */
function assetUrl(string $pfad): string
{
    if (preg_match('#^https?://#', $pfad)) {
        return $pfad;
    }
    $datei = dirname($_SERVER['SCRIPT_FILENAME']) . '/' . $pfad;

    return is_file($datei) ? $pfad . '?v=' . filemtime($datei) : $pfad;
}
