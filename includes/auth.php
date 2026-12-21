<?php
// Bootstrap: every page includes this file first.
ini_set('display_errors', '0');
date_default_timezone_set('Asia/Kolkata');
session_start(['cookie_httponly' => true, 'cookie_samesite' => 'Lax', 'use_strict_mode' => true]);
require __DIR__ . '/../config/database.php';
require __DIR__ . '/functions.php';

set_exception_handler(function (Throwable $ex) {
    error_log((string)$ex);
    http_response_code(500);
    echo 'Something went wrong. Please go back and try again.';
});

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $t = $_POST['csrf'] ?? '';
    if (!is_string($t) || !hash_equals(csrf_token(), $t)) {
        http_response_code(419);
        exit('Session expired or invalid form token (or upload too large). Go back, refresh and retry.');
    }
}
