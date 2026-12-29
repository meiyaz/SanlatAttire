<?php
// The sample copy: made-up items are added when a server starts, and forms save nothing.
header('X-Robots-Tag: noindex');

if (!is_file($CONFIG['sqlite'])) {
    // built under another name first, so nobody sees it half filled
    $ready = $CONFIG['sqlite'];
    $CONFIG['sqlite'] = $ready . '.' . bin2hex(random_bytes(4));
    ob_start();
    require ROOT . '/tools/sample-data.php';
    ob_end_clean();
    insert('users', ['name' => 'Sample owner', 'username' => 'sample', 'password_hash' => '*', 'role' => 'owner', 'active' => 1, 'created_at' => now()]);
    rename($CONFIG['sqlite'], $ready);
    $CONFIG['sqlite'] = $ready;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && basename($_SERVER['REQUEST_URI']) !== 'lookup.php') {
    $url = strtok($_SERVER['REQUEST_URI'], '?');
    if (basename($url) === 'logout.php') {
        $url = '/';
    }
    redirect($url . '?' . http_build_query(['notsaved' => 1] + $_GET));
}
