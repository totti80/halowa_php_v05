<?php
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
$stmt = $pdo->prepare('
    UPDATE matches
    SET is_deleted = 0, deleted_at = NULL
    WHERE id = :match_id AND is_deleted = 1
');
$stmt->execute(['match_id' => $matchId]);

header('Location: match_trash.php');
exit;
