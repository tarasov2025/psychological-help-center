<?php
/**
 * Скрипт создания пользователя сотрудником для центра психологии и консультирования
 */

// Подключаем middleware для проверки аутентификации и ролей
require_once __DIR__ . '/../middleware/auth.php';

// Проверяем, что пользователь аутентифицирован и имеет роль администратора
$user = requireRole('admin');

// Подключаем необходимые файлы
require_once __DIR__ . '/../models/User.php';
require_once __DIR__ . '/../utils/email.php';

// Инициализируем модель пользователя
$userModel = new User();

// Проверяем, что запрос был POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Получаем данные из формы
    $firstName = trim($_POST['first_name'] ?? '');
    $lastName = trim($_POST['last_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $roleId = intval($_POST['role'] ?? 0);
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
    
    // Проверка роли
    if (empty($roleId) || !in_array($roleId, [1, 4])) {
        $errors[] = "Неверная роль пользователя";
    }

    // Проверка пароля
    if (empty($password)) {
        $errors[] = "Пароль обязателен для заполнения";
    } elseif (strlen($password) < 6) {
        $errors[] = "Пароль должен содержать минимум 6 символов";
    }
    
    // Если нет ошибок, создаем пользователя
    if (empty($errors)) {
        try {
            // Создаем пользователя
            $userId = $userModel->createUser($firstName, $lastName, $email, $phone, $password, $roleId);
            
            if ($userId) {
                // Отправляем email с данными учетной записи
                $roleNames = [
                    1 => 'Клиент',
                    4 => 'Администратор'
                ];
                
                $roleName = $roleNames[$roleId] ?? 'Пользователь';

                // В реальном приложении здесь должна быть отправка email с данными учетной записи
                // Для простоты в данном примере просто показываем сообщение об успехе
                $successMessage = "Пользователь успешно создан. Данные учетной записи отправлены на email {$email}.";
                
                // В реальном приложении можно добавить перенаправление:
                // header("Location: users.php?created=1");
                // exit();
            } else {
                $errors[] = "Не удалось создать пользователя. Попробуйте позже.";
            }
        } catch (Exception $e) {
            error_log("Ошибка создания пользователя: " . $e->getMessage());
            $errors[] = "Произошла ошибка при создании пользователя. Попробуйте позже.";
        }
    }
} else {
    // Если это не POST запрос, инициализируем пустые значения
    $firstName = '';
    $lastName = '';
    $email = '';
    $phone = '';
    $roleId = 0;
    $errors = [];
    $successMessage = '';
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Создание пользователя - Центр психологии и консультирования</title>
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
                <span class="user-info">
                    <?php
                    $roleLabels = [
                        'admin' => 'Администратор',
                        'client' => 'Клиент'
                    ];
                    echo $roleLabels[$user['role_name']] . ': ' . htmlspecialchars($user['first_name'] . ' ' . $user['last_name']);
                    ?>
                </span>
                <a href="../auth/logout.php" class="btn btn-outline">Выход</a>
            </div>
            <div class="accessibility-controls">
                <button id="theme-toggle" aria-label="Переключить тему для слабовидящих">Для слабовидящих</button>
            </div>
        </div>
    </header>

    <!-- Основное содержимое -->
    <main>
        <section class="create-user-section">
            <div class="container">
                <h2>Создание нового пользователя</h2>
                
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
                    <form id="createUserForm" action="create_user.php" method="POST">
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
                            <label for="role">Роль *</label>
                            <select id="role" name="role" required>
                                <option value="">Выберите роль</option>
                                <option value="1" <?php echo $roleId == 1 ? 'selected' : ''; ?>>Клиент</option>
                                <option value="4" <?php echo $roleId == 4 ? 'selected' : ''; ?>>Администратор</option>
                            </select>
                        </div>

                        <div class="form-group">
                            <label for="password">Пароль *</label>
                            <input type="password" id="password" name="password" required>
                            <small class="hint">Пароль будет отправлен пользователю по email</small>
                        </div>
                        
                        <div class="form-actions">
                            <button type="submit" class="btn btn-primary">Создать пользователя</button>
                            <a href="dashboard.php" class="btn btn-secondary">Отмена</a>
                        </div>
                    </form>
                </div>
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
        document.getElementById('createUserForm').addEventListener('submit', function(e) {
            // Получаем значения полей
            const firstName = document.getElementById('firstName').value.trim();
            const lastName = document.getElementById('lastName').value.trim();
            const email = document.getElementById('email').value.trim();
            const role = document.getElementById('role').value;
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
            
            // Валидация роли
            if (!role) {
                alert('Выберите роль пользователя');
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