<?php
date_default_timezone_set('Asia/Jakarta');

session_set_cookie_params([
    'httponly' => true,
    'secure'   => true,
    'samesite' => 'Lax',
]);
session_start();

if (empty($_SESSION['csrf'])) {
    $_SESSION['csrf'] = bin2hex(random_bytes(32));
}

function envAny(array $keys, string $default = ''): string {
    foreach ($keys as $k) {
        $v = getenv($k);
        if ($v !== false && $v !== '') return $v;
        if (!empty($_SERVER[$k])) return (string)$_SERVER[$k];
        if (!empty($_ENV[$k]))    return (string)$_ENV[$k];
    }
    return $default;
}

$host     = envAny(['DB_HOST', 'MYSQL_HOST'], '127.0.0.1');
$db_port  = envAny(['DB_PORT', 'MYSQL_PORT'], '3306');
$dbname   = envAny(['DB_NAME', 'DB_DATABASE', 'MYSQL_DATABASE']);
$username = envAny(['DB_USER', 'DB_USERNAME', 'MYSQL_USER']);
$password = envAny(['DB_PASS', 'DB_PASSWORD', 'MYSQL_PASSWORD']);

if ($dbname === '' || $username === '') {
    error_log('Konfigurasi database belum terpasang (env kosong).');
    http_response_code(500);
    die(json_encode(['status' => 'error', 'message' => 'Konfigurasi server belum lengkap.']));
}

try {
    $pdo = new PDO(
        "mysql:host=$host;port=$db_port;dbname=$dbname;charset=utf8mb4",
        $username,
        $password,
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]
    );
    $pdo->exec("SET time_zone = '+07:00'");
} catch (PDOException $e) {
    error_log('DB connect failed: ' . $e->getMessage());
    http_response_code(500);
    die(json_encode(['status' => 'error', 'message' => 'Layanan sedang bermasalah. Coba beberapa saat lagi.']));
}
