<?php

/**
 * Auth
 *
 * Mengurus sesi login: menyimpan pengguna yang sedang masuk, memeriksa
 * apakah sebuah permintaan berhak dijalankan, dan menutup sesi saat keluar.
 *
 * Pemeriksaan hak akses dikumpulkan di satu kelas supaya tiap endpoint
 * cukup memanggil requireLogin() atau requireAdmin(), dan aturannya tidak
 * tersebar di banyak tempat.
 */
class Auth
{
    /** Nama peran untuk Administrator armada. */
    public const ROLE_ADMIN = 'admin';

    /** Nama peran untuk penyewa biasa. */
    public const ROLE_USER = 'user';

    /**
     * Menyimpan data pengguna ke sesi setelah login berhasil.
     * ID sesi diperbarui lebih dulu untuk mencegah session fixation —
     * ID yang dipegang penyerang sebelum login jadi tidak berlaku lagi.
     *
     * @param array<string,mixed> $user
     */
    public function login(array $user): void
    {
        session_regenerate_id(true);
        unset($user['password']);
        $_SESSION['user'] = $user;
    }

    /** Memperbarui data pengguna di sesi tanpa membuat ID baru. */
    public function refresh(array $user): void
    {
        unset($user['password']);
        $_SESSION['user'] = $user;
    }

    /** Menutup sesi sekaligus menghapus cookie-nya dari peramban. */
    public function logout(): void
    {
        $_SESSION = [];

        if (ini_get('session.use_cookies')) {
            $p = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000,
                $p['path'], $p['domain'], $p['secure'], $p['httponly']);
        }

        session_destroy();
    }

    /** Apakah ada pengguna yang sedang login. */
    public function check(): bool
    {
        return !empty($_SESSION['user']['id']);
    }

    /** Data pengguna yang sedang login, atau null. @return array<string,mixed>|null */
    public function user(): ?array
    {
        return $this->check() ? $_SESSION['user'] : null;
    }

    /** ID pengguna yang sedang login, atau 0 bila belum login. */
    public function id(): int
    {
        return (int) ($_SESSION['user']['id'] ?? 0);
    }

    /** Apakah pengguna yang login berperan sebagai Administrator. */
    public function isAdmin(): bool
    {
        return ($_SESSION['user']['role'] ?? '') === self::ROLE_ADMIN;
    }

    /**
     * Menghentikan permintaan bila belum login.
     * @return array<string,mixed> Data pengguna yang sedang login
     */
    public function requireLogin(): array
    {
        if (!$this->check()) {
            Response::error('Sesi login telah berakhir, silakan masuk kembali.');
        }
        return $_SESSION['user'];
    }

    /**
     * Menghentikan permintaan bila bukan Administrator.
     * @return array<string,mixed>
     */
    public function requireAdmin(): array
    {
        $user = $this->requireLogin();
        if (!$this->isAdmin()) {
            Response::error('Akses ditolak. Fitur ini khusus Administrator.');
        }
        return $user;
    }

    /** Token CSRF milik sesi berjalan, dipakai untuk memeriksa permintaan tulis. */
    public function csrfToken(): string
    {
        return (string) ($_SESSION['csrf'] ?? '');
    }
}
