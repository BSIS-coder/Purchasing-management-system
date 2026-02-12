<?php
require_once 'config.php';

class Database {
    private $host = DB_HOST;
    private $db_name = DB_NAME;
    private $username = DB_USER;
    private $password = DB_PASS;
    private $conn;
    
    // Get database connection
    public function getConnection() {
        $this->conn = null;
        
        try {
            $this->conn = new PDO("mysql:host=" . $this->host . ";dbname=" . $this->db_name, $this->username, $this->password);
            $this->conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            $this->conn->exec("set names utf8");
        } catch(PDOException $exception) {
            echo "Connection error: " . $exception->getMessage();
        }
        
        return $this->conn;
    }
    
    // Close database connection
    public function closeConnection() {
        $this->conn = null;
    }
    
    // Execute query and return results as an array
    public function query($sql, $params = []) {
        try {
            $stmt = $this->conn->prepare($sql);
            $stmt->execute($params);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch(PDOException $exception) {
            echo "Query error: " . $exception->getMessage();
            return false;
        }
    }
    
    // Execute query and return a single row
    public function querySingle($sql, $params = []) {
        try {
            $stmt = $this->conn->prepare($sql);
            $stmt->execute($params);
            return $stmt->fetch(PDO::FETCH_ASSOC);
        } catch(PDOException $exception) {
            echo "Query error: " . $exception->getMessage();
            return false;
        }
    }
    
    // Execute query that modifies data (INSERT, UPDATE, DELETE)
    public function execute($sql, $params = []) {
        try {
            $stmt = $this->conn->prepare($sql);
            $result = $stmt->execute($params);
            return $result;
        } catch(PDOException $exception) {
            echo "Execution error: " . $exception->getMessage();
            return false;
        }
    }
    
    // Get the last inserted ID
    public function lastInsertId() {
        return $this->conn->lastInsertId();
    }
    
    // Count rows in a table based on a condition
    public function count($table, $condition = "", $params = []) {
        $sql = "SELECT COUNT(*) as count FROM " . $table;
        
        if (!empty($condition)) {
            $sql .= " WHERE " . $condition;
        }
        
        try {
            $stmt = $this->conn->prepare($sql);
            $stmt->execute($params);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            return $row['count'];
        } catch(PDOException $exception) {
            echo "Count error: " . $exception->getMessage();
            return false;
        }
    }
}
?>