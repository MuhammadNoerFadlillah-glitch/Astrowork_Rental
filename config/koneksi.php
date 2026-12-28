<?php

/**
 * Bootstrap aplikasi AstroRent.
 *
 * Berkas ini dimuat paling awal oleh setiap permintaan ke API. Tugasnya:
 * 1. Menyiapkan zona waktu dan sesi dengan cookie yang aman.
 * 2. Menyiapkan token CSRF untuk sesi berjalan.
 * 3. Mendaftarkan autoloader agar kelas di folder classes/ dimuat otomatis.
 *
 * Kredensial database tidak ditulis di sini. Kelas Database membacanya
 * dari environment variable yang diatur di panel hosting, sehingga tidak
 * ada kata sandi yang ikut tersimpan di repository.
 */

date_default_timezone_set('Asia/Jakarta');

// Cookie sesi: tidak bisa dibaca JavaScript, hanya dikirim lewat HTTPS,
// dan tidak ikut terkirim saat permintaan datang dari situs lain.
session_set_cookie_params([
    'httponly' => true,
    'secure'   => true,
    'samesite' => 'Lax',
]);
session_start();

if (empty($_SESSION['csrf'])) {
    $_SESSION['csrf'] = bin2hex(random_bytes(32));
}

/**
 * Autoloader sederhana: saat sebuah kelas dipakai pertama kali, PHP
 * memanggil fungsi ini untuk mencarikan berkasnya di folder classes/.
 * Dengan begitu tidak perlu menulis require_once satu per satu.
 */
spl_autoload_register(static function (string $class): void {
    $file = __DIR__ . '/../classes/' . $class . '.php';
    if (is_file($file)) {
        require_once $file;
    }
});
