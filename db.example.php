<?php
$host = 'データベースホスト名';
$dbname = 'データベース名';
$user = 'データベースユーザー名';
$password = 'データベースパスワード';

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