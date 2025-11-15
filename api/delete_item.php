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
    // 1) DELETE sub-items permanently
    $stmt = $pdo->prepare("DELETE FROM sub_items WHERE item_id = ?");
    $stmt->execute([$id]);

    // 2) SOFT DELETE the main item
    // Do NOT delete physically → only set active = 0
    $stmt = $pdo->prepare("UPDATE items SET active = 0 WHERE id = ?");
    $stmt->execute([$id]);

    echo json_encode(['success' => true]);

} catch (Exception $e) {
    http_response_code(400);
    echo json_encode(['error' => $e->getMessage()]);
}
