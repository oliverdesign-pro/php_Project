<?php
/**
 * Модель пользователя
 */
class User {
    public $id;
    public $email;
    public $password;
    public $role;
    public $created_at;

    /**
     * Конструктор пользователя
     */
    public function __construct($email = "", $password = "", $role = "user") {
        $this->email = $email;
        $this->password = $password;
        $this->role = $role;
    }
}
