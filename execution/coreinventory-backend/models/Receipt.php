<?php

class Receipt {
    private $conn;
    private $table_name = "receipts";

    public function __construct($external_conn = null) {
        if ($external_conn) {
            $this->conn = $external_conn;
        } else {
            $database = new Database();
            $this->conn = $database->getConnection();
        }
    }

    public function create($supplier_name, $warehouse_id) {
        $query = "INSERT INTO " . $this->table_name . " (supplier_name, warehouse_id, status) VALUES (:sup, :wid, 'draft')";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':sup', $supplier_name);
        $stmt->bindParam(':wid', $warehouse_id);
        
        if ($stmt->execute()) {
            return $this->conn->lastInsertId();
        }
        return false;
    }

    public function addItems($receipt_id, $items) {
        $query = "INSERT INTO receipt_items (receipt_id, product_id, quantity) VALUES (:rid, :pid, :qty)";
        $stmt = $this->conn->prepare($query);
        
        foreach ($items as $item) {
            $stmt->bindParam(':rid', $receipt_id);
            $stmt->bindParam(':pid', $item['product_id']);
            $stmt->bindParam(':qty', $item['quantity']);
            $stmt->execute();
        }
        return true;
    }

    public function getById($id) {
        $query = "SELECT * FROM " . $this->table_name . " WHERE id = :id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id', $id);
        $stmt->execute();
        return $stmt->fetch();
    }

    public function getItems($receipt_id) {
        $query = "SELECT * FROM receipt_items WHERE receipt_id = :rid";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':rid', $receipt_id);
        $stmt->execute();
        return $stmt->fetchAll();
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
