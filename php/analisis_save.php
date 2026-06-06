<?php
/**
 * NEURA - analisis_save.php
 * Endpoint: POST /php/analisis_save.php
 *
 * Menyimpan hasil analisis stres (ML + Rule) ke tabel analisis_results.
 * Dipanggil dari JavaScript setelah semua proses selesai.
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

// Baca JSON body
$raw  = file_get_contents('php://input');
$body = json_decode($raw, true);

if (!$body) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Data tidak valid.']);
    exit;
}

// Ambil dan validasi field
$ml_label       = trim($body['ml_label']       ?? '');
$ml_score       = (float)($body['ml_score']    ?? 0);
$rule_signal    = trim($body['rule_signal']    ?? 'low');
$final_label    = trim($body['final_label']    ?? '');
$kuesioner_data = $body['kuesioner_data']      ?? [];
$keystroke_data = $body['keystroke_data']      ?? [];

// Validasi nilai yang diizinkan
$allowed_labels  = ['Low', 'Medium', 'High'];
$allowed_signals = ['low', 'medium', 'high', 'neutral'];

if (!in_array($ml_label, $allowed_labels, true)) {
    echo json_encode(['success' => false, 'message' => 'Label ML tidak valid.']);
    exit;
}

if (!in_array($rule_signal, $allowed_signals, true)) {
    echo json_encode(['success' => false, 'message' => 'Rule signal tidak valid.']);
    exit;
}

if (empty($final_label)) {
    echo json_encode(['success' => false, 'message' => 'Final label kosong.']);
    exit;
}

// Simpan ke database
$db   = getDB();
$stmt = $db->prepare(
    'INSERT INTO analisis_results
        (user_id, ml_label, ml_score, rule_signal, final_label, kuesioner_data, keystroke_data)
     VALUES (?, ?, ?, ?, ?, ?, ?)'
);

$stmt->execute([
    $user['id'],
    $ml_label,
    $ml_score,
    $rule_signal,
    $final_label,
    json_encode($kuesioner_data),
    json_encode($keystroke_data),
]);

echo json_encode([
    'success' => true,
    'message' => 'Hasil analisis berhasil disimpan.',
    'id'      => (int) $db->lastInsertId(),
]);