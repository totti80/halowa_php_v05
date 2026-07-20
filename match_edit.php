<?php
date_default_timezone_set('Asia/Tokyo');
require_once 'auth.php';

requireLogin();
$userId = currentUserId();
require_once 'db.php';

// HTMLに表示する文字を安全な形へ変換します。
function h($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

// URLのmatch_idが正の整数であることを確認します。
$matchId = filter_input(INPUT_GET, 'match_id', FILTER_VALIDATE_INT);
if ($matchId === false || $matchId === null || $matchId < 1) {
    header('Location: saved_matches.php');
    exit;
}

// 編集対象と、画面に表示する求職者・求人情報をまとめて取得します。
try {
    $stmt = $pdo->prepare('
        SELECT
            matches.id,
            matches.status,
            matches.memo,
            matches.score,
            seekers.name AS seeker_name,
            jobs.job_title,
            jobs.company_name
        FROM matches
        INNER JOIN seekers ON matches.seeker_id = seekers.id
        INNER JOIN jobs ON matches.job_id = jobs.id
        WHERE matches.id = :match_id
          AND matches.user_id = :user_id
          AND matches.is_deleted = 0
    ');
    $stmt->execute([
        'match_id' => $matchId,
        'user_id' => $userId,
    ]);
    $match = $stmt->fetch();
} catch (PDOException $e) {
    error_log('Match edit database error: ' . $e->getMessage());
    exit('案件を取得できませんでした。時間をおいて再度お試しください。');
}

if (!$match) {
    exit('案件が見つかりませんでした。');
}
?>
<!DOCTYPE html>
<html lang="ja">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>保存済み案件の編集 | ハロワマッチャー PHP版</title>
  <link rel="stylesheet" href="style.css?v=<?= h(filemtime(__DIR__ . '/style.css')) ?>">
</head>
<body>
  <header class="app-header">
    <div class="container">
      <p class="eyebrow">EDIT MATCH</p>
      <h1>保存済み案件の編集 <span>PHP版</span></h1>
      <p>案件の対応状況と管理用メモを更新します。</p>
    </div>
  </header>

  <main class="container">
    <section class="card">
      <h2>案件 #<?= h($match['id']) ?></h2>

      <div class="detail-box">
        <p><strong>求職者：</strong><?= h($match['seeker_name']) ?></p>
        <p><strong>求人：</strong><?= h($match['job_title']) ?>（<?= h($match['company_name']) ?>）</p>
        <p><strong>マッチ度：</strong><?= h($match['score']) ?>点</p>
      </div>

      <form action="match_update.php" method="post">
        <input type="hidden" name="match_id" value="<?= h($match['id']) ?>">

        <label>
          ステータス
          <input type="text" name="status" value="<?= h($match['status']) ?>" maxlength="50" required placeholder="例：未対応、連絡中、面談予定">
        </label>

        <label>
          管理メモ
          <textarea name="memo" rows="6" placeholder="対応履歴や次回の予定などを入力してください。"><?= h($match['memo']) ?></textarea>
        </label>

        <p class="action-row" style="margin-top: 24px;">
          <button type="submit" class="button primary">更新する</button>
          <a class="button secondary" href="saved_matches.php">キャンセル</a>
        </p>
      </form>
    </section>
  </main>

  <footer>
    <div class="container">ハロワマッチャー PHP版 — 学習用マッチング支援アプリ</div>
  </footer>
</body>
</html>
