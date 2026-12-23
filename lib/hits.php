<?php
declare(strict_types=1);

require_once __DIR__ . '/db.php';

// Records the current request and returns its id. Call it before doing anything else on a page.
function log_hit(string $page, ?string $token = null): int
{
    $insert = db()->prepare(
        'INSERT INTO hits
            (at, page, token, method, uri, ip, forwarded_for, user_agent, headers)
         VALUES (' . NOW_SQL . ', ?, ?, ?, ?, ?, ?, ?, ?)'
    );
    $insert->execute([
        $page,
        $token,
        $_SERVER['REQUEST_METHOD'],
        $_SERVER['REQUEST_URI'],
        $_SERVER['REMOTE_ADDR'],
        $_SERVER['HTTP_X_FORWARDED_FOR'] ?? null,
        $_SERVER['HTTP_USER_AGENT'] ?? null,
        json_encode(getallheaders(), JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE),
    ]);

    return (int) db()->lastInsertId();
}