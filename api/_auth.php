<?php
declare(strict_types=1);

require_once __DIR__ . '/_db.php';

$isHttps = !empty($_SERVER['HTTPS']) &&
    $_SERVER['HTTPS'] !== 'off';

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_set_cookie_params([
        'httponly' => true,
        'secure' => $isHttps,
        'samesite' => 'Lax',
        'path' => '/'
    ]);

    session_start();
}

function current_user(): ?array
{
    return $_SESSION['user'] ?? null;
}

function require_login(): array
{
    $user = current_user();

    if (!$user) {
        json_out([
            'error' => 'Authentication required'
        ], 401);
    }

    return $user;
}

function require_role(string $role): array
{
    $user = require_login();

    if (($user['role'] ?? '') !== $role) {
        json_out([
            'error' => 'You do not have permission to perform this action'
        ], 403);
    }

    return $user;
}

function require_officer(): array
{
    return require_role('Records Officer');
}

function require_staff(): array
{
    return require_role('Office Staff');
}