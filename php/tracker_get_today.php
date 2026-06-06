<?php
header('Content-Type: application/json');
require_once __DIR__ . '/koneksi.php';
require_once __DIR__ . '/session.php';

if (!isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized.']);
    exit;
}

$user = getSessionUser();
$db   = getDB();

$date = $_GET['date'] ?? date('Y-m-d');

$stmt = $db->prepare(
    'SELECT id, activity, category, duration_min, notes, mood, activity_date
     FROM tracker
     WHERE user_id = ? AND activity_date = ?
     ORDER BY created_at DESC'
);
$stmt->execute([$user['id'], $date]);
$rows = $stmt->fetchAll();

echo json_encode(['success' => true, 'data' => $rows, 'date' => $date]);
