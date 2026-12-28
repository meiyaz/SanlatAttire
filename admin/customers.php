<?php
require __DIR__ . '/../app/bootstrap.php';
need_login();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $id = save_customer(['name' => post('name', 120), 'phone' => post('phone', 20), 'city' => post('city', 80), 'source' => isset(SOURCES[post('source')]) ? post('source') : 'other']);
        redirect('customer.php?id=' . $id);
    } catch (SaleError $x) {
        flash($x->getMessage(), true);
        redirect('customers.php');
    }
}
$find = get('find');
$digits = preg_replace('/\D/', '', $find);
$where = '1=1';
$args = [];
if ($find !== '') {
    $like = '%' . str_replace(['%', '_'], '', $find) . '%';
    $where = '(c.name LIKE ? OR c.city LIKE ?' . (strlen($digits) >= 3 ? ' OR c.phone LIKE ?' : '') . ')';
    $args = strlen($digits) >= 3 ? [$like, $like, '%' . $digits . '%'] : [$like, $like];
}
$page = max(1, (int) get('page'));
$total = (int) val("SELECT COUNT(*) FROM customers c WHERE $where", $args);
$live = LIVE_ORDERS;
$list = rows("SELECT c.*, (SELECT COUNT(*) FROM orders o WHERE o.customer_id=c.id AND o.status IN $live) AS n,
    (SELECT COALESCE(SUM(total),0) FROM orders o WHERE o.customer_id=c.id AND o.status IN $live) AS spent,
    (SELECT MAX(order_date) FROM orders o WHERE o.customer_id=c.id AND o.status IN $live) AS last_on
    FROM customers c WHERE $where ORDER BY c.id DESC LIMIT 50 OFFSET " . (($page - 1) * 50), $args);
admin_top('Customers', 'customers');
?>
<form class="find" role="search"><label class="fld">Find by name, number or city<input name="find" type="search" value="<?= e($find) ?>"></label><button class="btn btn-line">Find</button></form>
<details class="add">
    <summary>Add a customer</summary>
    <form method="post" class="grid">
        <?= csrf() ?>
        <label class="fld">Name<input name="name" required maxlength="120"></label>
        <label class="fld">Mobile number<input name="phone" type="tel" required maxlength="20"></label>
        <label class="fld">City<input name="city" maxlength="80"></label>
        <label class="fld">Came from<select name="source"><?= options(SOURCES, 'whatsapp') ?></select></label>
        <button class="btn">Add customer</button>
    </form>
</details>
<?php if (!$list) { ?><p class="soft pad"><?= $find !== '' ? 'No customer matches that.' : 'No customers yet. They are added on their own when you save an order.' ?></p><?php } else { ?>
<div class="scroll"><table>
    <thead><tr><th>Name</th><th>City</th><th>Usual size</th><th class="num">Orders</th><th class="num">Spent</th><th>Last order</th></tr></thead>
    <tbody>
    <?php foreach ($list as $c) { ?>
    <tr>
        <td><a href="customer.php?id=<?= (int) $c['id'] ?>"><b><?= e($c['name']) ?></b></a><br><span class="soft"><?= e(show_phone($c['phone'])) ?></span></td>
        <td><?= e($c['city']) ?></td><td><?= e($c['usual_size']) ?></td>
        <td class="num"><?= (int) $c['n'] ?></td><td class="num"><?= money($c['spent']) ?></td><td><?= e(day($c['last_on'])) ?></td>
    </tr>
    <?php } ?>
    </tbody>
</table></div>
<?= pager($total, 50, $page) ?>
<?php }
admin_end();
