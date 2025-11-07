<?php
// api/register.php
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(200); exit; }

require_once 'config.php';

try {
    $data = json_decode(file_get_contents('php://input'), true);
    if (empty($data['username']) || empty($data['password'])) {
        throw new Exception('Username and password are required');
    }

    // check duplicate username
    $check = $pdo->prepare("SELECT id FROM users WHERE username = ?");
    $check->execute([$data['username']]);
    if ($check->fetch()) {
        throw new Exception('Username already exists');
    }

    // hash password
    $hashedPassword = password_hash($data['password'], PASSWORD_DEFAULT);

    // insert new user (role always "user")
    $stmt = $pdo->prepare("INSERT INTO users (username, password, role) VALUES (?, ?, 'user')");
    $stmt->execute([$data['username'], $hashedPassword]);

    echo json_encode(['success' => true, 'message' => 'Registration successful! You can now log in.']);
} catch (Exception $e) {
    http_response_code(400);
    echo json_encode(['error' => $e->getMessage()]);
}
