<?php
require_once 'services/UserService.php';
require_once 'middleware/AuthMiddleware.php';
require_once 'utils/Response.php';

/**
 * Контроллер для административных функций
 */
class AdminController {
    private $userService;
    private $authMiddleware;

    /**
     * Конструктор контроллера администратора
     */
    public function __construct() {
        $this->userService = new UserService();
        $this->authMiddleware = new AuthMiddleware();
    }

    /**
     * Получение списка всех пользователей (только для админов)
     */
    public function listUsers() {
        $this->authMiddleware->checkAdmin();

        $users = $this->userService->getAllUsers();
        Response::sendJson($users);
    }

    /**
     * Получение пользователя по ID (только для админов)
     */
    public function getUser($id) {
        $this->authMiddleware->checkAdmin();

        $user = $this->userService->getUserById($id);
        if ($user) {
            Response::sendJson($user);
        } else {
            Response::sendError("Пользователь не найден", 404);
        }
    }

    /**
     * Удаление пользователя (только для админов)
     */
    public function deleteUser($id) {
        $this->authMiddleware->checkAdmin();

        // Проверяем существование пользователя
        if (!$this->userService->userExists($id)) {
            Response::sendError("Пользователь не найден", 404);
            return;
        }

        // Нельзя удалить самого себя
        $current_user_id = $this->authMiddleware->getCurrentUserId();
        if ($id == $current_user_id) {
            Response::sendError("Не удается удалить вашу собственную учетную запись", 400);
            return;
        }

        $success = $this->userService->deleteUser($id);
        if ($success) {
            Response::sendJson(["message" => "Пользователь успешно удален"]);
        } else {
            Response::sendError("Не удалось удалить пользователя", 500);
        }
    }

    /**
     * Обновление пользователя (только для админов)
     */
    public function updateUser($id) {
        $this->authMiddleware->checkAdmin();

        // Проверяем существование пользователя
        if (!$this->userService->userExists($id)) {
            Response::sendError("Пользователь не найден", 404);
            return;
        }

        $input = json_decode(file_get_contents('php://input'), true);

        if (!isset($input['email']) || !isset($input['password'])) {
            Response::sendError("Требуется указать адрес электронной почты и пароль", 400);
            return;
        }

        $success = $this->userService->updateUser($id, $input['email'], $input['password']);

        if ($success) {
            Response::sendJson(["message" => "Пользователь успешно обновился"]);
        } else {
            Response::sendError("Не удалось обновить пользователя", 500);
        }
    }
}
