<?php
$page_title = "Подписки | ArtPlatform";
require_once __DIR__ . '/../../config/constants.php';
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/session.php';
require_once __DIR__ . '/../../includes/subscription.php';

// Получаем информацию о пользователе
$user_id = get_user_id();
$user = null;
$subscription_info = null;
$balance = 0;

if (is_logged_in()) {
    $sql = "SELECT username, subscription_tier, subscription_ends_at, balance FROM users WHERE id = ?";
    $user = db_fetch_one($sql, [$user_id], 'i');
    if ($user) {
        $subscription_info = get_subscription_info($user_id);
        $balance = $user['balance'];
    }
}

// Обработка покупки подписки
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'subscribe') {
    if (!is_logged_in()) {
        set_flash_message('error', 'Для покупки подписки необходимо войти в систему');
        header('Location: ' . BASE_URL . '/pages/auth/login.php');
        exit;
    }
    
    $tier = $_POST['tier'] ?? '';
    $duration = (int)($_POST['duration'] ?? 1);
    
    if (!in_array($tier, ['premium', 'pro']) || !in_array($duration, [1, 3, 6, 12])) {
        set_flash_message('error', 'Неверные параметры подписки');
        header('Location: ' . $_SERVER['REQUEST_URI']);
        exit;
    }
    
    // Проверяем баланс
    $price = SUBSCRIPTION_TIERS[$tier]['price'] * $duration;
    
    if ($balance < $price) {
        set_flash_message('error', 'Недостаточно средств на балансе');
        header('Location: ' . $_SERVER['REQUEST_URI']);
        exit;
    }
    
    // Обновляем подписку
    if (update_subscription_tier($user_id, $tier, $duration)) {
        set_flash_message('success', 'Подписка успешно оформлена!');
        header('Location: ' . BASE_URL . '/pages/subscription/');
        exit;
    } else {
        set_flash_message('error', 'Ошибка при оформлении подписки');
        header('Location: ' . $_SERVER['REQUEST_URI']);
        exit;
    }
}

// Получаем историю подписок
$subscription_history = is_logged_in() ? get_subscription_history($user_id) : [];

require_once ROOT_PATH . '/includes/header.php';
?>

<div class="container subscription-container">
    <!-- Заголовок -->
    <div class="subscription-header">
        <h1>⭐ Подписки ArtPlatform</h1>
        <p class="subtitle">
            Получите доступ к эксклюзивным возможностям оформления профиля
        </p>
    </div>

    <!-- Текущая подписка -->
    <?php if (is_logged_in() && $subscription_info): ?>
    <div class="current-subscription">
        <h2>Текущая подписка</h2>
        
        <div class="current-card">
            <div class="current-info">
                <div class="tier-badge tier-<?php echo $subscription_info['subscription_tier']; ?>">
                    <?php echo strtoupper($subscription_info['subscription_tier']); ?>
                </div>
                
                <div class="status-info">
                    <h3>
                        <?php echo ucfirst($subscription_info['subscription_tier']); ?> подписка
                        <span class="status-badge status-<?php echo $subscription_info['status']; ?>">
                            <?php echo $subscription_info['status_text']; ?>
                        </span>
                    </h3>
                    
                    <?php if ($subscription_info['subscription_ends_at']): ?>
                    <p class="expiration">
                        <?php if ($subscription_info['days_left'] > 0): ?>
                        Осталось <strong><?php echo $subscription_info['days_left']; ?></strong> 
                        <?php echo pluralize_days($subscription_info['days_left']); ?>
                        <?php elseif ($subscription_info['days_left'] < 0): ?>
                        Истекла <?php echo date('d.m.Y', strtotime($subscription_info['subscription_ends_at'])); ?>
                        <?php else: ?>
                        Истекает сегодня
                        <?php endif; ?>
                    </p>
                    <?php endif; ?>
                </div>
            </div>
            
            <div class="current-balance">
                <div class="balance-label">Ваш баланс</div>
                <div class="balance-amount"><?php echo number_format($balance, 2); ?> ₽</div>
                <a href="#" class="btn btn-outline btn-sm" id="add-balance-btn">
                    Пополнить
                </a>
            </div>
        </div>
        
        <!-- Доступные функции -->
        <div class="current-features">
            <h4>Доступные функции:</h4>
            <div class="features-list">
                <?php foreach ($subscription_info['features'] as $feature): ?>
                <div class="feature-item">
                    <span class="feature-icon">✓</span>
                    <span class="feature-text"><?php echo ITEM_TYPES[$feature] ?? $feature; ?></span>
                </div>
                <?php endforeach; ?>
                
                <?php if (empty($subscription_info['features'])): ?>
                <p class="no-features">Базовые функции (статичные аватар и баннер)</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <!-- Тарифы -->
    <div class="plans-section">
        <h2>Выберите подписку</h2>
        <p class="section-description">
            Все подписки включают предыдущие функции
        </p>
        
        <div class="plans-grid">
            <!-- Free план -->
            <div class="plan-card">
                <div class="plan-header">
                    <h3>Free</h3>
                    <div class="plan-price">0 ₽<span class="period">/месяц</span></div>
                </div>
                
                <div class="plan-features">
                    <div class="feature-item">
                        <span class="feature-icon">✓</span>
                        <span class="feature-text">Статичный аватар</span>
                    </div>
                    <div class="feature-item">
                        <span class="feature-icon">✓</span>
                        <span class="feature-text">Статичный баннер</span>
                    </div>
                    <div class="feature-item">
                        <span class="feature-icon">✓</span>
                        <span class="feature-text">Базовая тема</span>
                    </div>
                    <div class="feature-item disabled">
                        <span class="feature-icon">✗</span>
                        <span class="feature-text">Анимированный аватар</span>
                    </div>
                    <div class="feature-item disabled">
                        <span class="feature-icon">✗</span>
                        <span class="feature-text">Рамка аватара</span>
                    </div>
                    <div class="feature-item disabled">
                        <span class="feature-icon">✗</span>
                        <span class="feature-text">Темы профиля</span>
                    </div>
                </div>
                
                <div class="plan-footer">
                    <?php if (is_logged_in() && $user['subscription_tier'] == 'free'): ?>
                    <button class="btn btn-outline btn-block" disabled>
                        Текущий тариф
                    </button>
                    <?php else: ?>
                    <button class="btn btn-outline btn-block" disabled>
                        Бесплатно
                    </button>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- Premium план -->
            <div class="plan-card <?php echo is_logged_in() && $user['subscription_tier'] == 'premium' ? 'current' : ''; ?>">
                <?php if (is_logged_in() && $user['subscription_tier'] == 'premium'): ?>
                <div class="current-badge">Текущий</div>
                <?php endif; ?>
                
                <div class="plan-header">
                    <h3>Premium</h3>
                    <div class="plan-price"><?php echo SUBSCRIPTION_TIERS['premium']['price']; ?> ₽<span class="period">/месяц</span></div>
                </div>
                
                <div class="plan-features">
                    <div class="feature-item">
                        <span class="feature-icon">✓</span>
                        <span class="feature-text">Всё из Free</span>
                    </div>
                    <div class="feature-item">
                        <span class="feature-icon">✓</span>
                        <span class="feature-text">Анимированный аватар</span>
                    </div>
                    <div class="feature-item">
                        <span class="feature-icon">✓</span>
                        <span class="feature-text">Рамка аватара</span>
                    </div>
                    <div class="feature-item">
                        <span class="feature-icon">✓</span>
                        <span class="feature-text">Темы профиля</span>
                    </div>
                    <div class="feature-item disabled">
                        <span class="feature-icon">✗</span>
                        <span class="feature-text">Темы переписки</span>
                    </div>
                    <div class="feature-item disabled">
                        <span class="feature-icon">✗</span>
                        <span class="feature-text">Эффект частиц</span>
                    </div>
                </div>
                
                <div class="plan-footer">
                    <?php if (!is_logged_in()): ?>
                    <a href="<?php echo BASE_URL; ?>/pages/auth/login.php" class="btn btn-primary btn-block">
                        Войти для покупки
                    </a>
                    <?php elseif ($user['subscription_tier'] == 'premium'): ?>
                    <button class="btn btn-outline btn-block" disabled>
                        Текущий тариф
                    </button>
                    <?php else: ?>
                    <button class="btn btn-primary btn-block open-subscribe-modal"
                            data-tier="premium"
                            data-price="<?php echo SUBSCRIPTION_TIERS['premium']['price']; ?>">
                        Выбрать Premium
                    </button>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- Pro план -->
            <div class="plan-card popular <?php echo is_logged_in() && $user['subscription_tier'] == 'pro' ? 'current' : ''; ?>">
                <?php if (is_logged_in() && $user['subscription_tier'] == 'pro'): ?>
                <div class="current-badge">Текущий</div>
                <?php else: ?>
                <div class="popular-badge">Популярный</div>
                <?php endif; ?>
                
                <div class="plan-header">
                    <h3>Pro</h3>
                    <div class="plan-price"><?php echo SUBSCRIPTION_TIERS['pro']['price']; ?> ₽<span class="period">/месяц</span></div>
                </div>
                
                <div class="plan-features">
                    <div class="feature-item">
                        <span class="feature-icon">✓</span>
                        <span class="feature-text">Всё из Premium</span>
                    </div>
                    <div class="feature-item">
                        <span class="feature-icon">✓</span>
                        <span class="feature-text">Темы переписки</span>
                    </div>
                    <div class="feature-item">
                        <span class="feature-icon">✓</span>
                        <span class="feature-text">Эффект частиц</span>
                    </div>
                    <div class="feature-item">
                        <span class="feature-icon">✓</span>
                        <span class="feature-text">Анимированный баннер</span>
                    </div>
                    <div class="feature-item">
                        <span class="feature-icon">✓</span>
                        <span class="feature-text">Приоритетная поддержка</span>
                    </div>
                    <div class="feature-item">
                        <span class="feature-icon">✓</span>
                        <span class="feature-text">Значок PRO в профиле</span>
                    </div>
                </div>
                
                <div class="plan-footer">
                    <?php if (!is_logged_in()): ?>
                    <a href="<?php echo BASE_URL; ?>/pages/auth/login.php" class="btn btn-premium btn-block">
                        Войти для покупки
                    </a>
                    <?php elseif ($user['subscription_tier'] == 'pro'): ?>
                    <button class="btn btn-outline btn-block" disabled>
                        Текущий тариф
                    </button>
                    <?php else: ?>
                    <button class="btn btn-premium btn-block open-subscribe-modal"
                            data-tier="pro"
                            data-price="<?php echo SUBSCRIPTION_TIERS['pro']['price']; ?>">
                        Выбрать Pro
                    </button>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- История подписок -->
    <?php if (!empty($subscription_history)): ?>
    <div class="history-section">
        <h2>История подписок</h2>
        
        <div class="history-table-container">
            <table class="history-table">
                <thead>
                    <tr>
                        <th>Тип подписки</th>
                        <th>Начало</th>
                        <th>Окончание</th>
                        <th>Длительность</th>
                        <th>Статус</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($subscription_history as $sub): ?>
                    <?php
                    $start_date = new DateTime($sub['starts_at']);
                    $end_date = new DateTime($sub['ends_at']);
                    $now = new DateTime();
                    $is_active = $now >= $start_date && $now <= $end_date;
                    $is_expired = $now > $end_date;
                    ?>
                    <tr>
                        <td>
                            <span class="tier-badge-small tier-<?php echo $sub['tier']; ?>">
                                <?php echo strtoupper($sub['tier']); ?>
                            </span>
                        </td>
                        <td><?php echo date('d.m.Y', strtotime($sub['starts_at'])); ?></td>
                        <td><?php echo date('d.m.Y', strtotime($sub['ends_at'])); ?></td>
                        <td>
                            <?php
                            $interval = $start_date->diff($end_date);
                            echo $interval->m . ' мес. ' . $interval->d . ' дн.';
                            ?>
                        </td>
                        <td>
                            <?php if ($is_active): ?>
                            <span class="status-badge status-active">Активна</span>
                            <?php elseif ($is_expired): ?>
                            <span class="status-badge status-expired">Истекла</span>
                            <?php else: ?>
                            <span class="status-badge status-upcoming">Ожидает</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
    <?php endif; ?>

    <!-- FAQ -->
    <div class="faq-section">
        <h2>Частые вопросы</h2>
        
        <div class="faq-grid">
            <div class="faq-item">
                <h4>Что происходит при истечении подписки?</h4>
                <p>После окончания подписки вы сохраняете купленные предметы, но не можете активировать новые предметы, требующие подписки. Ваш профиль переходит на Free тариф.</p>
            </div>
            
            <div class="faq-item">
                <h4>Можно ли отменить подписку?</h4>
                <p>Подписка действует до конца оплаченного периода. Автопродление не предусмотрено - вам нужно самостоятельно продлить подписку по истечении срока.</p>
            </div>
            
            <div class="faq-item">
                <h4>Что происходит с предметами при смене подписки?</h4>
                <p>Все купленные предметы сохраняются в вашей коллекции. При переходе на более высокий тариф вы получаете доступ к новым функциям. При понижении тарифа - теряете доступ к функциям, требующим более высокой подписки.</p>
            </div>
            
            <div class="faq-item">
                <h4>Как пополнить баланс?</h4>
                <p>В ближайшее время будет реализована система пополнения баланса через банковские карты и электронные кошельки.</p>
            </div>
        </div>
    </div>
</div>

<!-- Модальное окно покупки подписки -->
<div class="modal" id="subscribe-modal">
    <div class="modal-content">
        <div class="modal-header">
            <h3>Оформление подписки</h3>
            <button class="modal-close">&times;</button>
        </div>
        <div class="modal-body">
            <form id="subscribe-form" method="POST">
                <input type="hidden" name="action" value="subscribe">
                <input type="hidden" name="tier" id="modal-tier">
                
                <div class="form-group">
                    <label>Выбранный тариф</label>
                    <div class="selected-plan" id="selected-plan-info">
                        <!-- Информация о тарифе -->
                    </div>
                </div>
                
                <div class="form-group">
                    <label>Срок подписки</label>
                    <div class="duration-options">
                        <?php
                        $durations = [
                            1 => '1 месяц',
                            3 => '3 месяца (-5%)',
                            6 => '6 месяцев (-10%)',
                            12 => '12 месяцев (-15%)'
                        ];
                        
                        $discounts = [
                            1 => 0,
                            3 => 0.05,
                            6 => 0.10,
                            12 => 0.15
                        ];
                        
                        foreach ($durations as $months => $label):
                        ?>
                        <label class="duration-option">
                            <input type="radio" 
                                   name="duration" 
                                   value="<?php echo $months; ?>" 
                                   data-discount="<?php echo $discounts[$months]; ?>"
                                   <?php echo $months == 1 ? 'checked' : ''; ?>>
                            <div class="option-content">
                                <div class="option-title"><?php echo $label; ?></div>
                                <div class="option-price" id="price-<?php echo $months; ?>"></div>
                            </div>
                        </label>
                        <?php endforeach; ?>
                    </div>
                </div>
                
                <div class="summary">
                    <div class="summary-row">
                        <span>Стоимость подписки:</span>
                        <span id="subscription-price">0 ₽</span>
                    </div>
                    <div class="summary-row">
                        <span>Скидка:</span>
                        <span id="discount-amount">0 ₽</span>
                    </div>
                    <div class="summary-row total">
                        <span>Итого к оплате:</span>
                        <span id="total-price">0 ₽</span>
                    </div>
                    
                    <?php if (is_logged_in()): ?>
                    <div class="balance-check">
                        <p>Ваш баланс: <strong><?php echo number_format($balance, 2); ?> ₽</strong></p>
                        <p id="balance-after-purchase"></p>
                    </div>
                    <?php endif; ?>
                </div>
            </form>
        </div>
        <div class="modal-footer">
            <button class="btn btn-outline" id="cancel-subscribe">Отмена</button>
            <button type="submit" form="subscribe-form" class="btn btn-primary" id="confirm-subscribe">
                Оформить подписку
            </button>
        </div>
    </div>
</div>

<!-- Модальное окно пополнения баланса -->
<div class="modal" id="balance-modal">
    <div class="modal-content">
        <div class="modal-header">
            <h3>Пополнение баланса</h3>
            <button class="modal-close">&times;</button>
        </div>
        <div class="modal-body">
            <p>Система пополнения баланса находится в разработке.</p>
            <p>В ближайшее время будет реализована возможность пополнения через банковские карты и электронные кошельки.</p>
        </div>
        <div class="modal-footer">
            <button class="btn btn-outline" id="close-balance-modal">Закрыть</button>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Функция для склонения дней
    function pluralizeDays(count) {
        if (count % 10 === 1 && count % 100 !== 11) {
            return 'день';
        } else if ([2, 3, 4].includes(count % 10) && ![12, 13, 14].includes(count % 100)) {
            return 'дня';
        } else {
            return 'дней';
        }
    }
    
    // Открытие модального окна покупки подписки
    const subscribeModal = document.getElementById('subscribe-modal');
    const openSubscribeBtns = document.querySelectorAll('.open-subscribe-modal');
    const cancelSubscribeBtn = document.getElementById('cancel-subscribe');
    const modalCloseBtns = document.querySelectorAll('.modal-close');
    const subscribeForm = document.getElementById('subscribe-form');
    const modalTierInput = document.getElementById('modal-tier');
    const selectedPlanInfo = document.getElementById('selected-plan-info');
    const durationOptions = document.querySelectorAll('input[name="duration"]');
    const subscriptionPriceSpan = document.getElementById('subscription-price');
    const discountAmountSpan = document.getElementById('discount-amount');
    const totalPriceSpan = document.getElementById('total-price');
    const balanceAfterPurchase = document.getElementById('balance-after-purchase');
    
    let currentTier = '';
    let basePrice = 0;
    
    // Открытие модального окна
    openSubscribeBtns.forEach(btn => {
        btn.addEventListener('click', function() {
            currentTier = this.dataset.tier;
            basePrice = parseFloat(this.dataset.price);
            
            modalTierInput.value = currentTier;
            
            // Заполняем информацию о тарифе
            const tierNames = {
                'premium': 'Premium',
                'pro': 'Pro'
            };
            
            const tierDescriptions = {
                'premium': 'Идеально для активных художников',
                'pro': 'Лучший выбор для профессионалов'
            };
            
            selectedPlanInfo.innerHTML = `
                <div style="display: flex; align-items: center; gap: 15px;">
                    <div class="tier-badge tier-${currentTier}" style="margin: 0;">
                        ${tierNames[currentTier].toUpperCase()}
                    </div>
                    <div>
                        <h4 style="margin: 0 0 5px 0; color: #333;">${tierNames[currentTier]} подписка</h4>
                        <p style="margin: 0; color: #666;">${tierDescriptions[currentTier]}</p>
                    </div>
                </div>
            `;
            
            // Обновляем цены для всех вариантов длительности
            updatePrices();
            
            // Показываем модальное окно
            subscribeModal.classList.add('show');
        });
    });
    
    // Обновление цен при изменении длительности
    function updatePrices() {
        const selectedDuration = document.querySelector('input[name="duration"]:checked');
        const months = parseInt(selectedDuration.value);
        const discount = parseFloat(selectedDuration.dataset.discount);
        
        // Обновляем цены для всех вариантов
        durationOptions.forEach(option => {
            const months = parseInt(option.value);
            const discount = parseFloat(option.dataset.discount);
            const price = basePrice * months * (1 - discount);
            const priceElement = document.getElementById(`price-${months}`);
            
            if (priceElement) {
                priceElement.textContent = `${price.toFixed(2)} ₽`;
            }
        });
        
        // Рассчитываем итоговую цену
        const totalWithoutDiscount = basePrice * months;
        const totalWithDiscount = totalWithoutDiscount * (1 - discount);
        const discountAmount = totalWithoutDiscount - totalWithDiscount;
        
        subscriptionPriceSpan.textContent = `${totalWithoutDiscount.toFixed(2)} ₽`;
        discountAmountSpan.textContent = `-${discountAmount.toFixed(2)} ₽`;
        discountAmountSpan.style.color = '#4caf50';
        totalPriceSpan.textContent = `${totalWithDiscount.toFixed(2)} ₽`;
        
        // Обновляем информацию о балансе
        if (balanceAfterPurchase) {
            const currentBalance = parseFloat('<?php echo $balance; ?>');
            const newBalance = currentBalance - totalWithDiscount;
            
            if (newBalance >= 0) {
                balanceAfterPurchase.textContent = `После покупки: ${newBalance.toFixed(2)} ₽`;
                balanceAfterPurchase.style.color = '#4caf50';
            } else {
                balanceAfterPurchase.textContent = `Недостаточно средств. Нужно еще: ${Math.abs(newBalance).toFixed(2)} ₽`;
                balanceAfterPurchase.style.color = '#f44336';
            }
        }
    }
    
    // Слушаем изменения длительности
    durationOptions.forEach(option => {
        option.addEventListener('change', updatePrices);
    });
    
    // Закрытие модального окна
    function closeSubscribeModal() {
        subscribeModal.classList.remove('show');
    }
    
    if (cancelSubscribeBtn) {
        cancelSubscribeBtn.addEventListener('click', closeSubscribeModal);
    }
    
    modalCloseBtns.forEach(btn => {
        btn.addEventListener('click', function() {
            this.closest('.modal').classList.remove('show');
        });
    });
    
    // Клик вне модального окна
    subscribeModal.addEventListener('click', function(event) {
        if (event.target === this) {
            closeSubscribeModal();
        }
    });
    
    // Обработка формы подписки
    if (subscribeForm) {
        subscribeForm.addEventListener('submit', async function(e) {
            e.preventDefault();
            
            const confirmBtn = document.getElementById('confirm-subscribe');
            API.toggleLoading(confirmBtn, true);
            
            try {
                const formData = new FormData(this);
                
                // Проверяем баланс перед отправкой
                const totalPrice = parseFloat(totalPriceSpan.textContent);
                const currentBalance = parseFloat('<?php echo $balance; ?>');
                
                if (currentBalance < totalPrice) {
                    throw new Error('Недостаточно средств на балансе');
                }
                
                const response = await API.request('/artplatform/pages/subscription/', 'POST', {
                    action: 'subscribe',
                    tier: formData.get('tier'),
                    duration: formData.get('duration')
                });
                
                if (response.success || response.redirect) {
                    API.showSuccess('Подписка успешно оформлена!');
                    setTimeout(() => {
                        window.location.reload();
                    }, 1500);
                }
            } catch (error) {
                API.showError(error.message || 'Ошибка при оформлении подписки');
            } finally {
                API.toggleLoading(confirmBtn, false);
            }
        });
    }
    
    // Модальное окно пополнения баланса
    const balanceModal = document.getElementById('balance-modal');
    const addBalanceBtn = document.getElementById('add-balance-btn');
    const closeBalanceBtn = document.getElementById('close-balance-modal');
    
    if (addBalanceBtn) {
        addBalanceBtn.addEventListener('click', function(e) {
            e.preventDefault();
            balanceModal.classList.add('show');
        });
    }
    
    if (closeBalanceBtn) {
        closeBalanceBtn.addEventListener('click', function() {
            balanceModal.classList.remove('show');
        });
    }
    
    // Клик вне модального окна баланса
    balanceModal.addEventListener('click', function(event) {
        if (event.target === this) {
            balanceModal.classList.remove('show');
        }
    });
});
</script>

<?php
// Вспомогательная функция для склонения дней
function pluralize_days($count) {
    if ($count % 10 === 1 && $count % 100 !== 11) {
        return 'день';
    } elseif (in_array($count % 10, [2, 3, 4]) && !in_array($count % 100, [12, 13, 14])) {
        return 'дня';
    } else {
        return 'дней';
    }
}
?>

<?php require_once ROOT_PATH . '/includes/footer.php'; ?>