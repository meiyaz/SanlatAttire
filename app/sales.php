<?php
// Orders, stock and payments. All stock changes go through move_stock().

class SaleError extends Exception
{
}

const STATUSES = ['new' => 'New', 'packed' => 'Packed', 'shipped' => 'Shipped', 'delivered' => 'Delivered', 'returned' => 'Returned', 'cancelled' => 'Cancelled'];
const STAGES = ['new' => 'New', 'talking' => 'Talking', 'ordered' => 'Ordered', 'lost' => 'Lost'];
const SOURCES = ['whatsapp' => 'WhatsApp', 'instagram' => 'Instagram', 'facebook' => 'Facebook', 'website' => 'Website', 'walk-in' => 'Walk-in', 'referral' => 'Referral', 'other' => 'Other'];
const PAY_MODES = ['cod' => 'Cash on delivery', 'upi' => 'UPI', 'bank' => 'Bank transfer', 'cash' => 'Cash'];

// Orders that count as sales. Returned and cancelled ones do not.
const LIVE_ORDERS = "('new','packed','shipped','delivered')";

function order_no($id)
{
    return 'SA-' . str_pad((string) $id, 4, '0', STR_PAD_LEFT);
}

function move_stock($variantId, $qty, $reason, $orderId = null)
{
    // one statement, so two sales at the same moment cannot take the same last piece
    $done = q('UPDATE variants SET stock = stock + ? WHERE id = ? AND stock + ? >= 0', [$qty, $variantId, $qty])->rowCount();
    if (!$done) {
        $v = row('SELECT v.*, p.name FROM variants v JOIN products p ON p.id=v.product_id WHERE v.id=?', [$variantId]);
        throw new SaleError($v ? "Only {$v['stock']} left of {$v['name']}, {$v['colour']}, {$v['size']}." : 'That item no longer exists.');
    }
    insert('stock_moves', ['variant_id' => $variantId, 'qty' => $qty, 'reason' => $reason, 'order_id' => $orderId,
        'user_id' => PHP_SAPI !== 'cli' && user() ? user()['id'] : null, 'created_at' => now()]);
}

// Finds the customer by phone, or adds a new one. New details fill in or replace the old.
function save_customer($d)
{
    $phone = clean_phone($d['phone']);
    if (!$phone) {
        throw new SaleError('Enter a 10-digit mobile number.');
    }
    if ($d['name'] === '') {
        throw new SaleError('Enter the customer\'s name.');
    }
    $d['phone'] = $phone;
    $old = row('SELECT * FROM customers WHERE phone=?', [$phone]);
    if ($old) {
        unset($d['source']);
        update('customers', array_filter($d, 'strlen'), $old['id']);
        return (int) $old['id'];
    }
    $d['created_at'] = now();
    return insert('customers', $d);
}

// $lines: [[variant id, qty, price in paise], ...]
function create_order($customerId, $lines, $o)
{
    if (!$lines) {
        throw new SaleError('Add at least one item.');
    }
    return transaction(function () use ($customerId, $lines, $o) {
        $c = row('SELECT * FROM customers WHERE id=?', [$customerId]);
        $sub = 0;
        $items = [];
        foreach ($lines as $l) {
            list($vid, $qty, $price) = $l;
            $v = row('SELECT v.*, p.name, p.cost FROM variants v JOIN products p ON p.id=v.product_id WHERE v.id=?', [$vid]);
            if (!$v) {
                throw new SaleError('That item no longer exists.');
            }
            if ($qty < 1 || $qty > 500) {
                throw new SaleError('Check the quantity.');
            }
            $sub += $qty * $price;
            $items[] = ['variant_id' => $vid, 'name' => $v['name'], 'size' => $v['size'], 'colour' => $v['colour'], 'qty' => $qty, 'price' => $price, 'cost' => $v['cost']];
        }
        if ($o['discount'] > $sub) {
            throw new SaleError('The discount is more than the items cost.');
        }
        $id = insert('orders', $o + ['customer_id' => $customerId, 'subtotal' => $sub, 'total' => $sub - $o['discount'] + $o['shipping'],
            'status' => 'new', 'stock_taken' => 1, 'ship_name' => $c['name'], 'ship_address' => $c['address'], 'ship_city' => $c['city'], 'ship_pincode' => $c['pincode'],
            'created_by' => PHP_SAPI !== 'cli' && user() ? user()['id'] : null, 'created_at' => now()]);
        foreach ($items as $i) {
            insert('order_items', ['order_id' => $id] + $i);
            move_stock($i['variant_id'], -$i['qty'], 'Sold', $id);
        }
        return $id;
    });
}

function set_order_status($id, $status, $backToStock = true)
{
    if (!isset(STATUSES[$status])) {
        throw new SaleError('Pick a status.');
    }
    transaction(function () use ($id, $status, $backToStock) {
        $o = row('SELECT * FROM orders WHERE id=?', [$id]);
        $sold = !in_array($status, ['returned', 'cancelled'], true);
        $taken = (int) $o['stock_taken'];
        $items = rows('SELECT variant_id, qty FROM order_items WHERE order_id=?', [$id]);
        if (!$sold && $taken && $backToStock) {
            foreach ($items as $i) {
                move_stock($i['variant_id'], (int) $i['qty'], STATUSES[$status], $id);
            }
            $taken = 0;
        } elseif ($sold && !$taken) {
            foreach ($items as $i) {
                move_stock($i['variant_id'], -(int) $i['qty'], 'Sold again', $id);
            }
            $taken = 1;
        }
        update('orders', ['status' => $status, 'stock_taken' => $taken], $id);
    });
}

function paid_total($orderId)
{
    return (int) val('SELECT COALESCE(SUM(amount),0) FROM payments WHERE order_id=?', [$orderId]);
}

// What the customer still owes, or (when negative) what you owe them.
function order_due($o, $paid)
{
    return (in_array($o['status'], ['returned', 'cancelled'], true) ? 0 : (int) $o['total']) - $paid;
}

function order_message($o, $items, $due)
{
    $no = order_no($o['id']);
    $list = implode("\n", array_map(function ($i) {
        return "{$i['qty']} x {$i['name']}, {$i['colour']}, {$i['size']}";
    }, $items));
    $hi = 'Hi ' . $o['ship_name'] . ', ';
    switch ($o['status']) {
        case 'new':
            return $hi . "your " . setting('shop_name') . " order $no is confirmed.\n\n$list\n\nTotal: " . money($o['total']) . ($due > 0 && $o['pay_mode'] === 'cod' ? ', cash on delivery.' : '.');
        case 'packed':
            return $hi . "your order $no is packed and will be sent soon.";
        case 'shipped':
            return $hi . "your order $no is on its way" . ($o['courier'] ? " by {$o['courier']}" : '') . '.' . ($o['tracking'] ? " Tracking number: {$o['tracking']}." : '') . ($due > 0 ? ' Please keep ' . money($due) . ' ready.' : '');
        case 'delivered':
            return $hi . "your order $no was delivered. Hope the fit is right. Tell us if you need anything changed.";
        default:
            return $hi . "about your order $no: ";
    }
}
