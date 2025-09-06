<?php
/**
 * Страница записи клиента на консультацию для центра психологии и консультирования
 */

// Подключаем middleware для проверки аутентификации и ролей
require_once __DIR__ . '/../middleware/auth.php';

// Проверяем, что пользователь аутентифицирован и имеет роль клиента
$user = requireRole('client');

// Подключаем необходимые файлы
require_once __DIR__ . '/../models/User.php';
require_once __DIR__ . '/../models/Consultation.php';
require_once __DIR__ . '/../utils/email.php';

// Инициализируем модели
$userModel = new User();
$consultationModel = new Consultation();

// Получаем список администраторов как замену специалистам
$specialists = [];
try {
    $specialists = $userModel->getUsersByRole('admin');
} catch (Exception $e) {
    error_log("Ошибка получения списка администраторов: " . $e->getMessage());
    $specialists = [];
}

// Проверяем, что запрос был POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Получаем данные из формы
    $specialistId = intval($_POST['specialist_id'] ?? 0);
    $date = trim($_POST['date'] ?? '');
    $time = trim($_POST['time'] ?? '');
    $notes = trim($_POST['notes'] ?? '');
    
    // Валидация данных
    $errors = [];
    
    // Проверка администратора
    if (empty($specialistId) || !in_array($specialistId, array_column($specialists, 'id'))) {
        $errors[] = "Неверный администратор";
    }
    
    // Проверка даты
    if (empty($date)) {
        $errors[] = "Дата обязательна для заполнения";
    } elseif (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
        $errors[] = "Неверный формат даты";
    } elseif (strtotime($date) < strtotime(date('Y-m-d'))) {
        $errors[] = "Дата не может быть в прошлом";
    }
    
    // Проверка времени
    if (empty($time)) {
        $errors[] = "Время обязательно для заполнения";
    } elseif (!preg_match('/^\d{2}:\d{2}$/', $time)) {
        $errors[] = "Неверный формат времени";
    }
    
    // Проверка доступности времени
    if (empty($errors)) {
        try {
            if (!$consultationModel->isTimeAvailable($specialistId, $date, $time)) {
                $errors[] = "Выбранное время уже занято. Пожалуйста, выберите другое время.";
            }
        } catch (Exception $e) {
            error_log("Ошибка проверки доступности времени: " . $e->getMessage());
            $errors[] = "Произошла ошибка при проверке доступности времени. Попробуйте позже.";
        }
    }
    
    // Если нет ошибок, создаем запись на консультацию
    if (empty($errors)) {
        try {
            // Создаем запись на консультацию
            $consultationId = $consultationModel->createConsultation(
                $user['id'], // ID клиента
                $specialistId, // ID специалиста
                $date, // Дата
                $time, // Время
                $notes // Заметки
            );
            
            if ($consultationId) {
                // Получаем данные специалиста для отправки уведомления
                $specialist = $userModel->getUserById($specialistId);
                
                // Отправляем уведомление клиенту
                $consultationData = [
                    'date' => date('d.m.Y', strtotime($date)),
                    'time' => $time,
                    'specialist' => $specialist['first_name'] . ' ' . $specialist['last_name'],
                    'notes' => $notes
                ];
                
                // Отправляем уведомление клиенту
                sendConsultationNotification($user['email'], $user['first_name'], $consultationData);
                
                $successMessage = "Вы успешно записаны на консультацию. Подтверждение отправлено на ваш email.";
                
                // В реальном приложении можно добавить перенаправление:
                // header("Location: dashboard.php?booked=1");
                // exit();
            } else {
                $errors[] = "Не удалось создать запись на консультацию. Попробуйте позже.";
            }
        } catch (Exception $e) {
            error_log("Ошибка создания записи на консультацию: " . $e->getMessage());
            $errors[] = "Произошла ошибка при создании записи на консультацию. Попробуйте позже.";
        }
    }
} else {
    // Если это не POST запрос, инициализируем пустые значения
    $specialistId = 0;
    $date = '';
    $time = '';
    $notes = '';
    $errors = [];
    $successMessage = '';
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Запись на консультацию - Центр психологии и консультирования</title>
    <link rel="stylesheet" href="../../css/styles.css">
    <link rel="stylesheet" href="../../css/accessible.css" id="accessible-theme" disabled>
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
        <section class="book-consultation-section">
            <div class="container">
                <h2>Запись на консультацию</h2>
                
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
                
                <div class="form-container">
                    <form id="bookConsultationForm" action="book_consultation.php" method="POST">
                        <div class="form-group">
                            <label for="specialist_id">Администратор *</label>
                            <select id="specialist_id" name="specialist_id" required>
                                <option value="">Выберите администратора</option>
                                <?php foreach ($specialists as $specialist): ?>
                                <option value="<?php echo $specialist['id']; ?>" <?php echo $specialistId == $specialist['id'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($specialist['first_name'] . ' ' . $specialist['last_name']); ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label for="date">Дата *</label>
                            <input type="date" id="date" name="date" value="<?php echo htmlspecialchars($date); ?>" min="<?php echo date('Y-m-d'); ?>" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="time">Время *</label>
                            <input type="time" id="time" name="time" value="<?php echo htmlspecialchars($time); ?>" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="notes">Примечания</label>
                            <textarea id="notes" name="notes" rows="4" placeholder="Опишите, что вас беспокоит..."><?php echo htmlspecialchars($notes); ?></textarea>
                        </div>
                        
                        <div class="form-actions">
                            <button type="submit" class="btn btn-primary">Записаться на консультацию</button>
                            <a href="dashboard.php" class="btn btn-secondary">Отмена</a>
                        </div>
                    </form>
                </div>
                
                <!-- Информация о доступных администраторах -->
                <?php if (!empty($specialists)): ?>
                <div class="specialists-info">
                    <h3>Наши администраторы</h3>
                    <div class="specialists-grid">
                        <?php foreach ($specialists as $specialist): ?>
                        <div class="specialist-card">
                            <div class="specialist-info">
                                <h4><?php echo htmlspecialchars($specialist['first_name'] . ' ' . $specialist['last_name']); ?></h4>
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

    <!-- Скрипты для валидации формы -->
    <script>
        document.getElementById('bookConsultationForm').addEventListener('submit', function(e) {
            // Получаем значения полей
            const specialistId = document.getElementById('specialist_id').value;
            const date = document.getElementById('date').value;
            const time = document.getElementById('time').value;
            
            let isValid = true;
            
            // Валидация администратора
            if (!specialistId) {
                alert('Выберите администратора');
                isValid = false;
            }
            
            // Валидация даты
            if (!date) {
                alert('Выберите дату');
                isValid = false;
            }
            
            // Валидация времени
            if (!time) {
                alert('Выберите время');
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