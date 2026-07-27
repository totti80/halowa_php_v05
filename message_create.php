<?php
date_default_timezone_set('Asia/Tokyo');
require_once 'db.php';

function h($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function shortenText($text, $maxLength = 100) {
    $text = trim(preg_replace('/\s+/u', ' ', (string)$text));
    if (mb_strlen($text, 'UTF-8') > $maxLength) {
        return mb_substr($text, 0, $maxLength, 'UTF-8') . '…';
    }
    return $text;
}

function buildProfileSkills($desiredJob, $skills, $desiredLocation) {
    $profileSkills = [];
    $desiredJob = trim((string)$desiredJob);
    if ($desiredJob !== '') {
        $profileSkills[] = $desiredJob;
    }

    $locationForComparison = mb_strtolower(preg_replace('/\s+/u', '', (string)$desiredLocation), 'UTF-8');
    $additionalSkills = preg_split('/[,、\r\n]+/u', (string)$skills) ?: [];
    foreach ($additionalSkills as $skill) {
        $skill = trim($skill);
        if ($skill === '') {
            continue;
        }

        $skillForComparison = mb_strtolower(preg_replace('/\s+/u', '', $skill), 'UTF-8');
        if ($locationForComparison !== '' && str_contains($locationForComparison, $skillForComparison)) {
            continue;
        }

        $profileSkills[] = $skill;
    }

    return implode(' / ', array_values(array_unique($profileSkills)));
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

$seeker = [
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

$score = trim($_POST['score'] ?? '0');
$reasons = trim($_POST['reasons'] ?? '');
$concerns = trim($_POST['concerns'] ?? '');
$profileSkills = buildProfileSkills(
    $seeker['desired_job'],
    $seeker['skills'],
    $seeker['desired_location']
);

$name = $seeker['name'] !== '' ? $seeker['name'] : '求職者';

$scoutMessage = "{$name} 様

ご希望条件に近い求人として、以下のお仕事をご紹介します。

【求人概要】
職種：{$job['job_title']}
勤務地：{$job['location']}
雇用形態：{$job['employment_type']}
給与：{$job['salary']}
休日：{$job['holidays']}

【仕事内容】
" . shortenText($job['description'], 220) . "

【おすすめ理由】
{$reasons}

企業名などの詳細は、当社経由での紹介に同意いただいた後にご案内します。
気になる場合は「詳細希望」とご返信ください。";

$companyMessage = "{$job['company_name']} ご担当者様

貴社の「{$job['job_title']}」求人に合う可能性のある人材を、匿名でご提案します。

【匿名プロフィール】
希望職種カテゴリ：{$seeker['desired_job_category']}
詳細キーワード：{$seeker['desired_job']}
希望勤務地：{$seeker['desired_location']}
スキル：" . ($profileSkills !== '' ? $profileSkills : '未入力') . "
希望雇用形態：{$seeker['employment_type']}
希望最低月給：" . ($seeker['min_salary'] !== '' ? number_format((int)$seeker['min_salary']) . "円" : "応相談") . "
希望休日：{$seeker['holidays']}
補足：{$seeker['memo']}

【マッチ度】
{$score}点

【マッチ理由】
{$reasons}

【懸念点】
" . ($concerns !== '' ? $concerns : '特になし') . "

ご興味があれば、三者面談の調整を進めます。";
?>
<!DOCTYPE html>
<html lang="ja">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>提案文生成 | ハロワマッチャー PHP版</title>
  <link rel="stylesheet" href="style.css">
</head>
<body>
  <header class="app-header">
    <div class="container">
      <p class="eyebrow">MESSAGE DRAFTS</p>
      <h1>提案文生成 <span>PHP版</span></h1>
      <p>選択した求人に対するスカウト文・企業向け匿名提案文を作成します。</p>
    </div>
  </header>

  <main class="container">
    <section class="card">
      <div class="results-header">
        <div>
          <h2><?= h($job['job_title']) ?></h2>
          <p><?= h($job['company_name']) ?> / マッチ度 <?= h($score) ?>点</p>
        </div>
        <span class="count-badge">文面生成</span>
      </div>

      <div class="message-grid">
        <div>
          <label for="scoutMessage">求職者向けスカウト文</label>
          <textarea id="scoutMessage" rows="18"><?= h($scoutMessage) ?></textarea>
          <button type="button" class="button secondary" onclick="copyText('scoutMessage')">スカウト文をコピー</button>
        </div>

        <div>
          <label for="companyMessage">企業向け匿名提案文</label>
          <textarea id="companyMessage" rows="18"><?= h($companyMessage) ?></textarea>
          <button type="button" class="button secondary" onclick="copyText('companyMessage')">企業向け文をコピー</button>
        </div>
      </div>

      <form action="match_save.php" method="post" style="margin-top: 24px; padding-top: 20px; border-top: 1px solid var(--line);">
  <input type="hidden" name="job_id" value="<?= h($job['id']) ?>">
  <input type="hidden" name="score" value="<?= h($score) ?>">
  <input type="hidden" name="reasons" value="<?= h($reasons) ?>">
  <input type="hidden" name="concerns" value="<?= h($concerns) ?>">

  <input type="hidden" name="seeker_name" value="<?= h($seeker['name']) ?>">
  <input type="hidden" name="desired_job_category" value="<?= h($seeker['desired_job_category']) ?>">
  <input type="hidden" name="desired_job" value="<?= h($seeker['desired_job']) ?>">
  <input type="hidden" name="desired_location" value="<?= h($seeker['desired_location']) ?>">
  <input type="hidden" name="employment_type" value="<?= h($seeker['employment_type']) ?>">
  <input type="hidden" name="min_salary" value="<?= h($seeker['min_salary']) ?>">
  <input type="hidden" name="skills" value="<?= h($seeker['skills']) ?>">
  <input type="hidden" name="holidays" value="<?= h($seeker['holidays']) ?>">
  <input type="hidden" name="memo" value="<?= h($seeker['memo']) ?>">

  <input type="hidden" name="scout_message" value="<?= h($scoutMessage) ?>">
  <input type="hidden" name="company_message" value="<?= h($companyMessage) ?>">

  <div class="save-row">
    <label>
      ステータス
      <select name="status">
        <option value="未提案">未提案</option>
        <option value="求職者へ提案済">求職者へ提案済</option>
        <option value="求職者興味あり">求職者興味あり</option>
        <option value="企業へ匿名提案済">企業へ匿名提案済</option>
        <option value="三者面談調整中">三者面談調整中</option>
      </select>
    </label>

    <button type="submit" class="button primary">このマッチを保存</button>
  </div>
</form>

      <p style="margin-top: 24px;">
        <a class="button primary" href="match_form.php">別条件でマッチング</a>
        <a class="button secondary" href="jobs_index.php">求人一覧を見る</a>
        <a href="index.php" style="margin-left: 12px;">トップへ戻る</a>
      </p>
    </section>
  </main>

  <footer>
    <div class="container">ハロワマッチャー PHP版 — 学習用マッチング支援アプリ</div>
  </footer>

  <script>
    async function copyText(id) {
      const textarea = document.getElementById(id);

      try {
        await navigator.clipboard.writeText(textarea.value);
        alert('コピーしました。');
      } catch (error) {
        textarea.select();
        document.execCommand('copy');
        alert('コピーしました。');
      }
    }
  </script>
</body>
</html>
