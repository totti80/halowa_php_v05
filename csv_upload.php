<?php
date_default_timezone_set('Asia/Tokyo');
?>
<!DOCTYPE html>
<html lang="ja">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>求人CSV取込 | ハロワマッチャー PHP版</title>
  <link rel="stylesheet" href="style.css">
</head>
<body>
  <header class="app-header">
    <div class="container">
      <p class="eyebrow">CSV IMPORT</p>
      <h1>求人CSV取込 <span>PHP版</span></h1>
      <p>求人CSVをMySQLに保存します。</p>
    </div>
  </header>

  <main class="container">
    <section class="card">
      <h2>求人CSVをアップロード</h2>
      <p>ハローワーク求人CSVを選択して、jobsテーブルに保存します。</p>

      <form action="csv_import.php" method="post" enctype="multipart/form-data">
        <div class="file-row">
          <input type="file" name="csv_file" accept=".csv" required>
          <button type="submit" class="button primary">CSVを取り込む</button>
        </div>
      </form>

      <p style="margin-top: 20px;">
        <a href="index.php">トップへ戻る</a>
      </p>
    </section>
  </main>

  <footer>
    <div class="container">ハロワマッチャー PHP版 — 学習用マッチング支援アプリ</div>
  </footer>
</body>
</html>