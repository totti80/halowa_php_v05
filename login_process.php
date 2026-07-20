<?php

require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('login.php', 303);
}

$email = trim((string)($_POST['email'] ?? ''));
$password = (string)($_POST['password'] ?? '');

if (!filter_var($email, FILTER_VALIDATE_EMAIL) || $password === '') {
    redirect('login.php?error=1', 303);
}

try {
    $stmt = $pdo->prepare('
        SELECT id, name, email, password_hash
        FROM users
        WHERE email = :email
        LIMIT 1
    ');
    $stmt->execute(['email' => $email]);
    $user = $stmt->fetch();
} catch (PDOException $e) {
    error_log('Login database error: ' . $e->getMessage());
    redirect('login.php?error=1', 303);
}

if (!$user || !password_verify($password, $user['password_hash'])) {
    redirect('login.php?error=1', 303);
}

session_regenerate_id(true);
$_SESSION['user_id'] = (int)$user['id'];
$_SESSION['user_name'] = (string)$user['name'];
$_SESSION['user_email'] = (string)$user['email'];

redirect('index.php', 303);
