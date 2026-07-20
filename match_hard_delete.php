<?php
require_once 'auth.php';

requireLogin();
$userId = currentUserId();
require_once 'db.php';

// 物理削除は元に戻せないため、POSTだけを受け付けます。
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: match_trash.php');
    exit;
}

$matchId = filter_input(INPUT_POST, 'match_id', FILTER_VALIDATE_INT);
if ($matchId === false || $matchId === null || $matchId < 1) {
    header('Location: match_trash.php');
    exit;
}

// 指定された保存済み案件をmatchesテーブルから完全に削除します。
try {
    $stmt = $pdo->prepare('
        DELETE FROM matches
        WHERE id = :match_id
          AND user_id = :user_id
          AND is_deleted = 1
    ');
    $stmt->execute([
        'match_id' => $matchId,
        'user_id' => $userId,
    ]);
} catch (PDOException $e) {
    error_log('Match hard delete database error: ' . $e->getMessage());
}

header('Location: match_trash.php');
exit;
