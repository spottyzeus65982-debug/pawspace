<?php
/**
 * Account Center queries (NEW file): reminders, calendar events and purchases of one user.
 * Tables used: calendar_reminders, grooming_bookings, grooming_packages, hotel_bookings, hotel_rooms,
 * pets, product_orders, products.
 */
require_once __DIR__ . '/database.php';

/** Reminders of the user, oldest first. Each: id, date ("Saturday, 2 January 2026"), time ("11:00 AM"), active. */
function account_reminders(int $userId): array
{
    $statement = db()->prepare('SELECT reminder_id, reminder_datetime, is_active FROM calendar_reminders WHERE user_id = ? ORDER BY reminder_datetime');
    $statement->execute([$userId]);
    $reminders = [];
    foreach ($statement->fetchAll() as $row) {
        $when = new DateTimeImmutable($row['reminder_datetime']);
        $reminders[] = [
            'id'     => (int) $row['reminder_id'],
            'date'   => $when->format('l, j F Y'),
            'time'   => $when->format('h:i A'),
            'active' => (int) $row['is_active'] === 1,
        ];
    }
    return $reminders;
}

/**
 * Grooming appointments and hotel bookings of the user (cancelled ones left out), sorted by date.
 * Each: type (appointment|booking), month (Y-m), date, time, detail.
 */
function account_events(int $userId): array
{
    $events = [];

    $statement = db()->prepare(
        'SELECT g.appointment_date, g.appointment_time, g.end_time, p.name AS service, pt.name AS pet
           FROM grooming_bookings g
           JOIN grooming_packages p ON p.id = g.package_id
           LEFT JOIN pets pt ON pt.id = g.pet_id
          WHERE g.user_id = ? AND g.status <> \'cancelled\''
    );
    $statement->execute([$userId]);
    foreach ($statement->fetchAll() as $row) {
        $start = new DateTimeImmutable($row['appointment_date'] . ' ' . $row['appointment_time']);
        $time  = $start->format('h:i A') . ($row['end_time'] ? ' - ' . (new DateTimeImmutable($row['appointment_date'] . ' ' . $row['end_time']))->format('h:i A') : '');
        $events[] = [
            'type'   => 'appointment',
            'sort'   => $start->format('Y-m-d H:i'),
            'month'  => $start->format('Y-m'),
            'date'   => $start->format('l, j F Y'),
            'time'   => $time,
            'detail' => trim($row['service'] . ($row['pet'] ? ' · ' . $row['pet'] : '')),
        ];
    }

    $statement = db()->prepare(
        'SELECT h.check_in_date, h.check_out_date, r.name AS room, pt.name AS pet
           FROM hotel_bookings h
           JOIN hotel_rooms r ON r.id = h.room_id
           LEFT JOIN pets pt ON pt.id = h.pet_id
          WHERE h.user_id = ? AND h.status <> \'cancelled\''
    );
    $statement->execute([$userId]);
    foreach ($statement->fetchAll() as $row) {
        $checkIn  = new DateTimeImmutable($row['check_in_date']);
        $checkOut = new DateTimeImmutable($row['check_out_date']);
        $events[] = [
            'type'   => 'booking',
            'sort'   => $checkIn->format('Y-m-d') . ' 00:00',
            'month'  => $checkIn->format('Y-m'),
            'date'   => $checkIn->format('l, j F Y'),
            'time'   => $checkIn->format('m/d/y') . ' - ' . $checkOut->format('m/d/y'),
            'detail' => trim($row['room'] . ($row['pet'] ? ' · ' . $row['pet'] : '')),
        ];
    }

    usort($events, function (array $a, array $b): int {
        return strcmp($a['sort'], $b['sort']);
    });
    return $events;
}

/** Number of appointments and bookings that start in $yearMonth ('Y-m'). */
function account_month_counts(array $events, string $yearMonth): array
{
    $counts = ['appointments' => 0, 'bookings' => 0];
    foreach ($events as $event) {
        if ($event['month'] === $yearMonth) {
            $counts[$event['type'] === 'booking' ? 'bookings' : 'appointments']++;
        }
    }
    return $counts;
}

/** Product orders of the user, newest first. Each: date, code, status, image, category, name, quantity, total. */
function account_purchases(int $userId): array
{
    $statement = db()->prepare(
        'SELECT o.order_code, o.order_date, o.status, o.quantity, o.total_amount, p.name, p.category, p.image_url
           FROM product_orders o
           JOIN products p ON p.id = o.product_id
          WHERE o.user_id = ?
          ORDER BY o.order_date DESC, o.id DESC'
    );
    $statement->execute([$userId]);
    $orders = [];
    foreach ($statement->fetchAll() as $row) {
        $orders[] = [
            'date'     => (new DateTimeImmutable($row['order_date']))->format('j M Y'),
            'code'     => $row['order_code'],
            'status'   => ucfirst((string) $row['status']),
            'image'    => (string) ($row['image_url'] ?? ''),
            'category' => $row['category'],
            'name'     => $row['name'],
            'quantity' => (int) $row['quantity'],
            'total'    => (int) round((float) $row['total_amount']),
        ];
    }
    return $orders;
}
