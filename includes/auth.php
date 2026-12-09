<?php

declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {

    ini_set('session.use_strict_mode', '1');

    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'httponly' => true,
        'secure' => !empty($_SERVER['HTTPS'])
            && $_SERVER['HTTPS'] !== 'off',
        'samesite' => 'Lax'
    ]);

    session_start();
}

function isLoggedIn(): bool
{
    return isset($_SESSION['user_id']);
}


function requireLogin(): void
{
    if (!isLoggedIn()) {
        header('Location: /login.php');
        exit;
    }

    require_once __DIR__ . '/../config/database.php';

    // The database connection may already exist
    // in the global scope.

    if (!isset($pdo)) {
        $pdo = $GLOBALS['pdo'] ?? null;
    }

    if (!$pdo instanceof PDO) {
        require __DIR__ . '/../config/database.php';
    }

    $stmt = $pdo->prepare("
        SELECT id, name, email, role, is_active
        FROM users
        WHERE id = ?
        LIMIT 1
    ");

    $stmt->execute([
        (int) $_SESSION['user_id']
    ]);

    $user = $stmt->fetch();

    if (!$user || !$user['is_active']) {

        $_SESSION = [];

        session_destroy();

        header('Location: /login.php');
        exit;
    }

    $_SESSION['name'] = $user['name'];
    $_SESSION['email'] = $user['email'];
    $_SESSION['role'] = $user['role'];
}


function requireRole(string $role): void
{
    requireLogin();

    if (($_SESSION['role'] ?? '') !== $role) {
        http_response_code(403);
        exit('Access denied.');
    }
}

function redirectToDashboard(): void
{
    if (($_SESSION['role'] ?? '') === 'admin') {
        header('Location: /admin/dashboard.php');
    } else {
        header('Location: /student/dashboard.php');
    }

    exit;
}

function escape(?string $value): string
{
    return htmlspecialchars(
        $value ?? '',
        ENT_QUOTES,
        'UTF-8'
    );
}

function csrfToken(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] =
            bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

function verifyCsrfToken(string $token): bool
{
    return isset($_SESSION['csrf_token'])
        && hash_equals($_SESSION['csrf_token'], $token);
}
