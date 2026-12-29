<?php
require __DIR__ . '/../app/bootstrap.php';
need_login();
$q = row('SELECT e.*, p.name AS product, p.price FROM enquiries e LEFT JOIN products p ON p.id=e.product_id WHERE e.id=?', [(int) get('id')]);
if (!$q) {
    redirect('enquiries.php');
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $stage = isset(STAGES[post('stage')]) ? post('stage') : $q['stage'];
    update('enquiries', ['stage' => $stage, 'follow_up' => clean_date(post('follow_up')), 'notes' => post('notes', 3000)], $q['id']);
    flash('Saved.');
    redirect('enquiry.php?id=' . $q['id']);
}
$c = row('SELECT * FROM customers WHERE phone=?', [$q['phone']]);
$text = 'Hi ' . $q['name'] . ', thanks for asking about ' . ($q['product'] ? "{$q['product']} ({$q['colour']}, {$q['size']})" : setting('shop_name')) . '. ';

admin_top($q['name'], 'enquiries', $q['order_id'] ? '<a class="btn" href="order.php?id=' . (int) $q['order_id'] . '">Open ' . order_no($q['order_id']) . '</a>'
    : '<a class="btn" href="order_new.php?enquiry=' . (int) $q['id'] . '">Make an order</a>');
?>
<div class="cols">
<section>
    <h2>What they want</h2>
    <?php if ($q['product']) { ?><p><?= (int) $q['qty'] ?> x <b><?= e($q['product']) ?></b>, <?= e($q['colour']) ?>, <?= e($q['size']) ?> at <?= money($q['price']) ?></p><?php } ?>
    <?php if ($q['message']) { ?><p><?= nl2br(e($q['message'])) ?></p><?php } ?>
    <p class="soft">Asked on <?= day($q['created_at']) ?><?= isset(SOURCES[$q['source']]) ? ', from ' . SOURCES[$q['source']] : '' ?></p>
    <p class="row"><a class="btn btn-line" href="<?= e(whatsapp($q['phone'], $text)) ?>" target="_blank" rel="noopener">Reply on WhatsApp</a>
    <a class="btn btn-line" href="<?= SAMPLE ? '#' : 'tel:' . e($q['phone']) ?>">Call <?= e(show_phone($q['phone'])) ?></a></p>
    <?php if ($c) { ?><p>Already a customer: <a href="customer.php?id=<?= (int) $c['id'] ?>"><?= e($c['name']) ?></a></p><?php } ?>
</section>
<section>
    <h2>Follow-up</h2>
    <form method="post" class="stack">
        <?= csrf() ?>
        <label class="fld">Stage<select name="stage"><?= options(STAGES, $q['stage']) ?></select></label>
        <label class="fld">Follow up on<input name="follow_up" type="date" value="<?= e($q['follow_up']) ?>"></label>
        <label class="fld">Notes<textarea name="notes" maxlength="3000"><?= e($q['notes']) ?></textarea></label>
        <button class="btn">Save</button>
    </form>
</section>
</div>
<?php admin_end();
