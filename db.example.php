<?php
// db.example.php
// このファイルはDB接続設定の見本です。
// 実際に使うときは、このファイルを db.php にコピーして、各自のDB情報を入力してください。

$host = 'localhost';
$dbname = 'your_database_name';
$user = 'your_user_name';
$password = 'your_password';

try {
    $pdo = new PDO(
        "mysql:host={$host};dbname={$dbname};charset=utf8mb4",
        $user,
        $password
    );

    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

} catch (PDOException $e) {
    exit('DB接続エラー: ' . $e->getMessage());
}