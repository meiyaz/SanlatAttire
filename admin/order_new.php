<?php
require __DIR__ . '/../app/bootstrap.php';
need_login();
$enq = get('enquiry') ? row('SELECT * FROM enquiries WHERE id=? AND order_id IS NULL', [(int) get('enquiry')]) : null;
$c = get('customer') ? row('SELECT * FROM customers WHERE id=?', [(int) get('customer')]) : null;
if ($enq) {
    $c = row('SELECT * FROM customers WHERE phone=?', [$enq['phone']]);
}
$f = ['phone' => $enq ? $enq['phone'] : '', 'name' => $enq ? $enq['name'] : '', 'address' => '', 'city' => '', 'pincode' => '', 'source' => $enq ? $enq['source'] : 'whatsapp'];
if ($c) {
    foreach (['phone', 'name', 'address', 'city', 'pincode'] as $k) {
        $f[$k] = $c[$k];
    }
}
$o = ['order_date' => date('Y-m-d'), 'pay_mode' => 'cod', 'discount' => '', 'shipping' => '', 'notes' => '', 'paid' => ''];
$lines = [];
if ($enq && $enq['product_id']) {
    $v = row('SELECT v.id, p.price FROM variants v JOIN products p ON p.id=v.product_id WHERE v.product_id=? AND v.size=? AND v.colour=?', [$enq['product_id'], $enq['size'], $enq['colour']]);
    if ($v) {
        $lines[] = [$v['id'], $enq['qty'], rupees($v['price'])];
    }
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($f as $k => $x) {
        $f[$k] = post($k, $k === 'address' ? 500 : 120);
    }
    foreach ($o as $k => $x) {
        $o[$k] = post($k, $k === 'notes' ? 2000 : 20);
    }
    $lines = [];
    $clean = [];
    $ids = isset($_POST['item']) && is_array($_POST['item']) ? $_POST['item'] : [];
    try {
        foreach ($ids as $i => $vid) {
            if (!(int) $vid) {
                continue;
            }
            $qty = isset($_POST['qty'][$i]) ? (int) $_POST['qty'][$i] : 0;
            $pr = isset($_POST['price'][$i]) && is_string($_POST['price'][$i]) ? trim($_POST['price'][$i]) : '';
            $lines[] = [(int) $vid, $qty, $pr];
        }
        foreach ($lines as $l) {
            $price = paise($l[2]);
            if ($price === null || $l[2] === '') {
                throw new SaleError('Check the price of each item.');
            }
            $clean[] = [$l[0], $l[1], $price];
        }
        $money = [];
        foreach (['discount', 'shipping', 'paid'] as $k) {
            $money[$k] = paise($o[$k]);
            if ($money[$k] === null) {
                throw new SaleError('Enter amounts in rupees, like 50 or 49.50.');
            }
        }
        $token = post('token', 40);
        if ($token === '' || !isset($_SESSION['new_order'][$token])) {
            throw new SaleError('This order was already saved, or the page was open too long. Check Orders before saving again.');
        }
        // customer, order, stock and payment are saved together or not at all
        $id = transaction(function () use ($f, $o, $clean, $money, $enq) {
            $cid = save_customer(['name' => $f['name'], 'phone' => $f['phone'], 'address' => $f['address'], 'city' => $f['city'], 'pincode' => $f['pincode'], 'source' => isset(SOURCES[$f['source']]) ? $f['source'] : 'other']);
            $id = create_order($cid, $clean, ['order_date' => clean_date($o['order_date']) ?: date('Y-m-d'), 'pay_mode' => isset(PAY_MODES[$o['pay_mode']]) ? $o['pay_mode'] : 'cod',
                'discount' => $money['discount'], 'shipping' => $money['shipping'], 'notes' => $o['notes'], 'source' => isset(SOURCES[$f['source']]) ? $f['source'] : 'other']);
            if ($money['paid'] > (int) val('SELECT total FROM orders WHERE id=?', [$id])) {
                throw new SaleError('The amount paid is more than the order total.');
            }
            if ($money['paid']) {
                $mode = $o['pay_mode'] === 'cod' ? 'cash' : (isset(PAY_MODES[$o['pay_mode']]) ? $o['pay_mode'] : 'cash');
                insert('payments', ['order_id' => $id, 'amount' => $money['paid'], 'mode' => $mode, 'paid_on' => date('Y-m-d'), 'created_at' => now()]);
            }
            if ($enq) {
                update('enquiries', ['stage' => 'ordered', 'order_id' => $id], $enq['id']);
            }
            return $id;
        });
        unset($_SESSION['new_order'][$token]);
        flash(order_no($id) . ' saved. Send the customer a confirmation below.');
        redirect('order.php?id=' . $id);
    } catch (SaleError $x) {
        $error = $x->getMessage();
    }
}
$token = bin2hex(random_bytes(12));
$_SESSION['new_order'] = array_slice(isset($_SESSION['new_order']) ? $_SESSION['new_order'] : [], -9, null, true) + [$token => 1];

$opts = [];
foreach (rows('SELECT v.*, p.name, p.price FROM variants v JOIN products p ON p.id=v.product_id ORDER BY p.name, v.colour, v.id') as $v) {
    $opts[$v['name']][] = $v;
}
foreach ($opts as &$g) {
    usort($g, function ($a, $b) {
        return strcmp($a['colour'], $b['colour']) ?: size_rank($a['size']) - size_rank($b['size']);
    });
}
unset($g);
$line = function ($l) use ($opts) {
    ?>
    <div class="line">
        <label class="fld">Item<select name="item[]"><option value="">Choose an item</option>
            <?php foreach ($opts as $name => $vs) { ?><optgroup label="<?= e($name) ?>"><?php foreach ($vs as $v) { ?>
            <option value="<?= (int) $v['id'] ?>" data-price="<?= rupees($v['price']) ?>"<?= (int) $v['id'] === (int) $l[0] ? ' selected' : ($v['stock'] < 1 ? ' disabled' : '') ?>><?= e("{$v['name']}, {$v['colour']}, {$v['size']}") ?> (<?= $v['stock'] > 0 ? (int) $v['stock'] . ' left' : 'sold out' ?>)</option>
            <?php } ?></optgroup><?php } ?>
        </select></label>
        <label class="fld">Pieces<input name="qty[]" type="number" min="1" max="500" value="<?= (int) $l[1] ?: 1 ?>"></label>
        <label class="fld">Price each (₹)<input name="price[]" inputmode="decimal" maxlength="12" value="<?= e($l[2]) ?>"></label>
        <button type="button" class="link" data-drop-line>Remove</button>
    </div>
    <?php
};

admin_top('New order', 'orders');
if (!$opts) {
    echo '<p class="pad">Add a product and its stock before making an order. <a href="product.php">Add a product</a></p>';
    admin_end();
    exit;
}
?>
<?php if ($error) { ?><p class="note note-bad" role="alert"><?= e($error) ?></p><?php } ?>
<form method="post" class="order-form" data-order>
    <?= csrf() ?>
    <input type="hidden" name="token" value="<?= $token ?>">
    <section>
        <h2>Customer</h2>
        <div class="grid">
            <label class="fld">Mobile number<input name="phone" type="tel" required maxlength="20" value="<?= e($f['phone']) ?>" data-lookup></label>
            <label class="fld">Name<input name="name" required maxlength="120" value="<?= e($f['name']) ?>"></label>
            <p class="soft wide" data-lookup-note hidden></p>
            <label class="fld wide">Delivery address<textarea name="address" maxlength="500"><?= e($f['address']) ?></textarea></label>
            <label class="fld">City<input name="city" maxlength="80" value="<?= e($f['city']) ?>"></label>
            <label class="fld">PIN code<input name="pincode" inputmode="numeric" maxlength="10" value="<?= e($f['pincode']) ?>"></label>
            <label class="fld">Order came from<select name="source"><?= options(SOURCES, $f['source']) ?></select></label>
            <label class="fld">Order date<input name="order_date" type="date" max="<?= date('Y-m-d') ?>" value="<?= e($o['order_date']) ?>"></label>
        </div>
    </section>
    <section>
        <h2>Items</h2>
        <div data-lines>
        <?php foreach ($lines ?: [[0, 1, '']] as $l) {
            $line($l);
        } ?>
        </div>
        <button type="button" class="link" data-more>Add another item</button>
    </section>
    <section>
        <h2>Payment</h2>
        <div class="grid">
            <label class="fld">Paying by<select name="pay_mode"><?= options(PAY_MODES, $o['pay_mode']) ?></select></label>
            <label class="fld">Paid already (₹)<input name="paid" inputmode="decimal" maxlength="12" value="<?= e($o['paid']) ?>"></label>
            <label class="fld">Discount (₹)<input name="discount" inputmode="decimal" maxlength="12" value="<?= e($o['discount']) ?>"></label>
            <label class="fld">Delivery charge (₹)<input name="shipping" inputmode="decimal" maxlength="12" value="<?= e($o['shipping']) ?>"></label>
            <label class="fld wide">Notes<textarea name="notes" maxlength="2000"><?= e($o['notes']) ?></textarea></label>
        </div>
        <p class="total">Total <output data-total></output></p>
        <button class="btn">Save order</button>
    </section>
</form>
<?php admin_end();
