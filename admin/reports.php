<?php
require __DIR__ . '/../app/bootstrap.php';
need_owner();
$m = preg_match('/^20\d\d-(0[1-9]|1[0-2])$/', get('month')) ? get('month') : date('Y-m');
$from = $m . '-01';
$to = date('Y-m-t', strtotime($from));
$in = 'o.status IN ' . LIVE_ORDERS . ' AND o.order_date BETWEEN ? AND ?';
$a = [$from, $to];

$sum = row("SELECT COUNT(*) n, COALESCE(SUM(total),0) t, COALESCE(SUM(discount),0) d, COALESCE(SUM(shipping),0) s FROM orders o WHERE $in", $a);
$it = row("SELECT COALESCE(SUM(i.qty),0) q, COALESCE(SUM(i.qty*i.price),0) sale, COALESCE(SUM(i.qty*i.cost),0) cost, COALESCE(SUM(CASE WHEN i.cost=0 THEN i.qty ELSE 0 END),0) nocost FROM order_items i JOIN orders o ON o.id=i.order_id WHERE $in", $a);
$back = row("SELECT COUNT(*) n, COALESCE(SUM(total),0) t FROM orders o WHERE o.status='returned' AND o.order_date BETWEEN ? AND ?", $a);
$by = function ($cols, $group, $join = '') use ($in, $a) {
    return rows("SELECT $cols, SUM(i.qty) q, SUM(i.qty*i.price) t FROM order_items i JOIN orders o ON o.id=i.order_id $join WHERE $in GROUP BY $group ORDER BY q DESC, t DESC LIMIT 12", $a);
};
$prod = $by('i.name AS k', 'i.name');
$size = $by('i.size AS k', 'i.size');
usort($size, function ($x, $y) {
    return size_rank($x['k']) - size_rank($y['k']);
});
$col = $by('i.colour AS k', 'i.colour');
$src = rows("SELECT o.source AS k, COUNT(*) q, SUM(o.total) t FROM orders o WHERE $in GROUP BY o.source ORDER BY t DESC", $a);
$months = array_reverse(rows("SELECT SUBSTR(o.order_date,1,7) AS k, COUNT(*) q, SUM(o.total) t FROM orders o WHERE o.status IN " . LIVE_ORDERS . " GROUP BY SUBSTR(o.order_date,1,7) ORDER BY k DESC LIMIT 12"));

$bars = function ($list, $what, $name = null, $key = 'q') {
    if (!$list) {
        echo '<p class="soft">Nothing sold this month.</p>';
        return;
    }
    $max = max(1, max(array_column($list, $key)));
    echo '<table class="bars"><tbody>';
    foreach ($list as $r) {
        echo '<tr><th scope="row">' . e($name ? $name($r['k']) : $r['k']) . '</th><td><span class="bar" style="width:' . round(100 * $r[$key] / $max, 1) . '%"></span></td><td class="num">' . (int) $r['q'] . ' ' . ($what === 'orders' && $r['q'] == 1 ? 'order' : $what) . '</td><td class="num">' . money($r['t']) . '</td></tr>';
    }
    echo '</tbody></table>';
};
admin_top('Reports', 'reports');
?>
<form class="find"><label class="fld">Month<input type="month" name="month" value="<?= $m ?>" max="<?= date('Y-m') ?>"></label><button class="btn btn-line">Show</button></form>
<dl class="sums">
    <div><dt>Sales in <?= date('F Y', strtotime($from)) ?></dt><dd><?= money($sum['t']) ?></dd><dd class="soft"><?= (int) $sum['n'] ?> orders, <?= (int) $it['q'] ?> pieces</dd></div>
    <div><dt>Average order</dt><dd><?= money($sum['n'] ? (int) round($sum['t'] / $sum['n'] / 100) * 100 : 0) ?></dd><dd class="soft"><?= money($sum['d']) ?> given as discount</dd></div>
    <div><dt>Profit on clothes</dt><dd><?= money($it['sale'] - $sum['d'] - $it['cost']) ?></dd><dd class="soft"><?= $it['nocost'] ? (int) $it['nocost'] . ' pieces have no cost price, so this is too high' : 'Before courier and other costs' ?></dd></div>
    <div><dt>Returned</dt><dd><?= (int) $back['n'] ?></dd><dd class="soft"><?= money($back['t']) ?>, not counted in sales</dd></div>
</dl>
<div class="cols">
    <section><h2>Best sellers</h2><?php $bars($prod, 'sold'); ?></section>
    <section><h2>Sizes sold</h2><?php $bars($size, 'sold'); ?></section>
    <section><h2>Colours sold</h2><?php $bars($col, 'sold'); ?></section>
    <section><h2>Where orders came from</h2><?php $bars($src, 'orders', function ($k) {
        return isset(SOURCES[$k]) ? SOURCES[$k] : 'Not noted';
    }); ?></section>
    <section><h2>Month by month</h2><?php $bars($months, 'orders', function ($k) {
        return date('M Y', strtotime($k . '-01'));
    }, 't'); ?></section>
    <section><h2>Download for Excel</h2>
        <p class="row"><a class="btn btn-line" href="export.php?what=orders&amp;month=<?= $m ?>">Orders this month</a>
        <a class="btn btn-line" href="export.php?what=customers">All customers</a>
        <a class="btn btn-line" href="export.php?what=stock">Stock now</a></p>
        <p class="soft">These files hold customers’ numbers and addresses. Keep them private.</p>
    </section>
</div>
<?php admin_end();
