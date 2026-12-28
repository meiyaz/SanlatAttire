<?php
require __DIR__ . '/../app/bootstrap.php';
need_login();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $new = isset($_POST['new']) ? (string) $_POST['new'] : '';
    if (!password_verify(isset($_POST['old']) ? (string) $_POST['old'] : '', user()['password_hash'])) {
        flash('Your current password is not right.', true);
    } elseif (strlen($new) < 10) {
        flash('Use a new password of at least 10 characters.', true);
    } else {
        update('users', ['password_hash' => password_hash($new, PASSWORD_DEFAULT)], user()['id']);
        sign_in(row('SELECT * FROM users WHERE id=?', [user()['id']]));
        flash('Password changed. Other devices are signed out.');
    }
    redirect('account.php');
}
admin_top('My login', '');
?>
<form method="post" class="stack narrow">
    <?= csrf() ?>
    <p>Signed in as <b><?= e(user()['name']) ?></b> (<?= e(user()['username']) ?>).</p>
    <label class="fld">Current password<input name="old" type="password" autocomplete="current-password" required></label>
    <label class="fld">New password (10 or more characters)<input name="new" type="password" autocomplete="new-password" required minlength="10"></label>
    <button class="btn">Change password</button>
</form>
<?php admin_end();
