<?php
require_once 'services/ShareService.php';
require_once 'services/FileService.php';
require_once 'services/UserService.php';
require_once 'middleware/AuthMiddleware.php';
require_once 'utils/Response.php';

/**
 * Контроллер для управления общим доступом к файлам и их скачиванием
 */
class ShareController {
    private $shareService;
    private $fileService;
    private $userService;
    private $authMiddleware;

    /**
     * Конструктор контроллера общего доступа
     */
    public function __construct() {
        $this->shareService = new ShareService();
        $this->fileService = new FileService();
        $this->userService = new UserService();
        $this->authMiddleware = new AuthMiddleware();
    }

    /**
     * Скачивание файла (если у пользователя есть доступ)
     */
    public function downloadFile($file_id) {
        $this->authMiddleware->checkAuth();

        $user_id = $this->authMiddleware->getCurrentUserId();

        // Проверяем доступ к файлу
        if (!$this->fileService->hasAccessToFile($user_id, $file_id)) {
            Response::sendError("Доступ к этому файлу запрещен", 403);
            return;
        }

        // Получаем информацию о файле для скачивания
        $file_info = $this->fileService->getFileForDownload($file_id, $user_id);
        if (!$file_info) {
            Response::sendError("Файл не найден или доступ к нему запрещен", 404);
            return;
        }

        // Отправляем файл для скачивания
        Response::sendFile($file_info['file_path'], $file_info['file_name']);
    }

    /**
     * Предоставление общего доступа к файлу пользователю
     */
    public function shareFile($file_id, $target_user_id) {
        $this->authMiddleware->checkAuth();

        $current_user_id = $this->authMiddleware->getCurrentUserId();

        // Проверяем существование файла
        if (!$this->fileService->fileExists($file_id)) {
            Response::sendError("Файл не найден", 404);
            return;
        }

        // Проверяем существование целевого пользователя
        if (!$this->userService->userExists($target_user_id)) {
            Response::sendError("Указанный пользователь не найден", 404);
            return;
        }

        // Проверяем, является ли текущий пользователь владельцем файла
        $file_owner = $this->fileService->getFileOwner($file_id);
        if ($file_owner != $current_user_id) {
            Response::sendError("Вы можете делиться только теми файлами, которые принадлежат вам", 403);
            return;
        }

        // Нельзя предоставить доступ самому себе
        if ($target_user_id == $current_user_id) {
            Response::sendError("Не удается поделиться файлом с самим собой", 400);
            return;
        }

        $success = $this->shareService->shareFile($file_id, $target_user_id);
        if ($success) {
            Response::sendJson(["message" => "Успешно предоставлен общий доступ к файлу"]);
        } else {
            Response::sendError("Не удалось предоставить общий доступ к файлу", 500);
        }
    }

    /**
     * Удаление общего доступа к файлу у пользователя
     */
    public function removeShare($file_id, $target_user_id) {
        $this->authMiddleware->checkAuth();

        $current_user_id = $this->authMiddleware->getCurrentUserId();

        // Проверяем существование файла
        if (!$this->fileService->fileExists($file_id)) {
            Response::sendError("Файл не найден", 404);
            return;
        }

        // Проверяем существование целевого пользователя
        if (!$this->userService->userExists($target_user_id)) {
            Response::sendError("Указанный пользователь не найден", 404);
            return;
        }

        // Проверяем, является ли текущий пользователь владельцем файла
        $file_owner = $this->fileService->getFileOwner($file_id);
        if ($file_owner != $current_user_id) {
            Response::sendError("Вы можете управлять общим доступом только к тем файлам, которые принадлежат вам", 403);
            return;
        }

        $success = $this->shareService->removeShare($file_id, $target_user_id);
        if ($success) {
            Response::sendJson(["message" => "Общий доступ успешно удален"]);
        } else {
            Response::sendError("Не удалось удалить общий доступ", 500);
        }
    }

    /**
     * Создание записи о совместном доступе через POST с JSON телом
     */
    public function addShare() {
        $this->authMiddleware->checkAuth();

        $input = json_decode(file_get_contents('php://input'), true);

        // Валидация обязательных полей
        if (!isset($input['file_id']) || !isset($input['user_id'])) {
            Response::sendError("Требуются file_id и user_id", 400);
            return;
        }

        $file_id = $input['file_id'];
        $user_id = $input['user_id'];
        $current_user_id = $this->authMiddleware->getCurrentUserId();

        // Проверяем существование файла
        if (!$this->fileService->fileExists($file_id)) {
            Response::sendError("Файл не найден", 404);
            return;
        }

        // Проверяем существование целевого пользователя
        if (!$this->userService->userExists($user_id)) {
            Response::sendError("Указанный пользователь не найден", 404);
            return;
        }

        // Проверяем, является ли текущий пользователь владельцем файла
        $file_owner = $this->fileService->getFileOwner($file_id);
        if ($file_owner != $current_user_id) {
            Response::sendError("Вы можете делиться только теми файлами, которые принадлежат вам", 403);
            return;
        }

        // Нельзя предоставить доступ самому себе
        if ($user_id == $current_user_id) {
            Response::sendError("Не удается поделиться файлом с самим собой", 400);
            return;
        }

        $success = $this->shareService->shareFile($file_id, $user_id);
        if ($success) {
            Response::sendJson([
                "message" => "Успешно предоставлен общий доступ к файлу",
                "share_id" => $success
            ], 201);
        } else {
            Response::sendError("Не удалось предоставить общий доступ к файлу", 500);
        }
    }
}
