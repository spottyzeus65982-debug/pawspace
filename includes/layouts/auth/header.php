<?php
/**
 * Layout for login / sign up (left: form, right: photo).
 *   $pageTitle  string  browser tab title
 * Opens <html>, <body>, <main> and the form column; closed by layouts/auth/footer.php.
 */
require_once __DIR__ . '/../../core/auth.php';
$pageTitle = $pageTitle ?? 'Login';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= escape_html($pageTitle) ?> | Paw Space</title>
  <?php foreach (['base', 'auth'] as $stylesheet): ?>
  <link rel="stylesheet" href="<?= url('css/' . $stylesheet . '.css') ?>">
  <?php endforeach; ?>
</head>
<body class="auth-body">
<main class="auth">
  <section class="auth-form">
    <a class="auth-logo" href="<?= url('login.php') ?>">PAW SPACE <?= paw_icon() ?></a>
