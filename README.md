О ПРИЛОЖЕНИИ:
Этот проект предоставляет полнофункциональное REST API для облачного хранилища файлов 
с аутентификацией, управлением пользователями, файлами и папками. 
Все компоненты разделены по ответственностям (MVC-подобная архитектура)

ИНСТРУКЦИЯ:
Скопируйте папку "app" с вложенными файлами на сервер, сохраняя структуру папок и файлов
Откройте программу phpMyAdmin (например, http://localhost/phpmyadmin), создайте новую базу данных "cloud_storage" 
и импортируйте в неё данные из файла database.sql.
В импортируемой базе данных уже есть администратор: email 'admin@cloud.com', пароль 'password'
В файле config/database.php добавьте свои данные для подключения к БД.

Настройка SMTP для PHPMailer
В методе sendResetPasswordEmail в AuthController.php настройте параметры SMTP:

// Для Gmail:
$mail->Host = 'smtp.gmail.com';
$mail->SMTPAuth = true;
$mail->Username = 'your-email@gmail.com';
$mail->Password = 'your-app-password'; // Пароль приложения, не основной пароль
$mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
$mail->Port = 587;

// Для Yandex:
$mail->Host = 'smtp.yandex.ru';
$mail->SMTPAuth = true;
$mail->Username = 'your-email@yandex.ru';
$mail->Password = 'your-app-password'; // Пароль приложения, не основной пароль
$mail->SMTPSecure = PHPMailer::ENCRYPTION_SSL;
$mail->Port = 465;

// Для Mail.ru:
$mail->Host = 'smtp.mail.ru';
$mail->SMTPAuth = true;
$mail->Username = 'your-email@mail.ru';
$mail->Password = 'your-app-password'; // Пароль приложения, не основной пароль
$mail->SMTPSecure = PHPMailer::ENCRYPTION_SSL;
$mail->Port = 465;

СПИСОК МАРШРУТОВ:
1 POST /register - Регистрация пользователя
   POST http://localhost/register
   Content-Type: application/json
   {
   "email": "value",
   "password": "value",
   "role": "user"
   }

2 POST /login - Вход в систему
  POST http://localhost/login
  Content-Type: application/json
  {
  "email": "value",
  "password": "value"
  }

3 GET /logout - Выход из системы
  GET http://localhost/logout

4 POST /reset_password - Сброс пароля
  POST http://localhost/reset_password
  Content-Type: application/json
  {
  "email": "value"
  }

5 GET /users/list - Список пользователей
  GET http://localhost/users/list

6 GET /users/get/{id} - Получить пользователя по ID
  GET http://localhost/users/get/{id}

7 PUT /users/update - Обновить данные пользователя
  PUT http://localhost/users/update
  Content-Type: application/json
  {
  "email": "value",
  "password": "value"
  }

8 GET /admin/users/list - Список всех пользователей (только для admin)
  GET http://localhost/admin/users/list

9 GET /admin/users/get/{id} - Получить пользователя по ID (admin)
  GET http://localhost/admin/users/get/{id}

10 DELETE /admin/users/delete/{id} - Удалить пользователя
  DELETE http://localhost/admin/users/delete/{id}

11 PUT /admin/users/update/{id} - Обновить пользователя
  PUT http://localhost/admin/users/update/{id}
  Content-Type: application/json
  {
  "email": "value",
  "password": "value"
  }

12 GET /files/list - Список файлов пользователя
  GET http://localhost/files/list

13 GET /files/get/{id} - Получить файл по ID
  GET http://localhost/files/get/{id}

14 POST /files/add - Добавить новый файл
    способ загрузки файла x-www-form-urlencoded
    POST http://localhost/files/add
    Body: form-data с полями:
    Key	        Type	Value
    file		    File	Выберите файл для загрузки
    directory_id	Text	(опционально) ID директории
    name		    Text	(опционально) Кастомное имя файла


15 PUT /files/rename - Переименовать файл
  PUT http://localhost/files/rename
  Content-Type: application/json
  {
  "id": "value",
  "new_name": "value"
  }

16 DELETE /files/remove/{id} - Удалить файл
  DELETE http://localhost/files/remove/{id}

17 POST /directories/add - Создать директорию
  POST http://localhost/directories/add
  Content-Type: application/json
  {
  "user_id": "value",
  "name": "value",
  "parent_id": "value"
  }

18 PUT /directories/rename - Переименовать директорию
  PUT http://localhost/directories/rename
  Content-Type: application/json
  {
  "id": "value",
  "new_name": "value"
  }

19 GET /directories/get/{id} - Получить директорию по ID
  GET http://localhost/directories/get/{id}

20 DELETE /directories/delete/{id} - Удалить директорию
  DELETE http://localhost/directories/delete/{id}

21 GET /files/share/{id} - Получить информацию о совместном доступе
  GET http://localhost/files/share/{id}

22 PUT /files/share/{id}/{user_id} - Поделиться файлом с пользователем
  PUT http://localhost/files/share/{id}/{user_id}

23 DELETE /files/share/{id}/{user_id} - Удалить общий доступ
  DELETE http://localhost/files/share/{id}/{user_id}

