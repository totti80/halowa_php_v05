<?php
require_once __DIR__ . '/auth.php';
requireLogin();
?>

<?php
date_default_timezone_set('Asia/Tokyo');
require_once 'db.php';

$dbMessage = 'MySQLにも接続できています。';
?>
<!DOCTYPE html>
<html lang="ja">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>ハロワマッチャー PHP版</title>
  <link rel="stylesheet" href="style.css">
</head>

<body>
  <header class="app-header">
    <div class="container">
      <p class="eyebrow">MATCHING SUPPORT</p>
      <h1>ハロワマッチャー <span>PHP版</span></h1>
      <p>求人CSVをMySQLに保存し、求職者条件に合う求人を探すマッチング支援アプリ</p>
    </div>
  </header>

  <main class="container">
    <section class="card">
      <h2>開発スタート確認</h2>
      <p>PHPは動いています。</p>
      <p><?= htmlspecialchars($dbMessage, ENT_QUOTES, 'UTF-8') ?></p>
      <p>現在時刻：<?= date('Y-m-d H:i:s') ?></p>

      <p style="margin-top: 24px;">
        <a class="button primary" href="csv_upload.php">求人CSVを取り込む</a>
        <a class="button secondary" href="jobs_index.php">求人一覧を見る</a>
        <a class="button secondary" href="match_form.php">マッチングする</a>
        <a class="button secondary" href="saved_matches.php">保存済み案件を見る</a>
      </p>

      <p>
        ログイン中：<?= h(currentUserName()) ?>
      </p>

      <form method="POST" action="logout.php">
        <button type="submit">ログアウト</button>
      </form>

    </section>
  </main>

  <footer>
    <div class="container">ハロワマッチャー PHP版 — 学習用マッチング支援アプリ</div>
  </footer>
</body>

</html>