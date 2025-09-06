<?php
/**
 * Middleware для проверки аутентификации и ролей
 */

// Запуск сессии, если она еще не запущена
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Подключаем конфигурацию базы данных и модель пользователя
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../models/User.php';
require_once __DIR__ . '/../models/Session.php';

/**
 * Проверяет, аутентифицирован ли пользователь
 * @return bool
 */
function isAuthenticated() {
    // Проверяем, существует ли cookie с токеном сессии
    if (!isset($_COOKIE['session_token'])) {
        return false;
    }
    
    $sessionToken = $_COOKIE['session_token'];
    
    // Проверяем, существует ли сессия в базе данных
    $sessionModel = new Session();
    $user = $sessionModel->validateSession($sessionToken);
    
    if (!$user) {
        // Сессия не найдена в базе данных или истекла, уничтожаем cookie
        $isSecure = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on';
        setcookie('session_token', '', time() - 3600, '/', '', $isSecure, true);
        return false;
    }
    
    // Устанавливаем переменные сессии
    $_SESSION['user_id'] = $user['id'];
    $_SESSION['session_token'] = $sessionToken;
    
    return true;
}

/**
 * Получает данные текущего пользователя
 * @return array|null
 */
function getCurrentUser() {
    if (!isAuthenticated()) {
        return null;
    }
    
    // Проверяем, существует ли cookie с токеном сессии
    if (!isset($_COOKIE['session_token'])) {
        return null;
    }
    
    $sessionToken = $_COOKIE['session_token'];
    
    // Получаем данные пользователя из сессии
    $sessionModel = new Session();
    return $sessionModel->validateSession($sessionToken);
}

/**
 * Требует аутентификацию пользователя
 * @return array Данные пользователя
 */
function requireAuth() {
    if (!isAuthenticated()) {
        // Перенаправляем на страницу входа
        header('Location: /server/auth/login.php');
        exit();
    }
    
    $user = getCurrentUser();
    if (!$user) {
        // Если пользователь не найден, но сессия существует, уничтожаем сессию
        session_destroy();
        header('Location: /server/auth/login.php');
        exit();
    }
    
    return $user;
}

/**
 * Требует определенную роль пользователя
 * @param string|array $role Требуемая роль (строка) или роли (массив)
 * @return array Данные пользователя
 */
function requireRole($role) {
    $user = requireAuth();
    
    // Если передана строка, преобразуем в массив для унифицированной обработки
    if (!is_array($role)) {
        $role = [$role];
    }
    
    // Проверяем, имеет ли пользователь одну из требуемых ролей
    if (!in_array($user['role_name'], $role)) {
        // У пользователя нет нужной роли, показываем ошибку 403
        http_response_code(403);
        die('Доступ запрещен. Недостаточно прав для просмотра этой страницы.');
    }
    
    return $user;
}

/**
 * Проверяет, имеет ли пользователь определенную роль
 * @param string $role Проверяемая роль
 * @return bool
 */
function hasRole($role) {
    $user = getCurrentUser();
    return $user && $user['role_name'] === $role;
}

/**
 * Проверяет, является ли пользователь администратором
 * @return bool
 */
function isAdmin() {
    return hasRole('admin');
}

/**
 * Проверяет, является ли пользователь клиентом
 * @return bool
 */
function isClient() {
    return hasRole('client');
}

?>