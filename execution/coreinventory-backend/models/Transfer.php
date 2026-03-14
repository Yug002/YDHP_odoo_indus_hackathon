<?php

class Transfer {
    private $conn;
    private $table_name = "transfers";

    public function __construct($external_conn = null) {
        if ($external_conn) {
            $this->conn = $external_conn;
        } else {
            $database = new Database();
            $this->conn = $database->getConnection();
        }
    }

    public function create($from_warehouse, $to_warehouse) {
        $query = "INSERT INTO " . $this->table_name . " (from_warehouse, to_warehouse, status) VALUES (:fwid, :twid, 'draft')";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':fwid', $from_warehouse);
        $stmt->bindParam(':twid', $to_warehouse);
        
        if ($stmt->execute()) {
            return $this->conn->lastInsertId();
        }
        return false;
    }

    public function addItems($transfer_id, $items) {
        $query = "INSERT INTO transfer_items (transfer_id, product_id, quantity) VALUES (:tid, :pid, :qty)";
        $stmt = $this->conn->prepare($query);
        
        foreach ($items as $item) {
            $stmt->bindParam(':tid', $transfer_id);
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

    public function getItems($transfer_id) {
        $query = "SELECT * FROM transfer_items WHERE transfer_id = :tid";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':tid', $transfer_id);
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
