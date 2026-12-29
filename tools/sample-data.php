<?php
// Fills an empty CRM with made-up products and orders, only for trying it out on your own PC.
// Run: php tools/sample-data.php
if (PHP_SAPI !== 'cli' && !defined('SAMPLE')) {
    exit;
}
require_once __DIR__ . '/../app/bootstrap.php';
install_tables();
if (is_mysql()) {
    exit("This is your live database. Sample data is only for the local copy.\n");
}
if (val('SELECT COUNT(*) FROM products')) {
    exit("There is data here already, so nothing was added.\n");
}
mt_srand(7);
$items = [
    ['Sample polo', 'Polos', 59900, 31000, ['Navy', 'Bottle green', 'White']],
    ['Sample round neck tee', 'T-shirts', 39900, 18500, ['Black', 'Maroon', 'Grey']],
    ['Sample oversized tee', 'T-shirts', 54900, 26000, ['Lavender', 'Black', 'Beige']],
    ['Sample henley', 'T-shirts', 49900, 24000, ['Mustard', 'Charcoal']],
    ['Sample joggers', 'Bottoms', 74900, 39000, ['Black', 'Olive']],
    ['Sample shorts', 'Bottoms', 44900, 21000, ['Teal', 'Navy']],
    ['Sample checked shirt', 'Shirts', 89900, 46000, ['Sky blue', 'Wine']],
];
foreach ($items as $n => $i) {
    $pid = insert('products', ['name' => $i[0], 'category' => $i[1], 'fabric' => 'Cotton', 'description' => 'Made-up item for trying out the shop.', 'price' => $i[2], 'cost' => $i[3], 'live' => 1, 'created_at' => now()]);
    foreach ($i[4] as $c) {
        foreach (sizes() as $s) {
            $vid = insert('variants', ['product_id' => $pid, 'size' => $s, 'colour' => $c, 'stock' => 0]);
            move_stock($vid, mt_rand(0, 9) < 2 ? 1 : mt_rand(4, 14), 'Stock added');
        }
    }
}
$names = ['Sample Arun', 'Sample Bala', 'Sample Charan', 'Sample Dinesh', 'Sample Ezhil', 'Sample Farook', 'Sample Gokul', 'Sample Hari', 'Sample Imran'];
$towns = [['Tiruppur', '641601'], ['Coimbatore', '641001'], ['Salem', '636001'], ['Erode', '638001'], ['Chennai', '600001']];
$from = ['whatsapp', 'instagram', 'whatsapp', 'website', 'referral'];
for ($d = 75; $d >= 0; $d -= mt_rand(1, 4)) {
    $k = mt_rand(0, 8);
    $t = $towns[$k % 5];
    $cid = save_customer(['name' => $names[$k], 'phone' => '90000000' . sprintf('%02d', $k + 10), 'city' => $t[0], 'pincode' => $t[1], 'address' => ($k + 1) . ', Sample Street', 'source' => $from[$k % 5]]);
    $lines = [];
    foreach (rows('SELECT v.id, p.price FROM variants v JOIN products p ON p.id=v.product_id WHERE v.stock > 1 ORDER BY (v.id * ' . mt_rand(3, 97) . ') % 101 LIMIT ' . mt_rand(1, 3)) as $v) {
        $lines[] = [$v['id'], mt_rand(1, 2) === 2 && $v['price'] < 50000 ? 2 : 1, (int) $v['price']];
    }
    $id = create_order($cid, $lines, ['order_date' => date('Y-m-d', time() - $d * 86400), 'pay_mode' => mt_rand(0, 2) ? 'cod' : 'upi', 'discount' => mt_rand(0, 4) ? 0 : 5000, 'shipping' => 6000, 'notes' => '', 'source' => $from[$k % 5]]);
    if ($d > 6) {
        set_order_status($id, mt_rand(0, 11) ? 'delivered' : 'returned');
        $o = row('SELECT * FROM orders WHERE id=?', [$id]);
        if ($o['status'] === 'delivered') {
            insert('payments', ['order_id' => $id, 'amount' => $o['total'], 'mode' => $o['pay_mode'] === 'cod' ? 'cash' : 'upi', 'paid_on' => $o['order_date'], 'created_at' => now()]);
        }
    } elseif ($d > 3) {
        set_order_status($id, 'shipped');
    }
}
foreach ([['Sample Jai', 1, 'L', 'Navy', 'new', 0], ['Sample Kumar', 3, 'XL', 'Black', 'talking', -1], ['Sample Logu', 7, 'M', 'Wine', 'new', 0]] as $i => $x) {
    insert('enquiries', ['name' => $x[0], 'phone' => '900000005' . $i, 'source' => 'website', 'product_id' => $x[1], 'size' => $x[2], 'colour' => $x[3], 'qty' => 1, 'message' => '', 'stage' => $x[4], 'follow_up' => date('Y-m-d', time() + $x[5] * 86400), 'created_at' => now()]);
}
echo "Sample data added.\n";
