<?php
/**
 * Скрипт сброса пароля для центра психологии и консультирования
 */

// Подключаем необходимые файлы
require_once __DIR__ . '/../models/User.php';
require_once __DIR__ . '/../models/PasswordReset.php';

// Инициализируем модели
$userModel = new User();
$passwordResetModel = new PasswordReset();

// Получаем токен из URL
$token = $_GET['token'] ?? '';

// Проверяем, что токен передан
if (empty($token)) {
    die("Неверная ссылка для сброса пароля.");
}

try {
    // Проверяем валидность токена
    $resetData = $passwordResetModel->validateToken($token);
    
    // Если токен недействителен, выводим ошибку
    if (!$resetData) {
        die("Ссылка для сброса пароля недействительна или истекла.");
    }
    
    // Если запрос был POST, обрабатываем сброс пароля
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        // Получаем новый пароль из формы
        $newPassword = $_POST['new_password'] ?? '';
        $confirmPassword = $_POST['confirm_password'] ?? '';
        
        // Валидация данных
        $errors = [];
        
        // Проверка пароля
        if (empty($newPassword)) {
            $errors[] = "Пароль обязателен для заполнения";
        } elseif (strlen($newPassword) < 6) {
            $errors[] = "Пароль должен содержать минимум 6 символов";
        } elseif (!preg_match('/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)/', $newPassword)) {
            $errors[] = "Пароль должен содержать хотя бы одну заглавную букву, одну строчную букву и одну цифру";
        }
        
        // Проверка подтверждения пароля
        if ($newPassword !== $confirmPassword) {
            $errors[] = "Пароли не совпадают";
        }
        
        // Если нет ошибок, сбрасываем пароль
        if (empty($errors)) {
            try {
                // Сбрасываем пароль пользователя
                if ($passwordResetModel->resetPassword($resetData['user_id'], $newPassword)) {
                    // Пароль успешно изменен
                    $successMessage = "Пароль успешно изменен. Теперь вы можете <a href='../auth/login.html'>войти</a> в систему.";
                } else {
                    $errors[] = "Не удалось изменить пароль. Попробуйте позже.";
                }
            } catch (Exception $e) {
                error_log("Ошибка сброса пароля: " . $e->getMessage());
                $errors[] = "Произошла ошибка при сбросе пароля. Попробуйте позже.";
            }
        }
    }
} catch (Exception $e) {
    error_log("Ошибка проверки токена сброса пароля: " . $e->getMessage());
    die("Произошла ошибка при проверке ссылки для сброса пароля. Попробуйте позже.");
}

// Если токен действителен, показываем форму сброса пароля
if (isset($resetData)) {
    $userEmail = $resetData['email'];
}
?>