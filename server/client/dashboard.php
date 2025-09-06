<?php
/**
 * Личный кабинет клиента для центра психологии и консультирования
 */

// Подключаем middleware для проверки аутентификации и ролей
require_once __DIR__ . '/../middleware/auth.php';

// Проверяем, что пользователь аутентифицирован и имеет роль клиента
$user = requireRole('client');

// Подключаем модели
require_once __DIR__ . '/../models/User.php';
require_once __DIR__ . '/../models/Consultation.php';
require_once __DIR__ . '/../models/Review.php';

// Инициализируем модели
$userModel = new User();
$consultationModel = new Consultation();
$reviewModel = new Review();

// Получаем данные клиента
$clientId = $user['id'];

// Обработка отмены консультации
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $consultationId = intval($_POST['consultation_id'] ?? 0);
    
    if ($action === 'cancel' && $consultationId > 0) {
        try {
            // Проверяем, что консультация принадлежит текущему клиенту
            $consultation = $consultationModel->getConsultationById($consultationId);
            if ($consultation && $consultation['client_id'] == $clientId) {
                // Отменяем консультацию
                if ($consultationModel->cancelConsultation($consultationId)) {
                    $successMessage = "Консультация отменена.";
                    // Обновляем список предстоящих консультаций
                    // Это простое решение - в реальном приложении лучше использовать AJAX
                    header("Location: dashboard.php");
                    exit();
                } else {
                    $errors[] = "Не удалось отменить консультацию.";
                }
            } else {
                $errors[] = "Консультация не найдена или не принадлежит вам.";
            }
        } catch (Exception $e) {
            error_log("Ошибка отмены консультации: " . $e->getMessage());
            $errors[] = "Произошла ошибка при отмене консультации. Попробуйте позже.";
        }
    }
}

$errors = $errors ?? [];
$successMessage = $successMessage ?? '';

// Получаем предстоящие консультации
$upcomingConsultations = [];
try {
    $allConsultations = $consultationModel->getClientConsultations($clientId);
    // Фильтруем только предстоящие консультации
    foreach ($allConsultations as $consultation) {
        $consultationDateTime = strtotime($consultation['consultation_date'] . ' ' . $consultation['consultation_time']);
        if ($consultationDateTime > time() && $consultation['status'] === 'scheduled') {
            $upcomingConsultations[] = $consultation;
        }
    }
    // Сортируем по дате
    usort($upcomingConsultations, function($a, $b) {
        $dateA = strtotime($a['consultation_date'] . ' ' . $a['consultation_time']);
        $dateB = strtotime($b['consultation_date'] . ' ' . $b['consultation_time']);
        return $dateA - $dateB;
    });
    // Ограничиваем 5 ближайшими
    $upcomingConsultations = array_slice($upcomingConsultations, 0, 5);
} catch (Exception $e) {
    error_log("Ошибка получения консультаций: " . $e->getMessage());
    $upcomingConsultations = [];
}

// Получаем историю консультаций
$pastConsultations = [];
try {
    $allConsultations = $consultationModel->getClientConsultations($clientId);
    // Фильтруем только прошедшие консультации
    foreach ($allConsultations as $consultation) {
        $consultationDateTime = strtotime($consultation['consultation_date'] . ' ' . $consultation['consultation_time']);
        if ($consultationDateTime < time() || $consultation['status'] === 'completed') {
            $pastConsultations[] = $consultation;
        }
    }
    // Сортируем по дате (новые первыми)
    usort($pastConsultations, function($a, $b) {
        $dateA = strtotime($a['consultation_date'] . ' ' . $a['consultation_time']);
        $dateB = strtotime($b['consultation_date'] . ' ' . $b['consultation_time']);
        return $dateB - $dateA;
    });
    // Ограничиваем 5 последними
    $pastConsultations = array_slice($pastConsultations, 0, 5);
} catch (Exception $e) {
    error_log("Ошибка получения истории консультаций: " . $e->getMessage());
    $pastConsultations = [];
}

// Получаем отзывы клиента
$clientReviews = [];
try {
    $clientReviews = $reviewModel->getReviewsByUser($clientId);
    // Ограничиваем 5 последними
    $clientReviews = array_slice($clientReviews, 0, 5);
} catch (Exception $e) {
    error_log("Ошибка получения отзывов: " . $e->getMessage());
    $clientReviews = [];
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Личный кабинет клиента - Центр психологии и консультирования</title>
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
                <span class="user-info">Клиент: <?php echo htmlspecialchars($user['first_name'] . ' ' . $user['last_name']); ?></span>
                <a href="../auth/logout.php" class="btn btn-outline">Выход</a>
            </div>
            <div class="accessibility-controls">
                <button id="theme-toggle" aria-label="Переключить тему для слабовидящих">Для слабовидящих</button>
            </div>
        </div>
    </header>

    <!-- Основное содержимое -->
    <main>
        <section class="client-dashboard">
            <div class="container">
                <h2>Личный кабинет клиента</h2>
                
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
                
                <!-- Профиль клиента -->
                <div class="profile-section">
                    <h3>Мой профиль</h3>
                    <div class="profile-info">
                        <div class="profile-details">
                            <p><strong>Имя:</strong> <?php echo htmlspecialchars($user['first_name'] . ' ' . $user['last_name']); ?></p>
                            <p><strong>Email:</strong> <?php echo htmlspecialchars($user['email']); ?></p>
                            <p><strong>Телефон:</strong> <?php echo htmlspecialchars($user['phone'] ?? 'Не указан'); ?></p>
                        </div>
                        <div class="profile-actions">
                            <a href="edit_profile.php" class="btn btn-secondary">Редактировать профиль</a>
                        </div>
                    </div>
                </div>
                
                <!-- Предстоящие консультации -->
                <?php if (!empty($upcomingConsultations)): ?>
                <div class="dashboard-section">
                    <h3>Предстоящие консультации</h3>
                    <div class="consultations-list">
                        <?php foreach ($upcomingConsultations as $consultation): ?>
                        <div class="consultation-item">
                            <div class="consultation-info">
                                <p class="specialist-name"><?php echo htmlspecialchars($consultation['specialist_first_name'] . ' ' . $consultation['specialist_last_name']); ?></p>
                                <p class="consultation-datetime">
                                    <?php echo date('d.m.Y H:i', strtotime($consultation['consultation_date'] . ' ' . $consultation['consultation_time'])); ?>
                                </p>
                            </div>
                            <div class="consultation-actions">
                                <form method="POST" style="display: inline;">
                                    <input type="hidden" name="action" value="cancel">
                                    <input type="hidden" name="consultation_id" value="<?php echo $consultation['id']; ?>">
                                    <button type="submit" class="btn btn-small btn-danger" onclick="return confirm('Вы уверены, что хотите отменить эту консультацию?')">Отменить</button>
                                </form>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php else: ?>
                <div class="dashboard-section">
                    <h3>Предстоящие консультации</h3>
                    <p>У вас нет предстоящих консультаций.</p>
                    <a href="../../services.html" class="btn btn-primary">Записаться на консультацию</a>
                </div>
                <?php endif; ?>
                
                <!-- История консультаций -->
                <?php if (!empty($pastConsultations)): ?>
                <div class="dashboard-section">
                    <h3>История консультаций</h3>
                    <div class="consultations-list">
                        <?php foreach ($pastConsultations as $consultation): ?>
                        <div class="consultation-item past">
                            <div class="consultation-info">
                                <p class="specialist-name"><?php echo htmlspecialchars($consultation['specialist_first_name'] . ' ' . $consultation['specialist_last_name']); ?></p>
                                <p class="consultation-datetime">
                                    <?php echo date('d.m.Y H:i', strtotime($consultation['consultation_date'] . ' ' . $consultation['consultation_time'])); ?>
                                </p>
                                <p class="consultation-status">
                                    Статус: 
                                    <?php 
                                    switch ($consultation['status']) {
                                        case 'completed': echo 'Завершена'; break;
                                        case 'cancelled': echo 'Отменена'; break;
                                        default: echo 'Завершена';
                                    }
                                    ?>
                                </p>
                            </div>
                            <div class="consultation-actions">
                                <?php if (!empty($consultation['notes'])): ?>
                                    <button class="btn btn-small btn-secondary" onclick="showNotes('<?php echo addslashes($consultation['notes']); ?>')">Заметки</button>
                                <?php endif; ?>
                                <!-- Кнопка для оставления отзыва, если отзыв еще не оставлен -->
                                <?php 
                                $hasReview = false;
                                foreach ($clientReviews as $review) {
                                    if ($review['specialist_id'] == $consultation['specialist_id']) {
                                        $hasReview = true;
                                        break;
                                    }
                                }
                                if (!$hasReview): ?>
                                    <a href="leave_review.php?specialist_id=<?php echo $consultation['specialist_id']; ?>" class="btn btn-small btn-primary">Оставить отзыв</a>
                                <?php endif; ?>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php endif; ?>
                
                <!-- Мои отзывы -->
                <?php if (!empty($clientReviews)): ?>
                <div class="dashboard-section">
                    <h3>Мои отзывы</h3>
                    <div class="reviews-list">
                        <?php foreach ($clientReviews as $review): ?>
                        <div class="review-item">
                            <div class="review-header">
                                <span class="review-specialist">
                                    <?php echo htmlspecialchars(($review['specialist_first_name'] ?? '') . ' ' . ($review['specialist_last_name'] ?? 'Специалист')); ?>
                                </span>
                                <span class="review-date"><?php echo date('d.m.Y', strtotime($review['created_at'])); ?></span>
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
                                <?php if ($review['is_approved']): ?>
                                    <span class="review-status approved">Одобрен</span>
                                <?php else: ?>
                                    <span class="review-status pending">На модерации</span>
                                <?php endif; ?>
                            </div>
                        </div>
                        <?php endforeach; ?>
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

    <!-- Модальное окно для заметок -->
    <div id="notesModal" class="modal" style="display: none;">
        <div class="modal-content">
            <span class="close" onclick="closeNotes()">&times;</span>
            <h3>Заметки к консультации</h3>
            <p id="notesContent"></p>
        </div>
    </div>

    <!-- Скрипты -->
    <script>
        function showNotes(notes) {
            document.getElementById('notesContent').textContent = notes;
            document.getElementById('notesModal').style.display = 'block';
        }
        
        function closeNotes() {
            document.getElementById('notesModal').style.display = 'none';
        }
        
        // Закрытие модального окна при клике вне его
        window.onclick = function(event) {
            var modal = document.getElementById('notesModal');
            if (event.target == modal) {
                modal.style.display = 'none';
            }
        }
    </script>
    <script src="../../js/theme-switcher.js"></script>
</body>
</html>