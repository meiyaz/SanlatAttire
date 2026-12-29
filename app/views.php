<?php
// Page tops and bottoms for the shop and the CRM.

function shop_top($title, $about = '')
{
    ?><!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title) ?></title>
<?php if ($about) { ?><meta name="description" content="<?= e($about) ?>">
<?php } ?>
<meta name="theme-color" content="#ffffff">
<link rel="icon" href="assets/icon.png">
<link rel="preload" href="assets/archivo.woff2" as="font" type="font/woff2" crossorigin>
<link rel="stylesheet" href="assets/base.css">
<link rel="stylesheet" href="assets/shop.css">
</head>
<body>
<a class="skip" href="#main">Skip to the collection</a>
<?php sample_note('Sample shop. These items are made up and can’t be ordered.') ?>
<header class="top">
    <a class="brand" href="./" aria-label="<?= e(setting('shop_name')) ?>, home">
        <img src="assets/mark.png" alt="" width="40" height="40"><img class="word" src="assets/wordmark.png" alt="" width="148" height="22">
    </a>
    <a class="top-wa" href="<?= e(whatsapp(setting('whatsapp'))) ?>">WhatsApp <span><?= e(show_phone(setting('whatsapp'))) ?></span></a>
</header>
<main id="main">
<?php
    if ($f = take_flash()) {
        echo '<p class="note' . ($f[1] ? ' note-bad' : '') . '" role="status">' . e($f[0]) . '</p>';
    }
}

function shop_end()
{
    ?>
</main>
<footer class="foot">
    <img src="assets/mark.png" alt="" width="96" height="97">
    <div>
        <p class="foot-line">Menswear from Tiruppur, the knitwear city.</p>
        <p><?= e(setting('address')) ?></p>
    </div>
    <ul>
        <li><a href="<?= e(whatsapp(setting('whatsapp'))) ?>">WhatsApp <?= e(show_phone(setting('whatsapp'))) ?></a></li>
        <?php if (setting('email')) { ?><li><a href="mailto:<?= e(setting('email')) ?>"><?= e(setting('email')) ?></a></li><?php } ?>
        <?php if (setting('instagram')) { ?><li><a href="https://www.instagram.com/<?= e(rawurlencode(setting('instagram'))) ?>/">Instagram</a></li><?php } ?>
        <?php if (setting('facebook')) { ?><li><a href="https://www.facebook.com/<?= e(rawurlencode(setting('facebook'))) ?>">Facebook</a></li><?php } ?>
    </ul>
</footer>
<script src="assets/shop.js"></script>
</body>
</html>
<?php
}

function admin_top($title, $active, $button = '')
{
    $menu = ['index' => 'Today', 'enquiries' => 'Enquiries', 'orders' => 'Orders', 'customers' => 'Customers', 'products' => 'Products'];
    if (is_owner()) {
        $menu += ['reports' => 'Reports', 'settings' => 'Settings'];
    }
    $new = user() ? (int) val("SELECT COUNT(*) FROM enquiries WHERE stage='new'") : 0;
    ?><!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex">
<title><?= e($title) ?> – Sanlat CRM</title>
<link rel="icon" href="../assets/icon.png">
<link rel="stylesheet" href="../assets/base.css">
<link rel="stylesheet" href="../assets/admin.css">
</head>
<body>
<header class="side">
    <a class="side-brand" href="index.php"><img src="../assets/mark.png" alt="Sanlat Attire" width="34" height="34"></a>
    <?php if (user()) { ?>
    <nav aria-label="CRM">
        <?php foreach ($menu as $k => $label) { ?>
        <a href="<?= $k ?>.php"<?= $k === $active ? ' aria-current="page"' : '' ?>><?= $label ?><?php if ($k === 'enquiries' && $new) { ?><span class="count"><?= $new ?><span class="sr"> new</span></span><?php } ?></a>
        <?php } ?>
    </nav>
    <div class="side-me">
        <a href="../" target="_blank" rel="noopener">View shop</a>
        <a href="account.php">My login</a>
        <form method="post" action="logout.php"><?= csrf() ?><button class="link">Sign out</button></form>
    </div>
    <?php } ?>
</header>
<main>
<?php sample_note('Sample CRM. Every order and customer here is made up.') ?>
<div class="head"><h1><?= e($title) ?></h1><?php if ($button) { ?><div class="head-btns"><?= $button ?></div><?php } ?></div>
<?php
    if ($f = take_flash()) {
        echo '<p class="note' . ($f[1] ? ' note-bad' : '') . '" role="status">' . e($f[0]) . '</p>';
    }
}

function admin_end()
{
    echo "</main>\n<script src=\"../assets/admin.js\"></script>\n</body>\n</html>\n";
}

// Says on the Vercel copy that nothing is real, and that a form just sent was not saved.
function sample_note($text)
{
    if (SAMPLE) {
        echo '<p class="sample" role="status">' . (isset($_GET['notsaved']) ? '<strong>Not saved.</strong> ' : '') . e($text) . '</p>';
    }
}

function tag($key, $list)
{
    return '<span class="tag tag-' . e($key) . '">' . e(isset($list[$key]) ? $list[$key] : $key) . '</span>';
}

function pager($total, $per, $page)
{
    $last = (int) ceil($total / $per);
    if ($last < 2) {
        return '';
    }
    $link = function ($n, $text) {
        return '<a href="?' . e(http_build_query(['page' => $n] + $_GET)) . '">' . $text . '</a>';
    };
    return '<p class="pager">' . ($page > 1 ? $link($page - 1, 'Newer') : '') . '<span>Page ' . $page . ' of ' . $last . '</span>' . ($page < $last ? $link($page + 1, 'Older') : '') . '</p>';
}
