<?php
// Loaded by every page.
date_default_timezone_set('Asia/Kolkata');
mb_internal_encoding('UTF-8');
define('ROOT', dirname(__DIR__));
// The copy on Vercel is a sample with made-up items. The real shop runs on cPanel.
define('SAMPLE', (bool) getenv('VERCEL'));
define('LOCAL', !SAMPLE && (PHP_SAPI === 'cli-server' || PHP_SAPI === 'cli'));

$CONFIG = is_file(ROOT . '/config.php') ? require ROOT . '/config.php' : [];
if (SAMPLE) {
    $CONFIG = ['sqlite' => sys_get_temp_dir() . '/sanlat-sample.sqlite'];
}
error_reporting(E_ALL);
ini_set('display_errors', LOCAL ? '1' : '0');
ini_set('log_errors', '1');

if (!$CONFIG && !LOCAL) {
    http_response_code(503);
    exit('Setup needed: copy config.sample.php to config.php and fill in the database details.');
}

require __DIR__ . '/db.php';
require __DIR__ . '/helpers.php';
require __DIR__ . '/auth.php';
require __DIR__ . '/sales.php';
require __DIR__ . '/views.php';

// Unexpected errors go to the server log, not the screen.
if (PHP_SAPI !== 'cli') {
    set_exception_handler(function ($x) {
        error_log($x);
        http_response_code(500);
        echo '<p style="font:1.1rem/1.5 sans-serif;max-width:34rem;margin:3rem auto;padding:0 1rem">Something went wrong and nothing was saved. Go back and try again. If it keeps happening, check the PHP error log.</p>';
    });
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header('Referrer-Policy: same-origin');
    header("Content-Security-Policy: default-src 'self'; img-src 'self' data:; style-src 'self' 'unsafe-inline'; object-src 'none'; base-uri 'self'; form-action 'self'; frame-ancestors 'self'");
    start_session();
}
if (SAMPLE) {
    require __DIR__ . '/sample.php';
}
