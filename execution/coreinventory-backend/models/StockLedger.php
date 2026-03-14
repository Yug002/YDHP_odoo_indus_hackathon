<?php

class StockLedger {
    private $conn;
    private $table_name = "stock_ledger";

    public function __construct($external_conn = null) {
        if ($external_conn) {
            $this->conn = $external_conn; 
        } else {
            $database = new Database();
            $this->conn = $database->getConnection();
        }
    }

    public function record($product_id, $warehouse_id, $movement_type, $quantity_change, $reference_type, $reference_id) {
        $query = "INSERT INTO " . $this->table_name . " 
                  (product_id, warehouse_id, movement_type, quantity_change, reference_type, reference_id) 
                  VALUES (:pid, :wid, :mtype, :qchange, :rtype, :rid)";
                  
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':pid', $product_id);
        $stmt->bindParam(':wid', $warehouse_id);
        $stmt->bindParam(':mtype', $movement_type);
        $stmt->bindParam(':qchange', $quantity_change);
        $stmt->bindParam(':rtype', $reference_type);
        $stmt->bindParam(':rid', $reference_id);
        
        return $stmt->execute();
    }

    public function getHistory($filters = []) {
        $query = "SELECT l.*, p.name as product_name, p.sku, w.name as warehouse_name 
                  FROM " . $this->table_name . " l
                  JOIN products p ON l.product_id = p.id
                  JOIN warehouses w ON l.warehouse_id = w.id
                  ORDER BY l.created_at DESC";
                  
        // Filtering could be appended here if $filters are passed
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        return $stmt->fetchAll();
    }
}
?>
