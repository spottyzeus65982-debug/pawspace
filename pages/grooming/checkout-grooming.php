<?php
require_once __DIR__ . '/../../includes/core/bootstrap.php';
require_once __DIR__ . '/../../includes/core/auth.php';
require_login();   // a booking belongs to an account

// Data from the Appointment page (package, stylist, date, time); the same values come back when the form is posted.
$in           = array_merge($_GET, $_POST);
$payment      = in_array($in['payment'] ?? '', payment_methods(), true) ? $in['payment'] : 'Qris';
$packageIndex = isset($packages[(int) ($in['package'] ?? 0)]) ? (int) ($in['package'] ?? 0) : 0;
$package      = $packages[$packageIndex];
$stylistIndex = isset($stylists[(int) ($in['stylist'] ?? 0)]) ? (int) ($in['stylist'] ?? 0) : 0;
$stylist      = $stylists[$stylistIndex] ?? null;
$dateIso      = (string) ($in['date'] ?? '');
$time         = (string) ($in['time'] ?? '01:00 PM');
$start        = DateTimeImmutable::createFromFormat('!Y-m-d h:i A', $dateIso . ' ' . $time);
$validStart   = $start && $start->format('Y-m-d') === $dateIso;
$petType      = $package['type'] === 'cat' ? 'Cat' : 'Dog';

$selectedAddons = [];
foreach (array_unique(array_map('intval', (array) ($in['addons'] ?? []))) as $addonIndex) {
    if (isset($groomingAddons[$addonIndex])) {
        $selectedAddons[$addonIndex] = $groomingAddons[$addonIndex];
    }
}

$fee   = 20000;
$taxes = 8000;
$lines = [
    'Grooming Package:'    => $package['price'],
    'Care & Sanitize Fee:' => $fee,
    'Taxes:'               => $taxes,
];
$baseTotal = array_sum($lines);
$total     = $baseTotal + array_sum(array_column($selectedAddons, 'price'));

$errors = [];
$done   = isset($_GET['done']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_valid()) {
        $errors[] = 'Your session expired. Please try again.';
    } elseif (!$validStart) {
        $errors[] = 'Please choose an appointment date and time first.';
    } elseif ($start < new DateTimeImmutable('today')) {
        $errors[] = 'Please choose a date from today onward.';
    } elseif (empty($package['id'])) {
        $errors[] = 'The grooming packages are not in the database yet. Open db-seed-catalog.php once.';
    }

    if (!$errors) {
        $user = current_user();
        $pdo  = db();
        $end  = $start->modify('+' . (int) $package['minutes'] . ' minutes');
        try {
            $pdo->beginTransaction();
            $pdo->prepare(
                'INSERT INTO grooming_bookings (user_id, pet_id, stylist_id, package_id, addons_count, pet_type, appointment_date, appointment_time, end_time, total_amount, payment_method, status)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, \'scheduled\')'
            )->execute([
                $user['id'],
                $user['pet']['id'] ?: null,
                $stylist['id'] ?? null,
                $package['id'],
                count($selectedAddons),
                strtolower($petType),
                $start->format('Y-m-d'),
                $start->format('H:i:s'),
                $end->format('H:i:s'),
                $total,
                $payment,
            ]);
            $bookingId = (int) $pdo->lastInsertId();

            $addAddon = $pdo->prepare('INSERT INTO booking_add_ons (booking_type, booking_id, add_on_id, price) VALUES (\'grooming\', ?, ?, ?)');
            foreach ($selectedAddons as $addon) {
                $addAddon->execute([$bookingId, $addon['id'], $addon['price']]);
            }

            // "We'll send you a notification a day before your appointment" -> reminder shown in the Account Center calendar
            $pdo->prepare('INSERT INTO calendar_reminders (user_id, reference_type, reference_id, reminder_datetime, is_active) VALUES (?, \'appointment\', ?, ?, 1)')
                ->execute([$user['id'], $bookingId, $start->modify('-1 day')->format('Y-m-d H:i:s')]);
            $pdo->commit();
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $errors[] = 'Could not save your booking: ' . $exception->getMessage();
        }

        if (!$errors) {
            header('Location: ' . url('pages/grooming/checkout-grooming.php') . '?' . http_build_query([
                'package' => $packageIndex, 'stylist' => $stylistIndex, 'date' => $dateIso, 'time' => $time, 'done' => 1,
            ]) . '#booked');
            exit;
        }
    }
}

$pageTitle = 'Checkout Grooming';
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
      <input type="hidden" name="package" value="<?= $packageIndex ?>">
      <input type="hidden" name="stylist" value="<?= $stylistIndex ?>">
      <input type="hidden" name="date" value="<?= escape_html($dateIso) ?>">
      <input type="hidden" name="time" value="<?= escape_html($time) ?>">
      <div class="field-row">
        <div><label>Appointment Date</label><input type="text" value="<?= escape_html(format_date($dateIso, '10/03/2026')) ?>" readonly></div>
        <div><label>Appointment Time</label><input type="text" value="<?= escape_html($time) ?>" readonly></div>
      </div>
      <div class="field-row">
        <div><label>Pet Type</label><select><option><?= escape_html($petType) ?></option></select></div>
        <div><label>Grooming Package</label><select><option><?= escape_html($package['name']) ?></option></select></div>
      </div>

      <h3>Additional Pampering &amp; Spa Add Ons</h3>
      <br>
      <?php foreach ($groomingAddons as $addonIndex => $addon): ?>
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
        <div class="total"><span>Total:</span><strong id="total-amount" data-base="<?= (int) $baseTotal ?>"><?= format_rupiah($total) ?></strong></div>
        <h3 style="margin-top:1.5rem">Payment Method:</h3>
        <?= render_payment_select('booking-form', $payment) ?>
      </aside>
      <div class="checkout-actions">
        <?php if ($done): ?>
        <a class="btn btn-green" href="#booked">Pay Now</a>
        <?php else: ?>
        <button class="btn btn-green" type="submit" form="booking-form">Pay Now</button>
        <?php endif; ?>
        <a class="btn btn-brown" href="<?= url('index.php') ?>">Continue Browsing</a>
      </div>
    </div>
  </div>
</main>
<?php render_popup('booked', 'You’ve Booked an Appointment', 'check', 'We’ll send you a notification a day before your appointment', 'Back to main page', url('index.php'), $done); ?>
<script>
// The total follows the ticked add-ons.
(function () {
  var total = document.getElementById('total-amount');
  var boxes = document.querySelectorAll('#booking-form input[name="addons[]"]');
  if (!total) { return; }
  var base = parseInt(total.getAttribute('data-base'), 10);
  var update = function () {
    var sum = base;
    boxes.forEach(function (box) { if (box.checked) { sum += parseInt(box.getAttribute('data-price'), 10); } });
    total.textContent = 'Rp' + String(sum).replace(/\B(?=(\d{3})+(?!\d))/g, '.');
  };
  boxes.forEach(function (box) { box.addEventListener('change', update); });
})();
</script>
<?php require PROJECT_ROOT . '/includes/layouts/site/footer.php'; ?>
