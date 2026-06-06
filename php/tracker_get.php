<?php
/**
 * NEURA - tracker_get.php
 * Endpoint: GET /php/tracker_get.php
 * Fungsi : Mengambil semua aktivitas user (untuk AJAX / fetch API)
 *          Juga mengembalikan ringkasan statistik dashboard
 */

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

// ── Ambil semua aktivitas user (urut terbaru) ─────────────────
$stmt = $db->prepare(
    'SELECT id, activity, category, duration_min, notes, mood, activity_date, created_at
     FROM tracker
     WHERE user_id = ?
     ORDER BY activity_date DESC, created_at DESC'
);
$stmt->execute([$user['id']]);
$activities = $stmt->fetchAll();

// ── Statistik ringkasan ───────────────────────────────────────
$stats_stmt = $db->prepare(
    'SELECT
       COUNT(*) AS total_activities,
       COALESCE(SUM(duration_min), 0) AS total_minutes,
       COUNT(CASE WHEN activity_date = CURDATE() THEN 1 END) AS today_count
     FROM tracker
     WHERE user_id = ?'
);
$stats_stmt->execute([$user['id']]);
$stats = $stats_stmt->fetch();

// ── Aktivitas terakhir ────────────────────────────────────────
$last_stmt = $db->prepare(
    'SELECT activity, category, mood, activity_date
     FROM tracker
     WHERE user_id = ?
     ORDER BY activity_date DESC, created_at DESC
     LIMIT 1'
);
$last_stmt->execute([$user['id']]);
$last_activity = $last_stmt->fetch();

echo json_encode([
    'success'       => true,
    'activities'    => $activities,
    'stats'         => $stats,
    'last_activity' => $last_activity ?: null,
    'user'          => $user,
]);
