<?php
require __DIR__ . '/../app/bootstrap.php';
need_login();
$id = (int) get('id');
$p = $id ? row('SELECT * FROM products WHERE id=?', [$id]) : ['id' => 0, 'name' => '', 'category' => '', 'fabric' => '', 'description' => '', 'price' => 0, 'cost' => 0, 'photo' => '', 'live' => 1];
if (!$p) {
    redirect('products.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $price = paise(post('price', 15));
        $cost = is_owner() ? paise(post('cost', 15)) : (int) $p['cost']; // staff don't see or change the cost
        if (post('name') === '') {
            throw new SaleError('Enter the product name.');
        }
        if (!$price || $cost === null) {
            throw new SaleError('Enter the price in rupees, like 499 or 499.50.');
        }
        $data = ['name' => post('name', 120), 'category' => post('category', 60), 'fabric' => post('fabric', 120), 'description' => post('description', 2000),
            'price' => $price, 'cost' => $cost, 'live' => isset($_POST['live']) ? 1 : 0];
        if (!empty($_FILES['photo']) && $_FILES['photo']['error'] !== UPLOAD_ERR_NO_FILE) {
            $data['photo'] = save_photo($_FILES['photo']);
        }
        $colours = isset($_POST['colour']) && is_array($_POST['colour']) ? $_POST['colour'] : [];
        $stock = isset($_POST['stock']) && is_array($_POST['stock']) ? $_POST['stock'] : [];
        $was = isset($_POST['was']) && is_array($_POST['was']) ? $_POST['was'] : [];

        $id = transaction(function () use ($p, $data, $colours, $stock, $was) {
            if ($p['id']) {
                update('products', $data, $p['id']);
                $id = (int) $p['id'];
            } else {
                $id = insert('products', $data + ['created_at' => now()]);
            }
            foreach ($colours as $r => $colour) {
                $colour = mb_substr(trim((string) $colour), 0, 40);
                if ($colour === '' || empty($stock[$r]) || !is_array($stock[$r])) {
                    continue;
                }
                foreach ($stock[$r] as $size => $n) {
                    $size = (string) $size;
                    $n = trim((string) $n);
                    if (mb_strlen($size) > 12) {
                        continue;
                    }
                    $v = row('SELECT * FROM variants WHERE product_id=? AND size=? AND colour=?', [$id, $size, $colour]);
                    if ($n === '' && !$v) {
                        continue; // size not made in this colour
                    }
                    if ($n !== '' && !preg_match('/^\d{1,5}$/', $n)) {
                        throw new SaleError('Stock must be a whole number.');
                    }
                    $vid = $v ? (int) $v['id'] : insert('variants', ['product_id' => $id, 'size' => $size, 'colour' => $colour, 'stock' => 0]);
                    // apply only what was changed here, so a sale made meanwhile is not undone
                    $before = isset($was[$r][$size]) ? (int) $was[$r][$size] : 0;
                    $change = (int) $n - $before;
                    if ($change) {
                        move_stock($vid, $change, $change > 0 ? 'Stock added' : 'Stock corrected');
                    }
                }
            }
            return $id;
        });
        if (isset($data['photo']) && $p['photo'] !== '') {
            @unlink(ROOT . '/uploads/' . basename($p['photo']));
        }
        flash('Product saved.');
        redirect('product.php?id=' . $id);
    } catch (SaleError $x) {
        flash($x->getMessage(), true);
        if ($p['id']) {
            redirect('product.php?id=' . $p['id']);
        }
        $p = ['name' => post('name', 120), 'category' => post('category', 60), 'fabric' => post('fabric', 120), 'description' => post('description', 2000),
            'price' => (int) paise(post('price', 15)), 'cost' => (int) paise(post('cost', 15)), 'live' => isset($_POST['live']) ? 1 : 0] + $p;
    }
}

$vars = $p['id'] ? rows('SELECT * FROM variants WHERE product_id=? ORDER BY id', [$p['id']]) : [];
$sizes = sizes();
$grid = [];
foreach ($vars as $v) {
    $grid[$v['colour']][$v['size']] = (int) $v['stock'];
    if (!in_array($v['size'], $sizes, true)) {
        $sizes[] = $v['size'];
    }
}
$cats = array_column(rows("SELECT DISTINCT category FROM products WHERE category<>'' ORDER BY category"), 'category');
$moves = $p['id'] ? rows('SELECT m.*, v.size, v.colour, u.name AS who FROM stock_moves m JOIN variants v ON v.id=m.variant_id LEFT JOIN users u ON u.id=m.user_id WHERE v.product_id=? ORDER BY m.id DESC LIMIT 15', [$p['id']]) : [];

$line = function ($r, $colour, $have) use ($sizes) {
    echo '<tr><td><input name="colour[' . $r . ']" aria-label="Colour" list="colours" maxlength="40" value="' . e($colour) . '"' . ($colour !== '' ? ' readonly' : ' placeholder="Colour"') . '></td>';
    foreach ($sizes as $s) {
        $n = isset($have[$s]) ? $have[$s] : '';
        echo '<td><input name="stock[' . $r . '][' . e($s) . ']" aria-label="' . e(($colour ?: 'New colour') . ', size ' . $s) . '" inputmode="numeric" pattern="\d*" maxlength="5" value="' . $n . '">'
            . ($n !== '' ? '<input type="hidden" name="was[' . $r . '][' . e($s) . ']" value="' . $n . '">' : '') . '</td>';
    }
    echo '</tr>';
};

admin_top($p['id'] ? $p['name'] : 'Add a product', 'products', $p['id'] && $p['live'] ? '<a class="btn btn-line" href="../product.php?id=' . (int) $p['id'] . '" target="_blank" rel="noopener">See it in the shop</a>' : '');
?>
<form method="post" enctype="multipart/form-data" class="prod">
    <?= csrf() ?>
    <div class="prod-pic">
        <div class="frame"><?= photo_html($p, $grid ? key($grid) : '', '../') ?></div>
        <label class="fld"><?= $p['photo'] ? 'Change photo' : 'Add a photo' ?><input name="photo" type="file" accept="image/jpeg,image/png,image/webp"></label>
    </div>
    <div class="grid">
        <label class="fld wide">Name<input name="name" required maxlength="120" value="<?= e($p['name']) ?>"></label>
        <label class="fld">Type<input name="category" list="types" maxlength="60" placeholder="T-shirts, Shirts…" value="<?= e($p['category']) ?>"></label>
        <label class="fld">Fabric<input name="fabric" maxlength="120" value="<?= e($p['fabric']) ?>"></label>
        <label class="fld">Selling price (₹)<input name="price" inputmode="decimal" required maxlength="15" value="<?= rupees($p['price']) ?>"></label>
        <?php if (is_owner()) { ?><label class="fld">Cost to you (₹, only you see this)<input name="cost" inputmode="decimal" maxlength="15" value="<?= rupees($p['cost']) ?>"></label><?php } ?>
        <label class="fld wide">Description<textarea name="description" maxlength="2000"><?= e($p['description']) ?></textarea></label>
        <label class="tick wide"><input type="checkbox" name="live" value="1"<?= $p['live'] ? ' checked' : '' ?>> Show in the shop</label>
    </div>
    <div class="stock">
        <h2>Pieces in stock</h2>
        <p class="soft">One line per colour. Leave a size empty if you don’t make it.</p>
        <div class="scroll"><table class="matrix">
            <thead><tr><th>Colour</th><?php foreach ($sizes as $s) { ?><th><?= e($s) ?></th><?php } ?></tr></thead>
            <tbody>
            <?php $r = 0;
            foreach ($grid as $colour => $have) {
                $line($r++, (string) $colour, $have);
            }
            for ($k = 0; $k < ($grid ? 1 : 3); $k++) {
                $line($r++, '', []);
            } ?>
            </tbody>
        </table></div>
        <button type="button" class="link" data-add-line>Add another colour</button>
    </div>
    <button class="btn">Save product</button>
</form>
<datalist id="types"><?php foreach ($cats as $c) { ?><option value="<?= e($c) ?>"><?php } ?></datalist>
<datalist id="colours"><?php foreach (['Black', 'White', 'Navy', 'Grey', 'Charcoal', 'Olive', 'Bottle green', 'Maroon', 'Royal blue', 'Sky blue', 'Beige', 'Mustard', 'Wine', 'Brown', 'Lavender', 'Teal'] as $c) { ?><option value="<?= $c ?>"><?php } ?></datalist>
<?php if ($moves) { ?>
<section class="after">
    <h2>Stock history</h2>
    <div class="scroll"><table>
        <thead><tr><th>When</th><th>Item</th><th class="num">Change</th><th>Why</th><th>By</th></tr></thead>
        <tbody>
        <?php foreach ($moves as $m) { ?>
        <tr><td><?= date('j M, g:i a', strtotime($m['created_at'])) ?></td><td><?= e($m['colour']) ?>, <?= e($m['size']) ?></td><td class="num"><?= $m['qty'] > 0 ? '+' : '' ?><?= (int) $m['qty'] ?></td>
        <td><?= e($m['reason']) ?><?php if ($m['order_id']) { ?>, <a href="order.php?id=<?= (int) $m['order_id'] ?>"><?= order_no($m['order_id']) ?></a><?php } ?></td><td><?= e($m['who']) ?></td></tr>
        <?php } ?>
        </tbody>
    </table></div>
</section>
<?php }
admin_end();
