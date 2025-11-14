USE restaurant_app;

-- Add is_parent column to items if missing (works with conditional execution)
DELIMITER $$
DROP PROCEDURE IF EXISTS add_is_parent$$
CREATE PROCEDURE add_is_parent()
BEGIN
  IF NOT EXISTS (
    SELECT * FROM INFORMATION_SCHEMA.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'items' AND COLUMN_NAME = 'is_parent'
  ) THEN
    ALTER TABLE items ADD COLUMN is_parent BOOLEAN NOT NULL DEFAULT FALSE;
  END IF;
END$$
CALL add_is_parent();
DROP PROCEDURE IF EXISTS add_is_parent$$
DELIMITER ;

-- Create sub_items table if not exists
CREATE TABLE IF NOT EXISTS sub_items (
  id INT AUTO_INCREMENT PRIMARY KEY,
  item_id INT NOT NULL,
  name VARCHAR(200) NOT NULL,
  price DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  quantity INT NOT NULL DEFAULT 0,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_sub_items_item_id (item_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Add sub_item_id column to order_items if missing
DELIMITER $$
DROP PROCEDURE IF EXISTS add_sub_item_col$$
CREATE PROCEDURE add_sub_item_col()
BEGIN
  IF NOT EXISTS (
    SELECT * FROM INFORMATION_SCHEMA.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'order_items' AND COLUMN_NAME = 'sub_item_id'
  ) THEN
    ALTER TABLE order_items ADD COLUMN sub_item_id INT NULL;
  END IF;
END$$
CALL add_sub_item_col();
DROP PROCEDURE IF EXISTS add_sub_item_col$$
DELIMITER ;

-- Add foreign key from sub_items.item_id -> items.id if missing
ALTER TABLE sub_items
  ADD CONSTRAINT IF NOT EXISTS fk_sub_items_item FOREIGN KEY (item_id) REFERENCES items(id) ON DELETE CASCADE;

-- Add foreign key from order_items.sub_item_id -> sub_items.id if missing
-- MySQL doesn't support ADD CONSTRAINT IF NOT EXISTS directly for foreign keys, so check information_schema
DELIMITER $$
DROP PROCEDURE IF EXISTS add_orderitems_fk$$
CREATE PROCEDURE add_orderitems_fk()
BEGIN
  DECLARE cnt INT DEFAULT 0;
  SELECT COUNT(*) INTO cnt FROM INFORMATION_SCHEMA.KEY_COLUMN_USAGE
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'order_items' AND COLUMN_NAME = 'sub_item_id' AND REFERENCED_TABLE_NAME = 'sub_items';
  IF cnt = 0 THEN
    ALTER TABLE order_items ADD CONSTRAINT fk_order_items_sub_item_id FOREIGN KEY (sub_item_id) REFERENCES sub_items(id) ON DELETE SET NULL;
  END IF;
END$$
CALL add_orderitems_fk();
DROP PROCEDURE IF EXISTS add_orderitems_fk$$
DELIMITER ;

-- Ensure sub_items has foreign key to items (again, safe check)
DELIMITER $$
DROP PROCEDURE IF EXISTS ensure_fk_sub_items$$
CREATE PROCEDURE ensure_fk_sub_items()
BEGIN
  DECLARE cnt INT DEFAULT 0;
  SELECT COUNT(*) INTO cnt FROM INFORMATION_SCHEMA.KEY_COLUMN_USAGE
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'sub_items' AND COLUMN_NAME = 'item_id' AND REFERENCED_TABLE_NAME = 'items';
  IF cnt = 0 THEN
    ALTER TABLE sub_items ADD CONSTRAINT fk_sub_items_item FOREIGN KEY (item_id) REFERENCES items(id) ON DELETE CASCADE;
  END IF;
END$$
CALL ensure_fk_sub_items();
DROP PROCEDURE IF EXISTS ensure_fk_sub_items$$
DELIMITER ;

-- Optional: insert sample parent items and sub_items if not present
INSERT INTO items (name, price, quantity, is_parent)
SELECT 'Tea', 0.00, 0, 1 FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM items WHERE name = 'Tea');

INSERT INTO items (name, price, quantity, is_parent)
SELECT 'Coffee', 0.00, 0, 1 FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM items WHERE name = 'Coffee');

-- Insert sample sub-items if not present
INSERT INTO sub_items (item_id, name, price, quantity)
SELECT (SELECT id FROM items WHERE name='Tea'), 'Masala Tea', 40, 20
FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM sub_items WHERE name = 'Masala Tea' AND item_id = (SELECT id FROM items WHERE name='Tea'));

INSERT INTO sub_items (item_id, name, price, quantity)
SELECT (SELECT id FROM items WHERE name='Tea'), 'Cutting Tea', 30, 15
FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM sub_items WHERE name = 'Cutting Tea' AND item_id = (SELECT id FROM items WHERE name='Tea'));

INSERT INTO sub_items (item_id, name, price, quantity)
SELECT (SELECT id FROM items WHERE name='Coffee'), 'Black Coffee', 60, 12
FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM sub_items WHERE name = 'Black Coffee' AND item_id = (SELECT id FROM items WHERE name='Coffee'));

SELECT 'MIGRATION_COMPLETED' AS status;
