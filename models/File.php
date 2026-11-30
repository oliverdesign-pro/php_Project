<?php
/**
 * Модель файла
 */
class File {
    public $id;
    public $user_id;
    public $directory_id;
    public $name;
    public $encrypted_name;
    public $size;
    public $created_at;

    /**
     * Конструктор файла
     */
    public function __construct($user_id, $directory_id, $name, $encrypted_name, $size) {
        $this->user_id = $user_id;
        $this->directory_id = $directory_id;
        $this->name = $name;
        $this->encrypted_name = $encrypted_name;
        $this->size = $size;
    }
}
