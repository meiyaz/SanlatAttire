<?php
require __DIR__ . '/../app/bootstrap.php';
need_login();
$list = rows("SELECT p.*, (SELECT COALESCE(SUM(stock),0) FROM variants v WHERE v.product_id=p.id) AS stock,
    (SELECT COALESCE(SUM(i.qty),0) FROM order_items i JOIN variants v ON v.id=i.variant_id JOIN orders o ON o.id=i.order_id WHERE v.product_id=p.id AND o.status IN " . LIVE_ORDERS . ") AS sold
    FROM products p ORDER BY p.live DESC, p.id DESC");
$first = [];
foreach (rows('SELECT product_id, colour FROM variants ORDER BY id DESC') as $v) {
    $first[$v['product_id']] = $v['colour'];
}
admin_top('Products', 'products', '<a class="btn" href="product.php">Add a product</a>');
if (!$list) { ?>
<p class="pad">Add your first product with its sizes, colours and stock. It shows in the shop once you tick “Show in the shop”.</p>
<?php } else { ?>
<div class="scroll"><table>
    <thead><tr><th colspan="2">Product</th><th>Type</th><th class="num">Price</th><th class="num">In stock</th><th class="num">Sold</th><th>Shop</th></tr></thead>
    <tbody>
    <?php foreach ($list as $p) { ?>
    <tr>
        <td class="thumb"><?= photo_html($p, isset($first[$p['id']]) ? $first[$p['id']] : '', '../') ?></td>
        <td><a href="product.php?id=<?= (int) $p['id'] ?>"><b><?= e($p['name']) ?></b></a></td>
        <td><?= e($p['category']) ?></td><td class="num"><?= money($p['price']) ?></td>
        <td class="num<?= $p['stock'] ? '' : ' late' ?>"><?= (int) $p['stock'] ?></td><td class="num"><?= (int) $p['sold'] ?></td>
        <td><?= $p['live'] ? 'Showing' : '<span class="soft">Hidden</span>' ?></td>
    </tr>
    <?php } ?>
    </tbody>
</table></div>
<?php }
admin_end();
