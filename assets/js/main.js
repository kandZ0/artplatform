/**
 * Main JavaScript file for ArtPlatform
 */

// DOM Ready
document.addEventListener('DOMContentLoaded', function() {
    // Initialize all modules
    initGlobalModules();
    initPageSpecificModules();
});

/**
 * Инициализация глобальных модулей
 */
function initGlobalModules() {
    // Базовые модули
    initMobileMenu();
    initDropdowns();
    initForms();
    initFlashMessages();
    initLazyLoading();
    
    // Модальные окна (если есть на странице)
    if (document.querySelector('.modal')) {
        initModals();
    }
}

/**
 * Инициализация модулей для конкретных страниц
 */
function initPageSpecificModules() {
    const body = document.body;
    
    // Магазин
    if (body.classList.contains('shop-page') || document.querySelector('.shop-container')) {
        new ShopModule();
    }
    
    // Подписки
    if (body.classList.contains('subscription-page') || document.querySelector('.subscription-container')) {
        new SubscriptionModule();
    }
    
    // Профиль
    if (body.classList.contains('profile-page') || document.querySelector('.profile-container')) {
        // Инициализация модуля профиля
    }
    
    // Портфолио
    if (document.querySelector('.portfolio-container')) {
        initPortfolioModule();
    }
    
    // Кастомизация
    if (document.querySelector('.customization-container')) {
        initCustomizationModule();
    }
}

/**
 * Модуль модальных окон
 */
function initModals() {
    // Закрытие по клику на крестик
    document.querySelectorAll('.modal-close').forEach(btn => {
        btn.addEventListener('click', function() {
            this.closest('.modal').classList.remove('show');
        });
    });
    
    // Закрытие по клику вне окна
    document.querySelectorAll('.modal').forEach(modal => {
        modal.addEventListener('click', function(event) {
            if (event.target === this) {
                this.classList.remove('show');
            }
        });
    });
}

/**
 * Модуль портфолио
 */
function initPortfolioModule() {
    // Логика управления портфолио
    const selectAllBtn = document.getElementById('select-all');
    const deleteSelectedBtn = document.getElementById('delete-selected');
    
    if (selectAllBtn) {
        selectAllBtn.addEventListener('click', function() {
            document.querySelectorAll('.artwork-select').forEach(cb => {
                cb.checked = true;
            });
            updateDeleteButton();
        });
    }
    
    if (deleteSelectedBtn) {
        deleteSelectedBtn.addEventListener('click', async function() {
            const selectedIds = Array.from(document.querySelectorAll('.artwork-select:checked'))
                .map(cb => cb.id.replace('artwork-', ''));
            
            if (selectedIds.length === 0) return;
            
            if (confirm(`Удалить ${selectedIds.length} работ?`)) {
                try {
                    const response = await API.request('/artplatform/api/artwork.php?action=delete_multiple', 'POST', {
                        artwork_ids: selectedIds
                    });
                    
                    if (response.success) {
                        API.showSuccess(`Удалено ${selectedIds.length} работ`);
                        selectedIds.forEach(id => {
                            const item = document.querySelector(`[data-id="${id}"]`);
                            if (item) item.remove();
                        });
                    }
                } catch (error) {
                    API.showError('Ошибка при удалении');
                }
            }
        });
    }
    
    function updateDeleteButton() {
        const selectedCount = document.querySelectorAll('.artwork-select:checked').length;
        const deleteBtn = document.getElementById('delete-selected');
        if (deleteBtn) {
            deleteBtn.style.display = selectedCount > 0 ? 'inline-block' : 'none';
            deleteBtn.textContent = `🗑️ Удалить выбранные (${selectedCount})`;
        }
    }
    
    document.querySelectorAll('.artwork-select').forEach(cb => {
        cb.addEventListener('change', updateDeleteButton);
    });
}

/**
 * Модуль кастомизации
 */
function initCustomizationModule() {
    // Фильтр по типам в инвентаре
    const typeFilter = document.getElementById('type-filter');
    if (typeFilter) {
        typeFilter.addEventListener('change', function() {
            const selectedType = this.value;
            document.querySelectorAll('.collection-tab').forEach(tab => {
                tab.style.display = (selectedType === 'all' || tab.dataset.type === selectedType) 
                    ? 'block' 
                    : 'none';
            });
        });
    }
}