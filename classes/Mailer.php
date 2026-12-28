<?php

/**
 * Mailer
 *
 * Mengirim email OTP lewat SMTP Gmail tanpa pustaka luar — percakapan
 * SMTP ditulis langsung di atas soket.
 *
 * Kelas ini sengaja tidak mewarisi BaseModel, karena tugasnya murni
 * mengirim email dan tidak menyentuh database sama sekali. Konfigurasinya
 * diterima lewat konstruktor (dependency injection sederhana), jadi
 * sumber konfigurasi bisa diganti tanpa mengubah isi kelas ini.
 */
class Mailer
{
    /** @var array<string,mixed> Konfigurasi SMTP: host, port, email, app_password, from_name */
    private array $config;

    /** Batas waktu menunggu balasan server SMTP, dalam detik. */
    private const TIMEOUT = 15;

    /** @param array<string,mixed> $config */
    public function __construct(array $config)
    {
        $this->config = $config;
    }

    /** Mengecek kelengkapan konfigurasi sebelum mencoba mengirim. */
    public function isConfigured(): bool
    {
        return trim((string) ($this->config['email'] ?? '')) !== ''
            && trim((string) ($this->config['app_password'] ?? '')) !== '';
    }

    /** Alamat email pengirim yang sedang dipakai. */
    public function senderEmail(): string
    {
        return trim((string) ($this->config['email'] ?? ''));
    }

    /**
     * Mengirim satu email berisi kode OTP.
     *
     * @return array{success:bool,error:string}
     */
    public function sendOtp(string $toEmail, string $toName, string $otpCode): array
    {
        if (!$this->isConfigured()) {
            return $this->fail(
                'Email pengirim belum lengkap. Admin perlu mengisi Google App Password '
                . '(16 digit) pada Pengaturan SMTP Gmail di Panel Admin.'
            );
        }

        if (!filter_var($toEmail, FILTER_VALIDATE_EMAIL)) {
            return $this->fail('Alamat email tujuan tidak valid.');
        }

        $port = null;
        $socket = $this->connect($port);
        if ($socket === null) {
            return $this->fail('Tidak dapat terhubung ke server Gmail SMTP. Periksa koneksi internet.');
        }

        try {
            return $this->converse($socket, $port, $toEmail, $toName, $otpCode);
        } catch (Throwable $e) {
            if (is_resource($socket)) {
                fclose($socket);
            }
            error_log('SMTP error: ' . $e->getMessage());
            return $this->fail('Terjadi kesalahan saat mengirim email OTP.');
        }
    }

    /**
     * Membuka soket ke Gmail. Mencoba port 465 (SSL) lebih dulu,
     * lalu jatuh ke 587 (STARTTLS) bila port pertama diblokir firewall.
     *
     * @param int|null $port Diisi balik dengan port yang akhirnya dipakai
     * @return resource|null
     */
    private function connect(?int &$port)
    {
        $host = (string) ($this->config['host'] ?? 'smtp.gmail.com');
        $port = (int) ($this->config['port'] ?? 465);

        $context = stream_context_create([
            'ssl' => [
                'verify_peer'       => true,
                'verify_peer_name'  => true,
                'allow_self_signed' => false,
            ],
        ]);

        $errno = 0;
        $errstr = '';
        $socket = @stream_socket_client(
            "ssl://{$host}:{$port}", $errno, $errstr, self::TIMEOUT, STREAM_CLIENT_CONNECT, $context
        );

        if (!$socket && $port === 465) {
            $port = 587;
            $socket = @stream_socket_client(
                "tcp://{$host}:587", $errno, $errstr, self::TIMEOUT, STREAM_CLIENT_CONNECT, $context
            );
        }

        if (!$socket) {
            error_log("SMTP connect failed: {$errstr}");
            return null;
        }

        stream_set_timeout($socket, self::TIMEOUT);
        return $socket;
    }

    /**
     * Menjalankan seluruh percakapan SMTP: sapaan, enkripsi, autentikasi,
     * lalu pengiriman isi email.
     *
     * @param resource $socket
     * @return array{success:bool,error:string}
     */
    private function converse($socket, int $port, string $toEmail, string $toName, string $otpCode): array
    {
        [$code, ] = $this->readResponse($socket);
        if ($code !== 220) {
            fclose($socket);
            return $this->fail('Server SMTP tidak siap menerima koneksi.');
        }

        $ehloHost = $_SERVER['SERVER_NAME'] ?? 'localhost';
        if (!$this->command($socket, "EHLO {$ehloHost}", [250])) {
            fclose($socket);
            return $this->fail('Server SMTP menolak sapaan awal.');
        }

        if ($port === 587) {
            if (!$this->command($socket, 'STARTTLS', [220])
                || !stream_socket_enable_crypto($socket, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)
                || !$this->command($socket, "EHLO {$ehloHost}", [250])) {
                fclose($socket);
                return $this->fail('Gagal mengaktifkan enkripsi TLS ke Gmail.');
            }
        }

        $user = $this->senderEmail();
        $pass = (string) $this->config['app_password'];

        if (!$this->command($socket, 'AUTH LOGIN', [334])
            || !$this->command($socket, base64_encode($user), [334])
            || !$this->command($socket, base64_encode($pass), [235])) {
            fclose($socket);
            return $this->fail(
                'Autentikasi Gmail gagal. Pastikan memakai Google App Password 16 digit, '
                . 'bukan kata sandi login Gmail biasa.'
            );
        }

        if (!$this->command($socket, "MAIL FROM:<{$user}>", [250])
            || !$this->command($socket, "RCPT TO:<{$toEmail}>", [250, 251])
            || !$this->command($socket, 'DATA', [354])) {
            fclose($socket);
            return $this->fail('Server Gmail menolak alamat pengirim atau penerima.');
        }

        $raw = $this->buildMessage($user, $toEmail, $toName, $otpCode);
        if (fwrite($socket, $raw . "\r\n.\r\n") === false) {
            fclose($socket);
            return $this->fail('Gagal mengirim isi email OTP.');
        }

        [$finalCode, ] = $this->readResponse($socket);
        $this->command($socket, 'QUIT', [221, 250]);
        fclose($socket);

        if ($finalCode !== 250) {
            return $this->fail('Pengiriman email OTP ditolak oleh server Gmail.');
        }

        return ['success' => true, 'error' => ''];
    }

    /**
     * Menyusun email lengkap dengan header dan badan HTML.
     * Nama penerima di-escape agar isi email tidak bisa disisipi markup.
     */
    private function buildMessage(string $from, string $toEmail, string $toName, string $otpCode): string
    {
        $safeName = str_replace(["\r", "\n", '"'], '', $toName !== '' ? $toName : $toEmail);
        $safeOtp  = preg_replace('/[^0-9]/', '', $otpCode);
        $fromName = str_replace(["\r", "\n"], '', (string) ($this->config['from_name'] ?? 'AstroRent'));

        $body = '<!DOCTYPE html><html lang="id"><body style="font-family:Arial,sans-serif;background:#f8fafc;padding:24px;color:#0f172a;">'
            . '<div style="max-width:520px;margin:0 auto;background:#ffffff;border-radius:16px;border:1px solid #e2e8f0;padding:28px;">'
            . '<h2 style="margin:0 0 8px;color:#1d4ed8;">AstroRent</h2>'
            . '<p style="margin:0 0 16px;font-size:14px;color:#475569;">Halo <strong>'
            . htmlspecialchars($safeName, ENT_QUOTES, 'UTF-8') . '</strong>,</p>'
            . '<p style="margin:0 0 16px;font-size:14px;line-height:1.6;">Kami menerima permintaan reset kata sandi untuk akun Anda di <strong>AstroRent</strong>. Gunakan kode OTP berikut:</p>'
            . '<div style="background:#eff6ff;border:2px dashed #3b82f6;border-radius:12px;padding:18px;text-align:center;margin:20px 0;">'
            . '<span style="font-size:32px;font-weight:800;letter-spacing:8px;color:#1e3a8a;font-family:monospace;">'
            . $safeOtp . '</span></div>'
            . '<p style="margin:0 0 8px;font-size:13px;color:#64748b;">Kode berlaku <strong>'
            . PasswordReset::EXPIRY_MINUTES . ' menit</strong> dan hanya dapat dipakai satu kali.</p>'
            . '<p style="margin:0;font-size:12px;color:#94a3b8;">Abaikan email ini bila Anda tidak meminta reset kata sandi.</p>'
            . '</div></body></html>';

        $headers = [
            'Date: ' . date('r'),
            'From: =?UTF-8?B?' . base64_encode($fromName) . "?= <{$from}>",
            'Reply-To: =?UTF-8?B?' . base64_encode($fromName) . "?= <{$from}>",
            "To: \"{$safeName}\" <{$toEmail}>",
            'Subject: =?UTF-8?B?' . base64_encode('Kode OTP Reset Password - AstroRent') . '?=',
            'Message-ID: <otp-' . bin2hex(random_bytes(8)) . '@astrorent.local>',
            'MIME-Version: 1.0',
            'Content-Type: text/html; charset=UTF-8',
            'Content-Transfer-Encoding: base64',
        ];

        $raw = implode("\r\n", $headers) . "\r\n\r\n" . chunk_split(base64_encode($body));

        // Dot-stuffing sesuai RFC 5321: baris yang diawali titik digandakan,
        // agar tidak disalahartikan sebagai penanda akhir pesan.
        return preg_replace('/^\./m', '..', $raw);
    }

    /**
     * Mengirim satu perintah SMTP dan memastikan kode balasannya sesuai harapan.
     *
     * @param resource $socket
     * @param array<int,int> $expected
     */
    private function command($socket, string $command, array $expected): bool
    {
        if (fwrite($socket, $command . "\r\n") === false) {
            return false;
        }
        [$code, ] = $this->readResponse($socket);
        return in_array($code, $expected, true);
    }

    /**
     * Membaca balasan server SMTP, termasuk balasan banyak baris.
     *
     * @param resource $socket
     * @return array{0:int,1:string}
     */
    private function readResponse($socket): array
    {
        $full = '';
        $code = 0;

        while (!feof($socket)) {
            $line = fgets($socket, 1024);
            if ($line === false) {
                break;
            }
            $full .= $line;
            if (preg_match('/^(\d{3})([\s-])/', $line, $m)) {
                $code = (int) $m[1];
                if ($m[2] === ' ') {
                    break;
                }
            } else {
                break;
            }
        }

        return [$code, trim($full)];
    }

    /** @return array{success:bool,error:string} */
    private function fail(string $message): array
    {
        return ['success' => false, 'error' => $message];
    }
}
