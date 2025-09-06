<?php
/**
 * Модель консультаций для центра психологии и консультирования
 */

require_once __DIR__ . '/../config/database.php';

class Consultation {
    private $pdo;
    
    public function __construct() {
        $this->pdo = DatabaseConfig::getConnection();
    }
    
    /**
     * Создание новой записи на консультацию
     * @param int $clientId ID клиента
     * @param int|null $specialistId ID администратора (опционально)
     * @param string $date Дата консультации (YYYY-MM-DD)
     * @param string $time Время консультации (HH:MM)
     * @param string|null $notes Заметки (опционально)
     * @return int ID созданной консультации
     */
    public function createConsultation($clientId, $specialistId, $date, $time, $notes = null) {
        try {
            $sql = "INSERT INTO consultations (client_id, specialist_id, consultation_date, consultation_time, notes)
                    VALUES (?, ?, ?, ?, ?)";
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([$clientId, $specialistId, $date, $time, $notes]);
            return $this->pdo->lastInsertId();
        } catch (PDOException $e) {
            error_log("Ошибка создания консультации: " . $e->getMessage());
            throw new Exception("Не удалось создать запись на консультацию");
        }
    }
    
    /**
     * Получение всех консультаций
     * @return array Список консультаций
     */
    public function getAllConsultations() {
        try {
            $sql = "SELECT c.*, 
                           cl.first_name as client_first_name, cl.last_name as client_last_name,
                           sp.first_name as specialist_first_name, sp.last_name as specialist_last_name
                    FROM consultations c
                    JOIN users cl ON c.client_id = cl.id
                    JOIN users sp ON c.specialist_id = sp.id
                    ORDER BY c.consultation_date ASC, c.consultation_time ASC";
            
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute();
            return $stmt->fetchAll();
        } catch (PDOException $e) {
            error_log("Ошибка получения консультаций: " . $e->getMessage());
            throw new Exception("Не удалось получить список консультаций");
        }
    }
    
    /**
     * Получение консультаций клиента
     * @param int $clientId ID клиента
     * @return array Список консультаций клиента
     */
    public function getClientConsultations($clientId) {
        try {
            $sql = "SELECT c.*, 
                           sp.first_name as specialist_first_name, sp.last_name as specialist_last_name
                    FROM consultations c
                    JOIN users sp ON c.specialist_id = sp.id
                    WHERE c.client_id = ?
                    ORDER BY c.consultation_date ASC, c.consultation_time ASC";
            
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([$clientId]);
            return $stmt->fetchAll();
        } catch (PDOException $e) {
            error_log("Ошибка получения консультаций клиента: " . $e->getMessage());
            throw new Exception("Не удалось получить список консультаций клиента");
        }
    }
    
    /**
     * Получение консультаций администратора
     * @param int|null $specialistId ID администратора
     * @return array Список консультаций администратора
     */
    public function getSpecialistConsultations($specialistId) {
        try {
            $sql = "SELECT c.*,
                           cl.first_name as client_first_name, cl.last_name as client_last_name
                    FROM consultations c
                    JOIN users cl ON c.client_id = cl.id
                    WHERE c.specialist_id = ?
                    ORDER BY c.consultation_date ASC, c.consultation_time ASC";
            
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([$specialistId]);
            return $stmt->fetchAll();
        } catch (PDOException $e) {
            error_log("Ошибка получения консультаций администратора: " . $e->getMessage());
            throw new Exception("Не удалось получить список консультаций администратора");
        }
    }
    
    /**
     * Получение консультаций по дате
     * @param string $date Дата (YYYY-MM-DD)
     * @return array Список консультаций
     */
    public function getConsultationsByDate($date) {
        try {
            $sql = "SELECT c.*, 
                           cl.first_name as client_first_name, cl.last_name as client_last_name,
                           sp.first_name as specialist_first_name, sp.last_name as specialist_last_name
                    FROM consultations c
                    JOIN users cl ON c.client_id = cl.id
                    JOIN users sp ON c.specialist_id = sp.id
                    WHERE c.consultation_date = ?
                    ORDER BY c.consultation_time ASC";
            
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([$date]);
            return $stmt->fetchAll();
        } catch (PDOException $e) {
            error_log("Ошибка получения консультаций по дате: " . $e->getMessage());
            throw new Exception("Не удалось получить список консультаций по дате");
        }
    }
    
    /**
     * Обновление статуса консультации
     * @param int $consultationId ID консультации
     * @param string $status Новый статус (scheduled, completed, cancelled)
     * @return bool Результат операции
     */
    public function updateConsultationStatus($consultationId, $status) {
        try {
            $sql = "UPDATE consultations SET status = ? WHERE id = ?";
            $stmt = $this->pdo->prepare($sql);
            return $stmt->execute([$status, $consultationId]);
        } catch (PDOException $e) {
            error_log("Ошибка обновления статуса консультации: " . $e->getMessage());
            throw new Exception("Не удалось обновить статус консультации");
        }
    }
    
    /**
     * Отмена консультации
     * @param int $consultationId ID консультации
     * @return bool Результат операции
     */
    public function cancelConsultation($consultationId) {
        try {
            $sql = "UPDATE consultations SET status = 'cancelled' WHERE id = ?";
            $stmt = $this->pdo->prepare($sql);
            return $stmt->execute([$consultationId]);
        } catch (PDOException $e) {
            error_log("Ошибка отмены консультации: " . $e->getMessage());
            throw new Exception("Не удалось отменить консультацию");
        }
    }
    
    /**
     * Удаление консультации
     * @param int $consultationId ID консультации
     * @return bool Результат операции
     */
    public function deleteConsultation($consultationId) {
        try {
            $sql = "DELETE FROM consultations WHERE id = ?";
            $stmt = $this->pdo->prepare($sql);
            return $stmt->execute([$consultationId]);
        } catch (PDOException $e) {
            error_log("Ошибка удаления консультации: " . $e->getMessage());
            throw new Exception("Не удалось удалить консультацию");
        }
    }
    
    /**
     * Проверка доступности времени для консультации
     * @param int|null $specialistId ID администратора (опционально)
     * @param string $date Дата (YYYY-MM-DD)
     * @param string $time Время (HH:MM)
     * @return bool Доступно ли время
     */
    public function isTimeAvailable($specialistId, $date, $time) {
        try {
            $sql = "SELECT COUNT(*) FROM consultations
                    WHERE specialist_id = ? AND consultation_date = ? AND consultation_time = ?
                    AND status != 'cancelled'";
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([$specialistId, $date, $time]);
            return $stmt->fetchColumn() == 0;
        } catch (PDOException $e) {
            error_log("Ошибка проверки доступности времени: " . $e->getMessage());
            throw new Exception("Не удалось проверить доступность времени");
        }
    }
}
?>