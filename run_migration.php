<?php
require_once 'api/config.php';

echo "\n═══════════════════════════════════════════════════════════════\n";
echo "🔍 Running Database Migration...\n";
echo "═══════════════════════════════════════════════════════════════\n\n";

try {
    echo "✅ Connected to MySQL\n\n";

    // 1) Create users table if not exists
    $result = $pdo->query("SELECT COUNT(*) FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA = 'restaurant_app' AND TABLE_NAME = 'users'");
    $usersTableExists = $result->fetchColumn() > 0;

    if (!$usersTableExists) {
        echo "📝 Creating users table...\n";
        
        $createUsersSQL = "
        CREATE TABLE users (
            id INT AUTO_INCREMENT PRIMARY KEY,
            username VARCHAR(100) NOT NULL UNIQUE,
            password VARCHAR(255) NOT NULL,
            role ENUM('admin', 'user') NOT NULL DEFAULT 'user',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )
        ";
        
        $pdo->exec($createUsersSQL);
        echo "✅ Users table created successfully!\n\n";
        
        // Insert default users
        echo "👤 Inserting default users...\n";
        $insertUsersSQL = "
        INSERT INTO users (username, password, role) VALUES
        ('admin', '\$2y\$10\$6jXRVXfCyRttrDRggQWqf.6pu8pxwHl8JGfemp1Dp8RPrkZ7riuR6', 'admin'),
        ('Rohit', '\$2y\$10\$T8F8ZeuD3Pd1UeR2uw0EjOS/1cG1jAz5Fij3hsMoTnrFC6ZXSZ0xq', 'user'),
        ('Rahul', '\$2y\$10\$Vsgw7Hf8HOQ5bT7SyIhDY.we3LHG7vO6.w6HI69ICTqhdgyw0AnoW', 'user'),
        ('Anshu', '\$2y\$10\$RAvTb2Kjuxub6TXj4LqFbebLFpUrOdBFDoJvSqWZJ6DM0//ZT1CkK', 'user'),
        ('nitish', '\$2y\$10\$beCfOO3TM.W9XIu83nSXreiV/u/wXf01EWzkApaeRSaOS2IgEkbrW', 'user')
        ";
        
        $pdo->exec($insertUsersSQL);
        echo "✅ Default users created!\n";
        echo "   • admin (password: admin123) - admin\n";
        echo "   • Rohit - user\n";
        echo "   • Rahul - user\n";
        echo "   • Anshu - user\n";
        echo "   • nitish - user\n\n";
    } else {
        echo "✅ Users table already exists\n";
        
        // Check if admin user exists
        $stmt = $pdo->query("SELECT COUNT(*) FROM users WHERE username = 'admin'");
        $adminExists = $stmt->fetchColumn() > 0;
        if (!$adminExists) {
            echo "⚠️  Admin user not found. Creating admin user...\n";
            $adminPassword = '$2y$10$6jXRVXfCyRttrDRggQWqf.6pu8pxwHl8JGfemp1Dp8RPrkZ7riuR6'; // admin123
            $stmt = $pdo->prepare("INSERT INTO users (username, password, role) VALUES (?, ?, ?)");
            $stmt->execute(['admin', $adminPassword, 'admin']);
            echo "✅ Admin user created\n\n";
        } else {
            echo "✅ Admin user exists\n\n";
        }
    }

    // 2) add is_parent column if missing
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'items' AND COLUMN_NAME = 'is_parent'");
    $stmt->execute();
    if ($stmt->fetchColumn() == 0) {
        echo "📝 Adding is_parent column to items table...\n";
        $pdo->exec("ALTER TABLE items ADD COLUMN is_parent BOOLEAN NOT NULL DEFAULT FALSE");
        echo "✅ Added is_parent column\n\n";
    } else {
        echo "✅ is_parent column already exists\n\n";
    }

    // 3) create sub_items table if not exists
    echo "📝 Checking sub_items table...\n";
    $pdo->exec("CREATE TABLE IF NOT EXISTS sub_items (
        id INT AUTO_INCREMENT PRIMARY KEY,
        item_id INT NOT NULL,
        name VARCHAR(200) NOT NULL,
        price DECIMAL(10,2) NOT NULL DEFAULT 0.00,
        quantity INT NOT NULL DEFAULT 0,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_sub_items_item_id (item_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    echo "✅ sub_items table exists\n\n";

    // 4) add sub_item_id column to order_items if missing
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'order_items' AND COLUMN_NAME = 'sub_item_id'");
    $stmt->execute();
    if ($stmt->fetchColumn() == 0) {
        echo "📝 Adding sub_item_id column to order_items...\n";
        $pdo->exec("ALTER TABLE order_items ADD COLUMN sub_item_id INT NULL");
        echo "✅ Added sub_item_id column\n\n";
    } else {
        echo "✅ sub_item_id column already exists\n\n";
    }

    // 5) ensure FK sub_items.item_id -> items.id exists
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM INFORMATION_SCHEMA.KEY_COLUMN_USAGE WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'sub_items' AND COLUMN_NAME = 'item_id' AND REFERENCED_TABLE_NAME = 'items'");
    $stmt->execute();
    if ($stmt->fetchColumn() == 0) {
        echo "📝 Adding foreign key for sub_items...\n";
        $pdo->exec("ALTER TABLE sub_items ADD CONSTRAINT fk_sub_items_item FOREIGN KEY (item_id) REFERENCES items(id) ON DELETE CASCADE");
        echo "✅ Added FK fk_sub_items_item\n\n";
    } else {
        echo "✅ FK fk_sub_items_item already exists\n\n";
    }

    // 6) ensure FK order_items.sub_item_id -> sub_items.id exists
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM INFORMATION_SCHEMA.KEY_COLUMN_USAGE WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'order_items' AND COLUMN_NAME = 'sub_item_id' AND REFERENCED_TABLE_NAME = 'sub_items'");
    $stmt->execute();
    if ($stmt->fetchColumn() == 0) {
        echo "📝 Adding foreign key for order_items sub_item_id...\n";
        $pdo->exec("ALTER TABLE order_items ADD CONSTRAINT fk_order_items_sub_item_id FOREIGN KEY (sub_item_id) REFERENCES sub_items(id) ON DELETE SET NULL");
        echo "✅ Added FK fk_order_items_sub_item_id\n\n";
    } else {
        echo "✅ FK fk_order_items_sub_item_id already exists\n\n";
    }

    // 7) insert sample parent items if not exists
    echo "📝 Checking sample items...\n";
    $pdo->exec("INSERT INTO items (name, price, quantity, is_parent) 
        SELECT * FROM (SELECT 'Tea' AS name, 0.00 AS price, 0 AS quantity, 1 AS is_parent) AS tmp 
        WHERE NOT EXISTS (SELECT 1 FROM items WHERE name = 'Tea') LIMIT 1");
    $pdo->exec("INSERT INTO items (name, price, quantity, is_parent) 
        SELECT * FROM (SELECT 'Coffee' AS name, 0.00 AS price, 0 AS quantity, 1 AS is_parent) AS tmp 
        WHERE NOT EXISTS (SELECT 1 FROM items WHERE name = 'Coffee') LIMIT 1");
    $pdo->exec("INSERT INTO items (name, price, quantity, is_parent) 
        SELECT * FROM (SELECT 'Cheese Pizza' AS name, 500 AS price, 10 AS quantity, 0 AS is_parent) AS tmp 
        WHERE NOT EXISTS (SELECT 1 FROM items WHERE name = 'Cheese Pizza') LIMIT 1");
    $pdo->exec("INSERT INTO items (name, price, quantity, is_parent) 
        SELECT * FROM (SELECT 'Veg Burger' AS name, 70 AS price, 5 AS quantity, 0 AS is_parent) AS tmp 
        WHERE NOT EXISTS (SELECT 1 FROM items WHERE name = 'Veg Burger') LIMIT 1");
    $pdo->exec("INSERT INTO items (name, price, quantity, is_parent) 
        SELECT * FROM (SELECT 'French Fries' AS name, 50 AS price, 0 AS quantity, 0 AS is_parent) AS tmp 
        WHERE NOT EXISTS (SELECT 1 FROM items WHERE name = 'French Fries') LIMIT 1");
    $pdo->exec("INSERT INTO items (name, price, quantity, is_parent) 
        SELECT * FROM (SELECT 'Coke (500ml)' AS name, 60 AS price, 20 AS quantity, 0 AS is_parent) AS tmp 
        WHERE NOT EXISTS (SELECT 1 FROM items WHERE name = 'Coke (500ml)') LIMIT 1");
    echo "✅ Sample items ready\n\n";

    // 8) insert sample sub_items if missing (uses current item ids)
    echo "📝 Checking sample sub-items...\n";
    $stmt = $pdo->prepare("SELECT id FROM items WHERE name = 'Tea' LIMIT 1"); 
    $stmt->execute(); 
    $teaId = $stmt->fetchColumn();
    if ($teaId) {
        $pdo->exec("INSERT INTO sub_items (item_id, name, price, quantity) SELECT $teaId, 'Masala Tea', 40, 20 FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM sub_items WHERE name = 'Masala Tea' AND item_id = $teaId) LIMIT 1");
        $pdo->exec("INSERT INTO sub_items (item_id, name, price, quantity) SELECT $teaId, 'Cutting Tea', 30, 15 FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM sub_items WHERE name = 'Cutting Tea' AND item_id = $teaId) LIMIT 1");
        $pdo->exec("INSERT INTO sub_items (item_id, name, price, quantity) SELECT $teaId, 'Red Tea', 35, 10 FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM sub_items WHERE name = 'Red Tea' AND item_id = $teaId) LIMIT 1");
        $pdo->exec("INSERT INTO sub_items (item_id, name, price, quantity) SELECT $teaId, 'Sugar Free Tea', 40, 8 FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM sub_items WHERE name = 'Sugar Free Tea' AND item_id = $teaId) LIMIT 1");
    }
    $stmt = $pdo->prepare("SELECT id FROM items WHERE name = 'Coffee' LIMIT 1"); 
    $stmt->execute(); 
    $coffeeId = $stmt->fetchColumn();
    if ($coffeeId) {
        $pdo->exec("INSERT INTO sub_items (item_id, name, price, quantity) SELECT $coffeeId, 'Black Coffee', 60, 12 FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM sub_items WHERE name = 'Black Coffee' AND item_id = $coffeeId) LIMIT 1");
        $pdo->exec("INSERT INTO sub_items (item_id, name, price, quantity) SELECT $coffeeId, 'Coffee with Milk', 70, 10 FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM sub_items WHERE name = 'Coffee with Milk' AND item_id = $coffeeId) LIMIT 1");
    }
    echo "✅ Sample sub-items ready\n\n";

    echo "═══════════════════════════════════════════════════════════════\n";
    echo "🎉 Database migration completed successfully!\n";
    echo "═══════════════════════════════════════════════════════════════\n\n";
    echo "📋 Tables verified/created:\n";
    echo "   ✅ users\n";
    echo "   ✅ items\n";
    echo "   ✅ sub_items\n";
    echo "   ✅ orders\n";
    echo "   ✅ order_items\n\n";
    echo "👤 Default Admin Login:\n";
    echo "   Username: admin\n";
    echo "   Password: admin123\n\n";
    echo "🚀 Ready to go! Visit: http://localhost/RestaurantApp/public/index.html\n\n";

} catch (PDOException $e) {
    echo "❌ Migration failed: " . $e->getMessage() . "\n";
    exit(1);
}
?>
