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
            
            // Если пользователь существует, создаем токен сброса пароля
            if ($user) {
                // Создаем токен сброса пароля
                $resetToken = $passwordResetModel->createResetToken($user['id']);
                
                // Формируем ссылку для сброса пароля
                $resetLink = "http://$_SERVER[HTTP_HOST]" . dirname($_SERVER['PHP_SELF']) . "/reset_password.php?token=$resetToken";
                
                // Отправляем email со ссылкой для сброса пароля
                $emailSent = sendPasswordResetEmail($email, $user['first_name'], $resetLink);
            }
            
            // В любом случае показываем сообщение об отправке инструкций
            // (это помогает предотвратить перебор email адресов)
            $successMessage = "Если указанный email существует в нашей системе, мы отправили инструкции по сбросу пароля на этот адрес.";
        } catch (Exception $e) {
            error_log("Ошибка запроса сброса пароля: " . $e->getMessage());
            $errors[] = "Произошла ошибка при запросе сброса пароля. Попробуйте позже.";
        }
    }
} else {
    // Если это не POST запрос, инициализируем пустые значения
    $email = '';
    $errors = [];
    $successMessage = '';
}
?>