-- ============================================================
-- ハロワマッチャー PHP版 V0.4 第4段階
-- matches.user_id の NOT NULL・索引・外部キー制約の確定
-- 対象: MariaDB 10.4.32
-- ============================================================
-- このファイルは一括実行せず、各段階の確認結果を見ながら実行してください。
-- ALTER TABLE は暗黙コミットされるため、トランザクションの ROLLBACK では戻せません。
-- 実行前に必ずDB全体のバックアップを取得し、アプリからの書込みを停止してください。

-- ------------------------------------------------------------
-- 1. 事前確認
-- ------------------------------------------------------------

-- 1-1. NULLのuser_idが0件であることを確認します。
SELECT COUNT(*) AS null_user_count
FROM matches
WHERE user_id IS NULL;

-- 1-2. usersに存在しないuser_idが0件であることを確認します。
SELECT COUNT(*) AS orphan_user_count
FROM matches
LEFT JOIN users ON users.id = matches.user_id
WHERE matches.user_id IS NOT NULL
  AND users.id IS NULL;

-- 1-3. 現在のテーブル定義、索引、外部キーを確認します。
SHOW CREATE TABLE matches;
SHOW INDEX FROM matches;

SELECT
    CONSTRAINT_NAME,
    COLUMN_NAME,
    REFERENCED_TABLE_NAME,
    REFERENCED_COLUMN_NAME
FROM information_schema.KEY_COLUMN_USAGE
WHERE TABLE_SCHEMA = DATABASE()
  AND TABLE_NAME = 'matches'
  AND REFERENCED_TABLE_NAME IS NOT NULL
ORDER BY CONSTRAINT_NAME, ORDINAL_POSITION;

-- 1-4. 追加予定の索引名が未使用（0件）であることを確認します。
SELECT COUNT(*) AS same_index_name_count
FROM information_schema.STATISTICS
WHERE TABLE_SCHEMA = DATABASE()
  AND TABLE_NAME = 'matches'
  AND INDEX_NAME = 'idx_matches_user_deleted';

-- 1-5. user_idに対する外部キーが未作成（0件）であることを確認します。
SELECT COUNT(*) AS user_id_foreign_key_count
FROM information_schema.KEY_COLUMN_USAGE
WHERE TABLE_SCHEMA = DATABASE()
  AND TABLE_NAME = 'matches'
  AND COLUMN_NAME = 'user_id'
  AND REFERENCED_TABLE_NAME IS NOT NULL;

-- 1-6. 追加予定の外部キー名が未使用（0件）であることを確認します。
SELECT COUNT(*) AS same_foreign_key_name_count
FROM information_schema.TABLE_CONSTRAINTS
WHERE CONSTRAINT_SCHEMA = DATABASE()
  AND CONSTRAINT_NAME = 'fk_matches_user'
  AND CONSTRAINT_TYPE = 'FOREIGN KEY';

-- 次の条件をすべて満たす場合だけ、手順2へ進んでください。
--   null_user_count = 0
--   orphan_user_count = 0
--   same_index_name_count = 0
--   user_id_foreign_key_count = 0
--   same_foreign_key_name_count = 0
--   matches.user_id と users.id がともに INT UNSIGNED

-- ------------------------------------------------------------
-- 2. user_idをNOT NULLへ変更
-- ------------------------------------------------------------
ALTER TABLE matches
    MODIFY COLUMN user_id INT UNSIGNED NOT NULL;

-- 変更結果を確認します。Null欄がNOであることを確認してください。
SHOW FULL COLUMNS FROM matches LIKE 'user_id';

-- ------------------------------------------------------------
-- 3. 複合索引を追加
-- ------------------------------------------------------------
-- 手順1-4が0件の場合だけ実行してください。
ALTER TABLE matches
    ADD INDEX idx_matches_user_deleted (user_id, is_deleted);

-- 追加結果を確認します。
SHOW INDEX FROM matches WHERE Key_name = 'idx_matches_user_deleted';

-- ------------------------------------------------------------
-- 4. users.idへの外部キーを追加
-- ------------------------------------------------------------
-- 手順1-5と1-6が0件で、usersとmatchesがInnoDBであることを確認してから実行してください。
ALTER TABLE matches
    ADD CONSTRAINT fk_matches_user
        FOREIGN KEY (user_id)
        REFERENCES users (id)
        ON UPDATE RESTRICT
        ON DELETE RESTRICT;

-- ------------------------------------------------------------
-- 5. 事後確認
-- ------------------------------------------------------------

-- 5-1. user_idの型とNULL制約を確認します。
SHOW FULL COLUMNS FROM matches LIKE 'user_id';

-- 5-2. 複合索引を確認します。
SHOW INDEX FROM matches WHERE Key_name = 'idx_matches_user_deleted';

-- 5-3. 外部キーと参照動作を確認します。
SELECT
    kcu.CONSTRAINT_NAME,
    kcu.COLUMN_NAME,
    kcu.REFERENCED_TABLE_NAME,
    kcu.REFERENCED_COLUMN_NAME,
    rc.UPDATE_RULE,
    rc.DELETE_RULE
FROM information_schema.KEY_COLUMN_USAGE AS kcu
INNER JOIN information_schema.REFERENTIAL_CONSTRAINTS AS rc
    ON rc.CONSTRAINT_SCHEMA = kcu.CONSTRAINT_SCHEMA
   AND rc.CONSTRAINT_NAME = kcu.CONSTRAINT_NAME
   AND rc.TABLE_NAME = kcu.TABLE_NAME
WHERE kcu.TABLE_SCHEMA = DATABASE()
  AND kcu.TABLE_NAME = 'matches'
  AND kcu.COLUMN_NAME = 'user_id';

-- 5-4. NULLと孤立参照が0件であることを再確認します。
SELECT COUNT(*) AS null_user_count_after
FROM matches
WHERE user_id IS NULL;

SELECT COUNT(*) AS orphan_user_count_after
FROM matches
LEFT JOIN users ON users.id = matches.user_id
WHERE users.id IS NULL;

SHOW CREATE TABLE matches;

-- ------------------------------------------------------------
-- 6. ロールバック方法（必要な場合だけ、逆順に個別実行）
-- ------------------------------------------------------------
-- 制約追加後のデータを含めて完全に戻す場合は、事前バックアップを復元してください。
-- スキーマ制約だけを戻す場合は、存在を確認してから次を逆順に実行します。
--
-- ALTER TABLE matches DROP FOREIGN KEY fk_matches_user;
-- ALTER TABLE matches DROP INDEX idx_matches_user_deleted;
-- ALTER TABLE matches MODIFY COLUMN user_id INT UNSIGNED NULL;
--
-- 外部キー名や索引名が異なる場合は、SHOW CREATE TABLE / SHOW INDEX の実名を使用してください。
