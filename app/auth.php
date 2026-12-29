<?php
function start_session()
{
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https');
    session_name('sanlat');
    session_set_cookie_params(['lifetime' => 0, 'path' => '/', 'secure' => $https, 'httponly' => true, 'samesite' => 'Lax']);
    ini_set('session.use_strict_mode', '1');
    session_start();
}

function csrf()
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(24));
    }
    return '<input type="hidden" name="csrf" value="' . $_SESSION['csrf'] . '">';
}

function check_csrf()
{
    if (empty($_SESSION['csrf']) || !hash_equals($_SESSION['csrf'], post('csrf'))) {
        http_response_code(400);
        exit('This page was open too long. Go back, refresh and try again.');
    }
}

function user()
{
    static $u = false;
    if (SAMPLE) {
        return row('SELECT * FROM users ORDER BY id LIMIT 1');
    }
    if ($u === false) {
        $u = empty($_SESSION['uid']) ? null : row('SELECT * FROM users WHERE id=? AND active=1', [$_SESSION['uid']]);
        // a changed password signs out every other device
        if ($u && !hash_equals(login_mark($u), isset($_SESSION['mark']) ? $_SESSION['mark'] : '')) {
            $u = null;
        }
    }
    return $u;
}

function login_mark($u)
{
    return substr(hash('sha256', $u['password_hash']), 0, 24);
}

function sign_in($u)
{
    session_regenerate_id(true);
    $_SESSION['uid'] = $u['id'];
    $_SESSION['mark'] = login_mark($u);
}

function need_login()
{
    header('Cache-Control: no-store');
    header('X-Robots-Tag: noindex');
    if (!installed() || !val('SELECT COUNT(*) FROM users')) {
        redirect('setup.php');
    }
    if (!user()) {
        redirect('login.php');
    }
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        check_csrf();
    }
}

function is_owner()
{
    return user() && user()['role'] === 'owner';
}

function need_owner()
{
    need_login();
    if (!is_owner()) {
        http_response_code(403);
        admin_top('Owner only', '');
        echo '<p>Only the owner can open this page.</p>';
        admin_end();
        exit;
    }
}

// Slows down password guessing and form spam.
function hit_count($bucket, $seconds)
{
    q('DELETE FROM hits WHERE at_time < ?', [time() - 86400]);
    return (int) val('SELECT COUNT(*) FROM hits WHERE bucket=? AND at_time > ?', [hit_key($bucket), time() - $seconds]);
}

function add_hit($bucket)
{
    insert('hits', ['bucket' => hit_key($bucket), 'at_time' => time()]);
}

function hit_key($bucket)
{
    return hash_hmac('sha256', $bucket, setting('secret'));
}

function client_ip()
{
    return isset($_SERVER['REMOTE_ADDR']) ? $_SERVER['REMOTE_ADDR'] : '';
}
