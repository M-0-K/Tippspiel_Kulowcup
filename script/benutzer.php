<?php

function findeBenutzer(PDO $db, string $username): ?array
{
    $stmt = $db->prepare('SELECT Userid, Username, Password, Enabled FROM user WHERE Username = :username');
    $stmt->execute(['username' => $username]);

    return $stmt->fetch() ?: null;
}

function legeBenutzerAn(PDO $db, string $username, string $passwort): void
{
    $stmt = $db->prepare('INSERT INTO user (Username, Password) VALUES (:username, :passwort)');
    $stmt->execute(['username' => $username, 'passwort' => password_hash($passwort, PASSWORD_DEFAULT)]);
}

function getGesperrteBenutzer(PDO $db): array
{
    return $db->query(
        'SELECT Userid AS userid, Username AS username, Enabled AS enabled FROM user WHERE Enabled = 0'
    )->fetchAll();
}

function schalteBenutzerFrei(PDO $db, int $userId): void
{
    $stmt = $db->prepare('UPDATE user SET Enabled = 1 WHERE Userid = :uid');
    $stmt->execute(['uid' => $userId]);
}
