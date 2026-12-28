<?php

/**
 * User
 *
 * Model untuk tabel `users`: pendaftaran, login, ganti kata sandi,
 * klaim promo, dan pelengkapan dokumen KTP/SIM.
 *
 * Mewarisi BaseModel (`extends`), sehingga koneksi database dan method
 * pembantu run()/fetchOne()/fetchAll() langsung tersedia tanpa ditulis ulang.
 */
class User extends BaseModel
{
    /** Panjang minimum kata sandi yang diterima sistem. */
    public const MIN_PASSWORD_LENGTH = 6;

    /** Kolom yang aman dikirim ke sisi klien (tanpa kolom password). */
    private const SAFE_COLUMNS =
        'id, nama, email, no_hp, no_ktp, no_sim, alamat, foto_ktp, foto_sim,
         role, member_id, promo_claimed, promo_used';

    /** Mencari pengguna berdasarkan email. @return array<string,mixed>|null */
    public function findByEmail(string $email): ?array
    {
        return $this->fetchOne("SELECT * FROM users WHERE email = ?", [$email]);
    }

    /** Mengambil data aman satu pengguna. @return array<string,mixed>|null */
    public function findById(int $id): ?array
    {
        return $this->fetchOne(
            "SELECT " . self::SAFE_COLUMNS . " FROM users WHERE id = ?",
            [$id]
        );
    }

    /** Mengecek apakah sebuah email sudah terpakai. */
    public function emailExists(string $email): bool
    {
        return $this->fetchOne("SELECT id FROM users WHERE email = ?", [$email]) !== null;
    }

    /**
     * Membuat ID anggota yang belum dipakai, misalnya ND-2026-4821.
     * Dicoba beberapa kali; bila tetap bentrok, dipakai bentuk acak heksadesimal
     * yang ruangnya jauh lebih luas.
     */
    private function generateMemberId(): string
    {
        for ($i = 0; $i < 10; $i++) {
            $candidate = 'ND-' . date('Y') . '-' . random_int(1000, 9999);
            $taken = $this->fetchOne("SELECT id FROM users WHERE member_id = ?", [$candidate]);
            if ($taken === null) {
                return $candidate;
            }
        }
        return 'ND-' . date('Y') . '-' . strtoupper(bin2hex(random_bytes(3)));
    }

    /**
     * Mendaftarkan pengguna baru. Kata sandi disimpan sebagai hash bcrypt,
     * tidak pernah dalam bentuk aslinya.
     *
     * @return array<string,mixed> Data pengguna yang baru dibuat
     */
    public function register(string $nama, string $email, string $noHp, string $password): array
    {
        $memberId = $this->generateMemberId();
        $hashed   = password_hash($password, PASSWORD_BCRYPT);

        $this->run(
            "INSERT INTO users (nama, email, no_hp, password, role, member_id)
             VALUES (?, ?, ?, ?, 'user', ?)",
            [$nama, $email, $noHp, $hashed, $memberId]
        );

        return [
            'id'             => (int) $this->pdo->lastInsertId(),
            'nama'           => $nama,
            'email'          => $email,
            'no_hp'          => $noHp,
            'role'           => 'user',
            'member_id'      => $memberId,
            'promo_claimed'  => 0,
            'promo_used'     => 0,
        ];
    }

    /**
     * Memeriksa email dan kata sandi.
     * Mengembalikan data pengguna tanpa kolom password bila cocok,
     * atau null bila tidak.
     *
     * @return array<string,mixed>|null
     */
    public function attemptLogin(string $email, string $password): ?array
    {
        $user = $this->findByEmail($email);
        if ($user === null || !password_verify($password, $user['password'])) {
            return null;
        }
        unset($user['password']);
        return $user;
    }

    /** Mencocokkan kata sandi lama milik seorang pengguna. */
    public function verifyPassword(int $userId, string $password): bool
    {
        $row = $this->fetchOne("SELECT password FROM users WHERE id = ?", [$userId]);
        return $row !== null && password_verify($password, $row['password']);
    }

    /**
     * Mengganti kata sandi lalu membacanya kembali untuk memastikan
     * benar-benar tersimpan di database.
     */
    public function updatePassword(int $userId, string $newPassword): bool
    {
        $this->run(
            "UPDATE users SET password = ? WHERE id = ?",
            [password_hash($newPassword, PASSWORD_BCRYPT), $userId]
        );
        return $this->verifyPassword($userId, $newPassword);
    }

    /** Menandai voucher promo sebagai sudah diklaim. */
    public function claimPromo(int $userId): void
    {
        $this->run("UPDATE users SET promo_claimed = 1 WHERE id = ?", [$userId]);
    }

    /** Menandai voucher promo sebagai sudah terpakai (sekali pakai). */
    public function markPromoUsed(int $userId, bool $used = true): void
    {
        $this->run("UPDATE users SET promo_used = ? WHERE id = ?", [$used ? 1 : 0, $userId]);
    }

    /** Mengecek status promo seorang pengguna. @return array<string,mixed>|null */
    public function promoStatus(int $userId): ?array
    {
        return $this->fetchOne(
            "SELECT promo_claimed, promo_used FROM users WHERE id = ?",
            [$userId]
        );
    }

    /** Menyimpan nomor KTP, nomor SIM, alamat, serta path kedua fotonya. */
    public function saveDocuments(
        int $userId,
        string $noKtp,
        string $noSim,
        string $alamat,
        string $fotoKtp,
        string $fotoSim
    ): void {
        $this->run(
            "UPDATE users SET no_ktp = ?, no_sim = ?, alamat = ?, foto_ktp = ?, foto_sim = ?
             WHERE id = ?",
            [$noKtp, $noSim, $alamat, $fotoKtp, $fotoSim, $userId]
        );
    }

    /** Mengambil path foto dokumen yang tersimpan. @return array<string,mixed>|null */
    public function documentPaths(int $userId): ?array
    {
        return $this->fetchOne("SELECT foto_ktp, foto_sim FROM users WHERE id = ?", [$userId]);
    }

    /**
     * Mengecek apakah berkas penyewa sudah lengkap.
     * Pemesanan mobil baru boleh dilakukan bila ini bernilai true.
     */
    public function hasCompleteDocuments(int $userId): bool
    {
        $row = $this->fetchOne(
            "SELECT no_ktp, no_sim, alamat, foto_ktp, foto_sim FROM users WHERE id = ?",
            [$userId]
        );
        if ($row === null) {
            return false;
        }
        foreach (['no_ktp', 'no_sim', 'alamat', 'foto_ktp', 'foto_sim'] as $field) {
            if (empty($row[$field])) {
                return false;
            }
        }
        return true;
    }
}
