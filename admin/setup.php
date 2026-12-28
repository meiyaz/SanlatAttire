<?php
require __DIR__ . '/../app/bootstrap.php';
// Runs once, to create the tables and the owner login.
if (installed() && val('SELECT COUNT(*) FROM users')) {
    redirect('login.php');
}
$key = isset($CONFIG['setup_key']) ? (string) $CONFIG['setup_key'] : '';
$needKey = PHP_SAPI !== 'cli-server';
$error = $needKey && strlen($key) < 8 ? 'Add a setup_key of at least 8 letters to config.php first, then reload this page.' : '';
$name = post('name', 80);
$login = strtolower(post('username', 60));

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$error) {
    check_csrf();
    $pass = isset($_POST['password']) ? (string) $_POST['password'] : '';
    if ($needKey && !hash_equals($key, post('key'))) {
        sleep(2);
        $error = 'The setup key does not match the one in config.php.';
    } elseif ($name === '' || !preg_match('/^[a-z0-9._-]{3,60}$/', $login)) {
        $error = 'Enter your name, and a login of 3 or more letters or numbers without spaces.';
    } elseif (strlen($pass) < 10) {
        $error = 'Use a password of at least 10 characters.';
    } else {
        install_tables();
        $id = insert('users', ['name' => $name, 'username' => $login, 'password_hash' => password_hash($pass, PASSWORD_DEFAULT), 'role' => 'owner', 'active' => 1, 'created_at' => now()]);
        sign_in(row('SELECT * FROM users WHERE id=?', [$id]));
        flash('Your CRM is ready. Start by adding a product.');
        redirect('products.php');
    }
}
if (!installed()) {
    // views.php reads settings, so make the tables before showing the page on your own PC
    if (!$needKey) {
        install_tables();
    }
}
?><!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex">
<title>Set up Sanlat CRM</title>
<link rel="icon" href="../assets/icon.png"><link rel="stylesheet" href="../assets/base.css"><link rel="stylesheet" href="../assets/admin.css">
</head>
<body class="door">
<main>
    <img src="../assets/mark.png" alt="Sanlat Attire" width="72" height="73">
    <h1>Create the owner login</h1>
    <?php if ($error) { ?><p class="note note-bad" role="alert"><?= e($error) ?></p><?php } ?>
    <form method="post" class="stack">
        <?= csrf() ?>
        <?php if ($needKey) { ?><label class="fld">Setup key from config.php<input name="key" type="password" autocomplete="off" required></label><?php } ?>
        <label class="fld">Your name<input name="name" autocomplete="name" required maxlength="80" value="<?= e($name) ?>"></label>
        <label class="fld">Login name<input name="username" autocomplete="username" autocapitalize="none" required maxlength="60" value="<?= e($login) ?>"></label>
        <label class="fld">Password (10 or more characters)<input name="password" type="password" autocomplete="new-password" required minlength="10"></label>
        <button class="btn">Create login</button>
    </form>
</main>
</body>
</html>
