<?php

require_once __DIR__ . '/config.php';

/**
 * Datenbankverbindung, wird pro Aufruf nur einmal aufgebaut.
 */
function db(): PDO
{
    static $db = null;

    if ($db === null) {
        $dsn = sprintf(
            'mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
            config('DB_HOST', 'localhost'),
            config('DB_PORT', '3306'),
            config('DB_NAME', 'tippspiel')
        );

        try {
            $db = new PDO($dsn, config('DB_USER', 'webserver'), config('DB_PASSWORD', 'changeme'), [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                // rowCount() zählt passende Zeilen, auch wenn der neue Wert dem alten gleicht
                PDO::MYSQL_ATTR_FOUND_ROWS => true,
            ]);
        } catch (PDOException $e) {
            error_log('DB ERROR: ' . $e->getMessage());
            http_response_code(500);
            exit('Server error');
        }
    }

    return $db;
}
