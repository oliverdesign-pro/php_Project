<?php
require_once 'repositories/UserRepository.php';

/**
 * Сервис для бизнес-логики пользователей
 */
class UserService {
    private $userRepository;

    /**
     * Конструктор сервиса пользователей
     */
    public function __construct() {
        $this->userRepository = new UserRepository();
    }

    /**
     * Получение списка всех пользователей
     */
    public function getAllUsers() {
        return $this->userRepository->findAll();
    }

    /**
     * Получение пользователя по ID
     */
    public function getUserById($id) {
        return $this->userRepository->findById($id);
    }

    /**
     * Получение пользователя по email (без пароля)
     */
    public function getUserByEmail($email) {
        $user = $this->userRepository->findByEmail($email);
        if ($user) {
            // Убираем пароль из результата
            unset($user['password']);
            return $user;
        }
        return false;
    }

    /**
     * Проверка существования пользователя по ID
     */
    public function userExists($id) {
        $user = $this->userRepository->findById($id);
        return $user !== false;
    }

    /**
     * Обновление пользователя
     */
    public function updateUser($id, $email, $password) {
        // Проверяем, существует ли пользователь
        if (!$this->userExists($id)) {
            return false; // Пользователь не найден
        }

        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
        return $this->userRepository->update($id, $email, $hashed_password);
    }

    /**
     * Удаление пользователя
     */
    public function deleteUser($id) {
        // Проверяем, существует ли пользователь
        if (!$this->userExists($id)) {
            return false; // Пользователь не найден
        }

        return $this->userRepository->delete($id);
    }

    /**
     * Регистрация нового пользователя
     */
    public function registerUser($email, $password, $role = "user") {
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
        $user = new User($email, $hashed_password, $role);
        return $this->userRepository->create($user);
    }

    /**
     * Проверка существования пользователя по email
     */
    public function userExistsByEmail($email) {
        return $this->userRepository->findByEmail($email) !== false;
    }
}
