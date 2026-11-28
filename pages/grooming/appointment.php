<?php
require_once __DIR__ . '/../../includes/core/bootstrap.php';
$pageTitle = 'Create Appointment';
$navLinks  = [];

// Package selected on the Paw Grooms page (?package=index)
$packageIndex = (int) ($_GET['package'] ?? 0);
$package      = $packages[$packageIndex] ?? $packages[0];
$packageIndex = isset($packages[$packageIndex]) ? $packageIndex : 0;
$defaultDate  = date('Y-m-d', strtotime('+1 day'));   // pre-selected; click a day in the calendar to change it

require PROJECT_ROOT . '/includes/layouts/site/header.php';

render_hero(
    'appointment',
    'Create Appointment',
    'Match your pet with a dedicated stylist who speaks their language—bringing patience, gentle hands, and personalized care to every single appointment'
);
?>

<section class="container narrow selected-service">
  <h2>Selected Service</h2>
  <div class="card">
    <div class="row">
      <span class="tag"><?= escape_html($package['label']) ?></span>
      <span><?= (int) $package['minutes'] ?> min</span>
    </div>
    <h3><?= escape_html($package['name']) ?></h3>
    <p><?= escape_html($package['description']) ?></p>
    <p style="text-align:right"><a href="<?= url('pages/grooming/grooms.php#packages') ?>" style="color:var(--brown)">Edit</a></p>
  </div>
</section>

<section class="container narrow">
  <h2>Pick a Stylist</h2>
  <?= render_stylist_carousel($stylists, 'pick', 'appointment-form') ?>
</section>

<section class="container narrow">
  <h2>Set Time &amp; Date</h2>
  <form id="appointment-form" action="<?= url('pages/grooming/checkout-grooming.php') ?>" method="get">
    <input type="hidden" name="package" value="<?= $packageIndex ?>">
    <input type="hidden" name="date" value="<?= $defaultDate ?>">
    <div class="booking-layout">
      <div class="calendar-box">
        <?= render_calendar([], $defaultDate) ?>
      </div>
      <div class="slots">
        <?php foreach ($timeSlots as $slot): ?>
        <label class="slot">
          <input type="radio" name="time" value="<?= escape_html($slot) ?>"<?= $slot === '01:00 PM' ? ' checked' : '' ?>>
          <?= escape_html($slot) ?>
        </label>
        <?php endforeach; ?>
      </div>
    </div>
    <div class="actions">
      <a class="btn btn-green" href="<?= url('index.php') ?>">Continue Browsing</a>
      <button class="btn btn-brown" type="submit">Continue to Check Out</button>
    </div>
  </form>
</section>

<script>
// Clicking a day in the calendar fills the hidden "date" field of the form.
(function () {
  var box = document.querySelector('.booking-layout .calendar');
  var field = document.querySelector('#appointment-form input[name="date"]');
  if (!box || !field) { return; }
  var months = ['January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'];
  box.addEventListener('click', function (e) {
    var cell = e.target.closest('td');
    if (!cell || cell.classList.contains('mute')) { return; }
    var parts = box.querySelector('.cal-nav span').textContent.trim().split(' ');
    var month = months.indexOf(parts[0]) + 1;
    var day = parseInt(cell.textContent, 10);
    if (!month || !day) { return; }
    field.value = parts[1] + '-' + (month < 10 ? '0' : '') + month + '-' + (day < 10 ? '0' : '') + day;
    box.querySelectorAll('td.sel').forEach(function (td) { td.classList.remove('sel'); });
    cell.classList.add('sel');
  });
})();
</script>

<?php require PROJECT_ROOT . '/includes/layouts/site/footer.php'; ?>
