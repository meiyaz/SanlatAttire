<?php
// Database: MySQL on the server, SQLite when run on your own PC.

function db()
{
    static $pdo = null;
    global $CONFIG;
    if ($pdo) {
        return $pdo;
    }
    $opt = [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ];
    if (!empty($CONFIG['db_name'])) {
        $dsn = 'mysql:host=' . $CONFIG['db_host'] . ';dbname=' . $CONFIG['db_name'] . ';charset=utf8mb4';
        // count matched rows, not only changed ones
        $opt[PDO::MYSQL_ATTR_FOUND_ROWS] = true;
        $pdo = new PDO($dsn, $CONFIG['db_user'], $CONFIG['db_pass'], $opt);
        $pdo->exec("SET time_zone = '+05:30'");
    } else {
        $file = !empty($CONFIG['sqlite']) ? $CONFIG['sqlite'] : ROOT . '/app/data/sanlat.sqlite';
        if (!is_dir(dirname($file))) {
            mkdir(dirname($file), 0750, true);
        }
        $pdo = new PDO('sqlite:' . $file, null, null, $opt);
        $pdo->exec('PRAGMA foreign_keys = ON');
        $pdo->exec('PRAGMA busy_timeout = 5000');
    }
    return $pdo;
}

function is_mysql()
{
    return db()->getAttribute(PDO::ATTR_DRIVER_NAME) === 'mysql';
}

function q($sql, $args = [])
{
    $st = db()->prepare($sql);
    $st->execute(array_values($args));
    return $st;
}

function rows($sql, $args = [])
{
    return q($sql, $args)->fetchAll();
}

function row($sql, $args = [])
{
    $r = q($sql, $args)->fetch();
    return $r ?: null;
}

function val($sql, $args = [])
{
    return q($sql, $args)->fetchColumn();
}

function insert($table, $data)
{
    $cols = array_keys($data);
    q('INSERT INTO ' . $table . ' (' . implode(',', $cols) . ') VALUES (' . rtrim(str_repeat('?,', count($cols)), ',') . ')', $data);
    return (int) db()->lastInsertId();
}

function update($table, $data, $id)
{
    $set = implode('=?,', array_keys($data)) . '=?';
    $args = array_values($data);
    $args[] = $id;
    q("UPDATE $table SET $set WHERE id=?", $args);
}

// Runs $fn as one step: either all of it is saved or none of it.
// Inside another transaction it simply joins that one.
function transaction($fn)
{
    if (db()->inTransaction()) {
        return $fn();
    }
    db()->beginTransaction();
    try {
        $out = $fn();
        db()->commit();
        return $out;
    } catch (Throwable $e) {
        db()->rollBack();
        throw $e;
    }
}

function installed()
{
    try {
        val('SELECT COUNT(*) FROM settings');
        return true;
    } catch (PDOException $e) {
        return false;
    }
}

function install_tables()
{
    $id = is_mysql() ? 'INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY' : 'INTEGER PRIMARY KEY AUTOINCREMENT';
    $ref = is_mysql() ? 'INT UNSIGNED' : 'INTEGER';
    $end = is_mysql() ? ' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4' : '';

    // money is kept in paise so totals never drift
    $tables = [
        "settings (k VARCHAR(60) NOT NULL PRIMARY KEY, v TEXT)",
        "users (id $id, name VARCHAR(80) NOT NULL, username VARCHAR(60) NOT NULL UNIQUE, password_hash VARCHAR(255) NOT NULL,
            role VARCHAR(10) NOT NULL DEFAULT 'staff', active INT NOT NULL DEFAULT 1, created_at DATETIME NOT NULL)",
        "hits (id $id, bucket VARCHAR(80) NOT NULL, at_time INT NOT NULL)",
        "products (id $id, name VARCHAR(120) NOT NULL, category VARCHAR(60) NOT NULL DEFAULT '', fabric VARCHAR(120) NOT NULL DEFAULT '',
            description TEXT, price INT NOT NULL DEFAULT 0, cost INT NOT NULL DEFAULT 0, photo VARCHAR(120) NOT NULL DEFAULT '',
            live INT NOT NULL DEFAULT 0, created_at DATETIME NOT NULL)",
        "variants (id $id, product_id $ref NOT NULL, size VARCHAR(12) NOT NULL, colour VARCHAR(40) NOT NULL, stock INT NOT NULL DEFAULT 0,
            UNIQUE (product_id, size, colour), FOREIGN KEY (product_id) REFERENCES products(id))",
        "customers (id $id, name VARCHAR(120) NOT NULL, phone VARCHAR(20) NOT NULL UNIQUE, city VARCHAR(80) NOT NULL DEFAULT '',
            address TEXT, pincode VARCHAR(10) NOT NULL DEFAULT '', source VARCHAR(30) NOT NULL DEFAULT '', usual_size VARCHAR(12) NOT NULL DEFAULT '',
            notes TEXT, created_at DATETIME NOT NULL)",
        "orders (id $id, customer_id $ref NOT NULL, order_date DATE NOT NULL, status VARCHAR(12) NOT NULL DEFAULT 'new', source VARCHAR(30) NOT NULL DEFAULT '',
            pay_mode VARCHAR(12) NOT NULL DEFAULT 'cod', subtotal INT NOT NULL, discount INT NOT NULL DEFAULT 0, shipping INT NOT NULL DEFAULT 0, total INT NOT NULL,
            ship_name VARCHAR(120) NOT NULL DEFAULT '', ship_address TEXT, ship_city VARCHAR(80) NOT NULL DEFAULT '', ship_pincode VARCHAR(10) NOT NULL DEFAULT '',
            courier VARCHAR(60) NOT NULL DEFAULT '', tracking VARCHAR(80) NOT NULL DEFAULT '', stock_taken INT NOT NULL DEFAULT 1,
            notes TEXT, created_by $ref, created_at DATETIME NOT NULL, FOREIGN KEY (customer_id) REFERENCES customers(id))",
        "order_items (id $id, order_id $ref NOT NULL, variant_id $ref NOT NULL, name VARCHAR(120) NOT NULL, size VARCHAR(12) NOT NULL, colour VARCHAR(40) NOT NULL,
            qty INT NOT NULL, price INT NOT NULL, cost INT NOT NULL DEFAULT 0,
            FOREIGN KEY (order_id) REFERENCES orders(id), FOREIGN KEY (variant_id) REFERENCES variants(id))",
        "payments (id $id, order_id $ref NOT NULL, amount INT NOT NULL, mode VARCHAR(12) NOT NULL, paid_on DATE NOT NULL, note VARCHAR(120) NOT NULL DEFAULT '',
            created_at DATETIME NOT NULL, FOREIGN KEY (order_id) REFERENCES orders(id))",
        "stock_moves (id $id, variant_id $ref NOT NULL, qty INT NOT NULL, reason VARCHAR(60) NOT NULL, order_id $ref, user_id $ref, created_at DATETIME NOT NULL,
            FOREIGN KEY (variant_id) REFERENCES variants(id))",
        "enquiries (id $id, name VARCHAR(120) NOT NULL, phone VARCHAR(20) NOT NULL, source VARCHAR(30) NOT NULL DEFAULT '', product_id $ref, size VARCHAR(12) NOT NULL DEFAULT '',
            colour VARCHAR(40) NOT NULL DEFAULT '', qty INT NOT NULL DEFAULT 1, message TEXT, stage VARCHAR(12) NOT NULL DEFAULT 'new', follow_up DATE,
            notes TEXT, order_id $ref, created_at DATETIME NOT NULL)",
    ];
    foreach ($tables as $t) {
        db()->exec('CREATE TABLE IF NOT EXISTS ' . $t . $end);
    }
    foreach (['hits(bucket, at_time)', 'orders(order_date)', 'orders(status)', 'enquiries(stage)', 'order_items(order_id)', 'payments(order_id)'] as $ix) {
        $name = 'ix_' . trim(preg_replace('/\W+/', '_', $ix), '_');
        try {
            db()->exec("CREATE INDEX $name ON $ix");
        } catch (PDOException $e) {
            // already there
        }
    }
    foreach (default_settings() as $k => $v) {
        if (val('SELECT COUNT(*) FROM settings WHERE k=?', [$k]) == 0) {
            insert('settings', ['k' => $k, 'v' => $v]);
        }
    }
}

function default_settings()
{
    return [
        'shop_name' => 'Sanlat Attire',
        'whatsapp' => '9042456688',
        'email' => 'thesanlat.in@gmail.com',
        'instagram' => 'sanlat_attire',
        'facebook' => '61556589968945',
        'address' => 'Tiruppur, Tamil Nadu',
        'gstin' => '',
        'sizes' => 'S, M, L, XL, XXL',
        'cod' => '1',
        'low_stock' => '3',
        'secret' => bin2hex(random_bytes(16)),
    ];
}

function setting($k)
{
    static $all = null;
    if ($all === null || $k === null) {
        $all = [];
        foreach (rows('SELECT k, v FROM settings') as $r) {
            $all[$r['k']] = $r['v'];
        }
    }
    return $k !== null && isset($all[$k]) ? $all[$k] : '';
}

function save_setting($k, $v)
{
    if (val('SELECT COUNT(*) FROM settings WHERE k=?', [$k])) {
        q('UPDATE settings SET v=? WHERE k=?', [$v, $k]);
    } else {
        insert('settings', ['k' => $k, 'v' => $v]);
    }
    setting(null);
}
