<?php

/**
 * Database
 *
 * Membungkus koneksi PDO ke MySQL dengan pola Singleton: berapa kali pun
 * kelas ini dipanggil dalam satu request, koneksi yang dibuat hanya satu.
 *
 * Konsep PBO yang dipakai di sini:
 * - Enkapsulasi  : property $pdo dan $instance bersifat private, hanya bisa
 *                  disentuh lewat method publik getConnection().
 * - Singleton    : konstruktor dibuat private sehingga kelas ini tidak bisa
 *                  di-"new" dari luar. Satu-satunya jalan adalah getInstance().
 * - Static        : $instance disimpan sebagai property static agar bertahan
 *                  selama request berlangsung.
 */
class Database
{
    /** @var Database|null Menyimpan satu-satunya objek Database */
    private static ?Database $instance = null;

    /** @var PDO Koneksi aktif ke MySQL */
    private PDO $pdo;

    /**
     * Konstruktor sengaja private agar objek hanya bisa dibuat lewat
     * getInstance(). Inilah inti dari pola Singleton.
     */
    private function __construct()
    {
        $host     = self::env(['DB_HOST', 'MYSQL_HOST'], '127.0.0.1');
        $port     = self::env(['DB_PORT', 'MYSQL_PORT'], '3306');
        $dbname   = self::env(['DB_NAME', 'DB_DATABASE', 'MYSQL_DATABASE']);
        $username = self::env(['DB_USER', 'DB_USERNAME', 'MYSQL_USER']);
        $password = self::env(['DB_PASS', 'DB_PASSWORD', 'MYSQL_PASSWORD']);

        if ($dbname === '' || $username === '') {
            error_log('Konfigurasi database belum terpasang (environment variable kosong).');
            http_response_code(500);
            exit(json_encode([
                'status'  => 'error',
                'message' => 'Konfigurasi server belum lengkap.'
            ]));
        }

        try {
            $this->pdo = new PDO(
                "mysql:host={$host};port={$port};dbname={$dbname};charset=utf8mb4",
                $username,
                $password,
                [
                    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES   => false,
                ]
            );
            $this->pdo->exec("SET time_zone = '+07:00'");
        } catch (PDOException $e) {
            // Pesan asli hanya masuk log server, tidak pernah tampil ke pengunjung.
            error_log('DB connect failed: ' . $e->getMessage());
            http_response_code(500);
            exit(json_encode([
                'status'  => 'error',
                'message' => 'Layanan sedang bermasalah. Coba beberapa saat lagi.'
            ]));
        }
    }

    /**
     * Mengambil nilai environment variable dari beberapa kemungkinan nama.
     * Berguna karena panel hosting memakai gaya penamaan Laravel
     * (DB_DATABASE, DB_USERNAME) sedangkan konfigurasi manual memakai
     * DB_NAME dan DB_USER.
     *
     * @param array<int,string> $keys Daftar nama yang akan dicoba berurutan
     */
    private static function env(array $keys, string $default = ''): string
    {
        foreach ($keys as $key) {
            $value = getenv($key);
            if ($value !== false && $value !== '') {
                return $value;
            }
            if (!empty($_SERVER[$key])) {
                return (string) $_SERVER[$key];
            }
            if (!empty($_ENV[$key])) {
                return (string) $_ENV[$key];
            }
        }
        return $default;
    }

    /**
     * Titik akses satu-satunya ke objek Database.
     * Objek dibuat sekali, lalu dipakai ulang.
     */
    public static function getInstance(): Database
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /** Menyerahkan koneksi PDO yang sudah siap pakai. */
    public function getConnection(): PDO
    {
        return $this->pdo;
    }

    /** Mencegah objek digandakan dengan clone, agar tetap tunggal. */
    private function __clone() {}
}
