<?php
/**
 * Модель пользователя для центра психологии и консультирования
 */

require_once __DIR__ . '/../config/database.php';

class User {
    private $pdo;
    
    public function __construct() {
        $this->pdo = DatabaseConfig::getConnection();
    }
    
    /**
     * Создание нового пользователя
     * @param string $firstName Имя
     * @param string $lastName Фамилия
     * @param string $email Email
     * @param string $phone Телефон (опционально)
     * @param string $password Пароль
     * @param int $roleId ID роли
     * @param bool $isActive Активен ли пользователь (по умолчанию false)
     * @return int ID созданного пользователя
     */
    public function createUser($firstName, $lastName, $email, $phone, $password, $roleId, $isActive = false) {
        try {
            $sql = "INSERT INTO users (first_name, last_name, email, phone, password_hash, role_id, is_active, email_verified)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
            $stmt = $this->pdo->prepare($sql);
            $passwordHash = password_hash($password, PASSWORD_DEFAULT);
            $stmt->execute([$firstName, $lastName, $email, $phone, $passwordHash, $roleId, $isActive, $isActive]);
            return $this->pdo->lastInsertId();
        } catch (PDOException $e) {
            error_log("Ошибка создания пользователя: " . $e->getMessage());
            throw new Exception("Не удалось создать пользователя");
        }
    }
    
    /**
     * Получение пользователя по email
     * @param string $email Email пользователя
     * @return array|null Данные пользователя или null
     */
    public function getUserByEmail($email) {
        try {
            $sql = "SELECT u.*, r.name as role_name FROM users u 
                    JOIN roles r ON u.role_id = r.id 
                    WHERE u.email = ?";
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([$email]);
            return $stmt->fetch();
        } catch (PDOException $e) {
            error_log("Ошибка получения пользователя: " . $e->getMessage());
            throw new Exception("Не удалось получить данные пользователя");
        }
    }
    
    /**
     * Получение пользователя по ID
     * @param int $id ID пользователя
     * @return array|null Данные пользователя или null
     */
    public function getUserById($id) {
        try {
            $sql = "SELECT u.*, r.name as role_name FROM users u 
                    JOIN roles r ON u.role_id = r.id 
                    WHERE u.id = ?";
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([$id]);
            return $stmt->fetch();
        } catch (PDOException $e) {
            error_log("Ошибка получения пользователя: " . $e->getMessage());
            throw new Exception("Не удалось получить данные пользователя");
        }
    }
    
    /**
     * Обновление данных пользователя
     * @param int $id ID пользователя
     * @param array $data Данные для обновления
     * @return bool Результат операции
     */
    public function updateUser($id, $data) {
        try {
            // Формируем запрос динамически
            $fields = [];
            $values = [];
            
            foreach ($data as $key => $value) {
                $fields[] = "$key = ?";
                $values[] = $value;
            }
            
            $values[] = $id; // Для WHERE
            
            $sql = "UPDATE users SET " . implode(', ', $fields) . " WHERE id = ?";
            $stmt = $this->pdo->prepare($sql);
            return $stmt->execute($values);
        } catch (PDOException $e) {
            error_log("Ошибка обновления пользователя: " . $e->getMessage());
            throw new Exception("Не удалось обновить данные пользователя");
        }
    }
    
    /**
     * Получение всех пользователей
     * @return array Список всех пользователей
     */
    public function getAllUsers() {
        try {
            $sql = "SELECT u.*, r.name as role_name FROM users u 
                    JOIN roles r ON u.role_id = r.id 
                    ORDER BY u.created_at DESC";
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute();
            return $stmt->fetchAll();
        } catch (PDOException $e) {
            error_log("Ошибка получения пользователей: " . $e->getMessage());
            throw new Exception("Не удалось получить список пользователей");
        }
    }
    
    /**
     * Удаление пользователя
     * @param int $id ID пользователя
     * @return bool Результат операции
     */
    public function deleteUser($id) {
        try {
            $sql = "DELETE FROM users WHERE id = ?";
            $stmt = $this->pdo->prepare($sql);
            return $stmt->execute([$id]);
        } catch (PDOException $e) {
            error_log("Ошибка удаления пользователя: " . $e->getMessage());
            throw new Exception("Не удалось удалить пользователя");
        }
    }
    
    /**
     * Проверка существования email
     * @param string $email Email для проверки
     * @return bool Существует ли email
     */
    public function emailExists($email) {
        try {
            $sql = "SELECT COUNT(*) FROM users WHERE email = ?";
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([$email]);
            return $stmt->fetchColumn() > 0;
        } catch (PDOException $e) {
            error_log("Ошибка проверки email: " . $e->getMessage());
            throw new Exception("Не удалось проверить email");
        }
    }
    
    /**
     * Активация пользователя
     * @param int $id ID пользователя
     * @return bool Результат операции
     */
    public function activateUser($id) {
        try {
            $sql = "UPDATE users SET is_active = TRUE, email_verified = TRUE WHERE id = ?";
            $stmt = $this->pdo->prepare($sql);
            return $stmt->execute([$id]);
        } catch (PDOException $e) {
            error_log("Ошибка активации пользователя: " . $e->getMessage());
            throw new Exception("Не удалось активировать пользователя");
        }
    }
}
?>