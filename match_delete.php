<?php
date_default_timezone_set('Asia/Tokyo');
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
    $stmt = $pdo->prepare('
        UPDATE matches
        SET is_deleted = 1, deleted_at = NOW()
        WHERE id = :id AND is_deleted = 0
    ');
    $stmt->execute(['id' => $matchId]);
    redirectToSavedMatches();
}

if ($action === 'delete_all') {
    // 古い全件削除フォームにも安全な論理削除で対応します。
    $pdo->exec('UPDATE matches SET is_deleted = 1, deleted_at = NOW() WHERE is_deleted = 0');
    redirectToSavedMatches();
}

redirectToSavedMatches();
