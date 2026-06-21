<?php
date_default_timezone_set('Asia/Tokyo');
require_once 'db.php';

function h($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

$sql = '
    SELECT
        id,
        job_number,
        company_name,
        employment_type,
        job_title,
        location,
        salary,
        holidays,
        created_at
    FROM jobs
    ORDER BY id DESC
    LIMIT 100
';

$stmt = $pdo->query($sql);
$jobs = $stmt->fetchAll();

$countStmt = $pdo->query('SELECT COUNT(*) AS total FROM jobs');
$totalCount = $countStmt->fetch()['total'];
?>
<!DOCTYPE html>
<html lang="ja">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>求人一覧 | ハロワマッチャー PHP版</title>
  <link rel="stylesheet" href="style.css">
</head>
<body>
  <header class="app-header">
    <div class="container">
      <p class="eyebrow">JOB DATABASE</p>
      <h1>求人一覧 <span>PHP版</span></h1>
      <p>MySQLに保存された求人CSVデータを表示します。</p>
    </div>
  </header>

  <main class="container">
    <section class="card">
      <div class="results-header">
        <div>
          <h2>登録済み求人</h2>
          <p>最新100件を表示しています。</p>
        </div>
        <span class="count-badge"><?= h($totalCount) ?>件</span>
      </div>

      <?php if (count($jobs) === 0): ?>
        <div class="empty-state">
          まだ求人データがありません。先にCSVを取り込んでください。
        </div>
      <?php else: ?>
        <div class="saved-table-wrap">
          <table>
            <thead>
              <tr>
                <th>ID</th>
                <th>求人番号</th>
                <th>職種</th>
                <th>会社名</th>
                <th>勤務地</th>
                <th>雇用形態</th>
                <th>給与</th>
                <th>休日</th>
                <th>登録日時</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($jobs as $job): ?>
                <tr>
                  <td><?= h($job['id']) ?></td>
                  <td><?= h($job['job_number']) ?></td>
                  <td><?= h($job['job_title']) ?></td>
                  <td><?= h($job['company_name']) ?></td>
                  <td><?= h($job['location']) ?></td>
                  <td><?= h($job['employment_type']) ?></td>
                  <td><?= h($job['salary']) ?></td>
                  <td><?= h($job['holidays']) ?></td>
                  <td><?= h($job['created_at']) ?></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>

      <p style="margin-top: 24px;">
        <a class="button primary" href="csv_upload.php">求人CSVを取り込む</a>
        <a class="button secondary" href="index.php">トップへ戻る</a>
      </p>
    </section>
  </main>

  <footer>
    <div class="container">ハロワマッチャー PHP版 — 学習用マッチング支援アプリ</div>
  </footer>
</body>
</html>