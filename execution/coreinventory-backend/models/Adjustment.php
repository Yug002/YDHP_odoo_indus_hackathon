<?php

class Adjustment {
    private $conn;
    private $table_name = "adjustments";

    public function __construct($external_conn = null) {
        if ($external_conn) {
            $this->conn = $external_conn;
        } else {
            $database = new Database();
            $this->conn = $database->getConnection();
        }
    }

    public function create($product_id, $warehouse_id, $system_qty, $counted_qty, $reason) {
        $difference = $counted_qty - $system_qty;
        
        $query = "INSERT INTO " . $this->table_name . " 
                  (product_id, warehouse_id, system_quantity, counted_quantity, difference, reason, status) 
                  VALUES (:pid, :wid, :sys, :count, :diff, :reason, 'draft')";
                  
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':pid', $product_id);
        $stmt->bindParam(':wid', $warehouse_id);
        $stmt->bindParam(':sys', $system_qty);
        $stmt->bindParam(':count', $counted_qty);
        $stmt->bindParam(':diff', $difference);
        $stmt->bindParam(':reason', $reason);
        
        if ($stmt->execute()) {
            return $this->conn->lastInsertId();
        }
        return false;
    }

    public function getById($id) {
        $query = "SELECT * FROM " . $this->table_name . " WHERE id = :id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id', $id);
        $stmt->execute();
        return $stmt->fetch();
    }

    public function updateStatus($id, $status) {
        $query = "UPDATE " . $this->table_name . " SET status = :status WHERE id = :id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':status', $status);
        $stmt->bindParam(':id', $id);
        return $stmt->execute();
    }
}
?>
