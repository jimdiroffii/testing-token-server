<?php
// Adds a row to the checks table, then lists every row.
// Usage: php check.php [note]
declare(strict_types=1);

require __DIR__ . '/../lib/db.php';

$insert = db()->prepare('INSERT INTO checks (at, note) VALUES (' . NOW_SQL . ', ?)');
$insert->execute([$argv[1] ?? 'check']);

foreach (db()->query('SELECT id, at, note FROM checks ORDER BY id') as $row) {
    echo "{$row['id']}  {$row['at']}  {$row['note']}\n";
}