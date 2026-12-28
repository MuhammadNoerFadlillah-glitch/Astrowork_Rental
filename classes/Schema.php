<?php

/**
 * Schema
 *
 * Menyelaraskan struktur database dengan kebutuhan versi aplikasi terbaru:
 * menambah kolom yang belum ada dan membuat tabel pendukung bila belum dibuat.
 * Berguna agar aplikasi tetap jalan walau database di-import dari dump lama.
 *
 * Pemeriksaan ditandai dengan file penanda sehingga tidak dijalankan pada
 * setiap request. Versi sebelumnya menjalankan belasan query SHOW COLUMNS
 * di tiap permintaan, dan itu memberatkan karena database berada di server
 * terpisah.
 */
class Schema extends BaseModel
{
    /** Jeda antar pemeriksaan struktur, dalam detik. */
    private const CHECK_INTERVAL = 600;

    /** Menjalankan pemeriksaan bila jeda sejak pemeriksaan terakhir sudah lewat. */
    public function ensureUpToDate(): void
    {
        $marker = sys_get_temp_dir() . '/astrorent_schema_ok';

        if (is_file($marker) && (time() - (int) filemtime($marker)) < self::CHECK_INTERVAL) {
            return;
        }

        $this->upgrade();
        @touch($marker);
    }

    /** Memaksa pemeriksaan tanpa memperhatikan jeda. */
    public function upgrade(): void
    {
        $this->upgradeCars();
        $this->upgradeUsers();
        $this->upgradeRentals();
        $this->ensureSupportTables();
    }

    /** @return array<int,string> Daftar nama kolom sebuah tabel */
    private function columnsOf(string $table): array
    {
        return $this->pdo->query("SHOW COLUMNS FROM `{$table}`")->fetchAll(PDO::FETCH_COLUMN);
    }

    /** Menambah kolom hanya bila belum ada. */
    private function addColumnIfMissing(string $table, string $column, string $definition): void
    {
        if (!in_array($column, $this->columnsOf($table), true)) {
            $this->pdo->exec("ALTER TABLE `{$table}` ADD COLUMN {$definition}");
        }
    }

    private function upgradeCars(): void
    {
        $this->addColumnIfMissing('cars', 'deskripsi', 'deskripsi TEXT DEFAULT NULL AFTER kapasitas');
    }

    private function upgradeUsers(): void
    {
        $this->addColumnIfMissing('users', 'no_ktp', 'no_ktp VARCHAR(30) DEFAULT NULL AFTER no_hp');
        $this->addColumnIfMissing('users', 'no_sim', 'no_sim VARCHAR(30) DEFAULT NULL AFTER no_ktp');
        $this->addColumnIfMissing('users', 'alamat', 'alamat TEXT DEFAULT NULL AFTER no_sim');
        $this->addColumnIfMissing('users', 'foto_ktp', 'foto_ktp TEXT DEFAULT NULL AFTER alamat');
        $this->addColumnIfMissing('users', 'foto_sim', 'foto_sim TEXT DEFAULT NULL AFTER foto_ktp');
        $this->addColumnIfMissing('users', 'promo_used', 'promo_used TINYINT(1) DEFAULT 0 AFTER promo_claimed');
    }

    private function upgradeRentals(): void
    {
        $meta = $this->pdo->query("SHOW COLUMNS FROM rentals")->fetchAll(PDO::FETCH_ASSOC);
        $types = [];
        foreach ($meta as $row) {
            $types[$row['Field']] = $row['Type'];
        }

        if (isset($types['metode_bayar']) && strpos($types['metode_bayar'], 'Transfer') === false) {
            $this->pdo->exec("ALTER TABLE rentals MODIFY COLUMN metode_bayar ENUM('Cash','QRIS','Transfer') NOT NULL");
        }

        $columns = [
            'promo_applied'         => 'promo_applied TINYINT(1) DEFAULT 0 AFTER metode_bayar',
            'perjanjian_disetujui'  => 'perjanjian_disetujui TINYINT(1) DEFAULT 0 AFTER promo_applied',
            'waktu_perjanjian'      => 'waktu_perjanjian DATETIME DEFAULT NULL AFTER perjanjian_disetujui',
            'bukti_pembayaran'      => 'bukti_pembayaran TEXT DEFAULT NULL AFTER waktu_perjanjian',
            'alasan_penolakan'      => 'alasan_penolakan TEXT DEFAULT NULL AFTER bukti_pembayaran',
            'waktu_persetujuan'     => 'waktu_persetujuan DATETIME DEFAULT NULL AFTER alasan_penolakan',
            'batas_kembali'         => 'batas_kembali DATETIME DEFAULT NULL AFTER waktu_keluar',
            'waktu_user_kembali'    => 'waktu_user_kembali DATETIME DEFAULT NULL AFTER batas_kembali',
            'terlambat_hari'        => 'terlambat_hari INT(11) DEFAULT 0 AFTER waktu_masuk',
            'denda_persen'          => 'denda_persen DECIMAL(5,2) DEFAULT 0.00 AFTER terlambat_hari',
            'denda_nominal'         => 'denda_nominal INT(11) DEFAULT 0 AFTER denda_persen',
        ];

        foreach ($columns as $name => $definition) {
            $this->addColumnIfMissing('rentals', $name, $definition);
        }

        if (isset($types['status']) && strpos($types['status'], 'awaiting_payment') === false) {
            $this->pdo->exec(
                "ALTER TABLE rentals MODIFY COLUMN status
                 ENUM('awaiting_payment','waiting_approval','rejected_payment','active',
                      'return_requested','completed','cancelled') DEFAULT 'waiting_approval'"
            );
        }

        $this->pdo->exec(
            "UPDATE rentals SET batas_kembali = DATE_ADD(waktu_keluar, INTERVAL durasi_hari DAY)
             WHERE batas_kembali IS NULL AND waktu_keluar IS NOT NULL
               AND status IN ('active','return_requested','completed')"
        );
    }

    private function ensureSupportTables(): void
    {
        $this->pdo->exec(
            "CREATE TABLE IF NOT EXISTS settings (
                setting_key VARCHAR(50) PRIMARY KEY,
                setting_value VARCHAR(255) NOT NULL
             ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci"
        );
        $this->pdo->exec("INSERT IGNORE INTO settings (setting_key, setting_value) VALUES ('late_fee_percent', '10')");
        $this->pdo->exec("INSERT IGNORE INTO settings (setting_key, setting_value) VALUES ('smtp_from_name', 'AstroRent')");

        $this->pdo->exec(
            "CREATE TABLE IF NOT EXISTS password_reset_otps (
                id INT(11) AUTO_INCREMENT PRIMARY KEY,
                user_id INT(11) NOT NULL,
                email VARCHAR(100) NOT NULL,
                otp_hash VARCHAR(255) NOT NULL,
                attempts INT(11) DEFAULT 0,
                is_used TINYINT(1) DEFAULT 0,
                expires_at DATETIME NOT NULL,
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                KEY idx_otp_email (email, is_used),
                CONSTRAINT fk_password_reset_user FOREIGN KEY (user_id)
                    REFERENCES users(id) ON DELETE CASCADE
             ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci"
        );
    }
}
