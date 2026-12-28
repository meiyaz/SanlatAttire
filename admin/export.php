<?php
require __DIR__ . '/../app/bootstrap.php';
need_owner();
$what = get('what');
if ($what === 'customers') {
    $head = ['Name', 'Phone', 'City', 'PIN', 'Address', 'Usual size', 'Came from', 'Added on', 'Notes'];
    $data = rows('SELECT name, phone, city, pincode, address, usual_size, source, SUBSTR(created_at,1,10) d, notes FROM customers ORDER BY name');
} elseif ($what === 'stock') {
    $head = ['Product', 'Type', 'Colour', 'Size', 'In stock', 'Price', 'Cost'];
    $data = rows('SELECT p.name, p.category, v.colour, v.size, v.stock, p.price/100.0 a, p.cost/100.0 b FROM variants v JOIN products p ON p.id=v.product_id ORDER BY p.name, v.colour, v.id');
} else {
    $what = 'orders';
    $m = preg_match('/^20\d\d-(0[1-9]|1[0-2])$/', get('month')) ? get('month') : date('Y-m');
    $head = ['Order', 'Date', 'Customer', 'Phone', 'City', 'Items', 'Subtotal', 'Discount', 'Delivery', 'Total', 'Paid', 'Paying by', 'Status', 'Courier', 'Tracking'];
    $data = [];
    foreach (rows('SELECT o.*, c.name, c.phone FROM orders o JOIN customers c ON c.id=o.customer_id WHERE o.order_date BETWEEN ? AND ? ORDER BY o.id', [$m . '-01', date('Y-m-t', strtotime($m . '-01'))]) as $o) {
        $items = array_map(function ($i) {
            return "{$i['qty']} x {$i['name']} ({$i['colour']}, {$i['size']})";
        }, rows('SELECT * FROM order_items WHERE order_id=?', [$o['id']]));
        $data[] = [order_no($o['id']), $o['order_date'], $o['name'], $o['phone'], $o['ship_city'], implode('; ', $items), $o['subtotal'] / 100, $o['discount'] / 100, $o['shipping'] / 100, $o['total'] / 100,
            paid_total($o['id']) / 100, PAY_MODES[$o['pay_mode']], STATUSES[$o['status']], $o['courier'], $o['tracking']];
    }
}
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="sanlat-' . $what . '-' . date('Y-m-d') . '.csv"');
$f = fopen('php://output', 'w');
fwrite($f, "\xEF\xBB\xBF"); // so Excel reads it as UTF-8
fputcsv($f, $head, ',', '"', '');
foreach ($data as $r) {
    fputcsv($f, array_map(function ($x) {
        // stops Excel running typed-in text as a formula
        return is_string($x) && $x !== '' && strpos("=+-@\t\r", $x[0]) !== false && !is_numeric($x) ? "'" . $x : $x;
    }, array_values($r)), ',', '"', '');
}
