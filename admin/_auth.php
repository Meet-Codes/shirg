<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/db.php';

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_set_cookie_params([
        'httponly' => true,
        'samesite' => 'Lax',
        'path' => '/',
    ]);
    session_start();
}

function sgmcEsc(string $val): string
{
    return htmlspecialchars($val, ENT_QUOTES, 'UTF-8');
}

function sgmcCsrfToken(): string
{
    if (empty($_SESSION['sgmc_csrf']) || !is_string($_SESSION['sgmc_csrf'])) {
        $_SESSION['sgmc_csrf'] = bin2hex(random_bytes(24));
    }
    return $_SESSION['sgmc_csrf'];
}

function sgmcVerifyCsrf(): bool
{
    $token = (string) ($_POST['csrf_token'] ?? '');
    $expected = (string) ($_SESSION['sgmc_csrf'] ?? '');
    return $token !== '' && $expected !== '' && hash_equals($expected, $token);
}

function sgmcIsAdminLoggedIn(): bool
{
    return !empty($_SESSION['sgmc_admin_id']) && !empty($_SESSION['sgmc_admin_user']);
}

function sgmcRequireAdmin(): void
{
    if (!sgmcIsAdminLoggedIn()) {
        header('Location: login.php');
        exit;
    }
}

function sgmcAdminUser(): string
{
    return (string) ($_SESSION['sgmc_admin_user'] ?? 'admin');
}
