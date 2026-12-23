<?php
declare(strict_types=1);

require '/app/lib/hits.php';

header('Cache-Control: no-store');

// ?token[]=x arrives as an array, so only accept a string.
$token = is_string($_GET['token'] ?? null) ? $_GET['token'] : null;

// Log first, so invalid and repeat requests are recorded too.
$hitId = log_hit('login', $token);

// One UPDATE checks and uses the token in a single step, so if several
// requests arrive at the same moment, only one of them can succeed.
$use = db()->prepare(
    'UPDATE tokens SET used_at = ' . NOW_SQL . ', used_by_hit = ?
     WHERE token = ? AND used_at IS NULL'
);
$use->execute([$hitId, $token]);

if ($use->rowCount() === 1) {
    $status  = 200;
    $message = 'Logged in';
} else {
    $select = db()->prepare('SELECT 1 FROM tokens WHERE token = ?');
    $select->execute([$token]);
    $exists = $select->fetchColumn() !== false;

    $status  = $exists ? 410 : 403;
    $message = $exists ? 'This link has already been used' : 'This link is not valid';
}

http_response_code($status);
?>
<!doctype html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="robots" content="noindex">
  <title>Testing Token Server - Login</title>
  <link rel="stylesheet" href="/css/style.css">
</head>

<body>
  <main class="content">
    <h1><?= $message ?></h1>
  </main>
</body>

</html>