<?php
require_once 'auth.php';

requireLogin();
$userId = currentUserId();
require_once 'db.php';

// 復元処理は対象外案件一覧のPOSTフォームからだけ受け付けます。
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: match_trash.php');
    exit;
}

$matchId = filter_input(INPUT_POST, 'match_id', FILTER_VALIDATE_INT);
if ($matchId === false || $matchId === null || $matchId < 1) {
    header('Location: match_trash.php');
    exit;
}

// 対象外フラグを戻し、対象外にした日時も空にします。
try {
    $stmt = $pdo->prepare('
        UPDATE matches
        SET is_deleted = 0, deleted_at = NULL
        WHERE id = :match_id
          AND user_id = :user_id
          AND is_deleted = 1
    ');
    $stmt->execute([
        'match_id' => $matchId,
        'user_id' => $userId,
    ]);
} catch (PDOException $e) {
    error_log('Match restore database error: ' . $e->getMessage());
}

header('Location: match_trash.php');
exit;
