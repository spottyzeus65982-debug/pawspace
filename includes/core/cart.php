<?php
/** Shopping cart of the logged-in user, stored in the `carts` table (NEW file). */
require_once __DIR__ . '/database.php';

/** Cart lines of a user: cart_id, product_id, image, category, name, price, quantity. */
function cart_items(int $userId): array
{
    $statement = db()->prepare(
        'SELECT c.id AS cart_id, c.quantity, p.id AS product_id, p.name, p.category, p.price, p.image_url
           FROM carts c
           JOIN products p ON p.id = c.product_id
          WHERE c.user_id = ?
          ORDER BY c.id'
    );
    $statement->execute([$userId]);
    $items = [];
    foreach ($statement->fetchAll() as $row) {
        $items[] = [
            'cart_id'    => (int) $row['cart_id'],
            'product_id' => (int) $row['product_id'],
            'image'      => (string) $row['image_url'],
            'category'   => (string) $row['category'],
            'name'       => (string) $row['name'],
            'price'      => (int) round((float) $row['price']),
            'quantity'   => (int) $row['quantity'],
        ];
    }
    return $items;
}
