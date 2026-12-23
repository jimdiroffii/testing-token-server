<?php
declare(strict_types=1);

require '/app/lib/hits.php';

header('Cache-Control: no-store');

// ?token[]=x arrives as an array, so only accept a string.
$token = is_string($_GET['token'] ?? null) ? $_GET['token'] : null;

// Log first, so invalid and repeat requests are recorded too.
log_hit('login', $token);

$select = db()->prepare('SELECT id FROM tokens WHERE token = ?');
$select->execute([$token]);
$valid = $select->fetchColumn() !== false;

http_response_code($valid ? 200 : 403);
$message = $valid ? 'This link is valid' : 'This link is not valid';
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