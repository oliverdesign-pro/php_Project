<?php
require_once 'repositories/ShareRepository.php';
require_once 'repositories/FileRepository.php';

/**
 * Сервис для бизнес-логики общего доступа к файлам
 */
class ShareService {
    private $shareRepository;
    private $fileRepository;

    /**
     * Конструктор сервиса общего доступа
     */
    public function __construct() {
        $this->shareRepository = new ShareRepository();
        $this->fileRepository = new FileRepository();
    }

    /**
     * Получение информации об общем доступе для файла
     */
    public function getShareInfo($file_id) {
        // Проверяем, существует ли файл
        $file = $this->fileRepository->findById($file_id);
        if (!$file) {
            return false;
        }

        return $this->shareRepository->findByFileId($file_id);
    }

    /**
     * Предоставление общего доступа к файлу пользователю
     */
    public function shareFile($file_id, $user_id) {
        // Проверяем, существует ли файл
        $file = $this->fileRepository->findById($file_id);
        if (!$file) {
            return false;
        }

        // Проверяем, не предоставлен ли уже доступ
        $existingShare = $this->shareRepository->findByFileAndUser($file_id, $user_id);
        if ($existingShare) {
            return true;
        }

        $share = new Share($file_id, $user_id);
        return $this->shareRepository->create($share);
    }

    /**
     * Удаление общего доступа к файлу у пользователя
     */
    public function removeShare($file_id, $user_id) {
        return $this->shareRepository->delete($file_id, $user_id);
    }
}
