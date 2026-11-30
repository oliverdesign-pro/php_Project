<?php
require_once 'services/AuthService.php';
require_once 'utils/Response.php';

/**
 * Middleware для проверки аутентификации
 */
class AuthMiddleware {
    private $authService;

    /**
     * Конструктор middleware
     */
    public function __construct() {
        $this->authService = new AuthService();
    }

    /**
     * Проверка аутентификации
     */
    public function checkAuth() {
        if (!$this->authService->isAuthenticated()) {
            error_log("AuthMiddleware: Authentication failed");
            Response::sendError("Unauthorized access. Please login first.", 401);
            exit;
        }
        return true;
    }

    /**
     * Проверка роли администратора
     */
    public function checkAdmin() {
        if (!$this->authService->isAdmin()) {
            error_log("AuthMiddleware: Admin access required");
            Response::sendError("Admin access required", 403);
            exit;
        }
        return true;
    }

    /**
     * Получение ID текущего пользователя
     */
    public function getCurrentUserId() {
        return $this->authService->getCurrentUserId();
    }

    /**
     * Получение email текущего пользователя
     */
    public function getCurrentUserEmail() {
        return $this->authService->getCurrentUserEmail();
    }
}
