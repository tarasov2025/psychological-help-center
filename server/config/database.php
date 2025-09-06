<?php
/**
 * Конфигурация базы данных для центра психологии и консультирования
 */

class DatabaseConfig {
    // Параметры подключения к базе данных
    private const DB_HOST = 'localhost';
    private const DB_NAME = 'babayka609';
    private const DB_USER = 'babayka609';
    private const DB_PASS = 'testpass123T';
    
    /**
     * Получение PDO соединения с базой данных
     * @return PDO
     */
    public static function getConnection() {
        try {
            $dsn = "mysql:host=" . self::DB_HOST . ";dbname=" . self::DB_NAME . ";charset=utf8mb4";
            $options = [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ];
            
            $pdo = new PDO($dsn, self::DB_USER, self::DB_PASS, $options);
            return $pdo;
        } catch (PDOException $e) {
            error_log("Ошибка подключения к базе данных: " . $e->getMessage());
            throw new Exception("Не удалось подключиться к базе данных");
        }
    }
}
?>