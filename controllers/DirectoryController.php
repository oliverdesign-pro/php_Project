<?php
require_once 'services/DirectoryService.php';
require_once 'services/FileService.php';
require_once 'middleware/AuthMiddleware.php';
require_once 'utils/Response.php';

/**
 * Контроллер для управления директориями
 */
class DirectoryController {
    private $directoryService;
    private $fileService;
    private $authMiddleware;

    /**
     * Конструктор контроллера директорий
     */
    public function __construct() {
        $this->directoryService = new DirectoryService();
        $this->fileService = new FileService();
        $this->authMiddleware = new AuthMiddleware();
    }

    /**
     * Создание новой директории
     */
    public function addDirectory() {
        $this->authMiddleware->checkAuth();

        $input = json_decode(file_get_contents('php://input'), true);

        if (!isset($input['name'])) {
            Response::sendError("Требуется указать имя каталога", 400);
            return;
        }

        $user_id = $this->authMiddleware->getCurrentUserId();
        $name = $input['name'];
        $parent_id = $input['parent_id'] ?? null;

        $success = $this->directoryService->addDirectory($user_id, $name, $parent_id);

        if ($success) {
            Response::sendJson(["message" => "Каталог успешно добавлен"]);
        } else {
            Response::sendError("Не удалось добавить каталог", 500);
        }
    }

    /**
     * Переименование директории
     */
    public function renameDirectory() {
        $this->authMiddleware->checkAuth();

        $input = json_decode(file_get_contents('php://input'), true);

        if (!isset($input['id']) || !isset($input['new_name'])) {
            Response::sendError("Требуется ID каталога и новое имя", 400);
            return;
        }

        $user_id = $this->authMiddleware->getCurrentUserId();

        // Проверяем, что пользователь является владельцем директории
        $directory = $this->directoryService->getDirectoryById($input['id']);
        if (!$directory || $directory['user_id'] != $user_id) {
            Response::sendError("Доступ к этому каталогу запрещен", 403);
            return;
        }

        $success = $this->directoryService->renameDirectory($input['id'], $input['new_name']);

        if ($success) {
            Response::sendJson(["message" => "Каталог успешно переименован"]);
        } else {
            Response::sendError("Не удалось переименовать каталог", 500);
        }
    }

    /**
     * Получение директории по ID с полной информацией:
     * данные директории, список файлов и вложенных папок
     */
    public function getDirectory($id) {
        $this->authMiddleware->checkAuth();

        $user_id = $this->authMiddleware->getCurrentUserId();

        // Получаем информацию о директории
        $directory = $this->directoryService->getDirectoryById($id);
        if (!$directory) {
            Response::sendError("Каталог не найден", 404);
            return;
        }

        // Проверяем доступ к директории
        if ($directory['user_id'] != $user_id) {
            Response::sendError("Доступ к этому каталогу запрещен", 403);
            return;
        }

        // Получаем файлы в этой директории
        $files = $this->fileService->getUserFilesInDirectory($user_id, $id);

        // Получаем вложенные папки (поддиректории)
        $subdirectories = $this->directoryService->getSubdirectories($id, $user_id);

        // Формируем полный ответ с информацией о директории, файлах и подпапках
        $response = [
            "directory" => [
                "id" => $directory['id'],
                "name" => $directory['name'],
                "user_id" => $directory['user_id'],
                "parent_id" => $directory['parent_id'],
                "created_at" => $directory['created_at']
            ],
            "files" => $files,
            "subdirectories" => $subdirectories,
            "summary" => [
                "files_count" => count($files),
                "subdirectories_count" => count($subdirectories),
                "total_items" => count($files) + count($subdirectories)
            ]
        ];

        Response::sendJson($response);
    }

    /**
     * Удаление директории
     */
    public function deleteDirectory($id) {
        $this->authMiddleware->checkAuth();

        $user_id = $this->authMiddleware->getCurrentUserId();

        // Проверяем, что пользователь является владельцем директории
        $directory = $this->directoryService->getDirectoryById($id);
        if (!$directory || $directory['user_id'] != $user_id) {
            Response::sendError("Доступ к этому каталогу запрещен", 403);
            return;
        }

        // Проверяем, что директория пуста (нет файлов и подпапок)
        $files = $this->fileService->getUserFilesInDirectory($user_id, $id);
        $subdirectories = $this->directoryService->getSubdirectories($id, $user_id);

        if (!empty($files) || !empty($subdirectories)) {
            Response::sendError("Не удается удалить непустой каталог. Пожалуйста, сначала удалите все файлы и подкаталоги.", 400);
            return;
        }

        $success = $this->directoryService->deleteDirectory($id);

        if ($success) {
            Response::sendJson(["message" => "Каталог успешно удален"]);
        } else {
            Response::sendError("Не удалось удалить каталог", 500);
        }
    }
}
