<?php
/** Sign up page ("Get Started Now"). After confirming, the visitor goes back to the login page. */
$pageTitle = 'Sign up';
require_once __DIR__ . '/includes/core/auth.php';

if (is_logged_in()) {
    redirect_to('index.php');
}

$errors = [];
$old    = ['username' => '', 'email' => '', 'address' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($old as $key => $unused) {
        $old[$key] = trim((string) ($_POST[$key] ?? ''));
    }
    $password = (string) ($_POST['password'] ?? '');
    $confirm  = (string) ($_POST['confirm_password'] ?? '');

    if (!csrf_valid()) {
        $errors[] = 'Your session expired. Please try again.';
    }
    if (!preg_match('/^[A-Za-z0-9_.-]{3,30}$/', $old['username'])) {
        $errors[] = 'Username must be 3-30 characters (letters, numbers, . _ -).';
    } elseif (auth_find_by_username($old['username'])) {
        $errors[] = 'That username is already taken.';
    }
    if (!filter_var($old['email'], FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Please enter a valid email address.';
    } elseif (auth_email_taken($old['email'])) {
        $errors[] = 'That email is already registered.';
    }
    if ($old['address'] === '') {
        $errors[] = 'Please enter your home address.';
    }
    if (strlen($password) < 8) {
        $errors[] = 'Password must be at least 8 characters.';
    } elseif ($password !== $confirm) {
        $errors[] = 'Passwords do not match.';
    }

    if (!$errors) {
        $saved = auth_save_user([
            'username'      => $old['username'],
            'email'         => $old['email'],
            'address'       => $old['address'],
            'phone'         => '',
            'password_hash' => password_hash($password, PASSWORD_DEFAULT),
            'avatar'        => '',
            'pet'           => auth_empty_pet(),
        ]);
        if ($saved) {
            redirect_to('login.php?registered=1');
        }
        $errors[] = 'Could not save your account. Please try again.';
    }
}

require PROJECT_ROOT . '/includes/layouts/auth/header.php';
?>
    <h1>Get Started Now</h1>
    <p class="auth-sub">Enter your details below to create<br>an account and get started</p>

    <?php if ($errors): ?>
    <ul class="auth-alert" role="alert">
      <?php foreach ($errors as $message): ?><li><?= escape_html($message) ?></li><?php endforeach; ?>
    </ul>
    <?php endif; ?>

    <form class="auth-fields" method="post" action="<?= url('signup.php') ?>" novalidate>
      <?= csrf_field() ?>
      <label class="field">
        <span>Username</span>
        <input type="text" name="username" placeholder="Enter your username" value="<?= escape_html($old['username']) ?>" autocomplete="username" required>
      </label>
      <label class="field">
        <span>Email</span>
        <input type="email" name="email" placeholder="Enter your email" value="<?= escape_html($old['email']) ?>" autocomplete="email" required>
      </label>
      <label class="field">
        <span>Home Address</span>
        <input type="text" name="address" placeholder="Enter your home address" value="<?= escape_html($old['address']) ?>" autocomplete="street-address" required>
      </label>
      <div class="field-pair">
        <label class="field">
          <span>Password</span>
          <input type="password" name="password" placeholder="Enter your password" autocomplete="new-password" required>
        </label>
        <label class="field">
          <span>Confirm password</span>
          <input type="password" name="confirm_password" placeholder="Re-enter your password" autocomplete="new-password" required>
        </label>
      </div>

      <div class="auth-buttons">
        <a class="btn auth-cancel" href="<?= url('login.php') ?>">Cancel</a>
        <button class="btn btn-green" type="submit">Confirm</button>
      </div>
    </form>

    <p class="auth-switch">Already have an account? <a class="auth-link" href="<?= url('login.php') ?>">Log in</a></p>
<?php require PROJECT_ROOT . '/includes/layouts/auth/footer.php'; ?>
