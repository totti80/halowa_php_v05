-- ============================================================
-- 保存済み案件（matchesテーブル）のCRUD課題用設定
-- phpMyAdminで使用するデータベースを選んでから実行してください。
-- ============================================================

-- IF NOT EXISTSにより、すでにあるカラムは重複して追加されません。
ALTER TABLE matches
    ADD COLUMN IF NOT EXISTS status VARCHAR(50) DEFAULT '未対応',
    ADD COLUMN IF NOT EXISTS memo TEXT NULL,
    ADD COLUMN IF NOT EXISTS is_deleted TINYINT(1) NOT NULL DEFAULT 0,
    ADD COLUMN IF NOT EXISTS deleted_at DATETIME NULL;

-- 論理削除された案件を絞り込む際に利用できる索引の参考SQLです。
-- 同名の索引がまだない場合だけ、必要に応じて実行してください。
-- CREATE INDEX idx_matches_is_deleted ON matches (is_deleted);
