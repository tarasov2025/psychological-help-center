/**
 * Скрипт для переключения тем оформления сайта
 * Позволяет переключаться между стандартной и доступной темой для слабовидящих
 */

document.addEventListener('DOMContentLoaded', function() {
    // Получаем элемент кнопки переключения темы
    const themeToggle = document.getElementById('theme-toggle');
    
    // Получаем элемент доступной темы
    const accessibleTheme = document.getElementById('accessible-theme');
    
    // Проверяем, есть ли сохраненная тема в localStorage
    const savedTheme = localStorage.getItem('preferredTheme');
    
    // Если есть сохраненная тема и она "accessible", активируем доступную тему
    if (savedTheme === 'accessible') {
        enableAccessibleTheme();
        updateToggleButton(true);
    }
    
    // Добавляем обработчик события клика на кнопку переключения темы
    if (themeToggle) {
        themeToggle.addEventListener('click', function() {
            // Проверяем текущее состояние темы
            if (accessibleTheme && accessibleTheme.disabled) {
                // Включаем доступную тему
                enableAccessibleTheme();
                // Сохраняем выбор в localStorage
                localStorage.setItem('preferredTheme', 'accessible');
                // Обновляем текст кнопки
                updateToggleButton(true);
            } else {
                // Отключаем доступную тему (возвращаемся к стандартной)
                disableAccessibleTheme();
                // Сохраняем выбор в localStorage
                localStorage.setItem('preferredTheme', 'default');
                // Обновляем текст кнопки
                updateToggleButton(false);
            }
        });
    }
    
    /**
     * Включает доступную тему
     */
    function enableAccessibleTheme() {
        if (accessibleTheme) {
            accessibleTheme.disabled = false;
            // Добавляем класс к body для дополнительных стилей
            document.body.classList.add('accessible-theme');
        }
    }
    
    /**
     * Отключает доступную тему
     */
    function disableAccessibleTheme() {
        if (accessibleTheme) {
            accessibleTheme.disabled = true;
            // Удаляем класс с body
            document.body.classList.remove('accessible-theme');
        }
    }
    
    /**
     * Обновляет текст кнопки в зависимости от текущей темы
     * @param {boolean} isAccessible - флаг, указывающий, включена ли доступная тема
     */
    function updateToggleButton(isAccessible) {
        if (themeToggle) {
            if (isAccessible) {
                themeToggle.textContent = 'Обычная тема';
                themeToggle.setAttribute('aria-label', 'Переключить на обычную тему');
            } else {
                themeToggle.textContent = 'Для слабовидящих';
                themeToggle.setAttribute('aria-label', 'Переключить тему для слабовидящих');
            }
        }
    }
});