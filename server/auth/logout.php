<?php
/**
 * Скрипт выхода из системы для центра психологии и консультирования
 */

// Подключаем необходимые файлы
require_once __DIR__ . '/../models/Session.php';

// Инициализируем модель сессии
$sessionModel = new Session();

// Получаем токен сессии из cookie
$sessionToken = $_COOKIE['session_token'] ?? null;

// Если токен существует, удаляем сессию
if ($sessionToken) {
    try {
        $sessionModel->destroySession($sessionToken);
    } catch (Exception $e) {
        error_log("Ошибка выхода: " . $e->getMessage());
    }
}

// Удаляем cookie с токеном сессии
setcookie('session_token', '', time() - 3600, '/');

// Перенаправляем на главную страницу
header("Location: ../../index.html");
exit();
?>