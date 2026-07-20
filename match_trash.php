<?php
date_default_timezone_set('Asia/Tokyo');
require_once 'auth.php';

requireLogin();
$userId = currentUserId();
require_once 'db.php';

// HTMLへ値を表示するときのエスケープ処理です。
function h($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

// 対象外フラグが付いた保存済み案件だけを取得します。
try {
    $stmt = $pdo->prepare('
        SELECT
            matches.id,
            seekers.name AS seeker_name,
            jobs.job_title,
            jobs.company_name,
            matches.score,
            matches.status,
            matches.memo,
            matches.deleted_at
        FROM matches
        INNER JOIN seekers ON matches.seeker_id = seekers.id
        INNER JOIN jobs ON matches.job_id = jobs.id
        WHERE matches.user_id = :user_id
          AND matches.is_deleted = 1
        ORDER BY matches.deleted_at DESC, matches.id DESC
    ');
    $stmt->execute(['user_id' => $userId]);
    $matches = $stmt->fetchAll();
    $totalCount = count($matches);
} catch (PDOException $e) {
    error_log('Match trash database error: ' . $e->getMessage());
    exit('対象外案件を取得できませんでした。時間をおいて再度お試しください。');
}
?>
<!DOCTYPE html>
<html lang="ja">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>対象外案件 | ハロワマッチャー PHP版</title>
  <link rel="stylesheet" href="style.css?v=<?= h(filemtime(__DIR__ . '/style.css')) ?>">
</head>
<body>
  <header class="app-header">
    <div class="container">
      <p class="eyebrow">EXCLUDED MATCHES</p>
      <h1>対象外案件 <span>PHP版</span></h1>
      <p>対象外にした保存済み案件を復元または完全削除します。</p>
    </div>
  </header>

  <main class="container">
    <section class="card">
      <div class="results-header">
        <div>
          <h2>対象外案件一覧</h2>
          <p>完全削除した案件は元に戻せません。</p>
        </div>
        <span class="count-badge"><?= h($totalCount) ?>件</span>
      </div>

      <?php if ($totalCount === 0): ?>
        <div class="empty-state">対象外の案件はありません。</div>
      <?php else: ?>
        <div class="saved-table-wrap">
          <table>
            <thead>
              <tr>
                <th>ID</th>
                <th>求職者</th>
                <th>求人職種</th>
                <th>会社名</th>
                <th>マッチ度</th>
                <th>ステータス</th>
                <th>メモ</th>
                <th>対象外日時</th>
                <th>操作</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($matches as $match): ?>
                <tr>
                  <td><?= h($match['id']) ?></td>
                  <td><?= h($match['seeker_name']) ?></td>
                  <td><?= h($match['job_title']) ?></td>
                  <td><?= h($match['company_name']) ?></td>
                  <td><?= h($match['score']) ?>点</td>
                  <td><?= h($match['status']) ?></td>
                  <td><?= h($match['memo']) ?></td>
                  <td><?= h($match['deleted_at']) ?></td>
                  <td>
                    <form action="match_restore.php" method="post">
                      <input type="hidden" name="match_id" value="<?= h($match['id']) ?>">
                      <button type="submit" class="button secondary">元に戻す</button>
                    </form>
                    <!-- confirmで、取り消せない操作であることを実行前に確認します。 -->
                    <form action="match_hard_delete.php" method="post" onsubmit="return confirm('この保存済み案件を完全に削除します。元に戻せません。よろしいですか？');">
                      <input type="hidden" name="match_id" value="<?= h($match['id']) ?>">
                      <button type="submit" class="button danger">完全削除</button>
                    </form>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>

      <p style="margin-top: 24px;">
        <a class="button secondary" href="saved_matches.php">保存済み案件へ戻る</a>
      </p>
    </section>
  </main>

  <footer>
    <div class="container">ハロワマッチャー PHP版 — 学習用マッチング支援アプリ</div>
  </footer>
</body>
</html>
