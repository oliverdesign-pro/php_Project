<?php

// Автозагрузка Composer
require_once __DIR__ . '/vendor/autoload.php';

// Включение вывода ошибок для отладки
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Автозагрузка классов
spl_autoload_register(function ($class_name) {
    $paths = [
        'controllers/',
        'services/',
        'repositories/',
        'models/',
        'utils/',
        'config/'
    ];

    foreach ($paths as $path) {
        $file = __DIR__ . '/' . $path . $class_name . '.php';
        if (file_exists($file)) {
            require_once $file;
            return;
        }
    }

    // Если класс не найден, логируем ошибку
    error_log("Класс не найден: " . $class_name);
});

// Настройка CORS
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization");

// Обработка preflight запросов
if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') {
    http_response_code(200);
    exit();
}

/**
 * Универсальный метод получения пути запроса
 */
function getRequestPath() {
    // Способ 1: Используем PATH_INFO если доступен
    if (isset($_SERVER['PATH_INFO']) && !empty($_SERVER['PATH_INFO'])) {
        return trim($_SERVER['PATH_INFO'], '/');
    }

    // Способ 2: Используем REQUEST_URI и убираем базовый путь
    $request_uri = $_SERVER['REQUEST_URI'];
    $script_name = $_SERVER['SCRIPT_NAME'];

    // Убираем query string
    $request_uri = parse_url($request_uri, PHP_URL_PATH);

    // Определяем базовый путь (папка где находится index.php)
    $base_path = dirname($script_name);

    // Если базовый путь не корневой, убираем его из URI
    if ($base_path !== '/' && strpos($request_uri, $base_path) === 0) {
        $request_uri = substr($request_uri, strlen($base_path));
    }

    // Убираем начальный и конечный слэши
    return trim($request_uri, '/');
}

/**
 * Универсальный метод для отправки JSON ответов
 */
function sendJsonResponse($data, $statusCode = 200) {
    http_response_code($statusCode);
    header('Content-Type: application/json');
    echo json_encode($data, JSON_PRETTY_PRINT);
    exit;
}

/**
 * Универсальный метод для отправки ошибок
 */
function sendErrorResponse($message, $statusCode = 400) {
    sendJsonResponse(['error' => $message], $statusCode);
}

/**
 * Информация о API для корневого маршрута
 */
function getApiInfo() {
    return [
        "message" => "Cloud Storage API",
        "version" => "1.0",
        "endpoints" => [
            "authentication" => [
                "POST /register" => "User registration",
                "POST /login" => "User login",
                "GET /logout" => "User logout",
                "POST /reset_password" => "Password reset with email link"
            ],
            "users" => [
                "GET /users/list" => "List users",
                "GET /users/get/{id}" => "Get user by ID",
                "GET /user/search/{email}" => "Search user by email",
                "PUT /users/update" => "Update current user"
            ],
            "admin" => [
                "GET /admin/users/list" => "List all users (admin only)",
                "GET /admin/users/get/{id}" => "Get user by ID (admin only)",
                "DELETE /admin/users/delete/{id}" => "Delete user (admin only)",
                "PUT /admin/users/update/{id}" => "Update user (admin only)"
            ],
            "files" => [
                "GET /files/list" => "List user files",
                "GET /files/get/{id}" => "Get file info",
                "POST /files/add" => "Upload file",
                "PUT /files/rename" => "Rename file",
                "DELETE /files/remove/{id}" => "Delete file",
                "GET /files/share/{id}" => "Get file share info (users with access)",
                "PUT /files/share/{id}/{user_id}" => "Share file with user",
                "DELETE /files/share/{id}/{user_id}" => "Remove file sharing",
                "POST /files/share/add" => "Create share record"
            ],
            "directories" => [
                "POST /directories/add" => "Create directory",
                "PUT /directories/rename" => "Rename directory",
                "GET /directories/get/{id}" => "Get directory info with files and subdirectories",
                "DELETE /directories/delete/{id}" => "Delete directory"
            ]
        ],
        "documentation" => "Use the endpoints above to interact with the Cloud Storage API"
    ];
}

// Получение пути и метода запроса
$path = getRequestPath();
$method = $_SERVER['REQUEST_METHOD'];

// Логирование для отладки
error_log("=== UNIVERSAL ROUTING ===");
error_log("Method: $method");
error_log("Path: $path");
error_log("REQUEST_URI: " . ($_SERVER['REQUEST_URI'] ?? ''));
error_log("SCRIPT_NAME: " . ($_SERVER['SCRIPT_NAME'] ?? ''));
error_log("PATH_INFO: " . ($_SERVER['PATH_INFO'] ?? 'Not set'));

try {
    // Маршрутизация
    switch (true) {
        // Корневой маршрут
        case ($path === '' || $path === '/') && $method === 'GET':
            sendJsonResponse(getApiInfo());
            break;

        // Получение общих файлов
        case $path === 'files/shared' && $method === 'GET':
            $controller = new ShareInfoController();
            $controller->getSharedFiles();
            break;

        // Проверка сессии
        case $path === 'check-session' && $method === 'GET':
            $controller = new AuthController();
            $controller->checkSession();
            break;

        // Создание общего доступа через POST
        case $path === 'files/share/add' && $method === 'POST':
            $controller = new ShareController();
            $controller->addShare();
            break;

        // Регистрация
        case $path === 'register' && $method === 'POST':
            $controller = new AuthController();
            $controller->register();
            break;

        // Аутентификация
        case $path === 'login' && $method === 'POST':
            $controller = new AuthController();
            $controller->login();
            break;

        case $path === 'logout' && $method === 'GET':
            $controller = new AuthController();
            $controller->logout();
            break;

        case $path === 'reset_password' && $method === 'POST':
            $controller = new AuthController();
            $controller->resetPassword();
            break;

        // Пользователи
        case $path === 'users/list' && $method === 'GET':
            $controller = new UserController();
            $controller->listUsers();
            break;

        case preg_match('/^users\/get\/(\d+)$/', $path, $matches) && $method === 'GET':
            $controller = new UserController();
            $controller->getUser($matches[1]);
            break;

        // Поиск пользователя по email
        case preg_match('/^user\/search\/([^\/]+)$/', $path, $matches) && $method === 'GET':
            $controller = new UserController();
            $controller->searchUser($matches[1]);
            break;

        case $path === 'users/update' && $method === 'PUT':
            $controller = new UserController();
            $controller->updateUser();
            break;

        // Администратор
        case $path === 'admin/users/list' && $method === 'GET':
            $controller = new AdminController();
            $controller->listUsers();
            break;

        case preg_match('/^admin\/users\/get\/(\d+)$/', $path, $matches) && $method === 'GET':
            $controller = new AdminController();
            $controller->getUser($matches[1]);
            break;

        case preg_match('/^admin\/users\/delete\/(\d+)$/', $path, $matches) && $method === 'DELETE':
            $controller = new AdminController();
            $controller->deleteUser($matches[1]);
            break;

        case preg_match('/^admin\/users\/update\/(\d+)$/', $path, $matches) && $method === 'PUT':
            $controller = new AdminController();
            $controller->updateUser($matches[1]);
            break;

        // Файлы
        case $path === 'files/list' && $method === 'GET':
            $controller = new FileController();
            $controller->listFiles();
            break;

        case preg_match('/^files\/get\/(\d+)$/', $path, $matches) && $method === 'GET':
            $controller = new FileController();
            $controller->getFile($matches[1]);
            break;

        case $path === 'files/add' && $method === 'POST':
            $controller = new FileController();
            $controller->addFile();
            break;

        case $path === 'files/rename' && $method === 'PUT':
            $controller = new FileController();
            $controller->renameFile();
            break;

        case preg_match('/^files\/remove\/(\d+)$/', $path, $matches) && $method === 'DELETE':
            $controller = new FileController();
            $controller->removeFile($matches[1]);
            break;

        // Директории
        case $path === 'directories/add' && $method === 'POST':
            $controller = new DirectoryController();
            $controller->addDirectory();
            break;

        case $path === 'directories/rename' && $method === 'PUT':
            $controller = new DirectoryController();
            $controller->renameDirectory();
            break;

        // Получение директории с файлами и поддиректориями
        case preg_match('/^directories\/get\/(\d+)$/', $path, $matches) && $method === 'GET':
            $controller = new DirectoryController();
            $controller->getDirectory($matches[1]);
            break;

        case preg_match('/^directories\/delete\/(\d+)$/', $path, $matches) && $method === 'DELETE':
            $controller = new DirectoryController();
            $controller->deleteDirectory($matches[1]);
            break;

        // Общий доступ к файлам
        case preg_match('/^files\/share\/(\d+)$/', $path, $matches) && $method === 'GET':
            $controller = new ShareInfoController();
            $controller->getShareInfo($matches[1]);
            break;

        case preg_match('/^files\/share-info\/(\d+)$/', $path, $matches) && $method === 'GET':
            $controller = new ShareInfoController();
            $controller->getShareInfo($matches[1]);
            break;

        case preg_match('/^files\/share\/(\d+)\/(\d+)$/', $path, $matches) && $method === 'PUT':
            $controller = new ShareController();
            $controller->shareFile($matches[1], $matches[2]);
            break;

        case preg_match('/^files\/share\/(\d+)\/(\d+)$/', $path, $matches) && $method === 'DELETE':
            $controller = new ShareController();
            $controller->removeShare($matches[1], $matches[2]);
            break;

        // Если маршрут не найден
        default:
            sendErrorResponse("Route not found: $method /$path", 404);
            break;
    }
} catch (Exception $e) {
    sendErrorResponse("Server error: " . $e->getMessage(), 500);
    error_log("Exception: " . $e->getMessage());
    error_log("Stack trace: " . $e->getTraceAsString());
}
