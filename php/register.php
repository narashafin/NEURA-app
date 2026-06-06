<?php
/**
 * NEURA - register.php
 * Endpoint: POST /php/register.php
 * Fungsi : Mendaftarkan user baru ke database
 */

// Izinkan AJAX dari halaman yang sama (same-origin)
header('Content-Type: application/json');

// Hanya terima method POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method tidak diizinkan.']);
    exit;
}

require_once __DIR__ . '/koneksi.php';
require_once __DIR__ . '/session.php';

// Ambil dan bersihkan input
$full_name = trim(strip_tags($_POST['full_name'] ?? ''));
$email     = trim(strtolower($_POST['email'] ?? ''));
$password  = $_POST['password'] ?? '';
$confirm   = $_POST['confirm_password'] ?? '';

// ── Validasi ──────────────────────────────────────────────────
$errors = [];

if (empty($full_name) || strlen($full_name) < 2) {
    $errors[] = 'Nama lengkap minimal 2 karakter.';
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $errors[] = 'Format email tidak valid.';
}

if (strlen($password) < 8) {
    $errors[] = 'Password minimal 8 karakter.';
}

// Cek password mengandung huruf besar, huruf kecil, dan angka
if (!preg_match('/[A-Z]/', $password) || !preg_match('/[a-z]/', $password) || !preg_match('/[0-9]/', $password)) {
    $errors[] = 'Password harus mengandung huruf besar, huruf kecil, dan angka.';
}

if ($password !== $confirm) {
    $errors[] = 'Konfirmasi password tidak cocok.';
}

if (!empty($errors)) {
    echo json_encode(['success' => false, 'message' => implode(' ', $errors)]);
    exit;
}

// ── Cek Email Duplikat ────────────────────────────────────────
$db   = getDB();
$stmt = $db->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
$stmt->execute([$email]);

if ($stmt->fetch()) {
    echo json_encode(['success' => false, 'message' => 'Email sudah terdaftar. Silakan login.']);
    exit;
}

// ── Hash Password & Simpan ────────────────────────────────────
// password_hash() otomatis menggunakan bcrypt dengan cost factor 12
$hashed = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);

$insert = $db->prepare('INSERT INTO users (full_name, email, password) VALUES (?, ?, ?)');
$insert->execute([$full_name, $email, $hashed]);

$user_id = (int) $db->lastInsertId();

// ── Langsung Login Setelah Register ──────────────────────────
startSecureSession();
$_SESSION['user_id']    = $user_id;
$_SESSION['user_name']  = $full_name;
$_SESSION['user_email'] = $email;

echo json_encode([
    'success'  => true,
    'message'  => 'Registrasi berhasil! Selamat datang di NEURA.',
    'redirect' => 'dashboard.php'
]);
