<?php

class Database {
    private $host = "127.0.0.1";
    private $db_name = "coreinventory";
    private $username = "root";
    private $password = ""; // Change according to XAMPP default or specific setup
    public $conn;

    public function getConnection() {
        $this->conn = null;
        try {
            $this->conn = new PDO(
                "mysql:host=" . $this->host . ";dbname=" . $this->db_name, 
                $this->username, 
                $this->password
            );
            $this->conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            $this->conn->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        } catch(PDOException $exception) {
            // For production, avoid exposing detailed errors.
            echo "Connection error: " . $exception->getMessage();
            exit();
        }
        return $this->conn;
    }
}
?>
