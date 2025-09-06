<?php
/**
 * Модель отзывов для центра психологии и консультирования
 */

require_once __DIR__ . '/../config/database.php';

class Review {
    private $pdo;
    
    public function __construct() {
        $this->pdo = DatabaseConfig::getConnection();
    }
    
    /**
     * Создание нового отзыва
     * @param int $userId ID пользователя (клиента)
     * @param int|null $specialistId ID администратора (опционально)
     * @param int $rating Оценка (1-5)
     * @param string $comment Комментарий
     * @return int ID созданного отзыва
     */
    public function createReview($userId, $specialistId, $rating, $comment) {
        try {
            $sql = "INSERT INTO reviews (user_id, specialist_id, rating, comment) VALUES (?, ?, ?, ?)";
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([$userId, $specialistId, $rating, $comment]);
            return $this->pdo->lastInsertId();
        } catch (PDOException $e) {
            error_log("Ошибка создания отзыва: " . $e->getMessage());
            throw new Exception("Не удалось создать отзыв");
        }
    }
    
    /**
     * Получение всех отзывов
     * @param bool $approved Только одобренные отзывы
     * @return array Список отзывов
     */
    public function getAllReviews($approved = true) {
        try {
            $sql = "SELECT r.*, u.first_name, u.last_name, s.first_name as specialist_first_name, 
                           s.last_name as specialist_last_name 
                    FROM reviews r
                    JOIN users u ON r.user_id = u.id
                    LEFT JOIN users s ON r.specialist_id = s.id
                    WHERE (? OR r.is_approved = TRUE)
                    ORDER BY r.created_at DESC";
            
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([!$approved]); // Если approved=false, то получаем все
            return $stmt->fetchAll();
        } catch (PDOException $e) {
            error_log("Ошибка получения отзывов: " . $e->getMessage());
            throw new Exception("Не удалось получить отзывы");
        }
    }
    
    /**
     * Получение отзывов конкретного администратора
     * @param int $specialistId ID администратора
     * @param bool $approved Только одобренные отзывы
     * @return array Список отзывов
     */
    public function getReviewsBySpecialist($specialistId, $approved = true) {
        try {
            $sql = "SELECT r.*, u.first_name, u.last_name
                    FROM reviews r
                    JOIN users u ON r.user_id = u.id
                    WHERE r.specialist_id = ? AND (? OR r.is_approved = TRUE)
                    ORDER BY r.created_at DESC";
            
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([$specialistId, !$approved]);
            return $stmt->fetchAll();
        } catch (PDOException $e) {
            error_log("Ошибка получения отзывов администратора: " . $e->getMessage());
            throw new Exception("Не удалось получить отзывы администратора");
        }
    }
    
    /**
     * Получение отзывов конкретного пользователя
     * @param int $userId ID пользователя
     * @return array Список отзывов
     */
    public function getReviewsByUser($userId) {
        try {
            $sql = "SELECT r.*, u.first_name, u.last_name, s.first_name as specialist_first_name, 
                           s.last_name as specialist_last_name 
                    FROM reviews r
                    JOIN users u ON r.user_id = u.id
                    LEFT JOIN users s ON r.specialist_id = s.id
                    WHERE r.user_id = ?
                    ORDER BY r.created_at DESC";
            
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([$userId]);
            return $stmt->fetchAll();
        } catch (PDOException $e) {
            error_log("Ошибка получения отзывов пользователя: " . $e->getMessage());
            throw new Exception("Не удалось получить отзывы пользователя");
        }
    }
    
    /**
     * Одобрение отзыва (менеджер/админ)
     * @param int $reviewId ID отзыва
     * @return bool Результат операции
     */
    public function approveReview($reviewId) {
        try {
            $sql = "UPDATE reviews SET is_approved = TRUE WHERE id = ?";
            $stmt = $this->pdo->prepare($sql);
            return $stmt->execute([$reviewId]);
        } catch (PDOException $e) {
            error_log("Ошибка одобрения отзыва: " . $e->getMessage());
            throw new Exception("Не удалось одобрить отзыв");
        }
    }
    
    /**
     * Удаление отзыва
     * @param int $reviewId ID отзыва
     * @return bool Результат операции
     */
    public function deleteReview($reviewId) {
        try {
            $sql = "DELETE FROM reviews WHERE id = ?";
            $stmt = $this->pdo->prepare($sql);
            return $stmt->execute([$reviewId]);
        } catch (PDOException $e) {
            error_log("Ошибка удаления отзыва: " . $e->getMessage());
            throw new Exception("Не удалось удалить отзыв");
        }
    }
    
    /**
     * Получение статистики по отзывам
     * @return array Статистика
     */
    public function getReviewStats() {
        try {
            $sql = "SELECT 
                        COUNT(*) as total_reviews,
                        AVG(rating) as average_rating,
                        SUM(CASE WHEN is_approved = TRUE THEN 1 ELSE 0 END) as approved_reviews,
                        SUM(CASE WHEN is_approved = FALSE THEN 1 ELSE 0 END) as pending_reviews
                    FROM reviews";
            
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute();
            return $stmt->fetch();
        } catch (PDOException $e) {
            error_log("Ошибка получения статистики отзывов: " . $e->getMessage());
            throw new Exception("Не удалось получить статистику отзывов");
        }
    }
}
?>