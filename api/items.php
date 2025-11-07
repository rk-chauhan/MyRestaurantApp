<?php
require 'auth.php';
require_once 'config.php';

$stmt = $pdo->query('SELECT id, name, price, quantity, active FROM items ORDER BY name');
$items = [];
while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    $row['in_stock'] = ($row['quantity'] > 0) ? true : false;
    $items[] = $row;
}

echo json_encode(['items' => $items]);
