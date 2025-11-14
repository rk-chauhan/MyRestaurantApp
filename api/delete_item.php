<?php
require_once 'config.php';
require 'auth.php';
requireRole('admin');

header('Content-Type: application/json');

$id = intval($_GET['id'] ?? 0);
if (!$id) {
    echo json_encode(['error' => 'Invalid ID']);
    exit;
}

try {
    // Delete associated sub-items first (if any)
    $stmt = $pdo->prepare("DELETE FROM sub_items WHERE item_id = ?");
    $stmt->execute([$id]);

    // Delete the item record
    $stmt = $pdo->prepare("DELETE FROM items WHERE id = ?");
    $stmt->execute([$id]);
    echo json_encode(['success' => true]);
} catch (Exception $e) {
    http_response_code(400);
    echo json_encode(['error' => $e->getMessage()]);
}
