<?php
require_once 'models/File.php';
require_once 'config/database.php';

/**
 * Репозиторий для работы с файлами
 */
class FileRepository {
    private $conn;

    /**
     * Конструктор репозитория файлов
     */
    public function __construct() {
        $database = new DatabaseConfig();
        $this->conn = $database->getConnection();
    }

    /**
     * Получение всех файлов пользователя
     */
    public function findByUserId($user_id) {
        $query = "SELECT * FROM files WHERE user_id = :user_id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':user_id', $user_id);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Получение файла по ID
     */
    public function findById($id) {
        $query = "SELECT * FROM files WHERE id = :id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id', $id);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    /**
     * Создание нового файла
     */
    public function create(File $file) {
        $query = "INSERT INTO files SET user_id=:user_id, directory_id=:directory_id, name=:name, encrypted_name=:encrypted_name, size=:size";
        $stmt = $this->conn->prepare($query);
        
        $stmt->bindParam(":user_id", $file->user_id);
        $stmt->bindParam(":directory_id", $file->directory_id);
        $stmt->bindParam(":name", $file->name);
        $stmt->bindParam(":encrypted_name", $file->encrypted_name);
        $stmt->bindParam(":size", $file->size);
        
        return $stmt->execute();
    }

    /**
     * Переименование файла
     */
    public function rename($id, $new_name) {
        $query = "UPDATE files SET name=:name WHERE id=:id";
        $stmt = $this->conn->prepare($query);
        
        $stmt->bindParam(":name", $new_name);
        $stmt->bindParam(":id", $id);
        
        return $stmt->execute();
    }

    /**
     * Удаление файла
     */
    public function delete($id) {
        $query = "DELETE FROM files WHERE id = :id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id', $id);
        return $stmt->execute();
    }

    /**
     * Получение файлов пользователя в конкретной директории
     */
    public function findByUserIdAndDirectory($user_id, $directory_id) {
        if ($directory_id === null) {
            $query = "SELECT * FROM files WHERE user_id = :user_id AND directory_id IS NULL";
            $stmt = $this->conn->prepare($query);
        } else {
            $query = "SELECT * FROM files WHERE user_id = :user_id AND directory_id = :directory_id";
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':directory_id', $directory_id);
        }
    
        $stmt->bindParam(':user_id', $user_id);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
