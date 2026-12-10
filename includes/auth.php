<?php
/** Session, login, CSRF and flash-message helpers for the admin area. */
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/helpers.php';

session_name('broadway_admin');
session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
session_start();

function is_logged_in(): bool
{
    return !empty($_SESSION['admin_id']);
}

/** Send visitors who are not signed in to the login page. */
function require_admin(): void
{
    if (!is_logged_in()) {
        header('Location: login.php');
        exit;
    }
}

/** Returns true and starts a session when the credentials are right. */
function attempt_login(string $username, string $password): bool
{
    $row = query_one('SELECT admin_id, password_hash FROM admin_users WHERE username = ?', [$username]);
    // Always run password_verify so response time does not reveal whether the user exists
    $hash = $row['password_hash'] ?? password_hash('placeholder', PASSWORD_DEFAULT);
    if ($row && password_verify($password, $hash)) {
        session_regenerate_id(true);
        $_SESSION['admin_id'] = (int)$row['admin_id'];
        $_SESSION['admin_name'] = $username;
        return true;
    }
    return false;
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

/** Stop the request if a POST does not carry the session's CSRF token. */
function csrf_check(): void
{
    $sent = $_POST['csrf'] ?? '';
    if (!is_string($sent) || !hash_equals(csrf_token(), $sent)) {
        http_response_code(400);
        exit('Invalid or expired form. Go back, refresh the page and try again.');
    }
}

function flash(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

function take_flashes(): array
{
    $all = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $all;
}
