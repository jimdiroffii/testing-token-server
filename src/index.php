<?php
declare(strict_types=1);

require '/app/lib/db.php';
require '/app/lib/hits.php';

header('Cache-Control: no-store');

function e(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

// try {
//     $count = db()->query('SELECT COUNT(*) FROM checks')->fetchColumn();
//     $database = "OK, check rows: $count";
// } catch (PDOException $ex) {
//     error_log('Database error: ' . $ex->getMessage());
//     $database = 'ERROR (see docker logs)';
// }

try {
	log_hit('index');
	$count = db()->query('SELECT COUNT(*) FROM HITS')->fetchColumn();
	$database = "OK, Requests logged: $count";
} catch (PDOException $ex) {
	error_log('Database error: ' . $ex->getMessage());
	$database = 'ERROR (see Docker logs)';
}

$details = [
    'Time (UTC)'      => gmdate('Y-m-d H:i:s'),
    'Method'          => $_SERVER['REQUEST_METHOD'] ?? '',
    'REMOTE_ADDR'     => $_SERVER['REMOTE_ADDR'] ?? '',
    'X-Forwarded-For' => $_SERVER['HTTP_X_FORWARDED_FOR'] ?? '(not set)',
    'User agent'      => $_SERVER['HTTP_USER_AGENT'] ?? '(not set)',
    'PHP version'     => PHP_VERSION,
    'Database'        => $database,
];
?>
<!doctype html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="robots" content="noindex">
  <title>Testing Token Server</title>
  <link rel="stylesheet" href="/css/style.css">
</head>

<body>
  <main class="content">
    <h1>Testing Token Server</h1>
    <dl>
<?php foreach ($details as $name => $value): ?>
      <dt><?= e($name) ?></dt>
      <dd><?= e($value) ?></dd>
<?php endforeach; ?>
    </dl>
  </main>
</body>

</html>