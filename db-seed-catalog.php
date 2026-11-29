<?php
/**
 * One-time catalog data (NEW file). Open http://localhost/paw-space/db-seed-catalog.php ONCE.
 * Copies the grooming packages, stylists, hotel rooms and add-ons from includes/core/data.php into the database.
 * Safe to run again: rows that already exist (same name) are updated, never duplicated. DELETE this file afterwards.
 */
define('PAW_SKIP_DB_DATA', true);   // read the sample arrays from data.php, not from the database
require_once __DIR__ . '/includes/core/bootstrap.php';
require_once __DIR__ . '/includes/core/database.php';

$log = [];   // [text, ok]
try {
    $pdo = db();

    // grooming_packages needs a place for the "what is included" list
    if (!$pdo->query("SHOW COLUMNS FROM grooming_packages LIKE 'items'")->fetch()) {
        $pdo->exec('ALTER TABLE grooming_packages ADD COLUMN items JSON NULL');
        $log[] = ['Column grooming_packages.items created', true];
    }

    $exists = function (string $table, string $name, ?string $type = null) use ($pdo): int {
        $sql    = "SELECT id FROM `$table` WHERE name = ?" . ($type ? ' AND type = ?' : '') . ' LIMIT 1';
        $values = $type ? [$name, $type] : [$name];
        $statement = $pdo->prepare($sql);
        $statement->execute($values);
        return (int) $statement->fetchColumn();
    };

    $pdo->beginTransaction();

    foreach ($packages as $package) {
        $values = [$package['description'], $package['type'], $package['minutes'], $package['price'], json_encode($package['items'], JSON_UNESCAPED_UNICODE)];
        if ($id = $exists('grooming_packages', $package['name'])) {
            $pdo->prepare('UPDATE grooming_packages SET description = ?, pet_type = ?, duration_minutes = ?, price = ?, items = ? WHERE id = ?')->execute(array_merge($values, [$id]));
        } else {
            $pdo->prepare('INSERT INTO grooming_packages (description, pet_type, duration_minutes, price, items, name) VALUES (?, ?, ?, ?, ?, ?)')->execute(array_merge($values, [$package['name']]));
        }
    }
    $log[] = [count($packages) . ' grooming packages saved', true];

    $reviews = [0 => 100, 1 => 207];   // "100+ Reviews", "207+ Reviews" on the first two stylists
    foreach ($stylists as $index => $stylist) {
        preg_match('/[\d.]+/', $stylist['rating'], $rating);
        $values = [$stylist['role'], (float) ($rating[0] ?? 0), $reviews[$index] ?? 0, $stylist['photo']];
        if ($id = $exists('stylists', $stylist['name'])) {
            $pdo->prepare('UPDATE stylists SET specialty = ?, rating = ?, reviews_count = ?, photo_url = ? WHERE id = ?')->execute(array_merge($values, [$id]));
        } else {
            $pdo->prepare('INSERT INTO stylists (specialty, rating, reviews_count, photo_url, name) VALUES (?, ?, ?, ?, ?)')->execute(array_merge($values, [$stylist['name']]));
        }
    }
    $log[] = [count($stylists) . ' stylists saved', true];

    foreach ($rooms as $room) {
        if ($id = $exists('hotel_rooms', $room['name'], 'hotel')) {
            $pdo->prepare('UPDATE hotel_rooms SET price = ? WHERE id = ?')->execute([$room['price'], $id]);
        } else {
            $pdo->prepare("INSERT INTO hotel_rooms (type, name, price, capacity) VALUES ('hotel', ?, ?, 1)")->execute([$room['name'], $room['price']]);
        }
    }
    $log[] = [count($rooms) . ' hotel rooms saved', true];

    foreach (['grooming' => $groomingAddons, 'hotel' => $hotelAddons] as $type => $addons) {
        foreach ($addons as $addon) {
            if ($id = $exists('add_ons', $addon['name'], $type)) {
                $pdo->prepare('UPDATE add_ons SET price = ? WHERE id = ?')->execute([$addon['price'], $id]);
            } else {
                $pdo->prepare('INSERT INTO add_ons (type, name, price) VALUES (?, ?, ?)')->execute([$type, $addon['name'], $addon['price']]);
            }
        }
        $log[] = [count($addons) . ' ' . $type . ' add-ons saved', true];
    }

    $pdo->commit();
} catch (Throwable $exception) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    $log[] = ['Error: ' . $exception->getMessage(), false];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Catalog data | Paw Space</title>
  <link rel="stylesheet" href="<?= url('css/base.css') ?>">
  <style>
    .dbt { max-width: 760px; margin: 48px auto; padding: 0 5%; }
    .dbt h1 { margin-bottom: 24px; }
    .dbt li { list-style: none; background: var(--sand); border-left: 6px solid var(--green); padding: 14px 18px; margin-bottom: 12px; word-break: break-word; }
    .dbt li.bad { border-left-color: #b3261e; }
  </style>
</head>
<body>
  <main class="dbt">
    <h1>Catalog data</h1>
    <ul>
      <?php foreach ($log as [$text, $ok]): ?>
      <li class="<?= $ok ? 'ok' : 'bad' ?>"><?= $ok ? '✔' : '✖' ?> <?= escape_html($text) ?></li>
      <?php endforeach; ?>
    </ul>
    <p style="margin-top:24px"><small>Delete db-seed-catalog.php when you are done. Then open <a href="<?= url('pages/grooming/grooms.php') ?>"><u>Paw Grooms</u></a>.</small></p>
  </main>
</body>
</html>
