<?php
/**
 * Страница оставления отзыва клиентом для центра психологии и консультирования
 */

// Подключаем middleware для проверки аутентификации и ролей
require_once __DIR__ . '/../middleware/auth.php';

// Проверяем, что пользователь аутентифицирован и имеет роль клиента
$user = requireRole('client');

// Подключаем необходимые файлы
require_once __DIR__ . '/../models/User.php';
require_once __DIR__ . '/../models/Review.php';

// Инициализируем модели
$userModel = new User();
$reviewModel = new Review();

// Получаем ID администратора из параметров запроса
$specialistId = intval($_GET['specialist_id'] ?? 0);

// Проверяем, что администратор существует
$specialist = null;
if ($specialistId > 0) {
    try {
        $specialist = $userModel->getUserById($specialistId);
        // Проверяем, что пользователь действительно является администратором
        if ($specialist && $specialist['role_name'] !== 'admin') {
            $specialist = null;
        }
    } catch (Exception $e) {
        error_log("Ошибка получения данных администратора: " . $e->getMessage());
        $specialist = null;
    }
}

// Если администратор не найден, показываем ошибку
if (!$specialist) {
    $error = "Администратор не найден.";
}

// Проверяем, что запрос был POST
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $specialist) {
    // Получаем данные из формы
    $rating = intval($_POST['rating'] ?? 0);
    $comment = trim($_POST['comment'] ?? '');
    
    // Валидация данных
    $errors = [];
    
    // Проверка рейтинга
    if ($rating < 1 || $rating > 5) {
        $errors[] = "Пожалуйста, укажите рейтинг от 1 до 5 звезд.";
    }
    
    // Проверка комментария
    if (empty($comment)) {
        $errors[] = "Комментарий обязателен для заполнения.";
    } elseif (strlen($comment) < 10) {
        $errors[] = "Комментарий должен содержать минимум 10 символов.";
    }
    
    // Если нет ошибок, создаем отзыв
    if (empty($errors)) {
        try {
            // Создаем отзыв
            $reviewId = $reviewModel->createReview(
                $user['id'], // ID клиента
                $specialistId, // ID специалиста
                $rating, // Рейтинг
                $comment // Комментарий
            );
            
            if ($reviewId) {
                $successMessage = "Спасибо за ваш отзыв! Он будет опубликован после модерации.";
                
                // В реальном приложении можно добавить перенаправление:
                // header("Location: dashboard.php?reviewed=1");
                // exit();
            } else {
                $errors[] = "Не удалось сохранить отзыв. Попробуйте позже.";
            }
        } catch (Exception $e) {
            error_log("Ошибка создания отзыва: " . $e->getMessage());
            $errors[] = "Произошла ошибка при сохранении отзыва. Попробуйте позже.";
        }
    }
} else {
    // Если это не POST запрос, инициализируем пустые значения
    $rating = 0;
    $comment = '';
    $errors = [];
    $successMessage = '';
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Оставить отзыв - Центр психологии и консультирования</title>
    <link rel="stylesheet" href="../../css/styles.css">
    <link rel="stylesheet" href="../../css/accessible.css">
</head>
<body>
    <!-- Шапка сайта -->
    <header>
        <div class="container">
            <div class="logo">
                <h1>Центр психологии и консультирования</h1>
            </div>
            <nav>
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
        </div>
    </header>

    <!-- Основное содержимое -->
    <main>
        <section class="leave-review-section">
            <div class="container">
                <h2>Оставить отзыв</h2>
                
                <?php if (isset($error)): ?>
                <div class="alert alert-error">
                    <p><?php echo htmlspecialchars($error); ?></p>
                </div>
                <?php elseif ($specialist): ?>
                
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
                
                <div class="review-header">
                    <h3>Отзыв об администраторе</h3>
                    <div class="specialist-info">
                        <p><strong><?php echo htmlspecialchars($specialist['first_name'] . ' ' . $specialist['last_name']); ?></strong></p>
                    </div>
                </div>
                
                <div class="form-container">
                    <form id="leaveReviewForm" action="leave_review.php?specialist_id=<?php echo $specialistId; ?>" method="POST">
                        <div class="form-group">
                            <label>Рейтинг *</label>
                            <div class="rating-stars">
                                <?php for ($i = 1; $i <= 5; $i++): ?>
                                <input type="radio" id="star<?php echo $i; ?>" name="rating" value="<?php echo $i; ?>" <?php echo $rating == $i ? 'checked' : ''; ?> required>
                                <label for="star<?php echo $i; ?>">★</label>
                                <?php endfor; ?>
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label for="comment">Ваш отзыв *</label>
                            <textarea id="comment" name="comment" rows="6" placeholder="Опишите ваш опыт взаимодействия с администратором..." required><?php echo htmlspecialchars($comment); ?></textarea>
                        </div>
                        
                        <div class="form-actions">
                            <button type="submit" class="btn btn-primary">Отправить отзыв</button>
                            <a href="dashboard.php" class="btn btn-secondary">Отмена</a>
                        </div>
                    </form>
                </div>
                
                <?php else: ?>
                <div class="alert alert-error">
                    <p>Администратор не найден.</p>
                </div>
                <div class="form-actions">
                    <a href="dashboard.php" class="btn btn-primary">Назад в личный кабинет</a>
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

    <!-- Скрипты для валидации формы -->
    <script>
        document.getElementById('leaveReviewForm').addEventListener('submit', function(e) {
            // Получаем значения полей
            const rating = document.querySelector('input[name="rating"]:checked');
            const comment = document.getElementById('comment').value.trim();
            
            let isValid = true;
            
            // Валидация рейтинга
            if (!rating) {
                alert('Пожалуйста, укажите рейтинг');
                isValid = false;
            }
            
            // Валидация комментария
            if (comment.length < 10) {
                alert('Комментарий должен содержать минимум 10 символов');
                isValid = false;
            }
            
            // Если форма невалидна, предотвращаем отправку
            if (!isValid) {
                e.preventDefault();
            }
        });
    </script>
</body>
</html>