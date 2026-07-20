-- ============================================================
-- ハロワマッチャー PHP版 V0.4 第2段階
-- matches.user_id の追加と既存案件の所有者割り当て
-- ============================================================
-- 各セクションの結果を確認してから、次へ進んでください。
-- 移行中は新しい案件が保存されないようにしてください。

-- 1. 登録済みユーザーを確認します。
--    ここで、既存案件の移行先にするユーザーの id を確認してください。
SELECT id, name, email, created_at
FROM users
ORDER BY id;

-- 2. matches の現在件数を確認します。
SELECT COUNT(*) AS matches_count_before
FROM matches;

-- 3. user_id を NULL 許可で追加します。
--    今回は NOT NULL、索引、外部キーを設定しません。
ALTER TABLE matches
    ADD COLUMN user_id INT UNSIGNED NULL AFTER id;

-- 4. user_id が指定どおり追加されたことを確認します。
SHOW FULL COLUMNS FROM matches LIKE 'user_id';

-- 5. 所有者が未設定の既存案件数を確認します。
SELECT COUNT(*) AS matches_without_user_before
FROM matches
WHERE user_id IS NULL;

-- 6. 移行先ユーザーIDを指定します。
--    下の NULL を、手順1で確認した実在するユーザーIDへ手動で置き換えてください。
--    例示の固定IDは使用していません。NULLのままでは次のUPDATEは1件も更新しません。
SET @migration_user_id = NULL;

-- 設定したIDと対象ユーザーを必ず確認してください。
SELECT @migration_user_id AS migration_user_id;
SELECT id, name, email
FROM users
WHERE id = @migration_user_id;

-- 上のSELECTで移行先ユーザーが1件だけ表示されたことを確認してから実行してください。
UPDATE matches
SET user_id = @migration_user_id
WHERE user_id IS NULL
  AND @migration_user_id IS NOT NULL;

-- UPDATEで実際に変更された件数を確認します。
SELECT ROW_COUNT() AS migrated_matches_count;

-- 7. 所有者未設定の案件が残っていないか確認します。
SELECT COUNT(*) AS matches_without_user_after
FROM matches
WHERE user_id IS NULL;

-- 8. ユーザーごとの案件件数を確認します。
SELECT user_id, COUNT(*) AS matches_count
FROM matches
GROUP BY user_id
ORDER BY user_id;
