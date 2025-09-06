<?php
/**
 * Скрипт входа пользователей для центра психологии и консультирования
 */

// Включаем вывод ошибок для отладки
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Подключаем необходимые файлы
require_once __DIR__ . '/../models/User.php';
require_once __DIR__ . '/../models/Session.php';

// Инициализируем модели
$userModel = new User();
$sessionModel = new Session();

// Добавляем отладочную информацию
error_log("Login script started");

// Проверяем, что запрос был POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    error_log("POST request received");
    // Получаем данные из формы
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $rememberMe = isset($_POST['remember_me']);
    
    // Валидация данных
    $errors = [];
    
    // Проверка email
    if (empty($email)) {
        $errors[] = "Email обязателен для заполнения";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Неверный формат email";
    }
    
    // Проверка пароля
    if (empty($password)) {
        $errors[] = "Пароль обязателен для заполнения";
    }
    
    // Если нет ошибок, проверяем учетные данные
    if (empty($errors)) {
        error_log("No validation errors, proceeding with authentication");
        try {
            // Получаем пользователя по email
            $user = $userModel->getUserByEmail($email);
            
            // Проверяем, существует ли пользователь и активен ли он
            if ($user && $user['is_active'] && password_verify($password, $user['password_hash'])) {
                error_log("User authenticated successfully: " . $user['email'] . ", Role: " . $user['role_name']);
                // Создаем сессию для пользователя
                $sessionToken = $sessionModel->createSession($user['id']);
                
                // Устанавливаем cookie с токеном сессии
                $cookieExpire = $rememberMe ? time() + (30 * 24 * 60 * 60) : 0; // 30 дней или до закрытия браузера
                $isSecure = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on';
                setcookie('session_token', $sessionToken, $cookieExpire, '/', '', $isSecure, true);
                // Перенаправляем пользователя в зависимости от его роли
                switch ($user['role_name']) {
                    case 'admin':
                        error_log("Redirecting admin to /server/admin/dashboard.php");
                        header("Location: /server/admin/dashboard.php");
                        break;
                    case 'client':
                    default:
                        error_log("Redirecting client to /server/client/dashboard.php");
                        header("Location: /server/client/dashboard.php");
                        break;
                }

                error_log("Exiting script after redirect");
                exit();
            } else {
                error_log("Authentication failed for user: " . $email);
                $errors[] = "Неверный email или пароль";
            }
        } catch (Exception $e) {
            error_log("Ошибка входа: " . $e->getMessage());
            $errors[] = "Произошла ошибка при входе. Попробуйте позже.";
        }
    }
} else {
    // Если это не POST запрос, инициализируем пустые значения
    $email = '';
    $errors = [];
}
?>