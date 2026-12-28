<?php
// Fills in a known customer's details while an order is typed.
require __DIR__ . '/../app/bootstrap.php';
need_login();
$phone = clean_phone(post('phone', 20));
$c = $phone ? row('SELECT name, address, city, pincode, usual_size FROM customers WHERE phone=?', [$phone]) : null;
header('Content-Type: application/json');
echo json_encode($c ?: new stdClass());
