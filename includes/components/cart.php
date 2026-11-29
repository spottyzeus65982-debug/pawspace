<?php
/**
 * "My Cart" side panel (opened through #cart, slides in from the right as in the Figma design).
 * Data comes from $cartItems in core/data.php. Type tabs, quantity and delete work through js/app.js.
 */
require_once __DIR__ . '/../core/auth.php';
require_once __DIR__ . '/../core/cart.php';
$cartItems      = is_logged_in() ? cart_items(current_user()['id']) : [];
$cartTotalItems = count($cartItems);
?>
<aside id="cart" class="cart" aria-label="My Cart" data-csrf="<?= escape_html(csrf_token()) ?>" data-endpoint="<?= escape_html(url('pages/products/cart-action.php')) ?>">
  <a class="cart-backdrop" href="#close" aria-label="Close cart"></a>
  <div class="cart-panel">
    <header>My Cart <small>| <span data-cart-count><?= $cartTotalItems ?></span> items</small></header>

    <div class="cart-tabs" role="tablist" aria-label="Filter by pet type">
      <button type="button" class="active" data-cart-filter="all" role="tab" aria-selected="true">All type</button>
      <button type="button" data-cart-filter="dog" role="tab" aria-selected="false">Dog recipe</button>
      <button type="button" data-cart-filter="cat" role="tab" aria-selected="false">Cat recipe</button>
    </div>

    <div class="cart-list">
      <?php foreach ($cartItems as $item): ?>
      <?php $itemPet = stripos($item['category'], 'cat') !== false ? 'cat' : 'dog'; ?>
      <div class="cart-item" data-pet="<?= $itemPet ?>" data-cart-id="<?= (int) $item['cart_id'] ?>">
        <label class="cart-select"><input type="checkbox" aria-label="Select <?= escape_html($item['name']) ?>"><span></span></label>
        <img src="<?= url('images/' . $item['image']) ?>" alt="<?= escape_html($item['name']) ?>">
        <div class="cart-info">
          <div class="cart-main">
            <span class="tag"><?= escape_html($item['category']) ?></span>
            <p><?= escape_html($item['name']) ?></p>
          </div>
          <strong class="cart-price"><?= format_rupiah($item['price']) ?></strong>
          <div class="cart-controls">
            <button type="button" class="cart-trash" data-cart-remove aria-label="Remove item"><?= ui_icon('trash') ?></button>
            <span class="qty-box">
              <button type="button" data-cart-qty="1" aria-label="Increase quantity">+</button>
              <span data-cart-qty-value><?= (int) $item['quantity'] ?></span>
              <button type="button" data-cart-qty="-1" aria-label="Decrease quantity">−</button>
            </span>
          </div>
        </div>
      </div>
      <?php endforeach; ?>
      <p class="cart-empty" hidden>Your cart is empty.</p>
    </div>

    <footer>
      <a class="btn btn-green" href="<?= url('pages/products/checkout-products.php') ?>">Checkout</a>
      <a class="btn btn-brown" href="#close">Close</a>
    </footer>
  </div>
</aside>
