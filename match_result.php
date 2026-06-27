<?php
date_default_timezone_set('Asia/Tokyo');
require_once 'db.php';

function h($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function normalizeText($value) {
    $value = mb_strtolower((string)$value, 'UTF-8');
    return preg_replace('/\s+/u', '', $value);
}

function splitKeywords($value) {
    $parts = preg_split('/[,、\s]+/u', (string)$value);
    $keywords = [];

    foreach ($parts as $part) {
        $keyword = normalizeText($part);
        if ($keyword !== '') {
            $keywords[] = $keyword;
        }
    }

    return $keywords;
}

function includesKeyword($target, $keyword) {
    return mb_strpos(normalizeText($target), normalizeText($keyword), 0, 'UTF-8') !== false;
}

function calculateMatchScore($job, $seeker, $weights) {
    $score = 0;
    $reasons = [];
    $reasonPoints = [];
    $concerns = [];

    $desiredJobKeywords = splitKeywords($seeker['desired_job']);
    $skillKeywords = splitKeywords($seeker['skills']);

    if ($seeker['desired_job_category'] !== '' &&
        (includesKeyword($job['job_title'], $seeker['desired_job_category']) ||
         includesKeyword($job['description'], $seeker['desired_job_category']))) {
        $score += $weights['job_title'];
        $reasonPoints[] = $weights['job_title'];
        $reasons[] = '希望職種カテゴリ「' . $seeker['desired_job_category'] . '」が求人内容と一致';
    }

    $jobTitleMatches = [];
    foreach ($desiredJobKeywords as $keyword) {
        if (includesKeyword($job['job_title'], $keyword)) {
            $jobTitleMatches[] = $keyword;
        }
    }

    if (count($jobTitleMatches) > 0) {
        $score += $weights['job_title'];
        $reasonPoints[] = $weights['job_title'];
        $reasons[] = '詳細キーワード「' . implode('・', $jobTitleMatches) . '」が職種名と一致';
    }

    $descriptionMatches = [];
    foreach ($desiredJobKeywords as $keyword) {
        if (includesKeyword($job['description'], $keyword)) {
            $descriptionMatches[] = $keyword;
        }
    }

    if (count($descriptionMatches) > 0) {
        $score += $weights['description'];
        $reasonPoints[] = $weights['description'];
        $reasons[] = '詳細キーワード「' . implode('・', $descriptionMatches) . '」が仕事内容に含まれる';
    }

    if ($seeker['desired_location'] !== '') {
        $locationKeywords = splitKeywords($seeker['desired_location']);
        $matchedLocationKeywords = [];

        foreach ($locationKeywords as $keyword) {
            if (includesKeyword($job['location'], $keyword)) {
                $matchedLocationKeywords[] = $keyword;
            }
        }

        if (count($matchedLocationKeywords) > 0) {
            $score += $weights['location'];
            $reasonPoints[] = $weights['location'];
            $reasons[] = '希望勤務地「' . implode('・', $matchedLocationKeywords) . '」と一致';
        } else {
            $concerns[] = '希望勤務地と一致しない';
        }
    }

    if ($seeker['employment_type'] !== '') {
        if (includesKeyword($job['employment_type'], $seeker['employment_type'])) {
            $score += $weights['employment_type'];
            $reasonPoints[] = $weights['employment_type'];
            $reasons[] = '希望雇用形態と一致';
        } else {
            $concerns[] = '希望雇用形態と一致しない';
        }
    }

    $skillTarget = $job['description'] . ' ' . $job['license'] . ' ' . $job['notes'];
    $matchedSkills = [];

    foreach ($skillKeywords as $keyword) {
        if (includesKeyword($skillTarget, $keyword)) {
            $matchedSkills[] = $keyword;
        }
    }

    if (count($skillKeywords) > 0) {
        $skillScore = (int)round((count($matchedSkills) / count($skillKeywords)) * $weights['skills']);
        $score += $skillScore;

        if (count($matchedSkills) > 0) {
            $reasonPoints[] = $skillScore;
            $reasons[] = 'スキル「' . implode('・', $matchedSkills) . '」が一致';
        }

        if (count($matchedSkills) < ceil(count($skillKeywords) / 2)) {
            $concerns[] = 'スキル一致が少ない';
        }
    }

    if ($seeker['holidays'] !== '') {
        $holidayKeywords = splitKeywords($seeker['holidays']);
        $holidayMatched = false;

        foreach ($holidayKeywords as $keyword) {
            if (includesKeyword($job['holidays'], $keyword)) {
                $holidayMatched = true;
                break;
            }
        }

        if ($holidayMatched) {
            $score += $weights['holidays'];
            $reasonPoints[] = $weights['holidays'];
            $reasons[] = '希望休日に近い';
        } else {
            $concerns[] = '希望休日と一致しない可能性あり';
        }
    }

    if ($seeker['min_salary'] !== '' && $job['salary'] !== '') {
        preg_match_all('/\d+/u', str_replace(',', '', $job['salary']), $matches);
        $numbers = array_map('intval', $matches[0] ?? []);
        $highestSalary = count($numbers) > 0 ? max($numbers) : 0;

        if ($highestSalary > 0 && $highestSalary < (int)$seeker['min_salary']) {
            $concerns[] = '希望最低月給を下回る可能性あり';
        }
    }

    foreach ($reasons as $index => $reason) {
        $reasons[$index] = $reason . '（+' . $reasonPoints[$index] . '点）';
    }

    return [
        'score' => min($score, 100),
        'reasons' => $reasons,
        'concerns' => $concerns,
    ];
}

function shortenText($text, $maxLength = 120) {
    $text = trim(preg_replace('/\s+/u', ' ', (string)$text));
    if (mb_strlen($text, 'UTF-8') > $maxLength) {
        return mb_substr($text, 0, $maxLength, 'UTF-8') . '…';
    }
    return $text;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: match_form.php');
    exit;
}

$selectedSkills = $_POST['skill_options'] ?? [];
if (!is_array($selectedSkills)) {
    $selectedSkills = [];
}

$freeSkills = preg_split('/[,、\r\n]+/u', (string)($_POST['skills'] ?? '')) ?: [];
$combinedSkills = [];
$seenSkills = [];

foreach (array_merge($selectedSkills, $freeSkills) as $skill) {
    if (!is_scalar($skill)) {
        continue;
    }

    $skill = trim((string)$skill);
    $normalizedSkill = normalizeText($skill);
    if ($skill === '' || isset($seenSkills[$normalizedSkill])) {
        continue;
    }

    $seenSkills[$normalizedSkill] = true;
    $combinedSkills[] = $skill;
}

$seeker = [
    'name' => trim($_POST['seeker_name'] ?? ''),
    'desired_job_category' => trim($_POST['desired_job_category'] ?? ''),
    'desired_job' => trim($_POST['desired_job'] ?? ''),
    'desired_location' => trim($_POST['desired_location'] ?? ''),
    'employment_type' => trim($_POST['employment_type'] ?? ''),
    'min_salary' => trim($_POST['min_salary'] ?? ''),
    'skills' => implode(', ', $combinedSkills),
    'holidays' => trim($_POST['holidays'] ?? ''),
    'memo' => trim($_POST['memo'] ?? ''),
];

function getWeight($name, $default) {
    $value = filter_input(INPUT_POST, $name, FILTER_VALIDATE_INT);
    if ($value === false || $value === null) {
        return $default;
    }

    return max(0, min(50, $value));
}

$weights = [
    'job_title' => getWeight('weight_job_title', 30),
    'description' => getWeight('weight_description', 15),
    'location' => getWeight('weight_location', 20),
    'employment_type' => getWeight('weight_employment_type', 10),
    'skills' => getWeight('weight_skills', 20),
    'holidays' => getWeight('weight_holidays', 5),
];

$hasCondition =
    $seeker['desired_job_category'] !== '' ||
    $seeker['desired_job'] !== '' ||
    $seeker['desired_location'] !== '' ||
    $seeker['employment_type'] !== '' ||
    $seeker['skills'] !== '' ||
    $seeker['holidays'] !== '';

$errorMessage = '';

if (!$hasCondition) {
    $errorMessage = 'マッチングに使う希望条件を1つ以上入力してください。';
    $matches = [];
} else {
    $stmt = $pdo->query('SELECT * FROM jobs ORDER BY id DESC');
    $jobs = $stmt->fetchAll();

    $matches = [];

    foreach ($jobs as $job) {
        $result = calculateMatchScore($job, $seeker, $weights);

        if ($result['score'] > 0) {
            $matches[] = [
                'job' => $job,
                'score' => $result['score'],
                'reasons' => $result['reasons'],
                'concerns' => $result['concerns'],
            ];
        }
    }

    usort($matches, function ($a, $b) {
        return $b['score'] <=> $a['score'];
    });

    $matches = array_slice($matches, 0, 20);
}
?>
<!DOCTYPE html>
<html lang="ja">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>マッチング結果 | ハロワマッチャー PHP版</title>
  <link rel="stylesheet" href="style.css">
</head>
<body>
  <header class="app-header">
    <div class="container">
      <p class="eyebrow">MATCHING RESULTS</p>
      <h1>マッチ求人ランキング <span>PHP版</span></h1>
      <p>求職者条件とMySQL内の求人データを照合しました。</p>
    </div>
  </header>

  <main class="container">
    <section class="card">
      <div class="results-header">
        <div>
          <h2>マッチング結果</h2>
          <p>
            求職者：
            <?= h($seeker['name'] !== '' ? $seeker['name'] : '名前未入力') ?>
          </p>
        </div>
        <span class="count-badge"><?= h(count($matches)) ?>件</span>
      </div>

      <?php if ($errorMessage): ?>
        <p class="message error"><?= h($errorMessage) ?></p>
      <?php elseif (count($matches) === 0): ?>
        <div class="empty-state">
          条件に一致する求人が見つかりませんでした。条件を広げて再度お試しください。
        </div>
      <?php else: ?>
        <div class="job-list">
          <?php foreach ($matches as $index => $match): ?>
            <?php $job = $match['job']; ?>
            <article class="job-card">
              <div class="score-badge">
                <strong><?= h($match['score']) ?></strong>
                <span>マッチ度</span>
              </div>

              <div>
                <h3>
                  <?= h($index + 1) ?>.
                  <?= h($job['job_title'] ?: '職種名なし') ?>
                </h3>

                <p class="company-name">
                  <?= h($job['company_name'] ?: '会社名なし') ?>
                </p>

                <div class="job-meta">
                  <span>求人番号：<?= h($job['job_number'] ?: '不明') ?></span>
                  <span><?= h($job['location'] ?: '勤務地不明') ?></span>
                  <span><?= h($job['employment_type'] ?: '雇用形態不明') ?></span>
                  <span><?= h($job['salary'] ?: '給与不明') ?></span>
                  <span>休日：<?= h($job['holidays'] ?: '不明') ?></span>
                </div>

                <p class="job-summary">
                  <?= h(shortenText($job['description']) ?: '仕事内容の記載がありません。') ?>
                </p>

                <div class="match-details">
                  <div class="detail-box">
                    <strong>マッチ理由</strong>
                    <ul>
                      <?php if (count($match['reasons']) === 0): ?>
                        <li>特になし</li>
                      <?php else: ?>
                        <?php foreach ($match['reasons'] as $reason): ?>
                          <li><?= h($reason) ?></li>
                        <?php endforeach; ?>
                      <?php endif; ?>
                    </ul>
                  </div>

                  <div class="detail-box concern">
                    <strong>懸念点</strong>
                    <ul>
                      <?php if (count($match['concerns']) === 0): ?>
                        <li>特になし</li>
                      <?php else: ?>
                        <?php foreach ($match['concerns'] as $concern): ?>
                          <li><?= h($concern) ?></li>
                        <?php endforeach; ?>
                      <?php endif; ?>
                    </ul>
                  </div>
                </div>
<form action="message_create.php" method="post" style="margin-top: 16px;">
  <input type="hidden" name="job_id" value="<?= h($job['id']) ?>">
  <input type="hidden" name="score" value="<?= h($match['score']) ?>">
  <input type="hidden" name="reasons" value="<?= h(implode("\n", $match['reasons'])) ?>">
  <input type="hidden" name="concerns" value="<?= h(implode("\n", $match['concerns'])) ?>">

  <input type="hidden" name="seeker_name" value="<?= h($seeker['name']) ?>">
  <input type="hidden" name="desired_job_category" value="<?= h($seeker['desired_job_category']) ?>">
  <input type="hidden" name="desired_job" value="<?= h($seeker['desired_job']) ?>">
  <input type="hidden" name="desired_location" value="<?= h($seeker['desired_location']) ?>">
  <input type="hidden" name="employment_type" value="<?= h($seeker['employment_type']) ?>">
  <input type="hidden" name="min_salary" value="<?= h($seeker['min_salary']) ?>">
  <input type="hidden" name="skills" value="<?= h($seeker['skills']) ?>">
  <input type="hidden" name="holidays" value="<?= h($seeker['holidays']) ?>">
  <input type="hidden" name="memo" value="<?= h($seeker['memo']) ?>">

  <button type="submit" class="button secondary">この求人で文面生成</button>
</form>
              </div>
            </article>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>

      <p style="margin-top: 24px;">
        <a class="button primary" href="match_form.php">条件を変えて再検索</a>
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
