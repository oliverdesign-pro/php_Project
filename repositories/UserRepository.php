<?php
require_once 'models/User.php';
require_once 'config/database.php';

/**
 * Репозиторий для работы с пользователями
 */
class UserRepository {
    private $conn;

    /**
     * Конструктор репозитория пользователей
     */
    public function __construct() {
        $database = new DatabaseConfig();
        $this->conn = $database->getConnection();
    }

    /**
     * Получение всех пользователей
     */
    public function findAll() {
        $query = "SELECT id, email, role, created_at FROM users";
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Получение пользователя по ID
     */
    public function findById($id) {
        $query = "SELECT id, email, role, created_at FROM users WHERE id = :id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id', $id);
        $stmt->execute();
        
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        return $result ?: false;
    }

    /**
     * Получение пользователя по email
     */
    public function findByEmail($email) {
        $query = "SELECT * FROM users WHERE email = :email";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':email', $email);
        $stmt->execute();
        
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        return $result ?: false;
    }

    /**
     * Создание нового пользователя
     */
    public function create(User $user) {
        $query = "INSERT INTO users SET email=:email, password=:password, role=:role";
        $stmt = $this->conn->prepare($query);
        
        $stmt->bindParam(":email", $user->email);
        $stmt->bindParam(":password", $user->password);
        $stmt->bindParam(":role", $user->role);
        
        return $stmt->execute();
    }

    /**
     * Обновление пользователя
     */
    public function update($id, $email, $password) {
        $query = "UPDATE users SET email=:email, password=:password WHERE id=:id";
        $stmt = $this->conn->prepare($query);
        
        $stmt->bindParam(":email", $email);
        $stmt->bindParam(":password", $password);
        $stmt->bindParam(":id", $id);
        
        return $stmt->execute();
    }

    /**
     * Удаление пользователя
     */
    public function delete($id) {
        $query = "DELETE FROM users WHERE id = :id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id', $id);
        return $stmt->execute();
    }
}
