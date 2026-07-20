<?php
require_once 'auth.php';

requireLogin();
$userId = currentUserId();
require_once 'db.php';

// UPDATE処理は編集フォームからのPOSTだけを受け付けます。
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: saved_matches.php');
    exit;
}

$matchId = filter_input(INPUT_POST, 'match_id', FILTER_VALIDATE_INT);
$status = trim((string)($_POST['status'] ?? ''));
$memo = trim((string)($_POST['memo'] ?? ''));

// IDと必須項目のステータスを検証してからSQLを実行します。
if ($matchId === false || $matchId === null || $matchId < 1 || $status === '') {
    header('Location: saved_matches.php');
    exit;
}

// プリペアドステートメントを使い、受け取った値を安全に更新します。
try {
    $stmt = $pdo->prepare('
        UPDATE matches
        SET status = :status, memo = :memo
        WHERE id = :match_id
          AND user_id = :user_id
          AND is_deleted = 0
    ');
    $stmt->execute([
        'status' => $status,
        'memo' => $memo !== '' ? $memo : null,
        'match_id' => $matchId,
        'user_id' => $userId,
    ]);
} catch (PDOException $e) {
    error_log('Match update database error: ' . $e->getMessage());
    exit('案件を更新できませんでした。時間をおいて再度お試しください。');
}

if ($stmt->rowCount() === 0) {
    header('Location: saved_matches.php');
    exit;
}

header('Location: saved_matches.php');
exit;
