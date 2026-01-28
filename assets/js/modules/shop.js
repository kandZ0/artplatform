/**
 * Магазин - логика покупки предметов
 */
class ShopModule {
    constructor() {
        this.buyModal = document.getElementById('buy-modal');
        this.buyBtns = document.querySelectorAll('.buy-btn');
        this.currentItemId = null;
        this.currentItemPrice = 0;
        
        this.init();
    }
    
    init() {
        this.bindEvents();
    }
    
    bindEvents() {
        // Обработка кликов по кнопкам покупки
        this.buyBtns.forEach(btn => {
            btn.addEventListener('click', (e) => this.handleBuyClick(e));
        });
        
        // Закрытие модального окна
        const closeBtn = this.buyModal?.querySelector('.modal-close');
        const cancelBtn = this.buyModal?.querySelector('#cancel-buy');
        
        if (closeBtn) closeBtn.addEventListener('click', () => this.closeModal());
        if (cancelBtn) cancelBtn.addEventListener('click', () => this.closeModal());
        
        // Клик вне модального окна
        this.buyModal?.addEventListener('click', (e) => {
            if (e.target === this.buyModal) this.closeModal();
        });
        
        // Подтверждение покупки
        const confirmBtn = this.buyModal?.querySelector('#confirm-buy');
        if (confirmBtn) {
            confirmBtn.addEventListener('click', () => this.confirmPurchase());
        }
    }
    
    handleBuyClick(event) {
        const btn = event.currentTarget;
        
        if (btn.disabled) {
            API.showError(btn.title || 'Этот товар недоступен');
            return;
        }
        
        this.currentItemId = btn.dataset.itemId;
        this.currentItemPrice = parseFloat(btn.dataset.itemPrice);
        const itemTitle = btn.dataset.itemTitle;
        
        this.updateModalContent(itemTitle);
        this.showModal();
    }
    
    updateModalContent(itemTitle) {
        const titleSpan = document.getElementById('item-title');
        const priceSpan = document.getElementById('item-price');
        const balanceAfterSpan = document.getElementById('balance-after');
        
        if (titleSpan) titleSpan.textContent = itemTitle;
        if (priceSpan) priceSpan.textContent = this.currentItemPrice.toFixed(2);
        
        if (balanceAfterSpan) {
            const balance = this.getUserBalance();
            const newBalance = balance - this.currentItemPrice;
            
            balanceAfterSpan.textContent = `После покупки: ${newBalance.toFixed(2)} ₽`;
            balanceAfterSpan.style.color = newBalance < 0 ? '#f44336' : '#4caf50';
        }
    }
    
    getUserBalance() {
        const balanceElement = document.querySelector('.balance-amount');
        if (balanceElement) {
            return parseFloat(balanceElement.textContent.replace(/[^\d.]/g, ''));
        }
        return 0;
    }
    
    showModal() {
        if (this.buyModal) {
            this.buyModal.classList.add('show');
        }
    }
    
    closeModal() {
        if (this.buyModal) {
            this.buyModal.classList.remove('show');
        }
        this.currentItemId = null;
        this.currentItemPrice = 0;
    }
    
    async confirmPurchase() {
        const confirmBtn = document.getElementById('confirm-buy');
        API.toggleLoading(confirmBtn, true);
        
        try {
            const response = await API.request('/artplatform/api/shop.php?action=buy', 'POST', {
                item_id: this.currentItemId
            });
            
            if (response.success) {
                API.showSuccess('Предмет успешно куплен!');
                this.closeModal();
                
                // Обновляем баланс
                this.updateBalance();
                
                // Перезагружаем страницу
                setTimeout(() => location.reload(), 1000);
            }
        } catch (error) {
            API.showError(error.message || 'Ошибка при покупке');
        } finally {
            API.toggleLoading(confirmBtn, false);
        }
    }
    
    updateBalance() {
        const balanceAmount = document.querySelector('.balance-amount');
        if (balanceAmount) {
            const currentBalance = this.getUserBalance();
            const newBalance = currentBalance - this.currentItemPrice;
            balanceAmount.textContent = newBalance.toFixed(2) + ' ₽';
        }
    }
}

// Экспорт для использования в main.js
window.ShopModule = ShopModule;