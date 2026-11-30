<?php
require_once 'services/AuthService.php';
require_once 'services/UserService.php';
require_once 'middleware/AuthMiddleware.php';
require_once 'utils/Response.php';
// Подключаем PHPMailer для отправки email
require_once 'vendor/autoload.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

/**
 * Контроллер для аутентификации
 */
class AuthController {
    private $authService;
    private $userService;
    private $authMiddleware;

    /**
     * Конструктор контроллера аутентификации
     */
    public function __construct() {
        $this->authService = new AuthService();
        $this->userService = new UserService();
        $this->authMiddleware = new AuthMiddleware();
    }

    /**
     * Вход в систему
     */
    public function login() {
        error_log("Получен запрос на вход в систему");

        $input = json_decode(file_get_contents('php://input'), true);

        if (!isset($input['email']) || !isset($input['password'])) {
            error_log("Отсутствует адрес электронной почты или пароль");
            Response::sendError("Требуется указать адрес электронной почты и пароль", 400);
            return;
        }

        $email = $input['email'];
        $password = $input['password'];

        error_log("Попытка входа в систему для: " . $email);

        $success = $this->authService->login($email, $password);

        if ($success) {
            error_log("Успешный вход в систему для: " . $email);
            Response::sendJson([
                "message" => "Вход в систему прошел успешно",
                "user_id" => $this->authMiddleware->getCurrentUserId(),
                "email" => $this->authMiddleware->getCurrentUserEmail()
            ]);
        } else {
            error_log("Не удалось войти в систему для: " . $email);
            Response::sendError("Неверные учетные данные", 401);
        }
    }

    /**
     * Выход из системы
     */
    public function logout() {
        // Не проверяем аутентификацию для logout - можно выходить даже без активной сессии
        error_log("Получен запрос на выход из системы");

        $success = $this->authService->logout();

        if ($success) {
            error_log("Успешный выход из системы");
            Response::sendJson([
                "message" => "Успешный выход из системы",
                "redirect" => "Пожалуйста, войдите в систему еще раз, чтобы получить доступ к защищенным маршрутам"
            ]);
        } else {
            error_log("Не удалось выйти из системы");
            Response::sendError("Не удалось выйти из системы", 500);
        }
    }

    /**
     * Сброс пароля - отправка ссылки на email с использованием PHPMailer
     */
    public function resetPassword() {
        $input = json_decode(file_get_contents('php://input'), true);

        if (!isset($input['email'])) {
            Response::sendError("Требуется электронная почта", 400);
            return;
        }

        $email = $input['email'];

        // Проверяем существование пользователя
        $user = $this->userService->getUserByEmail($email);
        if (!$user) {
            Response::sendError("Пользователь с таким адресом электронной почты не найден", 404);
            return;
        }

        // Генерируем уникальный токен для сброса пароля
        $token = bin2hex(random_bytes(32));

        // Сохраняем токен в базе данных (в реальном приложении)
        // $this->authService->saveResetToken($user['id'], $token);

        // Создаем ссылку для сброса пароля
        $reset_link = "https://cloud-storage.com/reset-password?token=$token&email=" . urlencode($email);

        try {
            // Отправляем email с помощью PHPMailer
            $mailSent = $this->sendResetPasswordEmail($email, $reset_link);

            if ($mailSent) {
                Response::sendJson([
                    "message" => "Ссылка для сброса пароля была отправлена на ваш электронный адрес",
                    "email_sent_to" => $email,
                    "note" => "В режиме разработки ссылка для сброса находится в: " . $reset_link
                ]);
            } else {
                Response::sendError("Не удалось отправить электронное письмо для сброса пароля", 500);
            }
        } catch (Exception $e) {
            error_log("PHPMailer Error: " . $e->getMessage());
            Response::sendError("Error sending email: " . $e->getMessage(), 500);
        }
    }

    /**
     * Отправка email с ссылкой для сброса пароля с использованием PHPMailer
     * @param string $email Email получателя
     * @param string $reset_link Ссылка для сброса пароля
     * @return bool Успешность отправки
     */
    private function sendResetPasswordEmail($email, $reset_link) {
        $mail = new PHPMailer(true);

        try {
            // Настройки сервера
            $mail->isSMTP();
            $mail->Host = 'smtp.gmail.com'; // Укажите ваш SMTP сервер
            $mail->SMTPAuth = true;
            $mail->Username = 'your-email@gmail.com'; // Ваш email
            $mail->Password = 'your-app-password'; // Пароль приложения
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
            $mail->Port = 587;

            // Настройки отправителя и получателя
            $mail->setFrom('noreply@cloud-storage.com', 'Cloud Storage');
            $mail->addAddress($email);

            // Содержание письма
            $mail->isHTML(true);
            $mail->Subject = 'Password Reset Request - Cloud Storage';
            $mail->Body = "
                <h2>Запрос на сброс пароля</h2>
                <p>Вы запросили сброс вашего пароля для Cloud Storage.</p>
                <p>Нажмите на ссылку ниже, чтобы сбросить свой пароль:</p>
                <p><a href='$reset_link' style='background-color: #007bff; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;'>сброс пароля</a></p>
                <p>Или скопируйте и вставьте эту ссылку в свой браузер:</p>
                <p>$reset_link</p>
                <p><strong>Срок действия этой ссылки истечет через 1 час.</strong></p>
                <p>Если вы не запрашивали этот сброс, пожалуйста, проигнорируйте это письмо.</p>
                <br>
                <p>С уважением,<br>Cloud Storage Team</p>
            ";

            $mail->AltBody = "Запрос на сброс пароля\n\nНажмите на ссылку, чтобы сбросить свой пароль: $reset_link\n\nСрок действия этой ссылки истечет через 1 час.";

            // Отправка письма
            $mail->send();
            error_log("Электронное письмо для сброса пароля успешно отправлено на адрес: " . $email);
            return true;
        } catch (Exception $e) {
            error_log("PHPMailer Error: " . $mail->ErrorInfo);
            throw new Exception("Mailer Error: " . $mail->ErrorInfo);
        }
    }

    /**
     * Регистрация нового пользователя
     */
    public function register() {
        $input = json_decode(file_get_contents('php://input'), true);

        if (!isset($input['email']) || !isset($input['password'])) {
            Response::sendError("Email and password are required", 400);
            return;
        }

        if ($this->userService->userExistsByEmail($input['email'])) {
            Response::sendError("User already exists", 409);
            return;
        }

        $role = $input['role'] ?? 'user';
        $success = $this->userService->registerUser($input['email'], $input['password'], $role);

        if ($success) {
            Response::sendJson(["message" => "User registered successfully"]);
        } else {
            Response::sendError("Registration failed", 500);
        }
    }

    /**
     * Проверка текущей сессии
     */
    public function checkSession() {
        if ($this->authService->isAuthenticated()) {
            Response::sendJson([
                "authenticated" => true,
                "user_id" => $this->authMiddleware->getCurrentUserId(),
                "email" => $this->authMiddleware->getCurrentUserEmail()
            ]);
        } else {
            Response::sendJson([
                "authenticated" => false,
                "message" => "No active session"
            ]);
        }
    }
}
