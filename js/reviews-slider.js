/**
 * Скрипт для слайдера отзывов
 * Обеспечивает навигацию между отзывами и автоматическую смену слайдов
 */
document.addEventListener('DOMContentLoaded', function() {
    // Получаем элементы слайдера
    const sliderTrack = document.querySelector('.slider-track');
    const slides = document.querySelectorAll('.review-slide');
    const prevBtn = document.querySelector('.prev-btn');
    const nextBtn = document.querySelector('.next-btn');
    const dots = document.querySelectorAll('.dot');
    
    // Проверяем наличие необходимых элементов
    if (!sliderTrack || !slides.length || !prevBtn || !nextBtn || !dots.length) {
        console.warn('Не удалось инициализировать слайдер отзывов: отсутствуют необходимые элементы');
        return;
    }
    
    // Переменные состояния
    let currentIndex = 0;
    let isTransitioning = false;
    let autoplayInterval;
    
    // Инициализация слайдера
    initSlider();
    
    /**
     * Инициализация слайдера
     */
    function initSlider() {
        // Задаём изначальное положение
        updateSliderPosition();
        
        // Включаем transition для анимации
        sliderTrack.style.transition = "transform 0.5s ease";
        
        // Добавляем обработчики событий
        prevBtn.addEventListener('click', goToPrevSlide);
        nextBtn.addEventListener('click', goToNextSlide);
        
        // Добавляем обработчики для точек навигации
        dots.forEach((dot, index) => {
            dot.addEventListener('click', () => goToSlide(index));
        });
        
        // Обработчик изменения размера окна
        window.addEventListener('resize', handleResize);
        
        // Запускаем автоматическое воспроизведение
        startAutoplay();
        
        // Пауза при наведении
        const sliderContainer = document.querySelector('.reviews-slider');
        if (sliderContainer) {
            sliderContainer.addEventListener('mouseenter', pauseAutoplay);
            sliderContainer.addEventListener('mouseleave', startAutoplay);
        }
    }
    
    /**
     * Переходит к следующему слайду
     */
    function goToNextSlide() {
        if (isTransitioning) return;
        
        isTransitioning = true;
        currentIndex = (currentIndex + 1) % slides.length;
        updateSliderPosition();
    }
    
    /**
     * Переходит к предыдущему слайду
     */
    function goToPrevSlide() {
        if (isTransitioning) return;
        
        isTransitioning = true;
        currentIndex = (currentIndex - 1 + slides.length) % slides.length;
        updateSliderPosition();
    }
    
    /**
     * Переходит к указанному слайду
     * @param {number} index - индекс слайда
     */
    function goToSlide(index) {
        if (isTransitioning || index === currentIndex) return;
        
        isTransitioning = true;
        currentIndex = index;
        updateSliderPosition();
    }
    
    /**
     * Обновляет позицию слайдера
     */
    function updateSliderPosition() {
        // Применяем трансформацию для перемещения трека
        // Используем проценты вместо пикселей для более надежного расчета
        sliderTrack.style.transform = `translateX(-${currentIndex * 100}%)`;
        
        // Обновляем активные точки
        updateDots();
        
        // После завершения перехода снимаем блокировку
        setTimeout(() => {
            isTransitioning = false;
        }, 500); // Должно совпадать с длительностью transition в CSS
    }
    
    /**
     * Обновляет состояние точек навигации
     */
    function updateDots() {
        dots.forEach((dot, index) => {
            if (index === currentIndex) {
                dot.classList.add('active');
            } else {
                dot.classList.remove('active');
            }
        });
    }
    
    /**
     * Обработчик изменения размера окна
     */
    function handleResize() {
        // Пересчитываем позицию слайдера после изменения размера
        sliderTrack.style.transition = 'none';
        sliderTrack.style.transform = `translateX(-${currentIndex * 100}%)`;
        
        // Восстанавливаем transition после короткой задержки
        setTimeout(() => {
            sliderTrack.style.transition = '';
        }, 50);
    }
    
    /**
     * Запускает автоматическое воспроизведение слайдера
     */
    function startAutoplay() {
        // Очищаем предыдущий интервал, если он есть
        if (autoplayInterval) {
            clearInterval(autoplayInterval);
        }
        
        // Устанавливаем новый интервал (5 секунд)
        autoplayInterval = setInterval(goToNextSlide, 5000);
    }
    
    /**
     * Приостанавливает автоматическое воспроизведение слайдера
     */
    function pauseAutoplay() {
        if (autoplayInterval) {
            clearInterval(autoplayInterval);
            autoplayInterval = null;
        }
    }
    
    // Добавляем клавиатурную навигацию
    document.addEventListener('keydown', function(e) {
        // Проверяем, что слайдер видим на экране
        const sliderRect = document.querySelector('.reviews-slider').getBoundingClientRect();
        const isVisible = sliderRect.top < window.innerHeight && sliderRect.bottom >= 0;
        
        if (!isVisible) return;
        
        switch(e.key) {
            case 'ArrowLeft':
                e.preventDefault();
                goToPrevSlide();
                break;
            case 'ArrowRight':
                e.preventDefault();
                goToNextSlide();
                break;
        }
    });
});