CREATE DATABASE IF NOT EXISTS laundry_management;
USE laundry_management;

DROP TABLE IF EXISTS inventory_logs;
DROP TABLE IF EXISTS payments;
DROP TABLE IF EXISTS order_items;
DROP TABLE IF EXISTS orders;
DROP TABLE IF EXISTS services;
DROP TABLE IF EXISTS inventory;
DROP TABLE IF EXISTS customers;
DROP TABLE IF EXISTS users;

CREATE TABLE customers (
    customer_id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(120) NOT NULL,
    contact_number VARCHAR(20) NOT NULL
);

CREATE TABLE services (
    service_id INT AUTO_INCREMENT PRIMARY KEY,
    service_name ENUM('Wash', 'Wash-Dry-Fold', 'Dry Clean') NOT NULL UNIQUE,
    price_per_kilo DECIMAL(10,2) NOT NULL
);

CREATE TABLE orders (
    order_id INT AUTO_INCREMENT PRIMARY KEY,
    customer_id INT NOT NULL,
    total_weight DECIMAL(10,2) NOT NULL,
    service_type ENUM('Wash', 'Wash-Dry-Fold', 'Dry Clean') NOT NULL,
    total_price DECIMAL(10,2) NOT NULL,
    status ENUM('Pending', 'Washing', 'Drying', 'Ready', 'Claimed') NOT NULL DEFAULT 'Pending',
    date_created DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    ready_at DATETIME NULL,
    CONSTRAINT fk_orders_customer FOREIGN KEY (customer_id) REFERENCES customers(customer_id) ON DELETE CASCADE
);

CREATE TABLE order_items (
    item_id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT NOT NULL,
    description VARCHAR(255) NOT NULL,
    weight DECIMAL(10,2) NOT NULL,
    CONSTRAINT fk_items_order FOREIGN KEY (order_id) REFERENCES orders(order_id) ON DELETE CASCADE
);

CREATE TABLE inventory (
    inventory_id INT AUTO_INCREMENT PRIMARY KEY,
    item_name VARCHAR(120) NOT NULL,
    quantity DECIMAL(10,2) NOT NULL DEFAULT 0,
    unit VARCHAR(20) NOT NULL
);

CREATE TABLE users (
    user_id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('Admin', 'Staff') NOT NULL
);

CREATE TABLE payments (
    payment_id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT NOT NULL UNIQUE,
    amount_paid DECIMAL(10,2) NOT NULL,
    change_amount DECIMAL(10,2) NOT NULL DEFAULT 0,
    payment_method VARCHAR(20) NOT NULL DEFAULT 'Cash',
    payment_date DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_payments_order FOREIGN KEY (order_id) REFERENCES orders(order_id) ON DELETE CASCADE
);

CREATE TABLE inventory_logs (
    log_id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT NOT NULL,
    item_name VARCHAR(120) NOT NULL,
    quantity_used DECIMAL(10,2) NOT NULL,
    date_logged DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_logs_order FOREIGN KEY (order_id) REFERENCES orders(order_id) ON DELETE CASCADE
);

INSERT INTO users (username, password, role) VALUES
('admin', 'admin123', 'Admin'),
('staff', 'staff123', 'Staff');

INSERT INTO customers (name, contact_number) VALUES
('Juan Dela Cruz', '09171234567'),
('Maria Santos', '09181234567'),
('Pedro Reyes', '09191234567');

INSERT INTO services (service_name, price_per_kilo) VALUES
('Wash', 45.00),
('Wash-Dry-Fold', 70.00),
('Dry Clean', 120.00);

INSERT INTO inventory (item_name, quantity, unit) VALUES
('Detergent', 30.00, 'L'),
('Fabric Conditioner', 20.00, 'L'),
('Bleach', 15.00, 'L'),
('Laundry Bags', 150.00, 'pcs');

INSERT INTO orders (customer_id, total_weight, service_type, total_price, status, date_created) VALUES
(1, 5.00, 'Wash-Dry-Fold', 350.00, 'Pending', NOW()),
(2, 3.50, 'Wash', 157.50, 'Washing', NOW()),
(3, 2.00, 'Dry Clean', 240.00, 'Ready', NOW());

INSERT INTO order_items (order_id, description, weight) VALUES
(1, 'Mixed clothes and towels', 5.00),
(2, 'School uniforms', 3.50),
(3, 'Formal wear', 2.00);

INSERT INTO payments (order_id, amount_paid, change_amount, payment_method, payment_date) VALUES
(3, 300.00, 60.00, 'Cash', NOW());

INSERT INTO inventory_logs (order_id, item_name, quantity_used, date_logged) VALUES
(1, 'Detergent', 0.25, NOW()),
(1, 'Fabric Conditioner', 0.15, NOW()),
(2, 'Detergent', 0.18, NOW());

