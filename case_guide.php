<?php
date_default_timezone_set('Asia/Tokyo');
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/functions.php';

requireLogin();
$userId = currentUserId();

$matchId = filter_input(INPUT_GET, 'match_id', FILTER_VALIDATE_INT);
if ($matchId === false || $matchId === null || $matchId < 1) {
    redirect('saved_matches.php');
}

try {
    $stmt = $pdo->prepare('
        SELECT
            matches.id,
            matches.score,
            matches.reasons,
            matches.concerns,
            matches.scout_message,
            matches.company_message,
            matches.status,
            matches.memo AS match_memo,
            matches.created_at,
            seekers.name AS seeker_name,
            seekers.desired_job,
            seekers.desired_location,
            seekers.employment_type AS seeker_employment_type,
            seekers.min_salary,
            seekers.skills,
            seekers.holidays AS seeker_holidays,
            seekers.memo AS seeker_memo,
            jobs.job_title,
            jobs.company_name,
            jobs.location AS job_location,
            jobs.employment_type AS job_employment_type,
            jobs.salary,
            jobs.description,
            jobs.license,
            jobs.holidays AS job_holidays,
            jobs.notes
        FROM matches
        INNER JOIN seekers ON matches.seeker_id = seekers.id
        INNER JOIN jobs ON matches.job_id = jobs.id
        WHERE matches.id = :match_id
          AND matches.user_id = :user_id
          AND matches.is_deleted = 0
        LIMIT 1
    ');
    $stmt->execute([
        'match_id' => $matchId,
        'user_id' => $userId,
    ]);
    $match = $stmt->fetch();
} catch (PDOException $e) {
    error_log('Case guide database error: ' . $e->getMessage());
    exit('案件ナビを表示できませんでした。時間をおいて再度お試しください。');
}

if (!$match) {
    http_response_code(404);
    exit('案件が見つかりませんでした。');
}

function splitGuideLines($value) {
    $lines = preg_split('/\R/u', trim((string)$value)) ?: [];
    return array_values(array_filter(array_map('trim', $lines), static function ($line) {
        return $line !== '';
    }));
}

$score = (int)$match['score'];
if ($score >= 80) {
    $judgement = '紹介候補';
    $nextAction = '求職者へ求人内容を説明し、応募意思を確認してください。';
} elseif ($score >= 60) {
    $judgement = '追加確認後に判断';
    $nextAction = '懸念点を求職者または求人企業へ確認してから、紹介可否を判断してください。';
} else {
    $judgement = '条件再検討';
    $nextAction = '希望条件の優先順位を求職者と整理し、別求人も並行して検討してください。';
}

$reasons = splitGuideLines($match['reasons']);
$concerns = splitGuideLines($match['concerns']);
$confirmationRules = [
    [['希望勤務地', '一致しない'], '通勤可能範囲、転居可否、在宅勤務の可否を求職者に確認してください。'],
    [['希望雇用形態', '一致しない'], '正社員、契約社員など、許容可能な雇用形態を求職者に確認してください。'],
    [['スキル', '少ない'], '不足スキルが必須条件か歓迎条件かを求人企業に確認してください。'],
    [['希望休日', '一致しない'], '勤務曜日、シフト、年間休日、固定休の可否を確認してください。'],
    [['希望最低月給', '下回る'], '給与レンジ、経験加算、手当と、求職者の最低許容額を確認してください。'],
];
$confirmationGuides = [];
foreach ($confirmationRules as [$keywords, $guide]) {
    $matchesAllKeywords = true;
    foreach ($keywords as $keyword) {
        if (!str_contains((string)$match['concerns'], $keyword)) {
            $matchesAllKeywords = false;
            break;
        }
    }
    if ($matchesAllKeywords) {
        $confirmationGuides[] = $guide;
    }
}
if ($confirmationGuides === []) {
    $confirmationGuides[] = '重大な条件差は検出されていません。求人票にない条件を面談で確認してください。';
}
?>
<!DOCTYPE html>
<html lang="ja">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>HM案件ナビ | ハロワマッチャー PHP版</title>
  <link rel="stylesheet" href="style.css?v=<?= h(filemtime(__DIR__ . '/style.css')) ?>">
</head>
<body>
  <header class="app-header">
    <div class="container">
      <p class="eyebrow">HM CASE GUIDE</p>
      <h1>HM案件ナビ <span>PHP版</span></h1>
      <p>保存済み案件の判断材料と、担当者の次の行動をまとめて確認できます。</p>
    </div>
  </header>

  <main class="container">
    <div class="case-guide">
      <section class="card">
        <div class="results-header">
          <div>
            <h2>案件サマリー</h2>
            <p>案件 #<?= h($match['id']) ?> / 保存日時 <?= h($match['created_at']) ?></p>
          </div>
          <span class="score-badge case-score"><strong><?= h($score) ?></strong><span>マッチ度</span></span>
        </div>
        <div class="summary-grid">
          <div class="detail-box">
            <strong>求職者</strong>
            <p><?= h($match['seeker_name']) ?></p>
            <dl class="case-data-list">
              <dt>希望職種</dt><dd><?= h($match['desired_job']) ?></dd>
              <dt>希望勤務地</dt><dd><?= h($match['desired_location']) ?></dd>
              <dt>希望雇用形態</dt><dd><?= h($match['seeker_employment_type']) ?></dd>
              <dt>希望最低月給</dt><dd><?= $match['min_salary'] !== null ? h(number_format((int)$match['min_salary']) . '円') : '未設定' ?></dd>
              <dt>スキル</dt><dd><?= h($match['skills']) ?></dd>
              <dt>希望休日</dt><dd><?= h($match['seeker_holidays']) ?></dd>
              <dt>補足</dt><dd><?= nl2br(h($match['seeker_memo'])) ?></dd>
            </dl>
          </div>
          <div class="detail-box">
            <strong>求人</strong>
            <p><?= h($match['job_title']) ?> / <?= h($match['company_name']) ?></p>
            <dl class="case-data-list">
              <dt>勤務地</dt><dd><?= h($match['job_location']) ?></dd>
              <dt>雇用形態</dt><dd><?= h($match['job_employment_type']) ?></dd>
              <dt>給与</dt><dd><?= h($match['salary']) ?></dd>
              <dt>仕事内容</dt><dd><?= nl2br(h($match['description'])) ?></dd>
              <dt>免許・資格</dt><dd><?= h($match['license']) ?></dd>
              <dt>休日</dt><dd><?= h($match['job_holidays']) ?></dd>
              <dt>備考</dt><dd><?= nl2br(h($match['notes'])) ?></dd>
            </dl>
          </div>
        </div>
      </section>

      <section class="card judgement-card">
        <h2>総合判定</h2>
        <p class="judgement-label"><?= h($judgement) ?></p>
        <p class="guide-note">マッチ度は紹介可否を自動決定するものではありません。<br>担当者が確認する項目の優先順位を示す参考値です。</p>
      </section>

      <section class="card">
        <h2>一致している条件</h2>
        <?php if ($reasons === []): ?>
          <p>保存された一致条件はありません。</p>
        <?php else: ?>
          <ul class="guide-list"><?php foreach ($reasons as $reason): ?><li><?= h($reason) ?></li><?php endforeach; ?></ul>
        <?php endif; ?>
      </section>

      <section class="card concern-card">
        <h2>懸念点</h2>
        <?php if ($concerns === []): ?>
          <p>保存された懸念点はありません。</p>
        <?php else: ?>
          <ul class="guide-list"><?php foreach ($concerns as $concern): ?><li><?= h($concern) ?></li><?php endforeach; ?></ul>
        <?php endif; ?>
      </section>

      <section class="card">
        <h2>担当者が追加確認すること</h2>
        <ul class="guide-list"><?php foreach ($confirmationGuides as $guide): ?><li><?= h($guide) ?></li><?php endforeach; ?></ul>
      </section>

      <section class="card next-action-card">
        <h2>次の一手</h2>
        <p><?= h($nextAction) ?></p>
      </section>

      <section class="card">
        <h2>求職者向けスカウト文</h2>
        <div class="message-draft"><?= nl2br(h($match['scout_message'])) ?></div>
      </section>

      <section class="card">
        <h2>企業向け匿名提案文</h2>
        <div class="message-draft"><?= nl2br(h($match['company_message'])) ?></div>
      </section>

      <section class="card">
        <h2>ステータスと管理メモの更新</h2>
        <form action="match_update.php" method="post">
          <input type="hidden" name="match_id" value="<?= h($match['id']) ?>">
          <label>ステータス
            <input type="text" name="status" value="<?= h($match['status']) ?>" maxlength="50" required>
          </label>
          <label class="case-form-field">管理メモ
            <textarea name="memo" rows="6"><?= h($match['match_memo']) ?></textarea>
          </label>
          <p class="action-row case-form-actions">
            <button type="submit" class="button primary">更新する</button>
            <a class="button secondary" href="saved_matches.php">保存済み案件へ戻る</a>
          </p>
        </form>
      </section>
    </div>
  </main>

  <footer><div class="container">ハロワマッチャー PHP版 — 学習用マッチング支援アプリ</div></footer>
</body>
</html>
