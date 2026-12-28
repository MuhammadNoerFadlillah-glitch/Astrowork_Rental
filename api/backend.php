<?php

/**
 * API AstroRent
 *
 * Satu pintu masuk untuk seluruh permintaan dari sisi klien. Berkas ini
 * hanya bertugas membaca aksi yang diminta, memanggil method pada objek
 * model yang sesuai, lalu mengirim jawaban.
 *
 * Seluruh query database berada di dalam kelas-kelas model
 * (User, Car, Rental, Setting, PasswordReset) di folder classes/,
 * bukan di berkas ini.
 */

header('Content-Type: application/json');
require_once __DIR__ . '/../config/koneksi.php';

// Objek-objek yang dipakai di sepanjang berkas ini.
// Masing-masing mewarisi BaseModel dan otomatis memperoleh koneksi database.
$auth          = new Auth();
$userModel     = new User();
$carModel      = new Car();
$rentalModel   = new Rental();
$settingModel  = new Setting();
$resetModel    = new PasswordReset();

// Menyelaraskan struktur database bila aplikasi baru saja dipasang
// atau database di-import dari dump lama.
(new Schema())->ensureUpToDate();

$action = $_GET['action'] ?? '';
$input  = json_decode(file_get_contents('php://input'), true) ?? $_POST;

switch ($action) {

    // ── 1. PENDAFTARAN PENYEWA BARU ──────────────────────────────────────
    case 'register':
        $nama     = trim($input['nama'] ?? '');
        $email    = strtolower(trim($input['email'] ?? ''));
        $noHp     = trim($input['no_hp'] ?? '');
        $password = $input['password'] ?? '';

        if (!$nama || !$email || !$noHp || !$password) {
            Response::error('Semua kolom wajib diisi!');
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            Response::error('Format alamat email tidak valid!');
        }
        if (strlen($password) < User::MIN_PASSWORD_LENGTH) {
            Response::error('Kata sandi minimal ' . User::MIN_PASSWORD_LENGTH . ' karakter!');
        }
        if ($userModel->emailExists($email)) {
            Response::error('Email sudah terdaftar!');
        }

        $newUser = $userModel->register($nama, $email, $noHp, $password);
        $auth->login($newUser);

        Response::success(
            "Registrasi berhasil! Kartu Member {$newUser['member_id']} aktif.",
            ['user' => $newUser]
        );
        break;

    // ── 2. MASUK ─────────────────────────────────────────────────────────
    case 'login':
        $email    = strtolower(trim($input['email'] ?? ''));
        $password = $input['password'] ?? '';

        if (!$email || !$password) {
            Response::error('Email dan kata sandi wajib diisi!');
        }

        $user = $userModel->attemptLogin($email, $password);
        if ($user === null) {
            Response::error('Email atau kata sandi salah!');
        }

        $auth->login($user);
        Response::success('', ['user' => $user]);
        break;

    // ── 3. KELUAR ────────────────────────────────────────────────────────
    case 'logout':
        $auth->logout();
        Response::success();
        break;

    // ── 4. GANTI KATA SANDI SENDIRI ──────────────────────────────────────
    case 'change_password':
        $auth->requireLogin();
        $oldPass     = (string) ($input['old_password'] ?? '');
        $newPass     = (string) ($input['new_password'] ?? '');
        $confirmPass = (string) ($input['confirm_password'] ?? '');

        if (strlen($newPass) < User::MIN_PASSWORD_LENGTH) {
            Response::error('Password baru minimal ' . User::MIN_PASSWORD_LENGTH . ' karakter!');
        }
        if ($confirmPass !== '' && $newPass !== $confirmPass) {
            Response::error('Konfirmasi password baru tidak cocok!');
        }
        if (!$userModel->verifyPassword($auth->id(), $oldPass)) {
            Response::error('Password lama tidak sesuai!');
        }
        if (!$userModel->updatePassword($auth->id(), $newPass)) {
            Response::error('Gagal menyimpan password baru ke database.');
        }

        Response::success('Password Anda berhasil diperbarui di database!');
        break;

    // ── 4B. LUPA SANDI: KIRIM OTP ────────────────────────────────────────
    case 'request_password_otp':
        $email = strtolower(trim($input['email'] ?? ''));
        if (!$email || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            Response::error('Masukkan alamat email Gmail yang valid!');
        }

        $user = $userModel->findByEmail($email);

        // Jawaban dibuat sama baik email terdaftar maupun tidak, agar
        // endpoint ini tidak bisa dipakai memetakan email mana yang punya akun.
        $genericMessage = 'Jika email tersebut terdaftar, kode OTP 6 digit telah dikirim. '
            . 'Silakan periksa Kotak Masuk atau folder Spam Gmail Anda (berlaku '
            . PasswordReset::EXPIRY_MINUTES . ' menit).';

        if ($user === null) {
            Response::success($genericMessage);
        }
        if ($resetModel->isOnCooldown((int) $user['id'])) {
            Response::error('Kode OTP baru saja dikirim. Harap tunggu '
                . PasswordReset::RESEND_COOLDOWN . ' detik sebelum meminta ulang.');
        }

        $code  = $resetModel->generateCode();
        $otpId = $resetModel->issue((int) $user['id'], $user['email'], $code);

        $mailer = new Mailer($settingModel->smtpConfig());
        $result = $mailer->sendOtp($user['email'], $user['nama'], $code);

        if (!$result['success']) {
            $resetModel->discard($otpId);
            Response::error($result['error']);
        }

        unset($_SESSION['password_reset']);
        Response::success($genericMessage);
        break;

    // ── 4C. LUPA SANDI: VERIFIKASI OTP ───────────────────────────────────
    case 'verify_password_otp':
        $email = strtolower(trim($input['email'] ?? ''));
        $otp   = preg_replace('/\s+/', '', trim((string) ($input['otp'] ?? '')));

        if (!$email || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            Response::error('Alamat email tidak valid!');
        }
        if (!preg_match('/^\d{6}$/', $otp)) {
            Response::error('Kode OTP wajib berupa 6 digit angka!');
        }

        $otpRow = $resetModel->latestActive($email);
        if ($otpRow === null) {
            Response::error('Kode OTP tidak ditemukan atau sudah digunakan. Silakan minta kode baru.');
        }
        if ($resetModel->isExpired($otpRow)) {
            $resetModel->markUsed((int) $otpRow['id']);
            Response::error('Kode OTP sudah kedaluwarsa. Silakan kirim ulang OTP.');
        }
        if ($resetModel->isLocked($otpRow)) {
            $resetModel->markUsed((int) $otpRow['id']);
            Response::error('Terlalu banyak percobaan salah. Silakan minta kode OTP baru.');
        }
        if (!$resetModel->matches($otpRow, $otp)) {
            $sisa = $resetModel->registerFailedAttempt($otpRow);
            Response::error($sisa === 0
                ? 'Kode OTP salah dan dinonaktifkan. Silakan minta OTP baru.'
                : "Kode OTP tidak sesuai! Sisa percobaan: {$sisa} kali.");
        }

        $_SESSION['password_reset'] = [
            'otp_id'      => (int) $otpRow['id'],
            'user_id'     => (int) $otpRow['user_id'],
            'email'       => $otpRow['email'],
            'verified_at' => time(),
        ];

        Response::success('Kode OTP terverifikasi! Silakan masukkan kata sandi baru Anda.');
        break;

    // ── 4D. LUPA SANDI: SIMPAN KATA SANDI BARU ───────────────────────────
    case 'reset_password_with_otp':
        $email       = strtolower(trim($input['email'] ?? ''));
        $otp         = preg_replace('/\s+/', '', trim((string) ($input['otp'] ?? '')));
        $newPass     = (string) ($input['new_password'] ?? '');
        $confirmPass = (string) ($input['confirm_password'] ?? '');

        if (!$email || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            Response::error('Alamat email tidak valid!');
        }
        if (strlen($newPass) < User::MIN_PASSWORD_LENGTH) {
            Response::error('Kata sandi baru minimal ' . User::MIN_PASSWORD_LENGTH . ' karakter!');
        }
        if ($confirmPass !== '' && $newPass !== $confirmPass) {
            Response::error('Konfirmasi kata sandi baru tidak cocok!');
        }

        $otpRow  = null;
        $session = $_SESSION['password_reset'] ?? null;

        // Jalur 1: OTP sudah diverifikasi pada langkah sebelumnya.
        if ($session && ($session['email'] ?? '') === $email
            && (time() - (int) $session['verified_at']) <= 900) {
            $candidate = $resetModel->latestActive($email);
            if ($candidate !== null
                && (int) $candidate['id'] === (int) $session['otp_id']
                && !$resetModel->isExpired($candidate)) {
                $otpRow = $candidate;
            }
        }

        // Jalur 2: kode dikirim langsung bersama kata sandi baru.
        // Percobaan gagal tetap dihitung di sini, supaya jalur ini tidak
        // bisa dipakai menebak kode berulang kali tanpa batas.
        if ($otpRow === null && preg_match('/^\d{6}$/', $otp)) {
            $candidate = $resetModel->latestActive($email);
            if ($candidate !== null
                && !$resetModel->isExpired($candidate)
                && !$resetModel->isLocked($candidate)) {
                if ($resetModel->matches($candidate, $otp)) {
                    $otpRow = $candidate;
                } else {
                    $sisa = $resetModel->registerFailedAttempt($candidate);
                    Response::error($sisa === 0
                        ? 'Kode OTP salah dan dinonaktifkan. Silakan minta OTP baru.'
                        : "Kode OTP tidak sesuai! Sisa percobaan: {$sisa} kali.");
                }
            }
        }

        if ($otpRow === null) {
            Response::error('Verifikasi OTP tidak valid atau sudah kedaluwarsa. Silakan ulangi proses OTP.');
        }

        $userModel->beginTransaction();
        try {
            if (!$userModel->updatePassword((int) $otpRow['user_id'], $newPass)) {
                throw new RuntimeException('Password tidak tersimpan.');
            }
            $resetModel->markAllUsed((int) $otpRow['user_id']);
            $userModel->commit();
        } catch (Throwable $e) {
            $userModel->rollBack();
            error_log('Reset password gagal: ' . $e->getMessage());
            Response::error('Gagal menyimpan kata sandi baru ke database.');
        }

        unset($_SESSION['password_reset']);
        Response::success('Kata sandi berhasil direset! Silakan masuk dengan kata sandi baru Anda.');
        break;

    // ── 5. DATA DASHBOARD ────────────────────────────────────────────────
    case 'get_state':
        $cars        = $carModel->all();
        $publicStats = $carModel->fleetStats($cars);

        if (!$auth->check()) {
            Response::send([
                'status'       => 'unauthenticated',
                'cars'         => $cars,
                'public_stats' => $publicStats,
            ]);
        }

        $freshUser = $userModel->findById($auth->id());
        if ($freshUser === null) {
            $auth->logout();
            Response::send([
                'status'       => 'unauthenticated',
                'cars'         => $cars,
                'public_stats' => $publicStats,
            ]);
        }

        $auth->refresh($freshUser);
        $extra = [];

        if ($freshUser['role'] === Auth::ROLE_ADMIN) {
            $rentals = $rentalModel->allWithDetails();
            $smtp    = $settingModel->smtpConfig();
            $extra['smtp_settings'] = [
                'email'      => $smtp['email'],
                'from_name'  => $smtp['from_name'],
                'configured' => $smtp['email'] !== '' && $smtp['app_password'] !== '',
            ];
        } else {
            $rentals = $rentalModel->forUser((int) $freshUser['id']);
        }

        Response::send(array_merge([
            'status'       => 'authenticated',
            'user'         => $freshUser,
            'cars'         => $cars,
            'rentals'      => $rentals,
            'public_stats' => $publicStats,
            'csrf_token'   => $auth->csrfToken(),
            'settings'     => ['late_fee_percent' => $settingModel->lateFeePercent()],
        ], $extra));
        break;

    // ── 6. KLAIM VOUCHER PROMO ───────────────────────────────────────────
    case 'claim_promo':
        $auth->requireLogin();
        $status = $userModel->promoStatus($auth->id());

        if ($status !== null && (int) $status['promo_used'] === 1) {
            Response::error('Voucher promo pengguna baru hanya berlaku 1 kali dan sudah terpakai!');
        }

        $userModel->claimPromo($auth->id());
        $_SESSION['user']['promo_claimed'] = 1;
        Response::success('Promo Diskon 15% (1x pakai) berhasil diklaim!');
        break;

    // ── 6B. LENGKAPI DATA KTP, SIM & ALAMAT ──────────────────────────────
    case 'save_documents':
        $auth->requireLogin();

        $noKtp  = preg_replace('/\s+/', '', trim($_POST['no_ktp'] ?? ''));
        $noSim  = trim($_POST['no_sim'] ?? '');
        $alamat = trim($_POST['alamat'] ?? '');

        if (!preg_match('/^\d{16}$/', $noKtp)) {
            Response::error('Nomor KTP (NIK) wajib 16 digit angka!');
        }
        if (strlen($noSim) < 6) {
            Response::error('Nomor SIM wajib diisi dengan benar (minimal 6 karakter)!');
        }
        if ($alamat === '') {
            Response::error('Alamat lengkap sesuai KTP wajib diisi!');
        }

        $existing = $userModel->documentPaths($auth->id());
        $ktpPath  = $existing['foto_ktp'] ?? '';
        $simPath  = $existing['foto_sim'] ?? '';

        $ktpUploader = new FileUpload('../assets/img/docs', 'ktp');
        $simUploader = new FileUpload('../assets/img/docs', 'sim');

        if (isset($_FILES['foto_ktp']) && $_FILES['foto_ktp']['error'] === UPLOAD_ERR_OK) {
            $stored = $ktpUploader->store($_FILES['foto_ktp']);
            if (!$stored['ok']) {
                Response::error('Foto KTP: ' . $stored['error']);
            }
            $ktpUploader->removeOld($ktpPath);
            $ktpPath = $stored['path'];
        }

        if (isset($_FILES['foto_sim']) && $_FILES['foto_sim']['error'] === UPLOAD_ERR_OK) {
            $stored = $simUploader->store($_FILES['foto_sim']);
            if (!$stored['ok']) {
                Response::error('Foto SIM: ' . $stored['error']);
            }
            $simUploader->removeOld($simPath);
            $simPath = $stored['path'];
        }

        if (!$ktpPath || !$simPath) {
            Response::error('Foto KTP dan Foto SIM wajib diunggah!');
        }

        $userModel->saveDocuments($auth->id(), $noKtp, $noSim, $alamat, $ktpPath, $simPath);
        $fresh = $userModel->findById($auth->id());
        $auth->refresh($fresh);

        Response::success(
            'Data KTP, SIM & Alamat berhasil disimpan! Anda sekarang dapat memesan mobil.',
            ['user' => $fresh]
        );
        break;

    // ── 7. PESAN SEWA MOBIL ──────────────────────────────────────────────
    case 'rent_car':
        $auth->requireLogin();
        $carId     = $input['car_id'] ?? '';
        $days      = max(1, (int) ($input['days'] ?? 1));
        $usePromo  = (bool) ($input['use_promo'] ?? false);
        $payment   = $input['payment_method'] ?? 'Cash';
        $agreed    = !empty($input['agreement_accepted']);

        if (!in_array($payment, Rental::PAYMENT_METHODS, true)) {
            Response::error('Metode pembayaran tidak valid!');
        }
        if (!$userModel->hasCompleteDocuments($auth->id())) {
            Response::error('Harap lengkapi data KTP, SIM, dan alamat terlebih dahulu sebelum memesan!');
        }
        if (!$agreed) {
            Response::error('Anda wajib menyetujui Surat Perjanjian Peminjaman Kendaraan sebelum memesan!');
        }

        $promo = $userModel->promoStatus($auth->id());
        if ($usePromo && ((int) $promo['promo_claimed'] !== 1 || (int) $promo['promo_used'] === 1)) {
            Response::error('Voucher promo pengguna baru tidak tersedia atau sudah pernah digunakan!');
        }

        $carModel->beginTransaction();
        try {
            $car = $carModel->findForUpdate($carId);
            if ($car === null || $car['status'] !== Car::STATUS_READY) {
                $carModel->rollBack();
                Response::error('Mobil sedang tidak ready / baru saja disewa!');
            }

            $promoApplied = $usePromo
                && (int) $promo['promo_claimed'] === 1
                && (int) $promo['promo_used'] === 0;

            $total = $rentalModel->calculateTotal((int) $car['harga_per_hari'], $days, $promoApplied);
            $order = $rentalModel->create($auth->id(), $carId, $days, $total, $payment, $promoApplied);

            if ($promoApplied) {
                $userModel->markPromoUsed($auth->id());
                $_SESSION['user']['promo_used'] = 1;
            }

            $carModel->setStatus($carId, Car::STATUS_RENTED);
            $carModel->commit();

            $message = $order['requires_proof']
                ? "Pesanan {$car['nama_mobil']} dibuat! Silakan unggah bukti pembayaran {$payment} agar Admin dapat memverifikasi."
                : "Pesanan {$car['nama_mobil']} (Cash) dibuat! Menunggu konfirmasi Admin saat serah terima unit.";

            Response::success($message, [
                'rental_id'              => $order['id'],
                'requires_payment_proof' => $order['requires_proof'],
                'rental_status'          => $order['status'],
            ]);
        } catch (Throwable $e) {
            $carModel->rollBack();
            error_log('rent_car gagal: ' . $e->getMessage());
            Response::error('Terjadi kesalahan transaksi.');
        }
        break;

    // ── 7B. UNGGAH BUKTI PEMBAYARAN ──────────────────────────────────────
    case 'upload_payment_proof':
        $auth->requireLogin();
        $rentalId = trim($_POST['rental_id'] ?? '');
        $rental   = $rentalModel->findForUser($rentalId, $auth->id());

        if ($rental === null) {
            Response::error('Data pesanan tidak ditemukan!');
        }
        if (!in_array($rental['status'], [Rental::STATUS_AWAITING_PAYMENT, Rental::STATUS_REJECTED], true)) {
            Response::error('Pesanan ini tidak memerlukan upload bukti pembayaran saat ini.');
        }

        $uploader = new FileUpload('../assets/img/payments', 'pay');
        $stored   = $uploader->store($_FILES['bukti_pembayaran'] ?? null);

        if (!$stored['ok']) {
            Response::error('Bukti pembayaran: ' . $stored['error']);
        }

        $uploader->removeOld($rental['bukti_pembayaran'] ?? '');
        $rentalModel->attachPaymentProof($rentalId, $stored['path']);

        Response::success('Bukti pembayaran berhasil diunggah! Menunggu verifikasi Admin.');
        break;

    // ── 7C. ADMIN: SETUJUI ATAU TOLAK PESANAN ────────────────────────────
    case 'admin_verify_payment':
        $auth->requireAdmin();
        $rentalId = trim($input['rental_id'] ?? '');
        $decision = trim($input['decision'] ?? '');
        $reason   = trim($input['reason'] ?? '');

        $rental = $rentalModel->findWithCar($rentalId);
        if ($rental === null) {
            Response::error('Data transaksi tidak ditemukan!');
        }
        if ($rental['status'] !== Rental::STATUS_WAITING_APPROVAL) {
            Response::error('Pesanan ini tidak sedang menunggu persetujuan.');
        }

        if ($decision === 'approve') {
            if ($rental['metode_bayar'] !== 'Cash' && empty($rental['bukti_pembayaran'])) {
                Response::error('Bukti pembayaran belum diunggah oleh penyewa.');
            }
            $rentalModel->beginTransaction();
            $rentalModel->approve($rentalId);
            $carModel->setStatus($rental['car_id'], Car::STATUS_RENTED);
            $rentalModel->commit();

            Response::success("Rental {$rental['nama_mobil']} ({$rentalId}) telah DI-ACC! Unit siap disewa.");
        }

        if ($decision === 'reject') {
            if ($reason === '') {
                Response::error('Wajib mengisi alasan penolakan agar user mengetahui perbaikannya!');
            }
            $rentalModel->reject($rentalId, $reason);
            Response::success("Pesanan {$rentalId} ditolak. User telah diberi tahu alasannya.");
        }

        Response::error('Keputusan tidak valid.');
        break;

    // ── 7D. BATALKAN PESANAN ─────────────────────────────────────────────
    case 'cancel_rental':
        $auth->requireLogin();
        $rentalId = trim($input['rental_id'] ?? '');

        $rentalModel->beginTransaction();
        try {
            $rental = $rentalModel->findForUpdate($rentalId, $auth->id());
            if ($rental === null) {
                $rentalModel->rollBack();
                Response::error('Pesanan tidak ditemukan!');
            }

            $cancellable = [
                Rental::STATUS_AWAITING_PAYMENT,
                Rental::STATUS_WAITING_APPROVAL,
                Rental::STATUS_REJECTED,
            ];
            if (!in_array($rental['status'], $cancellable, true)) {
                $rentalModel->rollBack();
                Response::error('Pesanan yang sudah berjalan tidak dapat dibatalkan. Gunakan konfirmasi pengembalian unit.');
            }

            $rentalModel->cancel($rentalId);
            $carModel->setStatus($rental['car_id'], Car::STATUS_READY);

            if ((int) $rental['promo_applied'] === 1) {
                $userModel->markPromoUsed($auth->id(), false);
                $_SESSION['user']['promo_used'] = 0;
            }

            $rentalModel->commit();
            Response::success('Pesanan berhasil dibatalkan dan unit kembali tersedia (READY).');
        } catch (Throwable $e) {
            $rentalModel->rollBack();
            error_log('cancel_rental gagal: ' . $e->getMessage());
            Response::error('Gagal membatalkan pesanan.');
        }
        break;

    // ── 7E. PENYEWA KONFIRMASI PENGEMBALIAN ──────────────────────────────
    case 'user_confirm_return':
        $auth->requireLogin();
        $rentalId = trim($input['rental_id'] ?? '');
        $rental   = $rentalModel->findForUser($rentalId, $auth->id());

        if ($rental === null) {
            Response::error('Data penyewaan tidak ditemukan!');
        }
        if ($rental['status'] !== Rental::STATUS_ACTIVE) {
            Response::error('Hanya penyewaan aktif yang dapat dikonfirmasi pengembaliannya.');
        }

        $rentalModel->requestReturn($rentalId);
        Response::success('Konfirmasi pengembalian dikirim! Admin akan mengecek kondisi unit & batas waktu sewa.');
        break;

    // ── 7F. ADMIN: ATUR PERSENTASE DENDA ─────────────────────────────────
    case 'update_late_fee_setting':
        $auth->requireAdmin();
        $percent = $settingModel->setLateFeePercent((float) ($input['late_fee_percent'] ?? 10));
        Response::success("Denda keterlambatan berhasil diubah menjadi {$percent}% per hari.");
        break;

    // ── 7G. ADMIN: SIMPAN KONFIGURASI SMTP ───────────────────────────────
    case 'update_smtp_settings':
        $auth->requireAdmin();
        $smtpEmail = strtolower(trim($input['smtp_email'] ?? ''));
        $smtpPass  = preg_replace('/\s+/', '', trim((string) ($input['smtp_app_password'] ?? '')));
        $fromName  = trim($input['smtp_from_name'] ?? 'AstroRent');

        if ($smtpEmail === '' || !filter_var($smtpEmail, FILTER_VALIDATE_EMAIL)) {
            Response::error('Masukkan alamat email Gmail pengirim yang valid!');
        }
        if ($smtpPass === '' && !$settingModel->hasSmtpPassword()) {
            Response::error('Google App Password (16 digit) wajib diisi saat pertama kali mengaktifkan SMTP Gmail!');
        }

        $settingModel->saveSmtpConfig($smtpEmail, $fromName, $smtpPass);
        Response::success('Pengaturan SMTP Gmail untuk OTP berhasil disimpan!');
        break;

    // ── 7H. ADMIN: UJI KIRIM EMAIL ───────────────────────────────────────
    case 'test_smtp_settings':
        $admin  = $auth->requireAdmin();
        $mailer = new Mailer($settingModel->smtpConfig());
        $target = strtolower(trim($input['test_email'] ?? '')) ?: ($mailer->senderEmail() ?: $admin['email']);

        if (!filter_var($target, FILTER_VALIDATE_EMAIL)) {
            Response::error('Alamat email tujuan tes tidak valid!');
        }

        $result = $mailer->sendOtp($target, $admin['nama'] ?? 'Admin', $resetModel->generateCode());
        if (!$result['success']) {
            Response::error($result['error']);
        }

        Response::success("Email uji coba OTP berhasil dikirim ke {$target}!");
        break;

    // ── 8. ADMIN: TAMBAH UNIT ────────────────────────────────────────────
    case 'add_car':
        $auth->requireAdmin();
        $data = [
            'nama_mobil'     => trim($_POST['nama_mobil'] ?? ''),
            'kategori'       => trim($_POST['kategori'] ?? 'MPV'),
            'transmisi'      => trim($_POST['transmisi'] ?? 'Automatic'),
            'kapasitas'      => trim($_POST['kapasitas'] ?? '7 Kursi'),
            'deskripsi'      => trim($_POST['deskripsi'] ?? ''),
            'harga_per_hari' => (int) ($_POST['harga_per_hari'] ?? 300000),
        ];

        if ($data['nama_mobil'] === '') {
            Response::error('Nama mobil wajib diisi!');
        }

        $gambar = 'assets/img/astrorent-logo.jpeg';
        if (isset($_FILES['foto_mobil']) && $_FILES['foto_mobil']['error'] === UPLOAD_ERR_OK) {
            $stored = (new FileUpload('../assets/img', 'car'))->store($_FILES['foto_mobil']);
            if (!$stored['ok']) {
                Response::error('Foto mobil: ' . $stored['error']);
            }
            $gambar = $stored['path'];
        }

        $carModel->add($data, $gambar);
        Response::success("Unit {$data['nama_mobil']} beserta fotonya berhasil ditambahkan!");
        break;

    // ── 9. ADMIN: UBAH UNIT ──────────────────────────────────────────────
    case 'edit_car':
        $auth->requireAdmin();
        $carId = trim($_POST['car_id'] ?? '');
        $data  = [
            'nama_mobil'     => trim($_POST['nama_mobil'] ?? ''),
            'kategori'       => trim($_POST['kategori'] ?? 'MPV'),
            'transmisi'      => trim($_POST['transmisi'] ?? 'Automatic'),
            'kapasitas'      => trim($_POST['kapasitas'] ?? '7 Kursi'),
            'deskripsi'      => trim($_POST['deskripsi'] ?? ''),
            'harga_per_hari' => (int) ($_POST['harga_per_hari'] ?? 300000),
        ];

        if ($carId === '' || $data['nama_mobil'] === '') {
            Response::error('ID dan Nama mobil wajib diisi!');
        }

        $car = $carModel->find($carId);
        if ($car === null) {
            Response::error('Data mobil tidak ditemukan!');
        }

        $gambar = $car['gambar_url'];
        if (isset($_FILES['foto_mobil']) && $_FILES['foto_mobil']['error'] === UPLOAD_ERR_OK) {
            $uploader = new FileUpload('../assets/img', 'car');
            $stored   = $uploader->store($_FILES['foto_mobil']);
            if (!$stored['ok']) {
                Response::error('Foto mobil: ' . $stored['error']);
            }
            $uploader->removeOld($gambar);
            $gambar = $stored['path'];
        }

        $carModel->update($carId, $data, $gambar);
        Response::success("Keterangan & foto unit {$data['nama_mobil']} berhasil diperbarui!");
        break;

    // ── 10. ADMIN: HAPUS UNIT ────────────────────────────────────────────
    case 'delete_car':
        $auth->requireAdmin();
        $carId = $input['car_id'] ?? '';
        $car   = $carModel->find($carId);

        if ($car === null) {
            Response::error('Unit tidak ditemukan.');
        }
        if ($car['status'] === Car::STATUS_RENTED) {
            Response::error("Gagal menghapus! Unit {$car['nama_mobil']} sedang dirental pelanggan.");
        }

        (new FileUpload('../assets/img', 'car'))->removeOld($car['gambar_url']);
        $carModel->delete($carId);

        Response::success("Unit {$car['nama_mobil']} berhasil dihapus dari armada.");
        break;

    // ── 11. ADMIN: UBAH HARGA ────────────────────────────────────────────
    case 'update_price':
        $auth->requireAdmin();
        $carId = $input['car_id'] ?? '';
        if ($carModel->find($carId) === null) {
            Response::error('Unit tidak ditemukan.');
        }
        $carModel->updatePrice($carId, (int) ($input['price'] ?? 0));
        Response::success('Harga sewa berhasil diperbarui!');
        break;

    // ── 12. ADMIN: UNIT MASUK GARASI & HITUNG DENDA ──────────────────────
    case 'return_car':
        $auth->requireAdmin();
        $rentalId = trim($input['rental_id'] ?? '');

        $percent = isset($input['late_fee_percent']) && $input['late_fee_percent'] !== ''
            ? max(0.0, min(1000.0, (float) $input['late_fee_percent']))
            : $settingModel->lateFeePercent();

        $rentalModel->beginTransaction();
        $rental = $rentalModel->findForUpdate($rentalId);

        $returnable = [Rental::STATUS_ACTIVE, Rental::STATUS_RETURN_REQUESTED];
        if ($rental === null || !in_array($rental['status'], $returnable, true)) {
            $rentalModel->rollBack();
            Response::error('Pesanan tidak valid untuk dikonfirmasi pengembaliannya.');
        }

        $fee = $rentalModel->calculateLateFee($rental, $percent, $rentalModel->databaseNow());

        $rentalModel->complete($rentalId, $fee['late_days'], $fee['percent'], $fee['amount']);
        $carModel->setStatus($rental['car_id'], Car::STATUS_READY);
        $rentalModel->commit();

        $message = $fee['amount'] > 0
            ? "Mobil tercatat MASUK! Terlambat {$fee['late_days']} hari, denda {$fee['percent']}%/hari sebesar Rp "
              . number_format($fee['amount'], 0, ',', '.') . '.'
            : 'Mobil tercatat MASUK tepat waktu dan status kembali READY!';

        Response::success($message, [
            'late_days'     => $fee['late_days'],
            'denda_persen'  => $fee['percent'],
            'denda_nominal' => $fee['amount'],
        ]);
        break;

    default:
        Response::error('Aksi API tidak dikenal.');
        break;
}
