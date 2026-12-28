<?php

/**
 * Rental
 *
 * Model untuk tabel `rentals` — inti alur bisnis aplikasi:
 * pemesanan, unggah bukti bayar, verifikasi Admin, pembatalan,
 * konfirmasi pengembalian, dan perhitungan denda keterlambatan.
 *
 * Mewarisi BaseModel, jadi koneksi database dan pembantu query sudah ada.
 */
class Rental extends BaseModel
{
    /** Menunggu penyewa mengunggah bukti pembayaran (QRIS / Transfer). */
    public const STATUS_AWAITING_PAYMENT = 'awaiting_payment';

    /** Bukti sudah masuk, menunggu Admin memverifikasi. */
    public const STATUS_WAITING_APPROVAL = 'waiting_approval';

    /** Bukti ditolak Admin, penyewa perlu mengunggah ulang. */
    public const STATUS_REJECTED = 'rejected_payment';

    /** Unit sudah keluar dan sedang dipakai penyewa. */
    public const STATUS_ACTIVE = 'active';

    /** Penyewa menyatakan unit sudah dikembalikan, menunggu dicek Admin. */
    public const STATUS_RETURN_REQUESTED = 'return_requested';

    /** Sewa selesai, unit sudah masuk garasi. */
    public const STATUS_COMPLETED = 'completed';

    /** Pesanan dibatalkan sebelum unit keluar. */
    public const STATUS_CANCELLED = 'cancelled';

    /** Metode pembayaran yang diterima. */
    public const PAYMENT_METHODS = ['Cash', 'QRIS', 'Transfer'];

    /** Besaran potongan voucher pengguna baru. */
    private const PROMO_RATE = 0.85;

    /** Membuat nomor transaksi yang belum terpakai, misalnya TRX-261229-A3F91B7C. */
    private function generateId(): string
    {
        for ($i = 0; $i < 10; $i++) {
            $candidate = 'TRX-' . date('ymd') . '-' . strtoupper(bin2hex(random_bytes(4)));
            if ($this->find($candidate) === null) {
                return $candidate;
            }
        }
        return 'TRX-' . date('ymd') . '-' . strtoupper(bin2hex(random_bytes(8)));
    }

    /** Mencari satu transaksi. @return array<string,mixed>|null */
    public function find(string $id): ?array
    {
        return $this->fetchOne("SELECT * FROM rentals WHERE id = ?", [$id]);
    }

    /** Mencari transaksi milik seorang penyewa. @return array<string,mixed>|null */
    public function findForUser(string $id, int $userId): ?array
    {
        return $this->fetchOne(
            "SELECT * FROM rentals WHERE id = ? AND user_id = ?",
            [$id, $userId]
        );
    }

    /** Mengunci baris transaksi di dalam transaksi database. @return array<string,mixed>|null */
    public function findForUpdate(string $id, ?int $userId = null): ?array
    {
        if ($userId === null) {
            return $this->fetchOne("SELECT * FROM rentals WHERE id = ? FOR UPDATE", [$id]);
        }
        return $this->fetchOne(
            "SELECT * FROM rentals WHERE id = ? AND user_id = ? FOR UPDATE",
            [$id, $userId]
        );
    }

    /** Mencari transaksi beserta nama mobilnya. @return array<string,mixed>|null */
    public function findWithCar(string $id): ?array
    {
        return $this->fetchOne(
            "SELECT r.*, c.nama_mobil FROM rentals r
             JOIN cars c ON r.car_id = c.id WHERE r.id = ?",
            [$id]
        );
    }

    /** Riwayat sewa milik satu penyewa. @return array<int,array<string,mixed>> */
    public function forUser(int $userId): array
    {
        return $this->fetchAll(
            "SELECT r.*, c.nama_mobil, c.kategori, c.transmisi, c.kapasitas, c.harga_per_hari
             FROM rentals r
             JOIN cars c ON r.car_id = c.id
             WHERE r.user_id = ?
             ORDER BY COALESCE(r.waktu_keluar, r.waktu_perjanjian) DESC, r.id DESC",
            [$userId]
        );
    }

    /** Seluruh transaksi lengkap dengan data penyewa, untuk panel Admin. */
    public function allWithDetails(): array
    {
        return $this->fetchAll(
            "SELECT r.*, u.nama AS user_name, u.member_id, u.no_hp, u.no_ktp, u.no_sim,
                    u.alamat, u.foto_ktp, u.foto_sim,
                    c.nama_mobil, c.kategori, c.transmisi, c.kapasitas, c.harga_per_hari
             FROM rentals r
             JOIN users u ON r.user_id = u.id
             JOIN cars c ON r.car_id = c.id
             ORDER BY COALESCE(r.waktu_keluar, r.waktu_perjanjian) DESC, r.id DESC"
        );
    }

    /** Menghitung biaya sewa, dengan potongan promo bila dipakai. */
    public function calculateTotal(int $pricePerDay, int $days, bool $usePromo): int
    {
        $subtotal = $pricePerDay * $days;
        return $usePromo ? (int) round($subtotal * self::PROMO_RATE) : $subtotal;
    }

    /**
     * Menyimpan pesanan baru.
     *
     * @return array<string,mixed> Nomor transaksi dan status awalnya
     */
    public function create(
        int $userId,
        string $carId,
        int $days,
        int $total,
        string $paymentMethod,
        bool $promoApplied
    ): array {
        $id = $this->generateId();
        $requiresProof = $paymentMethod !== 'Cash';
        $status = $requiresProof ? self::STATUS_AWAITING_PAYMENT : self::STATUS_WAITING_APPROVAL;

        $this->run(
            "INSERT INTO rentals (id, user_id, car_id, durasi_hari, total_harga, metode_bayar,
                                  promo_applied, perjanjian_disetujui, waktu_perjanjian, status)
             VALUES (?, ?, ?, ?, ?, ?, ?, 1, NOW(), ?)",
            [$id, $userId, $carId, $days, $total, $paymentMethod, $promoApplied ? 1 : 0, $status]
        );

        return [
            'id'              => $id,
            'status'          => $status,
            'requires_proof'  => $requiresProof,
        ];
    }

    /** Menyimpan path bukti pembayaran dan mengantrekan pesanan untuk diverifikasi. */
    public function attachPaymentProof(string $id, string $path): void
    {
        $this->run(
            "UPDATE rentals SET bukti_pembayaran = ?, status = ?, alasan_penolakan = NULL
             WHERE id = ?",
            [$path, self::STATUS_WAITING_APPROVAL, $id]
        );
    }

    /** Admin menyetujui pesanan: unit resmi keluar dan batas kembali dihitung. */
    public function approve(string $id): void
    {
        $this->run(
            "UPDATE rentals
             SET status = ?, alasan_penolakan = NULL, waktu_persetujuan = NOW(),
                 waktu_keluar = NOW(),
                 batas_kembali = DATE_ADD(NOW(), INTERVAL durasi_hari DAY)
             WHERE id = ?",
            [self::STATUS_ACTIVE, $id]
        );
    }

    /** Admin menolak bukti pembayaran, disertai alasan agar penyewa bisa memperbaiki. */
    public function reject(string $id, string $reason): void
    {
        $this->run(
            "UPDATE rentals SET status = ?, alasan_penolakan = ? WHERE id = ?",
            [self::STATUS_REJECTED, $reason, $id]
        );
    }

    /** Membatalkan pesanan yang belum berjalan. */
    public function cancel(string $id): void
    {
        $this->run("UPDATE rentals SET status = ? WHERE id = ?", [self::STATUS_CANCELLED, $id]);
    }

    /** Penyewa menyatakan unit sudah dikembalikan. */
    public function requestReturn(string $id): void
    {
        $this->run(
            "UPDATE rentals SET status = ?, waktu_user_kembali = NOW() WHERE id = ?",
            [self::STATUS_RETURN_REQUESTED, $id]
        );
    }

    /**
     * Menghitung denda keterlambatan.
     * Denda dihitung per hari keterlambatan, sebesar persentase tertentu
     * dari total biaya sewa.
     *
     * @param array<string,mixed> $rental
     * @return array<string,mixed> Jumlah hari telat, persen, dan nominal denda
     */
    public function calculateLateFee(array $rental, float $percent, string $now): array
    {
        $actualReturn = $rental['waktu_user_kembali'] ?: $now;
        $deadline     = $rental['batas_kembali'] ?? null;

        if (empty($deadline) || strtotime($actualReturn) <= strtotime($deadline)) {
            return ['late_days' => 0, 'percent' => 0.0, 'amount' => 0];
        }

        $diffSeconds = strtotime($actualReturn) - strtotime($deadline);
        $lateDays    = max(1, (int) ceil($diffSeconds / 86400));
        $amount      = (int) round(((int) $rental['total_harga']) * ($percent / 100.0) * $lateDays);

        return ['late_days' => $lateDays, 'percent' => $percent, 'amount' => $amount];
    }

    /** Menutup transaksi: unit tercatat masuk garasi beserta denda bila ada. */
    public function complete(string $id, int $lateDays, float $percent, int $amount): void
    {
        $this->run(
            "UPDATE rentals
             SET status = ?, waktu_masuk = NOW(), terlambat_hari = ?,
                 denda_persen = ?, denda_nominal = ?
             WHERE id = ?",
            [self::STATUS_COMPLETED, $lateDays, $percent, $amount, $id]
        );
    }

    /** Waktu sekarang menurut server database, agar perhitungan konsisten. */
    public function databaseNow(): string
    {
        return (string) $this->pdo->query("SELECT NOW()")->fetchColumn();
    }
}
