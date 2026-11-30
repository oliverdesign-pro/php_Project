<?php
require_once 'repositories/FileRepository.php';
require_once 'repositories/DirectoryRepository.php';
require_once 'repositories/ShareRepository.php';
require_once 'models/File.php';

/**
 * Сервис для бизнес-логики файлов
 */
class FileService {
    private $fileRepository;
    private $directoryRepository;
    private $shareRepository;

    /**
     * Конструктор сервиса файлов
     */
    public function __construct() {
        $this->fileRepository = new FileRepository();
        $this->directoryRepository = new DirectoryRepository();
        $this->shareRepository = new ShareRepository();
    }

    /**
     * Добавление файла из загрузки (multipart/form-data)
     */
    public function addFileFromUpload($user_id, $directory_id, $name, $encrypted_name, $size, $tmp_file_path) {
        error_log("Запуск загрузки файла для пользователя $user_id");

        // Создаем объект файла
        $file = new File($user_id, $directory_id, $name, $encrypted_name, $size);

        // Определяем путь для сохранения файла
        $upload_dir = $this->getUploadDirectory($user_id, $directory_id);

        error_log("Каталог загрузки: $upload_dir");

        // Создаем директорию, если не существует
        if (!is_dir($upload_dir)) {
            error_log("Создание каталога для загрузки: $upload_dir");
            if (!mkdir($upload_dir, 0777, true)) {
                error_log("Не удалось создать каталог для загрузки");
                return false;
            }
        }

        $file_path = $upload_dir . $encrypted_name;
        error_log("Окончательный путь к файлу: $file_path");

        // Проверяем, существует ли временный файл
        if (!file_exists($tmp_file_path)) {
            error_log("Временный файл не существует: $tmp_file_path");
            return false;
        }

        // Перемещаем загруженный файл
        if (move_uploaded_file($tmp_file_path, $file_path)) {
            error_log("Файл успешно перемещен в: $file_path");
            // Сохраняем информацию в БД
            $file_id = $this->fileRepository->create($file);
            if ($file_id) {
                error_log("Файл, сохраненный в базе данных с ID: $file_id");
                return $file_id;
            } else {
                error_log("Не удалось сохранить файл в базе данных");
                // Удаляем файл, если не удалось сохранить в БД
                unlink($file_path);
                return false;
            }
        } else {
            error_log("Не удалось переместить загруженный файл из $tmp_file_path в $file_path");
            return false;
        }
    }

    /**
     * Добавление файла через JSON (base64 контент)
     */
    public function addFileFromJson($user_id, $directory_id, $name, $encrypted_name, $size, $content) {
        // Создаем объект файла
        $file = new File($user_id, $directory_id, $name, $encrypted_name, $size);

        // Определяем путь для сохранения файла
        $upload_dir = $this->getUploadDirectory($user_id, $directory_id);

        // Создаем директорию, если не существует
        if (!is_dir($upload_dir)) {
            if (!mkdir($upload_dir, 0777, true)) {
                return false;
            }
        }

        $file_path = $upload_dir . $encrypted_name;

        // Сохраняем содержимое файла
        if (file_put_contents($file_path, $content) !== false) {
            // Сохраняем информацию в БД
            return $this->fileRepository->create($file);
        }

        return false;
    }

    /**
     * Получение пути для загрузки файла
     */
    private function getUploadDirectory($user_id, $directory_id = null) {
        $base_upload_path = __DIR__ . '/../uploads/';

        // Если указана директория, используем ее физический путь
        if ($directory_id) {
            $directory = $this->directoryRepository->findById($directory_id);

            if ($directory && isset($directory['physical_path'])) {
                return $directory['physical_path'] . '/';
            } else {
                error_log("Каталог $directory_id не найден или не имеет физического пути");
            }
        }

        // Файл в корне - используем путь пользователя
        $user_dir = $base_upload_path . 'user_' . $user_id . '/';
        error_log("Использование пользовательского каталога: $user_dir");
        return $user_dir;
    }

    /**
     * Получение файлов пользователя
     */
    public function getUserFiles($user_id) {
        return $this->fileRepository->findByUserId($user_id);
    }

    /**
     * Получение файлов пользователя в конкретной директории
     * @param int $user_id ID пользователя
     * @param int|null $directory_id ID директории (null для корневой директории)
     * @return array Массив файлов
     */
    public function getUserFilesInDirectory($user_id, $directory_id = null) {
        if ($directory_id === null) {
            // Файлы в корневой директории (без parent_id)
            return $this->fileRepository->findByUserIdAndDirectory($user_id, null);
        } else {
            // Файлы в конкретной директории
            return $this->fileRepository->findByUserIdAndDirectory($user_id, $directory_id);
        }
    }

    /**
     * Получение файла по ID
     */
    public function getFileById($id) {
        return $this->fileRepository->findById($id);
    }

    /**
     * Получение физического пути к файлу
     */
    public function getFilePath($file_id) {
        $file = $this->fileRepository->findById($file_id);
        if (!$file) {
            return false;
        }

        return $this->getUploadDirectory($file['user_id'], $file['directory_id']) . $file['encrypted_name'];
    }

    /**
     * Получение содержимого файла
     */
    public function getFileContent($file_id) {
        $file_path = $this->getFilePath($file_id);
        if ($file_path && file_exists($file_path)) {
            return file_get_contents($file_path);
        }
        return false;
    }

    /**
     * Переименование файла
     */
    public function renameFile($id, $new_name) {
        return $this->fileRepository->rename($id, $new_name);
    }

    /**
     * Удаление файла
     */
    public function removeFile($id) {
        // Сначала получаем информацию о файле для удаления с диска
        $file = $this->fileRepository->findById($id);
        if ($file) {
            $file_path = $this->getFilePath($id);
            if (file_exists($file_path)) {
                if (!unlink($file_path)) {
                    error_log("Не удалось удалить файл: $file_path");
                    return false;
                }
            }

            // Удаляем все записи об общем доступе к этому файлу
            $this->shareRepository->deleteByFileId($id);
        }

        return $this->fileRepository->delete($id);
    }

    /**
     * Проверка, имеет ли пользователь доступ к файлу
     */
    public function hasAccessToFile($user_id, $file_id) {
        // Получаем информацию о файле
        $file = $this->fileRepository->findById($file_id);

        if (!$file) {
            return false;
        }

        // Если пользователь - владелец файла
        if ($file['user_id'] == $user_id) {
            return true;
        }

        // Проверяем, предоставлен ли общий доступ
        $share = $this->shareRepository->findByFileAndUser($file_id, $user_id);

        return $share !== false;
    }

    /**
     * Получение файлов, к которым предоставлен общий доступ
     */
    public function getSharedFiles($user_id) {
        $sharedFiles = $this->shareRepository->findByUserId($user_id);

        // Добавляем информацию о файлах
        $result = [];
        foreach ($sharedFiles as $shared) {
            $file = $this->fileRepository->findById($shared['file_id']);
            if ($file) {
                $result[] = [
                    'share_id' => $shared['id'],
                    'file_id' => $file['id'],
                    'file_name' => $file['name'],
                    'file_size' => $file['size'],
                    'owner_id' => $file['user_id'],
                    'owner_email' => $shared['owner_email'] ?? '',
                    'shared_at' => $shared['shared_at'],
                    'encrypted_name' => $file['encrypted_name'],
                    'directory_id' => $file['directory_id']
                ];
            }
        }

        return $result;
    }

    /**
     * Получение информации о файле для скачивания
     */
    public function getFileForDownload($file_id, $user_id) {
        // Проверяем доступ
        if (!$this->hasAccessToFile($user_id, $file_id)) {
            return false;
        }

        $file = $this->fileRepository->findById($file_id);
        if (!$file) {
            return false;
        }

        $file_path = $this->getFilePath($file_id);
        if (!$file_path || !file_exists($file_path)) {
            return false;
        }

        return [
            'file_path' => $file_path,
            'file_name' => $file['name'],
            'file_size' => $file['size'],
            'mime_type' => $this->getMimeType($file_path)
        ];
    }

    /**
     * Определение MIME-типа файла
     */
    private function getMimeType($file_path) {
        if (function_exists('mime_content_type')) {
            return mime_content_type($file_path);
        }

        // Fallback для определения MIME-типа по расширению
        $extension = strtolower(pathinfo($file_path, PATHINFO_EXTENSION));
        $mime_types = [
            'txt' => 'text/plain',
            'html' => 'text/html',
            'htm' => 'text/html',
            'css' => 'text/css',
            'js' => 'application/javascript',
            'json' => 'application/json',
            'xml' => 'application/xml',
            'pdf' => 'application/pdf',
            'zip' => 'application/zip',
            'jpg' => 'image/jpeg',
            'jpeg' => 'image/jpeg',
            'png' => 'image/png',
            'gif' => 'image/gif',
            'bmp' => 'image/bmp',
            'svg' => 'image/svg+xml',
            'mp3' => 'audio/mpeg',
            'mp4' => 'video/mp4',
            'doc' => 'application/msword',
            'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'xls' => 'application/vnd.ms-excel',
            'xlsx' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'ppt' => 'application/vnd.ms-powerpoint',
            'pptx' => 'application/vnd.openxmlformats-officedocument.presentationml.presentation'
        ];

        return $mime_types[$extension] ?? 'application/octet-stream';
    }

    /**
     * Получение статистики по файлам пользователя
     */
    public function getUserFileStats($user_id) {
        $files = $this->fileRepository->findByUserId($user_id);

        $total_files = count($files);
        $total_size = 0;
        $files_by_type = [];

        foreach ($files as $file) {
            $total_size += $file['size'];

            $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
            if (!isset($files_by_type[$extension])) {
                $files_by_type[$extension] = 0;
            }
            $files_by_type[$extension]++;
        }

        return [
            'total_files' => $total_files,
            'total_size' => $total_size,
            'total_size_formatted' => $this->formatBytes($total_size),
            'files_by_type' => $files_by_type
        ];
    }

    /**
     * Форматирование размера файла в читаемый вид
     */
    private function formatBytes($bytes, $precision = 2) {
        $units = ['B', 'KB', 'MB', 'GB', 'TB'];

        $bytes = max($bytes, 0);
        $pow = floor(($bytes ? log($bytes) : 0) / log(1024));
        $pow = min($pow, count($units) - 1);

        $bytes /= pow(1024, $pow);

        return round($bytes, $precision) . ' ' . $units[$pow];
    }

    /**
     * Поиск файлов по имени
     */
    public function searchFiles($user_id, $query) {
        $files = $this->fileRepository->findByUserId($user_id);

        $results = [];
        foreach ($files as $file) {
            if (stripos($file['name'], $query) !== false) {
                $results[] = $file;
            }
        }

        return $results;
    }

    /**
     * Проверка существования файла
     */
    public function fileExists($file_id) {
        $file = $this->fileRepository->findById($file_id);
        return $file !== false;
    }

    /**
     * Получение владельца файла
     */
    public function getFileOwner($file_id) {
        $file = $this->fileRepository->findById($file_id);
        return $file ? $file['user_id'] : false;
    }
}
