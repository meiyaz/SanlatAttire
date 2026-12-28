<?php
require __DIR__ . '/app/bootstrap.php';
if (!installed()) {
    redirect('./');
}

$p = row('SELECT * FROM products WHERE id=? AND live=1', [(int) get('id')]);
if (!$p) {
    http_response_code(404);
    shop_top('Not found – Sanlat Attire');
    echo '<div class="empty"><h1>This one is no longer in the shop</h1><p><a class="btn" href="./#shop">See what’s in stock</a></p></div>';
    shop_end();
    exit;
}
$vars = rows('SELECT * FROM variants WHERE product_id=? ORDER BY id', [$p['id']]);
$sizes = array_values(array_unique(array_column($vars, 'size')));
usort($sizes, function ($a, $b) {
    return size_rank($a) - size_rank($b);
});
$colours = array_values(array_unique(array_column($vars, 'colour')));
$left = [];
foreach ($vars as $v) {
    $left[$v['size']][$v['colour']] = (int) $v['stock'];
}
$any = array_sum(array_column($vars, 'stock')) > 0;

$f = ['name' => '', 'phone' => '', 'size' => get('size', 12), 'colour' => '', 'qty' => '1', 'message' => ''];
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    foreach ($f as $k => $x) {
        $f[$k] = post($k, $k === 'message' ? 500 : 80);
    }
    $phone = clean_phone($f['phone']);
    $qty = (int) $f['qty'];
    if (post('website') !== '') {
        redirect('./'); // hidden box that only spam bots fill in
    } elseif (!isset($left[$f['size']][$f['colour']])) {
        $error = 'Choose a size and a colour.';
    } elseif ($qty < 1 || $qty > 50) {
        $error = 'Choose how many pieces, from 1 to 50.';
    } elseif ($f['name'] === '') {
        $error = 'Enter your name.';
    } elseif (!$phone) {
        $error = 'Enter a 10-digit mobile number so we can reply.';
    } elseif (hit_count('ask' . client_ip(), 3600) >= 10) {
        $error = 'That’s a lot of requests in one hour. Please message us on WhatsApp instead.';
    } else {
        add_hit('ask' . client_ip());
        insert('enquiries', ['name' => $f['name'], 'phone' => $phone, 'source' => 'website', 'product_id' => $p['id'], 'size' => $f['size'], 'colour' => $f['colour'],
            'qty' => $qty, 'message' => $f['message'], 'stage' => 'new', 'follow_up' => date('Y-m-d'), 'created_at' => now()]);
        $_SESSION['asked'] = "Hi, I'd like to order:\n$qty x {$p['name']}, {$f['colour']}, {$f['size']}\n\nName: {$f['name']}\nPhone: " . show_phone($phone) . ($f['message'] ? "\n{$f['message']}" : '');
        redirect('thanks.php');
    }
}

shop_top($p['name'] . ' – Sanlat Attire', $p['description']);
?>
<article class="item">
    <div class="item-pic"><?= photo_html($p, $f['colour'] ?: ($colours ? $colours[0] : '')) ?></div>
    <div class="item-main">
        <h1><?= e($p['name']) ?></h1>
        <p class="item-price"><?= money($p['price']) ?></p>
        <?php if ($p['description']) { ?><p><?= nl2br(e($p['description'])) ?></p><?php } ?>
        <?php if ($p['fabric']) { ?><p class="soft">Fabric: <?= e($p['fabric']) ?></p><?php } ?>

        <?php if (!$any) { ?>
        <p class="note">Sold out for now.</p>
        <a class="btn" href="<?= e(whatsapp(setting('whatsapp'), 'Hi, will ' . $p['name'] . ' be back in stock?')) ?>">Ask when it’s back</a>
        <?php } else { ?>
        <form method="post" class="ask" data-left="<?= e(json_encode($left)) ?>">
            <?= csrf() ?>
            <?php if ($error) { ?><p class="note note-bad" role="alert"><?= e($error) ?></p><?php } ?>
            <fieldset class="pick">
                <legend>Size</legend>
                <?php foreach ($sizes as $s) {
                    $n = array_sum($left[$s]); ?>
                <label><input type="radio" name="size" value="<?= e($s) ?>" required<?= $n ? '' : ' disabled' ?><?= $s === $f['size'] && $n ? ' checked' : '' ?>><span><?= e($s) ?></span></label>
                <?php } ?>
            </fieldset>
            <fieldset class="pick pick-colour">
                <legend>Colour</legend>
                <?php foreach ($colours as $c) { ?>
                <label><input type="radio" name="colour" value="<?= e($c) ?>" data-dye="<?= e(dye($c)) ?>" required<?= $c === $f['colour'] || count($colours) === 1 ? ' checked' : '' ?>><span><i style="background:<?= dye($c) ?>"></i><?= e($c) ?></span></label>
                <?php } ?>
            </fieldset>
            <div class="pair">
                <label class="fld">Your name<input name="name" autocomplete="name" required maxlength="80" value="<?= e($f['name']) ?>"></label>
                <label class="fld">Mobile number<input name="phone" type="tel" inputmode="tel" autocomplete="tel" required maxlength="20" value="<?= e($f['phone']) ?>"></label>
            </div>
            <div class="pair pair-qty">
                <label class="fld">Pieces<input name="qty" type="number" inputmode="numeric" min="1" max="50" value="<?= e($f['qty']) ?>"></label>
                <label class="fld">Anything else? (optional)<input name="message" maxlength="500" value="<?= e($f['message']) ?>"></label>
            </div>
            <label class="trap" aria-hidden="true">Website<input name="website" tabindex="-1" autocomplete="off"></label>
            <button class="btn">Send order request</button>
            <p class="soft">You don’t pay now. We keep your name and number only to handle this order.</p>
        </form>
        <?php } ?>
    </div>
</article>
<?php shop_end();
