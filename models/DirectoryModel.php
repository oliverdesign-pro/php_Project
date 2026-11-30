<?php
/**
 * Модель директории (переименована из Directory для избежания конфликта с PHP)
 */
class DirectoryModel {
    public $id;
    public $user_id;
    public $name;
    public $parent_id;
    public $created_at;

    /**
     * Конструктор директории
     */
    public function __construct($user_id, $name, $parent_id = null) {
        $this->user_id = $user_id;
        $this->name = $name;
        $this->parent_id = $parent_id;
    }
}
