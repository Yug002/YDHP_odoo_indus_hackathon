<?php

class Stock {
    private $conn;
    private $table_name = "stock";

    public function __construct($external_conn = null) {
        if ($external_conn) {
            $this->conn = $external_conn; // Use existing connection for transaction propagation
        } else {
            $database = new Database();
            $this->conn = $database->getConnection();
        }
    }

    // Get stock by product and warehouse
    public function getStock($product_id, $warehouse_id) {
        $query = "SELECT quantity FROM " . $this->table_name . " WHERE product_id = :pid AND warehouse_id = :wid";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':pid', $product_id);
        $stmt->bindParam(':wid', $warehouse_id);
        $stmt->execute();
        
        if ($row = $stmt->fetch()) {
            return (int)$row['quantity'];
        }
        return 0; // If no record exists, stock is 0
    }

    public function getStockByProduct($product_id) {
        $query = "SELECT s.quantity, w.name as warehouse_name, w.id as warehouse_id 
                  FROM " . $this->table_name . " s 
                  JOIN warehouses w ON s.warehouse_id = w.id 
                  WHERE s.product_id = :pid";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':pid', $product_id);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    // Adjusts stock (either adds or deducts). Creates row if it doesn't exist.
    // Handles database global stock sync trigger logic via code.
    public function adjustStock($product_id, $warehouse_id, $increment) {
        // Find existing
        $currentQuery = "SELECT id, quantity FROM " . $this->table_name . " WHERE product_id = :pid AND warehouse_id = :wid";
        $cstmt = $this->conn->prepare($currentQuery);
        $cstmt->bindParam(':pid', $product_id);
        $cstmt->bindParam(':wid', $warehouse_id);
        $cstmt->execute();

        if ($row = $cstmt->fetch()) {
            // Update
            $new_quantity = $row['quantity'] + $increment;
            if ($new_quantity < 0) return false; // Not enough stock
            
            $uquery = "UPDATE " . $this->table_name . " SET quantity = :qty WHERE id = :id";
            $ustmt = $this->conn->prepare($uquery);
            $ustmt->bindParam(':qty', $new_quantity);
            $ustmt->bindParam(':id', $row['id']);
            $ustmt->execute();
        } else {
            // Insert
            if ($increment < 0) return false; // Can't go negative from 0
            $iquery = "INSERT INTO " . $this->table_name . " (product_id, warehouse_id, quantity) VALUES (:pid, :wid, :qty)";
            $istmt = $this->conn->prepare($iquery);
            $istmt->bindParam(':pid', $product_id);
            $istmt->bindParam(':wid', $warehouse_id);
            $istmt->bindParam(':qty', $increment);
            $istmt->execute();
        }

        // Global Sync (update product total stock)
        $this->syncGlobalStock($product_id);
        return true;
    }

    private function syncGlobalStock($product_id) {
        $squery = "SELECT SUM(quantity) as total FROM " . $this->table_name . " WHERE product_id = :pid";
        $sstmt = $this->conn->prepare($squery);
        $sstmt->bindParam(':pid', $product_id);
        $sstmt->execute();
        $total = $sstmt->fetch()['total'] ?? 0;

        $pquery = "UPDATE products SET stock_quantity = :total WHERE id = :pid";
        $pstmt = $this->conn->prepare($pquery);
        $pstmt->bindParam(':total', $total);
        $pstmt->bindParam(':pid', $product_id);
        $pstmt->execute();
    }
}
?>
