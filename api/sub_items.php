<?php
require_once 'config.php';
require 'auth.php';
requireRole('admin');

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(200); exit; }

$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? '';

try {
    if ($method === 'GET' && $action === 'list') {
        $itemId = intval($_GET['item_id'] ?? 0);
        if ($itemId <= 0) throw new Exception('Missing item_id');
        $stmt = $pdo->prepare('SELECT id, name, price, quantity FROM sub_items WHERE item_id = ? ORDER BY id');
        $stmt->execute([$itemId]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        echo json_encode(['success' => true, 'data' => $rows]);

    } elseif ($method === 'POST' && $action === 'add') {
        $data = json_decode(file_get_contents('php://input'), true);
        $itemId = intval($data['item_id'] ?? 0);
        $name = trim($data['name'] ?? '');
        $price = isset($data['price']) ? floatval($data['price']) : 0;
        $quantity = isset($data['quantity']) ? intval($data['quantity']) : 0;

        if (!$itemId || $name === '') throw new Exception('Missing fields');

        // verify parent exists
        $check = $pdo->prepare('SELECT id FROM items WHERE id = ?');
        $check->execute([$itemId]);
        if (!$check->fetch()) throw new Exception('Parent item not found');

        $stmt = $pdo->prepare('INSERT INTO sub_items (item_id, name, price, quantity, created_at) VALUES (?, ?, ?, ?, NOW())');
        $stmt->execute([$itemId, $name, $price, $quantity]);
        echo json_encode(['success' => true, 'id' => $pdo->lastInsertId()]);

    } elseif ($method === 'PUT' && $action === 'update') {
        $data = json_decode(file_get_contents('php://input'), true);
        $id = intval($data['id'] ?? 0);
        $name = trim($data['name'] ?? '');
        $price = isset($data['price']) ? floatval($data['price']) : 0;
        $quantity = isset($data['quantity']) ? intval($data['quantity']) : 0;
        if (!$id || $name === '') throw new Exception('Missing fields');

        $stmt = $pdo->prepare('UPDATE sub_items SET name = ?, price = ?, quantity = ? WHERE id = ?');
        $stmt->execute([$name, $price, $quantity, $id]);
        echo json_encode(['success' => true]);

    } elseif ($method === 'DELETE' && $action === 'delete') {
        $id = intval($_GET['id'] ?? 0);
        if (!$id) throw new Exception('Missing id');
        $stmt = $pdo->prepare('DELETE FROM sub_items WHERE id = ?');
        $stmt->execute([$id]);
        echo json_encode(['success' => true]);

    } else {
        throw new Exception('Invalid action');
    }

} catch (Exception $e) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}

?>
