<?php
/** Account Center - Calendar (month view, pending reminders, preview of appointments and bookings). */
$pageTitle     = 'Calendar';
$accountActive = 'calendar';
require_once __DIR__ . '/../../includes/core/auth.php';
require PROJECT_ROOT . '/includes/layouts/account/header.php';
?>
    <h1 class="acc-h1-sm">Calendar</h1>
    <p class="acc-sub acc-sub-sm">Keep track of appointments and bookings</p>

    <div class="cal-layout">
      <div class="cal-left">
        <div class="acc-card acc-cal"><?= render_calendar() ?></div>

        <div class="acc-head-row">
          <h2>Pending reminder</h2>
          <button type="button" class="acc-text-btn" data-reminders-disable-all>disable all</button>
        </div>
        <div class="acc-card acc-list">
          <?php foreach ($reminders as $reminder): ?>
          <article class="rem" data-reminder>
            <span class="rem-icon"><?= account_icon('bell') ?></span>
            <div>
              <strong><?= escape_html($reminder['date']) ?></strong>
              <small><?= escape_html($reminder['time']) ?></small>
            </div>
            <button type="button" class="acc-text-btn" data-reminder-toggle>disable</button>
          </article>
          <?php endforeach; ?>
          <a class="acc-text-btn acc-more" href="#">see more</a>
        </div>
      </div>

      <div class="cal-right">
        <div class="stat"><span class="stat-icon"><?= account_icon('scissors') ?></span>
          <div><strong><?= (int) $calendarStats['appointments'] ?></strong><small>This months appointments</small></div></div>
        <div class="stat"><span class="stat-icon"><?= account_icon('hotel') ?></span>
          <div><strong><?= (int) $calendarStats['bookings'] ?></strong><small>This months booking</small></div></div>

        <h2>Preview</h2>
        <div class="acc-card acc-list">
          <div class="pills" role="tablist" aria-label="Filter preview">
            <button type="button" class="pill active" data-preview-filter="all">All</button>
            <button type="button" class="pill" data-preview-filter="appointment">Appointments</button>
            <button type="button" class="pill" data-preview-filter="booking">Bookings</button>
          </div>
          <?php foreach ($calendarPreview as $item): ?>
          <article class="prev" data-preview="<?= escape_html($item['type']) ?>">
            <small><?= $item['type'] === 'booking' ? 'Bookings' : 'Appointments' ?></small>
            <strong><?= escape_html($item['date']) ?></strong>
            <span><?= escape_html($item['time']) ?></span>
            <p class="prev-detail" hidden><?= escape_html($item['detail']) ?></p>
            <button type="button" class="prev-toggle" data-preview-toggle aria-expanded="false" aria-label="Show details"><?= account_icon('chevron-down') ?></button>
          </article>
          <?php endforeach; ?>
          <a class="acc-text-btn acc-more" href="#">see more</a>
        </div>
      </div>
    </div>
<?php require PROJECT_ROOT . '/includes/layouts/account/footer.php'; ?>
