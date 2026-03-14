<?php
/**
 * Helper Functions
 * Core Inventory Management System
 */

require_once __DIR__ . '/../config/database.php';

/**
 * Sanitize input data
 * @param string $data
 * @return string
 */
function sanitize($data) {
    return htmlspecialchars(trim($data), ENT_QUOTES, 'UTF-8');
}

/**
 * Format currency
 * @param float $amount
 * @param string $currency
 * @return string
 */
function formatCurrency($amount, $currency = 'USD') {
    $symbols = ['USD' => '$', 'EUR' => '€', 'GBP' => '£'];
    $symbol = $symbols[$currency] ?? '$';
    return $symbol . number_format($amount, 2);
}

/**
 * Format date
 * @param string $date
 * @param string $format
 * @return string
 */
function formatDate($date, $format = 'M d, Y') {
    return date($format, strtotime($date));
}

/**
 * Get system setting
 * @param string $key
 * @param mixed $default
 * @return mixed
 */
function getSetting($key, $default = null) {
    $sql = "SELECT setting_value FROM settings WHERE setting_key = ?";
    $result = dbFetchOne($sql, [$key]);
    return $result ? $result['setting_value'] : $default;
}

/**
 * Update system setting
 * @param string $key
 * @param string $value
 * @return bool
 */
function updateSetting($key, $value) {
    $sql = "INSERT INTO settings (setting_key, setting_value) VALUES (?, ?)
            ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)";
    return dbExecute($sql, [$key, $value]) > 0;
}

/**
 * Get all categories
 * @return array
 */
function getCategories() {
    return dbFetchAll("SELECT * FROM categories ORDER BY name");
}

/**
 * Get all warehouses
 * @return array
 */
function getWarehouses() {
    return dbFetchAll("SELECT * FROM warehouses ORDER BY name");
}

/**
 * Get all products
 * @param array $filters
 * @return array
 */
function getProducts($filters = []) {
    $sql = "SELECT p.*, c.name as category_name 
            FROM products p 
            LEFT JOIN categories c ON p.category_id = c.id";
    $params = [];
    $where = [];
    
    if (!empty($filters['category_id'])) {
        $where[] = "p.category_id = ?";
        $params[] = $filters['category_id'];
    }
    
    if (!empty($filters['search'])) {
        $where[] = "(p.name LIKE ? OR p.sku LIKE ?)";
        $params[] = '%' . $filters['search'] . '%';
        $params[] = '%' . $filters['search'] . '%';
    }
    
    if (!empty($where)) {
        $sql .= " WHERE " . implode(" AND ", $where);
    }
    
    $sql .= " ORDER BY p.name";
    
    return dbFetchAll($sql, $params);
}

/**
 * Get product by ID
 * @param int $id
 * @return array|false
 */
function getProduct($id) {
    $sql = "SELECT p.*, c.name as category_name 
            FROM products p 
            LEFT JOIN categories c ON p.category_id = c.id 
            WHERE p.id = ?";
    return dbFetchOne($sql, [$id]);
}

/**
 * Get low stock products
 * @return array
 */
function getLowStockProducts() {
    $sql = "SELECT p.*, c.name as category_name 
            FROM products p 
            LEFT JOIN categories c ON p.category_id = c.id 
            WHERE p.quantity <= p.min_stock_level 
            ORDER BY p.quantity ASC";
    return dbFetchAll($sql);
}

/**
 * Get inventory by warehouse
 * @param int $warehouseId
 * @return array
 */
function getInventoryByWarehouse($warehouseId = null) {
    $sql = "SELECT i.*, p.name as product_name, p.sku, p.min_stock_level, 
                   w.name as warehouse_name 
            FROM inventory i 
            JOIN products p ON i.product_id = p.id 
            JOIN warehouses w ON i.warehouse_id = w.id";
    $params = [];
    
    if ($warehouseId) {
        $sql .= " WHERE i.warehouse_id = ?";
        $params[] = $warehouseId;
    }
    
    $sql .= " ORDER BY p.name, w.name";
    
    return dbFetchAll($sql, $params);
}

/**
 * Get receipts with filters
 * @param array $filters
 * @return array
 */
function getReceipts($filters = []) {
    $sql = "SELECT r.*, w.name as warehouse_name 
            FROM receipts r 
            LEFT JOIN warehouses w ON r.warehouse_id = w.id";
    $params = [];
    $where = [];
    
    if (!empty($filters['status'])) {
        $where[] = "r.status = ?";
        $params[] = $filters['status'];
    }
    
    if (!empty($filters['warehouse_id'])) {
        $where[] = "r.warehouse_id = ?";
        $params[] = $filters['warehouse_id'];
    }
    
    if (!empty($where)) {
        $sql .= " WHERE " . implode(" AND ", $where);
    }
    
    $sql .= " ORDER BY r.created_at DESC";
    
    return dbFetchAll($sql, $params);
}

/**
 * Get deliveries with filters
 * @param array $filters
 * @return array
 */
function getDeliveries($filters = []) {
    $sql = "SELECT d.*, w.name as warehouse_name 
            FROM deliveries d 
            LEFT JOIN warehouses w ON d.warehouse_id = w.id";
    $params = [];
    $where = [];
    
    if (!empty($filters['status'])) {
        $where[] = "d.status = ?";
        $params[] = $filters['status'];
    }
    
    if (!empty($where)) {
        $sql .= " WHERE " . implode(" AND ", $where);
    }
    
    $sql .= " ORDER BY d.created_at DESC";
    
    return dbFetchAll($sql, $params);
}

/**
 * Get internal transfers
 * @param array $filters
 * @return array
 */
function getTransfers($filters = []) {
    $sql = "SELECT t.*, 
                   fw.name as from_warehouse_name, 
                   tw.name as to_warehouse_name 
            FROM internal_transfers t 
            LEFT JOIN warehouses fw ON t.from_warehouse_id = fw.id 
            LEFT JOIN warehouses tw ON t.to_warehouse_id = tw.id";
    $params = [];
    $where = [];
    
    if (!empty($filters['status'])) {
        $where[] = "t.status = ?";
        $params[] = $filters['status'];
    }
    
    if (!empty($where)) {
        $sql .= " WHERE " . implode(" AND ", $where);
    }
    
    $sql .= " ORDER BY t.created_at DESC";
    
    return dbFetchAll($sql, $params);
}

/**
 * Get dashboard statistics
 * @return array
 */
function getDashboardStats() {
    $stats = [];
    
    // Total products
    $result = dbFetchOne("SELECT COUNT(*) as count FROM products");
    $stats['total_products'] = $result['count'];
    
    // Total stock value
    $result = dbFetchOne("SELECT SUM(quantity * price) as value FROM products");
    $stats['total_value'] = $result['value'] ?? 0;
    
    // Low stock count
    $result = dbFetchOne("SELECT COUNT(*) as count FROM products WHERE quantity <= min_stock_level");
    $stats['low_stock_count'] = $result['count'];
    
    // Pending deliveries
    $result = dbFetchOne("SELECT COUNT(*) as count FROM deliveries WHERE status = 'pending'");
    $stats['pending_deliveries'] = $result['count'];
    
    // Recent receipts (last 30 days)
    $result = dbFetchOne("SELECT COUNT(*) as count FROM receipts WHERE created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)");
    $stats['recent_receipts'] = $result['count'];
    
    // Total warehouses
    $result = dbFetchOne("SELECT COUNT(*) as count FROM warehouses");
    $stats['total_warehouses'] = $result['count'];
    
    return $stats;
}

/**
 * Generate unique number (for receipts, deliveries, etc.)
 * @param string $prefix
 * @param string $table
 * @param string $column
 * @return string
 */
function generateUniqueNumber($prefix, $table, $column) {
    $year = date('Y');
    $sql = "SELECT MAX(CAST(SUBSTRING({$column}, -3) AS UNSIGNED)) as max_num 
            FROM {$table} 
            WHERE {$column} LIKE ?";
    $result = dbFetchOne($sql, [$prefix . '-' . $year . '-%']);
    $nextNum = ($result['max_num'] ?? 0) + 1;
    return $prefix . '-' . $year . '-' . str_pad($nextNum, 3, '0', STR_PAD_LEFT);
}

/**
 * Update inventory quantity
 * @param int $productId
 * @param int $warehouseId
 * @param int $quantityChange (positive to add, negative to subtract)
 * @return bool
 */
function updateInventory($productId, $warehouseId, $quantityChange) {
    // Check if inventory record exists
    $sql = "SELECT id, quantity FROM inventory WHERE product_id = ? AND warehouse_id = ?";
    $existing = dbFetchOne($sql, [$productId, $warehouseId]);
    
    if ($existing) {
        $newQty = $existing['quantity'] + $quantityChange;
        $sql = "UPDATE inventory SET quantity = ? WHERE id = ?";
        dbExecute($sql, [$newQty, $existing['id']]);
    } else {
        $sql = "INSERT INTO inventory (product_id, warehouse_id, quantity) VALUES (?, ?, ?)";
        dbExecute($sql, [$productId, $warehouseId, $quantityChange]);
    }
    
    // Also update total quantity in products table
    $sql = "UPDATE products SET quantity = (
                SELECT COALESCE(SUM(quantity), 0) FROM inventory WHERE product_id = ?
            ) WHERE id = ?";
    dbExecute($sql, [$productId, $productId]);
    
    return true;
}

/**
 * Get receipt items
 * @param int $receiptId
 * @return array
 */
function getReceiptItems($receiptId) {
    $sql = "SELECT ri.*, p.name as product_name, p.sku 
            FROM receipt_items ri 
            JOIN products p ON ri.product_id = p.id 
            WHERE ri.receipt_id = ?";
    return dbFetchAll($sql, [$receiptId]);
}

/**
 * Get delivery items
 * @param int $deliveryId
 * @return array
 */
function getDeliveryItems($deliveryId) {
    $sql = "SELECT di.*, p.name as product_name, p.sku 
            FROM delivery_items di 
            JOIN products p ON di.product_id = p.id 
            WHERE di.delivery_id = ?";
    return dbFetchAll($sql, [$deliveryId]);
}

/**
 * Get transfer items
 * @param int $transferId
 * @return array
 */
function getTransferItems($transferId) {
    $sql = "SELECT ti.*, p.name as product_name, p.sku 
            FROM transfer_items ti 
            JOIN products p ON ti.product_id = p.id 
            WHERE ti.transfer_id = ?";
    return dbFetchAll($sql, [$transferId]);
}
