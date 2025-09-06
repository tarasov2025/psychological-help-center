<?php
/**
 * Скрипт для генерации хэша пароля для администратора
 */

// Проверяем, передан ли пароль в командной строке
if ($argc < 2) {
    echo "Использование: php generate_hash.php <password>\n";
    echo "Пример: php generate_hash.php AdminPass123\n";
    exit(1);
}

// Получаем пароль из аргументов командной строки
$password = $argv[1];

// Генерируем хэш пароля
$hash = password_hash($password, PASSWORD_DEFAULT);

// Выводим хэш
echo "Хэш для пароля '{$password}':\n";
echo $hash . "\n";

// Также создаем SQL-запрос для удобства
echo "\nSQL-запрос для вставки администратора:\n";
echo "INSERT INTO users (first_name, last_name, email, phone, password_hash, role_id, is_active, email_verified) VALUES ('Admin', 'Administrator', 'admin@psychology-center.ru', '+71234567890', '{$hash}', 4, TRUE, TRUE);\n";
?>