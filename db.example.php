<?php
// db.example.php
// このファイルはDB接続設定の見本です（GitHubで共有してよいファイルです）。
// 実際に使うときは db.php にコピーし、利用する環境のDB情報を入力してください。
// db.php にはパスワードなどが入るため、Gitへコミットしないでください。

$host = 'localhost';
$dbname = 'your_database_name';
$user = 'your_user_name';
$password = ''; // 見本には実際のパスワードを書きません。

try {
    $pdo = new PDO(
        "mysql:host={$host};dbname={$dbname};charset=utf8mb4",
        $user,
        $password
    );

    // SQL実行時に問題があれば例外を発生させ、学習中でも原因を確認しやすくします。
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    error_log('Database connection error: ' . $e->getMessage());
    exit('データベースへの接続に失敗しました。時間をおいて再度お試しください。');
}
