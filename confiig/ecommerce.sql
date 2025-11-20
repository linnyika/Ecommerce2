-- ==================== CREATE DATABASE ====================
CREATE DATABASE IF NOT EXISTS ecommerce;
USE ecommerce;

-- ==================== CREATE TABLES ====================

-- Users table
CREATE TABLE users (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    role ENUM('admin', 'customer', 'seller', 'delivery', 'accountant') NOT NULL,
    password VARCHAR(255) DEFAULT 'password123',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Products table
CREATE TABLE products (
    id INT PRIMARY KEY AUTO_INCREMENT,
    seller_id INT,
    sku VARCHAR(50) UNIQUE NOT NULL,
    name VARCHAR(200) NOT NULL,
    description TEXT,
    price DECIMAL(10,2) NOT NULL,
    currency VARCHAR(10) DEFAULT 'USD',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (seller_id) REFERENCES users(id)
);

-- Orders table
CREATE TABLE orders (
    id INT PRIMARY KEY AUTO_INCREMENT,
    customer_id INT NOT NULL,
    seller_id INT NOT NULL,
    total DECIMAL(10,2) NOT NULL,
    status ENUM('Pending', 'Confirmed', 'Paid', 'Shipped', 'Delivered', 'Cancelled') NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (customer_id) REFERENCES users(id),
    FOREIGN KEY (seller_id) REFERENCES users(id)
);

-- Order items table
CREATE TABLE order_items (
    id INT PRIMARY KEY AUTO_INCREMENT,
    order_id INT NOT NULL,
    product_id INT NOT NULL,
    quantity INT NOT NULL,
    unit_price DECIMAL(10,2) NOT NULL,
    FOREIGN KEY (order_id) REFERENCES orders(id),
    FOREIGN KEY (product_id) REFERENCES products(id)
);

-- Payments table
CREATE TABLE payments (
    id INT PRIMARY KEY AUTO_INCREMENT,
    order_id INT NOT NULL,
    amount DECIMAL(10,2) NOT NULL,
    method VARCHAR(50) NOT NULL,
    status ENUM('Pending', 'Completed', 'Failed', 'Refunded') NOT NULL,
    transaction_ref VARCHAR(100),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (order_id) REFERENCES orders(id)
);

-- Inventory table
CREATE TABLE inventories (
    id INT PRIMARY KEY AUTO_INCREMENT,
    product_id INT UNIQUE NOT NULL,
    stock INT NOT NULL,
    reserved INT DEFAULT 0,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (product_id) REFERENCES products(id)
);

-- Order audit table (for AFTER DELETE trigger)
CREATE TABLE order_audit (
    id INT PRIMARY KEY AUTO_INCREMENT,
    order_id INT,
    action VARCHAR(50),
    audit_data JSON,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Sales reports table
CREATE TABLE sales_reports (
    id INT PRIMARY KEY AUTO_INCREMENT,
    report_type VARCHAR(100),
    report_data JSON,
    generated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- ==================== INSERT SAMPLE DATA ====================

-- Insert users
INSERT INTO users (name, email, role) VALUES
('Admin User', 'admin@shop.com', 'admin'),
('Alice Seller', 'alice@sellers.com', 'seller'),
('Bob Customer', 'bob@customers.com', 'customer'),
('Delivery Driver', 'driver@shop.com', 'delivery'),
('Finance Manager', 'finance@shop.com', 'accountant');

-- Insert products
INSERT INTO products (seller_id, sku, name, description, price) VALUES
(2, 'LAP-001', 'Laptop Pro 14', 'Powerful 14-inch laptop', 1200.00),
(2, 'PHN-001', 'Smartphone', 'Latest smartphone', 699.00),
(2, 'BOK-001', 'Programming Book', 'Learn database programming', 45.00);

-- Insert orders
INSERT INTO orders (customer_id, seller_id, total, status) VALUES
(3, 2, 1899.00, 'Confirmed'),
(3, 2, 90.00, 'Paid');

-- Insert order items
INSERT INTO order_items (order_id, product_id, quantity, unit_price) VALUES
(1, 1, 1, 1200.00),
(1, 2, 1, 699.00),
(2, 3, 2, 45.00);

-- Insert payments
INSERT INTO payments (order_id, amount, method, status, transaction_ref) VALUES
(1, 1899.00, 'Credit Card', 'Completed', 'TXN123456'),
(2, 90.00, 'Credit Card', 'Completed', 'TXN123457');

-- Insert inventory
INSERT INTO inventories (product_id, stock) VALUES
(1, 15),
(2, 25),
(3, 100);

-- ==================== CREATE TRIGGERS ====================

DELIMITER //

-- 1. AFTER INSERT Trigger - Update inventory when order is placed
CREATE TRIGGER after_order_insert 
AFTER INSERT ON order_items
FOR EACH ROW
BEGIN
    UPDATE inventories 
    SET stock = stock - NEW.quantity,
        reserved = reserved + NEW.quantity,
        updated_at = NOW()
    WHERE product_id = NEW.product_id;
END//

-- 2. BEFORE UPDATE Trigger - Prevent negative stock
CREATE TRIGGER before_inventory_update 
BEFORE UPDATE ON inventories
FOR EACH ROW
BEGIN
    IF NEW.stock < 0 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Stock cannot be negative';
    END IF;
END//

-- 3. AFTER DELETE Trigger - Log deleted orders
CREATE TRIGGER after_order_delete 
AFTER DELETE ON orders
FOR EACH ROW
BEGIN
    INSERT INTO order_audit (order_id, action, audit_data)
    VALUES (OLD.id, 'DELETE', JSON_OBJECT(
        'customer_id', OLD.customer_id,
        'total', OLD.total,
        'status', OLD.status,
        'deleted_at', NOW()
    ));
END//

DELIMITER ;

-- ==================== CREATE STORED PROCEDURES ====================

DELIMITER //

-- Stored Procedure WITHOUT parameters - Get sales summary
CREATE PROCEDURE GetSalesSummary()
BEGIN
    SELECT 
        COUNT(*) as total_orders,
        SUM(total) as total_revenue,
        AVG(total) as average_order_value,
        MAX(created_at) as latest_order
    FROM orders;
END//

-- Stored Procedure WITH parameters - Get customer orders
CREATE PROCEDURE GetCustomerOrders(IN customer_id INT)
BEGIN
    SELECT 
        o.id as order_id,
        o.total,
        o.status,
        o.created_at,
        COUNT(oi.id) as item_count,
        SUM(oi.quantity) as total_items
    FROM orders o
    LEFT JOIN order_items oi ON o.id = oi.order_id
    WHERE o.customer_id = customer_id
    GROUP BY o.id;
END//

-- Stored Procedure for sales report
CREATE PROCEDURE GenerateSalesReport(IN start_date DATE, IN end_date DATE)
BEGIN
    SELECT 
        DATE(created_at) as sale_date,
        COUNT(*) as orders_count,
        SUM(total) as daily_revenue,
        AVG(total) as avg_order_value
    FROM orders
    WHERE DATE(created_at) BETWEEN start_date AND end_date
    GROUP BY DATE(created_at)
    ORDER BY sale_date;
END//

DELIMITER ;

-- ==================== CREATE USERS & GRANT PRIVILEGES ====================

-- Create users for different roles
CREATE USER IF NOT EXISTS 'customer_user'@'localhost' IDENTIFIED BY 'customer123';
CREATE USER IF NOT EXISTS 'seller_user'@'localhost' IDENTIFIED BY 'seller123';
CREATE USER IF NOT EXISTS 'admin_user'@'localhost' IDENTIFIED BY 'admin123';
CREATE USER IF NOT EXISTS 'delivery_user'@'localhost' IDENTIFIED BY 'delivery123';
CREATE USER IF NOT EXISTS 'accountant_user'@'localhost' IDENTIFIED BY 'accountant123';

-- Grant privileges based on roles
GRANT SELECT ON ecommerce.products TO 'customer_user'@'localhost';
GRANT SELECT, INSERT ON ecommerce.orders TO 'customer_user'@'localhost';
GRANT SELECT, INSERT ON ecommerce.order_items TO 'customer_user'@'localhost';

GRANT SELECT, INSERT, UPDATE ON ecommerce.products TO 'seller_user'@'localhost';
GRANT SELECT, INSERT, UPDATE ON ecommerce.inventories TO 'seller_user'@'localhost';
GRANT SELECT ON ecommerce.orders TO 'seller_user'@'localhost';

GRANT SELECT ON ecommerce.orders TO 'delivery_user'@'localhost';
GRANT UPDATE ON ecommerce.orders TO 'delivery_user'@'localhost';

GRANT SELECT ON ecommerce.orders TO 'accountant_user'@'localhost';
GRANT SELECT ON ecommerce.payments TO 'accountant_user'@'localhost';
GRANT EXECUTE ON PROCEDURE ecommerce.GetSalesSummary TO 'accountant_user'@'localhost';

GRANT ALL PRIVILEGES ON ecommerce.* TO 'admin_user'@'localhost';

FLUSH PRIVILEGES;