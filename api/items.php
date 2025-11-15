<?php
require 'auth.php';
require_once 'config.php';

header('Content-Type: application/json; charset=utf-8');

try {
    // Fetch only ACTIVE items (soft delete support)
    $stmt = $pdo->prepare(
        'SELECT id, name, price, quantity, COALESCE(is_parent, 0) as is_parent 
         FROM items 
         WHERE active = 1 
         ORDER BY name'
    );
    $stmt->execute();

    $items = [];
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $row['in_stock'] = ($row['quantity'] > 0);
        $row['sub_items'] = [];

        // Fetch sub-items
        $subStmt = $pdo->prepare(
            'SELECT id, name, price, quantity 
             FROM sub_items 
             WHERE item_id = ? 
             ORDER BY id'
        );
        $subStmt->execute([(int)$row['id']]);

        $row['sub_items'] = $subStmt->fetchAll(PDO::FETCH_ASSOC);

        $items[] = $row;
    }

    echo json_encode(['success' => true, 'data' => $items]);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
