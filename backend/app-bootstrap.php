<?php
/**
 * Shared backend bootstrap for user-facing PHP endpoints.
 * Configures error logging and stable session cookies for this app.
 */

declare(strict_types=1);

define('APP_ERROR_LOG', __DIR__ . '/php-backend-errors.log');
define('APP_SESSION_PATH', __DIR__ . '/sessions');

ini_set('log_errors', '1');
ini_set('error_log', APP_ERROR_LOG);
ini_set('display_errors', '0');
ini_set('display_startup_errors', '0');
error_reporting(E_ALL);

function appLogError(string $message, array $context = []): void {
    $payload = $context ? ' ' . json_encode($context, JSON_UNESCAPED_SLASHES) : '';
    $line = '[' . date('Y-m-d H:i:s') . '] [wyoming] ' . $message . $payload . PHP_EOL;
    file_put_contents(APP_ERROR_LOG, $line, FILE_APPEND | LOCK_EX);
}

function startAppSession(): void {
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    if (!is_dir(APP_SESSION_PATH)) {
        mkdir(APP_SESSION_PATH, 0775, true);
    }

    ini_set('session.use_strict_mode', '1');
    ini_set('session.gc_maxlifetime', '86400');
    ini_set('session.save_path', APP_SESSION_PATH);

    session_name('WYOMING_USER_SESSION');
    session_set_cookie_params([
        'lifetime' => 86400,
        'path' => '/wyoming/',
        'domain' => '',
        'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);

    session_start();
}

function sessionDebugInfo(): array {
    return [
        'session_name' => session_name(),
        'session_id' => session_id(),
        'session_save_path' => session_save_path(),
        'session_file_exists' => session_id() ? file_exists(session_save_path() . DIRECTORY_SEPARATOR . 'sess_' . session_id()) : false,
        'session_keys' => array_keys($_SESSION),
        'cookie_present' => isset($_COOKIE[session_name()]),
        'cookies_received' => array_keys($_COOKIE),
        'cookie_params' => session_get_cookie_params(),
    ];
}

set_error_handler(function (int $severity, string $message, string $file, int $line): bool {
    if (!(error_reporting() & $severity)) {
        return false;
    }

    appLogError($message, [
        'severity' => $severity,
        'file' => $file,
        'line' => $line,
    ]);

    return false;
});

set_exception_handler(function (Throwable $exception): void {
    appLogError($exception->getMessage(), [
        'type' => get_class($exception),
        'file' => $exception->getFile(),
        'line' => $exception->getLine(),
    ]);

    if (!headers_sent()) {
        http_response_code(500);
        header('Content-Type: application/json');
    }

    echo json_encode([
        'success' => false,
        'message' => 'A backend error occurred. Check php-backend-errors.log.'
    ]);
    exit;
});

register_shutdown_function(function (): void {
    $error = error_get_last();
    if (!$error) {
        return;
    }

    $fatalTypes = [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR, E_USER_ERROR];
    if (!in_array($error['type'], $fatalTypes, true)) {
        return;
    }

    appLogError($error['message'], [
        'type' => $error['type'],
        'file' => $error['file'],
        'line' => $error['line'],
        'fatal' => true,
    ]);
});
?>
