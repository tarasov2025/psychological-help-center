<?php
/**
 * Панель управления администратора для центра психологии и консультирования
 */

// Подключаем middleware для проверки аутентификации и ролей
require_once __DIR__ . '/../middleware/auth.php';

// Проверяем, что пользователь аутентифицирован и имеет роль администратора
$user = requireRole('admin');

// Подключаем модели
require_once __DIR__ . '/../models/User.php';
require_once __DIR__ . '/../models/Review.php';
require_once __DIR__ . '/../models/Consultation.php';

// Инициализируем модели
$userModel = new User();
$reviewModel = new Review();
$consultationModel = new Consultation();

// Обработка действий с отзывами
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $reviewId = intval($_POST['review_id'] ?? 0);
    
    if ($reviewId > 0) {
        try {
            switch ($action) {
                case 'approve':
                    // Одобряем отзыв
                    if ($reviewModel->approveReview($reviewId)) {
                        $successMessage = "Отзыв одобрен.";
                    } else {
                        $errors[] = "Не удалось одобрить отзыв.";
                    }
                    break;
                    
                case 'delete':
                    // Удаляем отзыв
                    if ($reviewModel->deleteReview($reviewId)) {
                        $successMessage = "Отзыв удален.";
                    } else {
                        $errors[] = "Не удалось удалить отзыв.";
                    }
                    break;
                    
                default:
                    $errors[] = "Неверное действие.";
            }
        } catch (Exception $e) {
            error_log("Ошибка обработки отзыва: " . $e->getMessage());
            $errors[] = "Произошла ошибка при обработке отзыва. Попробуйте позже.";
        }
    }
}

$errors = $errors ?? [];
$successMessage = $successMessage ?? '';

// Получаем статистику
$totalUsers = count($userModel->getAllUsers());
$totalReviews = $reviewModel->getReviewStats();
$totalConsultations = count($consultationModel->getAllConsultations());

// Получаем последние отзывы для модерации
$pendingReviews = $reviewModel->getAllReviews(false); // Все отзывы, не только одобренные
$pendingReviews = array_filter($pendingReviews, function($review) {
    return !$review['is_approved'];
});

// Получаем последние консультации
$recentConsultations = array_slice($consultationModel->getAllConsultations(), 0, 5);
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Панель управления администратора - Центр психологии и консультирования</title>
    <link rel="stylesheet" href="../../css/styles.css">
    <link rel="stylesheet" href="../../css/accessible.css" id="accessible-theme" disabled>
</head>
<body>
    <!-- Шапка сайта -->
    <header class="header">
        <div class="container">
            <div class="logo">
                <h1>Центр психологии и консультирования</h1>
            </div>
            <nav class="main-nav">
                <ul>
                    <li><a href="../../index.html">Главная</a></li>
                    <li><a href="../../about.html">О нас</a></li>
                    <li><a href="../../services.html">Услуги</a></li>
                    <li><a href="../../specialists.html">Специалисты</a></li>
                    <li><a href="../../articles.html">Статьи</a></li>
                    <li><a href="../../reviews.html">Отзывы</a></li>
                    <li><a href="../../contacts.html">Контакты</a></li>
                </ul>
            </nav>
            <div class="auth-buttons">
                <span class="user-info">Администратор: <?php echo htmlspecialchars($user['first_name'] . ' ' . $user['last_name']); ?></span>
                <a href="../auth/logout.php" class="btn btn-outline">Выход</a>
            </div>
            <div class="accessibility-controls">
                <button id="theme-toggle" aria-label="Переключить тему для слабовидящих">Для слабовидящих</button>
            </div>
        </div>
    </header>

    <!-- Основное содержимое -->
    <main>
        <section class="admin-dashboard">
            <div class="container">
                <h2>Панель управления администратора</h2>
                
                <?php if (!empty($errors)): ?>
                <div class="alert alert-error">
                    <ul>
                        <?php foreach ($errors as $error): ?>
                        <li><?php echo htmlspecialchars($error); ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
                <?php endif; ?>
                
                <?php if (!empty($successMessage)): ?>
                <div class="alert alert-success">
                    <p><?php echo htmlspecialchars($successMessage); ?></p>
                </div>
                <?php endif; ?>
                
                <!-- Статистика -->
                <div class="stats-grid">
                    <div class="stat-card">
                        <h3>Пользователи</h3>
                        <p class="stat-value"><?php echo $totalUsers; ?></p>
                        <p class="stat-label">Всего пользователей</p>
                    </div>
                    
                    <div class="stat-card">
                        <h3>Отзывы</h3>
                        <p class="stat-value"><?php echo $totalReviews['total_reviews']; ?></p>
                        <p class="stat-label">Всего отзывов</p>
                    </div>
                    
                    <div class="stat-card">
                        <h3>Консультации</h3>
                        <p class="stat-value"><?php echo $totalConsultations; ?></p>
                        <p class="stat-label">Всего записей</p>
                    </div>
                    
                    <div class="stat-card">
                        <h3>Средний рейтинг</h3>
                        <p class="stat-value"><?php echo round($totalReviews['average_rating'], 1); ?>/5</p>
                        <p class="stat-label">По всем отзывам</p>
                    </div>
                </div>
                
                <!-- Действия администратора -->
                <div class="admin-actions">
                    <h3>Управление системой</h3>
                    <div class="action-buttons">
                        <a href="create_user.php" class="btn btn-primary">Создать пользователя</a>
                        <a href="create_admin.php" class="btn btn-secondary">Создать администратора</a>
                        <a href="reviews.php" class="btn btn-secondary">Модерация отзывов</a>
                    </div>
                </div>

                <!-- Последние отзывы для модерации -->
                <?php if (!empty($pendingReviews)): ?>
                <div class="admin-section">
                    <h3>Отзывы, ожидающие модерации</h3>
                    <div class="reviews-list">
                        <?php foreach (array_slice($pendingReviews, 0, 5) as $review): ?>
                        <div class="review-item">
                            <div class="review-header">
                                <span class="review-author"><?php echo htmlspecialchars($review['first_name'] . ' ' . $review['last_name']); ?></span>
                                <span class="review-date"><?php echo date('d.m.Y H:i', strtotime($review['created_at'])); ?></span>
                            </div>
                            <div class="review-content">
                                <div class="review-rating">
                                    <?php for ($i = 1; $i <= 5; $i++): ?>
                                        <?php if ($i <= $review['rating']): ?>
                                            <span class="star filled">★</span>
                                        <?php else: ?>
                                            <span class="star">☆</span>
                                        <?php endif; ?>
                                    <?php endfor; ?>
                                </div>
                                <p><?php echo htmlspecialchars($review['comment']); ?></p>
                            </div>
                            <div class="review-actions">
                                <form method="POST" style="display: inline;">
                                    <input type="hidden" name="review_id" value="<?php echo $review['id']; ?>">
                                    <input type="hidden" name="action" value="approve">
                                    <button type="submit" class="btn btn-small btn-success">Одобрить</button>
                                </form>
                                <form method="POST" style="display: inline;">
                                    <input type="hidden" name="review_id" value="<?php echo $review['id']; ?>">
                                    <input type="hidden" name="action" value="delete">
                                    <button type="submit" class="btn btn-small btn-danger" onclick="return confirm('Вы уверены, что хотите удалить этот отзыв?')">Удалить</button>
                                </form>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php endif; ?>
                
                <!-- Последние консультации -->
                <?php if (!empty($recentConsultations)): ?>
                <div class="admin-section">
                    <h3>Последние записи на консультации</h3>
                    <div class="consultations-table">
                        <table>
                            <thead>
                                <tr>
                                    <th>Клиент</th>
                                    <th>Специалист</th>
                                    <th>Дата и время</th>
                                    <th>Статус</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($recentConsultations as $consultation): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($consultation['client_first_name'] . ' ' . $consultation['client_last_name']); ?></td>
                                    <td><?php echo htmlspecialchars($consultation['specialist_first_name'] . ' ' . $consultation['specialist_last_name']); ?></td>
                                    <td><?php echo date('d.m.Y H:i', strtotime($consultation['consultation_date'] . ' ' . $consultation['consultation_time'])); ?></td>
                                    <td>
                                        <span class="status status-<?php echo $consultation['status']; ?>">
                                            <?php 
                                            switch ($consultation['status']) {
                                                case 'scheduled': echo 'Запланирована'; break;
                                                case 'completed': echo 'Завершена'; break;
                                                case 'cancelled': echo 'Отменена'; break;
                                                default: echo $consultation['status'];
                                            }
                                            ?>
                                        </span>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </section>
    </main>

    <!-- Подвал сайта -->
    <footer>
        <div class="container">
            <div class="footer-content">
                <div class="footer-section">
                    <h3>Центр психологии и консультирования</h3>
                    <p>Помогаем людям с 2010 года</p>
                </div>
                <div class="footer-section">
                    <h4>Контакты</h4>
                    <p>Телефон: +7 (XXX) XXX-XX-XX</p>
                    <p>Email: info@psychology-center.ru</p>
                </div>
                <div class="footer-section">
                    <h4>Адрес</h4>
                    <p>г. Москва, ул. Примерная, д. 10</p>
                </div>
            </div>
            <div class="footer-bottom">
                <p>&copy; 2025 Центр психологии и консультирования. Все права защищены.</p>
            </div>
        </div>
    </footer>
    <script src="../../js/theme-switcher.js"></script>
</body>
</html>