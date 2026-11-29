<?php
/** Rows for the three admin tables (NEW file). Each row follows the column order of its admin page. */
require_once __DIR__ . '/database.php';

function admin_text($value): string
{
    return ($value === null || $value === '') ? '-' : (string) $value;
}

/** Grooming bookings: client, phone, address, pet, package, add ons, total, payment method. */
function admin_grooming_rows(): array
{
    $statement = db()->query(
        "SELECT u.username, u.phone_number, u.home_address, pt.name AS pet, p.name AS package, g.total_amount, g.payment_method,
                (SELECT GROUP_CONCAT(a.name SEPARATOR ', ') FROM booking_add_ons b JOIN add_ons a ON a.id = b.add_on_id
                  WHERE b.booking_type = 'grooming' AND b.booking_id = g.id) AS addons
           FROM grooming_bookings g
           JOIN users u ON u.id = g.user_id
           JOIN grooming_packages p ON p.id = g.package_id
           LEFT JOIN pets pt ON pt.id = g.pet_id
          ORDER BY g.id DESC"
    );
    $rows = [];
    foreach ($statement->fetchAll() as $r) {
        $rows[] = [admin_text($r['username']), admin_text($r['phone_number']), admin_text($r['home_address']), admin_text($r['pet']),
                   admin_text($r['package']), admin_text($r['addons']), format_rupiah((int) round((float) $r['total_amount'])), admin_text($r['payment_method'])];
    }
    return $rows;
}

/** Hotel bookings: client, phone, address, pet, room, add ons, check in, check out, duration, total, payment method. */
function admin_hotel_rows(): array
{
    $statement = db()->query(
        "SELECT u.username, u.phone_number, u.home_address, pt.name AS pet, r.name AS room, h.check_in_date, h.check_out_date,
                DATEDIFF(h.check_out_date, h.check_in_date) AS nights, h.total_amount, h.payment_method,
                (SELECT GROUP_CONCAT(a.name SEPARATOR ', ') FROM booking_add_ons b JOIN add_ons a ON a.id = b.add_on_id
                  WHERE b.booking_type = 'hotel' AND b.booking_id = h.id) AS addons
           FROM hotel_bookings h
           JOIN users u ON u.id = h.user_id
           JOIN hotel_rooms r ON r.id = h.room_id
           LEFT JOIN pets pt ON pt.id = h.pet_id
          ORDER BY h.id DESC"
    );
    $rows = [];
    foreach ($statement->fetchAll() as $r) {
        $rows[] = [admin_text($r['username']), admin_text($r['phone_number']), admin_text($r['home_address']), admin_text($r['pet']),
                   admin_text($r['room']), admin_text($r['addons']),
                   (new DateTimeImmutable($r['check_in_date']))->format('m/d/Y'), (new DateTimeImmutable($r['check_out_date']))->format('m/d/Y'),
                   (int) $r['nights'] . ' night' . ((int) $r['nights'] === 1 ? '' : 's'),
                   format_rupiah((int) round((float) $r['total_amount'])), admin_text($r['payment_method'])];
    }
    return $rows;
}

/** Product orders: client, phone, address, product, quantity, total, payment method, delivery status. */
function admin_product_rows(): array
{
    $statement = db()->query(
        "SELECT u.username, u.phone_number, u.home_address, p.name AS product, o.quantity, o.total_amount, o.payment_method, o.status
           FROM product_orders o
           JOIN users u ON u.id = o.user_id
           JOIN products p ON p.id = o.product_id
          ORDER BY o.id DESC"
    );
    $rows = [];
    foreach ($statement->fetchAll() as $r) {
        $rows[] = [admin_text($r['username']), admin_text($r['phone_number']), admin_text($r['home_address']), admin_text($r['product']),
                   (string) (int) $r['quantity'], format_rupiah((int) round((float) $r['total_amount'])), admin_text($r['payment_method']), ucfirst((string) $r['status'])];
    }
    return $rows;
}
