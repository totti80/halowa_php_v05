<?php
date_default_timezone_set('Asia/Tokyo');
require_once 'db.php';

function redirectToSavedMatches($deleted = '') {
    $location = 'saved_matches.php';
    if ($deleted !== '') {
        $location .= '?deleted=' . rawurlencode($deleted);
    }

    header('Location: ' . $location, true, 303);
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

    $stmt = $pdo->prepare('DELETE FROM matches WHERE id = :id');
    $stmt->execute(['id' => $matchId]);
    redirectToSavedMatches('one');
}

if ($action === 'delete_all') {
    $pdo->exec('DELETE FROM matches');
    redirectToSavedMatches('all');
}

redirectToSavedMatches();
