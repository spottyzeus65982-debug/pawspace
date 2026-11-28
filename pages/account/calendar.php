<?php
/** Account Center - Calendar. Data from calendar_reminders, grooming_bookings and hotel_bookings. */
$pageTitle     = 'Calendar';
$accountActive = 'calendar';
require_once __DIR__ . '/../../includes/core/auth.php';
require_once __DIR__ . '/../../includes/core/account-queries.php';
require_login();

$user      = current_user();
$reminders = account_reminders($user['id']);
$events    = account_events($user['id']);

// The month shown in the calendar (same ?month=YYYY-MM rule as render_calendar()) decides the two numbers on top.
$viewMonth = preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', (string) ($_GET['month'] ?? '')) ? $_GET['month'] : date('Y-m');
$stats     = account_month_counts($events, $viewMonth);

$reminderLimit = 3;
$previewLimit  = 4;

require PROJECT_ROOT . '/includes/layouts/account/header.php';
?>
    <h1 class="acc-h1-sm">Calendar</h1>
    <p class="acc-sub acc-sub-sm">Keep track of appointments and bookings</p>

    <div class="cal-layout">
      <div class="cal-left">
        <div class="acc-card acc-cal"><?= render_calendar() ?></div>

        <div class="acc-head-row">
          <h2>Pending reminder</h2>
          <?php if ($reminders): ?><button type="button" class="acc-text-btn" data-reminders-disable-all>disable all</button><?php endif; ?>
        </div>
        <div class="acc-card acc-list" data-reminders data-csrf="<?= escape_html(csrf_token()) ?>" data-endpoint="<?= escape_html(url('pages/account/reminder-toggle.php')) ?>">
          <?php if (!$reminders): ?><p class="acc-empty">No reminders yet.</p><?php endif; ?>
          <?php foreach ($reminders as $index => $reminder): ?>
          <article class="rem<?= $reminder['active'] ? '' : ' is-off' ?><?= $index >= $reminderLimit ? ' is-extra' : '' ?>" data-reminder data-reminder-id="<?= (int) $reminder['id'] ?>">
            <span class="rem-icon"><?= account_icon('bell') ?></span>
            <div>
              <strong><?= escape_html($reminder['date']) ?></strong>
              <small><?= escape_html($reminder['time']) ?></small>
            </div>
            <button type="button" class="acc-text-btn" data-reminder-toggle><?= $reminder['active'] ? 'disable' : 'enable' ?></button>
          </article>
          <?php endforeach; ?>
          <?php if (count($reminders) > $reminderLimit): ?><button type="button" class="acc-text-btn acc-more" data-see-more>see more</button><?php endif; ?>
        </div>
      </div>

      <div class="cal-right">
        <div class="stat"><span class="stat-icon"><?= account_icon('scissors') ?></span>
          <div><strong><?= (int) $stats['appointments'] ?></strong><small>This months appointments</small></div></div>
        <div class="stat"><span class="stat-icon"><?= account_icon('hotel') ?></span>
          <div><strong><?= (int) $stats['bookings'] ?></strong><small>This months booking</small></div></div>

        <h2>Preview</h2>
        <div class="acc-card acc-list">
          <div class="pills" role="tablist" aria-label="Filter preview">
            <button type="button" class="pill active" data-preview-filter="all">All</button>
            <button type="button" class="pill" data-preview-filter="appointment">Appointments</button>
            <button type="button" class="pill" data-preview-filter="booking">Bookings</button>
          </div>
          <?php if (!$events): ?><p class="acc-empty">No appointments or bookings yet.</p><?php endif; ?>
          <?php foreach ($events as $index => $item): ?>
          <article class="prev<?= $index >= $previewLimit ? ' is-extra' : '' ?>" data-preview="<?= escape_html($item['type']) ?>">
            <small><?= $item['type'] === 'booking' ? 'Bookings' : 'Appointments' ?></small>
            <strong><?= escape_html($item['date']) ?></strong>
            <span><?= escape_html($item['time']) ?></span>
            <p class="prev-detail" hidden><?= escape_html($item['detail']) ?></p>
            <button type="button" class="prev-toggle" data-preview-toggle aria-expanded="false" aria-label="Show details"><?= account_icon('chevron-down') ?></button>
          </article>
          <?php endforeach; ?>
          <?php if (count($events) > $previewLimit): ?><button type="button" class="acc-text-btn acc-more" data-see-more>see more</button><?php endif; ?>
        </div>
      </div>
    </div>
<?php require PROJECT_ROOT . '/includes/layouts/account/footer.php'; ?>
