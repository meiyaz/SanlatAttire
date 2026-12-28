<?php
require __DIR__ . '/../app/bootstrap.php';
header('Cache-Control: no-store');
if (!installed() || !val('SELECT COUNT(*) FROM users')) {
    redirect('setup.php');
}
if (user()) {
    redirect('index.php');
}
$error = '';
$login = strtolower(post('username', 60));
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $pass = isset($_POST['password']) ? (string) $_POST['password'] : '';
    if (hit_count('login' . $login, 900) >= 6 || hit_count('loginip' . client_ip(), 900) >= 25) {
        $error = 'Too many wrong tries. Wait 15 minutes and try again.';
    } else {
        $u = row('SELECT * FROM users WHERE username=? AND active=1', [$login]);
        // checks a dummy when there is no such login, so both cases take the same time
        $ok = password_verify($pass, $u ? $u['password_hash'] : '$2y$10$i7E/7aixtgOOCbGOONJn6eAlJeGnf0hJ6Spc5caflEFj/9MEw7sp2');
        if ($u && $ok) {
            sign_in($u);
            redirect('index.php');
        }
        add_hit('login' . $login);
        add_hit('loginip' . client_ip());
        $error = 'That login and password don’t match.';
    }
}
?><!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex">
<title>Sign in – Sanlat CRM</title>
<link rel="icon" href="../assets/icon.png"><link rel="stylesheet" href="../assets/base.css"><link rel="stylesheet" href="../assets/admin.css">
</head>
<body class="door">
<main>
    <img src="../assets/mark.png" alt="Sanlat Attire" width="72" height="73">
    <h1>Sign in to the CRM</h1>
    <?php if ($error) { ?><p class="note note-bad" role="alert"><?= e($error) ?></p><?php } ?>
    <form method="post" class="stack">
        <?= csrf() ?>
        <label class="fld">Login name<input name="username" autocomplete="username" autocapitalize="none" required value="<?= e($login) ?>"></label>
        <label class="fld">Password<input name="password" type="password" autocomplete="current-password" required></label>
        <button class="btn">Sign in</button>
    </form>
</main>
</body>
</html>
