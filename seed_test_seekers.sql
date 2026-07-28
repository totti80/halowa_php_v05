-- halowa_php_test 専用：設計・技術職求人のマッチングテスト用架空求職者
-- 実在する人物の情報は含みません。既存データの更新・削除やスキーマ変更は行いません。
-- seekers.name には一意制約がないため、固定の架空名を識別子として NOT EXISTS で重複を抑止します。
-- 実行前確認（10件なら再実行時に追加されません）：
-- SELECT COUNT(*) AS existing_seed_count
-- FROM halowa_php_test.seekers
-- WHERE name LIKE '架空技術求職者__';

-- USE halowa_php_test;

START TRANSACTION;

INSERT INTO seekers (
    name,
    desired_job,
    desired_location,
    employment_type,
    min_salary,
    skills,
    holidays,
    memo
)
SELECT
    seed.name,
    seed.desired_job,
    seed.desired_location,
    seed.employment_type,
    seed.min_salary,
    seed.skills,
    seed.holidays,
    seed.memo
FROM (
    -- 01: 機械設計の経験年数、AutoCAD・SolidWorks、給与、休日、勤務地の一致分岐を確認
    SELECT
        '架空技術求職者01' AS name,
        '機械設計' AS desired_job,
        '兵庫県' AS desired_location,
        '正社員' AS employment_type,
        320000 AS min_salary,
        '機械設計経験5年、AutoCAD、SolidWorks' AS skills,
        '年間休日115日以上、土日祝休み希望' AS holidays,
        '機械設計経験5年。正社員希望。兵庫県勤務を希望する架空のテストデータ。' AS memo

    UNION ALL

    -- 02: 未経験可、AutoCAD学習中、契約社員可、20万円台給与の分岐を確認
    SELECT
        '架空技術求職者02',
        'CADオペレーター（経験不問求人を希望）',
        '大阪府',
        '契約社員可',
        220000,
        '実務未経験、AutoCAD学習中',
        '週休二日制希望',
        '未経験CAD志望。経験不問求人を希望し、契約社員も可とする架空のテストデータ。'

    UNION ALL

    -- 03: 配管設計経験3年、AutoCAD必須、出張可、転勤不可の分岐を確認
    SELECT
        '架空技術求職者03',
        '配管設計',
        '岡山県',
        '正社員',
        300000,
        '配管設計経験3年、AutoCAD、出張可',
        '年間休日110日以上希望',
        '出張可、転勤不可。岡山県での勤務を希望する架空のテストデータ。'

    UNION ALL

    -- 04: 電気設計経験、電気系資格必須、38万円以上、勤務地の分岐を確認
    SELECT
        '架空技術求職者04',
        '電気設計',
        '神奈川県',
        '正社員',
        380000,
        '電気設計経験7年、電気系資格あり、回路設計、電気CAD',
        '土日祝休み希望',
        '電気系資格を保有。正社員を希望する架空のテストデータ。'

    UNION ALL

    -- 05: 制御設計経験3年以上、PLC、土日休み、給与の分岐を確認
    SELECT
        '架空技術求職者05',
        '制御設計',
        '愛知県',
        '正社員',
        330000,
        '制御設計経験4年、PLC、制御回路',
        '土日休み希望',
        'PLCを使用した制御設計経験4年。愛知県勤務を希望する架空のテストデータ。'

    UNION ALL

    -- 06: 施工管理経験、施工管理技士必須、出張可、36万円以上の分岐を確認
    SELECT
        '架空技術求職者06',
        '施工管理',
        '京都府',
        '正社員',
        360000,
        '施工管理経験6年、施工管理技士、工程管理、安全管理、出張可',
        '週休二日制希望',
        '施工管理技士資格あり。出張可とする架空のテストデータ。'

    UNION ALL

    -- 07: 生産技術経験、地元限定、転勤不可と「転勤あり求人」の懸念分岐を確認
    SELECT
        '架空技術求職者07',
        '生産技術',
        '兵庫県',
        '正社員',
        350000,
        '生産技術経験8年、工程改善、設備導入、設備保全',
        '会社カレンダー可、年間休日110日以上希望',
        '地元勤務限定、転勤不可。兵庫県内のみを希望する架空のテストデータ。'

    UNION ALL

    -- 08: 品質保証経験3年以上、年間休日120日、31万円以上の分岐を確認
    SELECT
        '架空技術求職者08',
        '品質保証',
        '滋賀県',
        '正社員',
        310000,
        '品質保証経験5年、品質管理、データ分析、不具合原因調査',
        '年間休日120日以上希望',
        '品質保証経験5年。休日条件を重視する架空のテストデータ。'

    UNION ALL

    -- 09: 技術営業経験、顧客折衝、契約社員不可、40万円以上の懸念分岐を確認
    SELECT
        '架空技術求職者09',
        '技術営業',
        '東京都',
        '正社員のみ',
        400000,
        '技術営業経験10年、顧客折衝、技術提案、見積作成',
        '土日祝休み希望',
        '契約社員不可。正社員のみを希望する架空のテストデータ。'

    UNION ALL

    -- 10: プラント設計経験3年未満、勤務地柔軟、出張可、28万円以上の分岐を確認
    SELECT
        '架空技術求職者10',
        'プラント設計',
        '勤務地は全国で相談可',
        '正社員',
        280000,
        'プラント設計経験2年、AutoCAD、設備設計、出張可',
        '年間休日110日以上希望',
        '若手想定。勤務地は柔軟に相談でき、出張可とする架空のテストデータ。'
) AS seed
WHERE NOT EXISTS (
    SELECT 1
    FROM seekers AS existing
    WHERE existing.name = seed.name
);

COMMIT;

-- 実行後確認：seeded_count が 10 で、各架空名が1件ずつなら正常です。
SELECT COUNT(*) AS seeded_count
FROM seekers
WHERE name LIKE '架空技術求職者__';

SELECT
    name,
    desired_job,
    desired_location,
    employment_type,
    min_salary,
    skills,
    holidays,
    memo
FROM seekers
WHERE name LIKE '架空技術求職者__'
ORDER BY name;
