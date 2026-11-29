<?php
require_once __DIR__ . '/includes/core/bootstrap.php';
require_once __DIR__ . '/includes/core/auth.php';
require_login(); // the homepage is only shown after login; visitors go to login.php first
$pageTitle = 'Home';
$showCart  = true;
$navLinks  = [
    ['Home',     url('index.php')],
    ['Services', url('index.php#services')],
    ['Products', url('index.php#products')],
    ['Reviews',  url('index.php#reviews')],
    ['About Us', url('index.php#about')],
];
require PROJECT_ROOT . '/includes/layouts/site/header.php';

render_hero(
    'home',
    'We Take Care of Your Fur Friends',
    "Top-tier grooming and cozy hotel suites under one roof. Leave your pets in loving hands while you're away or just away for the day.",
    '<a class="btn btn-green" href="#services">Our services ⌄</a>'
);
?>

<section id="services" class="container narrow">
  <h2>PAW SPACE Services</h2>
  <div class="grid cols-2">
    <div class="card service">
      <h3>✂ Paw Grooms</h3>
      <p>Professional styling, deep-cleaning baths, and full-service pet spa packages crafted to keep your dog or cat healthy, happy, and beautifully groomed.</p>
      <a class="btn btn-green" href="<?= url('pages/grooming/grooms.php') ?>">View page ›</a>
    </div>
    <div class="card service">
      <h3>🏨 Paw Hotel</h3>
      <p>Spacious suites, personal care, and round-the-clock attention: a safe, cozy home away from home where your cats and dogs can rest, play, and thrive while you're away.</p>
      <a class="btn btn-green" href="<?= url('pages/hotel/hotel.php') ?>">View page ›</a>
    </div>
  </div>
</section>

<section class="container">
  <h2>Your pet is in safe hands!</h2>
  <div class="safe-hands">
    <?= render_photo('home-cat', 'Orange kitten holding a toy mouse', 'tall-l') ?>
    <?= render_photo('home-kitten', 'White kitten being groomed', 'top-m') ?>
    <?= render_photo('home-yorkie', 'Yorkshire terrier getting a haircut', 'bot-m') ?>
    <?= render_photo('home-dachshund', 'Dachshund looking up at the camera', 'tall-r') ?>
  </div>
</section>

<section id="products" class="container">
  <h2>Our Products</h2>
  <div class="grid cols-4">
    <?php foreach ($products as $product): ?>
    <article class="product">
      <img src="<?= url('images/' . $product['image']) ?>" alt="<?= escape_html($product['name']) ?>">
      <h3><?= escape_html($product['name']) ?></h3>
      <div class="price"><span><?= format_rupiah($product['price']) ?></span><span>★ <?= (int) $product['rating'] ?></span></div>
      <button class="btn btn-green" type="button" data-add-to-cart="<?= (int) ($product['id'] ?? 0) ?>">Add to Cart</button>
    </article>
    <?php endforeach; ?>
  </div>
</section>

<section class="container">
  <div class="banner" data-banner>
    <?php foreach ($bannerSlides as $slideIndex => $slide): ?>
    <div class="banner-slide banner--<?= escape_html($slide['theme']) ?><?= $slideIndex === 0 ? ' active' : '' ?>" data-banner-slide>
      <div class="banner-text">
        <h2><span><?= escape_html($slide['lead']) ?></span> <?= escape_html($slide['title']) ?></h2>
        <p><?= escape_html($slide['text']) ?></p>
        <a class="btn" href="<?= escape_html($slide['href']) ?>"><?= escape_html($slide['button']) ?> <?= ui_icon('chevron-down') ?></a>
      </div>
      <div class="banner-photos">
        <?php foreach ($slide['photos'] as [$photoName, $photoLabel]): ?>
        <?= render_photo($photoName, $photoLabel) ?>
        <?php endforeach; ?>
        <div class="dots" role="tablist" aria-label="Banner slides">
          <?php foreach ($bannerSlides as $dotIndex => $dotSlide): ?>
          <button type="button" data-banner-dot="<?= $dotIndex ?>" class="<?= $dotIndex === $slideIndex ? 'active' : '' ?>" aria-label="Show slide <?= $dotIndex + 1 ?>"></button>
          <?php endforeach; ?>
        </div>
      </div>
    </div>
    <?php endforeach; ?>
  </div>
</section>

<section id="about" class="container">
  <div class="about">
    <?= render_photo('about-1', 'Madison Miller, founder of Paw Space') ?>
    <div class="center">
      <h2>About Us</h2>
      <p>"Paw Grooms &amp; Paw Hotel wasn't just built as a business; it was born out of pure love for my pet dog. As a dedicated dog parent, I knew how crucial it was to find groomers who lead with patience and truly feel like family. When I couldn't find a place that checked every box, I decided to build one. I created this space to offer a cozy, stress-free haven where every cat and dog receives the same royal treatment, gentle touch, and boundless affection I give my own companion every day."</p>
      <p><strong>▪ Madison Miller, 2023.</strong></p>
    </div>
    <?= render_photo('about-2', 'Small dog sitting on a sofa') ?>
  </div>
</section>

<section id="reviews" class="container">
  <p class="eyebrow">Parents Piece of Mind</p>
  <h2>What our fur parents say</h2>
  <?php foreach ($reviews as $review): ?>
  <div class="review">
    <div class="review-head">
      <div class="who">
        <span class="dot"></span>
        <div><strong><?= escape_html($review['name']) ?></strong><br><small><?= escape_html($review['role']) ?></small></div>
      </div>
      <span class="stars">★★★★★</span>
    </div>
    <p><?= escape_html($review['text']) ?></p>
  </div>
  <?php endforeach; ?>
</section>

<?php render_popup('added', 'Added To Cart', 'bag', 'An item has been added to your cart', 'Check cart', '#cart'); ?>

<?php require PROJECT_ROOT . '/includes/layouts/site/footer.php'; ?>
