<?php
/**
 * Конфигурация подключения к базе данных
 */
class DatabaseConfig {
    private $host = "localhost";
    private $db_name = "cloud_storage";
    private $username = "root";
    private $password = "tom#100";
    public $conn;

    /**
     * Получение подключения к базе данных
     */
    public function getConnection() {
        $this->conn = null;
        try {
            $this->conn = new PDO(
                "mysql:host=" . $this->host . ";dbname=" . $this->db_name, 
                $this->username, 
                $this->password
            );
            $this->conn->exec("set names utf8");
        } catch(PDOException $exception) {
            echo "Connection error: " . $exception->getMessage();
        }
        return $this->conn;
    }
}
?>