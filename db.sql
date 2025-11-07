-- db.sql
CREATE DATABASE IF NOT EXISTS restaurant_app CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE restaurant_app;


CREATE TABLE items (
id INT AUTO_INCREMENT PRIMARY KEY,
name VARCHAR(200) NOT NULL,
price DECIMAL(10,2) NOT NULL DEFAULT 0.00,
quantity INT NOT NULL DEFAULT 0,
created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);


CREATE TABLE orders (
id INT AUTO_INCREMENT PRIMARY KEY,
total DECIMAL(12,2) NOT NULL,
created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);


CREATE TABLE order_items (
id INT AUTO_INCREMENT PRIMARY KEY,
order_id INT NOT NULL,
item_id INT NOT NULL,
qty INT NOT NULL,
price DECIMAL(10,2) NOT NULL,
FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
FOREIGN KEY (item_id) REFERENCES items(id) ON DELETE RESTRICT
);


-- sample data
INSERT INTO items (name, price, quantity) VALUES
('Cheese Pizza', 500, 10),
('Veg Burger', 70, 5),
('French Fries', 50, 0),
('Coke (500ml)', 60, 20);