<?php
require 'config.php';
try {
    $stmt = $pdo->query("SHOW TABLES");
    $tables = $stmt->fetchAll(PDO::FETCH_COLUMN);
    echo "✅ Connected successfully.<br>Tables in DB:<br>";
    echo "<pre>" . print_r($tables, true) . "</pre>";
} catch (Exception $e) {
    echo "❌ Connection or query failed: " . $e->getMessage();
}
?>
