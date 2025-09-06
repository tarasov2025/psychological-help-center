<?php
/**
 * Модель сессий для центра психологии и консультирования
 */

require_once __DIR__ . '/../config/database.php';

class Session {
    private $pdo;
    
    public function __construct() {
        $this->pdo = DatabaseConfig::getConnection();
    }
    
    /**
     * Создание новой сессии для пользователя
     * @param int $userId ID пользователя
     * @return string Токен сессии
     */
    public function createSession($userId) {
        try {
            // Генерируем уникальный токен сессии
            $sessionToken = bin2hex(random_bytes(32));
            
            // Устанавливаем срок действия (30 дней)
            $expiresAt = date('Y-m-d H:i:s', strtotime('+30 days'));
            
            $sql = "INSERT INTO sessions (user_id, session_token, expires_at) VALUES (?, ?, ?)";
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([$userId, $sessionToken, $expiresAt]);
            
            return $sessionToken;
        } catch (PDOException $e) {
            error_log("Ошибка создания сессии: " . $e->getMessage());
            throw new Exception("Не удалось создать сессию");
        }
    }
    
    /**
     * Проверка валидности сессии
     * @param string $sessionToken Токен сессии
     * @return array|null Данные пользователя или null
     */
    public function validateSession($sessionToken) {
        try {
            $sql = "SELECT u.*, r.name as role_name FROM sessions s
                    JOIN users u ON s.user_id = u.id
                    JOIN roles r ON u.role_id = r.id
                    WHERE s.session_token = ? AND s.expires_at > NOW() AND u.is_active = TRUE";
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([$sessionToken]);
            return $stmt->fetch();
        } catch (PDOException $e) {
            error_log("Ошибка проверки сессии: " . $e->getMessage());
            throw new Exception("Не удалось проверить сессию");
        }
    }
    
    /**
     * Удаление сессии (выход из системы)
     * @param string $sessionToken Токен сессии
     * @return bool Результат операции
     */
    public function destroySession($sessionToken) {
        try {
            $sql = "DELETE FROM sessions WHERE session_token = ?";
            $stmt = $this->pdo->prepare($sql);
            return $stmt->execute([$sessionToken]);
        } catch (PDOException $e) {
            error_log("Ошибка удаления сессии: " . $e->getMessage());
            throw new Exception("Не удалось завершить сессию");
        }
    }
    
    /**
     * Продление сессии
     * @param string $sessionToken Токен сессии
     * @return bool Результат операции
     */
    public function extendSession($sessionToken) {
        try {
            $expiresAt = date('Y-m-d H:i:s', strtotime('+30 days'));
            $sql = "UPDATE sessions SET expires_at = ? WHERE session_token = ?";
            $stmt = $this->pdo->prepare($sql);
            return $stmt->execute([$expiresAt, $sessionToken]);
        } catch (PDOException $e) {
            error_log("Ошибка продления сессии: " . $e->getMessage());
            throw new Exception("Не удалось продлить сессию");
        }
    }
    
    /**
     * Удаление истекших сессий
     * @return int Количество удаленных сессий
     */
    public function cleanupExpiredSessions() {
        try {
            $sql = "DELETE FROM sessions WHERE expires_at <= NOW()";
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute();
            return $stmt->rowCount();
        } catch (PDOException $e) {
            error_log("Ошибка очистки сессий: " . $e->getMessage());
            throw new Exception("Не удалось очистить истекшие сессии");
        }
    }
}
?>