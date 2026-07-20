<?php
require_once 'auth.php';

requireLogin();
$userId = currentUserId();
require_once 'db.php';

// 論理削除は一覧画面のPOSTフォームからだけ受け付けます。
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: saved_matches.php');
    exit;
}

$matchId = filter_input(INPUT_POST, 'match_id', FILTER_VALIDATE_INT);
if ($matchId === false || $matchId === null || $matchId < 1) {
    header('Location: saved_matches.php');
    exit;
}

// レコード自体は削除せず、対象外フラグと日時を記録します。
try {
    $stmt = $pdo->prepare('
        UPDATE matches
        SET is_deleted = 1, deleted_at = NOW()
        WHERE id = :match_id
          AND user_id = :user_id
          AND is_deleted = 0
    ');
    $stmt->execute([
        'match_id' => $matchId,
        'user_id' => $userId,
    ]);
} catch (PDOException $e) {
    error_log('Match soft delete database error: ' . $e->getMessage());
}

header('Location: saved_matches.php');
exit;
