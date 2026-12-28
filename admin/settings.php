<?php
require __DIR__ . '/../app/bootstrap.php';
need_owner();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $do = post('do');
    if ($do === 'shop') {
        $wa = clean_phone(post('whatsapp', 20));
        $sizes = array_values(array_unique(array_filter(array_map('trim', explode(',', post('sizes', 200))), 'strlen')));
        if (!$wa) {
            flash('Enter a 10-digit WhatsApp number.', true);
        } elseif (!$sizes || max(array_map('mb_strlen', $sizes)) > 12) {
            flash('List your sizes with commas, like S, M, L, XL.', true);
        } else {
            foreach (['shop_name', 'address', 'email', 'gstin'] as $k) {
                save_setting($k, post($k, 200));
            }
            save_setting('instagram', ltrim(post('instagram', 60), '@'));
            save_setting('facebook', post('facebook', 60));
            save_setting('whatsapp', $wa);
            save_setting('sizes', implode(', ', $sizes));
            save_setting('low_stock', (string) max(0, min(999, (int) post('low_stock'))));
            save_setting('cod', isset($_POST['cod']) ? '1' : '');
            flash('Settings saved.');
        }
    } elseif ($do === 'staff') {
        $login = strtolower(post('username', 60));
        $pass = isset($_POST['password']) ? (string) $_POST['password'] : '';
        if (post('name') === '' || !preg_match('/^[a-z0-9._-]{3,60}$/', $login) || strlen($pass) < 10) {
            flash('Enter a name, a login of 3 or more letters without spaces, and a password of 10 or more characters.', true);
        } elseif (val('SELECT COUNT(*) FROM users WHERE username=?', [$login])) {
            flash('That login name is taken.', true);
        } else {
            insert('users', ['name' => post('name', 80), 'username' => $login, 'password_hash' => password_hash($pass, PASSWORD_DEFAULT), 'role' => 'staff', 'active' => 1, 'created_at' => now()]);
            flash('Staff login added.');
        }
    } elseif ($do === 'toggle') {
        q("UPDATE users SET active = 1 - active WHERE id=? AND role='staff'", [(int) post('id')]);
        flash('Staff login updated.');
    }
    redirect('settings.php');
}
$staff = rows('SELECT * FROM users ORDER BY id');
admin_top('Settings', 'settings');
?>
<div class="cols">
<section>
    <h2>Shop details</h2>
    <form method="post" class="grid">
        <?= csrf() ?><input type="hidden" name="do" value="shop">
        <label class="fld">Shop name<input name="shop_name" required maxlength="80" value="<?= e(setting('shop_name')) ?>"></label>
        <label class="fld">WhatsApp number<input name="whatsapp" type="tel" required value="<?= e(setting('whatsapp')) ?>"></label>
        <label class="fld">Email<input name="email" type="email" value="<?= e(setting('email')) ?>"></label>
        <label class="fld">Address<input name="address" maxlength="200" value="<?= e(setting('address')) ?>"></label>
        <label class="fld">Instagram name<input name="instagram" maxlength="60" value="<?= e(setting('instagram')) ?>"></label>
        <label class="fld">Facebook page ID<input name="facebook" maxlength="60" value="<?= e(setting('facebook')) ?>"></label>
        <label class="fld">Sizes, smallest first<input name="sizes" required maxlength="200" value="<?= e(setting('sizes')) ?>"></label>
        <label class="fld">Warn when a size has this many left<input name="low_stock" type="number" min="0" max="999" value="<?= e(setting('low_stock')) ?>"></label>
        <label class="fld">GSTIN (shows on bills, optional)<input name="gstin" maxlength="20" value="<?= e(setting('gstin')) ?>"></label>
        <label class="tick wide"><input type="checkbox" name="cod" value="1"<?= setting('cod') ? ' checked' : '' ?>> We take cash on delivery</label>
        <button class="btn">Save settings</button>
    </form>
</section>
<section>
    <h2>Logins</h2>
    <ul class="list">
        <?php foreach ($staff as $s) { ?>
        <li><span><b><?= e($s['name']) ?></b><br><span class="soft"><?= e($s['username']) ?>, <?= $s['role'] === 'owner' ? 'owner' : ($s['active'] ? 'staff' : 'staff, turned off') ?></span></span>
        <?php if ($s['role'] === 'staff') { ?><form method="post"><?= csrf() ?><input type="hidden" name="do" value="toggle"><input type="hidden" name="id" value="<?= (int) $s['id'] ?>"><button class="link"><?= $s['active'] ? 'Turn off' : 'Turn on' ?></button></form><?php } ?></li>
        <?php } ?>
    </ul>
    <details class="add">
        <summary>Add a staff login</summary>
        <form method="post" class="stack">
            <?= csrf() ?><input type="hidden" name="do" value="staff">
            <p class="soft">Staff can handle orders, customers and stock. They can’t open reports or settings.</p>
            <label class="fld">Name<input name="name" required maxlength="80"></label>
            <label class="fld">Login name<input name="username" autocapitalize="none" autocomplete="off" required maxlength="60"></label>
            <label class="fld">Password (10 or more characters)<input name="password" type="password" autocomplete="new-password" required minlength="10"></label>
            <button class="btn">Add login</button>
        </form>
    </details>
</section>
</div>
<?php admin_end();
