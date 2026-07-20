<?php

require_once __DIR__ . '/functions.php';

if (session_status() === PHP_SESSION_NONE) {
    $isHttps = !empty($_SERVER['HTTPS']) && strtolower((string)$_SERVER['HTTPS']) !== 'off';

    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);

    session_start();
}

function currentUserId() {
    $userId = $_SESSION['user_id'] ?? null;

    if (filter_var($userId, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) === false) {
        return null;
    }

    return (int)$userId;
}

function currentUserName() {
    $userName = $_SESSION['user_name'] ?? null;

    return is_string($userName) && $userName !== '' ? $userName : null;
}

function requireLogin() {
    if (currentUserId() === null) {
        redirect('login.php');
    }
}
