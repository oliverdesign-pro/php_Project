<?php
require_once 'models/Share.php';
require_once 'config/database.php';

/**
 * Репозиторий для работы с общим доступом к файлам
 */
class ShareRepository {
    private $conn;

    /**
     * Конструктор репозитория общего доступа
     */
    public function __construct() {
        $database = new DatabaseConfig();
        $this->conn = $database->getConnection();
    }

    /**
     * Получение информации об общем доступе по ID файла
     */
    public function findByFileId($file_id) {
        $query = "SELECT sf.*, u.email as shared_with_email 
                  FROM shared_files sf 
                  JOIN users u ON sf.user_id = u.id 
                  WHERE sf.file_id = :file_id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':file_id', $file_id);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Получение информации об общем доступе по ID пользователя
     */
    public function findByUserId($user_id) {
        $query = "SELECT sf.*, f.name as file_name, f.size as file_size, u.email as owner_email 
                  FROM shared_files sf 
                  JOIN files f ON sf.file_id = f.id 
                  JOIN users u ON f.user_id = u.id 
                  WHERE sf.user_id = :user_id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':user_id', $user_id);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Получение информации об общем доступе по ID файла и ID пользователя
     */
    public function findByFileAndUser($file_id, $user_id) {
        $query = "SELECT * FROM shared_files WHERE file_id = :file_id AND user_id = :user_id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':file_id', $file_id);
        $stmt->bindParam(':user_id', $user_id);
        $stmt->execute();

        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        return $result ?: false;
    }

    /**
     * Создание общего доступа (возвращает ID созданной записи)
     */
    public function create(Share $share) {
        $query = "INSERT INTO shared_files SET file_id=:file_id, user_id=:user_id";
        $stmt = $this->conn->prepare($query);

        $stmt->bindParam(":file_id", $share->file_id);
        $stmt->bindParam(":user_id", $share->user_id);

        if ($stmt->execute()) {
            return $this->conn->lastInsertId();
        }

        return false;
    }

    /**
     * Удаление общего доступа
     */
    public function delete($file_id, $user_id) {
        $query = "DELETE FROM shared_files WHERE file_id = :file_id AND user_id = :user_id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':file_id', $file_id);
        $stmt->bindParam(':user_id', $user_id);
        return $stmt->execute();
    }

    /**
     * Удаление всех общих доступов для файла
     */
    public function deleteByFileId($file_id) {
        $query = "DELETE FROM shared_files WHERE file_id = :file_id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':file_id', $file_id);
        return $stmt->execute();
    }

    /**
     * Удаление всех общих доступов для пользователя
     */
    public function deleteByUserId($user_id) {
        $query = "DELETE FROM shared_files WHERE user_id = :user_id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':user_id', $user_id);
        return $stmt->execute();
    }

    /**
     * Получение количества общих доступов для файла
     */
    public function countByFileId($file_id) {
        $query = "SELECT COUNT(*) as share_count FROM shared_files WHERE file_id = :file_id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':file_id', $file_id);
        $stmt->execute();
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        return $result['share_count'] ?? 0;
    }

    /**
     * Получение всех общих файлов с детальной информацией
     */
    public function findAllSharedFilesWithDetails() {
        $query = "SELECT 
                    sf.id as share_id,
                    sf.file_id,
                    sf.user_id as shared_with_user_id,
                    sf.shared_at,
                    f.name as file_name,
                    f.size as file_size,
                    owner.id as owner_id,
                    owner.email as owner_email,
                    shared_user.email as shared_with_email
                  FROM shared_files sf
                  JOIN files f ON sf.file_id = f.id
                  JOIN users owner ON f.user_id = owner.id
                  JOIN users shared_user ON sf.user_id = shared_user.id
                  ORDER BY sf.shared_at DESC";
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Проверка существования общего доступа
     */
    public function exists($file_id, $user_id) {
        $query = "SELECT COUNT(*) as count FROM shared_files WHERE file_id = :file_id AND user_id = :user_id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':file_id', $file_id);
        $stmt->bindParam(':user_id', $user_id);
        $stmt->execute();
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        return $result['count'] > 0;
    }
}
