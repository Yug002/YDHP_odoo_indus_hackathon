<?php

class Delivery {
    private $conn;
    private $table_name = "deliveries";

    public function __construct($external_conn = null) {
        if ($external_conn) {
            $this->conn = $external_conn;
        } else {
            $database = new Database();
            $this->conn = $database->getConnection();
        }
    }

    public function create($customer_name, $warehouse_id) {
        $query = "INSERT INTO " . $this->table_name . " (customer_name, warehouse_id, status) VALUES (:cust, :wid, 'draft')";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':cust', $customer_name);
        $stmt->bindParam(':wid', $warehouse_id);
        
        if ($stmt->execute()) {
            return $this->conn->lastInsertId();
        }
        return false;
    }

    public function addItems($delivery_id, $items) {
        $query = "INSERT INTO delivery_items (delivery_id, product_id, quantity) VALUES (:did, :pid, :qty)";
        $stmt = $this->conn->prepare($query);
        
        foreach ($items as $item) {
            $stmt->bindParam(':did', $delivery_id);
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

    public function getItems($delivery_id) {
        $query = "SELECT * FROM delivery_items WHERE delivery_id = :did";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':did', $delivery_id);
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
