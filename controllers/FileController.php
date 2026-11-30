<?php
require_once 'services/FileService.php';
require_once 'middleware/AuthMiddleware.php';
require_once 'utils/Response.php';

/**
 * Контроллер для управления файлами
 */
class FileController {
    private $fileService;
    private $authMiddleware;

    /**
     * Конструктор контроллера файлов
     */
    public function __construct() {
        $this->fileService = new FileService();
        $this->authMiddleware = new AuthMiddleware();
    }

    /**
     * Добавление нового файла через multipart/form-data
     */
    public function addFile() {
        $this->authMiddleware->checkAuth();

        $user_id = $this->authMiddleware->getCurrentUserId();

        error_log("=== FILE UPLOAD DEBUG ===");
        error_log("FILES array: " . print_r($_FILES, true));
        error_log("POST array: " . print_r($_POST, true));

        // Ищем файл в $_FILES - пробуем разные возможные ключи
        $uploaded_file = null;
        $file_key = null;

        $possible_keys = ['file', 'upload', 'file_upload', 'file0', 'file1'];
        foreach ($possible_keys as $key) {
            if (isset($_FILES[$key]) && $_FILES[$key]['error'] === UPLOAD_ERR_OK) {
                $uploaded_file = $_FILES[$key];
                $file_key = $key;
                break;
            }
        }

        if (!$uploaded_file) {
            $available_files = [];
            foreach ($_FILES as $key => $file) {
                $available_files[$key] = [
                    'name' => $file['name'],
                    'error' => $file['error'],
                    'error_message' => $this->getUploadErrorMessage($file['error'])
                ];
            }

            Response::sendError([
                "error" => "Не загружен допустимый файл",
                "available_files" => $available_files,
                "expected_keys" => $possible_keys,
                "instructions" => "Пожалуйста, используйте один из этих ключей в form-data и убедитесь, что выбран файл"
            ], 400);
            return;
        }

        error_log("Найден файл с ключом: '$file_key', имя: '{$uploaded_file['name']}'");

        // Проверяем, что файл действительно был загружен
        if (!is_uploaded_file($uploaded_file['tmp_name'])) {
            Response::sendError("Файл не был загружен через HTTP POST", 400);
            return;
        }

        // Проверяем размер файла
        if ($uploaded_file['size'] == 0) {
            Response::sendError("Загруженный файл пуст", 400);
            return;
        }

        // Получаем дополнительные параметры
        $directory_id = isset($_POST['directory_id']) && $_POST['directory_id'] !== ''
            ? (int)$_POST['directory_id']
            : null;

        $custom_name = isset($_POST['name']) ? trim($_POST['name']) : null;

        // Используем оригинальное имя файла или кастомное имя
        $file_name = $custom_name ?: $uploaded_file['name'];
        $file_size = $uploaded_file['size'];

        // Генерируем уникальное имя для хранения
        $file_extension = pathinfo($uploaded_file['name'], PATHINFO_EXTENSION);
        $encrypted_name = uniqid() . '_' . md5($file_name . time()) . ($file_extension ? '.' . $file_extension : '');

        error_log("Обрабатываемый файл: $file_name, размер: $file_size, директория: " . ($directory_id ?? 'null'));

        // Сохраняем файл
        $success = $this->fileService->addFileFromUpload(
            $user_id,
            $directory_id,
            $file_name,
            $encrypted_name,
            $file_size,
            $uploaded_file['tmp_name']
        );

        if ($success) {
            Response::sendJson([
                "message" => "Файл успешно загружен",
                "file_id" => $success,
                "file_name" => $file_name,
                "size" => $file_size,
                "uploaded_key" => $file_key
            ]);
        } else {
            Response::sendError("Не удалось сохранить файл на сервере", 500);
        }
    }

    /**
     * Получение списка файлов пользователя
     */
    public function listFiles() {
        $this->authMiddleware->checkAuth();

        $user_id = $this->authMiddleware->getCurrentUserId();
        error_log("Получение файлов для идентификации пользователя: " . $user_id);

        $files = $this->fileService->getUserFiles($user_id);
        Response::sendJson($files);
    }

    /**
     * Получение файла по ID
     */
    public function getFile($id) {
        $this->authMiddleware->checkAuth();

        $user_id = $this->authMiddleware->getCurrentUserId();

        // Проверяем доступ к файлу
        if (!$this->fileService->hasAccessToFile($user_id, $id)) {
            Response::sendError("Доступ к этому файлу запрещен", 403);
            return;
        }

        $file = $this->fileService->getFileById($id);
        if ($file) {
            Response::sendJson($file);
        } else {
            Response::sendError("Файл не найден", 404);
        }
    }

    /**
     * Переименование файла
     */
    public function renameFile() {
        $this->authMiddleware->checkAuth();

        $input = json_decode(file_get_contents('php://input'), true);

        if (!isset($input['id']) || !isset($input['new_name'])) {
            Response::sendError("Требуются ID файла и новое имя", 400);
            return;
        }

        $user_id = $this->authMiddleware->getCurrentUserId();

        // Проверяем существование файла
        if (!$this->fileService->fileExists($input['id'])) {
            Response::sendError("Файл не найден", 404);
            return;
        }

        // Проверяем, что пользователь имеет доступ к файлу
        if (!$this->fileService->hasAccessToFile($user_id, $input['id'])) {
            Response::sendError("Доступ к этому файлу запрещен", 403);
            return;
        }

        $success = $this->fileService->renameFile($input['id'], $input['new_name']);

        if ($success) {
            Response::sendJson(["message" => "Файл успешно переименован"]);
        } else {
            Response::sendError("Не удалось переименовать файл", 500);
        }
    }

    /**
     * Удаление файла
     */
    public function removeFile($id) {
        $this->authMiddleware->checkAuth();

        $user_id = $this->authMiddleware->getCurrentUserId();

        // Проверяем, что пользователь имеет доступ к файлу
        if (!$this->fileService->hasAccessToFile($user_id, $id)) {
            Response::sendError("Доступ к этому файлу запрещен", 403);
            return;
        }

        $success = $this->fileService->removeFile($id);

        if ($success) {
            Response::sendJson(["message" => "Файл успешно удален"]);
        } else {
            Response::sendError("Не удалось удалить файл", 500);
        }
    }

    /**
     * Получение сообщения об ошибке загрузки
     */
    private function getUploadErrorMessage($error_code) {
        $errors = [
            UPLOAD_ERR_INI_SIZE => 'Загруженный файл превышает настройки upload_max_filesize в php.ini',
            UPLOAD_ERR_FORM_SIZE => 'Загруженный файл превышает настройки MAX_FILE_SIZE в HTML-форме',
            UPLOAD_ERR_PARTIAL => 'Загруженный файл был загружен только частично',
            UPLOAD_ERR_NO_FILE => 'Ни один файл не был загружен',
            UPLOAD_ERR_NO_TMP_DIR => 'Отсутствует временная папка',
            UPLOAD_ERR_CANT_WRITE => 'Не удалось записать файл на диск',
            UPLOAD_ERR_EXTENSION => 'Загрузка файла остановлена из-за расширения',
        ];
        return $errors[$error_code] ?? 'Неизвестная ошибка загрузки';
    }
}
