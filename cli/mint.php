<?php
// Creates tokens and prints their links.
// Usage: php mint.php <label> [count]
declare(strict_types=1);

require __DIR__ . '/../lib/db.php';

$label = $argv[1] ?? '';
$count = (int) ($argv[2] ?? 1);
$base  = rtrim((string) getenv('BASE_URL'), '/');

if (!preg_match('/^[a-z0-9-]+$/i', $label) || $count < 1 || $count > 100) {
    fwrite(STDERR, "Usage: php mint.php <label> [count]\n");
    fwrite(STDERR, "Labels can use letters, numbers and hyphens. Count is 1 to 100.\n");
    exit(1);
}
if ($base === '') {
    fwrite(STDERR, "BASE_URL is not set, so the links would be wrong.\n");
    exit(1);
}

$insert = db()->prepare(
    'INSERT INTO tokens (token, label, created_at) VALUES (?, ?, ' . NOW_SQL . ')'
);
for ($i = 0; $i < $count; $i++) {
    $token = bin2hex(random_bytes(32));
    $insert->execute([$token, $label]);
    echo 'T' . db()->lastInsertId() . "  $label\n    $base/login.php?token=$token\n";
}