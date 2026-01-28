/**
 * Подписки - логика оформления подписок
 */
class SubscriptionModule {
    constructor() {
        this.subscribeModal = document.getElementById('subscribe-modal');
        this.openSubscribeBtns = document.querySelectorAll('.open-subscribe-modal');
        this.currentTier = '';
        this.basePrice = 0;
        
        this.init();
    }
    
    init() {
        this.bindEvents();
        this.setupDurationOptions();
    }
    
    bindEvents() {
        // Открытие модального окна подписки
        this.openSubscribeBtns.forEach(btn => {
            btn.addEventListener('click', (e) => this.handleSubscribeClick(e));
        });
        
        // Закрытие модального окна
        const closeBtn = this.subscribeModal?.querySelector('.modal-close');
        const cancelBtn = this.subscribeModal?.querySelector('#cancel-subscribe');
        
        if (closeBtn) closeBtn.addEventListener('click', () => this.closeModal());
        if (cancelBtn) cancelBtn.addEventListener('click', () => this.closeModal());
        
        // Клик вне модального окна
        this.subscribeModal?.addEventListener('click', (e) => {
            if (e.target === this.subscribeModal) this.closeModal();
        });
        
        // Изменение длительности подписки
        const durationOptions = document.querySelectorAll('input[name="duration"]');
        durationOptions.forEach(option => {
            option.addEventListener('change', () => this.updatePrices());
        });
        
        // Обработка формы
        const subscribeForm = document.getElementById('subscribe-form');
        if (subscribeForm) {
            subscribeForm.addEventListener('submit', (e) => this.handleSubmit(e));
        }
    }
    
    handleSubscribeClick(event) {
        const btn = event.currentTarget;
        this.currentTier = btn.dataset.tier;
        this.basePrice = parseFloat(btn.dataset.price);
        
        this.updateModalContent();
        this.updatePrices();
        this.showModal();
    }
    
    updateModalContent() {
        const tierNames = {
            'premium': 'Premium',
            'pro': 'Pro'
        };
        
        const tierDescriptions = {
            'premium': 'Идеально для активных художников',
            'pro': 'Лучший выбор для профессионалов'
        };
        
        const selectedPlanInfo = document.getElementById('selected-plan-info');
        if (selectedPlanInfo) {
            selectedPlanInfo.innerHTML = `
                <div class="selected-plan-content">
                    <div class="tier-badge tier-${this.currentTier}">
                        ${tierNames[this.currentTier].toUpperCase()}
                    </div>
                    <div>
                        <h4>${tierNames[this.currentTier]} подписка</h4>
                        <p>${tierDescriptions[this.currentTier]}</p>
                    </div>
                </div>
            `;
        }
        
        const modalTierInput = document.getElementById('modal-tier');
        if (modalTierInput) {
            modalTierInput.value = this.currentTier;
        }
    }
    
    setupDurationOptions() {
        const durationOptions = document.querySelectorAll('input[name="duration"]');
        durationOptions.forEach(option => {
            const months = parseInt(option.value);
            const discount = parseFloat(option.dataset.discount);
            const priceElement = document.getElementById(`price-${months}`);
            
            if (priceElement) {
                const price = this.basePrice * months * (1 - discount);
                priceElement.textContent = `${price.toFixed(2)} ₽`;
            }
        });
    }
    
    updatePrices() {
        const selectedOption = document.querySelector('input[name="duration"]:checked');
        if (!selectedOption || !this.basePrice) return;
        
        const months = parseInt(selectedOption.value);
        const discount = parseFloat(selectedOption.dataset.discount);
        
        const totalWithoutDiscount = this.basePrice * months;
        const totalWithDiscount = totalWithoutDiscount * (1 - discount);
        const discountAmount = totalWithoutDiscount - totalWithDiscount;
        
        // Обновляем отображение цен
        const subscriptionPrice = document.getElementById('subscription-price');
        const discountAmountSpan = document.getElementById('discount-amount');
        const totalPriceSpan = document.getElementById('total-price');
        
        if (subscriptionPrice) subscriptionPrice.textContent = `${totalWithoutDiscount.toFixed(2)} ₽`;
        if (discountAmountSpan) {
            discountAmountSpan.textContent = `-${discountAmount.toFixed(2)} ₽`;
            discountAmountSpan.style.color = '#4caf50';
        }
        if (totalPriceSpan) totalPriceSpan.textContent = `${totalWithDiscount.toFixed(2)} ₽`;
        
        // Обновляем информацию о балансе
        this.updateBalanceInfo(totalWithDiscount);
    }
    
    updateBalanceInfo(totalWithDiscount) {
        const balanceAfterPurchase = document.getElementById('balance-after-purchase');
        if (!balanceAfterPurchase) return;
        
        const currentBalance = this.getUserBalance();
        const newBalance = currentBalance - totalWithDiscount;
        
        if (newBalance >= 0) {
            balanceAfterPurchase.textContent = `После покупки: ${newBalance.toFixed(2)} ₽`;
            balanceAfterPurchase.style.color = '#4caf50';
        } else {
            balanceAfterPurchase.textContent = `Недостаточно средств. Нужно еще: ${Math.abs(newBalance).toFixed(2)} ₽`;
            balanceAfterPurchase.style.color = '#f44336';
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
        if (this.subscribeModal) {
            this.subscribeModal.classList.add('show');
        }
    }
    
    closeModal() {
        if (this.subscribeModal) {
            this.subscribeModal.classList.remove('show');
        }
        this.currentTier = '';
        this.basePrice = 0;
    }
    
    async handleSubmit(event) {
        event.preventDefault();
        
        const confirmBtn = document.getElementById('confirm-subscribe');
        API.toggleLoading(confirmBtn, true);
        
        try {
            const formData = new FormData(event.target);
            const totalPrice = parseFloat(document.getElementById('total-price').textContent);
            const currentBalance = this.getUserBalance();
            
            if (currentBalance < totalPrice) {
                throw new Error('Недостаточно средств на балансе');
            }
            
            const response = await fetch('/artplatform/pages/subscription/', {
                method: 'POST',
                body: new URLSearchParams({
                    action: 'subscribe',
                    tier: formData.get('tier'),
                    duration: formData.get('duration')
                })
            });
            
            if (response.ok) {
                API.showSuccess('Подписка успешно оформлена!');
                setTimeout(() => {
                    window.location.reload();
                }, 1500);
            } else {
                throw new Error('Ошибка при оформлении подписки');
            }
        } catch (error) {
            API.showError(error.message);
        } finally {
            API.toggleLoading(confirmBtn, false);
        }
    }
}

window.SubscriptionModule = SubscriptionModule;