<?php
function e($s)
{
    return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');
}

function now()
{
    return date('Y-m-d H:i:s');
}

function post($k, $max = 1000)
{
    $v = isset($_POST[$k]) && is_string($_POST[$k]) ? $_POST[$k] : '';
    return mb_substr(trim($v), 0, $max);
}

function get($k, $max = 100)
{
    $v = isset($_GET[$k]) && is_string($_GET[$k]) ? $_GET[$k] : '';
    return mb_substr(trim($v), 0, $max);
}

// 150000 paise -> ₹1,500 (Indian commas: 1,50,000)
function money($paise)
{
    $paise = (int) $paise;
    $abs = abs($paise);
    $n = (string) intdiv($abs, 100);
    if (strlen($n) > 3) {
        $n = preg_replace('/\B(?=(\d{2})+$)/', ',', substr($n, 0, -3)) . ',' . substr($n, -3);
    }
    $p = $abs % 100;
    return ($paise < 0 ? '-' : '') . '₹' . $n . ($p ? '.' . str_pad((string) $p, 2, '0', STR_PAD_LEFT) : '');
}

// "1,499.50" -> 149950. Returns null when it is not an amount.
function paise($text)
{
    $t = str_replace([',', '₹', ' '], '', (string) $text);
    if ($t === '') {
        return 0;
    }
    if (!preg_match('/^\d{1,7}(\.\d{1,2})?$/', $t)) {
        return null;
    }
    $parts = explode('.', $t);
    return (int) $parts[0] * 100 + (isset($parts[1]) ? (int) str_pad($parts[1], 2, '0') : 0);
}

function rupees($paise)
{
    return $paise ? rtrim(rtrim(number_format($paise / 100, 2, '.', ''), '0'), '.') : '';
}

// Indian numbers are kept as 10 digits, others with their + code.
function clean_phone($text)
{
    $plus = strpos(trim($text), '+') === 0;
    $d = preg_replace('/\D/', '', $text);
    if (strlen($d) === 12 && strpos($d, '91') === 0) {
        $d = substr($d, 2);
        $plus = false;
    } elseif (strlen($d) === 11 && $d[0] === '0') {
        $d = substr($d, 1);
    }
    if (!$plus) {
        return preg_match('/^[6-9]\d{9}$/', $d) ? $d : null;
    }
    return preg_match('/^\d{8,15}$/', $d) ? '+' . $d : null;
}

function show_phone($p)
{
    return strlen($p) === 10 ? substr($p, 0, 5) . ' ' . substr($p, 5) : $p;
}

function whatsapp($phone, $text = '')
{
    if (SAMPLE && $phone !== setting('whatsapp')) {
        return '#'; // made-up customers may share a real person's number
    }
    $n = $phone !== '' && $phone[0] === '+' ? substr($phone, 1) : '91' . $phone;
    return 'https://wa.me/' . $n . ($text !== '' ? '?text=' . rawurlencode($text) : '');
}

function clean_date($s)
{
    $d = DateTime::createFromFormat('!Y-m-d', (string) $s);
    return $d && $d->format('Y-m-d') === $s ? $s : null;
}

function day($s)
{
    if (!$s) {
        return '';
    }
    $t = strtotime($s);
    return date(date('Y', $t) === date('Y') ? 'j M' : 'j M Y', $t);
}

function sizes()
{
    return array_values(array_filter(array_map('trim', explode(',', setting('sizes'))), 'strlen'));
}

// Puts S, M, L... in the shop's own order instead of A to Z.
function size_rank($s)
{
    $i = array_search($s, sizes(), true);
    return $i === false ? 99 : $i;
}

function redirect($to)
{
    header('Location: ' . $to);
    exit;
}

function flash($msg, $bad = false)
{
    $_SESSION['flash'] = [$msg, $bad];
}

function take_flash()
{
    $f = isset($_SESSION['flash']) ? $_SESSION['flash'] : null;
    unset($_SESSION['flash']);
    return $f;
}

function options($list, $chosen)
{
    $h = '';
    foreach ($list as $v => $label) {
        $h .= '<option value="' . e($v) . '"' . ((string) $v === (string) $chosen ? ' selected' : '') . '>' . e($label) . '</option>';
    }
    return $h;
}

// Colour for the knit swatch shown when a product has no photo.
function dye($name)
{
    static $map = [
        'black' => '#16191b', 'white' => '#f4f5f5', 'off white' => '#efece2', 'cream' => '#efe6cf', 'grey' => '#8a9093', 'gray' => '#8a9093',
        'charcoal' => '#3b4043', 'navy' => '#1c2a4a', 'navy blue' => '#1c2a4a', 'blue' => '#2b5fa8', 'sky blue' => '#9cc3e0', 'royal blue' => '#2347b5',
        'green' => '#2f6b45', 'olive' => '#66693a', 'bottle green' => '#123f33', 'maroon' => '#6a1a2b', 'red' => '#b3202c', 'wine' => '#571c30',
        'yellow' => '#e9b62f', 'mustard' => '#c8922a', 'orange' => '#d9702a', 'pink' => '#dc9aac', 'lavender' => '#aaa0cf', 'purple' => '#5a3b80',
        'brown' => '#5d4230', 'beige' => '#d3c2a5', 'khaki' => '#a89a74', 'teal' => '#1f6b70', 'peach' => '#eeb698',
    ];
    $k = strtolower(trim($name));
    return isset($map[$k]) ? $map[$k] : '#a7adaf';
}

function light_dye($hex)
{
    list($r, $g, $b) = sscanf($hex, '#%02x%02x%02x');
    return $r * .3 + $g * .59 + $b * .11 > 150;
}

function photo_html($p, $colour, $up = '')
{
    if ($p['photo'] !== '') {
        return '<img src="' . $up . 'uploads/' . e($p['photo']) . '" alt="' . e($p['name']) . '" loading="lazy">';
    }
    $hex = dye($colour);
    return '<span class="knit' . (light_dye($hex) ? ' knit-light' : '') . '" style="background-color:' . $hex . '" role="img" aria-label="' . e($p['name'] . ($colour ? ' in ' . $colour : '') . ', photo not added yet') . '"></span>';
}

// Checks, straightens and shrinks an uploaded photo. Returns the new file name.
function save_photo($file)
{
    if ($file['error'] !== UPLOAD_ERR_OK) {
        throw new SaleError('The photo did not upload. Use one under ' . ini_get('upload_max_filesize') . 'B.');
    }
    if (!function_exists('imagecreatefromjpeg')) {
        throw new SaleError('Photos need PHP’s GD extension. Turn it on in cPanel under Select PHP Version, or in php.ini.');
    }
    $info = @getimagesize($file['tmp_name']);
    $open = [IMAGETYPE_JPEG => 'imagecreatefromjpeg', IMAGETYPE_PNG => 'imagecreatefrompng', IMAGETYPE_WEBP => 'imagecreatefromwebp'];
    if (!$info || !isset($open[$info[2]]) || $info[0] * $info[1] > 50000000) {
        throw new SaleError('Use a JPG, PNG or WebP photo.');
    }
    ini_set('memory_limit', '384M');
    $img = @$open[$info[2]]($file['tmp_name']);
    if (!$img) {
        throw new SaleError('That photo could not be opened. Try saving it again as JPG.');
    }
    if ($info[2] === IMAGETYPE_JPEG && function_exists('exif_read_data')) {
        $x = @exif_read_data($file['tmp_name']);
        $turn = [3 => 180, 6 => 270, 8 => 90];
        if ($x && isset($x['Orientation'], $turn[$x['Orientation']])) {
            $img = imagerotate($img, $turn[$x['Orientation']], 0);
        }
    }
    $w = imagesx($img);
    $h = imagesy($img);
    $k = min(1, 1400 / max($w, $h));
    $out = imagecreatetruecolor((int) round($w * $k), (int) round($h * $k));
    imagefill($out, 0, 0, imagecolorallocate($out, 255, 255, 255));
    imagecopyresampled($out, $img, 0, 0, 0, 0, imagesx($out), imagesy($out), $w, $h);
    $name = bin2hex(random_bytes(10)) . '.jpg';
    if (!imagejpeg($out, ROOT . '/uploads/' . $name, 84)) {
        throw new SaleError('The photo could not be saved. Check that the uploads folder can be written to.');
    }
    return $name;
}
