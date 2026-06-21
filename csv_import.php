<?php
date_default_timezone_set('Asia/Tokyo');
require_once 'db.php';

function h($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function normalizeHeader($value) {
    return trim(str_replace("\xEF\xBB\xBF", '', (string)$value));
}

function getColumnValue($row, $headerMap, $candidateNames) {
    foreach ($candidateNames as $name) {
        if (isset($headerMap[$name])) {
            $index = $headerMap[$name];
            return trim($row[$index] ?? '');
        }
    }
    return '';
}

function convertEncodingToUtf8($text) {
    $encoding = mb_detect_encoding($text, ['UTF-8', 'SJIS-win', 'Shift_JIS', 'EUC-JP'], true);
    if ($encoding && $encoding !== 'UTF-8') {
        return mb_convert_encoding($text, 'UTF-8', $encoding);
    }
    return $text;
}

$resultMessage = '';
$errorMessage = '';
$insertedCount = 0;
$skippedCount = 0;

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    $errorMessage = '不正なアクセスです。';
} elseif (!isset($_FILES['csv_file']) || $_FILES['csv_file']['error'] !== UPLOAD_ERR_OK) {
    $errorMessage = 'CSVファイルのアップロードに失敗しました。';
} else {
    $tmpPath = $_FILES['csv_file']['tmp_name'];
    $csvText = file_get_contents($tmpPath);
    $csvText = convertEncodingToUtf8($csvText);

    $tempFile = tmpfile();
    fwrite($tempFile, $csvText);
    rewind($tempFile);

    $headers = fgetcsv($tempFile);

    if (!$headers) {
        $errorMessage = 'CSVのヘッダー行を読み込めませんでした。';
    } else {
        $headers = array_map('normalizeHeader', $headers);
        $headerMap = [];
        foreach ($headers as $index => $header) {
            $headerMap[$header] = $index;
        }

        $sql = '
            INSERT INTO jobs (
                job_number,
                company_name,
                employment_type,
                job_title,
                description,
                license,
                location,
                salary,
                work_time,
                overtime,
                holidays,
                annual_holidays,
                company_feature,
                notes
            ) VALUES (
                :job_number,
                :company_name,
                :employment_type,
                :job_title,
                :description,
                :license,
                :location,
                :salary,
                :work_time,
                :overtime,
                :holidays,
                :annual_holidays,
                :company_feature,
                :notes
            )
        ';

        $stmt = $pdo->prepare($sql);

        while (($row = fgetcsv($tempFile)) !== false) {
            $job = [
                'job_number' => getColumnValue($row, $headerMap, ['求人番号']),
                'company_name' => getColumnValue($row, $headerMap, ['事業所名漢字', '事業所名', '会社名']),
                'employment_type' => getColumnValue($row, $headerMap, ['雇用形態']),
                'job_title' => getColumnValue($row, $headerMap, ['職種']),
                'description' => getColumnValue($row, $headerMap, ['仕事の内容']),
                'license' => getColumnValue($row, $headerMap, ['必要な免許・資格']),
                'location' => getColumnValue($row, $headerMap, ['就業場所住所']),
                'salary' => getColumnValue($row, $headerMap, ['計（税込）（大学）', '賃金計／大学']),
                'work_time' => getColumnValue($row, $headerMap, ['就業時間１']),
                'overtime' => getColumnValue($row, $headerMap, ['時間外労働時間']),
                'holidays' => getColumnValue($row, $headerMap, ['休日']),
                'annual_holidays' => getColumnValue($row, $headerMap, ['年間休日数']),
                'company_feature' => getColumnValue($row, $headerMap, ['会社の特長']),
                'notes' => getColumnValue($row, $headerMap, ['補足事項']),
            ];

            if ($job['job_number'] === '' && $job['company_name'] === '' && $job['job_title'] === '') {
                continue;
            }

            try {
                $stmt->execute($job);
                $insertedCount++;
            } catch (PDOException $e) {
                if ($e->getCode() === '23000') {
                    $skippedCount++;
                } else {
                    throw $e;
                }
            }
        }

        fclose($tempFile);

        $resultMessage = "CSV取込が完了しました。追加：{$insertedCount}件 / 重複スキップ：{$skippedCount}件";
    }
}
?>
<!DOCTYPE html>
<html lang="ja">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>CSV取込結果 | ハロワマッチャー PHP版</title>
  <link rel="stylesheet" href="style.css">
</head>
<body>
  <header class="app-header">
    <div class="container">
      <p class="eyebrow">CSV IMPORT RESULT</p>
      <h1>CSV取込結果 <span>PHP版</span></h1>
      <p>求人CSVをMySQLに保存しました。</p>
    </div>
  </header>

  <main class="container">
    <section class="card">
      <h2>取込結果</h2>

      <?php if ($errorMessage): ?>
        <p class="message error"><?= h($errorMessage) ?></p>
      <?php else: ?>
        <p class="message"><?= h($resultMessage) ?></p>
      <?php endif; ?>

      <p style="margin-top: 24px;">
        <a class="button primary" href="jobs_index.php">求人一覧を見る</a>
        <a class="button secondary" href="csv_upload.php">別のCSVを取り込む</a>
        <a href="index.php" style="margin-left: 12px;">トップへ戻る</a>
      </p>
    </section>
  </main>

  <footer>
    <div class="container">ハロワマッチャー PHP版 — 学習用マッチング支援アプリ</div>
  </footer>
</body>
</html>