<?php
/**
 * NEURA - tracker_add.php
 * Endpoint: POST /php/tracker_add.php
 * Fungsi : Menambahkan aktivitas baru ke tabel tracker
 */

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method tidak diizinkan.']);
    exit;
}

require_once __DIR__ . '/koneksi.php';
require_once __DIR__ . '/session.php';

// Proteksi: hanya user yang sudah login
if (!isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized. Silakan login terlebih dahulu.']);
    exit;
}

$user = getSessionUser();

// Ambil dan sanitasi input
$activity      = trim(strip_tags($_POST['activity'] ?? ''));
$category      = trim($_POST['category'] ?? 'Other');
$duration_min  = (int) ($_POST['duration_min'] ?? 0);
$notes         = trim(strip_tags($_POST['notes'] ?? ''));
$mood          = trim($_POST['mood'] ?? 'Neutral');
$activity_date = trim($_POST['activity_date'] ?? date('Y-m-d'));

// ── Validasi ──────────────────────────────────────────────────
$allowed_categories = ['Work', 'Study', 'Exercise', 'Health', 'Personal', 'Other'];
$allowed_moods      = ['Happy', 'Neutral', 'Tired', 'Stressed', 'Focused'];

$errors = [];

if (empty($activity) || strlen($activity) < 3) {
    $errors[] = 'Nama aktivitas minimal 3 karakter.';
}

if (!in_array($category, $allowed_categories, true)) {
    $errors[] = 'Kategori tidak valid.';
}

if ($duration_min < 0 || $duration_min > 1440) {
    $errors[] = 'Durasi harus antara 0 dan 1440 menit.';
}

if (!in_array($mood, $allowed_moods, true)) {
    $errors[] = 'Mood tidak valid.';
}

if (!DateTime::createFromFormat('Y-m-d', $activity_date)) {
    $errors[] = 'Format tanggal tidak valid.';
}

if (!empty($errors)) {
    echo json_encode(['success' => false, 'message' => implode(' ', $errors)]);
    exit;
}

// ── Simpan ke database ────────────────────────────────────────
$db   = getDB();
$stmt = $db->prepare(
    'INSERT INTO tracker (user_id, activity, category, duration_min, notes, mood, activity_date)
     VALUES (?, ?, ?, ?, ?, ?, ?)'
);

$stmt->execute([
    $user['id'],
    $activity,
    $category,
    $duration_min,
    $notes ?: null,
    $mood,
    $activity_date
]);

echo json_encode([
    'success' => true,
    'message' => 'Aktivitas berhasil ditambahkan!'
]);
