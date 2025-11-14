<?php
require 'auth.php';
require_once 'config.php';

header('Content-Type: application/json; charset=utf-8');

try {
    // Fetch all items
    $stmt = $pdo->query('SELECT id, name, price, quantity, COALESCE(is_parent, 0) as is_parent FROM items ORDER BY name');
    $items = [];
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $row['in_stock'] = ($row['quantity'] > 0) ? true : false;
        $row['sub_items'] = [];

        // Fetch sub-items if any exist for this item (don't rely solely on is_parent flag)
        $subStmt = $pdo->prepare('SELECT id, name, price, quantity FROM sub_items WHERE item_id = ? ORDER BY id');
        $subStmt->execute([(int)$row['id']]);
        $subItems = $subStmt->fetchAll(PDO::FETCH_ASSOC);
        $row['sub_items'] = $subItems ?: [];

        $items[] = $row;
    }

    echo json_encode(['success' => true, 'data' => $items]);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
