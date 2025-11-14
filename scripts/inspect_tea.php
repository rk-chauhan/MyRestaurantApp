<?php
// scripts/inspect_tea.php
$host = '127.0.0.1';
$db   = 'restaurant_app';
$user = 'root';
$pass = 'Rkc@123#';
$dsn = "mysql:host=$host;dbname=$db;charset=utf8mb4";
try {
    $pdo = new PDO($dsn, $user, $pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);

    echo "Items with name LIKE '%Tea%':\n";
    $stmt = $pdo->query("SELECT id, name, price, quantity, is_parent FROM items WHERE name LIKE '%Tea%' ORDER BY id");
    $rows = $stmt->fetchAll();
    if (!$rows) {
        echo "  (none)\n";
    } else {
        foreach ($rows as $r) {
            echo "  id={$r['id']} name={$r['name']} price={$r['price']} qty={$r['quantity']} is_parent={".($r['is_parent']?1:0)."}\n";
            // list sub_items for this id
            $sub = $pdo->prepare('SELECT id, name, price, quantity FROM sub_items WHERE item_id = ?');
            $sub->execute([$r['id']]);
            $subs = $sub->fetchAll();
            if ($subs) {
                echo "    sub_items:\n";
                foreach ($subs as $s) {
                    echo "      id={$s['id']} name={$s['name']} price={$s['price']} qty={$s['quantity']}\n";
                }
            } else {
                echo "    (no sub_items)\n";
            }
        }
    }

    // Also print any sub_items with name LIKE '%Tea%'
    echo "\nSub-items with name LIKE '%Tea%':\n";
    $stmt = $pdo->query("SELECT id, item_id, name, price, quantity FROM sub_items WHERE name LIKE '%Tea%' ORDER BY id");
    $rows = $stmt->fetchAll();
    if (!$rows) echo "  (none)\n";
    else foreach ($rows as $r) echo "  id={$r['id']} item_id={$r['item_id']} name={$r['name']} price={$r['price']} qty={$r['quantity']}\n";

} catch (PDOException $e) {
    echo "ERROR: " . $e->getMessage() . "\n";
    exit(1);
}
