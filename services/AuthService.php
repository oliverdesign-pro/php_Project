<?php
require_once 'repositories/UserRepository.php';

/**
 * Сервис для аутентификации
 */
class AuthService {
    private $userRepository;

    /**
     * Конструктор сервиса аутентификации
     */
    public function __construct() {
        $this->userRepository = new UserRepository();
    }

    /**
     * Безопасный запуск сессии
     */
    private function startSession() {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
    }

    /**
     * Вход пользователя в систему
     */
    public function login($email, $password) {
        error_log("AuthService: Attempting login for email: " . $email);

        $user = $this->userRepository->findByEmail($email);

        if (!$user) {
            error_log("AuthService: User not found with email: " . $email);
            return false;
        }

        error_log("AuthService: User found - ID: " . $user['id'] . ", Email: " . $user['email']);

        // Проверяем пароль
        if (password_verify($password, $user['password'])) {
            error_log("AuthService: Password verification SUCCESS");
            // Успешная аутентификация
            $this->startSession();

            // Регенерируем ID сессии для безопасности
            session_regenerate_id(true);

            $_SESSION['user_id'] = $user['id'];
            $_SESSION['user_email'] = $user['email'];
            $_SESSION['user_role'] = $user['role'];
            $_SESSION['authenticated'] = true;
            $_SESSION['login_time'] = time();

            error_log("AuthService: Session started for user ID: " . $user['id']);
            return true;
        } else {
            error_log("AuthService: Password verification FAILED");
            return false;
        }
    }

    /**
     * Выход пользователя из системы (полное уничтожение сессии)
     */
    public function logout() {
        $this->startSession();

        // Очищаем все данные сессии
        $_SESSION = array();

        // Если нужно уничтожить куку сессии
        if (ini_get("session.use_cookies")) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000,
                $params["path"], $params["domain"],
                $params["secure"], $params["httponly"]
            );
        }

        // Полностью уничтожаем сессию
        session_destroy();

        error_log("AuthService: User logged out successfully");
        return true;
    }

    /**
     * Сброс пароля
     */
    public function resetPassword($email) {
        $user = $this->userRepository->findByEmail($email);
        if ($user) {
            // В реальном приложении здесь была бы отправка email
            $new_password = bin2hex(random_bytes(8));
            $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);

            $this->userRepository->update($user['id'], $user['email'], $hashed_password);

            return $new_password; // В реальном приложении отправляем по email
        }
        return false;
    }

    /**
     * Проверка аутентификации (строгая проверка)
     */
    public function isAuthenticated() {
        $this->startSession();

        // Проверяем наличие всех необходимых данных в сессии
        if (!isset($_SESSION['authenticated']) || $_SESSION['authenticated'] !== true) {
            return false;
        }

        if (!isset($_SESSION['user_id']) || !isset($_SESSION['user_email'])) {
            return false;
        }

        // Дополнительная проверка: время сессии (опционально, можно настроить timeout)
        if (isset($_SESSION['login_time'])) {
            $session_duration = 24 * 60 * 60; // 24 часа
            if (time() - $_SESSION['login_time'] > $session_duration) {
                $this->logout(); // Автоматический logout при истечении времени
                return false;
            }
        }

        return true;
    }

    /**
     * Проверка роли администратора
     */
    public function isAdmin() {
        return $this->isAuthenticated() &&
            isset($_SESSION['user_role']) &&
            $_SESSION['user_role'] === 'admin';
    }

    /**
     * Получение ID текущего пользователя
     */
    public function getCurrentUserId() {
        return $this->isAuthenticated() ? $_SESSION['user_id'] : null;
    }

    /**
     * Получение email текущего пользователя
     */
    public function getCurrentUserEmail() {
        return $this->isAuthenticated() ? $_SESSION['user_email'] : null;
    }
}
