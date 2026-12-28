<?php
require __DIR__ . '/../app/bootstrap.php';
need_login();
$tabs = ['open' => 'Open'] + STATUSES + ['all' => 'All'];
$tab = isset($tabs[get('status')]) ? get('status') : 'open';
$find = get('find');
$where = $tab === 'open' ? "o.status IN ('new','packed','shipped')" : ($tab === 'all' ? '1=1' : 'o.status=' . db()->quote($tab));
$args = [];
if ($find !== '') {
    $tab = 'all';
    $where = '(c.name LIKE ? OR o.tracking LIKE ?';
    $like = '%' . str_replace(['%', '_'], '', $find) . '%';
    $args = [$like, $like];
    if (preg_match('/^SA-?0*(\d+)$/i', $find, $m)) {
        $where .= ' OR o.id=?';
        $args[] = (int) $m[1];
    }
    $digits = preg_replace('/\D/', '', $find);
    if (strlen($digits) >= 5) {
        $where .= ' OR c.phone LIKE ?';
        $args[] = '%' . $digits . '%';
    }
    $where .= ')';
}
$page = max(1, (int) get('page'));
$total = (int) val("SELECT COUNT(*) FROM orders o JOIN customers c ON c.id=o.customer_id WHERE $where", $args);
$list = rows("SELECT o.*, c.name, c.phone, COALESCE((SELECT SUM(amount) FROM payments p WHERE p.order_id=o.id),0) AS paid,
    (SELECT SUM(qty) FROM order_items i WHERE i.order_id=o.id) AS pcs
    FROM orders o JOIN customers c ON c.id=o.customer_id WHERE $where ORDER BY o.id DESC LIMIT 50 OFFSET " . (($page - 1) * 50), $args);
admin_top('Orders', 'orders', '<a class="btn" href="order_new.php">New order</a>');
?>
<form class="find" role="search"><label class="fld">Find by name, number, order or tracking<input name="find" type="search" value="<?= e($find) ?>"></label><button class="btn btn-line">Find</button></form>
<nav class="tabs" aria-label="Status">
    <?php foreach ($tabs as $k => $l) { ?><a href="?status=<?= $k ?>"<?= $k === $tab ? ' aria-current="true"' : '' ?>><?= $l ?></a><?php } ?>
</nav>
<?php if (!$list) { ?><p class="soft pad"><?= $find !== '' ? 'No order matches that.' : 'No orders here.' ?></p><?php } else { ?>
<div class="scroll"><table>
    <thead><tr><th>Order</th><th>Customer</th><th class="num lite">Pieces</th><th class="num">Total</th><th>Payment</th><th>Status</th></tr></thead>
    <tbody>
    <?php foreach ($list as $o) {
        $due = order_due($o, (int) $o['paid']); ?>
    <tr>
        <td class="nb"><a href="order.php?id=<?= (int) $o['id'] ?>"><b><?= order_no($o['id']) ?></b></a><br><span class="soft"><?= day($o['order_date']) ?></span></td>
        <td><?= e($o['name']) ?><br><span class="soft"><?= e($o['ship_city']) ?></span></td>
        <td class="num lite"><?= (int) $o['pcs'] ?></td><td class="num"><?= money($o['total']) ?></td>
        <td><?= $due > 0 ? '<span class="late">' . money($due) . ' due</span>' : ($due < 0 ? '<span class="late">Refund ' . money(-$due) . '</span>' : 'Paid') ?><span class="lite"><br><span class="soft"><?= e(PAY_MODES[$o['pay_mode']]) ?></span></span></td>
        <td><?= tag($o['status'], STATUSES) ?></td>
    </tr>
    <?php } ?>
    </tbody>
</table></div>
<?= pager($total, 50, $page) ?>
<?php }
admin_end();
