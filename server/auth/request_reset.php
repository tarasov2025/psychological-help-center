<?php
/**
 * Скрипт запроса сброса пароля для центра психологии и консультирования
 */

// Подключаем необходимые файлы
require_once __DIR__ . '/../models/User.php';
require_once __DIR__ . '/../models/PasswordReset.php';
require_once __DIR__ . '/../utils/email.php';

// Инициализируем модели
$userModel = new User();
$passwordResetModel = new PasswordReset();

// Проверяем, что запрос был POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Получаем email из формы
    $email = trim($_POST['email'] ?? '');
    
    // Валидация данных
    $errors = [];
    
    // Проверка email
    if (empty($email)) {
        $errors[] = "Email обязателен для заполнения";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Неверный формат email";
    }
    
    // Если нет ошибок, проверяем существование пользователя
    if (empty($errors)) {
        try {
            // Получаем пользователя по email
            $user = $userModel->getUserByEmail($email);
            
            // Проверяем, существует ли пользователь и активен ли он
            if ($user && $user['is_active']) {
                // Генерируем токен для сброса пароля
                $token = $passwordResetModel->createResetToken($user['id'], $email);
                
                // Отправляем email со ссылкой для сброса пароля
                $resetLink = "http://$_SERVER[HTTP_HOST]/server/auth/reset_password.html?token=$token";
                $emailSent = sendPasswordResetEmail($email, $user['first_name'], $resetLink);
                
                // Перенаправляем на страницу успеха
                header("Location: /forgot_password_success.html");
                exit();
            } else {
                // Для безопасности не раскрываем информацию о существовании пользователя
                header("Location: /forgot_password_success.html");
                exit();
            }
        } catch (Exception $e) {
            error_log("Ошибка запроса сброса пароля: " . $e->getMessage());
            // Для безопасности не раскрываем информацию об ошибках
            header("Location: /forgot_password_success.html");
            exit();
        }
    }
} else {
    // Если это не POST запрос, перенаправляем на форму
    header("Location: /forgot_password.html");
    exit();
}
?>