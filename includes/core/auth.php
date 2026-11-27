<?php
/**
 * Login / sign-up helpers (NEW file - nothing existing was changed for this).
 *
 * Accounts are kept in storage/users.json so sign up really works without a database.
 * When a database is available, only auth_load_users() and auth_save_user() need to be replaced.
 * Demo account that always exists:  username Stella  |  email Stella_Marine@gmail.com  |  password paw12345
 */
require_once __DIR__ . '/bootstrap.php';
require_once __DIR__ . '/account.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

const AUTH_USERS_FILE = PROJECT_ROOT . '/storage/users.json';

/** Demo account (matches the Account Center design). */
function auth_seed_user(): array
{
    return [
        'username'      => 'Stella',
        'email'         => 'Stella_Marine@gmail.com',
        'address'       => 'Jl.Redroad Komp.Dior No.8B',
        'phone'         => '0877-3456-0011',
        'password_hash' => password_hash('paw12345', PASSWORD_BCRYPT, ['cost' => 4]),
        'avatar'        => 'profile-user.jpg',
        'pet'           => [
            'name'       => 'Winny',
            'birth_date' => '02/10/2023',
            'type'       => 'Cat',
            'size'       => 'Small (< 5kg)',
            'allergies'  => ['Nuts', 'Alcohol wipes'],
            'avatar'     => 'profile-pet.jpg',
        ],
    ];
}

/** Empty pet record for new accounts. */
function auth_empty_pet(): array
{
    return ['name' => '', 'birth_date' => '', 'type' => 'Cat', 'size' => 'Small (< 5kg)', 'allergies' => [], 'avatar' => ''];
}

/** All accounts keyed by lower-case username (demo account + storage/users.json). */
function auth_load_users(): array
{
    static $seed = null;
    $seed = $seed ?? auth_seed_user();   // hashed once per request
    $users = [strtolower($seed['username']) => $seed];
    if (is_file(AUTH_USERS_FILE)) {
        $stored = json_decode((string) file_get_contents(AUTH_USERS_FILE), true);
        if (is_array($stored)) {
            $users = $stored + $users;   // '+' keeps numeric usernames as keys
        }
    }
    return $users;
}

/** Create or update one account in storage/users.json. */
function auth_save_user(array $user): bool
{
    $directory = dirname(AUTH_USERS_FILE);
    if (!is_dir($directory) && !mkdir($directory, 0755, true) && !is_dir($directory)) {
        return false;
    }
    if (!is_file($directory . '/.htaccess')) {
        file_put_contents($directory . '/.htaccess', "Require all denied\n");
    }
    $stored = is_file(AUTH_USERS_FILE) ? json_decode((string) file_get_contents(AUTH_USERS_FILE), true) : [];
    $stored = is_array($stored) ? $stored : [];
    $stored[strtolower($user['username'])] = $user;
    return file_put_contents(AUTH_USERS_FILE, json_encode($stored, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE), LOCK_EX) !== false;
}

function auth_find_by_username(string $username): ?array
{
    return auth_load_users()[strtolower(trim($username))] ?? null;
}

function auth_email_taken(string $email): bool
{
    foreach (auth_load_users() as $user) {
        if (strcasecmp($user['email'], $email) === 0) {
            return true;
        }
    }
    return false;
}

function is_logged_in(): bool
{
    return !empty($_SESSION['auth_user']) && auth_find_by_username($_SESSION['auth_user']) !== null;
}

function current_user(): ?array
{
    return is_logged_in() ? auth_find_by_username($_SESSION['auth_user']) : null;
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

function login_user(array $user, bool $remember = false): void
{
    session_regenerate_id(true);
    $_SESSION['auth_user'] = $user['username'];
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
