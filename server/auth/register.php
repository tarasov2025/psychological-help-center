<?php
/**
 * Скрипт регистрации пользователей для центра психологии и консультирования
 */

// Подключаем необходимые файлы
require_once __DIR__ . '/../models/User.php';
require_once __DIR__ . '/../utils/email.php';

// Инициализируем модели
$userModel = new User();

// Проверяем, что запрос был POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Получаем данные из формы
    $firstName = trim($_POST['first_name'] ?? '');
    $lastName = trim($_POST['last_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';
    
    // Валидация данных
    $errors = [];
    
    // Проверка имени
    if (empty($firstName)) {
        $errors[] = "Имя обязательно для заполнения";
    } elseif (strlen($firstName) < 2) {
        $errors[] = "Имя должно содержать минимум 2 символа";
    }
    
    // Проверка фамилии
    if (empty($lastName)) {
        $errors[] = "Фамилия обязательна для заполнения";
    } elseif (strlen($lastName) < 2) {
        $errors[] = "Фамилия должна содержать минимум 2 символа";
    }
    
    // Проверка email
    if (empty($email)) {
        $errors[] = "Email обязателен для заполнения";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Неверный формат email";
    } elseif ($userModel->emailExists($email)) {
        $errors[] = "Пользователь с таким email уже существует";
    }
    
    // Проверка телефона (если указан)
    if (!empty($phone) && !preg_match('/^[\+]?[0-9\s\-\(\)]+$/', $phone)) {
        $errors[] = "Неверный формат телефона";
    }
    
    // Проверка пароля
    if (empty($password)) {
        $errors[] = "Пароль обязателен для заполнения";
    } elseif (strlen($password) < 6) {
        $errors[] = "Пароль должен содержать минимум 6 символов";
    } elseif (!preg_match('/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)/', $password)) {
        $errors[] = "Пароль должен содержать хотя бы одну заглавную букву, одну строчную букву и одну цифру";
    }
    
    // Проверка подтверждения пароля
    if ($password !== $confirmPassword) {
        $errors[] = "Пароли не совпадают";
    }
    
    // Если нет ошибок, создаем пользователя
    if (empty($errors)) {
        try {
            // Создаем пользователя с ролью "client" (ID=1 по нашей схеме)
            // Устанавливаем is_active = 1 для немедленной активации
            $userId = $userModel->createUser($firstName, $lastName, $email, $phone, $password, 1, 1);
            
            if ($userId) {
                // Перенаправляем на страницу входа
                header("Location: ../auth/login.html");
                exit();
            } else {
                $errors[] = "Не удалось создать пользователя. Попробуйте позже.";
            }
        } catch (Exception $e) {
            error_log("Ошибка регистрации: " . $e->getMessage());
            $errors[] = "Произошла ошибка при регистрации. Попробуйте позже.";
        }
    }
} else {
    // Если это не POST запрос, инициализируем пустые значения
    $firstName = '';
    $lastName = '';
    $email = '';
    $phone = '';
    $errors = [];
}
?>