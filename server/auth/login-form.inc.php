<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Вход - Центр психологии и консультирования</title>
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
                    <li><a href="../../about.html">О центре</a></li>
                    <li><a href="../../services.html">Услуги</a></li>
                    <li><a href="../../specialists.html">Специалисты</a></li>
                    <li><a href="../../articles.html">Статьи</a></li>
                    <li><a href="../../reviews.html">Отзывы</a></li>
                    <li><a href="../../contacts.html">Контакты</a></li>
                </ul>
            </nav>
            <div class="auth-buttons">
                <a href="login.html" class="btn btn-outline">Вход</a>
                <a href="register.html" class="btn btn-primary">Регистрация</a>
            </div>
            <div class="accessibility-controls">
                <button id="theme-toggle" aria-label="Переключить тему для слабовидящих">Для слабовидящих</button>
            </div>
        </div>
    </header>

    <!-- Основное содержимое -->
    <main class="main-content">
        <section class="auth-page">
            <div class="container">
                <div class="auth-form-container">
                    <h2>Вход в личный кабинет</h2>
                    
                    <?php if (!empty($errors)): ?>
                    <div class="alert alert-error">
                        <ul>
                            <?php foreach ($errors as $error): ?>
                            <li><?php echo htmlspecialchars($error); ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                    <?php endif; ?>
                    
                    <form id="login-form" class="auth-form" action="login.php" method="POST">
                        <div class="form-group">
                            <label for="email">Email *</label>
                            <input type="email" id="email" name="email" value="<?php echo htmlspecialchars($email); ?>" required>
                        </div>
                        <div class="form-group">
                            <label for="password">Пароль *</label>
                            <input type="password" id="password" name="password" required>
                        </div>
                        <div class="form-group form-checkbox">
                            <input type="checkbox" id="remember_me" name="remember_me" <?php echo isset($_POST['remember_me']) ? 'checked' : ''; ?>>
                            <label for="remember_me">Запомнить меня</label>
                        </div>
                        <div class="form-group">
                            <button type="submit" class="btn btn-primary">Войти</button>
                        </div>
                        <div class="form-footer">
                            <p><a href="../../forgot_password.html">Забыли пароль?</a></p>
                            <p>Нет аккаунта? <a href="register.html">Зарегистрироваться</a></p>
                        </div>
                    </form>
                </div>
            </div>
        </section>
    </main>

    <!-- Подвал сайта -->
    <footer class="footer">
        <div class="container">
            <div class="footer-content">
                <div class="footer-section">
                    <h3>Контакты</h3>
                    <p>Адрес: г. Москва, ул. Примерная, д. 10</p>
                    <p>Телефон: +7 (495) 123-45-67</p>
                    <p>Email: info@psychocenter.ru</p>
                </div>
                <div class="footer-section">
                    <h3>Режим работы</h3>
                    <p>Пн-Пт: 9:00 - 19:00</p>
                    <p>Сб: 10:00 - 16:00</p>
                    <p>Вс: выходной</p>
                </div>
                <div class="footer-section">
                    <h3>Навигация</h3>
                    <ul>
                        <li><a href="../../index.html">Главная</a></li>
                        <li><a href="../../about.html">О центре</a></li>
                        <li><a href="../../services.html">Услуги</a></li>
                        <li><a href="../../contacts.html">Контакты</a></li>
                    </ul>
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