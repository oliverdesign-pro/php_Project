<?php
require_once 'services/ShareService.php';
require_once 'services/FileService.php';
require_once 'middleware/AuthMiddleware.php';
require_once 'utils/Response.php';

/**
 * Контроллер для получения информации об общем доступе
 */
class ShareInfoController {
    private $shareService;
    private $fileService;
    private $authMiddleware;

    /**
     * Конструктор контроллера информации о шаринге
     */
    public function __construct() {
        $this->shareService = new ShareService();
        $this->fileService = new FileService();
        $this->authMiddleware = new AuthMiddleware();
    }

    /**
     * Получение информации об общем доступе для файла
     */
    public function getShareInfo($file_id) {
        $this->authMiddleware->checkAuth();

        $current_user_id = $this->authMiddleware->getCurrentUserId();

        // Проверяем существование файла
        if (!$this->fileService->fileExists($file_id)) {
            Response::sendError("Файл не найден", 404);
            return;
        }

        // Проверяем, является ли текущий пользователь владельцем файла
        $file_owner = $this->fileService->getFileOwner($file_id);
        if ($file_owner != $current_user_id) {
            Response::sendError("Вы можете просматривать информацию об общем доступе только для тех файлов, которые принадлежат вам", 403);
            return;
        }

        $shareInfo = $this->shareService->getShareInfo($file_id);
        Response::sendJson([
            "file_id" => $file_id,
            "shared_with" => $shareInfo
        ]);
    }

    /**
     * Получение общих файлов для текущего пользователя
     */
    public function getSharedFiles() {
        $this->authMiddleware->checkAuth();

        $user_id = $this->authMiddleware->getCurrentUserId();
        $shared_files = $this->shareService->getSharedFiles($user_id);

        Response::sendJson($shared_files);
    }
}
