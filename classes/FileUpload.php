<?php

/**
 * FileUpload
 *
 * Menangani unggahan gambar: foto mobil, foto KTP/SIM, dan bukti pembayaran.
 * Sebelumnya logika ini tersebar dan berulang di beberapa tempat dalam
 * backend.php; di sini dikumpulkan jadi satu dengan pemeriksaan yang lebih ketat.
 *
 * Pemeriksaan yang dilakukan:
 * 1. Ekstensi harus termasuk daftar yang diizinkan.
 * 2. Isi file benar-benar gambar, diperiksa lewat getimagesize() — bukan
 *    sekadar percaya pada nama file yang dikirim pengguna.
 * 3. Ukuran tidak melebihi batas.
 * Nama file dibuat acak agar tidak bisa ditebak dari luar.
 */
class FileUpload
{
    /** Ekstensi gambar yang diterima. */
    private const ALLOWED_EXTENSIONS = ['jpg', 'jpeg', 'png', 'webp'];

    /** Tipe MIME yang dianggap sah. */
    private const ALLOWED_MIMES = ['image/jpeg', 'image/png', 'image/webp'];

    /** Batas ukuran berkas: 5 MB. */
    private const MAX_BYTES = 5 * 1024 * 1024;

    /** @var string Folder tujuan, relatif terhadap folder api/ */
    private string $directory;

    /** @var string Awalan nama file, misalnya "ktp" atau "car" */
    private string $prefix;

    public function __construct(string $directory, string $prefix)
    {
        $this->directory = rtrim($directory, '/') . '/';
        $this->prefix    = $prefix;
    }

    /**
     * Memeriksa dan menyimpan satu berkas unggahan.
     *
     * @param array<string,mixed>|null $file Satu elemen dari $_FILES
     * @return array{ok:bool,path:string,error:string}
     */
    public function store(?array $file): array
    {
        if (!is_array($file) || ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            return $this->fail('Tidak ada berkas yang diunggah.');
        }

        $extension = strtolower(pathinfo((string) $file['name'], PATHINFO_EXTENSION));
        if (!in_array($extension, self::ALLOWED_EXTENSIONS, true)) {
            return $this->fail('Format berkas harus JPG, PNG, atau WEBP.');
        }

        if ((int) $file['size'] > self::MAX_BYTES) {
            return $this->fail('Ukuran berkas maksimal 5 MB.');
        }

        // Memastikan isinya memang gambar, bukan berkas lain yang sekadar
        // diberi nama berakhiran .jpg.
        $info = @getimagesize((string) $file['tmp_name']);
        if ($info === false || !in_array($info['mime'] ?? '', self::ALLOWED_MIMES, true)) {
            return $this->fail('Berkas yang diunggah bukan gambar yang valid.');
        }

        if (!is_dir($this->directory) && !@mkdir($this->directory, 0750, true)) {
            return $this->fail('Folder penyimpanan tidak dapat dibuat.');
        }

        // Nama acak: tanpa pola yang bisa ditebak dari luar.
        $filename = $this->prefix . '_' . bin2hex(random_bytes(12)) . '.' . $extension;

        if (!move_uploaded_file((string) $file['tmp_name'], $this->directory . $filename)) {
            return $this->fail('Gagal menyimpan berkas ke server.');
        }

        return [
            'ok'    => true,
            'path'  => $this->publicPath() . $filename,
            'error' => '',
        ];
    }

    /** Menghapus berkas lama, hanya bila path-nya memang milik folder ini. */
    public function removeOld(?string $storedPath): void
    {
        if (empty($storedPath)) {
            return;
        }
        $public = $this->publicPath();
        if (strpos($storedPath, $public) !== 0) {
            return;
        }
        $target = '../' . $storedPath;
        if (is_file($target)) {
            @unlink($target);
        }
    }

    /** Path seperti yang disimpan di database, relatif terhadap akar situs. */
    private function publicPath(): string
    {
        return ltrim(str_replace('../', '', $this->directory), '/');
    }

    /** @return array{ok:bool,path:string,error:string} */
    private function fail(string $message): array
    {
        return ['ok' => false, 'path' => '', 'error' => $message];
    }
}
