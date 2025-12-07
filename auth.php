<?php
// auth.php - session + auth helpers
session_start();

function require_login(): void {
    if (!isset($_SESSION['user_id'])) {
        header('Location: login.php');
        exit;
    }
}

function is_logged_in(): bool {
    return isset($_SESSION['user_id']);
}

function csrf_token(): string {
    if (!isset($_SESSION['_csrf'])) {
        $_SESSION['_csrf'] = bin2hex(random_bytes(24));
    }
    return $_SESSION['_csrf'];
}

function verify_csrf($token): bool {
    return isset($_SESSION['_csrf']) && hash_equals($_SESSION['_csrf'], (string)$token);
}
