<?php

declare(strict_types=1);

$configPath = __DIR__ . '/config.php';
$config = file_exists($configPath) ? require $configPath : require __DIR__ . '/config.example.php';
$notice = null;
$error = null;

function e(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

try {
    $pdo = new PDO($config['dsn'], $config['username'], $config['password'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
} catch (Throwable $exception) {
    $pdo = null;
    $error = 'Database connection failed. Check config.php and import database/schema.sql.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $pdo) {
    $clientName = trim((string) ($_POST['client_name'] ?? ''));
    $clientEmail = trim((string) ($_POST['client_email'] ?? ''));
    $requestType = trim((string) ($_POST['request_type'] ?? ''));
    $priority = trim((string) ($_POST['priority'] ?? 'Normal'));
    $message = trim((string) ($_POST['message'] ?? ''));

    if ($clientName === '' || !filter_var($clientEmail, FILTER_VALIDATE_EMAIL) || $message === '') {
        $error = 'Please provide a valid name, email address, and request message.';
    } else {
        $statement = $pdo->prepare(
            'INSERT INTO requests (client_name, client_email, request_type, priority, message) VALUES (?, ?, ?, ?, ?)'
        );
        $statement->execute([$clientName, $clientEmail, $requestType, $priority, $message]);
        $notice = 'Request submitted successfully.';
    }
}

$requests = [];

if ($pdo) {
    $requests = $pdo->query('SELECT * FROM requests ORDER BY created_at DESC LIMIT 8')->fetchAll();
}
?>
<!doctype html>
<html lang="en">
  <head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>PHP Client Request Portal</title>
    <link rel="stylesheet" href="public/styles.css" />
  </head>
  <body>
    <main class="page">
      <section class="hero">
        <h1>Client Request Portal</h1>
        <p>Collect website support, redesign, hosting, and WooCommerce requests in one simple PHP system.</p>
      </section>

      <?php if ($notice) : ?>
        <div class="success"><?php echo e($notice); ?></div>
      <?php endif; ?>

      <?php if ($error) : ?>
        <div class="panel"><?php echo e($error); ?></div>
      <?php endif; ?>

      <section class="grid">
        <form class="panel" method="post">
          <h2>New Request</h2>
          <label>
            Client name
            <input type="text" name="client_name" required />
          </label>
          <label>
            Email
            <input type="email" name="client_email" required />
          </label>
          <label>
            Request type
            <select name="request_type">
              <option>Website update</option>
              <option>WordPress fix</option>
              <option>WooCommerce support</option>
              <option>Hosting or email issue</option>
              <option>Website redesign</option>
            </select>
          </label>
          <label>
            Priority
            <select name="priority">
              <option>Normal</option>
              <option>High</option>
              <option>Urgent</option>
            </select>
          </label>
          <label>
            Message
            <textarea name="message" rows="6" required></textarea>
          </label>
          <button type="submit">Submit Request</button>
        </form>

        <div class="panel">
          <h2>Recent Requests</h2>
          <div class="request-list">
            <?php foreach ($requests as $request) : ?>
              <article class="request-card">
                <h3><?php echo e($request['request_type']); ?> - <?php echo e($request['priority']); ?></h3>
                <p><?php echo e($request['message']); ?></p>
                <p class="meta">
                  <?php echo e($request['client_name']); ?> · <?php echo e($request['client_email']); ?> · <?php echo e($request['created_at']); ?>
                </p>
              </article>
            <?php endforeach; ?>
            <?php if (!$requests) : ?>
              <p class="meta">No requests yet.</p>
            <?php endif; ?>
          </div>
        </div>
      </section>
    </main>
  </body>
</html>
