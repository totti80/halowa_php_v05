<?php
date_default_timezone_set('Asia/Tokyo');
require_once 'db.php';

function h($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

$perPageOptions = [10, 25, 50, 100];
$perPage = filter_input(INPUT_GET, 'per_page', FILTER_VALIDATE_INT);
if (!in_array($perPage, $perPageOptions, true)) {
    $perPage = 25;
}

$page = filter_input(INPUT_GET, 'page', FILTER_VALIDATE_INT);
if ($page === false || $page === null || $page < 1) {
    $page = 1;
}

$sortOptions = [
    'id_desc' => 'id DESC',
    'id_asc' => 'id ASC',
    'job_number_asc' => 'job_number ASC',
    'job_title_asc' => 'job_title ASC',
    'company_name_asc' => 'company_name ASC',
    'location_asc' => 'location ASC',
    'created_desc' => 'created_at DESC',
    'created_asc' => 'created_at ASC',
];

$sortLabels = [
    'id_desc' => 'ID 新しい順',
    'id_asc' => 'ID 古い順',
    'job_number_asc' => '求人番号順',
    'job_title_asc' => '職種順',
    'company_name_asc' => '会社名順',
    'location_asc' => '勤務地順',
    'created_desc' => '登録日時 新しい順',
    'created_asc' => '登録日時 古い順',
];

$sort = isset($_GET['sort']) && is_string($_GET['sort']) ? $_GET['sort'] : 'id_desc';
if (!isset($sortOptions[$sort])) {
    $sort = 'id_desc';
}

$q = isset($_GET['q']) && is_string($_GET['q']) ? trim($_GET['q']) : '';
$searchColumns = [
    'job_number',
    'job_title',
    'company_name',
    'location',
    'employment_type',
    'salary',
    'holidays',
    'description',
    'license',
    'notes',
];
$whereSql = '';
$searchParams = [];

if ($q !== '') {
    $conditions = [];
    $keyword = '%' . $q . '%';
    foreach ($searchColumns as $index => $column) {
        $placeholder = ':keyword_' . $index;
        $conditions[] = $column . ' LIKE ' . $placeholder;
        $searchParams[$placeholder] = $keyword;
    }
    $whereSql = ' WHERE ' . implode(' OR ', $conditions);
}

$countStmt = $pdo->prepare('SELECT COUNT(*) AS total FROM jobs' . $whereSql);
foreach ($searchParams as $placeholder => $value) {
    $countStmt->bindValue($placeholder, $value, PDO::PARAM_STR);
}
$countStmt->execute();
$totalCount = (int)$countStmt->fetch()['total'];

$registeredCount = $totalCount;
if ($q !== '') {
    $registeredCount = (int)$pdo->query('SELECT COUNT(*) AS total FROM jobs')->fetch()['total'];
}

$totalPages = max(1, (int)ceil($totalCount / $perPage));
$page = min($page, $totalPages);
$offset = ($page - 1) * $perPage;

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
    FROM jobs' . $whereSql . '
    ORDER BY ' . $sortOptions[$sort] . '
    LIMIT :limit OFFSET :offset
';

$stmt = $pdo->prepare($sql);
foreach ($searchParams as $placeholder => $value) {
    $stmt->bindValue($placeholder, $value, PDO::PARAM_STR);
}
$stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->execute();
$jobs = $stmt->fetchAll();

$rangeStart = $totalCount > 0 ? $offset + 1 : 0;
$rangeEnd = min($offset + $perPage, $totalCount);

function jobsPageUrl($targetPage, $q, $sort, $perPage) {
    $params = [
        'page' => $targetPage,
        'per_page' => $perPage,
        'sort' => $sort,
    ];
    if ($q !== '') {
        $params['q'] = $q;
    }

    return 'jobs_index.php?' . http_build_query($params, '', '&', PHP_QUERY_RFC3986);
}
?>
<!DOCTYPE html>
<html lang="ja">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>求人一覧 | ハロワマッチャー PHP版</title>
  <link rel="stylesheet" href="style.css?v=<?= h(filemtime(__DIR__ . '/style.css')) ?>">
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
          <h2>求人データベース</h2>
          <p>登録済み求人 <?= h($registeredCount) ?>件</p>
        </div>
        <span class="count-badge"><?= h($totalCount) ?>件<?= $q !== '' ? '該当' : '' ?></span>
      </div>

      <div class="job-controls">
        <form action="jobs_index.php" method="get" class="job-filter-form">
          <label class="job-search-field">
            検索キーワード
            <input type="text" name="q" value="<?= h($q) ?>" placeholder="例：設計、加古川、AutoCAD、施工管理">
          </label>

          <label>
            並べ替え
            <select name="sort">
              <?php foreach ($sortLabels as $value => $label): ?>
                <option value="<?= h($value) ?>" <?= $sort === $value ? 'selected' : '' ?>><?= h($label) ?></option>
              <?php endforeach; ?>
            </select>
          </label>

          <label>
            表示件数
            <select name="per_page">
              <?php foreach ($perPageOptions as $option): ?>
                <option value="<?= h($option) ?>" <?= $perPage === $option ? 'selected' : '' ?>><?= h($option) ?>件</option>
              <?php endforeach; ?>
            </select>
          </label>

          <button type="submit" class="button primary">検索</button>
          <a class="button secondary" href="jobs_index.php">検索をリセット</a>
        </form>
      </div>

      <p class="range-summary">
        <?php if ($totalCount > 0): ?>
          <?= h($rangeStart) ?>〜<?= h($rangeEnd) ?>件目を表示しています。
        <?php else: ?>
          表示できる求人は0件です。
        <?php endif; ?>
      </p>

      <?php if ($registeredCount === 0): ?>
        <div class="empty-state">
          まだ求人データがありません。先にCSVを取り込んでください。
        </div>
      <?php elseif ($totalCount === 0): ?>
        <div class="empty-state">
          条件に一致する求人が見つかりませんでした。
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

        <?php if ($totalPages > 1): ?>
          <nav class="pagination" aria-label="求人一覧のページ送り">
            <?php if ($page > 1): ?>
              <a class="page-link" href="<?= h(jobsPageUrl(1, $q, $sort, $perPage)) ?>">最初へ</a>
              <a class="page-link" href="<?= h(jobsPageUrl($page - 1, $q, $sort, $perPage)) ?>">前へ</a>
            <?php else: ?>
              <span class="page-link disabled">最初へ</span>
              <span class="page-link disabled">前へ</span>
            <?php endif; ?>

            <?php
              $startPage = max(1, $page - 2);
              $endPage = min($totalPages, $page + 2);
            ?>
            <?php for ($pageNumber = $startPage; $pageNumber <= $endPage; $pageNumber++): ?>
              <?php if ($pageNumber === $page): ?>
                <span class="page-link active" aria-current="page"><?= h($pageNumber) ?></span>
              <?php else: ?>
                <a class="page-link" href="<?= h(jobsPageUrl($pageNumber, $q, $sort, $perPage)) ?>"><?= h($pageNumber) ?></a>
              <?php endif; ?>
            <?php endfor; ?>

            <?php if ($page < $totalPages): ?>
              <a class="page-link" href="<?= h(jobsPageUrl($page + 1, $q, $sort, $perPage)) ?>">次へ</a>
              <a class="page-link" href="<?= h(jobsPageUrl($totalPages, $q, $sort, $perPage)) ?>">最後へ</a>
            <?php else: ?>
              <span class="page-link disabled">次へ</span>
              <span class="page-link disabled">最後へ</span>
            <?php endif; ?>
          </nav>
        <?php endif; ?>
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
