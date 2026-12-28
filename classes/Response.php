<?php

/**
 * Response
 *
 * Membakukan bentuk jawaban API. Semua endpoint menjawab dengan JSON
 * berpola sama, sehingga sisi JavaScript cukup memeriksa satu field:
 * `status` bernilai "success" atau "error".
 *
 * Seluruh method bersifat static karena kelas ini tidak menyimpan keadaan
 * apa pun — ia hanya alat bantu pencetak keluaran.
 */
class Response
{
    /**
     * Mengirim jawaban berhasil lalu menghentikan eksekusi.
     *
     * @param array<string,mixed> $extra Data tambahan yang ikut dikirim
     */
    public static function success(string $message = '', array $extra = []): void
    {
        $payload = ['status' => 'success'];
        if ($message !== '') {
            $payload['message'] = $message;
        }
        self::send(array_merge($payload, $extra));
    }

    /**
     * Mengirim jawaban gagal lalu menghentikan eksekusi.
     *
     * @param array<string,mixed> $extra
     */
    public static function error(string $message, array $extra = []): void
    {
        self::send(array_merge(['status' => 'error', 'message' => $message], $extra));
    }

    /**
     * Mengirim data mentah apa adanya, untuk jawaban yang bentuknya
     * tidak mengikuti pola success/error — misalnya get_state.
     *
     * @param array<string,mixed> $payload
     */
    public static function send(array $payload): void
    {
        echo json_encode($payload);
        exit;
    }
}
