<?php
/**
 * One-time sample data (NEW file). Open http://localhost/paw-space/db-seed.php ONCE after db-test.php is all green.
 * It adds the demo account from the Figma design (Stella / pet Winny / purchases / calendar) so the Account Center
 * looks like the design. Running it again does nothing. DELETE this file afterwards.
 *
 * Demo login:  username Stella | email Stella_Marine@gmail.com | password paw12345
 */
require_once __DIR__ . '/includes/core/bootstrap.php';
require_once __DIR__ . '/includes/core/database.php';

$log = [];   // [text, ok]

try {
    $pdo = db();

    $exists = $pdo->prepare('SELECT id FROM users WHERE username = ? OR email = ?');
    $exists->execute(['Stella', 'Stella_Marine@gmail.com']);
    if ($exists->fetchColumn()) {
        $log[] = ['The demo account already exists. Nothing was added.', true];
    } else {
        $pdo->beginTransaction();

        // Account + pet
        $pdo->prepare('INSERT INTO users (username, email, password, phone_number, home_address, avatar_url) VALUES (?, ?, ?, ?, ?, ?)')
            ->execute(['Stella', 'Stella_Marine@gmail.com', password_hash('paw12345', PASSWORD_DEFAULT), '0877-3456-0011', 'Jl.Redroad Komp.Dior No.8B', 'profile-user.jpg']);
        $userId = (int) $pdo->lastInsertId();

        $pdo->prepare('INSERT INTO pets (user_id, name, birth_date, pet_type, size_category, allergies, photo_url) VALUES (?, ?, ?, ?, ?, ?, ?)')
            ->execute([$userId, 'Winny', '2023-02-10', 'cat', 'Small (< 5kg)', json_encode(['Nuts', 'Alcohol wipes']), 'profile-pet.jpg']);
        $petId = (int) $pdo->lastInsertId();
        $log[] = ['Account Stella and pet Winny added', true];

        // Purchases (images are in /images)
        $orders = [
            ['purchase-1.jpg', 'Cat Wet Recipe', 'Grain & Green Pea Pate Recipe 3 oz',  70000,  '#198-APC', 'shipped',   '2026-04-07'],
            ['purchase-2.jpg', 'Cat Dry Recipe', 'Grain Free Chicken & Green Pea Formula', 150000, '#222-APC', 'completed', '2026-02-28'],
            ['purchase-3.jpg', 'Cat Dry Recipe', 'Grain Free Green Pea & Duck Cat Food',  154000, '#025-APC', 'completed', '2026-01-01'],
        ];
        $addProduct = $pdo->prepare('INSERT INTO products (name, category, price, stock, image_url) VALUES (?, ?, ?, 50, ?)');
        $addOrder   = $pdo->prepare('INSERT INTO product_orders (order_code, user_id, product_id, quantity, subtotal, tax, total_amount, payment_method, status, order_date) VALUES (?, ?, ?, 1, ?, 0, ?, ?, ?, ?)');
        foreach ($orders as [$image, $category, $name, $price, $code, $status, $date]) {
            $addProduct->execute([$name, $category, $price, $image]);
            $addOrder->execute([$code, $userId, (int) $pdo->lastInsertId(), $price, $price, 'Qris', $status, $date]);
        }
        $log[] = ['3 products and 3 purchases added', true];

        // Grooming package + hotel room that the bookings point to (same as the website sample data)
        $pdo->prepare('INSERT INTO grooming_packages (name, description, pet_type, duration_minutes, price) VALUES (?, ?, ?, ?, ?)')
            ->execute(['Gentle Feline Bath & Brush', 'A stress-free, quiet bath ideal for short-haired cats needing coat refreshment and shed control.', 'cat', 60, 60000]);
        $packageId = (int) $pdo->lastInsertId();
        $pdo->prepare('INSERT INTO hotel_rooms (type, name, price, capacity) VALUES (?, ?, ?, 1)')
            ->execute(['hotel', 'Deluxe Room', 200000]);
        $roomId = (int) $pdo->lastInsertId();

        // Calendar: the same dates as the Figma preview
        $addGrooming = $pdo->prepare('INSERT INTO grooming_bookings (user_id, pet_id, package_id, pet_type, appointment_date, appointment_time, end_time, total_amount, payment_method, status) VALUES (?, ?, ?, \'cat\', ?, ?, ?, 60000, \'Qris\', \'scheduled\')');
        $addGrooming->execute([$userId, $petId, $packageId, '2026-01-02', '13:00:00', '14:00:00']);
        $groomingA = (int) $pdo->lastInsertId();
        $addGrooming->execute([$userId, $petId, $packageId, '2026-04-03', '16:00:00', '17:00:00']);
        $groomingB = (int) $pdo->lastInsertId();
        $log[] = ['2 grooming appointments added', true];

        $pdo->commit();   // everything above is saved; the hotel part below is separate because of duration_nights

        try {
            $addHotel = $pdo->prepare('INSERT INTO hotel_bookings (user_id, pet_id, room_id, pet_type, check_in_date, check_out_date, accommodation_fee, taxes, total_amount, payment_method, status) VALUES (?, ?, ?, \'cat\', ?, ?, ?, ?, ?, \'Qris\', \'active\')');
            $addHotel->execute([$userId, $petId, $roomId, '2026-01-14', '2026-01-18', 800000, 80000, 900000]);
            $hotelA = (int) $pdo->lastInsertId();
            $addHotel->execute([$userId, $petId, $roomId, '2026-10-02', '2026-10-06', 800000, 80000, 900000]);
            $hotelB = (int) $pdo->lastInsertId();
            $log[] = ['2 hotel bookings added', true];

            $addReminder = $pdo->prepare('INSERT INTO calendar_reminders (user_id, reference_type, reference_id, reminder_datetime, is_active) VALUES (?, ?, ?, ?, 1)');
            $addReminder->execute([$userId, 'appointment', $groomingA, '2026-01-02 11:00:00']);
            $addReminder->execute([$userId, 'booking', $hotelA, '2026-01-14 17:00:00']);
            $addReminder->execute([$userId, 'appointment', $groomingB, '2026-04-03 14:00:00']);
            $log[] = ['3 reminders added', true];
        } catch (Throwable $exception) {
            $log[] = ['Hotel bookings and reminders were NOT added: ' . $exception->getMessage()
                . ' (Fix the duration_nights column first, see the SQL in the chat, then delete the user Stella in phpMyAdmin and run this page again.)', false];
        }
    }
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
  <title>Sample data | Paw Space</title>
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
    <h1>Sample data</h1>
    <ul>
      <?php foreach ($log as [$text, $ok]): ?>
      <li class="<?= $ok ? 'ok' : 'bad' ?>"><?= $ok ? '✔' : '✖' ?> <?= escape_html($text) ?></li>
      <?php endforeach; ?>
    </ul>
    <p style="margin-top:24px"><small>Delete db-seed.php when you are done. Then log in at <a href="<?= url('login.php') ?>"><u>login.php</u></a>.</small></p>
  </main>
</body>
</html>
