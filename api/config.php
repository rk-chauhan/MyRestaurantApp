<?php

// api/config.php
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(200); exit; }


$DB_HOST = '127.0.0.1';
$DB_NAME = 'restaurant_app';
$DB_USER = 'root';
$DB_PASS = 'Rkc@123#'; // set your MySQL root password
$DSN = "mysql:host={$DB_HOST};dbname={$DB_NAME};charset=utf8mb4";


try {
$pdo = new PDO($DSN, $DB_USER, $DB_PASS, [
PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
PDO::ATTR_EMULATE_PREPARES => false,
]);
} catch (Exception $e) {
http_response_code(500);
echo json_encode(['error' => 'DB connection failed: ' . $e->getMessage()]);
exit;
}