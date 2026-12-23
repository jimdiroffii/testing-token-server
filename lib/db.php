<?php
declare(strict_types=1);

// Current UTC time with milliseconds, as an SQL expression.
const NOW_SQL = "strftime('%Y-%m-%dT%H:%M:%fZ', 'now')";

function db(): PDO
{
    static $db = null;
    if ($db !== null) {
        return $db;
    }

    // If root creates the database file, Apache (www-data) can't write to it.
    if (PHP_SAPI === 'cli' && posix_getuid() === 0) {
        fwrite(STDERR, "Run this as www-data: docker exec -u www-data ...\n");
        exit(1);
    }

    $db = new PDO('sqlite:/data/links.db', null, null, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);

    $db->exec('CREATE TABLE IF NOT EXISTS hits (
        id            INTEGER PRIMARY KEY,
        at            TEXT NOT NULL,
        page          TEXT NOT NULL,
        token         TEXT,
        method        TEXT NOT NULL,
        uri           TEXT NOT NULL,
        ip            TEXT NOT NULL,
        forwarded_for TEXT,
        user_agent    TEXT,
        headers       TEXT NOT NULL
    )');

		$db->exec('CREATE TABLE IF NOT EXISTS tokens (
        id         INTEGER PRIMARY KEY,
        token      TEXT NOT NULL UNIQUE,
        label      TEXT NOT NULL,
        created_at TEXT NOT NULL,
        used_at    TEXT
    )');

    // Added in Stage 5: which request used the token up.
    $columns = $db->query('PRAGMA table_info(tokens)')->fetchAll(PDO::FETCH_COLUMN, 1);
    if (!in_array('used_by_hit', $columns, true)) {
        $db->exec('ALTER TABLE tokens ADD COLUMN used_by_hit INTEGER');
    }

    return $db;
}