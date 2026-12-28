<?php

/**
 * Car
 *
 * Model untuk tabel `cars`: menampilkan katalog armada, menambah unit baru,
 * mengubah keterangan dan harga, serta menghapus unit.
 *
 * Mewarisi BaseModel, jadi koneksi dan method pembantu sudah tersedia.
 */
class Car extends BaseModel
{
    /** Harga sewa harian terendah yang diterima sistem. */
    public const MIN_PRICE = 50000;

    /** Status unit siap disewa. */
    public const STATUS_READY = 'ready';

    /** Status unit sedang dipakai penyewa. */
    public const STATUS_RENTED = 'rented';

    /** Mengambil seluruh armada. @return array<int,array<string,mixed>> */
    public function all(): array
    {
        return $this->fetchAll("SELECT * FROM cars ORDER BY id ASC");
    }

    /** Mencari satu unit berdasarkan ID. @return array<string,mixed>|null */
    public function find(string $id): ?array
    {
        return $this->fetchOne("SELECT * FROM cars WHERE id = ?", [$id]);
    }

    /**
     * Mengunci baris mobil di dalam transaksi (SELECT ... FOR UPDATE).
     * Mencegah dua penyewa memesan unit yang sama pada saat bersamaan.
     *
     * @return array<string,mixed>|null
     */
    public function findForUpdate(string $id): ?array
    {
        return $this->fetchOne("SELECT * FROM cars WHERE id = ? FOR UPDATE", [$id]);
    }

    /**
     * Membuat ID unit baru yang belum terpakai.
     * Memakai random_bytes, bukan rand(), agar ruang kemungkinannya luas
     * dan tidak mudah bentrok saat armada bertambah banyak.
     */
    private function generateId(): string
    {
        for ($i = 0; $i < 10; $i++) {
            $candidate = 'CAR-' . strtoupper(bin2hex(random_bytes(3)));
            if ($this->find($candidate) === null) {
                return $candidate;
            }
        }
        return 'CAR-' . strtoupper(bin2hex(random_bytes(5)));
    }

    /**
     * Menambah unit baru ke armada.
     *
     * @param array<string,mixed> $data
     * @return string ID unit yang terbentuk
     */
    public function add(array $data, string $gambarUrl): string
    {
        $id = $this->generateId();
        $this->run(
            "INSERT INTO cars (id, nama_mobil, kategori, transmisi, kapasitas, deskripsi,
                               harga_per_hari, status, gambar_url)
             VALUES (?, ?, ?, ?, ?, ?, ?, 'ready', ?)",
            [
                $id,
                $data['nama_mobil'],
                $data['kategori'],
                $data['transmisi'],
                $data['kapasitas'],
                $data['deskripsi'],
                max(self::MIN_PRICE, (int) $data['harga_per_hari']),
                $gambarUrl,
            ]
        );
        return $id;
    }

    /**
     * Memperbarui keterangan dan foto sebuah unit.
     *
     * @param array<string,mixed> $data
     */
    public function update(string $id, array $data, string $gambarUrl): void
    {
        $this->run(
            "UPDATE cars SET nama_mobil = ?, kategori = ?, transmisi = ?, kapasitas = ?,
                             deskripsi = ?, harga_per_hari = ?, gambar_url = ?
             WHERE id = ?",
            [
                $data['nama_mobil'],
                $data['kategori'],
                $data['transmisi'],
                $data['kapasitas'],
                $data['deskripsi'],
                max(self::MIN_PRICE, (int) $data['harga_per_hari']),
                $gambarUrl,
                $id,
            ]
        );
    }

    /** Mengubah harga sewa harian saja. */
    public function updatePrice(string $id, int $price): int
    {
        $price = max(self::MIN_PRICE, $price);
        $this->run("UPDATE cars SET harga_per_hari = ? WHERE id = ?", [$price, $id]);
        return $price;
    }

    /** Mengubah status unit: ready atau rented. */
    public function setStatus(string $id, string $status): void
    {
        $this->run("UPDATE cars SET status = ? WHERE id = ?", [$status, $id]);
    }

    /** Menghapus unit dari armada. */
    public function delete(string $id): void
    {
        $this->run("DELETE FROM cars WHERE id = ?", [$id]);
    }

    /**
     * Ringkasan armada untuk halaman depan: jumlah unit, yang siap,
     * yang sedang disewa, harga termurah, dan total sewa yang sudah selesai.
     *
     * @param array<int,array<string,mixed>> $cars
     * @return array<string,int>
     */
    public function fleetStats(array $cars): array
    {
        $ready = 0;
        $rented = 0;
        $minPrice = null;

        foreach ($cars as $car) {
            if (($car['status'] ?? '') === self::STATUS_READY) {
                $ready++;
            } else {
                $rented++;
            }
            $price = (int) ($car['harga_per_hari'] ?? 0);
            if ($minPrice === null || $price < $minPrice) {
                $minPrice = $price;
            }
        }

        $completed = (int) $this->pdo
            ->query("SELECT COUNT(*) FROM rentals WHERE status = 'completed'")
            ->fetchColumn();

        return [
            'total_cars'         => count($cars),
            'ready_cars'         => $ready,
            'rented_cars'        => $rented,
            'completed_rentals'  => $completed,
            'min_price'          => $minPrice ?? 0,
        ];
    }
}
