<?php
/**
 * Страница редактирования профиля клиента для центра психологии и консультирования
 */
 
// Подключаем middleware для проверки аутентификации и ролей
require_once __DIR__ . '/../middleware/auth.php';

// Проверяем, что пользователь аутентифицирован и имеет роль клиента
$user = requireRole('client');

// Подключаем необходимые файлы
require_once __DIR__ . '/../models/User.php';

// Инициализируем модель пользователя
$userModel = new User();

// Получаем данные текущего пользователя
$userId = $user['id'];

// Проверяем, что запрос был POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Получаем данные из формы
    $firstName = trim($_POST['first_name'] ?? '');
    $lastName = trim($_POST['last_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    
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
    } elseif ($email !== $user['email'] && $userModel->emailExists($email)) {
        $errors[] = "Пользователь с таким email уже существует";
    }
    
    // Проверка телефона (если указан)
    if (!empty($phone) && !preg_match('/^[\+]?[0-9\s\-\(\)]+$/', $phone)) {
        $errors[] = "Неверный формат телефона";
    }
    
    // Если нет ошибок, обновляем профиль
    if (empty($errors)) {
        try {
            // Подготавливаем данные для обновления
            $updateData = [
                'first_name' => $firstName,
                'last_name' => $lastName,
                'email' => $email,
                'phone' => $phone
            ];
            
            // Обновляем профиль пользователя
            if ($userModel->updateUser($userId, $updateData)) {
                // Обновляем данные в сессии
                $user['first_name'] = $firstName;
                $user['last_name'] = $lastName;
                $user['email'] = $email;
                $user['phone'] = $phone;
                
                $successMessage = "Профиль успешно обновлен.";
            } else {
                $errors[] = "Не удалось обновить профиль. Попробуйте позже.";
            }
        } catch (Exception $e) {
            error_log("Ошибка обновления профиля: " . $e->getMessage());
            $errors[] = "Произошла ошибка при обновлении профиля. Попробуйте позже.";
        }
    }
} else {
    // Если это не POST запрос, используем текущие данные пользователя
    $firstName = $user['first_name'];
    $lastName = $user['last_name'];
    $email = $user['email'];
    $phone = $user['phone'] ?? '';
    $errors = [];
    $successMessage = '';
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Редактирование профиля - Центр психологии и консультирования</title>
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
        <section class="edit-profile-section">
            <div class="container">
                <h2>Редактирование профиля</h2>
                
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
                    <form id="editProfileForm" action="edit_profile.php" method="POST">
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
                        
                        <div class="form-actions">
                            <button type="submit" class="btn btn-primary">Сохранить изменения</button>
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
        document.getElementById('editProfileForm').addEventListener('submit', function(e) {
            // Получаем значения полей
            const firstName = document.getElementById('firstName').value.trim();
            const lastName = document.getElementById('lastName').value.trim();
            const email = document.getElementById('email').value.trim();
            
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
            
            // Если форма невалидна, предотвращаем отправку
            if (!isValid) {
                e.preventDefault();
            }
        });
    </script>
</body>
</html>