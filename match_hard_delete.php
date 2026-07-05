<?php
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
$stmt = $pdo->prepare('DELETE FROM matches WHERE id = :match_id');
$stmt->execute(['match_id' => $matchId]);

header('Location: match_trash.php');
exit;
