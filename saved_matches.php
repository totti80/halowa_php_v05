<?php
date_default_timezone_set('Asia/Tokyo');
require_once 'db.php';

function h($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

$sql = '
    SELECT
        matches.id,
        seekers.name AS seeker_name,
        seekers.desired_job,
        seekers.desired_location,
        jobs.job_title,
        jobs.company_name,
        jobs.location,
        matches.score,
        matches.status,
        matches.created_at
    FROM matches
    INNER JOIN seekers ON matches.seeker_id = seekers.id
    INNER JOIN jobs ON matches.job_id = jobs.id
    ORDER BY matches.id DESC
    LIMIT 100
';

$stmt = $pdo->query($sql);
$matches = $stmt->fetchAll();

$countStmt = $pdo->query('SELECT COUNT(*) AS total FROM matches');
$totalCount = $countStmt->fetch()['total'];

$deleteMessage = '';
if (($_GET['deleted'] ?? '') === 'one') {
    $deleteMessage = '保存済み案件を1件削除しました。';
} elseif (($_GET['deleted'] ?? '') === 'all') {
    $deleteMessage = '保存済み案件をすべて削除しました。';
}
?>
<!DOCTYPE html>
<html lang="ja">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>保存済み案件 | ハロワマッチャー PHP版</title>
  <link rel="stylesheet" href="style.css?v=<?= h(filemtime(__DIR__ . '/style.css')) ?>">
</head>
<body>
  <header class="app-header">
    <div class="container">
      <p class="eyebrow">SAVED MATCHES</p>
      <h1>保存済み案件 <span>PHP版</span></h1>
      <p>MySQLに保存したマッチング案件を一覧表示します。</p>
    </div>
  </header>

  <main class="container">
    <section class="card">
      <div class="results-header">
        <div>
          <h2>保存済み案件一覧</h2>
          <p>最新100件を表示しています。</p>
        </div>
        <span class="count-badge"><?= h($totalCount) ?>件</span>
      </div>

      <?php if ($deleteMessage !== ''): ?>
        <p class="message"><?= h($deleteMessage) ?></p>
      <?php endif; ?>

      <?php if ((int)$totalCount > 0): ?>
        <div class="delete-all-row">
          <form action="match_delete.php" method="post" onsubmit="return confirm('保存済み案件をすべて削除します。元に戻せません。よろしいですか？');">
            <input type="hidden" name="action" value="delete_all">
            <button type="submit" class="button danger">保存済み案件を全件削除</button>
          </form>
        </div>
      <?php endif; ?>

      <?php if (count($matches) === 0): ?>
        <div class="empty-state">
          保存済み案件はまだありません。
        </div>
      <?php else: ?>
        <div class="saved-table-wrap">
          <table>
            <thead>
              <tr>
                <th>ID</th>
                <th>求職者</th>
                <th>希望職種</th>
                <th>希望勤務地</th>
                <th>求人職種</th>
                <th>会社名</th>
                <th>勤務地</th>
                <th>マッチ度</th>
                <th>ステータス</th>
                <th>保存日時</th>
                <th>操作</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($matches as $match): ?>
                <tr>
                  <td><?= h($match['id']) ?></td>
                  <td><?= h($match['seeker_name']) ?></td>
                  <td><?= h($match['desired_job']) ?></td>
                  <td><?= h($match['desired_location']) ?></td>
                  <td><?= h($match['job_title']) ?></td>
                  <td><?= h($match['company_name']) ?></td>
                  <td><?= h($match['location']) ?></td>
                  <td><?= h($match['score']) ?>点</td>
                  <td><?= h($match['status']) ?></td>
                  <td><?= h($match['created_at']) ?></td>
                  <td>
                    <form action="match_delete.php" method="post" onsubmit="return confirm('この保存済み案件を削除します。よろしいですか？');">
                      <input type="hidden" name="action" value="delete_one">
                      <input type="hidden" name="match_id" value="<?= h($match['id']) ?>">
                      <button type="submit" class="button danger">削除</button>
                    </form>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>

      <p style="margin-top: 24px;">
        <a class="button primary" href="match_form.php">マッチングする</a>
        <a class="button secondary" href="jobs_index.php">求人一覧を見る</a>
        <a href="index.php" style="margin-left: 12px;">トップへ戻る</a>
      </p>
    </section>
  </main>

  <footer>
    <div class="container">ハロワマッチャー PHP版 — 学習用マッチング支援アプリ</div>
  </footer>
</body>
</html>
