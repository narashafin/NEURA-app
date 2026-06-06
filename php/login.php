<?php
/**
 * NEURA - login.php
 * Endpoint: POST /php/login.php
 * Fungsi : Autentikasi user dan buat session
 */

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method tidak diizinkan.']);
    exit;
}

require_once __DIR__ . '/koneksi.php';
require_once __DIR__ . '/session.php';

// Ambil dan sanitasi input
$email    = trim(strtolower($_POST['email'] ?? ''));
$password = $_POST['password'] ?? '';

// ── Validasi dasar ────────────────────────────────────────────
if (!filter_var($email, FILTER_VALIDATE_EMAIL) || empty($password)) {
    echo json_encode(['success' => false, 'message' => 'Email dan password wajib diisi dengan benar.']);
    exit;
}

// ── Cari user di database ─────────────────────────────────────
$db   = getDB();
$stmt = $db->prepare('SELECT id, full_name, email, password FROM users WHERE email = ? LIMIT 1');
$stmt->execute([$email]);
$user = $stmt->fetch();

// ── Verifikasi password dengan password_verify() ──────────────
// password_verify() secara otomatis menangani bcrypt — aman dari timing attack
if (!$user || !password_verify($password, $user['password'])) {
    // Pesan error sengaja dibuat umum agar tidak memberi petunjuk ke attacker
    echo json_encode(['success' => false, 'message' => 'Email atau password salah.']);
    exit;
}

// ── Buat session ──────────────────────────────────────────────
startSecureSession();
session_regenerate_id(true); // cegah session fixation attack

$_SESSION['user_id']    = (int) $user['id'];
$_SESSION['user_name']  = $user['full_name'];
$_SESSION['user_email'] = $user['email'];

echo json_encode([
    'success'  => true,
    'message'  => 'Login berhasil! Selamat datang, ' . htmlspecialchars($user['full_name']) . '.',
    'redirect' => 'dashboard.php'
]);
