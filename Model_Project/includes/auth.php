<?php
declare(strict_types=1);

function current_user(): ?array
{
    return isset($_SESSION['user']) && is_array($_SESSION['user']) ? $_SESSION['user'] : null;
}

function current_admin(): ?array
{
    return isset($_SESSION['admin']) && is_array($_SESSION['admin']) ? $_SESSION['admin'] : null;
}

function is_user_logged_in(): bool
{
    return current_user() !== null;
}

function is_admin_logged_in(): bool
{
    return current_admin() !== null;
}

function login_user(array $user): void
{
    session_regenerate_id(true);
    $_SESSION['user'] = [
        'id' => (int) $user['id'],
        'role' => $user['role'],
        'name' => $user['name'],
        'email' => $user['email'],
    ];
    unset($_SESSION['admin']);
}

function login_admin(array $admin): void
{
    session_regenerate_id(true);
    $_SESSION['admin'] = [
        'id' => (int) $admin['id'],
        'username' => $admin['username'],
        'email' => $admin['email'],
    ];
    unset($_SESSION['user']);
}

function logout_all(): void
{
    $_SESSION = [];

    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], (bool) $params['secure'], (bool) $params['httponly']);
    }

    session_destroy();
}

function user_dashboard_path(string $role): string
{
    return $role === 'agency' ? 'agency/dashboard.php' : 'model/dashboard.php';
}

function require_login(?string $role = null): void
{
    $user = current_user();

    if (!$user) {
        set_flash('warning', 'Please login to continue.');
        redirect('login.php');
    }

    if ($role !== null && $user['role'] !== $role) {
        set_flash('danger', 'You do not have permission to access that page.');
        redirect(user_dashboard_path($user['role']));
    }
}

function require_admin(): void
{
    if (!is_admin_logged_in()) {
        set_flash('warning', 'Please login as admin to continue.');
        redirect('admin/login.php');
    }
}
