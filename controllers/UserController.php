<?php
require_once 'services/UserService.php';
require_once 'middleware/AuthMiddleware.php';
require_once 'utils/Response.php';

/**
 * Контроллер для управления пользователями
 */
class UserController {
    private $userService;
    private $authMiddleware;

    /**
     * Конструктор контроллера пользователей
     */
    public function __construct() {
        $this->userService = new UserService();
        $this->authMiddleware = new AuthMiddleware();
    }

    /**
     * Получение списка пользователей
     */
    public function listUsers() {
        $this->authMiddleware->checkAuth();

        $users = $this->userService->getAllUsers();
        Response::sendJson($users);
    }

    /**
     * Получение пользователя по ID
     */
    public function getUser($id) {
        $this->authMiddleware->checkAuth();

        $user = $this->userService->getUserById($id);
        if ($user) {
            Response::sendJson($user);
        } else {
            Response::sendError("User not found", 404);
        }
    }

    /**
     * Поиск пользователя по email
     */
    public function searchUser($email) {
        $this->authMiddleware->checkAuth();

        // Декодируем email (может быть закодирован в URL)
        $email = urldecode($email);

        if (empty($email)) {
            Response::sendError("Email parameter is required", 400);
            return;
        }

        $user = $this->userService->getUserByEmail($email);
        if ($user) {
            Response::sendJson($user);
        } else {
            Response::sendError("User not found", 404);
        }
    }

    /**
     * Обновление пользователя
     */
    public function updateUser() {
        $this->authMiddleware->checkAuth();

        $user_id = $this->authMiddleware->getCurrentUserId();
        $input = json_decode(file_get_contents('php://input'), true);

        if (!isset($input['email']) || !isset($input['password'])) {
            Response::sendError("Email and password are required", 400);
            return;
        }

        $success = $this->userService->updateUser($user_id, $input['email'], $input['password']);

        if ($success) {
            Response::sendJson(["message" => "User updated successfully"]);
        } else {
            Response::sendError("Failed to update user", 500);
        }
    }
}
