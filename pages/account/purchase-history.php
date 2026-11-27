<?php
/** Account Center - Purchase History (filter by status). */
$pageTitle     = 'Purchase History';
$accountActive = 'history';
require_once __DIR__ . '/../../includes/core/auth.php';
require PROJECT_ROOT . '/includes/layouts/account/header.php';
?>
    <h1 class="acc-h1-sm">Purchase History</h1>
    <p class="acc-sub acc-sub-sm">Preview of past purchases you’ve made</p>

    <div class="status-row">
      <strong>Status</strong>
      <div class="pills" role="tablist" aria-label="Filter by status">
        <button type="button" class="pill active" data-status-filter="all">All</button>
        <?php foreach (['Pending', 'Shipped', 'Completed'] as $status): ?>
        <button type="button" class="pill" data-status-filter="<?= strtolower($status) ?>"><?= $status ?></button>
        <?php endforeach; ?>
      </div>
    </div>

    <div class="orders">
      <?php foreach ($purchases as $order): ?>
      <article class="order" data-status="<?= strtolower(escape_html($order['status'])) ?>">
        <header>
          <span class="order-id"><?= account_icon('box') ?> <?= escape_html($order['date']) ?> <i></i> <em><?= escape_html($order['code']) ?></em></span>
          <span class="order-status"><?= escape_html($order['status']) ?></span>
        </header>
        <div class="order-body">
          <img src="<?= url('images/' . $order['image']) ?>" alt="<?= escape_html($order['name']) ?>">
          <div>
            <span class="tag"><?= escape_html($order['category']) ?></span>
            <h3><?= escape_html($order['name']) ?></h3>
            <p>Quantity: <?= (int) $order['quantity'] ?></p>
            <div class="order-total"><span>Total price:</span><strong><?= format_rupiah($order['total']) ?></strong></div>
          </div>
        </div>
      </article>
      <?php endforeach; ?>
      <p class="orders-empty" hidden>No purchases with this status yet.</p>
      <a class="acc-text-btn acc-more" href="#">See more</a>
    </div>
<?php require PROJECT_ROOT . '/includes/layouts/account/footer.php'; ?>
