<?php

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require_once __DIR__ . '/db.php';

function readRequiredValue($label) {
    fwrite(STDOUT, $label . ': ');
    $value = fgets(STDIN);
    return $value === false ? '' : trim($value);
}

function readPassword($label) {
    if (!function_exists('shell_exec')) {
        fwrite(STDERR, "パスワードを非表示で入力できない環境です。\n");
        exit(1);
    }

    if (DIRECTORY_SEPARATOR === '\\') {
        fwrite(STDOUT, $label . PHP_EOL);
        $command = 'powershell.exe -NoProfile -Command "$secure = Read-Host Password -AsSecureString; $pointer = [Runtime.InteropServices.Marshal]::SecureStringToBSTR($secure); try { [Runtime.InteropServices.Marshal]::PtrToStringBSTR($pointer) } finally { [Runtime.InteropServices.Marshal]::ZeroFreeBSTR($pointer) }"';
        $value = shell_exec($command);
    } else {
        fwrite(STDOUT, $label . ': ');
        shell_exec('stty -echo');
        $value = fgets(STDIN);
        shell_exec('stty echo');
        fwrite(STDOUT, PHP_EOL);
    }

    return $value === false ? '' : rtrim($value, "\r\n");
}

$name = readRequiredValue('表示名');
$email = readRequiredValue('メールアドレス');
$password = readPassword('パスワード');
$passwordConfirmation = readPassword('パスワード（確認）');

if ($name === '' || mb_strlen($name, 'UTF-8') > 100) {
    fwrite(STDERR, "表示名は1文字以上100文字以内で入力してください。\n");
    exit(1);
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 255) {
    fwrite(STDERR, "有効なメールアドレスを入力してください。\n");
    exit(1);
}

if (strlen($password) < 12) {
    fwrite(STDERR, "パスワードは12文字以上で入力してください。\n");
    exit(1);
}

if (!hash_equals($password, $passwordConfirmation)) {
    fwrite(STDERR, "確認用パスワードが一致しません。\n");
    exit(1);
}

try {
    $checkStmt = $pdo->prepare('SELECT id FROM users WHERE email = :email LIMIT 1');
    $checkStmt->execute(['email' => $email]);

    if ($checkStmt->fetch()) {
        fwrite(STDERR, "このメールアドレスは既に登録されています。\n");
        exit(1);
    }

    $passwordHash = password_hash($password, PASSWORD_DEFAULT);
    if ($passwordHash === false) {
        throw new RuntimeException('Password hashing failed.');
    }

    $insertStmt = $pdo->prepare('
        INSERT INTO users (name, email, password_hash)
        VALUES (:name, :email, :password_hash)
    ');
    $insertStmt->execute([
        'name' => $name,
        'email' => $email,
        'password_hash' => $passwordHash,
    ]);

    fwrite(STDOUT, '初期ユーザーを作成しました。ユーザーID: ' . $pdo->lastInsertId() . PHP_EOL);
} catch (PDOException $e) {
    error_log('Initial user database error: ' . $e->getMessage());
    fwrite(STDERR, "初期ユーザーを作成できませんでした。詳細はサーバーログを確認してください。\n");
    exit(1);
} catch (Throwable $e) {
    error_log('Initial user creation error: ' . $e->getMessage());
    fwrite(STDERR, "初期ユーザーを作成できませんでした。詳細はサーバーログを確認してください。\n");
    exit(1);
}
