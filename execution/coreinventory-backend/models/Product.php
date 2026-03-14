<?php

class Product {
    private $conn;
    private $table_name = "products";

    public function __construct() {
        $database = new Database();
        $this->conn = $database->getConnection();
    }

    public function create($name, $sku, $category_id, $uom, $reorder_level = 0) {
        $query = "INSERT INTO " . $this->table_name . " (name, sku, category_id, unit_of_measure, reorder_level) 
                  VALUES (:name, :sku, :cat, :uom, :reorder)";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':name', $name);
        $stmt->bindParam(':sku', $sku);
        $stmt->bindParam(':cat', $category_id);
        $stmt->bindParam(':uom', $uom);
        $stmt->bindParam(':reorder', $reorder_level);
        
        if ($stmt->execute()) {
            return $this->conn->lastInsertId();
        }
        return false;
    }

    public function readAll() {
        $query = "SELECT p.*, c.name as category_name 
                  FROM " . $this->table_name . " p 
                  LEFT JOIN categories c ON p.category_id = c.id
                  ORDER BY p.created_at DESC";
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function update($id, $name, $sku, $category_id, $uom, $reorder_level) {
        $query = "UPDATE " . $this->table_name . " 
                  SET name = :name, sku = :sku, category_id = :cat, unit_of_measure = :uom, reorder_level = :reorder 
                  WHERE id = :id";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':name', $name);
        $stmt->bindParam(':sku', $sku);
        $stmt->bindParam(':cat', $category_id);
        $stmt->bindParam(':uom', $uom);
        $stmt->bindParam(':reorder', $reorder_level);
        $stmt->bindParam(':id', $id);
        
        return $stmt->execute();
    }

    public function delete($id) {
        $query = "DELETE FROM " . $this->table_name . " WHERE id = :id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id', $id);
        return $stmt->execute();
    }

    public function findBySKU($sku) {
        $query = "SELECT * FROM " . $this->table_name . " WHERE sku LIKE :sku";
        $stmt = $this->conn->prepare($query);
        $sku_param = "%$sku%";
        $stmt->bindParam(':sku', $sku_param);
        $stmt->execute();
        return $stmt->fetchAll();
    }
}
?>
