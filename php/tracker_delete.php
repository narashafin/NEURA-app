<?php
/**
 * NEURA - tracker_delete.php
 * Endpoint: POST /php/tracker_delete.php
 * Fungsi : Menghapus aktivitas milik user yang sedang login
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
$id   = (int) ($_POST['id'] ?? 0);

if ($id <= 0) {
    echo json_encode(['success' => false, 'message' => 'ID aktivitas tidak valid.']);
    exit;
}

$db = getDB();

// ── Verifikasi kepemilikan sebelum hapus ──────────────────────
$check = $db->prepare('SELECT id FROM tracker WHERE id = ? AND user_id = ? LIMIT 1');
$check->execute([$id, $user['id']]);

if (!$check->fetch()) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Aktivitas tidak ditemukan atau bukan milik Anda.']);
    exit;
}

$stmt = $db->prepare('DELETE FROM tracker WHERE id = ? AND user_id = ?');
$stmt->execute([$id, $user['id']]);

echo json_encode([
    'success' => true,
    'message' => 'Aktivitas berhasil dihapus.'
]);
