<?php
date_default_timezone_set('Asia/Tokyo');
require_once 'auth.php';

requireLogin();
$userId = currentUserId();
require_once 'db.php';

function redirectToSavedMatches() {
    header('Location: saved_matches.php', true, 303);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirectToSavedMatches();
}

$action = $_POST['action'] ?? '';

if ($action === 'delete_one') {
    $matchId = filter_input(INPUT_POST, 'match_id', FILTER_VALIDATE_INT);
    if ($matchId === false || $matchId === null || $matchId <= 0) {
        redirectToSavedMatches();
    }

    // 旧フォームから呼ばれた場合も、物理削除せず論理削除に統一します。
    try {
        $stmt = $pdo->prepare('
            UPDATE matches
            SET is_deleted = 1, deleted_at = NOW()
            WHERE id = :id
              AND user_id = :user_id
              AND is_deleted = 0
        ');
        $stmt->execute([
            'id' => $matchId,
            'user_id' => $userId,
        ]);
    } catch (PDOException $e) {
        error_log('Legacy match delete database error: ' . $e->getMessage());
    }
    redirectToSavedMatches();
}

if ($action === 'delete_all') {
    // 古い全件削除フォームにも安全な論理削除で対応します。
    try {
        $stmt = $pdo->prepare('
            UPDATE matches
            SET is_deleted = 1, deleted_at = NOW()
            WHERE user_id = :user_id
              AND is_deleted = 0
        ');
        $stmt->execute(['user_id' => $userId]);
    } catch (PDOException $e) {
        error_log('Legacy match delete all database error: ' . $e->getMessage());
    }
    redirectToSavedMatches();
}

redirectToSavedMatches();
