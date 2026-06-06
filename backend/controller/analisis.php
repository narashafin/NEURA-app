<?php
/**
 * NEURA - analisis.php (Controller)
 * Endpoint: POST /backend/controller/analisis.php
 *
 * Tugas controller ini:
 * 1. Terima data keystroke dari JavaScript (JSON body)
 * 2. Panggil rule_stress.php untuk analisis IF-THEN
 * 3. Kembalikan sinyal rule ke JavaScript
 *    (Model ML dipanggil di sisi JavaScript/browser via TensorFlow.js)
 */

header('Content-Type: application/json');

// Hanya izinkan POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method tidak diizinkan.']);
    exit;
}

// Ambil session
require_once __DIR__ . '/../../php/session.php';

if (!isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized. Silakan login.']);
    exit;
}

// Baca body JSON dari JavaScript (fetch API mengirim JSON)
$raw  = file_get_contents('php://input');
$body = json_decode($raw, true);

if (!$body || !isset($body['keystroke'])) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Data keystroke tidak ditemukan.']);
    exit;
}

// Panggil Rule-Based Reasoning
require_once __DIR__ . '/../rules/rule_stress.php';

$keystroke_data = $body['keystroke'];
$rule_result    = analyzeKeystroke($keystroke_data);

// Kembalikan hasil rule ke JavaScript
// JavaScript yang akan gabungkan ini dengan hasil model TF.js
echo json_encode([
    'success'     => true,
    'rule_signal' => $rule_result['signal'],   // 'low' | 'medium' | 'high'
    'rule_score'  => $rule_result['score'],    // 0–100
    'rule_reasons'=> $rule_result['reasons'],  // penjelasan
    'metrics'     => $rule_result['metrics'],  // data mentah
]);