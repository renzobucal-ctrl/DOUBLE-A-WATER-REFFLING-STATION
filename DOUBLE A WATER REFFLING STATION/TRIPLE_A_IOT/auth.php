<?php

header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: SAMEORIGIN');
header('Referrer-Policy: strict-origin-when-cross-origin');

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_set_cookie_params([
        'httponly' => true,
        'secure' => isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'samesite' => 'Lax',
        'path' => '/',
    ]);
    session_start();
}

const ADMIN_USERNAME = 'Double AA';
const ADMIN_PASSWORD_HASH = '$2y$12$6iF4zLe0eYkcLj1iL4Zql.Ww9sa4bi0zWGOTV5CaCGgmfq7gYbRQ6';

function isAdminAuthenticated(): bool
{
    return ($_SESSION['admin_authenticated'] ?? false) === true;
}

function isStaffAuthenticated(): bool
{
    return ($_SESSION['staff_authenticated'] ?? false) === true
        && isset($_SESSION['staff_id']);
}

function isStaffInRole(array $roles): bool
{
    return isStaffAuthenticated()
        && in_array($_SESSION['staff_role'] ?? '', $roles, true);
}

function isCustomerAuthenticated(): bool
{
    return isset($_SESSION['customer_id'])
        && (int)$_SESSION['customer_id'] > 0
        && isset($_SESSION['user']);
}

function ensureCsrfToken(): string
{
    if (empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verifyCsrfToken(?string $token): bool
{
    return is_string($token)
        && $token !== ''
        && isset($_SESSION['csrf_token'])
        && is_string($_SESSION['csrf_token'])
        && hash_equals($_SESSION['csrf_token'], $token);
}

function isLoginLocked(string $username): bool
{
    $key = 'login_lock:' . strtolower(trim($username));
    $lockedUntil = (int)($_SESSION[$key . ':until'] ?? 0);
    return $lockedUntil > time();
}

function registerLoginFailure(string $username): string
{
    $key = 'login_lock:' . strtolower(trim($username));
    $attempts = (int)($_SESSION[$key . ':attempts'] ?? 0) + 1;
    $_SESSION[$key . ':attempts'] = $attempts;
    if ($attempts >= 5) {
        $_SESSION[$key . ':until'] = time() + 900;
        return 'Too many failed attempts. Try again in 15 minutes.';
    }
    return 'Wrong username or password.';
}

function clearLoginFailures(string $username): void
{
    $key = 'login_lock:' . strtolower(trim($username));
    unset($_SESSION[$key . ':attempts'], $_SESSION[$key . ':until']);
}

function requireDeliveryAccess(): void
{
    if (!isAdminAuthenticated() && !isStaffInRole(['Delivery Rider', 'Partner Rider'])) {
        header('Location: ../Index(Login)/index.php');
        exit;
    }
}

function requireAdmin(): void
{
    if (!isAdminAuthenticated()) {
        header('Location: ../Index(Login)/index.php?login=admin');
        exit;
    }
}

function requireStaff(): void
{
    if (!isStaffAuthenticated()) {
        header('Location: ../Index(Login)/index.php');
        exit;
    }
}
