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

    if (empty($data['name']) || !isset($data['price']) || !isset($data['quantity'])) {
        throw new Exception('Missing fields');
    }

    $name = trim($data['name']);
    $price = floatval($data['price']);
    $quantity = intval($data['quantity']);

    if ($price <= 0 || $quantity <= 0) {
        throw new Exception('Price and quantity must be > 0');
    }

    // Check for existing item (case-insensitive)
    $stmt = $pdo->prepare("SELECT id, quantity, active FROM items WHERE LOWER(name) = LOWER(?)");
    $stmt->execute([$name]);
    $existing = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($existing) {
        // If item was soft-deleted, reactivate
        $stmt = $pdo->prepare("UPDATE items SET price = ?, quantity = quantity + ?, active = 1 WHERE id = ?");
        $stmt->execute([$price, $quantity, $existing['id']]);
        echo json_encode(['success' => true, 'message' => 'Existing item updated']);
    } else {
        $stmt = $pdo->prepare("INSERT INTO items (name, price, quantity, active, created_at) VALUES (?, ?, ?, 1, NOW())");
        $stmt->execute([$name, $price, $quantity]);
        echo json_encode(['success' => true, 'message' => 'New item added']);
    }
} catch (Exception $e) {
    http_response_code(400);
    echo json_encode(['error' => $e->getMessage()]);
}
