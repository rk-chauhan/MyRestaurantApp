<?php
require_once 'config.php';
require 'auth.php';
requireRole('admin');

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(200); exit; }

try {
    $data = json_decode(file_get_contents('php://input'), true);

    if (empty($data['name']) || !isset($data['is_parent'])) {
        throw new Exception('Missing fields');
    }

    $name = trim($data['name']);
    $isParent = $data['is_parent'] ? 1 : 0;
    $price = isset($data['price']) ? floatval($data['price']) : 0;
    $quantity = isset($data['quantity']) ? intval($data['quantity']) : 0;

    // Check for existing item (case-insensitive)
    $stmt = $pdo->prepare("SELECT id, quantity FROM items WHERE LOWER(name) = LOWER(?)");
    $stmt->execute([$name]);
    $existing = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($existing) {
        // Update existing item (merge stock)
        $stmt = $pdo->prepare("UPDATE items SET price = ?, quantity = quantity + ?, is_parent = ?, active = 1 WHERE id = ?");
        $stmt->execute([$price, $quantity, $isParent, $existing['id']]);
        echo json_encode(['success' => true, 'message' => 'Existing item updated']);
    } else {
        $stmt = $pdo->prepare("INSERT INTO items (name, price, quantity, is_parent, active, created_at) VALUES (?, ?, ?, ?, NOW())");
        $stmt->execute([$name, $price, $quantity, $isParent]);
        echo json_encode(['success' => true, 'message' => 'New item added']);
    }
} catch (Exception $e) {
    http_response_code(400);
    echo json_encode(['error' => $e->getMessage()]);
}
