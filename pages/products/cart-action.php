<?php
/** Called by js/app.js: add a product to the cart, change a quantity, or remove a line (table `carts`). */
require_once __DIR__ . '/../../includes/core/auth.php';

header('Content-Type: application/json; charset=utf-8');
$user = current_user();
if (!$user || $_SERVER['REQUEST_METHOD'] !== 'POST' || !csrf_valid()) {
    http_response_code(403);
    echo json_encode(['ok' => false]);
    exit;
}

$pdo    = db();
$action = (string) ($_POST['action'] ?? '');

if ($action === 'add') {
    $productId = (int) ($_POST['product'] ?? 0);
    $product   = $pdo->prepare('SELECT COUNT(*) FROM products WHERE id = ?');
    $product->execute([$productId]);
    if ((int) $product->fetchColumn() === 0) {
        echo json_encode(['ok' => false]);
        exit;
    }
    $line = $pdo->prepare('SELECT id FROM carts WHERE user_id = ? AND product_id = ? LIMIT 1');
    $line->execute([$user['id'], $productId]);
    if ($lineId = (int) $line->fetchColumn()) {
        $pdo->prepare('UPDATE carts SET quantity = quantity + 1 WHERE id = ?')->execute([$lineId]);
    } else {
        $pdo->prepare('INSERT INTO carts (user_id, product_id, quantity) VALUES (?, ?, 1)')->execute([$user['id'], $productId]);
    }
} elseif ($action === 'qty') {
    $quantity = max(1, min(99, (int) ($_POST['quantity'] ?? 1)));
    $pdo->prepare('UPDATE carts SET quantity = ? WHERE id = ? AND user_id = ?')->execute([$quantity, (int) ($_POST['cart'] ?? 0), $user['id']]);
} elseif ($action === 'remove') {
    $pdo->prepare('DELETE FROM carts WHERE id = ? AND user_id = ?')->execute([(int) ($_POST['cart'] ?? 0), $user['id']]);
} else {
    http_response_code(400);
    echo json_encode(['ok' => false]);
    exit;
}
echo json_encode(['ok' => true]);
