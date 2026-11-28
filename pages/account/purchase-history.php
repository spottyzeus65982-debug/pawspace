<?php
/** Account Center - Purchase History (from product_orders + products, filter by status). */
$pageTitle     = 'Purchase History';
$accountActive = 'history';
require_once __DIR__ . '/../../includes/core/auth.php';
require_once __DIR__ . '/../../includes/core/account-queries.php';
require_login();

$purchases     = account_purchases(current_user()['id']);
$purchaseLimit = 3;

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
      <?php if (!$purchases): ?><p class="acc-empty">You have not bought anything yet.</p><?php endif; ?>
      <?php foreach ($purchases as $index => $order): ?>
      <article class="order<?= $index >= $purchaseLimit ? ' is-extra' : '' ?>" data-status="<?= strtolower(escape_html($order['status'])) ?>">
        <header>
          <span class="order-id"><?= account_icon('box') ?> <?= escape_html($order['date']) ?> <i></i> <em><?= escape_html($order['code']) ?></em></span>
          <span class="order-status"><?= escape_html($order['status']) ?></span>
        </header>
        <div class="order-body">
          <?php if ($order['image'] !== ''): ?><img src="<?= url('images/' . $order['image']) ?>" alt="<?= escape_html($order['name']) ?>"><?php else: ?><span class="order-noimg"></span><?php endif; ?>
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
      <?php if (count($purchases) > $purchaseLimit): ?><button type="button" class="acc-text-btn acc-more" data-see-more>See more</button><?php endif; ?>
    </div>
<?php require PROJECT_ROOT . '/includes/layouts/account/footer.php'; ?>
