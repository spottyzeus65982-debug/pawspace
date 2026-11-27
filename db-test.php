<?php
/**
 * Connection checker (NEW file). Open http://localhost/<your folder>/db-test.php
 * DELETE this file before the website goes online: it shows server details.
 */
require_once __DIR__ . '/includes/core/bootstrap.php';
require_once __DIR__ . '/includes/core/database.php';

$expectedTables = [
    'add_ons', 'booking_add_ons', 'calendar_reminders', 'carts', 'grooming_bookings', 'grooming_packages',
    'hotel_bookings', 'hotel_rooms', 'pets', 'products', 'product_orders', 'product_order_items', 'stylists', 'users',
];

$checks = [];   // [label, ok (bool), detail]
$hint   = '';

if (!extension_loaded('pdo_mysql')) {
    $checks[] = ['PHP extension pdo_mysql', false, 'Not enabled. In php.ini remove the ";" before extension=pdo_mysql, then restart Apache.'];
} else {
    $checks[] = ['PHP extension pdo_mysql', true, 'Enabled'];
    try {
        $pdo = db();
        $checks[] = ['Connection to MySQL', true, 'Connected, server version ' . $pdo->query('SELECT VERSION()')->fetchColumn()];

        $found   = $pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);
        $missing = array_diff($expectedTables, $found);
        $checks[] = ['Tables in the database', !$missing, $missing ? 'Missing: ' . implode(', ', $missing) : count($found) . ' tables found'];

        if (in_array('users', $found, true)) {
            $checks[] = ['Rows in users', true, (int) $pdo->query('SELECT COUNT(*) FROM users')->fetchColumn() . ' accounts'];
        }
    } catch (Throwable $exception) {
        $message  = $exception->getMessage();
        $checks[] = ['Connection to MySQL', false, $message];
        if (stripos($message, 'Access denied') !== false) {
            $hint = 'Wrong username or password: edit includes/core/db-config.php.';
        } elseif (stripos($message, 'Unknown database') !== false) {
            $hint = 'The database name does not exist yet: create "paw_space" in phpMyAdmin and import paw_space.sql.';
        } elseif (stripos($message, 'refused') !== false || stripos($message, 'No such file') !== false || stripos($message, 'getaddrinfo') !== false) {
            $hint = 'MySQL is not running or the host/port is wrong: start MySQL (XAMPP/Laragon) and check host and port in db-config.php.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Database check | Paw Space</title>
  <link rel="stylesheet" href="<?= url('css/base.css') ?>">
  <style>
    .dbt { max-width: 760px; margin: 48px auto; padding: 0 5%; }
    .dbt h1 { margin-bottom: 24px; }
    .dbt li { list-style: none; background: var(--sand); border-left: 6px solid var(--brown); padding: 14px 18px; margin-bottom: 12px; }
    .dbt li.ok { border-left-color: var(--green); }
    .dbt li.bad { border-left-color: #b3261e; }
    .dbt small { display: block; margin-top: 4px; word-break: break-word; }
    .dbt .hint { background: #fbe6e1; padding: 14px 18px; margin-top: 20px; }
  </style>
</head>
<body>
  <main class="dbt">
    <h1>Database check</h1>
    <ul>
      <?php foreach ($checks as [$label, $ok, $detail]): ?>
      <li class="<?= $ok ? 'ok' : 'bad' ?>"><strong><?= $ok ? '✔' : '✖' ?> <?= escape_html($label) ?></strong><small><?= escape_html($detail) ?></small></li>
      <?php endforeach; ?>
    </ul>
    <?php if ($hint !== ''): ?><p class="hint"><?= escape_html($hint) ?></p><?php endif; ?>
    <p style="margin-top:24px"><small>Delete db-test.php when everything is ✔.</small></p>
  </main>
</body>
</html>
