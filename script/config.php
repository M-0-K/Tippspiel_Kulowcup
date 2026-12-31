<?php

/**
 * Liest eine Einstellung aus der Umgebung (Docker) oder aus Apache SetEnv (XAMPP).
 */
function config(string $name, string $default = ''): string
{
    $value = $_SERVER[$name] ?? $_ENV[$name] ?? getenv($name);

    return is_string($value) && $value !== '' ? $value : $default;
}

function aktuellesTurnier(): int
{
    return (int) config('CURRENT_TURNIER', '50');
}

/**
 * Turnier aus der URL (?tunierid=...), sonst das aktuelle.
 */
function gewaehltesTurnier(): int
{
    $id = $_GET['tunierid'] ?? '';

    return is_string($id) && ctype_digit($id) && (int) $id > 0 ? (int) $id : aktuellesTurnier();
}
