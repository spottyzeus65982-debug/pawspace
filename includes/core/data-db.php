<?php
/**
 * Catalog from the database (NEW file, loaded by bootstrap.php right after data.php).
 * It replaces the sample arrays $packages, $stylists, $rooms, $groomingAddons, $hotelAddons and $hotelServices
 * with rows from MySQL, in the same shape the pages already use (plus an 'id' key).
 * A table that is empty (or a database that cannot be reached) keeps the sample data, so the website never breaks.
 * Fill the tables once with db-seed-catalog.php.
 */
if (defined('PAW_SKIP_DB_DATA')) {
    return;
}
require_once __DIR__ . '/database.php';

function paw_load_catalog(): array
{
    $catalog = [];
    try {
        $pdo = db();

        // Grooming packages
        $labels = ['dog' => 'Dog Grooming', 'cat' => 'Cat Grooming', 'both' => 'Dog & Cat Grooming'];
        $rows   = $pdo->query('SELECT * FROM grooming_packages ORDER BY id')->fetchAll();
        if ($rows) {
            $catalog['packages'] = [];
            foreach ($rows as $row) {
                $items = json_decode((string) ($row['items'] ?? ''), true);
                $catalog['packages'][] = [
                    'id'          => (int) $row['id'],
                    'type'        => $row['pet_type'],
                    'label'       => $labels[$row['pet_type']] ?? 'Grooming',
                    'minutes'     => (int) $row['duration_minutes'],
                    'name'        => $row['name'],
                    'description' => (string) $row['description'],
                    'items'       => is_array($items) ? $items : [],
                    'price'       => (int) round((float) $row['price']),
                ];
            }
        }

        // Stylists
        $rows = $pdo->query('SELECT * FROM stylists ORDER BY id')->fetchAll();
        if ($rows) {
            $catalog['stylists'] = [];
            foreach ($rows as $index => $row) {
                $rating = rtrim(rtrim(number_format((float) $row['rating'], 1), '0'), '.');
                $catalog['stylists'][] = [
                    'id'     => (int) $row['id'],
                    'photo'  => $row['photo_url'] ?: 'stylist-' . (($index % 6) + 1),
                    'name'   => $row['name'],
                    'role'   => (string) $row['specialty'],
                    'rating' => '★ ' . $rating . ((int) $row['reviews_count'] > 0 ? ' (' . (int) $row['reviews_count'] . '+ Reviews)' : ''),
                ];
            }
        }

        // Hotel rooms (photo room-1..room-3 follows the order, the same photos the page already has)
        $rows = $pdo->query("SELECT * FROM hotel_rooms WHERE type = 'hotel' ORDER BY id")->fetchAll();
        if ($rows) {
            $catalog['rooms'] = [];
            foreach ($rows as $index => $row) {
                $catalog['rooms'][] = [
                    'id'    => (int) $row['id'],
                    'photo' => 'room-' . (($index % 3) + 1),
                    'name'  => $row['name'],
                    'price' => (int) round((float) $row['price']),
                ];
            }
            $catalog['hotelServices'] = array_map(function (array $room): string {
                return 'Hotel ' . $room['name'];
            }, $catalog['rooms']);
        }

        // Add-ons
        foreach (['grooming' => 'groomingAddons', 'hotel' => 'hotelAddons'] as $type => $key) {
            $statement = $pdo->prepare('SELECT * FROM add_ons WHERE type = ? ORDER BY id');
            $statement->execute([$type]);
            $rows = $statement->fetchAll();
            if ($rows) {
                $catalog[$key] = [];
                foreach ($rows as $row) {
                    $catalog[$key][] = ['id' => (int) $row['id'], 'name' => $row['name'], 'price' => (int) round((float) $row['price'])];
                }
            }
        }
    } catch (Throwable $exception) {
        // Database not reachable / table missing: keep whatever was loaded, the rest stays sample data.
    }
    // Homepage products (needs the products.featured column that db-seed-products.php creates)
    try {
        $rows = db()->query('SELECT * FROM products WHERE featured = 1 AND stock > 0 ORDER BY id LIMIT 4')->fetchAll();
        if ($rows) {
            $catalog['products'] = [];
            foreach ($rows as $row) {
                $catalog['products'][] = [
                    'id'     => (int) $row['id'],
                    'image'  => (string) $row['image_url'],
                    'name'   => $row['name'],
                    'price'  => (int) round((float) $row['price']),
                    'rating' => 5,
                ];
            }
        }
    } catch (Throwable $exception) {
        // column or table missing: the sample products stay
    }
    return $catalog;
}

foreach (paw_load_catalog() as $paw_key => $paw_value) {
    $$paw_key = $paw_value;
}
unset($paw_key, $paw_value);
