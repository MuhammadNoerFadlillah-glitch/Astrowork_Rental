<?php

/**
 * Setting
 *
 * Mengelola tabel `settings` — pasangan kunci dan nilai untuk konfigurasi
 * yang bisa diubah Admin dari dalam aplikasi: persentase denda keterlambatan
 * dan konfigurasi pengirim email OTP.
 *
 * Mewarisi BaseModel, jadi koneksi database sudah tersedia lewat $this->pdo
 * dan method pembantu run()/fetchOne() ikut terbawa.
 */
class Setting extends BaseModel
{
    /** Nilai denda yang dipakai bila Admin belum pernah mengaturnya. */
    private const DEFAULT_LATE_FEE = 10.0;

    /** Membaca satu nilai pengaturan berdasarkan kuncinya. */
    public function get(string $key, string $default = ''): string
    {
        $row = $this->fetchOne(
            "SELECT setting_value FROM settings WHERE setting_key = ?",
            [$key]
        );
        return $row === null ? $default : (string) $row['setting_value'];
    }

    /** Menyimpan nilai pengaturan; menimpa bila kuncinya sudah ada. */
    public function set(string $key, string $value): void
    {
        $this->run(
            "INSERT INTO settings (setting_key, setting_value) VALUES (?, ?)
             ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)",
            [$key, $value]
        );
    }

    /** Persentase denda per hari keterlambatan. */
    public function lateFeePercent(): float
    {
        $value = $this->get('late_fee_percent');
        return $value === '' ? self::DEFAULT_LATE_FEE : max(0.0, (float) $value);
    }

    /** Menyimpan persentase denda, dibatasi pada rentang yang masuk akal. */
    public function setLateFeePercent(float $percent): float
    {
        $percent = max(0.0, min(1000.0, $percent));
        $this->set('late_fee_percent', (string) $percent);
        return $percent;
    }

    /**
     * Konfigurasi SMTP Gmail untuk pengiriman OTP.
     * Nilai dari tabel `settings` diutamakan; bila kosong, jatuh ke
     * environment variable supaya kredensial tidak perlu ditulis di kode.
     *
     * @return array<string,mixed>
     */
    public function smtpConfig(): array
    {
        $rows = $this->pdo
            ->query("SELECT setting_key, setting_value FROM settings
                     WHERE setting_key IN ('smtp_email', 'smtp_app_password', 'smtp_from_name')")
            ->fetchAll(PDO::FETCH_KEY_PAIR) ?: [];

        $email    = trim((string) ($rows['smtp_email'] ?? ''));
        $password = trim((string) ($rows['smtp_app_password'] ?? ''));
        $fromName = trim((string) ($rows['smtp_from_name'] ?? ''));

        $envEmail    = getenv('GMAIL_SMTP_USER') ?: '';
        $envPassword = getenv('GMAIL_SMTP_PASS') ?: '';
        $envName     = getenv('GMAIL_SMTP_NAME') ?: 'AstroRent';

        return [
            'host'         => 'smtp.gmail.com',
            'port'         => 465,
            'encryption'   => 'ssl',
            'email'        => $email !== '' ? $email : $envEmail,
            'app_password' => preg_replace('/\s+/', '', $password !== '' ? $password : $envPassword),
            'from_name'    => $fromName !== '' ? $fromName : $envName,
        ];
    }

    /** Menyimpan konfigurasi SMTP yang diisi Admin dari panel. */
    public function saveSmtpConfig(string $email, string $fromName, string $appPassword = ''): void
    {
        $this->set('smtp_email', $email);
        $this->set('smtp_from_name', $fromName !== '' ? $fromName : 'AstroRent');
        if ($appPassword !== '') {
            $this->set('smtp_app_password', $appPassword);
        }
    }

    /** Mengecek apakah App Password Gmail sudah pernah disimpan. */
    public function hasSmtpPassword(): bool
    {
        return $this->get('smtp_app_password') !== '' || (getenv('GMAIL_SMTP_PASS') ?: '') !== '';
    }
}
