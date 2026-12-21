<?php
/**
 * HOLY CROSS GIRLS SCHOOL CMS - application configuration (Stage 8)
 * Values come from the environment (see .env.example). Nothing secret
 * is hard-coded here; defaults are safe for production.
 */
declare(strict_types=1);

function env(string $key, string $default = ''): string {
    $v = getenv($key);
    return ($v === false || $v === '') ? $default : $v;
}

/* Load an optional .env file (documented for real deployments).
   The sandbox/dev server instead receives values via process env. */
function hcg_load_env_file(string $path): void {
    if (!is_readable($path)) return;
    foreach (file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
        $line = trim($line);
        if ($line === '' || $line[0] === '#' || !str_contains($line, '=')) continue;
        [$k, $v] = explode('=', $line, 2);
        $k = trim($k); $v = trim(trim($v), "\"'");
        if (getenv($k) === false) putenv($k . '=' . $v);
    }
}
hcg_load_env_file(dirname(__DIR__) . '/.env');

define('APP_ENV',  env('HCG_APP_ENV', 'production'));          // production|development
define('APP_URL',  rtrim(env('HCG_APP_URL', ''), '/'));
define('APP_NAME', 'Holy Cross Girls School CMS');
define('APP_ROOT', dirname(__DIR__));                          // website/
define('VAR_DIR',  APP_ROOT . '/var');                         // logs + future uploads

/* Production: never display internals. Development: show for debugging. */
if (APP_ENV === 'production') {
    ini_set('display_errors', '0');
    ini_set('log_errors', '1');
    error_reporting(E_ALL);
} else {
    ini_set('display_errors', '1');
    ini_set('log_errors', '1');
    error_reporting(E_ALL);
}
date_default_timezone_set('Asia/Kolkata');

/* Server-side error log (outside the public document root in real deploys;
   here var/ is blocked by the front router and .htaccess). */
if (!is_dir(VAR_DIR))      @mkdir(VAR_DIR, 0775, true);
if (!is_dir(VAR_DIR . '/logs'))    @mkdir(VAR_DIR . '/logs', 0775, true);
if (!is_dir(VAR_DIR . '/uploads')) @mkdir(VAR_DIR . '/uploads', 0775, true);
ini_set('error_log', VAR_DIR . '/logs/php-error.log');

/** Central place for "something unexpected happened". */
function app_fail(Throwable $e, string $context = ''): void {
    error_log(sprintf('[%s] %s: %s @ %s:%d %s', date('c'), $context, $e->getMessage(), $e->getFile(), $e->getLine(), APP_ENV));
    if (PHP_SAPI !== 'cli' && !headers_sent()) {
        http_response_code(500);
        header('Content-Type: application/json; charset=utf-8');
    }
    if (PHP_SAPI === 'cli') { echo "Internal error. See server log.\n"; return; }
    $isApi = str_starts_with($_SERVER['SCRIPT_NAME'] ?? '', '/api/');
    if ($isApi) {
        echo json_encode(['success' => false, 'message' => 'Something went wrong on our side. Please try again.', 'errors' => new stdClass()]);
    } else {
        echo '<!DOCTYPE html><html lang="en"><head><meta charset="utf-8"><title>Unavailable</title></head>'
           . '<body style="font-family:system-ui;background:#F7F4ED;color:#17252A;display:grid;place-items:center;min-height:100vh;margin:0">'
           . '<div style="text-align:center"><h1>Something went wrong</h1>'
           . '<p>The problem has been logged. Please try again or contact the system administrator.</p></div></body></html>';
    }
    exit;
}

set_exception_handler(function (Throwable $e) { app_fail($e, 'unhandled'); });
set_error_handler(function (int $no, string $str, string $file, int $line) {
    if (!(error_reporting() & $no)) return false;
    throw new ErrorException($str, 0, $no, $file, $line);
});
