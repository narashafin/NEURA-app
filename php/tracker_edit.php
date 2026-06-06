<?php
/**
 * NEURA - tracker_edit.php
 * Endpoint: POST /php/tracker_edit.php
 * Fungsi : Mengubah data aktivitas milik user yang sedang login
 */

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method tidak diizinkan.']);
    exit;
}

require_once __DIR__ . '/koneksi.php';
require_once __DIR__ . '/session.php';

if (!isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized.']);
    exit;
}

$user = getSessionUser();

// Ambil dan sanitasi input
$id            = (int) ($_POST['id'] ?? 0);
$activity      = trim(strip_tags($_POST['activity'] ?? ''));
$category      = trim($_POST['category'] ?? 'Other');
$duration_min  = (int) ($_POST['duration_min'] ?? 0);
$notes         = trim(strip_tags($_POST['notes'] ?? ''));
$mood          = trim($_POST['mood'] ?? 'Neutral');
$activity_date = trim($_POST['activity_date'] ?? '');

// ── Validasi ──────────────────────────────────────────────────
$allowed_categories = ['Work', 'Study', 'Exercise', 'Health', 'Personal', 'Other'];
$allowed_moods      = ['Happy', 'Neutral', 'Tired', 'Stressed', 'Focused'];

if ($id <= 0) {
    echo json_encode(['success' => false, 'message' => 'ID aktivitas tidak valid.']);
    exit;
}

if (empty($activity) || strlen($activity) < 3) {
    echo json_encode(['success' => false, 'message' => 'Nama aktivitas minimal 3 karakter.']);
    exit;
}

if (!in_array($category, $allowed_categories, true) || !in_array($mood, $allowed_moods, true)) {
    echo json_encode(['success' => false, 'message' => 'Kategori atau mood tidak valid.']);
    exit;
}

if (!DateTime::createFromFormat('Y-m-d', $activity_date)) {
    echo json_encode(['success' => false, 'message' => 'Format tanggal tidak valid.']);
    exit;
}

$db = getDB();

// ── Verifikasi kepemilikan: user hanya bisa edit miliknya sendiri ──
$check = $db->prepare('SELECT id FROM tracker WHERE id = ? AND user_id = ? LIMIT 1');
$check->execute([$id, $user['id']]);

if (!$check->fetch()) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Aktivitas tidak ditemukan atau bukan milik Anda.']);
    exit;
}

// ── Update data ───────────────────────────────────────────────
$stmt = $db->prepare(
    'UPDATE tracker
     SET activity = ?, category = ?, duration_min = ?, notes = ?, mood = ?, activity_date = ?
     WHERE id = ? AND user_id = ?'
);

$stmt->execute([
    $activity,
    $category,
    $duration_min,
    $notes ?: null,
    $mood,
    $activity_date,
    $id,
    $user['id']
]);

echo json_encode([
    'success' => true,
    'message' => 'Aktivitas berhasil diperbarui!'
]);
