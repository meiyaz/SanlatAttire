<?php
require __DIR__ . '/../app/bootstrap.php';
need_login();
$o = row('SELECT o.*, c.phone FROM orders o JOIN customers c ON c.id=o.customer_id WHERE o.id=?', [(int) get('id')]);
if (!$o) {
    redirect('orders.php');
}
$items = rows('SELECT * FROM order_items WHERE order_id=? ORDER BY id', [$o['id']]);
$paid = paid_total($o['id']);
$due = order_due($o, $paid);
?><!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex">
<title>Bill <?= order_no($o['id']) ?></title>
<link rel="icon" href="../assets/icon.png"><link rel="stylesheet" href="../assets/base.css"><link rel="stylesheet" href="../assets/admin.css">
</head>
<body class="bill">
<button class="btn no-print" data-print>Print</button>
<header>
    <img src="../assets/mark.png" alt="" width="60" height="61">
    <div><h1><?= e(setting('shop_name')) ?></h1><p><?= e(setting('address')) ?><br><?= e(show_phone(setting('whatsapp'))) ?>, <?= e(setting('email')) ?><?= setting('gstin') ? '<br>GSTIN ' . e(setting('gstin')) : '' ?></p></div>
    <p class="bill-no"><b><?= order_no($o['id']) ?></b><br><?= date('j M Y', strtotime($o['order_date'])) ?></p>
</header>
<section class="to"><p>Deliver to</p><p><b><?= e($o['ship_name']) ?></b><br><?= $o['ship_address'] ? nl2br(e($o['ship_address'])) . '<br>' : '' ?><?= e(trim($o['ship_city'] . ' ' . $o['ship_pincode'])) ?><br><?= e(show_phone($o['phone'])) ?></p></section>
<table>
    <thead><tr><th>Item</th><th class="num">Pieces</th><th class="num">Price</th><th class="num">Amount</th></tr></thead>
    <tbody><?php foreach ($items as $i) { ?><tr><td><?= e($i['name']) ?><br><span class="soft"><?= e($i['colour']) ?>, <?= e($i['size']) ?></span></td><td class="num"><?= (int) $i['qty'] ?></td><td class="num"><?= money($i['price']) ?></td><td class="num"><?= money($i['qty'] * $i['price']) ?></td></tr><?php } ?></tbody>
    <tfoot>
        <?php if ($o['discount']) { ?><tr><td colspan="3" class="num">Discount</td><td class="num">-<?= money($o['discount']) ?></td></tr><?php } ?>
        <?php if ($o['shipping']) { ?><tr><td colspan="3" class="num">Delivery</td><td class="num"><?= money($o['shipping']) ?></td></tr><?php } ?>
        <tr><td colspan="3" class="num"><b>Total</b></td><td class="num"><b><?= money($o['total']) ?></b></td></tr>
        <?php if ($paid) { ?><tr><td colspan="3" class="num">Paid</td><td class="num"><?= money($paid) ?></td></tr><?php } ?>
    </tfoot>
</table>
<?php if ($due > 0) { ?><p class="collect"><?= $o['pay_mode'] === 'cod' ? 'Cash to collect on delivery' : 'Balance due' ?>: <b><?= money($due) ?></b></p><?php } ?>
<script src="../assets/admin.js"></script>
</body>
</html>
