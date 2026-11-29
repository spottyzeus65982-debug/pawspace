<?php
require_once __DIR__ . '/../../includes/core/bootstrap.php';
require_once __DIR__ . '/../../includes/core/auth.php';
require_once __DIR__ . '/../../includes/core/cart.php';
require_login();

$user      = current_user();
$cartItems = cart_items($user['id']);
$total     = 0;
foreach ($cartItems as $item) {
    $total += $item['price'] * $item['quantity'];
}

$payment = in_array($_POST['payment'] ?? '', payment_methods(), true) ? $_POST['payment'] : 'Qris';

$errors = [];
$done   = isset($_GET['done']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_valid()) {
        $errors[] = 'Your session expired. Please try again.';
    } elseif (!$cartItems) {
        $errors[] = 'Your cart is empty.';
    }

    if (!$errors) {
        $pdo = db();
        try {
            $pdo->beginTransaction();
            $addOrder = $pdo->prepare(
                'INSERT INTO product_orders (order_code, user_id, product_id, quantity, subtotal, tax, total_amount, payment_method, status, order_date)
                 VALUES (?, ?, ?, ?, ?, 0, ?, ?, \'pending\', CURDATE())'
            );
            $addItem  = $pdo->prepare('INSERT INTO product_order_items (order_id, product_id, quantity, price) VALUES (?, ?, ?, ?)');
            $addStock = $pdo->prepare('UPDATE products SET stock = GREATEST(stock - ?, 0) WHERE id = ?');
            foreach ($cartItems as $item) {
                $lineTotal = $item['price'] * $item['quantity'];
                for ($attempt = 0; ; $attempt++) {   // order codes look like #198-APC and must be unique
                    $code = '#' . random_int(100, 999) . '-APC';
                    try {
                        $addOrder->execute([$code, $user['id'], $item['product_id'], $item['quantity'], $lineTotal, $lineTotal, $payment]);
                        break;
                    } catch (PDOException $exception) {
                        if ($exception->getCode() !== '23000' || $attempt >= 20) {
                            throw $exception;
                        }
                    }
                }
                $addItem->execute([(int) $pdo->lastInsertId(), $item['product_id'], $item['quantity'], $item['price']]);
                $addStock->execute([$item['quantity'], $item['product_id']]);
            }
            $pdo->prepare('DELETE FROM carts WHERE user_id = ?')->execute([$user['id']]);
            $pdo->commit();
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $errors[] = 'Could not place your order: ' . $exception->getMessage();
        }
        if (!$errors) {
            header('Location: ' . url('pages/products/checkout-products.php?done=1#ordered'));
            exit;
        }
    }
}

$pageTitle = 'Checkout Products';
$layout    = 'checkout';
require PROJECT_ROOT . '/includes/layouts/site/header.php';
?>
<main class="checkout">
  <?php foreach ($errors as $message): ?>
  <p role="alert" style="background:#fbe6e1;border:1px solid #d9a79d;padding:12px 16px;margin:0 0 16px"><?= escape_html($message) ?></p>
  <?php endforeach; ?>

  <section class="card">
    <h3>Delivery Info Details</h3>
    <div style="background:#fff;padding:1rem;margin-top:.5rem">
      <p>📍 Address</p>
      <p><?= escape_html($user['address'] !== '' ? $user['address'] : 'No address yet. Add it in Account Center > Profile.') ?></p>
      <p style="text-align:right"><a href="<?= url('pages/account/profile.php') ?>" style="color:var(--brown)">change</a></p>
    </div>
  </section>

  <section class="card" style="margin-top:2rem">
    <h3>Order Summary</h3>
    <p>Paw Space Products</p>
    <?php if (!$cartItems): ?><p>Your cart is empty.</p><?php endif; ?>
    <?php foreach ($cartItems as $item): ?>
    <div class="order-item">
      <img src="<?= url('images/' . $item['image']) ?>" alt="<?= escape_html($item['name']) ?>">
      <div>
        <span class="tag"><?= escape_html($item['category']) ?></span>
        <p><strong><?= escape_html($item['name']) ?></strong></p>
      </div>
      <div>
        <strong><?= format_rupiah($item['price']) ?></strong>
        <p><span class="qty">Qty: <?= (int) $item['quantity'] ?></span></p>
      </div>
    </div>
    <?php endforeach; ?>
  </section>

  <section style="margin-top:2rem">
    <h2 style="text-align:left">Payment</h2>
    <?php foreach ($cartItems as $item): ?>
    <div class="line"><span><?= escape_html($item['name']) ?></span><span>x<?= (int) $item['quantity'] ?> &nbsp; <?= format_rupiah($item['price'] * $item['quantity']) ?></span></div>
    <?php endforeach; ?>
    <div class="total"><span>Total:</span><strong><?= format_rupiah($total) ?></strong></div>
  </section>

  <form method="post" action="" style="margin-top:2rem">
    <?= csrf_field() ?>
    <h3>Payment Method:</h3>
    <div class="grid cols-3" style="margin-top:.5rem;align-items:center">
      <div class="checkout"><?= render_payment_select('', $payment) ?></div>
      <?php if (!$cartItems): ?>
      <span class="btn btn-green" style="opacity:.5">Pay Now</span>
      <?php elseif ($done): ?>
      <a class="btn btn-green" href="#ordered">Pay Now</a>
      <?php else: ?>
      <button class="btn btn-green" type="submit">Pay Now</button>
      <?php endif; ?>
      <a class="btn btn-brown" href="<?= url('index.php') ?>">Continue Browsing</a>
    </div>
  </form>
</main>
<?php render_popup('ordered', 'You’ve placed an order', 'gift', 'Thank you for your purchase!', 'Back to main page', url('index.php'), $done); ?>
<?php require PROJECT_ROOT . '/includes/layouts/site/footer.php'; ?>
