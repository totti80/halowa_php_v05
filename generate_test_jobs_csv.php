<?php
declare(strict_types=1);

date_default_timezone_set('Asia/Tokyo');

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit('このスクリプトはCLI専用です。' . PHP_EOL);
}

const DEFAULT_GENERATE_COUNT = 50;
const MAX_GENERATE_COUNT = 1000;

function fail(string $message): void {
    fwrite(STDERR, $message . PHP_EOL);
    exit(1);
}

function includesAny(string $text, array $keywords): bool {
    foreach ($keywords as $keyword) {
        if (mb_stripos($text, $keyword, 0, 'UTF-8') !== false) {
            return true;
        }
    }
    return false;
}

function generalizeJobCategory(string $title, string $description): string {
    $source = $title . ' ' . $description;
    $rules = [
        ['介護職', ['介護', 'ケア', 'ヘルパー']],
        ['看護職', ['看護', 'ナース']],
        ['医療・福祉職', ['医療', '福祉', '保育', '薬剤']],
        ['営業職', ['営業', 'セールス']],
        ['一般事務職', ['事務', '総務', '経理', '受付']],
        ['IT技術職', ['システム', 'エンジニア', 'プログラ', 'IT', 'ＳＥ', 'SE']],
        ['製造職', ['製造', '加工', '組立', '溶接', '工場']],
        ['建設・技術職', ['施工', '建設', '土木', '建築', '設計', '電気工事']],
        ['運輸職', ['運転', '配送', 'ドライバー', '物流']],
        ['販売・サービス職', ['販売', '接客', '店舗', '調理', '清掃']],
    ];

    foreach ($rules as [$category, $keywords]) {
        if (includesAny($source, $keywords)) {
            return $category;
        }
    }
    return 'その他の職種';
}

function generalizeEmploymentType(string $value): string {
    if (includesAny($value, ['正社員'])) {
        return '正社員';
    }
    if (includesAny($value, ['契約', '嘱託'])) {
        return '契約社員';
    }
    if (includesAny($value, ['パート', 'アルバイト'])) {
        return 'パート・アルバイト';
    }
    if (includesAny($value, ['派遣'])) {
        return '派遣社員';
    }
    return 'その他';
}

function extractPrefecture(string $location): string {
    $prefectures = [
        '北海道', '青森県', '岩手県', '宮城県', '秋田県', '山形県', '福島県',
        '茨城県', '栃木県', '群馬県', '埼玉県', '千葉県', '東京都', '神奈川県',
        '新潟県', '富山県', '石川県', '福井県', '山梨県', '長野県', '岐阜県',
        '静岡県', '愛知県', '三重県', '滋賀県', '京都府', '大阪府', '兵庫県',
        '奈良県', '和歌山県', '鳥取県', '島根県', '岡山県', '広島県', '山口県',
        '徳島県', '香川県', '愛媛県', '高知県', '福岡県', '佐賀県', '長崎県',
        '熊本県', '大分県', '宮崎県', '鹿児島県', '沖縄県',
    ];
    foreach ($prefectures as $prefecture) {
        if (str_contains($location, $prefecture)) {
            return $prefecture;
        }
    }
    return '都道府県未設定';
}

function generalizeHolidays(string $value): string {
    if (includesAny($value, ['土日祝', '土・日・祝', '土曜日、日曜日、祝日'])) {
        return '土日祝休み';
    }
    if (includesAny($value, ['シフト', '交替', 'ローテーション'])) {
        return 'シフト制';
    }
    if (includesAny($value, ['週休二日', '週休2日'])) {
        return '週休二日制';
    }
    return '会社カレンダーによる';
}

function generalizeLicense(string $value): string {
    if (includesAny($value, ['普通自動車', '運転免許'])) {
        return '普通自動車運転免許（業務により必要）';
    }
    if (includesAny($value, ['看護師'])) {
        return '看護師資格';
    }
    if (includesAny($value, ['介護福祉士'])) {
        return '介護福祉士資格';
    }
    if (includesAny($value, ['必須'])) {
        return '業務関連資格が必要';
    }
    return '不問または業務関連資格';
}

function generalizeWorkTime(string $value): string {
    if (preg_match('/([01]?\d|2[0-3])[:時][0-5]?\d?.*?([01]?\d|2[0-3])[:時][0-5]?\d?/u', $value, $matches)) {
        return sprintf('%02d:00～%02d:00の時間帯', (int)$matches[1], (int)$matches[2]);
    }
    return '所定労働時間内（詳細は応相談）';
}

function technicalProfiles(): array {
    return [
        [
            'title' => '機械設計',
            'description' => '産業機械の構想設計、部品設計、図面作成を担当します。使用スキル：機械製図、3D CAD。経験不問で、SolidWorks経験者は歓迎します。',
            'license' => '経験不問。SolidWorks歓迎。',
            'employment_type' => '正社員',
            'work_time' => '08:30～17:30',
            'holidays' => '土日祝休み',
            'condition' => '転勤なし。',
        ],
        [
            'title' => 'プラント設計',
            'description' => '架空プラント設備の基本設計、配置検討、図面確認を担当します。使用スキル：AutoCAD、設備設計。',
            'license' => '設計実務経験3年以上必須。AutoCAD必須。',
            'employment_type' => '正社員',
            'work_time' => '09:00～18:00',
            'holidays' => '週休二日制',
            'condition' => '国内出張あり。',
        ],
        [
            'title' => '配管設計',
            'description' => '設備配管のルート検討、レイアウト作成、設計図の修正を担当します。使用スキル：AutoCAD、配管図面。',
            'license' => 'AutoCAD必須。配管設計経験者歓迎。',
            'employment_type' => '正社員',
            'work_time' => '08:45～17:45',
            'holidays' => '土日祝休み',
            'condition' => '現地確認のため出張あり。',
        ],
        [
            'title' => '電気設計',
            'description' => '設備の電気回路設計、配線図作成、仕様確認を担当します。使用スキル：電気CAD、回路設計。',
            'license' => '電気系資格必須。電気設計経験者歓迎。',
            'employment_type' => '正社員',
            'work_time' => '08:30～17:15',
            'holidays' => '週休二日制',
            'condition' => '転勤あり。',
        ],
        [
            'title' => '制御設計',
            'description' => '生産設備の制御仕様作成、PLC設計、試運転支援を担当します。使用スキル：PLC、制御回路。',
            'license' => '制御設計またはPLC実務経験3年以上必須。',
            'employment_type' => '正社員',
            'work_time' => '09:00～17:45',
            'holidays' => '土日祝休み',
            'condition' => '試運転対応のため出張あり。',
        ],
        [
            'title' => 'CADオペレーター',
            'description' => '設計担当者の指示に基づき図面作成、修正、データ整理を担当します。使用スキル：AutoCAD、SolidWorks。',
            'license' => 'AutoCAD必須。SolidWorks歓迎。',
            'employment_type' => '契約社員',
            'work_time' => '09:00～18:00',
            'holidays' => '土日祝休み',
            'condition' => '契約更新の可能性あり。',
        ],
        [
            'title' => '生産技術',
            'description' => '製造工程の改善、設備導入支援、作業手順の標準化を担当します。使用スキル：工程改善、設備保全。経験不問です。',
            'license' => '経験不問。理工系分野の学習経験があれば歓迎。',
            'employment_type' => '正社員',
            'work_time' => '08:00～17:00',
            'holidays' => '会社カレンダーによる',
            'condition' => '将来的に転勤あり。',
        ],
        [
            'title' => '品質保証',
            'description' => '製品検査、品質データ分析、不具合原因の調査と改善支援を担当します。使用スキル：品質管理、データ分析。',
            'license' => '品質管理または品質保証の経験3年以上必須。',
            'employment_type' => '正社員',
            'work_time' => '08:30～17:30',
            'holidays' => '週休二日制',
            'condition' => '転勤なし。',
        ],
        [
            'title' => '施工管理',
            'description' => '架空工事案件の工程、安全、品質管理と協力会社との調整を担当します。使用スキル：工程管理、安全管理。',
            'license' => '施工管理技士必須。',
            'employment_type' => '正社員',
            'work_time' => '08:00～17:00',
            'holidays' => '週休二日制',
            'condition' => '担当現場への出張あり。',
        ],
        [
            'title' => '技術営業',
            'description' => '法人顧客への技術提案、仕様確認、見積作成、技術部門との調整を担当します。使用スキル：提案資料作成、顧客折衝。経験不問です。',
            'license' => '経験不問。普通自動車運転免許があれば歓迎。',
            'employment_type' => '契約社員',
            'work_time' => '09:00～18:00',
            'holidays' => '土日祝休み',
            'condition' => '転勤あり。顧客訪問のため出張あり。',
        ],
    ];
}

$countInput = $argv[1] ?? (string)DEFAULT_GENERATE_COUNT;
$count = filter_var($countInput, FILTER_VALIDATE_INT, [
    'options' => ['min_range' => 1, 'max_range' => MAX_GENERATE_COUNT],
]);
if ($count === false) {
    fail('生成件数は1～' . MAX_GENERATE_COUNT . 'の整数で指定してください。');
}
$mode = $argv[2] ?? 'normal';
if (!in_array($mode, ['normal', 'technical'], true)) {
    fail('生成モードは省略するか technical を指定してください。');
}
$isTechnicalMode = $mode === 'technical';

$configFile = __DIR__ . '/db.local.php';
if (!is_file($configFile)) {
    fail('ローカルDB設定 db.local.php が見つかりません。');
}
$config = require $configFile;

try {
    $pdo = new PDO(
        sprintf('mysql:host=%s;dbname=%s;charset=utf8mb4', $config['host'], $config['dbname']),
        $config['user'],
        $config['password'],
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]
    );
    $pdo->exec('START TRANSACTION READ ONLY');
    $technicalWhere = $isTechnicalMode ? '
        WHERE job_title REGEXP :technical_title_pattern
           OR description REGEXP :technical_description_pattern
    ' : '';
    $stmt = $pdo->prepare('
        SELECT
            job_title,
            description,
            license,
            location,
            employment_type,
            salary,
            work_time,
            overtime,
            holidays,
            annual_holidays
        FROM jobs
        ' . $technicalWhere . '
        ORDER BY id ASC
        LIMIT :limit
    ');
    if ($isTechnicalMode) {
        $technicalPattern = '設計|CAD|ＣＡＤ|生産技術|品質保証|品質管理|施工管理|技術営業|制御|プラント|配管';
        $stmt->bindValue(':technical_title_pattern', $technicalPattern, PDO::PARAM_STR);
        $stmt->bindValue(':technical_description_pattern', $technicalPattern, PDO::PARAM_STR);
    }
    $stmt->bindValue(':limit', $count, PDO::PARAM_INT);
    $stmt->execute();
    $jobs = $stmt->fetchAll();
    $pdo->rollBack();
} catch (PDOException $e) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('Test jobs CSV generation database error: ' . $e->getMessage());
    fail('ローカルDBから求人データを読み取れませんでした。');
}

if ($jobs === []) {
    fail('jobsテーブルに出力できる求人がありません。');
}

$outputDirectory = __DIR__ . '/generated_test_csv';
if (!is_dir($outputDirectory) && !mkdir($outputDirectory, 0775, true) && !is_dir($outputDirectory)) {
    fail('出力ディレクトリを作成できませんでした。');
}

try {
    $randomSuffix = bin2hex(random_bytes(3));
} catch (Exception $e) {
    fail('安全な出力ファイル名を生成できませんでした。');
}
$modePart = $isTechnicalMode ? 'technical_' : '';
$outputPath = $outputDirectory . '/test_jobs_' . $modePart . date('Ymd_His') . '_' . $randomSuffix . '.csv';
$handle = fopen($outputPath, 'x+b');
if ($handle === false) {
    fail('新しいCSVファイルを作成できませんでした。既存ファイルは上書きしていません。');
}

$headers = [
    '求人番号', '事業所名漢字', '雇用形態', '職種', '仕事の内容', '必要な免許・資格',
    '就業場所住所', '計（税込）（大学）', '就業時間１', '時間外労働時間', '休日',
    '年間休日数', '会社の特長', '補足事項',
];

fwrite($handle, "\xEF\xBB\xBF");
fputcsv($handle, $headers);

foreach ($jobs as $index => $job) {
    $sequence = $index + 1;
    $prefecture = extractPrefecture((string)$job['location']);

    if ($isTechnicalMode) {
        $profiles = technicalProfiles();
        $profile = $profiles[$index % count($profiles)];
        $category = $profile['title'];
        $description = $profile['description'];
        $license = $profile['license'];
        $employmentType = $profile['employment_type'];
        $salary = sprintf('月給 %s円', number_format(200000 + (($sequence - 1) % 26) * 10000));
        $workTime = $profile['work_time'];
        $overtime = $sequence % 3 === 0 ? '原則なし' : '月平均10～20時間程度';
        $holidays = $profile['holidays'];
        $annualHolidays = (string)(105 + (($sequence - 1) % 26));
        $notes = $profile['condition'] . ' テスト用の架空求人です。実在の企業・人物・住所とは関係ありません。';
    } else {
        $category = generalizeJobCategory((string)$job['job_title'], (string)$job['description']);
        $description = $category . 'に関する一般的な業務を担当します。具体的な業務内容は研修後に決定します。';
        $license = generalizeLicense((string)$job['license']);
        $employmentType = generalizeEmploymentType((string)$job['employment_type']);
        $salary = (string)$job['salary'];
        $workTime = generalizeWorkTime((string)$job['work_time']);
        $overtime = includesAny((string)$job['overtime'], ['なし', '無'])
            ? '原則なし'
            : '業務状況により発生する場合あり';
        $holidays = generalizeHolidays((string)$job['holidays']);
        $annualHolidays = preg_match('/\d{2,3}/', (string)$job['annual_holidays'], $matches)
            ? $matches[0]
            : '';
        $notes = 'テスト用に匿名化・架空化した求人です。実在の企業・人物・住所とは関係ありません。';
    }

    fputcsv($handle, [
        sprintf('TEST-%06d', $sequence),
        sprintf('株式会社サンプル企業%03d', $sequence),
        $employmentType,
        $category,
        $description,
        $license,
        $prefecture . 'サンプル市架空町' . (($sequence % 9) + 1) . '-' . (($sequence % 20) + 1),
        $salary,
        $workTime,
        $overtime,
        $holidays,
        $annualHolidays,
        '地域に根ざしたサービスを提供する架空の企業です。',
        $notes,
    ]);
}

fclose($handle);

echo count($jobs) . '件のテスト用CSVを生成しました。' . PHP_EOL;
echo '生成モード: ' . ($isTechnicalMode ? 'technical' : 'normal') . PHP_EOL;
echo '出力先: ' . $outputPath . PHP_EOL;
if (count($jobs) < $count) {
    echo '指定件数より元データが少ないため、取得できた件数のみ出力しました。' . PHP_EOL;
}
