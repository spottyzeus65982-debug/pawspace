<?php
/** Called by js/auth-account.js: turns one reminder (or all, id=all) on or off in `calendar_reminders`. */
require_once __DIR__ . '/../../includes/core/auth.php';

header('Content-Type: application/json; charset=utf-8');
$user = current_user();
if (!$user || $_SERVER['REQUEST_METHOD'] !== 'POST' || !csrf_valid()) {
    http_response_code(403);
    echo json_encode(['ok' => false]);
    exit;
}

$active = !empty($_POST['active']) ? 1 : 0;
$id     = (string) ($_POST['id'] ?? '');
if ($id === 'all') {
    $statement = db()->prepare('UPDATE calendar_reminders SET is_active = ? WHERE user_id = ?');
    $statement->execute([$active, $user['id']]);
} elseif (ctype_digit($id)) {
    $statement = db()->prepare('UPDATE calendar_reminders SET is_active = ? WHERE reminder_id = ? AND user_id = ?');
    $statement->execute([$active, (int) $id, $user['id']]);
} else {
    http_response_code(400);
    echo json_encode(['ok' => false]);
    exit;
}
echo json_encode(['ok' => true]);
