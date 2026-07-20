<?php
date_default_timezone_set('Asia/Tokyo');
require_once 'auth.php';

requireLogin();
$userId = currentUserId();
require_once 'db.php';

function h($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: match_form.php');
    exit;
}

$jobId = (int)($_POST['job_id'] ?? 0);

$stmt = $pdo->prepare('SELECT * FROM jobs WHERE id = :id');
$stmt->execute(['id' => $jobId]);
$job = $stmt->fetch();

if (!$job) {
    exit('求人が見つかりませんでした。');
}

$seekerData = [
    'name' => trim($_POST['seeker_name'] ?? ''),
    'desired_job_category' => trim($_POST['desired_job_category'] ?? ''),
    'desired_job' => trim($_POST['desired_job'] ?? ''),
    'desired_location' => trim($_POST['desired_location'] ?? ''),
    'employment_type' => trim($_POST['employment_type'] ?? ''),
    'min_salary' => trim($_POST['min_salary'] ?? ''),
    'skills' => trim($_POST['skills'] ?? ''),
    'holidays' => trim($_POST['holidays'] ?? ''),
    'memo' => trim($_POST['memo'] ?? ''),
];

$desiredJobParts = [];
if ($seekerData['desired_job_category'] !== '') {
    $desiredJobParts[] = $seekerData['desired_job_category'];
}
if ($seekerData['desired_job'] !== '') {
    $desiredJobParts[] = $seekerData['desired_job'];
}
$desiredJobForStorage = implode(' / ', $desiredJobParts);

$score = (int)($_POST['score'] ?? 0);
$reasons = trim($_POST['reasons'] ?? '');
$concerns = trim($_POST['concerns'] ?? '');
$scoutMessage = trim($_POST['scout_message'] ?? '');
$companyMessage = trim($_POST['company_message'] ?? '');
$status = trim($_POST['status'] ?? '未提案');

try {
    $pdo->beginTransaction();

    $seekerSql = '
        INSERT INTO seekers (
            name,
            desired_job,
            desired_location,
            employment_type,
            min_salary,
            skills,
            holidays,
            memo
        ) VALUES (
            :name,
            :desired_job,
            :desired_location,
            :employment_type,
            :min_salary,
            :skills,
            :holidays,
            :memo
        )
    ';

    $seekerStmt = $pdo->prepare($seekerSql);
    $seekerStmt->execute([
        'name' => $seekerData['name'],
        'desired_job' => $desiredJobForStorage,
        'desired_location' => $seekerData['desired_location'],
        'employment_type' => $seekerData['employment_type'],
        'min_salary' => $seekerData['min_salary'] !== '' ? (int)$seekerData['min_salary'] : null,
        'skills' => $seekerData['skills'],
        'holidays' => $seekerData['holidays'],
        'memo' => $seekerData['memo'],
    ]);

    $seekerId = (int)$pdo->lastInsertId();

    $matchSql = '
        INSERT INTO matches (
            user_id,
            seeker_id,
            job_id,
            score,
            reasons,
            concerns,
            scout_message,
            company_message,
            status
        ) VALUES (
            :user_id,
            :seeker_id,
            :job_id,
            :score,
            :reasons,
            :concerns,
            :scout_message,
            :company_message,
            :status
        )
    ';

    $matchStmt = $pdo->prepare($matchSql);
    $matchStmt->execute([
        'user_id' => $userId,
        'seeker_id' => $seekerId,
        'job_id' => $jobId,
        'score' => $score,
        'reasons' => $reasons,
        'concerns' => $concerns,
        'scout_message' => $scoutMessage,
        'company_message' => $companyMessage,
        'status' => $status,
    ]);

    $pdo->commit();
    $successMessage = 'マッチ案件を保存しました。';
} catch (PDOException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('Match save database error: ' . $e->getMessage());
    $errorMessage = '保存に失敗しました。時間をおいて再度お試しください。';
}
?>
<!DOCTYPE html>
<html lang="ja">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>保存結果 | ハロワマッチャー PHP版</title>
  <link rel="stylesheet" href="style.css">
</head>
<body>
  <header class="app-header">
    <div class="container">
      <p class="eyebrow">SAVE RESULT</p>
      <h1>保存結果 <span>PHP版</span></h1>
      <p>選択したマッチ案件をMySQLに保存します。</p>
    </div>
  </header>

  <main class="container">
    <section class="card">
      <h2>保存結果</h2>

      <?php if (!empty($errorMessage)): ?>
        <p class="message error"><?= h($errorMessage) ?></p>
      <?php else: ?>
        <p class="message"><?= h($successMessage) ?></p>

        <div class="detail-box">
          <strong>保存した案件</strong>
          <ul>
            <li>求職者：<?= h($seekerData['name'] !== '' ? $seekerData['name'] : '名前未入力') ?></li>
            <li>求人：<?= h($job['job_title']) ?></li>
            <li>会社：<?= h($job['company_name']) ?></li>
            <li>マッチ度：<?= h($score) ?>点</li>
            <li>ステータス：<?= h($status) ?></li>
          </ul>
        </div>
      <?php endif; ?>

      <p style="margin-top: 24px;">
        <a class="button primary" href="saved_matches.php">保存済み案件を見る</a>
        <a class="button secondary" href="match_form.php">別条件でマッチング</a>
        <a href="index.php" style="margin-left: 12px;">トップへ戻る</a>
      </p>
    </section>
  </main>

  <footer>
    <div class="container">ハロワマッチャー PHP版 — 学習用マッチング支援アプリ</div>
  </footer>
</body>
</html>
