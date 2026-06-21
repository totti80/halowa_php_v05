<?php
$host = 'mysql3116.db.sakura.ne.jp';
$dbname = 'ikeda-dev_halowa_matcher';
$user = 'ikeda-dev_halowa_matcher';
$password = 'p76vX_d6gnY-aj9';

try {
    $pdo = new PDO(
        "mysql:host={$host};dbname={$dbname};charset=utf8mb4",
        $user,
        $password
    );

    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    exit('DB接続エラー: ' . $e->getMessage());
}