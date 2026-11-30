<?php
/**
 * Утилита для отправки HTTP-ответов
 */
class Response {
    /**
     * Отправка JSON-ответа
     */
    public static function sendJson($data, $statusCode = 200) {
        http_response_code($statusCode);
        header('Content-Type: application/json');
        echo json_encode($data, JSON_PRETTY_PRINT);
    }

    /**
     * Отправка ошибки
     */
    public static function sendError($message, $statusCode = 400) {
        self::sendJson(['error' => $message], $statusCode);
    }

    /**
     * Отправка файла для скачивания
     */
    public static function sendFile($file_path, $filename) {
        if (file_exists($file_path)) {
            // Определяем MIME-тип файла
            $mime_type = mime_content_type($file_path);
            if (!$mime_type) {
                $mime_type = 'application/octet-stream';
            }

            // Устанавливаем заголовки для скачивания
            header('Content-Description: File Transfer');
            header('Content-Type: ' . $mime_type);
            header('Content-Disposition: attachment; filename="' . $filename . '"');
            header('Content-Transfer-Encoding: binary');
            header('Expires: 0');
            header('Cache-Control: must-revalidate');
            header('Pragma: public');
            header('Content-Length: ' . filesize($file_path));

            // Очищаем буфер вывода и отправляем файл
            ob_clean();
            flush();
            readfile($file_path);
            exit;
        } else {
            self::sendError("File not found", 404);
        }
    }
}
