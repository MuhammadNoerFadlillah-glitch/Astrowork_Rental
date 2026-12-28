<?php

/**
 * BaseModel
 *
 * Kelas induk abstrak untuk seluruh model (User, Car, Rental, Setting,
 * PasswordReset). Semua model butuh koneksi database yang sama, jadi
 * tugas itu dikumpulkan di satu tempat ketimbang diulang di tiap kelas.
 *
 * Konsep PBO yang dipakai di sini:
 * - Abstraksi  : kelas ditandai `abstract`, jadi tidak bisa di-"new" langsung.
 *                Dia hanya berguna sebagai induk yang diturunkan.
 * - Pewarisan  : kelas anak menulis `extends BaseModel` dan langsung memiliki
 *                $this->pdo tanpa perlu menyiapkan koneksi sendiri.
 * - Enkapsulasi: $pdo bersifat protected — bisa dipakai kelas anak,
 *                tapi tidak bisa disentuh dari luar.
 */
abstract class BaseModel
{
    /** @var PDO Koneksi yang diwariskan ke semua model turunan */
    protected PDO $pdo;

    /**
     * Konstruktor induk. Dijalankan otomatis saat kelas anak dibuat,
     * sehingga setiap model langsung punya koneksi siap pakai.
     */
    public function __construct()
    {
        $this->pdo = Database::getInstance()->getConnection();
    }

    /**
     * Pembantu: menjalankan query dengan prepared statement.
     * Dipakai kelas-kelas turunan supaya pola penulisannya seragam
     * dan seluruh masukan pengguna selalu lewat parameter terikat,
     * bukan disambung ke dalam string SQL.
     *
     * @param array<int,mixed> $params
     */
    protected function run(string $sql, array $params = []): PDOStatement
    {
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt;
    }

    /**
     * Mengambil satu baris, atau null bila tidak ada.
     *
     * @param array<int,mixed> $params
     * @return array<string,mixed>|null
     */
    protected function fetchOne(string $sql, array $params = []): ?array
    {
        $row = $this->run($sql, $params)->fetch();
        return $row === false ? null : $row;
    }

    /**
     * Mengambil banyak baris sekaligus.
     *
     * @param array<int,mixed> $params
     * @return array<int,array<string,mixed>>
     */
    protected function fetchAll(string $sql, array $params = []): array
    {
        return $this->run($sql, $params)->fetchAll();
    }

    /** Membuka transaksi database. */
    public function beginTransaction(): void
    {
        $this->pdo->beginTransaction();
    }

    /** Menyimpan perubahan transaksi. */
    public function commit(): void
    {
        $this->pdo->commit();
    }

    /** Membatalkan transaksi bila terjadi kegagalan di tengah jalan. */
    public function rollBack(): void
    {
        if ($this->pdo->inTransaction()) {
            $this->pdo->rollBack();
        }
    }
}
