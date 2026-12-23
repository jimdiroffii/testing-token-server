<?php
// Lists the most recent requests, oldest first.
// Usage: php hits.php [count] [--headers]
declare(strict_types=1);

require __DIR__ . '/../lib/db.php';

// Visitors control these values, so strip anything that could affect the terminal.
function clean(?string $value): string
{
    return preg_replace('/[^\x20-\x7E]/', '?', $value ?? '');
}

$args        = array_slice($argv, 1);
$showHeaders = in_array('--headers', $args, true);
$numbers     = array_values(array_filter($args, 'ctype_digit'));
$limit       = (int) ($numbers[0] ?? 20);

$select = db()->prepare(
    'SELECT h.*, t.id AS token_id, t.label, t.used_by_hit
     FROM (SELECT * FROM hits ORDER BY id DESC LIMIT ?) h
     LEFT JOIN tokens t ON t.token = h.token
     ORDER BY h.id'
);
$select->bindValue(1, $limit, PDO::PARAM_INT);
$select->execute();

foreach ($select as $hit) {
    $client = $hit['forwarded_for'] ?? $hit['ip'];
    echo "#{$hit['id']}  {$hit['at']}  " . clean($client) . "\n";
    echo '    ' . clean($hit['method']) . ' ' . clean($hit['uri']) . "\n";
    if ($hit['token_id'] !== null) {
        $used = $hit['used_by_hit'] === $hit['id'] ? '  <-- USED THE TOKEN' : '';
        echo "    Token T{$hit['token_id']}: {$hit['label']}$used\n";
    }
    echo '    ' . (clean($hit['user_agent']) ?: '(no user agent)') . "\n";
    if ($showHeaders) {
        foreach (json_decode($hit['headers'], true) as $name => $value) {
            echo '      ' . clean((string) $name) . ': ' . clean($value) . "\n";
        }
    }
}