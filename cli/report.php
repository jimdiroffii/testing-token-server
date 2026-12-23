<?php
// Groups requests by token, with the time since each link was created.
// Usage: php report.php [label] [--dns]
//   label   only show labels that start with this
//   --dns   look up the hostname for each IP address
declare(strict_types=1);

require __DIR__ . '/../lib/db.php';

// Visitors control some values, so strip anything that could affect the terminal.
function clean(?string $value): string
{
    return preg_replace('/[^\x20-\x7E]/', '?', $value ?? '');
}

function duration(float $seconds): string
{
    if ($seconds < 60) {
        return sprintf('%.1fs', $seconds);
    }
    $s = (int) $seconds;
    return $s < 3600
        ? sprintf('%dm %02ds', intdiv($s, 60), $s % 60)
        : sprintf('%dh %02dm', intdiv($s, 3600), intdiv($s % 3600, 60));
}

function hostname(string $ip): string
{
    static $cache = [];
    if (!filter_var($ip, FILTER_VALIDATE_IP)) {
        return '';
    }
    $cache[$ip] ??= gethostbyaddr($ip);
    return $cache[$ip] === $ip ? '  (no hostname)' : '  (' . clean($cache[$ip]) . ')';
}

$args   = array_slice($argv, 1);
$dns    = in_array('--dns', $args, true);
$labels = array_values(array_filter($args, fn ($arg) => !str_starts_with($arg, '--')));
$prefix = $labels[0] ?? '';

$tokens = db()->prepare(
    'SELECT * FROM tokens WHERE substr(label, 1, length(?)) = ? ORDER BY id'
);
$tokens->execute([$prefix, $prefix]);

$hits = db()->prepare(
    'SELECT h.*, (julianday(h.at) - julianday(t.created_at)) * 86400 AS seconds
     FROM hits h JOIN tokens t ON t.token = h.token
     WHERE t.id = ? ORDER BY h.id'
);

$summary = [];
foreach ($tokens->fetchAll() as $token) {
    $hits->execute([$token['id']]);
    $rows = $hits->fetchAll();

    $label = $token['label'];
    $summary[$label] ??= ['links' => 0, 'requested' => 0, 'used' => 0];
    $summary[$label]['links']++;
    $summary[$label]['requested'] += $rows ? 1 : 0;
    $summary[$label]['used']      += $token['used_at'] !== null ? 1 : 0;

    echo "T{$token['id']}  $label  created {$token['created_at']}\n";
    if (!$rows) {
        echo "    no requests\n";
    }
    foreach ($rows as $hit) {
        $ip   = $hit['forwarded_for'] ?? $hit['ip'];
        $used = $token['used_by_hit'] === $hit['id'] ? '  <-- USED THE TOKEN' : '';
        printf("    +%-8s %-5s %s%s%s\n", duration((float) $hit['seconds']),
            clean($hit['method']), clean($ip), $dns ? hostname($ip) : '', $used);
        echo '              ' . (clean($hit['user_agent']) ?: '(no user agent)') . "\n";
    }
    echo "\n";
}

if (!$summary) {
    echo "No tokens found.\n";
    exit;
}

printf("%-30s %6s %10s %6s\n", 'SUMMARY', 'Links', 'Requested', 'Used');
foreach ($summary as $label => $row) {
    printf("%-30s %6d %10d %6d\n", $label, $row['links'], $row['requested'], $row['used']);
}