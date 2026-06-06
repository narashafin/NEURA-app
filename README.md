# 🧠 NEURA — Activity Tracker & Monitoring

Project web **NEURA** adalah aplikasi tracker/monitoring aktivitas pengguna dengan sistem autentikasi, dashboard interaktif, dan CRUD lengkap. Dibangun menggunakan **PHP Native + MySQL + Tailwind CSS + Vanilla JavaScript**.

---

## 📁 Struktur Folder Final

```
PERCOBAAN_2/
│
├── index.php              ← Landing page (require PHP untuk footer tahun)
├── login.html             ← Halaman login
├── register.html          ← Halaman registrasi
├── dashboard.php          ← Dashboard utama (DIPROTEKSI — wajib login)
│
├── assets/
│   ├── css/
│   │   └── neura.css      ← Design system NEURA
│   └── js/
│       ├── auth.js        ← Validasi & AJAX form login/register
│       ├── dashboard.js   ← CRUD tracker, filter, modal edit
│       └── main.js        ← Animasi & utilitas landing page
│
├── php/
│   ├── koneksi.php        ← Koneksi PDO ke MySQL
│   ├── session.php        ← Helper manajemen session
│   ├── login.php          ← Endpoint POST login
│   ├── register.php       ← Endpoint POST registrasi
│   ├── logout.php         ← Logout + destroy session
│   ├── tracker_add.php    ← Endpoint POST tambah aktivitas
│   ├── tracker_edit.php   ← Endpoint POST edit aktivitas
│   ├── tracker_delete.php ← Endpoint POST hapus aktivitas
│   └── tracker_get.php    ← Endpoint GET ambil semua aktivitas + stats
│
└── database/
    └── neura_db.sql       ← Struktur tabel + data demo
```

---

## 🚀 Langkah Menjalankan di Laragon

### 1. Copy Project ke htdocs

Salin seluruh folder `PERCOBAAN_2` ke dalam folder htdocs Laragon:

```
C:\laragon\www\PERCOBAAN_2\
```

### 2. Buat Database

1. Buka **Laragon** → klik **Database** (atau buka phpMyAdmin di http://localhost/phpmyadmin)
2. Klik **New** → beri nama **`neura_db`** → klik **Create**
3. Pilih database `neura_db` → tab **SQL**
4. Paste isi file `database/neura_db.sql` → klik **Go**

Atau via terminal (MySQL):
```bash
mysql -u root -p < database/neura_db.sql
```

### 3. Konfigurasi Koneksi

Buka file `php/koneksi.php` dan sesuaikan:

```php
define('DB_HOST', 'localhost');
define('DB_NAME', 'neura_db');
define('DB_USER', 'root');   // ← sesuaikan
define('DB_PASS', '');       // ← sesuaikan (Laragon default kosong)
```

### 4. Jalankan Aplikasi

Pastikan Laragon sudah **Start All** (Apache + MySQL aktif), lalu buka:

```
http://localhost/PERCOBAAN_2/
```

### 5. Login Demo

| Email          | Password   |
|----------------|------------|
| demo@neura.id  | Demo@1234  |

---

## 🔐 Fitur Keamanan

| Fitur | Implementasi |
|-------|-------------|
| Hash password | `password_hash($pass, PASSWORD_BCRYPT, ['cost'=>12])` |
| Verifikasi password | `password_verify($input, $hash)` |
| SQL Injection | PDO Prepared Statements di semua query |
| XSS Prevention | `htmlspecialchars()` + `strip_tags()` pada input |
| Session Security | `session_regenerate_id(true)` saat login, HttpOnly cookie |
| Proteksi halaman | `requireLogin()` di `dashboard.php` sebelum render HTML |
| Kepemilikan data | Setiap edit/hapus cek `user_id` sebelum eksekusi |

---

## 🗄️ Struktur Database

### Tabel `users`

| Kolom      | Tipe         | Keterangan             |
|------------|--------------|------------------------|
| id         | INT AI PK    | Primary key            |
| full_name  | VARCHAR(100) | Nama lengkap           |
| email      | VARCHAR(150) | Email (UNIQUE)         |
| password   | VARCHAR(255) | Bcrypt hash            |
| created_at | DATETIME     | Waktu daftar           |
| updated_at | DATETIME     | Auto update            |

### Tabel `tracker`

| Kolom         | Tipe         | Keterangan                     |
|---------------|--------------|--------------------------------|
| id            | INT AI PK    | Primary key                    |
| user_id       | INT FK       | → users.id (ON DELETE CASCADE) |
| activity      | VARCHAR(200) | Nama aktivitas                 |
| category      | ENUM         | Work/Study/Exercise/Health/... |
| duration_min  | INT          | Durasi dalam menit             |
| notes         | TEXT NULL    | Catatan opsional               |
| mood          | ENUM         | Happy/Neutral/Tired/...        |
| activity_date | DATE         | Tanggal aktivitas              |
| created_at    | DATETIME     | Waktu input                    |
| updated_at    | DATETIME     | Auto update                    |

---

## 📡 API Endpoints

| Endpoint               | Method | Deskripsi                         |
|------------------------|--------|-----------------------------------|
| `php/login.php`        | POST   | Login user                        |
| `php/register.php`     | POST   | Daftar user baru                  |
| `php/logout.php`       | GET    | Logout + redirect                 |
| `php/tracker_get.php`  | GET    | Ambil semua aktivitas + statistik |
| `php/tracker_add.php`  | POST   | Tambah aktivitas baru             |
| `php/tracker_edit.php` | POST   | Update aktivitas by id            |
| `php/tracker_delete.php` | POST | Hapus aktivitas by id            |

Semua endpoint JSON mengembalikan:
```json
{ "success": true/false, "message": "...", "data": {...} }
```

---

## 💡 Tips untuk Mahasiswa

1. **Mulai dari `koneksi.php`** — pastikan koneksi database berhasil dulu
2. **Gunakan DevTools (F12)** → tab **Network** untuk lihat request/response AJAX
3. **Baca komentar di setiap file** — semua langkah dijelaskan baris per baris
4. **PHP Session** tersimpan di server, bukan di browser — jangan campur dengan `localStorage`
5. **PDO Prepared Statements** mencegah SQL Injection — selalu gunakan `?` bukan string concatenation
