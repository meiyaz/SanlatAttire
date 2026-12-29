<?php
require __DIR__ . '/../app/bootstrap.php';
need_login();
$c = row('SELECT * FROM customers WHERE id=?', [(int) get('id')]);
if (!$c) {
    redirect('customers.php');
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $phone = clean_phone(post('phone', 20));
    if (post('name') === '' || !$phone) {
        flash('Enter a name and a 10-digit mobile number.', true);
    } elseif (val('SELECT COUNT(*) FROM customers WHERE phone=? AND id<>?', [$phone, $c['id']])) {
        flash('Another customer already has that number.', true);
    } else {
        update('customers', ['name' => post('name', 120), 'phone' => $phone, 'city' => post('city', 80), 'pincode' => post('pincode', 10), 'address' => post('address', 500),
            'usual_size' => post('usual_size', 12), 'source' => isset(SOURCES[post('source')]) ? post('source') : '', 'notes' => post('notes', 3000)], $c['id']);
        flash('Saved.');
    }
    redirect('customer.php?id=' . $c['id']);
}
$orders = rows('SELECT * FROM orders WHERE customer_id=? ORDER BY id DESC', [$c['id']]);
$live = array_filter($orders, function ($o) {
    return !in_array($o['status'], ['returned', 'cancelled'], true);
});
$fav = rows("SELECT i.size, SUM(i.qty) n FROM order_items i JOIN orders o ON o.id=i.order_id WHERE o.customer_id=? AND o.status IN " . LIVE_ORDERS . " GROUP BY i.size ORDER BY n DESC", [$c['id']]);

admin_top($c['name'], 'customers', '<a class="btn" href="order_new.php?customer=' . (int) $c['id'] . '">New order</a>');
?>
<dl class="sums">
    <div><dt>Spent</dt><dd><?= money(array_sum(array_column($live, 'total'))) ?></dd></div>
    <div><dt>Orders</dt><dd><?= count($live) ?></dd></div>
    <?php if ($fav) { ?><div><dt>Buys most in</dt><dd><?= e($fav[0]['size']) ?></dd></div><?php } ?>
</dl>
<div class="cols">
<section>
    <h2>Orders</h2>
    <?php if (!$orders) { ?><p class="soft">No orders yet.</p><?php } ?>
    <ul class="list">
        <?php foreach ($orders as $o) { ?>
        <li><a href="order.php?id=<?= (int) $o['id'] ?>"><b><?= order_no($o['id']) ?></b><span><?= day($o['order_date']) ?>, <?= money($o['total']) ?></span></a><?= tag($o['status'], STATUSES) ?></li>
        <?php } ?>
    </ul>
    <p class="row"><a class="btn btn-line" href="<?= e(whatsapp($c['phone'], 'Hi ' . $c['name'] . ', ')) ?>" target="_blank" rel="noopener">WhatsApp</a>
    <a class="btn btn-line" href="<?= SAMPLE ? '#' : 'tel:' . e($c['phone']) ?>">Call</a></p>
</section>
<section>
    <h2>Details</h2>
    <form method="post" class="grid">
        <?= csrf() ?>
        <label class="fld">Name<input name="name" required maxlength="120" value="<?= e($c['name']) ?>"></label>
        <label class="fld">Mobile number<input name="phone" type="tel" required maxlength="20" value="<?= e($c['phone']) ?>"></label>
        <label class="fld wide">Address<textarea name="address" maxlength="500"><?= e($c['address']) ?></textarea></label>
        <label class="fld">City<input name="city" maxlength="80" value="<?= e($c['city']) ?>"></label>
        <label class="fld">PIN code<input name="pincode" inputmode="numeric" maxlength="10" value="<?= e($c['pincode']) ?>"></label>
        <label class="fld">Usual size<input name="usual_size" maxlength="12" value="<?= e($c['usual_size']) ?>"></label>
        <label class="fld">Came from<select name="source"><?= options(['' => ''] + SOURCES, $c['source']) ?></select></label>
        <label class="fld wide">Notes<textarea name="notes" maxlength="3000"><?= e($c['notes']) ?></textarea></label>
        <button class="btn">Save details</button>
    </form>
</section>
</div>
<?php admin_end();
