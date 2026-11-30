<?php
/**
 * Модель общего доступа к файлу
 */
class Share {
    public $id;
    public $file_id;
    public $user_id;
    public $shared_at;

    /**
     * Конструктор общего доступа
     */
    public function __construct($file_id, $user_id) {
        $this->file_id = $file_id;
        $this->user_id = $user_id;
    }
}
