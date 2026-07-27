<?php

require_once __DIR__ . '/auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('register.php', 303);
}

$name = trim((string)($_POST['name'] ?? ''));
$email = trim((string)($_POST['email'] ?? ''));
$password = (string)($_POST['password'] ?? '');
$passwordConfirmation = (string)($_POST['password_confirmation'] ?? '');
$submittedToken = (string)($_POST['csrf_token'] ?? '');
$sessionToken = (string)($_SESSION['register_csrf_token'] ?? '');

$errors = [];

if ($sessionToken === '' || $submittedToken === '' || !hash_equals($sessionToken, $submittedToken)) {
    $errors[] = '送信内容を確認できませんでした。もう一度お試しください。';
}
if ($name === '') {
    $errors[] = '表示名を入力してください。';
}
if ($email === '') {
    $errors[] = 'メールアドレスを入力してください。';
} elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $errors[] = 'メールアドレスの形式を確認してください。';
}
$passwordLength = function_exists('mb_strlen')
    ? mb_strlen($password, 'UTF-8')
    : preg_match_all('/./us', $password, $unusedMatches);

if ($passwordLength === false || $passwordLength < 12) {
    $errors[] = 'パスワードは12文字以上で入力してください。';
}
if ($password !== $passwordConfirmation) {
    $errors[] = 'パスワードとパスワード確認が一致しません。';
}

function backToRegister($errors, $name, $email) {
    $_SESSION['register_errors'] = $errors;
    $_SESSION['register_old'] = ['name' => $name, 'email' => $email];
    redirect('register.php', 303);
}

if ($errors) {
    backToRegister($errors, $name, $email);
}

require_once __DIR__ . '/db.php';

try {
    $stmt = $pdo->prepare('SELECT id FROM users WHERE email = :email LIMIT 1');
    $stmt->execute(['email' => $email]);

    if ($stmt->fetch()) {
        backToRegister(['この内容では登録できません。入力内容をご確認ください。'], $name, $email);
    }

    $passwordHash = password_hash($password, PASSWORD_DEFAULT);
    if ($passwordHash === false) {
        throw new RuntimeException('Password hashing failed.');
    }

    $stmt = $pdo->prepare('
        INSERT INTO users (name, email, password_hash, created_at)
        VALUES (:name, :email, :password_hash, NOW())
    ');
    $stmt->execute([
        'name' => $name,
        'email' => $email,
        'password_hash' => $passwordHash,
    ]);
} catch (PDOException $e) {
    error_log('Registration database error: ' . $e->getMessage());
    backToRegister(['登録を完了できませんでした。入力内容をご確認ください。'], $name, $email);
} catch (Throwable $e) {
    error_log('Registration error: ' . $e->getMessage());
    backToRegister(['登録を完了できませんでした。時間をおいてもう一度お試しください。'], $name, $email);
}

unset($_SESSION['register_csrf_token'], $_SESSION['register_errors'], $_SESSION['register_old']);
redirect('login.php?registered=1', 303);
