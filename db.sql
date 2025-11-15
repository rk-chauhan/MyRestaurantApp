-- db.sql
CREATE DATABASE IF NOT EXISTS restaurant_app CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE restaurant_app;

-- Users table
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(100) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('admin', 'user') NOT NULL DEFAULT 'user',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Items table
CREATE TABLE items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(200) NOT NULL,
    price DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    quantity INT NOT NULL DEFAULT 0,
    is_parent BOOLEAN NOT NULL DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Orders table
CREATE TABLE orders (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NULL,
    total DECIMAL(12,2) NOT NULL,
    status ENUM('pending', 'completed', 'cancelled') DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
);

-- Sub-items (variants) table
CREATE TABLE sub_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    item_id INT NOT NULL,
    name VARCHAR(200) NOT NULL,
    price DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    quantity INT NOT NULL DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (item_id) REFERENCES items(id) ON DELETE CASCADE
);

-- Order items table
CREATE TABLE order_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT NOT NULL,
    item_id INT NOT NULL,
    qty INT NOT NULL,
    price DECIMAL(10,2) NOT NULL,
    sub_item_id INT NULL,
    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
    FOREIGN KEY (item_id) REFERENCES items(id) ON DELETE RESTRICT,
    FOREIGN KEY (sub_item_id) REFERENCES sub_items(id) ON DELETE SET NULL
);

-- Sample user data
INSERT INTO users (username, password, role) VALUES
('admin', '$2y$10$6jXRVXfCyRttrDRggQWqf.6pu8pxwHl8JGfemp1Dp8RPrkZ7riuR6', 'admin'),
('Rohit', '$2y$10$T8F8ZeuD3Pd1UeR2uw0EjOS/1cG1jAz5Fij3hsMoTnrFC6ZXSZ0xq', 'user'),
('Rahul', '$2y$10$Vsgw7Hf8HOQ5bT7SyIhDY.we3LHG7vO6.w6HI69ICTqhdgyw0AnoW', 'user'),
('Anshu', '$2y$10$RAvTb2Kjuxub6TXj4LqFbebLFpUrOdBFDoJvSqWZJ6DM0//ZT1CkK', 'user'),
('nitish', '$2y$10$beCfOO3TM.W9XIu83nSXreiV/u/wXf01EWzkApaeRSaOS2IgEkbrW', 'user');

-- Sample menu items
INSERT INTO items (name, price, quantity, is_parent) VALUES
('Tea', 0.00, 0, 1),
('Coffee', 0.00, 0, 1),
('Cheese Pizza', 500, 10, 0),
('Veg Burger', 70, 5, 0),
('French Fries', 50, 0, 0),
('Coke (500ml)', 60, 20, 0);

-- Sample sub-items (variants) for parent items
INSERT INTO sub_items (item_id, name, price, quantity) VALUES
(1, 'Masala Tea', 40, 20),
(1, 'Cutting Tea', 30, 15),
(1, 'Red Tea', 35, 10),
(1, 'Sugar Free Tea', 40, 8),
(2, 'Black Coffee', 60, 12),
(2, 'Coffee with Milk', 70, 10);