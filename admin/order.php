<?php
require __DIR__ . '/../app/bootstrap.php';
need_login();
$o = row('SELECT o.*, c.phone, c.name AS customer FROM orders o JOIN customers c ON c.id=o.customer_id WHERE o.id=?', [(int) get('id')]);
if (!$o) {
    redirect('orders.php');
}
$id = (int) $o['id'];
$paid = paid_total($id);
$due = order_due($o, $paid);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if (post('do') === 'status') {
            transaction(function () use ($id) {
                set_order_status($id, post('status'), isset($_POST['back']));
                update('orders', ['courier' => post('courier', 60), 'tracking' => post('tracking', 80)], $id);
            });
            flash('Order updated.');
        } elseif (post('do') === 'pay') {
            $amt = paise(post('amount', 12));
            if (!$amt) {
                throw new SaleError('Enter the amount in rupees.');
            }
            $refund = $due < 0;
            if ($amt > abs($due)) {
                throw new SaleError($refund ? 'You owe only ' . money(-$due) . '.' : 'Only ' . money($due) . ' is due.');
            }
            insert('payments', ['order_id' => $id, 'amount' => $refund ? -$amt : $amt, 'mode' => isset(PAY_MODES[post('mode')]) ? post('mode') : 'cash',
                'paid_on' => clean_date(post('paid_on')) ?: date('Y-m-d'), 'note' => post('note', 120), 'created_at' => now()]);
            flash($refund ? 'Refund recorded.' : 'Payment recorded.');
        } elseif (post('do') === 'address') {
            if (post('ship_name') === '') {
                throw new SaleError('Enter the name for delivery.');
            }
            update('orders', ['ship_name' => post('ship_name', 120), 'ship_address' => post('ship_address', 500), 'ship_city' => post('ship_city', 80), 'ship_pincode' => post('ship_pincode', 10), 'notes' => post('notes', 2000)], $id);
            flash('Saved.');
        }
    } catch (SaleError $x) {
        flash($x->getMessage(), true);
    }
    redirect('order.php?id=' . $id);
}

$items = rows('SELECT * FROM order_items WHERE order_id=? ORDER BY id', [$id]);
$pays = rows('SELECT * FROM payments WHERE order_id=? ORDER BY id', [$id]);
$modes = PAY_MODES;
unset($modes['cod']);

admin_top(order_no($id), 'orders', '<a class="btn btn-line" href="order_print.php?id=' . $id . '" target="_blank" rel="noopener">Print bill</a> <a class="btn" href="' . e(whatsapp($o['phone'], order_message($o, $items, $due))) . '" target="_blank" rel="noopener">Message customer</a>');
?>
<p class="lede"><a href="customer.php?id=<?= (int) $o['customer_id'] ?>"><?= e($o['customer']) ?></a>, <?= e(show_phone($o['phone'])) ?>. Ordered <?= day($o['order_date']) ?>. <?= tag($o['status'], STATUSES) ?></p>
<div class="scroll"><table>
    <thead><tr><th>Item</th><th>Colour</th><th>Size</th><th class="num">Pieces</th><th class="num">Price</th><th class="num">Amount</th></tr></thead>
    <tbody>
    <?php foreach ($items as $i) { ?>
    <tr><td><b><?= e($i['name']) ?></b></td><td><?= e($i['colour']) ?></td><td><?= e($i['size']) ?></td><td class="num"><?= (int) $i['qty'] ?></td><td class="num"><?= money($i['price']) ?></td><td class="num"><?= money($i['qty'] * $i['price']) ?></td></tr>
    <?php } ?>
    </tbody>
    <tfoot>
    <?php if ($o['discount']) { ?><tr><td colspan="5" class="num">Discount</td><td class="num">-<?= money($o['discount']) ?></td></tr><?php } ?>
    <?php if ($o['shipping']) { ?><tr><td colspan="5" class="num">Delivery</td><td class="num"><?= money($o['shipping']) ?></td></tr><?php } ?>
    <tr><td colspan="5" class="num"><b>Total</b></td><td class="num"><b><?= money($o['total']) ?></b></td></tr>
    <tr><td colspan="5" class="num">Paid</td><td class="num"><?= money($paid) ?></td></tr>
    <?php if ($due) { ?><tr class="late"><td colspan="5" class="num"><b><?= $due > 0 ? 'Still to collect' : 'To refund' ?></b></td><td class="num"><b><?= money(abs($due)) ?></b></td></tr><?php } ?>
    </tfoot>
</table></div>

<div class="cols cols-3">
<section>
    <h2>Status</h2>
    <form method="post" class="stack">
        <?= csrf() ?><input type="hidden" name="do" value="status">
        <label class="fld">Order is<select name="status" data-status><?= options(STATUSES, $o['status']) ?></select></label>
        <label class="tick" data-back<?= in_array($o['status'], ['returned', 'cancelled'], true) ? '' : ' hidden' ?>><input type="checkbox" name="back" value="1" checked> Put the pieces back in stock</label>
        <label class="fld">Courier<input name="courier" maxlength="60" value="<?= e($o['courier']) ?>"></label>
        <label class="fld">Tracking number<input name="tracking" maxlength="80" value="<?= e($o['tracking']) ?>"></label>
        <button class="btn">Update order</button>
    </form>
</section>
<section>
    <h2><?= $due < 0 ? 'Refund' : 'Payment' ?></h2>
    <?php if ($pays) { ?><ul class="list"><?php foreach ($pays as $p) { ?><li><span><?= day($p['paid_on']) ?>, <?= e(isset(PAY_MODES[$p['mode']]) ? PAY_MODES[$p['mode']] : $p['mode']) ?><?= $p['note'] !== '' ? ', ' . e($p['note']) : '' ?></span><b><?= money($p['amount']) ?></b></li><?php } ?></ul><?php } ?>
    <?php if ($due) { ?>
    <form method="post" class="stack">
        <?= csrf() ?><input type="hidden" name="do" value="pay">
        <label class="fld">Amount (₹)<input name="amount" inputmode="decimal" required maxlength="12" value="<?= rupees(abs($due)) ?>"></label>
        <label class="fld"><?= $due < 0 ? 'Sent by' : 'Received by' ?><select name="mode"><?= options($modes, $o['pay_mode'] === 'cod' ? 'cash' : $o['pay_mode']) ?></select></label>
        <label class="fld">Date<input name="paid_on" type="date" max="<?= date('Y-m-d') ?>" value="<?= date('Y-m-d') ?>"></label>
        <label class="fld">Reference (optional)<input name="note" maxlength="120"></label>
        <button class="btn"><?= $due < 0 ? 'Record refund' : 'Record payment' ?></button>
    </form>
    <?php } else { ?><p class="soft"><?= $paid ? 'Paid in full.' : 'Nothing to collect.' ?></p><?php } ?>
</section>
<section>
    <h2>Deliver to</h2>
    <form method="post" class="stack">
        <?= csrf() ?><input type="hidden" name="do" value="address">
        <label class="fld">Name<input name="ship_name" required maxlength="120" value="<?= e($o['ship_name']) ?>"></label>
        <label class="fld">Address<textarea name="ship_address" maxlength="500"><?= e($o['ship_address']) ?></textarea></label>
        <div class="grid"><label class="fld">City<input name="ship_city" maxlength="80" value="<?= e($o['ship_city']) ?>"></label>
        <label class="fld">PIN code<input name="ship_pincode" maxlength="10" value="<?= e($o['ship_pincode']) ?>"></label></div>
        <label class="fld">Order notes<textarea name="notes" maxlength="2000"><?= e($o['notes']) ?></textarea></label>
        <button class="btn btn-line">Save address and notes</button>
    </form>
</section>
</div>
<?php admin_end();
