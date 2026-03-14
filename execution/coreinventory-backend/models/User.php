<?php

class User {
    private $conn;
    private $table_name = "users";

    public function __construct() {
        $database = new Database();
        $this->conn = $database->getConnection();
    }

    public function create($name, $email, $password, $role) {
        $query = "INSERT INTO " . $this->table_name . " (name, email, password, role) VALUES (:name, :email, :password, :role)";
        $stmt = $this->conn->prepare($query);

        $hashed = password_hash($password, PASSWORD_BCRYPT);
        
        $stmt->bindParam(":name", $name);
        $stmt->bindParam(":email", $email);
        $stmt->bindParam(":password", $hashed);
        $stmt->bindParam(":role", $role);

        if ($stmt->execute()) {
            return $this->conn->lastInsertId();
        }
        return false;
    }

    public function findByEmail($email) {
        $query = "SELECT * FROM " . $this->table_name . " WHERE email = :email LIMIT 0,1";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":email", $email);
        $stmt->execute();
        
        if ($stmt->rowCount() > 0) {
            return $stmt->fetch(PDO::FETCH_ASSOC);
        }
        return null;
    }

    public function updatePassword($email, $new_password) {
        $query = "UPDATE " . $this->table_name . " SET password = :password WHERE email = :email";
        $stmt = $this->conn->prepare($query);
        
        $hashed = password_hash($new_password, PASSWORD_BCRYPT);
        $stmt->bindParam(":password", $hashed);
        $stmt->bindParam(":email", $email);
        
        return $stmt->execute();
    }
    
    // OTP Methods
    public function logOTP($email, $otp, $expires_at) {
        $query = "INSERT INTO password_resets (email, otp, expires_at) VALUES (:email, :otp, :expires_at)";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':email', $email);
        $stmt->bindParam(':otp', $otp);
        $stmt->bindParam(':expires_at', $expires_at);
        return $stmt->execute();
    }
    
    public function verifyOTP($email, $otp) {
        $query = "SELECT * FROM password_resets WHERE email = :email AND otp = :otp AND used = 0 AND expires_at > NOW() ORDER BY created_at DESC LIMIT 1";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':email', $email);
        $stmt->bindParam(':otp', $otp);
        $stmt->execute();
        
        if($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            // Mark as used
            $update = "UPDATE password_resets SET used = 1 WHERE id = :id";
            $ustmt = $this->conn->prepare($update);
            $ustmt->bindParam(':id', $row['id']);
            $ustmt->execute();
            return true;
        }
        return false;
    }
}
?>
