<?php
require __DIR__ . '/app/bootstrap.php';
if (!installed()) {
    redirect('admin/setup.php');
}

$size = get('size', 12);
$size = in_array($size, sizes(), true) ? $size : '';
$cat = get('type', 60);

$products = rows('SELECT * FROM products WHERE live=1 ORDER BY id DESC');
$stock = [];
foreach (rows('SELECT v.* FROM variants v JOIN products p ON p.id=v.product_id WHERE p.live=1 ORDER BY v.id') as $v) {
    $stock[$v['product_id']][] = $v;
}
$cats = array_values(array_unique(array_filter(array_column($products, 'category'), 'strlen')));
$cat = in_array($cat, $cats, true) ? $cat : '';

$show = [];
foreach ($products as $p) {
    $have = [];
    $colours = [];
    foreach (isset($stock[$p['id']]) ? $stock[$p['id']] : [] as $v) {
        $have[$v['size']] = (isset($have[$v['size']]) ? $have[$v['size']] : 0) + $v['stock'];
        if ($v['stock'] > 0 && (!$size || $v['size'] === $size)) {
            $colours[$v['colour']] = true;
        }
    }
    if (($cat && $p['category'] !== $cat) || ($size && empty($have[$size]))) {
        continue;
    }
    uksort($have, function ($a, $b) {
        return size_rank($a) - size_rank($b);
    });
    $p['have'] = $have;
    $p['colours'] = array_keys($colours);
    $show[] = $p;
}
$link = function ($s, $c) {
    $a = array_filter(['size' => $s, 'type' => $c], 'strlen');
    return './' . ($a ? '?' . e(http_build_query($a)) : '') . '#shop';
};
$sizes = sizes();

shop_top('Sanlat Attire – menswear from Tiruppur', 'Menswear from Tiruppur. Pick your size, see what is in stock and order on WhatsApp.');
?>
<section class="hero">
    <h1>What’s your size?</h1>
    <p>Tap it to see what’s in stock.</p>
</section>
<nav class="tape" aria-label="Choose a size">
    <?php foreach ($sizes as $i => $s) {
        // letters get wider as the size goes up
        $w = 62 + (count($sizes) > 1 ? 63 * $i / (count($sizes) - 1) : 30);
        ?>
    <a href="<?= $link($s === $size ? '' : $s, $cat) ?>" style="font-stretch:<?= round($w) ?>%"<?= $s === $size ? ' aria-current="true"' : '' ?>><?= e($s) ?></a>
    <?php } ?>
</nav>

<section class="shop" id="shop">
    <?php if (!$products) { ?>
    <div class="empty">
        <h2>The new collection isn’t up yet</h2>
        <p>Message us on WhatsApp and we’ll send photos of what’s ready in your size.</p>
        <a class="btn" href="<?= e(whatsapp(setting('whatsapp'), 'Hi, what do you have in stock?')) ?>">Ask on WhatsApp</a>
    </div>
    <?php } else { ?>
    <div class="shop-head">
        <h2><?= $size ? 'In stock in ' . e($size) : 'In the shop now' ?></h2>
        <?php if (count($cats) > 1) { ?>
        <p class="kinds">
            <a href="<?= $link($size, '') ?>"<?= $cat === '' ? ' aria-current="true"' : '' ?>>All</a>
            <?php foreach ($cats as $c) { ?><a href="<?= $link($size, $c) ?>"<?= $c === $cat ? ' aria-current="true"' : '' ?>><?= e($c) ?></a><?php } ?>
        </p>
        <?php } ?>
    </div>
    <?php if (!$show) { ?>
    <div class="empty">
        <p>Nothing in <?= e($size ?: $cat) ?> right now. Ask us, as more may be on the way.</p>
        <a class="btn" href="<?= e(whatsapp(setting('whatsapp'), 'Hi, do you have anything in ' . trim($size . ' ' . $cat) . '?')) ?>">Ask on WhatsApp</a>
    </div>
    <?php } ?>
    <ul class="rail">
        <?php foreach ($show as $p) { ?>
        <li>
            <a href="product.php?id=<?= (int) $p['id'] ?><?= $size ? '&amp;size=' . e(rawurlencode($size)) : '' ?>">
                <span class="pic"><?= photo_html($p, $p['colours'] ? $p['colours'][0] : '') ?></span>
                <span class="nm"><?= e($p['name']) ?></span>
                <span class="pr"><?= money($p['price']) ?></span>
                <span class="sz"><?php foreach ($p['have'] as $s => $n) {
                    echo $n > 0 ? '<b>' . e($s) . '</b> ' : '<s>' . e($s) . '<span class="sr"> sold out</span></s> ';
                } ?></span>
            </a>
        </li>
        <?php } ?>
    </ul>
    <?php } ?>
</section>

<section class="how">
    <h2>How ordering works</h2>
    <ol>
        <li>Pick a size and colour, and send us the order on WhatsApp.</li>
        <li>We reply to confirm the stock, the delivery charge and the date.</li>
        <li><?= setting('cod') ? 'Pay in cash when it reaches you.' : 'Pay the way we agree on WhatsApp, and we send it out.' ?></li>
    </ol>
</section>
<?php shop_end();
