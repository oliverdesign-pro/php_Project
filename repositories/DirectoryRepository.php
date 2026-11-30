<?php
require_once 'models/DirectoryModel.php';
require_once 'config/database.php';

/**
 * Репозиторий для работы с директориями
 */
class DirectoryRepository {
    private $conn;

    /**
     * Конструктор репозитория директорий
     */
    public function __construct() {
        $database = new DatabaseConfig();
        $this->conn = $database->getConnection();
    }

    /**
     * Получение всех директорий пользователя
     */
    public function findByUserId($user_id) {
        $query = "SELECT * FROM directories WHERE user_id = :user_id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':user_id', $user_id);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Получение директории по ID
     */
    public function findById($id) {
        $query = "SELECT * FROM directories WHERE id = :id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id', $id);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    /**
     * Получение поддиректорий по ID родительской директории и пользователю
     * @param int $parent_id ID родительской директории
     * @param int $user_id ID пользователя
     * @return array Массив поддиректорий
     */
    public function findByParentIdAndUserId($parent_id, $user_id) {
        $query = "SELECT * FROM directories WHERE parent_id = :parent_id AND user_id = :user_id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':parent_id', $parent_id);
        $stmt->bindParam(':user_id', $user_id);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Создание новой директории
     */
    public function create(DirectoryModel $directory) {
        $query = "INSERT INTO directories SET user_id=:user_id, name=:name, parent_id=:parent_id";
        $stmt = $this->conn->prepare($query);

        $stmt->bindParam(":user_id", $directory->user_id);
        $stmt->bindParam(":name", $directory->name);
        $stmt->bindParam(":parent_id", $directory->parent_id);

        return $stmt->execute();
    }

    /**
     * Переименование директории
     */
    public function rename($id, $new_name) {
        $query = "UPDATE directories SET name=:name WHERE id=:id";
        $stmt = $this->conn->prepare($query);

        $stmt->bindParam(":name", $new_name);
        $stmt->bindParam(":id", $id);

        return $stmt->execute();
    }

    /**
     * Удаление директории
     */
    public function delete($id) {
        $query = "DELETE FROM directories WHERE id = :id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id', $id);
        return $stmt->execute();
    }
}
