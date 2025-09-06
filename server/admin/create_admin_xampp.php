<?php
/**
 * Скрипт для создания аккаунта администратора через XAMPP
 */

// Включаем вывод ошибок для отладки
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Подключаем необходимые файлы
require_once __DIR__ . '/../models/User.php';

// Инициализируем модель пользователя
$userModel = new User();

// Проверяем, что запрос был GET (для отображения формы) или POST (для обработки формы)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Получаем данные из формы
    $firstName = trim($_POST['first_name'] ?? '');
    $lastName = trim($_POST['last_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $password = $_POST['password'] ?? '';
    
    // Валидация данных
    $errors = [];
    
    // Проверка имени
    if (empty($firstName)) {
        $errors[] = "Имя обязательно для заполнения";
    } elseif (strlen($firstName) < 2) {
        $errors[] = "Имя должно содержать минимум 2 символа";
    }
    
    // Проверка фамилии
    if (empty($lastName)) {
        $errors[] = "Фамилия обязательна для заполнения";
    } elseif (strlen($lastName) < 2) {
        $errors[] = "Фамилия должна содержать минимум 2 символа";
    }
    
    // Проверка email
    if (empty($email)) {
        $errors[] = "Email обязателен для заполнения";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Неверный формат email";
    } elseif ($userModel->emailExists($email)) {
        $errors[] = "Пользователь с таким email уже существует";
    }
    
    // Проверка телефона (если указан)
    if (!empty($phone) && !preg_match('/^[\+]?[0-9\s\-\(\)]+$/', $phone)) {
        $errors[] = "Неверный формат телефона";
    }
    
    // Проверка пароля
    if (empty($password)) {
        $errors[] = "Пароль обязателен для заполнения";
    } elseif (strlen($password) < 6) {
        $errors[] = "Пароль должен содержать минимум 6 символов";
    }
    
    // Если нет ошибок, создаем администратора
    if (empty($errors)) {
        try {
            // Роль администратора имеет ID = 4
            $adminRoleId = 4;
            
            // Создаем пользователя с ролью администратора и активируем его сразу
            $userId = $userModel->createUser($firstName, $lastName, $email, $phone, $password, $adminRoleId, true);
            
            if ($userId) {
                $successMessage = "Аккаунт администратора успешно создан!";
            } else {
                $errors[] = "Не удалось создать аккаунт администратора. Попробуйте позже.";
            }
        } catch (Exception $e) {
            error_log("Ошибка создания администратора: " . $e->getMessage());
            $errors[] = "Произошла ошибка при создании аккаунта администратора: " . $e->getMessage();
        }
    }
} else {
    // Если это не POST запрос, инициализируем пустые значения
    $firstName = 'Admin';
    $lastName = 'Administrator';
    $email = 'admin@psychology-center.ru';
    $phone = '+71234567890';
    $password = 'AdminPass123';
    $errors = [];
    $successMessage = '';
}
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Создание администратора - Центр психологии и консультирования</title>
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
            <div class="accessibility-controls">
                <button id="theme-toggle" aria-label="Переключить тему для слабовидящих">Для слабовидящих</button>
            </div>
        </div>
    </header>

    <!-- Основное содержимое -->
    <main>
        <section class="create-user-section">
            <div class="container">
                <h2>Создание аккаунта администратора через XAMPP</h2>
                <p class="form-description">Эта форма используется для создания аккаунта администратора системы через XAMPP.</p>
                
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
                    <p>Теперь вы можете <a href="../auth/login.html">войти в систему</a> с учетными данными администратора.</p>
                </div>
                <?php endif; ?>
                
                <?php if (empty($successMessage)): ?>
                <div class="form-container">
                    <form id="createAdminForm" action="create_admin_xampp.php" method="POST">
                        <div class="form-group">
                            <label for="firstName">Имя *</label>
                            <input type="text" id="firstName" name="first_name" value="<?php echo htmlspecialchars($firstName); ?>" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="lastName">Фамилия *</label>
                            <input type="text" id="lastName" name="last_name" value="<?php echo htmlspecialchars($lastName); ?>" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="email">Email *</label>
                            <input type="email" id="email" name="email" value="<?php echo htmlspecialchars($email); ?>" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="phone">Телефон</label>
                            <input type="tel" id="phone" name="phone" value="<?php echo htmlspecialchars($phone); ?>">
                        </div>
                        
                        <div class="form-group">
                            <label for="password">Пароль *</label>
                            <input type="password" id="password" name="password" value="<?php echo htmlspecialchars($password); ?>" required>
                            <small class="hint">Пароль должен содержать минимум 6 символов</small>
                        </div>
                        
                        <div class="form-actions">
                            <button type="submit" class="btn btn-primary">Создать администратора</button>
                            <a href="../../index.html" class="btn btn-secondary">На главную</a>
                        </div>
                    </form>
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
    
    <!-- Скрипты для валидации формы -->
    <script>
        document.getElementById('createAdminForm').addEventListener('submit', function(e) {
            // Получаем значения полей
            const firstName = document.getElementById('firstName').value.trim();
            const lastName = document.getElementById('lastName').value.trim();
            const email = document.getElementById('email').value.trim();
            const password = document.getElementById('password').value;
            
            let isValid = true;
            
            // Валидация имени
            if (firstName.length < 2) {
                alert('Имя должно содержать минимум 2 символа');
                isValid = false;
            }
            
            // Валидация фамилии
            if (lastName.length < 2) {
                alert('Фамилия должна содержать минимум 2 символа');
                isValid = false;
            }
            
            // Валидация email
            const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            if (!emailRegex.test(email)) {
                alert('Введите корректный email');
                isValid = false;
            }
            
            // Валидация пароля
            if (password.length < 6) {
                alert('Пароль должен содержать минимум 6 символов');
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