<?php
require __DIR__ . '/../app/bootstrap.php';
need_login();
$today = date('Y-m-d');
$live = LIVE_ORDERS;

$month = row("SELECT COUNT(*) n, COALESCE(SUM(total),0) t FROM orders WHERE status IN $live AND order_date BETWEEN ? AND ?", [date('Y-m-01'), $today]);
$day = row("SELECT COUNT(*) n, COALESCE(SUM(total),0) t FROM orders WHERE status IN $live AND order_date = ?", [$today]);
$due = rows("SELECT * FROM (SELECT o.*, c.name, c.phone, o.total - COALESCE((SELECT SUM(amount) FROM payments p WHERE p.order_id=o.id),0) AS due
    FROM orders o JOIN customers c ON c.id=o.customer_id WHERE o.status IN $live) x WHERE due > 0 ORDER BY order_date, id");
$collect = array_sum(array_column($due, 'due'));
$pack = rows("SELECT o.*, c.name, c.phone FROM orders o JOIN customers c ON c.id=o.customer_id WHERE o.status IN ('new','packed') ORDER BY o.order_date, o.id LIMIT 12");
$follow = rows("SELECT e.*, p.name AS product FROM enquiries e LEFT JOIN products p ON p.id=e.product_id
    WHERE e.stage IN ('new','talking') AND e.follow_up <= ? ORDER BY e.follow_up, e.id LIMIT 12", [$today]);
$low = rows('SELECT v.*, p.name FROM variants v JOIN products p ON p.id=v.product_id WHERE p.live=1 AND v.stock <= ? ORDER BY v.stock, p.name LIMIT 12', [(int) setting('low_stock')]);

admin_top('Today', 'index', '<a class="btn" href="order_new.php">New order</a>');
?>
<dl class="sums">
    <div><dt>Sold today</dt><dd><?= money($day['t']) ?></dd><dd class="soft"><?= (int) $day['n'] ?> order<?= $day['n'] == 1 ? '' : 's' ?></dd></div>
    <div><dt>Sold in <?= date('F') ?></dt><dd><?= money($month['t']) ?></dd><dd class="soft"><?= (int) $month['n'] ?> order<?= $month['n'] == 1 ? '' : 's' ?></dd></div>
    <div><dt>Still to collect</dt><dd><?= money($collect) ?></dd><dd class="soft"><?= count($due) ?> order<?= count($due) === 1 ? '' : 's' ?></dd></div>
</dl>

<div class="cols">
<section>
    <h2>Reply to these people</h2>
    <?php if (!$follow) { ?><p class="soft">No follow-ups due. New requests from the shop show up here.</p><?php } else { ?>
    <ul class="list">
        <?php foreach ($follow as $f) { ?>
        <li><a href="enquiry.php?id=<?= (int) $f['id'] ?>"><b><?= e($f['name']) ?></b><span><?= e($f['product'] ? "{$f['qty']} x {$f['product']}, {$f['colour']}, {$f['size']}" : mb_strimwidth((string) $f['message'], 0, 60, '…')) ?></span></a>
        <span class="<?= $f['follow_up'] < $today ? 'late' : 'soft' ?>"><?= $f['follow_up'] < $today ? 'Due ' . day($f['follow_up']) : 'Today' ?></span></li>
        <?php } ?>
    </ul>
    <?php } ?>
</section>
<section>
    <h2>Pack and send</h2>
    <?php if (!$pack) { ?><p class="soft">Nothing waiting to go out.</p><?php } else { ?>
    <ul class="list">
        <?php foreach ($pack as $o) { ?>
        <li><a href="order.php?id=<?= (int) $o['id'] ?>"><b><?= e($o['name']) ?></b><span><?= order_no($o['id']) ?>, <?= day($o['order_date']) ?>, <?= money($o['total']) ?></span></a><?= tag($o['status'], STATUSES) ?></li>
        <?php } ?>
    </ul>
    <?php } ?>
</section>
<section>
    <h2>Money to collect</h2>
    <?php if (!$due) { ?><p class="soft">Every order is paid.</p><?php } else { ?>
    <ul class="list">
        <?php foreach (array_slice($due, 0, 12) as $o) { ?>
        <li><a href="order.php?id=<?= (int) $o['id'] ?>"><b><?= e($o['name']) ?></b><span><?= order_no($o['id']) ?>, <?= e(PAY_MODES[$o['pay_mode']]) ?></span></a><b><?= money($o['due']) ?></b></li>
        <?php } ?>
    </ul>
    <?php } ?>
</section>
<section>
    <h2>Running low</h2>
    <?php if (!$low) { ?><p class="soft">No size is at <?= (int) setting('low_stock') ?> pieces or fewer.</p><?php } else { ?>
    <ul class="list">
        <?php foreach ($low as $v) { ?>
        <li><a href="product.php?id=<?= (int) $v['product_id'] ?>"><b><?= e($v['name']) ?></b><span><?= e($v['colour']) ?>, <?= e($v['size']) ?></span></a><span class="<?= $v['stock'] ? '' : 'late' ?>"><?= $v['stock'] ? (int) $v['stock'] . ' left' : 'Sold out' ?></span></li>
        <?php } ?>
    </ul>
    <?php } ?>
</section>
</div>
<?php admin_end();
