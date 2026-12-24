<?php
declare(strict_types=1);
// Secrets come from server environment variables. config.local.php is a fallback for
// hosts without env support; keep it out of version control and shared backups.
$sfLocal = is_file(__DIR__ . '/config.local.php') ? (array) require __DIR__ . '/config.local.php' : [];
$sfEnv = function (string $key, string $default = '') use ($sfLocal): string {
    $value = getenv($key);
    return $value !== false ? $value : (string) ($sfLocal[$key] ?? $default);
};
define('DB_HOST', $sfEnv('SF_DB_HOST', 'localhost'));
define('DB_USER', $sfEnv('SF_DB_USER'));
define('DB_PASS', $sfEnv('SF_DB_PASS'));
define('DB_NAME', $sfEnv('SF_DB_NAME'));
define('BASE_URL', rtrim($sfEnv('SF_BASE_URL', 'https://seputarfranchise.id'), '/'));
unset($sfLocal, $sfEnv);
define('UPLOAD_DIR', __DIR__ . '/assets/uploads/');
define('UPLOAD_URL', BASE_URL . '/assets/uploads/');
define('STORAGE_DIR', __DIR__ . '/storage/');
define('SESSION_KEY', 'sf_admin_2024');
define('INSTALL_MODE', getenv('INSTALL_MODE') === 'true');
date_default_timezone_set('Asia/Jakarta');
error_reporting(E_ALL);
ini_set('display_errors', '0');
ini_set('log_errors', '1');
set_exception_handler(function (Throwable $error) {
    error_log((string) $error);
    if (PHP_SAPI === 'cli') {
        fwrite(STDERR, "Operation failed. See server error log.\n");
        exit(1);
    }
    http_response_code(500);
    header('Content-Type: text/html; charset=utf-8');
    echo '<!doctype html><html lang="id"><meta charset="utf-8"><title>Layanan sementara tidak tersedia</title><h1>Layanan sementara tidak tersedia</h1><p>Silakan coba beberapa saat lagi.</p></html>';
});
