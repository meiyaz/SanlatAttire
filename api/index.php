<?php
// Vercel sends every page through this file. cPanel does not use it.
$path = trim((string) parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH), '/');
if ($path === 'admin' && substr(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH), -1) !== '/') {
    header('Location: /admin/');
    exit;
}
$path = $path === '' ? 'index.php' : ($path === 'admin' ? 'admin/index.php' : $path);
$file = dirname(__DIR__) . '/' . $path;
if (!preg_match('#^(admin/)?[a-z_]+\.php$#', $path) || $path === 'router.php' || !is_file($file)) {
    http_response_code(404);
    exit('Not found');
}
require $file;
