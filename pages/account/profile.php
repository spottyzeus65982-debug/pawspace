<?php
/** Account Center - Profile Settings (personal information + pet information), saved in `users` and `pets`. */
$pageTitle     = 'Profile Settings';
$accountActive = 'profile';
require_once __DIR__ . '/../../includes/core/auth.php';
require_login();

$user     = current_user();
$errors   = [];
$maskDots = '**********';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $section = $_POST['section'] ?? '';
    if (!csrf_valid()) {
        $errors[] = 'Your session expired. Please try again.';
    } elseif ($section === 'personal') {
        $email    = trim((string) ($_POST['email'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');
        $newHash  = null;
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Please enter a valid email address.';
        } elseif (auth_email_taken($email, $user['id'])) {
            $errors[] = 'That email is already registered.';
        }
        if ($password !== '' && $password !== $maskDots) {
            if (strlen($password) < 8) {
                $errors[] = 'Password must be at least 8 characters.';
            } else {
                $newHash = password_hash($password, PASSWORD_DEFAULT);
            }
        }
        if (!$errors) {
            auth_update_user($user['id'], $email, trim((string) ($_POST['phone'] ?? '')), trim((string) ($_POST['address'] ?? '')), $newHash);
        }
    } elseif ($section === 'pet') {
        $petName  = trim((string) ($_POST['pet_name'] ?? ''));
        $birthRaw = trim((string) ($_POST['pet_birth_date'] ?? ''));
        $birth    = null;
        if ($petName === '') {
            $errors[] = 'Please enter your pet\'s name.';
        }
        if ($birthRaw !== '') {
            $date      = DateTimeImmutable::createFromFormat('!m/d/Y', $birthRaw);
            $dateInfo  = DateTimeImmutable::getLastErrors();
            $validDate = $date && (!$dateInfo || ($dateInfo['warning_count'] === 0 && $dateInfo['error_count'] === 0));
            if ($validDate) {
                $birth = $date->format('Y-m-d');
            } else {
                $errors[] = 'Birth date must look like mm/dd/yyyy.';
            }
        }
        if (!$errors) {
            $allergies = array_values(array_filter(array_map('trim', (array) ($_POST['allergies'] ?? [])), 'strlen'));
            auth_save_pet($user['id'], [
                'id'         => $user['pet']['id'],
                'name'       => $petName,
                'birth_date' => $birth,
                'type'       => in_array($_POST['pet_type'] ?? '', ['Cat', 'Dog'], true) ? $_POST['pet_type'] : 'Cat',
                'size'       => trim((string) ($_POST['pet_size'] ?? '')),
                'allergies'  => array_slice($allergies, 0, 20),
            ]);
        }
    }
    if (!$errors) {
        redirect_to('pages/account/profile.php?saved=1');
    }
}

$pet   = $user['pet'];
$sizes = ['Small (< 5kg)', 'Medium (5 - 15kg)', 'Large (> 15kg)'];
if ($pet['size'] !== '' && !in_array($pet['size'], $sizes, true)) {
    $sizes[] = $pet['size'];   // keep a size that was saved with different wording
}

require PROJECT_ROOT . '/includes/layouts/account/header.php';
?>
    <h1>Profile Settings</h1>
    <p class="acc-sub">Manage your account information and preferences</p>

    <?php if (!empty($_GET['saved'])): ?>
    <p class="acc-alert acc-alert--ok" role="status">Your changes have been saved.</p>
    <?php endif; ?>
    <?php if ($errors): ?>
    <ul class="acc-alert" role="alert"><?php foreach ($errors as $message): ?><li><?= escape_html($message) ?></li><?php endforeach; ?></ul>
    <?php endif; ?>

    <h2>Personal Information</h2>
    <form class="acc-card" method="post" action="<?= url('pages/account/profile.php') ?>" data-edit-form>
      <?= csrf_field() ?>
      <input type="hidden" name="section" value="personal">
      <div class="acc-avatar-wrap">
        <?= account_avatar($user['avatar'], 'Profile photo') ?>
        <button type="button" class="acc-avatar-edit" aria-label="Change profile photo"><?= account_icon('edit') ?></button>
      </div>
      <div class="acc-grid">
        <label class="acc-field"><span>Username</span>
          <input type="text" value="<?= escape_html($user['username']) ?>" readonly disabled></label>
        <label class="acc-field"><span>Email</span>
          <input type="email" name="email" value="<?= escape_html($user['email']) ?>" readonly data-editable></label>
        <label class="acc-field"><span>Password</span>
          <span class="input-icon">
            <input type="password" name="password" value="<?= $maskDots ?>" readonly data-editable autocomplete="new-password">
            <button type="button" class="eye" data-toggle-password aria-label="Show password"><?= account_icon('eye') ?></button>
          </span></label>
        <label class="acc-field"><span>Phone number</span>
          <input type="tel" name="phone" value="<?= escape_html($user['phone']) ?>" readonly data-editable></label>
        <label class="acc-field"><span>Home address</span>
          <input type="text" name="address" value="<?= escape_html($user['address']) ?>" readonly data-editable></label>
      </div>
      <div class="acc-actions">
        <button type="button" class="acc-text-btn" data-edit-toggle>Edit Profile</button>
        <button type="submit" class="btn btn-green acc-save" hidden>Save changes</button>
      </div>
    </form>

    <h2>Pet Information</h2>
    <?php // An account without a pet yet opens this form unlocked, so it can be filled in straight away. ?>
    <form class="acc-card" method="post" action="<?= url('pages/account/profile.php') ?>" data-edit-form<?= $pet['id'] ? '' : ' data-edit-auto' ?>>
      <?= csrf_field() ?>
      <input type="hidden" name="section" value="pet">
      <div class="acc-avatar-wrap">
        <?= account_avatar($pet['avatar'], 'Pet photo') ?>
        <button type="button" class="acc-avatar-edit" aria-label="Change pet photo"><?= account_icon('edit') ?></button>
      </div>
      <div class="acc-grid">
        <label class="acc-field"><span>Name</span>
          <input type="text" name="pet_name" value="<?= escape_html($pet['name']) ?>" readonly data-editable></label>
        <label class="acc-field"><span>Birth date</span>
          <input type="text" name="pet_birth_date" value="<?= escape_html($pet['birth_date']) ?>" placeholder="mm/dd/yyyy" readonly data-editable></label>
        <label class="acc-field"><span>Pet type</span>
          <span class="select-wrap">
            <select name="pet_type" disabled data-editable>
              <?php foreach (['Cat', 'Dog'] as $option): ?>
              <option<?= $pet['type'] === $option ? ' selected' : '' ?>><?= $option ?></option>
              <?php endforeach; ?>
            </select><?= account_icon('chevron-down') ?>
          </span></label>
        <label class="acc-field"><span>Pet size</span>
          <span class="select-wrap">
            <select name="pet_size" disabled data-editable>
              <?php foreach ($sizes as $option): ?>
              <option<?= $pet['size'] === $option ? ' selected' : '' ?>><?= escape_html($option) ?></option>
              <?php endforeach; ?>
            </select><?= account_icon('chevron-down') ?>
          </span></label>
      </div>

      <div class="acc-field acc-allergies">
        <span>Allergies</span>
        <div class="acc-tags" data-tags>
          <?php foreach ($pet['allergies'] as $allergy): ?>
          <span class="acc-chip"><?= escape_html($allergy) ?>
            <button type="button" data-tag-remove aria-label="Remove <?= escape_html($allergy) ?>"><?= account_icon('x') ?></button>
            <input type="hidden" name="allergies[]" value="<?= escape_html($allergy) ?>"></span>
          <?php endforeach; ?>
          <button type="button" class="acc-chip acc-chip--add" data-tag-add>Add tags <?= account_icon('plus') ?></button>
        </div>
      </div>
      <div class="acc-actions">
        <button type="button" class="acc-text-btn" data-edit-toggle>Edit Profile</button>
        <button type="submit" class="btn btn-green acc-save" hidden>Save changes</button>
      </div>
    </form>
<?php require PROJECT_ROOT . '/includes/layouts/account/footer.php'; ?>
