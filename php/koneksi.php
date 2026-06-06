<?php
/**
 * NEURA - koneksi.php
 * File koneksi ke database MySQL menggunakan PDO
 * PDO lebih aman dari mysqli karena mendukung prepared statements secara native
 */

// ── Konfigurasi Database ────────────────────────────────────────
define('DB_HOST', 'localhost');
define('DB_NAME', 'neura_db');
define('DB_USER', 'root');       // ganti sesuai user MySQL kamu
define('DB_PASS', '');           // ganti sesuai password MySQL kamu
define('DB_CHARSET', 'utf8mb4');

// ── Buat Koneksi PDO ────────────────────────────────────────────
function getDB(): PDO {
    static $pdo = null;

    if ($pdo !== null) {
        return $pdo; // reuse koneksi yang sudah ada (singleton)
    }

    $dsn = "mysql:host=" . DB_HOST
         . ";dbname=" . DB_NAME
         . ";charset=" . DB_CHARSET;

    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,   // lempar exception saat error
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,          // hasil fetch berupa array asosiatif
        PDO::ATTR_EMULATE_PREPARES   => false,                     // nonaktifkan emulasi prepared statement
    ];

    try {
        $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
    } catch (PDOException $e) {
        // Jangan tampilkan pesan error mentah ke user — berbahaya!
        http_response_code(500);
        die(json_encode([
            'success' => false,
            'message' => 'Koneksi database gagal. Hubungi administrator.'
        ]));
    }

    return $pdo;
}
