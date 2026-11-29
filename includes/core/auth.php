<?php
/**
 * Login / sign-up helpers, backed by the MySQL tables `users` and `pets` (NEW file).
 * Every function returns the same array shape the pages already use:
 *   ['id', 'username', 'email', 'address', 'phone', 'password_hash', 'avatar', 'pet' => [...]]
 * Needs includes/core/db-config.php to be set up (check with db-test.php).
 */
require_once __DIR__ . '/bootstrap.php';
require_once __DIR__ . '/account.php';
require_once __DIR__ . '/database.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/** Photo file name from the database, or '' when it is only the placeholder (then a paw icon is shown). */
function auth_photo_file($value, string $placeholder): string
{
    $value = trim((string) $value);
    return ($value === '' || $value === $placeholder) ? '' : $value;
}

/** Empty pet record (used when the account has no pet yet). */
function auth_empty_pet(): array
{
    return ['id' => 0, 'name' => '', 'birth_date' => '', 'type' => 'Cat', 'size' => 'Small (< 5kg)', 'allergies' => [], 'avatar' => ''];
}

/** Turn a `users` row (+ the first row of `pets`) into the array used by the pages. */
function auth_format_user(array $row): array
{
    $pet = auth_empty_pet();
    $statement = db()->prepare('SELECT * FROM pets WHERE user_id = ? ORDER BY id LIMIT 1');
    $statement->execute([(int) $row['id']]);
    if ($petRow = $statement->fetch()) {
        $birth     = !empty($petRow['birth_date']) ? DateTimeImmutable::createFromFormat('!Y-m-d', $petRow['birth_date']) : false;
        $allergies = json_decode((string) ($petRow['allergies'] ?? ''), true);
        $pet = [
            'id'         => (int) $petRow['id'],
            'name'       => (string) $petRow['name'],
            'birth_date' => $birth ? $birth->format('m/d/Y') : '',
            'type'       => ucfirst((string) $petRow['pet_type']),
            'size'       => (string) ($petRow['size_category'] ?? ''),
            'allergies'  => is_array($allergies) ? array_values($allergies) : [],
            'avatar'     => auth_photo_file($petRow['photo_url'] ?? '', 'default_pet.png'),
        ];
    }
    return [
        'id'            => (int) $row['id'],
        'username'      => (string) $row['username'],
        'email'         => (string) $row['email'],
        'address'       => (string) ($row['home_address'] ?? ''),
        'phone'         => (string) ($row['phone_number'] ?? ''),
        'password_hash' => (string) $row['password'],
        'role'          => (string) ($row['role'] ?? 'client'),
        'avatar'        => auth_photo_file($row['avatar_url'] ?? '', 'default_user.png'),
        'pet'           => $pet,
    ];
}

function auth_find_by_username(string $username): ?array
{
    $statement = db()->prepare('SELECT * FROM users WHERE username = ? LIMIT 1');
    $statement->execute([trim($username)]);
    $row = $statement->fetch();
    return $row ? auth_format_user($row) : null;
}

function auth_find_by_id(int $id): ?array
{
    $statement = db()->prepare('SELECT * FROM users WHERE id = ? LIMIT 1');
    $statement->execute([$id]);
    $row = $statement->fetch();
    return $row ? auth_format_user($row) : null;
}

/** True when another account already uses this email ($exceptUserId = the account being edited). */
function auth_email_taken(string $email, int $exceptUserId = 0): bool
{
    $statement = db()->prepare('SELECT COUNT(*) FROM users WHERE email = ? AND id <> ?');
    $statement->execute([$email, $exceptUserId]);
    return (int) $statement->fetchColumn() > 0;
}

/** Insert a new client account. Returns the new user id, or 0 when the email already exists. */
function auth_create_user(string $username, string $email, string $address, string $passwordHash): int
{
    try {
        $statement = db()->prepare('INSERT INTO users (username, email, password, home_address) VALUES (?, ?, ?, ?)');
        $statement->execute([$username, $email, $passwordHash, $address]);
        return (int) db()->lastInsertId();
    } catch (PDOException $exception) {
        if ($exception->getCode() === '23000') {   // duplicate email (unique key)
            return 0;
        }
        throw $exception;
    }
}

/** Save the "Personal Information" form. $passwordHash = null keeps the old password. */
function auth_update_user(int $id, string $email, string $phone, string $address, ?string $passwordHash): void
{
    $sql    = 'UPDATE users SET email = ?, phone_number = ?, home_address = ?';
    $values = [$email, $phone === '' ? null : $phone, $address];
    if ($passwordHash !== null) {
        $sql     .= ', password = ?';
        $values[] = $passwordHash;
    }
    $values[] = $id;
    db()->prepare($sql . ' WHERE id = ?')->execute($values);
}

/**
 * Save the "Pet Information" form: updates the pet when it exists, otherwise adds it.
 * $pet = ['id', 'name', 'birth_date' (Y-m-d or null), 'type' (Cat|Dog), 'size', 'allergies' (array)]
 */
function auth_save_pet(int $userId, array $pet): void
{
    $values = [
        $pet['name'],
        $pet['birth_date'],
        strtolower($pet['type']) === 'dog' ? 'dog' : 'cat',
        $pet['size'] === '' ? null : $pet['size'],
        json_encode(array_values($pet['allergies']), JSON_UNESCAPED_UNICODE),
    ];
    if (!empty($pet['id'])) {
        $values[] = (int) $pet['id'];
        $values[] = $userId;
        db()->prepare('UPDATE pets SET name = ?, birth_date = ?, pet_type = ?, size_category = ?, allergies = ? WHERE id = ? AND user_id = ?')->execute($values);
    } else {
        array_unshift($values, $userId);
        db()->prepare('INSERT INTO pets (user_id, name, birth_date, pet_type, size_category, allergies) VALUES (?, ?, ?, ?, ?, ?)')->execute($values);
    }
}

function current_user(): ?array
{
    static $cache = [];
    $id = (int) ($_SESSION['auth_user_id'] ?? 0);
    if ($id === 0) {
        return null;
    }
    if (!array_key_exists($id, $cache)) {
        $cache[$id] = auth_find_by_id($id);
    }
    return $cache[$id];
}

function is_logged_in(): bool
{
    return current_user() !== null;
}

function redirect_to(string $path): void
{
    header('Location: ' . url($path));
    exit;
}

/** Put this at the top of every page that needs an account. Not logged in => login page. */
function require_login(): void
{
    if (!is_logged_in()) {
        redirect_to('login.php');
    }
}

/** For the admin pages: only accounts whose `role` is admin in the users table may enter. */
function require_admin(): void
{
    require_login();
    if (current_user()['role'] !== 'admin') {
        http_response_code(403);
        exit('Admin only.');
    }
}

/** Where an account lands after login: admins in the admin area, everybody else on the homepage. */
function auth_home_path(array $user): string
{
    return ($user['role'] ?? 'client') === 'admin' ? 'admin/hotel-booking.php' : 'index.php';
}

function login_user(array $user, bool $remember = false): void
{
    session_regenerate_id(true);
    $_SESSION['auth_user_id'] = (int) $user['id'];
    if ($remember) {
        setcookie(session_name(), session_id(), time() + 60 * 60 * 24 * 30, '/', '', false, true);
    }
}

function logout_user(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $cookie = session_get_cookie_params();
        setcookie(session_name(), '', time() - 3600, $cookie['path'], $cookie['domain'], $cookie['secure'], $cookie['httponly']);
    }
    session_destroy();
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(16));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . escape_html(csrf_token()) . '">';
}

function csrf_valid(): bool
{
    return isset($_POST['csrf'], $_SESSION['csrf']) && hash_equals($_SESSION['csrf'], (string) $_POST['csrf']);
}
