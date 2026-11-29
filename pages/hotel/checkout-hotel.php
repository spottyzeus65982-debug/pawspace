<?php
require_once __DIR__ . '/../../includes/core/bootstrap.php';
require_once __DIR__ . '/../../includes/core/auth.php';
require_login();   // a reservation belongs to an account

// Values from the form on the Paw Hotel page (check_in, check_out, pet, service); the same values come back when posted.
$in          = array_merge($_GET, $_POST);
$payment     = in_array($in['payment'] ?? '', payment_methods(), true) ? $in['payment'] : 'Qris';
$checkInIso  = (string) ($in['check_in'] ?? '');
$checkOutIso = (string) ($in['check_out'] ?? '');

// Dates not available (or check-out before check-in) => back to Paw Hotel with the "We Apologize!" popup.
if ($checkInIso !== '' && $checkOutIso !== '' && !hotel_dates_available($checkInIso, $checkOutIso, $hotelFullDates)) {
    header('Location: ' . url('pages/hotel/hotel.php?unavailable=1#reserve'));
    exit;
}

$guestPet = ($in['pet'] ?? '') === 'cat' ? 'cat' : 'dog';

// Room: the "room" field of this page, otherwise the "Select Required Service" choice from the Paw Hotel page.
$roomIndex = 0;
if (isset($in['room']) && isset($rooms[(int) $in['room']])) {
    $roomIndex = (int) $in['room'];
} else {
    foreach ($rooms as $index => $candidate) {
        if (('Hotel ' . $candidate['name']) === (string) ($in['service'] ?? '')) {
            $roomIndex = $index;
        }
    }
}
$room = $rooms[$roomIndex];

$checkInDate  = DateTimeImmutable::createFromFormat('!Y-m-d', $checkInIso);
$checkOutDate = DateTimeImmutable::createFromFormat('!Y-m-d', $checkOutIso);
$validDates   = $checkInDate && $checkOutDate && $checkInDate->format('Y-m-d') === $checkInIso
    && $checkOutDate->format('Y-m-d') === $checkOutIso && $checkOutDate > $checkInDate;
$nights = $validDates ? (int) $checkInDate->diff($checkOutDate)->days : 1;

$selectedAddons = [];
foreach (array_unique(array_map('intval', (array) ($in['addons'] ?? []))) as $addonIndex) {
    if (isset($hotelAddons[$addonIndex])) {
        $selectedAddons[$addonIndex] = $hotelAddons[$addonIndex];
    }
}

$serviceFee = 20000;
$taxes      = 8000;
$lines = [
    'Accommodation Fee:' => $room['price'] * $nights,
    'Service Fee:'       => $serviceFee,
    'Taxes:'             => $taxes,
];
$baseTotal = array_sum($lines);
$total     = $baseTotal + array_sum(array_column($selectedAddons, 'price'));

$errors = [];
$done   = isset($_GET['done']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_valid()) {
        $errors[] = 'Your session expired. Please try again.';
    } elseif (!$validDates) {
        $errors[] = 'Please choose your check-in and check-out dates first.';
    } elseif ($checkInDate < new DateTimeImmutable('today')) {
        $errors[] = 'Please choose a check-in date from today onward.';
    } elseif (empty($room['id'])) {
        $errors[] = 'The hotel rooms are not in the database yet. Open db-seed-catalog.php once.';
    }

    if (!$errors) {
        $user = current_user();
        $pdo  = db();
        try {
            $pdo->beginTransaction();
            $pdo->prepare(
                'INSERT INTO hotel_bookings (user_id, pet_id, room_id, addons_count, pet_type, check_in_date, check_out_date, accommodation_fee, service_fee, taxes, total_amount, payment_method, status)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, \'active\')'
            )->execute([
                $user['id'],
                $user['pet']['id'] ?: null,
                $room['id'],
                count($selectedAddons),
                $guestPet,
                $checkInIso,
                $checkOutIso,
                $room['price'] * $nights,
                $serviceFee,
                $taxes,
                $total,
                $payment,
            ]);
            $bookingId = (int) $pdo->lastInsertId();

            $addAddon = $pdo->prepare('INSERT INTO booking_add_ons (booking_type, booking_id, add_on_id, price) VALUES (\'hotel\', ?, ?, ?)');
            foreach ($selectedAddons as $addon) {
                $addAddon->execute([$bookingId, $addon['id'], $addon['price']]);
            }

            // "We'll send a notification a day before your reservation" -> reminder in the Account Center calendar
            $pdo->prepare('INSERT INTO calendar_reminders (user_id, reference_type, reference_id, reminder_datetime, is_active) VALUES (?, \'booking\', ?, ?, 1)')
                ->execute([$user['id'], $bookingId, $checkInDate->modify('-1 day')->setTime(9, 0)->format('Y-m-d H:i:s')]);
            $pdo->commit();
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $errors[] = 'Could not save your reservation: ' . $exception->getMessage();
        }

        if (!$errors) {
            header('Location: ' . url('pages/hotel/checkout-hotel.php') . '?' . http_build_query([
                'check_in' => $checkInIso, 'check_out' => $checkOutIso, 'pet' => $guestPet, 'room' => $roomIndex, 'done' => 1,
            ]) . '#reserved');
            exit;
        }
    }
}

$pageTitle = 'Checkout Hotel';
$layout    = 'checkout';
require PROJECT_ROOT . '/includes/layouts/site/header.php';
?>
<main class="checkout">
  <h1>Review your Items</h1>
  <p>Please carefully review the date of your booking to avoid moments of disappointment</p>

  <?php foreach ($errors as $message): ?>
  <p role="alert" style="background:#fbe6e1;border:1px solid #d9a79d;padding:12px 16px;margin:0 0 16px"><?= escape_html($message) ?></p>
  <?php endforeach; ?>

  <div class="checkout-layout">
    <form id="booking-form" method="post" action="">
      <?= csrf_field() ?>
      <input type="hidden" name="check_in" value="<?= escape_html($checkInIso) ?>">
      <input type="hidden" name="check_out" value="<?= escape_html($checkOutIso) ?>">
      <div class="field-row">
        <div><label>Check in date</label><input type="text" value="<?= escape_html(format_date($checkInIso, '10/20/2026')) ?>" readonly></div>
        <div><label>Check out date</label><input type="text" value="<?= escape_html(format_date($checkOutIso, '10/24/2026')) ?>" readonly></div>
      </div>
      <div class="field-row">
        <div><label>Pet Type</label><div class="select-wrap"><select name="pet"><option value="dog"<?= $guestPet === 'dog' ? ' selected' : '' ?>>Dog</option><option value="cat"<?= $guestPet === 'cat' ? ' selected' : '' ?>>Cat</option></select></div></div>
        <div><label>Room</label><div class="select-wrap"><select name="room" id="room-select">
          <?php foreach ($rooms as $index => $option): ?>
          <option value="<?= (int) $index ?>" data-price="<?= (int) $option['price'] ?>"<?= $index === $roomIndex ? ' selected' : '' ?>><?= escape_html($option['name']) ?></option>
          <?php endforeach; ?>
        </select></div></div>
      </div>

      <h3>Additional Pampering &amp; Spa Add Ons</h3>
      <br>
      <?php foreach ($hotelAddons as $addonIndex => $addon): ?>
      <div class="addon">
        <label><input type="checkbox" name="addons[]" value="<?= (int) $addonIndex ?>" data-price="<?= (int) $addon['price'] ?>"<?= isset($selectedAddons[$addonIndex]) ? ' checked' : '' ?>> <?= escape_html($addon['name']) ?></label>
        <span><?= format_rupiah($addon['price']) ?></span>
      </div>
      <?php endforeach; ?>
    </form>

    <div>
      <aside class="summary">
        <h2>Payment</h2>
        <?php foreach ($lines as $label => $amount): ?>
        <div class="line"><span><?= escape_html($label) ?></span><span><?= format_rupiah($amount) ?></span></div>
        <?php endforeach; ?>
        <div class="total"><span>Total:</span><strong id="total-amount" data-nights="<?= (int) $nights ?>" data-fixed="<?= (int) ($serviceFee + $taxes) ?>"><?= format_rupiah($total) ?></strong></div>
        <h3 style="margin-top:1.5rem">Payment Method:</h3>
        <?= render_payment_select('booking-form', $payment) ?>
      </aside>
      <div class="checkout-actions">
        <?php if ($done): ?>
        <a class="btn btn-green" href="#reserved">Pay Now</a>
        <?php else: ?>
        <button class="btn btn-green" type="submit" form="booking-form">Pay Now</button>
        <?php endif; ?>
        <a class="btn btn-brown" href="<?= url('index.php') ?>">Continue Browsing</a>
      </div>
    </div>
  </div>
</main>
<?php render_popup('reserved', 'You’ve Made a Reservation', 'check', 'We’ll send a notification a day before your reservation', 'Back to main page', url('index.php'), $done); ?>
<script>
// The total follows the chosen room and the ticked add-ons (the lines on the right refresh after "Pay Now").
(function () {
  var total = document.getElementById('total-amount');
  var room = document.getElementById('room-select');
  var boxes = document.querySelectorAll('#booking-form input[name="addons[]"]');
  if (!total || !room) { return; }
  var nights = parseInt(total.getAttribute('data-nights'), 10);
  var fixed = parseInt(total.getAttribute('data-fixed'), 10);
  var update = function () {
    var sum = fixed + nights * parseInt(room.options[room.selectedIndex].getAttribute('data-price'), 10);
    boxes.forEach(function (box) { if (box.checked) { sum += parseInt(box.getAttribute('data-price'), 10); } });
    total.textContent = 'Rp' + String(sum).replace(/\B(?=(\d{3})+(?!\d))/g, '.');
  };
  room.addEventListener('change', update);
  boxes.forEach(function (box) { box.addEventListener('change', update); });
})();
</script>
<?php require PROJECT_ROOT . '/includes/layouts/site/footer.php'; ?>
