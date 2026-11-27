<?php
/**
 * Account Center layout (left menu + content). Set before requiring:
 *   $pageTitle      string  browser tab title
 *   $accountActive  string  'profile' | 'calendar' | 'history'
 * Opens <html>, <body>, <aside> and <main>; closed by layouts/account/footer.php.
 * The page must be for a logged-in visitor: require_login() is called here.
 */
require_once __DIR__ . '/../../core/auth.php';
require_login();

$pageTitle     = $pageTitle ?? 'Account Center';
$accountActive = $accountActive ?? '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= escape_html($pageTitle) ?> | Paw Space</title>
  <?php foreach (['base', 'account'] as $stylesheet): ?>
  <link rel="stylesheet" href="<?= url('css/' . $stylesheet . '.css') ?>">
  <?php endforeach; ?>
</head>
<body class="account">
  <aside class="acc-sidebar">
    <a class="acc-brand" href="<?= url('index.php') ?>">PAW SPACE <?= paw_icon() ?></a>
    <p class="acc-brand-sub">Account Center</p>
    <nav aria-label="Account menu">
      <?php foreach ($accountMenu as $key => [$label, $icon, $path]): ?>
      <a class="<?= $key === $accountActive ? 'active' : '' ?>" href="<?= url($path) ?>"<?= $key === $accountActive ? ' aria-current="page"' : '' ?>><?= account_icon($icon) ?> <?= escape_html($label) ?></a>
      <?php endforeach; ?>
    </nav>
    <div class="acc-sidebar-foot">
      <a href="<?= url('index.php') ?>">← Back to home</a>
      <a href="<?= url('logout.php') ?>">Log out</a>
    </div>
  </aside>
  <main class="acc-main">
