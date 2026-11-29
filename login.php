<?php
/** Login page - the first page of the website. After a successful login the visitor goes to the homepage. */
$pageTitle = 'Login';
require_once __DIR__ . '/includes/core/auth.php';

if (is_logged_in()) {
    redirect_to(auth_home_path(current_user()));
}

$error    = '';
$username = '';
$email    = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim((string) ($_POST['username'] ?? ''));
    $email    = trim((string) ($_POST['email'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');
    $user     = auth_find_by_username($username);

    if (!csrf_valid()) {
        $error = 'Your session expired. Please try again.';
    } elseif ($username === '' || $email === '' || $password === '') {
        $error = 'Please fill in your username, email and password.';
    } elseif (!$user || strcasecmp($user['email'], $email) !== 0 || !password_verify($password, $user['password_hash'])) {
        $error = 'Username, email or password is incorrect.';
    } else {
        login_user($user, !empty($_POST['remember']));
        redirect_to(auth_home_path($user));
    }
}

require PROJECT_ROOT . '/includes/layouts/auth/header.php';
?>
    <h1>Welcome back!</h1>
    <p class="auth-sub">Pick up where you left off</p>

    <?php if (!empty($_GET['registered'])): ?>
    <p class="auth-alert auth-alert--ok" role="status">Account created. Please log in.</p>
    <?php endif; ?>
    <?php if ($error !== ''): ?>
    <p class="auth-alert" role="alert"><?= escape_html($error) ?></p>
    <?php endif; ?>

    <form class="auth-fields" method="post" action="<?= url('login.php') ?>" novalidate>
      <?= csrf_field() ?>
      <label class="field">
        <span>Username</span>
        <input type="text" name="username" placeholder="Enter your username" value="<?= escape_html($username) ?>" autocomplete="username" required>
      </label>
      <label class="field">
        <span>Email</span>
        <input type="email" name="email" placeholder="Enter your email" value="<?= escape_html($email) ?>" autocomplete="email" required>
      </label>
      <label class="field">
        <span>Password</span>
        <span class="input-icon">
          <input type="password" name="password" placeholder="Enter your password" autocomplete="current-password" required>
          <button type="button" class="eye" data-toggle-password aria-label="Show password"><?= account_icon('eye') ?></button>
        </span>
      </label>

      <div class="auth-row">
        <label class="check"><input type="checkbox" name="remember" value="1"> <span>Remember me</span></label>
        <a class="auth-link" href="#">Forget password?</a>
      </div>

      <button class="btn btn-green auth-submit" type="submit">Log in</button>
    </form>

    <div class="auth-or"><span>or</span></div>
    <button class="auth-google" type="button"><?= account_icon('google') ?> Continue with Google</button>

    <p class="auth-switch">Don’t have an account? <a class="auth-link" href="<?= url('signup.php') ?>">Sign up</a></p>
<?php require PROJECT_ROOT . '/includes/layouts/auth/footer.php'; ?>
