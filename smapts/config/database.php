<?php
/**
 * Database Configuration for SMAPTS
 * Bangalore Institute of Technology
 */

class Database {
    private $host = "localhost";
    private $db_name = "smapts";
    private $username = "root";
    private $password = "";
    private $conn;

    public function getConnection() {
        $this->conn = null;
        
        try {
            $this->conn = new PDO(
                "mysql:host=" . $this->host . ";dbname=" . $this->db_name,
                $this->username,
                $this->password,
                array(PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION)
            );
            $this->conn->exec("set names utf8");
        } catch(PDOException $exception) {
            echo "Connection error: " . $exception->getMessage();
        }
        
        return $this->conn;
    }
}

// Global database connection
$database = new Database();
$db = $database->getConnection();

// Set timezone
date_default_timezone_set('Asia/Kolkata');
?>