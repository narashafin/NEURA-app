<?php
/**
 * NEURA - session.php
 * Helper fungsi manajemen session yang aman
 */

/**
 * Mulai session dengan konfigurasi keamanan
 */
function startSecureSession(): void {
    if (session_status() === PHP_SESSION_ACTIVE) {
        return; // session sudah berjalan
    }

    // Konfigurasi cookie session yang aman
    session_set_cookie_params([
        'lifetime' => 0,           // session berakhir saat browser ditutup
        'path'     => '/',
        'secure'   => false,       // ubah ke true jika sudah pakai HTTPS
        'httponly' => true,        // cegah akses cookie via JavaScript
        'samesite' => 'Lax',
    ]);

    session_name('NEURA_SESS');
    session_start();

    // Regenerate session ID setiap login untuk mencegah session fixation
}

/**
 * Cek apakah user sudah login
 */
function isLoggedIn(): bool {
    startSecureSession();
    return isset($_SESSION['user_id']) && is_int($_SESSION['user_id']);
}

/**
 * Redirect ke login jika belum login (proteksi halaman)
 */
function requireLogin(string $redirectTo = 'login.html'): void {
    if (!isLoggedIn()) {
        header('Location: ' . $redirectTo);
        exit;
    }
}

/**
 * Ambil data user dari session
 */
function getSessionUser(): array {
    return [
        'id'    => $_SESSION['user_id']    ?? 0,
        'name'  => $_SESSION['user_name']  ?? 'User',
        'email' => $_SESSION['user_email'] ?? '',
    ];
}

/**
 * Hapus session (logout)
 */
function destroySession(): void {
    startSecureSession();
    $_SESSION = [];
    session_destroy();

    // Hapus cookie session
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(), '', time() - 42000,
            $params['path'], $params['domain'],
            $params['secure'], $params['httponly']
        );
    }
}
