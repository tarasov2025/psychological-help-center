<?php
/**
 * Модель для сброса пароля в центре психологии и консультирования
 */

require_once __DIR__ . '/../config/database.php';

class PasswordReset {
    private $pdo;
    
    public function __construct() {
        $this->pdo = DatabaseConfig::getConnection();
    }
    
    /**
     * Создание токена для сброса пароля
     * @param int $userId ID пользователя
     * @return string Токен сброса пароля
     */
    public function createResetToken($userId) {
        try {
            // Удаляем существующие токены для этого пользователя
            $this->deleteUserTokens($userId);
            
            // Генерируем новый токен
            $token = bin2hex(random_bytes(32));
            
            // Устанавливаем срок действия (1 час)
            $expiresAt = date('Y-m-d H:i:s', strtotime('+1 hour'));
            
            $sql = "INSERT INTO password_reset_tokens (user_id, token, expires_at) VALUES (?, ?, ?)";
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([$userId, $token, $expiresAt]);
            
            return $token;
        } catch (PDOException $e) {
            error_log("Ошибка создания токена сброса пароля: " . $e->getMessage());
            throw new Exception("Не удалось создать токен сброса пароля");
        }
    }
    
    /**
     * Проверка валидности токена
     * @param string $token Токен сброса пароля
     * @return array|null Данные пользователя или null
     */
    public function validateToken($token) {
        try {
            $sql = "SELECT prt.*, u.email, u.first_name, u.last_name 
                    FROM password_reset_tokens prt
                    JOIN users u ON prt.user_id = u.id
                    WHERE prt.token = ? AND prt.expires_at > NOW()";
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([$token]);
            return $stmt->fetch();
        } catch (PDOException $e) {
            error_log("Ошибка проверки токена сброса пароля: " . $e->getMessage());
            throw new Exception("Не удалось проверить токен сброса пароля");
        }
    }
    
    /**
     * Сброс пароля пользователя
     * @param int $userId ID пользователя
     * @param string $newPassword Новый пароль
     * @return bool Результат операции
     */
    public function resetPassword($userId, $newPassword) {
        try {
            $passwordHash = password_hash($newPassword, PASSWORD_DEFAULT);
            $sql = "UPDATE users SET password_hash = ? WHERE id = ?";
            $stmt = $this->pdo->prepare($sql);
            $result = $stmt->execute([$passwordHash, $userId]);
            
            // Удаляем использованные токены
            if ($result) {
                $this->deleteUserTokens($userId);
            }
            
            return $result;
        } catch (PDOException $e) {
            error_log("Ошибка сброса пароля: " . $e->getMessage());
            throw new Exception("Не удалось сбросить пароль");
        }
    }
    
    /**
     * Удаление токенов пользователя
     * @param int $userId ID пользователя
     * @return bool Результат операции
     */
    public function deleteUserTokens($userId) {
        try {
            $sql = "DELETE FROM password_reset_tokens WHERE user_id = ?";
            $stmt = $this->pdo->prepare($sql);
            return $stmt->execute([$userId]);
        } catch (PDOException $e) {
            error_log("Ошибка удаления токенов: " . $e->getMessage());
            throw new Exception("Не удалось удалить токены");
        }
    }
    
    /**
     * Удаление истекших токенов
     * @return int Количество удаленных токенов
     */
    public function cleanupExpiredTokens() {
        try {
            $sql = "DELETE FROM password_reset_tokens WHERE expires_at <= NOW()";
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute();
            return $stmt->rowCount();
        } catch (PDOException $e) {
            error_log("Ошибка очистки токенов: " . $e->getMessage());
            throw new Exception("Не удалось очистить истекшие токены");
        }
    }
}
?>