<?php
$host = '127.0.0.1';
$db   = 'restaurant_app';
$user = 'root';
$pass = 'Rkc@123#';
$charset = 'utf8mb4';
$dsn = "mysql:host=$host;dbname=$db;charset=$charset";
$options = [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES => false,
];

try {
    $pdo = new PDO($dsn, $user, $pass, $options);
    echo "Connected to MySQL.\n";

    // 1) add is_parent column if missing
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'items' AND COLUMN_NAME = 'is_parent'");
    $stmt->execute();
    if ($stmt->fetchColumn() == 0) {
        $pdo->exec("ALTER TABLE items ADD COLUMN is_parent BOOLEAN NOT NULL DEFAULT FALSE");
        echo "Added column is_parent to items.\n";
    } else {
        echo "Column is_parent already exists.\n";
    }

    // 2) create sub_items table if not exists
    $pdo->exec("CREATE TABLE IF NOT EXISTS sub_items (
        id INT AUTO_INCREMENT PRIMARY KEY,
        item_id INT NOT NULL,
        name VARCHAR(200) NOT NULL,
        price DECIMAL(10,2) NOT NULL DEFAULT 0.00,
        quantity INT NOT NULL DEFAULT 0,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_sub_items_item_id (item_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    echo "Ensured sub_items table exists.\n";

    // 3) add sub_item_id column to order_items if missing
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'order_items' AND COLUMN_NAME = 'sub_item_id'");
    $stmt->execute();
    if ($stmt->fetchColumn() == 0) {
        $pdo->exec("ALTER TABLE order_items ADD COLUMN sub_item_id INT NULL");
        echo "Added column sub_item_id to order_items.\n";
    } else {
        echo "Column sub_item_id already exists in order_items.\n";
    }

    // 4) ensure FK sub_items.item_id -> items.id exists
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM INFORMATION_SCHEMA.KEY_COLUMN_USAGE WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'sub_items' AND COLUMN_NAME = 'item_id' AND REFERENCED_TABLE_NAME = 'items'");
    $stmt->execute();
    if ($stmt->fetchColumn() == 0) {
        $pdo->exec("ALTER TABLE sub_items ADD CONSTRAINT fk_sub_items_item FOREIGN KEY (item_id) REFERENCES items(id) ON DELETE CASCADE");
        echo "Added FK fk_sub_items_item.\n";
    } else {
        echo "FK fk_sub_items_item already exists.\n";
    }

    // 5) ensure FK order_items.sub_item_id -> sub_items.id exists
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM INFORMATION_SCHEMA.KEY_COLUMN_USAGE WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'order_items' AND COLUMN_NAME = 'sub_item_id' AND REFERENCED_TABLE_NAME = 'sub_items'");
    $stmt->execute();
    if ($stmt->fetchColumn() == 0) {
        $pdo->exec("ALTER TABLE order_items ADD CONSTRAINT fk_order_items_sub_item_id FOREIGN KEY (sub_item_id) REFERENCES sub_items(id) ON DELETE SET NULL");
        echo "Added FK fk_order_items_sub_item_id.\n";
    } else {
        echo "FK fk_order_items_sub_item_id already exists.\n";
    }

    // 6) insert sample parent items if not exists
    $pdo->exec("INSERT INTO items (name, price, quantity, is_parent) 
        SELECT * FROM (SELECT 'Tea' AS name, 0.00 AS price, 0 AS quantity, 1 AS is_parent) AS tmp 
        WHERE NOT EXISTS (SELECT 1 FROM items WHERE name = 'Tea') LIMIT 1");
    $pdo->exec("INSERT INTO items (name, price, quantity, is_parent) 
        SELECT * FROM (SELECT 'Coffee' AS name, 0.00 AS price, 0 AS quantity, 1 AS is_parent) AS tmp 
        WHERE NOT EXISTS (SELECT 1 FROM items WHERE name = 'Coffee') LIMIT 1");
    echo "Inserted sample parent items if missing.\n";

    // 7) insert sample sub_items if missing (uses current item ids)
    $stmt = $pdo->prepare("SELECT id FROM items WHERE name = 'Tea' LIMIT 1"); $stmt->execute(); $teaId = $stmt->fetchColumn();
    if ($teaId) {
        $pdo->exec("INSERT INTO sub_items (item_id, name, price, quantity) SELECT $teaId, 'Masala Tea', 40, 20 FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM sub_items WHERE name = 'Masala Tea' AND item_id = $teaId) LIMIT 1");
        $pdo->exec("INSERT INTO sub_items (item_id, name, price, quantity) SELECT $teaId, 'Cutting Tea', 30, 15 FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM sub_items WHERE name = 'Cutting Tea' AND item_id = $teaId) LIMIT 1");
        $pdo->exec("INSERT INTO sub_items (item_id, name, price, quantity) SELECT $teaId, 'Red Tea', 35, 10 FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM sub_items WHERE name = 'Red Tea' AND item_id = $teaId) LIMIT 1");
    }
    $stmt = $pdo->prepare("SELECT id FROM items WHERE name = 'Coffee' LIMIT 1"); $stmt->execute(); $coffeeId = $stmt->fetchColumn();
    if ($coffeeId) {
        $pdo->exec("INSERT INTO sub_items (item_id, name, price, quantity) SELECT $coffeeId, 'Black Coffee', 60, 12 FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM sub_items WHERE name = 'Black Coffee' AND item_id = $coffeeId) LIMIT 1");
        $pdo->exec("INSERT INTO sub_items (item_id, name, price, quantity) SELECT $coffeeId, 'Coffee with Milk', 70, 10 FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM sub_items WHERE name = 'Coffee with Milk' AND item_id = $coffeeId) LIMIT 1");
    }
    echo "Inserted sample sub-items if missing.\n";

    echo "Migration finished successfully.\n";

} catch (PDOException $e) {
    echo "Migration failed: " . $e->getMessage() . "\n";
    exit(1);
}

?>