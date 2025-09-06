/**
 * Скрипт для обработки формы обратной связи
 * Обрабатывает отправку данных формы и отображает сообщения
 */

document.addEventListener('DOMContentLoaded', function() {
    // Получаем форму обратной связи
    const contactForm = document.getElementById('contact-form');
    
    // Получаем элемент для отображения сообщений
    const formMessage = document.getElementById('form-message');
    
    // Если форма существует, добавляем обработчик события отправки
    if (contactForm) {
        contactForm.addEventListener('submit', function(e) {
            // Предотвращаем стандартное поведение формы
            e.preventDefault();
            
            // Проверяем валидность формы
            if (validateForm()) {
                // Если форма валидна, отправляем данные
                submitForm();
            }
        });
    }
    
    /**
     * Валидация формы перед отправкой
     * @returns {boolean} - true, если форма валидна, иначе false
     */
    function validateForm() {
        // Получаем значения полей
        const name = document.getElementById('name').value.trim();
        const email = document.getElementById('email').value.trim();
        const message = document.getElementById('message').value.trim();
        
        // Сбрасываем предыдущие ошибки
        clearErrors();
        
        // Флаг валидности формы
        let isValid = true;
        
        // Проверяем обязательные поля
        if (!name) {
            showError('name', 'Пожалуйста, введите ваше имя');
            isValid = false;
        }
        
        if (!email) {
            showError('email', 'Пожалуйста, введите ваш email');
            isValid = false;
        } else if (!isValidEmail(email)) {
            showError('email', 'Пожалуйста, введите корректный email');
            isValid = false;
        }
        
        if (!message) {
            showError('message', 'Пожалуйста, введите ваше сообщение');
            isValid = false;
        }
        
        return isValid;
    }
    
    /**
     * Проверяет, является ли строка корректным email адресом
     * @param {string} email - проверяемый email
     * @returns {boolean} - true, если email корректен, иначе false
     */
    function isValidEmail(email) {
        const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        return emailRegex.test(email);
    }
    
    /**
     * Отображает сообщение об ошибке для указанного поля
     * @param {string} fieldId - ID поля
     * @param {string} message - текст ошибки
     */
    function showError(fieldId, message) {
        // Создаем элемент для отображения ошибки
        const errorElement = document.createElement('div');
        errorElement.className = 'error-text';
        errorElement.textContent = message;
        errorElement.style.color = '#dc3545';
        errorElement.style.fontSize = '0.875rem';
        errorElement.style.marginTop = '0.25rem';
        
        // Находим поле и добавляем после него сообщение об ошибке
        const field = document.getElementById(fieldId);
        if (field.parentNode) {
            field.parentNode.insertBefore(errorElement, field.nextSibling);
        }
        
        // Добавляем визуальное выделение поля с ошибкой
        field.style.borderColor = '#dc3545';
    }
    
    /**
     * Очищает все сообщения об ошибках
     */
    function clearErrors() {
        // Удаляем все элементы с ошибками
        const errorElements = document.querySelectorAll('.error-text');
        errorElements.forEach(element => element.remove());
        
        // Сбрасываем стили полей
        const fields = document.querySelectorAll('#contact-form input, #contact-form textarea, #contact-form select');
        fields.forEach(field => {
            field.style.borderColor = '';
        });
    }
    
    /**
     * Отправка данных формы (имитация)
     */
    function submitForm() {
        // Получаем данные формы
        const formData = new FormData(contactForm);
        
        // Отображаем сообщение о процессе отправки
        showMessage('Отправка сообщения...', 'info');
        
        // Имитируем отправку данных (в реальном приложении здесь будет AJAX запрос)
        setTimeout(() => {
            // Генерируем случайный результат для демонстрации
            const isSuccess = Math.random() > 0.2; // 80% успешных отправок
            
            if (isSuccess) {
                // Отображаем сообщение об успехе
                showMessage('Спасибо! Ваше сообщение успешно отправлено. Мы свяжемся с вами в ближайшее время.', 'success');
                
                // Очищаем форму
                contactForm.reset();
            } else {
                // Отображаем сообщение об ошибке
                showMessage('Произошла ошибка при отправке сообщения. Пожалуйста, попробуйте еще раз позже.', 'error');
            }
        }, 1500);
    }
    
    /**
     * Отображает сообщение пользователю
     * @param {string} message - текст сообщения
     * @param {string} type - тип сообщения (success, error, info)
     */
    function showMessage(message, type) {
        // Устанавливаем текст сообщения
        formMessage.textContent = message;
        
        // Удаляем предыдущие классы
        formMessage.className = 'form-message';
        
        // Добавляем класс в зависимости от типа сообщения
        switch(type) {
            case 'success':
                formMessage.classList.add('success');
                break;
            case 'error':
                formMessage.classList.add('error');
                break;
            case 'info':
                formMessage.classList.add('info');
                break;
        }
        
        // Отображаем сообщение
        formMessage.style.display = 'block';
        
        // Прокручиваем к сообщению
        formMessage.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    }
});