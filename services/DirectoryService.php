<?php
require_once 'repositories/DirectoryRepository.php';

/**
 * Сервис для бизнес-логики директорий
 */
class DirectoryService {
    private $directoryRepository;

    /**
     * Конструктор сервиса директорий
     */
    public function __construct() {
        $this->directoryRepository = new DirectoryRepository();
    }

    /**
     * Создание новой директории
     */
    public function addDirectory($user_id, $name, $parent_id = null) {
        $directory = new DirectoryModel($user_id, $name, $parent_id);
        return $this->directoryRepository->create($directory);
    }

    /**
     * Переименование директории
     */
    public function renameDirectory($id, $new_name) {
        return $this->directoryRepository->rename($id, $new_name);
    }

    /**
     * Получение директории по ID
     */
    public function getDirectoryById($id) {
        return $this->directoryRepository->findById($id);
    }

    /**
     * Получение директорий пользователя
     */
    public function getUserDirectories($user_id) {
        return $this->directoryRepository->findByUserId($user_id);
    }

    /**
     * Получение поддиректорий (вложенных папок) для указанной родительской директории
     * @param int $parent_id ID родительской директории
     * @param int $user_id ID пользователя для проверки прав доступа
     * @return array Массив поддиректорий
     */
    public function getSubdirectories($parent_id, $user_id) {
        return $this->directoryRepository->findByParentIdAndUserId($parent_id, $user_id);
    }

    /**
     * Удаление директории
     */
    public function deleteDirectory($id) {
        return $this->directoryRepository->delete($id);
    }
}
