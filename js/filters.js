/**
 * Скрипт для фильтрации специалистов и статей
 * Позволяет фильтровать контент по различным критериям
 */

document.addEventListener('DOMContentLoaded', function() {
    // Фильтрация специалистов
    initSpecialistsFilter();
    
    // Фильтрация статей
    initArticlesFilter();
});

/**
 * Инициализация фильтрации специалистов
 */
function initSpecialistsFilter() {
    // Получаем элементы фильтров для специалистов
    const specializationFilter = document.getElementById('specialization-filter');
    const experienceFilter = document.getElementById('experience-filter');
    
    // Получаем все карточки специалистов
    const specialistCards = document.querySelectorAll('.specialist-card');
    
    // Если элементы фильтров существуют, добавляем обработчики событий
    if (specializationFilter && experienceFilter) {
        specializationFilter.addEventListener('change', filterSpecialists);
        experienceFilter.addEventListener('change', filterSpecialists);
    }
    
    /**
     * Фильтрация специалистов по выбранным критериям
     */
    function filterSpecialists() {
        // Получаем выбранные значения
        const selectedSpecialization = specializationFilter.value;
        const selectedExperience = experienceFilter.value;
        
        // Проходим по всем карточкам специалистов
        specialistCards.forEach(card => {
            // Получаем данные о специалисте из атрибутов data
            const cardSpecializations = card.getAttribute('data-specialization') || '';
            const cardExperience = card.getAttribute('data-experience') || '';
            
            // Проверяем соответствие по специализации
            const matchesSpecialization = selectedSpecialization === 'all' || 
                                         cardSpecializations.includes(selectedSpecialization);
            
            // Проверяем соответствие по опыту
            const matchesExperience = selectedExperience === 'all' || 
                                     cardExperience === selectedExperience;
            
            // Отображаем или скрываем карточку в зависимости от соответствия
            if (matchesSpecialization && matchesExperience) {
                card.style.display = 'block';
            } else {
                card.style.display = 'none';
            }
        });
    }
}

/**
 * Инициализация фильтрации статей
 */
function initArticlesFilter() {
    // Получаем элементы фильтров для статей
    const categoryFilter = document.getElementById('category-filter');
    const dateFilter = document.getElementById('date-filter');
    
    // Получаем все карточки статей
    const articleCards = document.querySelectorAll('.article-card');
    
    // Если элементы фильтров существуют, добавляем обработчики событий
    if (categoryFilter && dateFilter) {
        categoryFilter.addEventListener('change', filterArticles);
        dateFilter.addEventListener('change', filterArticles);
    }
    
    /**
     * Фильтрация статей по выбранным критериям
     */
    function filterArticles() {
        // Получаем выбранные значения
        const selectedCategory = categoryFilter.value;
        const selectedDate = dateFilter.value;
        
        // Преобразуем NodeList в массив для возможности сортировки
        const articlesArray = Array.from(articleCards);
        
        // Сначала сортируем статьи по дате, если выбрана сортировка по дате
        if (selectedDate !== 'all') {
            articlesArray.sort((a, b) => {
                const dateA = new Date(a.querySelector('.article-date').textContent);
                const dateB = new Date(b.querySelector('.article-date').textContent);
                
                if (selectedDate === 'newest') {
                    return dateB - dateA; // По убыванию (новые первыми)
                } else {
                    return dateA - dateB; // По возрастанию (старые первыми)
                }
            });
            
            // Переставляем элементы в DOM в соответствии с новым порядком
            const container = articleCards[0].parentNode;
            articlesArray.forEach(article => {
                container.appendChild(article);
            });
        }
        
        // Затем фильтруем по категории
        articlesArray.forEach(card => {
            // Получаем данные о статье из атрибутов data
            const cardCategories = card.getAttribute('data-category') || '';
            
            // Проверяем соответствие по категории
            const matchesCategory = selectedCategory === 'all' || 
                                   cardCategories.includes(selectedCategory);
            
            // Отображаем или скрываем карточку в зависимости от соответствия
            if (matchesCategory) {
                card.style.display = 'block';
            } else {
                card.style.display = 'none';
            }
        });
    }
}