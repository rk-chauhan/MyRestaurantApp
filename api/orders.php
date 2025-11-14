<?php
require 'auth.php';
//requireRole('admin');  // for admin-only APIs

// api/orders.php
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(200); exit; }

require_once 'config.php';

try {
    $input = json_decode(file_get_contents('php://input'), true);
    if (!$input || empty($input['items'])) {
        throw new Exception('Invalid input');
    }

    $pdo->beginTransaction();

    // 1️⃣ Create a new order with total = 0
    $pdo->exec("INSERT INTO orders(created_at, total) VALUES (NOW(), 0)");
    $orderId = $pdo->lastInsertId();

    $orderTotal = 0;
    $stmtSelectItem = $pdo->prepare("SELECT id, price, quantity FROM items WHERE id = ?");
    $stmtUpdateItem = $pdo->prepare("UPDATE items SET quantity = ? WHERE id = ?");

    $stmtSelectSub = $pdo->prepare("SELECT id, price, quantity, item_id FROM sub_items WHERE id = ?");
    $stmtUpdateSub = $pdo->prepare("UPDATE sub_items SET quantity = ? WHERE id = ?");

    $stmtInsertOrderItem = $pdo->prepare("INSERT INTO order_items(order_id, item_id, sub_item_id, qty, price) VALUES(?, ?, ?, ?, ?)");

    foreach ($input['items'] as $entry) {
        $itemId = (int)$entry['item_id'];
        $qty = (int)$entry['qty'];
        $subItemId = isset($entry['sub_item_id']) ? (int)$entry['sub_item_id'] : 0;

        if ($subItemId > 0) {
            // Order for a specific sub-item/variant
            $stmtSelectSub->execute([$subItemId]);
            $sub = $stmtSelectSub->fetch(PDO::FETCH_ASSOC);
            if (!$sub) throw new Exception("Sub-item not found (ID: $subItemId)");
            if ($sub['quantity'] < $qty) throw new Exception("Insufficient stock for sub-item ID $subItemId");

            // Decrease sub-item stock
            $newSubQty = $sub['quantity'] - $qty;
            $stmtUpdateSub->execute([$newSubQty, $subItemId]);

            // Insert order_item with sub_item_id
            $stmtInsertOrderItem->execute([$orderId, $sub['item_id'], $subItemId, $qty, $sub['price']]);

            $orderTotal += $sub['price'] * $qty;
        } else {
            // Regular item order
            $stmtSelectItem->execute([$itemId]);
            $item = $stmtSelectItem->fetch(PDO::FETCH_ASSOC);
            if (!$item) throw new Exception("Item not found (ID: $itemId)");
            if ($item['quantity'] < $qty) throw new Exception("Insufficient stock for item ID $itemId");

            // Update quantity in stock
            $newQty = $item['quantity'] - $qty;
            $stmtUpdateItem->execute([$newQty, $itemId]);

            // Insert into order_items without sub_item
            $stmtInsertOrderItem->execute([$orderId, $itemId, null, $qty, $item['price']]);

            $orderTotal += $item['price'] * $qty;
        }
    }

    // 2️⃣ Update total in orders
    $stmt = $pdo->prepare("UPDATE orders SET total = ? WHERE id = ?");
    $stmt->execute([$orderTotal, $orderId]);

    $pdo->commit();

    echo json_encode([
        'success' => true,
        'order_id' => $orderId,
        'total' => $orderTotal
    ]);
} catch (Exception $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
}
