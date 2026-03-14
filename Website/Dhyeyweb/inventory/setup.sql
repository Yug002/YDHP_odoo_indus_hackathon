-- Core Inventory Management System Database Setup
-- Run this SQL file to create the database and tables

CREATE DATABASE IF NOT EXISTS core_inventory;
USE core_inventory;

-- Users table
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    email VARCHAR(100) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    full_name VARCHAR(100),
    role ENUM('admin') DEFAULT 'admin',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Categories table
CREATE TABLE IF NOT EXISTS categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    description TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Products table
CREATE TABLE IF NOT EXISTS products (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(200) NOT NULL,
    sku VARCHAR(50) NOT NULL UNIQUE,
    category_id INT,
    description TEXT,
    price DECIMAL(10, 2) DEFAULT 0.00,
    cost_price DECIMAL(10, 2) DEFAULT 0.00,
    quantity INT DEFAULT 0,
    min_stock_level INT DEFAULT 10,
    image VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE SET NULL
);

-- Warehouses table
CREATE TABLE IF NOT EXISTS warehouses (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    address TEXT,
    phone VARCHAR(20),
    manager_name VARCHAR(100),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Inventory table (stock per warehouse)
CREATE TABLE IF NOT EXISTS inventory (
    id INT AUTO_INCREMENT PRIMARY KEY,
    product_id INT NOT NULL,
    warehouse_id INT NOT NULL,
    quantity INT DEFAULT 0,
    last_updated TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
    FOREIGN KEY (warehouse_id) REFERENCES warehouses(id) ON DELETE CASCADE,
    UNIQUE KEY unique_product_warehouse (product_id, warehouse_id)
);

-- Receipts table (incoming stock)
CREATE TABLE IF NOT EXISTS receipts (
    id INT AUTO_INCREMENT PRIMARY KEY,
    receipt_number VARCHAR(50) NOT NULL UNIQUE,
    supplier_name VARCHAR(200),
    warehouse_id INT,
    total_amount DECIMAL(12, 2) DEFAULT 0.00,
    status ENUM('pending', 'received', 'cancelled') DEFAULT 'pending',
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (warehouse_id) REFERENCES warehouses(id) ON DELETE SET NULL
);

-- Receipt items table
CREATE TABLE IF NOT EXISTS receipt_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    receipt_id INT NOT NULL,
    product_id INT NOT NULL,
    quantity INT NOT NULL,
    unit_price DECIMAL(10, 2) DEFAULT 0.00,
    FOREIGN KEY (receipt_id) REFERENCES receipts(id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
);

-- Deliveries table (outgoing stock)
CREATE TABLE IF NOT EXISTS deliveries (
    id INT AUTO_INCREMENT PRIMARY KEY,
    delivery_number VARCHAR(50) NOT NULL UNIQUE,
    customer_name VARCHAR(200),
    warehouse_id INT,
    shipping_address TEXT,
    total_amount DECIMAL(12, 2) DEFAULT 0.00,
    status ENUM('pending', 'shipped', 'delivered', 'cancelled') DEFAULT 'pending',
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (warehouse_id) REFERENCES warehouses(id) ON DELETE SET NULL
);

-- Delivery items table
CREATE TABLE IF NOT EXISTS delivery_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    delivery_id INT NOT NULL,
    product_id INT NOT NULL,
    quantity INT NOT NULL,
    unit_price DECIMAL(10, 2) DEFAULT 0.00,
    FOREIGN KEY (delivery_id) REFERENCES deliveries(id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
);

-- Internal transfers table
CREATE TABLE IF NOT EXISTS internal_transfers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    transfer_number VARCHAR(50) NOT NULL UNIQUE,
    from_warehouse_id INT,
    to_warehouse_id INT,
    status ENUM('pending', 'in_transit', 'completed', 'cancelled') DEFAULT 'pending',
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (from_warehouse_id) REFERENCES warehouses(id) ON DELETE SET NULL,
    FOREIGN KEY (to_warehouse_id) REFERENCES warehouses(id) ON DELETE SET NULL
);

-- Transfer items table
CREATE TABLE IF NOT EXISTS transfer_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    transfer_id INT NOT NULL,
    product_id INT NOT NULL,
    quantity INT NOT NULL,
    FOREIGN KEY (transfer_id) REFERENCES internal_transfers(id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
);

-- Settings table
CREATE TABLE IF NOT EXISTS settings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    setting_key VARCHAR(100) NOT NULL UNIQUE,
    setting_value TEXT
);

-- Insert default admin user (password: admin123)
-- This hash was generated using: password_hash('admin123', PASSWORD_DEFAULT)
INSERT INTO users (username, email, password, full_name, role) VALUES 
('admin', 'admin@coreinventory.com', '$2y$10$xLRrJD.Lz8PVxs8j9vU8Q.sGfTc8MzLJwN7KIq2YZJqKWz8Zr8Rpu', 'System Administrator', 'admin');

-- Insert default settings
INSERT INTO settings (setting_key, setting_value) VALUES 
('company_name', 'Core Inventory'),
('company_email', 'info@coreinventory.com'),
('company_phone', '+1 234 567 8900'),
('company_address', '123 Business Street, City, Country'),
('low_stock_threshold', '10'),
('currency', 'USD'),
('date_format', 'Y-m-d');

-- Insert sample categories
INSERT INTO categories (name, description) VALUES 
('Electronics', 'Electronic devices and accessories'),
('Furniture', 'Office and home furniture'),
('Clothing', 'Apparel and accessories'),
('Food & Beverages', 'Food items and drinks'),
('Office Supplies', 'Stationery and office equipment');

-- Insert sample warehouses
INSERT INTO warehouses (name, address, phone, manager_name) VALUES 
('Main Warehouse', '100 Industrial Park, Building A', '+1 234 567 8901', 'John Smith'),
('Downtown Store', '456 Main Street, Suite 100', '+1 234 567 8902', 'Jane Doe'),
('East Distribution', '789 East Highway, Dock 5', '+1 234 567 8903', 'Mike Johnson');

-- Insert sample products
INSERT INTO products (name, sku, category_id, description, price, cost_price, quantity, min_stock_level) VALUES 
('Laptop Pro 15', 'ELEC-001', 1, 'High-performance laptop with 15-inch display', 1299.99, 950.00, 25, 5),
('Wireless Mouse', 'ELEC-002', 1, 'Ergonomic wireless mouse', 29.99, 15.00, 150, 20),
('USB-C Hub', 'ELEC-003', 1, '7-in-1 USB-C hub adapter', 49.99, 25.00, 75, 15),
('Office Chair Deluxe', 'FURN-001', 2, 'Ergonomic office chair with lumbar support', 299.99, 180.00, 30, 5),
('Standing Desk', 'FURN-002', 2, 'Electric height adjustable desk', 599.99, 350.00, 15, 3),
('T-Shirt Basic', 'CLTH-001', 3, 'Cotton basic t-shirt, various sizes', 19.99, 8.00, 200, 50),
('Denim Jeans', 'CLTH-002', 3, 'Classic fit denim jeans', 49.99, 22.00, 120, 30),
('Coffee Beans Premium', 'FOOD-001', 4, '1kg premium roasted coffee beans', 24.99, 12.00, 80, 20),
('Notebook A5', 'OFFC-001', 5, 'Lined A5 notebook, 200 pages', 9.99, 3.50, 300, 50),
('Ballpoint Pen Set', 'OFFC-002', 5, 'Set of 12 ballpoint pens', 12.99, 4.00, 8, 25);

-- Insert sample inventory (distribute products across warehouses)
INSERT INTO inventory (product_id, warehouse_id, quantity) VALUES 
(1, 1, 15), (1, 2, 7), (1, 3, 3),
(2, 1, 80), (2, 2, 50), (2, 3, 20),
(3, 1, 40), (3, 2, 25), (3, 3, 10),
(4, 1, 15), (4, 2, 10), (4, 3, 5),
(5, 1, 8), (5, 2, 5), (5, 3, 2),
(6, 1, 100), (6, 2, 70), (6, 3, 30),
(7, 1, 60), (7, 2, 40), (7, 3, 20),
(8, 1, 40), (8, 2, 30), (8, 3, 10),
(9, 1, 150), (9, 2, 100), (9, 3, 50),
(10, 1, 4), (10, 2, 3), (10, 3, 1);

-- Insert sample receipts
INSERT INTO receipts (receipt_number, supplier_name, warehouse_id, total_amount, status, notes) VALUES 
('REC-2024-001', 'TechSupply Inc.', 1, 15000.00, 'received', 'Monthly electronics restock'),
('REC-2024-002', 'Office Depot', 1, 2500.00, 'received', 'Office supplies order'),
('REC-2024-003', 'Fashion Wholesale', 2, 8000.00, 'pending', 'Spring collection');

-- Insert sample deliveries
INSERT INTO deliveries (delivery_number, customer_name, warehouse_id, shipping_address, total_amount, status) VALUES 
('DEL-2024-001', 'ABC Corporation', 1, '500 Corporate Blvd, Suite 200', 3599.97, 'delivered'),
('DEL-2024-002', 'XYZ Retail', 2, '123 Shopping Mall, Store 45', 1299.99, 'shipped'),
('DEL-2024-003', 'Small Business LLC', 1, '789 Small St, Office 10', 549.90, 'pending');

-- Insert sample internal transfers
INSERT INTO internal_transfers (transfer_number, from_warehouse_id, to_warehouse_id, status, notes) VALUES 
('TRF-2024-001', 1, 2, 'completed', 'Restock downtown store'),
('TRF-2024-002', 1, 3, 'in_transit', 'Emergency transfer'),
('TRF-2024-003', 2, 3, 'pending', 'Quarterly redistribution');
