<?php

$hostName = $_SERVER['HTTP_HOST'] ?? '';

$isLocal = PHP_SAPI === 'cli'
    || in_array($hostName, [
        'localhost',
        '127.0.0.1',
    ], true);

$configFile = $isLocal
    ? __DIR__ . '/db.local.test.php'
    : __DIR__ . '/db.sakura.php';

if (!file_exists($configFile)) {
    error_log('DB config file not found: ' . $configFile);
    exit('データベース設定を読み込めませんでした。');
}

$config = require $configFile;

try {
    $pdo = new PDO(
        sprintf(
            'mysql:host=%s;dbname=%s;charset=utf8mb4',
            $config['host'],
            $config['dbname']
        ),
        $config['user'],
        $config['password'],
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]
    );
} catch (PDOException $e) {
    error_log('Database connection error: ' . $e->getMessage());
    exit('データベースへの接続に失敗しました。');
}
