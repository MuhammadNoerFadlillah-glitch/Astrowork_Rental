<?php

/**
 * PasswordReset
 *
 * Model untuk tabel `password_reset_otps` — alur lupa kata sandi lewat
 * kode OTP enam digit yang dikirim ke email terdaftar.
 *
 * Kode OTP tidak pernah disimpan apa adanya; yang masuk database hanya
 * hash-nya, sama seperti perlakuan terhadap kata sandi.
 */
class PasswordReset extends BaseModel
{
    /** Masa berlaku kode OTP, dalam menit. */
    public const EXPIRY_MINUTES = 10;

    /** Batas salah memasukkan kode sebelum OTP dimatikan. */
    public const MAX_ATTEMPTS = 5;

    /** Jeda minimum sebelum boleh meminta OTP baru, dalam detik. */
    public const RESEND_COOLDOWN = 60;

    /** Mengecek apakah pengguna baru saja meminta OTP. */
    public function isOnCooldown(int $userId): bool
    {
        $row = $this->fetchOne(
            "SELECT created_at FROM password_reset_otps
             WHERE user_id = ? AND is_used = 0
               AND created_at > DATE_SUB(NOW(), INTERVAL ? SECOND)
             ORDER BY id DESC LIMIT 1",
            [$userId, self::RESEND_COOLDOWN]
        );
        return $row !== null;
    }

    /** Membuat kode OTP enam digit secara acak aman. */
    public function generateCode(): string
    {
        return str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
    }

    /**
     * Menyimpan OTP baru dan menonaktifkan OTP lama milik pengguna yang sama.
     *
     * @return int ID baris OTP yang baru dibuat
     */
    public function issue(int $userId, string $email, string $code): int
    {
        $this->run(
            "UPDATE password_reset_otps SET is_used = 1 WHERE user_id = ? AND is_used = 0",
            [$userId]
        );
        $this->run(
            "INSERT INTO password_reset_otps (user_id, email, otp_hash, attempts, is_used, expires_at)
             VALUES (?, ?, ?, 0, 0, DATE_ADD(NOW(), INTERVAL ? MINUTE))",
            [$userId, $email, password_hash($code, PASSWORD_BCRYPT), self::EXPIRY_MINUTES]
        );
        return (int) $this->pdo->lastInsertId();
    }

    /** Menghapus satu baris OTP, dipakai bila pengiriman email gagal. */
    public function discard(int $otpId): void
    {
        $this->run("DELETE FROM password_reset_otps WHERE id = ?", [$otpId]);
    }

    /** Mengambil OTP aktif terakhir untuk sebuah email. @return array<string,mixed>|null */
    public function latestActive(string $email): ?array
    {
        return $this->fetchOne(
            "SELECT * FROM password_reset_otps
             WHERE email = ? AND is_used = 0 ORDER BY id DESC LIMIT 1",
            [$email]
        );
    }

    /** Menandai OTP sudah dipakai atau dibatalkan. */
    public function markUsed(int $otpId): void
    {
        $this->run("UPDATE password_reset_otps SET is_used = 1 WHERE id = ?", [$otpId]);
    }

    /** Menonaktifkan seluruh OTP milik seorang pengguna. */
    public function markAllUsed(int $userId): void
    {
        $this->run("UPDATE password_reset_otps SET is_used = 1 WHERE user_id = ?", [$userId]);
    }

    /**
     * Menaikkan hitungan percobaan salah.
     * Begitu menyentuh batas, OTP langsung dinonaktifkan.
     *
     * @return int Sisa percobaan yang masih tersedia
     */
    public function registerFailedAttempt(array $otpRow): int
    {
        $attempts = (int) $otpRow['attempts'] + 1;
        $exhausted = $attempts >= self::MAX_ATTEMPTS;

        $this->run(
            "UPDATE password_reset_otps SET attempts = ?, is_used = ? WHERE id = ?",
            [$attempts, $exhausted ? 1 : 0, (int) $otpRow['id']]
        );

        return max(0, self::MAX_ATTEMPTS - $attempts);
    }

    /** Mengecek apakah sebuah baris OTP sudah lewat masa berlakunya. */
    public function isExpired(array $otpRow): bool
    {
        return strtotime($otpRow['expires_at']) < time();
    }

    /** Mengecek apakah jatah percobaan sudah habis. */
    public function isLocked(array $otpRow): bool
    {
        return (int) $otpRow['attempts'] >= self::MAX_ATTEMPTS;
    }

    /** Mencocokkan kode yang diketik pengguna dengan hash yang tersimpan. */
    public function matches(array $otpRow, string $code): bool
    {
        return password_verify($code, $otpRow['otp_hash']);
    }
}
