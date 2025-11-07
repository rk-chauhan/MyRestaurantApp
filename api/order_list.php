<?php
require 'auth.php';
requireRole('admin');  // for admin-only APIs

require_once 'config.php';
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');

try {
  $stmt = $pdo->query("SELECT id, total, created_at FROM orders ORDER BY id DESC LIMIT 20");
  $orders = $stmt->fetchAll(PDO::FETCH_ASSOC);
  echo json_encode(['orders' => $orders]);
} catch (Exception $e) {
  http_response_code(500);
  echo json_encode(['error' => $e->getMessage()]);
}
