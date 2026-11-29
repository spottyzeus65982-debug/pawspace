<?php
/**
 * One-time product data (NEW file). Open http://localhost/paw-space/db-seed-products.php ONCE.
 * Adds the shop products (homepage + cart sample) to the `products` table, marks the 4 homepage products
 * (new column products.featured) and fills the cart of the demo account Stella like the Figma cart.
 * Safe to run again. DELETE this file afterwards.
 */
define('PAW_SKIP_DB_DATA', true);
require_once __DIR__ . '/includes/core/bootstrap.php';
require_once __DIR__ . '/includes/core/database.php';

$log = [];
try {
    $pdo = db();

    if (!$pdo->query("SHOW COLUMNS FROM products LIKE 'featured'")->fetch()) {
        $pdo->exec('ALTER TABLE products ADD COLUMN featured TINYINT(1) NOT NULL DEFAULT 0');
        $log[] = ['Column products.featured created', true];
    }

    // [name, category, price, image, featured]  (homepage products first, then the extra cart products)
    $catalog = [
        ['Lamb & Brown Rice Puppy Recipe',                'Dry dog food', 150000, 'product-1.jpg', 1],
        ['Cat Pate Variety Pack',                         'Wet cat food',      200000, 'product-2.jpg', 1],
        ['Yo-Gut Bites with Oats',                        'Dog treats',         85000, 'product-3.jpg', 1],
        ['Grain Free Salmon Cat Food',                    'Dry cat food',      180000, 'product-4.jpg', 1],
        ['Chicken & Green Pea Pate',                      'Wet cat food',       92000, 'cart-2.jpg',    0],
        ['Sweet Potato & Salmon Small Breed Cup Recipe',  'Wet dog food',       65000, 'cart-3.jpg',    0],
        ['Beef & Brown Rice Recipe',                      'Dry dog food',      170000, 'cart-4.jpg',    0],
    ];

    $pdo->beginTransaction();
    $find   = $pdo->prepare('SELECT id FROM products WHERE name = ? LIMIT 1');
    $insert = $pdo->prepare('INSERT INTO products (name, category, price, stock, image_url, featured) VALUES (?, ?, ?, 50, ?, ?)');
    $update = $pdo->prepare('UPDATE products SET category = ?, price = ?, image_url = ?, featured = ? WHERE id = ?');
    $ids    = [];
    foreach ($catalog as [$name, $category, $price, $image, $featured]) {
        $find->execute([$name]);
        if ($id = (int) $find->fetchColumn()) {
            $update->execute([$category, $price, $image, $featured, $id]);
        } else {
            $insert->execute([$name, $category, $price, $image, $featured]);
            $id = (int) $pdo->lastInsertId();
        }
        $ids[$name] = $id;
    }
    $log[] = [count($catalog) . ' products saved (4 on the homepage)', true];

    // Cart of the demo account, same lines as the Figma cart (only when it is empty)
    $user = $pdo->prepare('SELECT id FROM users WHERE username = ? LIMIT 1');
    $user->execute(['Stella']);
    if ($userId = (int) $user->fetchColumn()) {
        $count = $pdo->prepare('SELECT COUNT(*) FROM carts WHERE user_id = ?');
        $count->execute([$userId]);
        if ((int) $count->fetchColumn() === 0) {
            $addLine = $pdo->prepare('INSERT INTO carts (user_id, product_id, quantity) VALUES (?, ?, 1)');
            foreach (['Lamb & Brown Rice Puppy Recipe', 'Chicken & Green Pea Pate', 'Sweet Potato & Salmon Small Breed Cup Recipe', 'Beef & Brown Rice Recipe'] as $name) {
                $addLine->execute([$userId, $ids[$name]]);
            }
            $log[] = ['4 items added to the cart of Stella', true];
        } else {
            $log[] = ['The cart of Stella already has items. Left as it is.', true];
        }
    } else {
        $log[] = ['Account Stella not found (run db-seed.php first). The cart was not filled.', false];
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
  <title>Product data | Paw Space</title>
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
    <h1>Product data</h1>
    <ul>
      <?php foreach ($log as [$text, $ok]): ?>
      <li class="<?= $ok ? 'ok' : 'bad' ?>"><?= $ok ? '✔' : '✖' ?> <?= escape_html($text) ?></li>
      <?php endforeach; ?>
    </ul>
    <p style="margin-top:24px"><small>Delete db-seed-products.php when you are done. Then open the <a href="<?= url('index.php') ?>"><u>homepage</u></a>.</small></p>
  </main>
</body>
</html>
