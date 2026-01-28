<?php
$page_title = "Оформление профиля | ArtPlatform";
require_once __DIR__ . '/../../config/constants.php';
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/session.php';
require_once __DIR__ . '/../../includes/subscription.php';

// Только для авторизованных пользователей
require_login();

$user_id = get_user_id();

// Получаем информацию о пользователе
$sql = "SELECT username, subscription_tier, subscription_ends_at FROM users WHERE id = ?";
$user = db_fetch_one($sql, [$user_id], 'i');

if (!$user) {
    set_flash_message('error', 'Пользователь не найден');
    header('Location: ' . BASE_URL);
    exit;
}

// Получаем подписку пользователя
$subscription_info = get_subscription_info($user_id);
$available_features = get_available_features($user_id);

// Получаем активные предметы
$active_items_sql = "SELECT ui.*, si.* 
                     FROM user_items ui
                     JOIN shop_items si ON ui.item_id = si.id
                     WHERE ui.user_id = ? AND ui.is_active = 1";
$active_items = db_fetch_all($active_items_sql, [$user_id], 'i');

// Создаем массив активных предметов по типам
$active_items_by_type = [];
foreach ($active_items as $item) {
    $active_items_by_type[$item['type']] = $item;
}

// Получаем все предметы пользователя
$inventory_sql = "SELECT ui.*, si.* 
                  FROM user_items ui
                  JOIN shop_items si ON ui.item_id = si.id
                  WHERE ui.user_id = ?
                  ORDER BY si.type, si.title";
$inventory = db_fetch_all($inventory_sql, [$user_id], 'i');

// Группируем предметы по типам
$inventory_by_type = [];
foreach ($inventory as $item) {
    if (!isset($inventory_by_type[$item['type']])) {
        $inventory_by_type[$item['type']] = [];
    }
    $inventory_by_type[$item['type']][] = $item;
}

// Получаем доступные для покупки предметы (которых нет у пользователя)
$available_items_sql = "SELECT si.* 
                        FROM shop_items si
                        WHERE si.id NOT IN (
                            SELECT item_id FROM user_items WHERE user_id = ?
                        ) AND (si.is_premium_only = 0 OR ? IN ('premium', 'pro'))
                        ORDER BY si.type, si.price, si.title";
$available_items = db_fetch_all($available_items_sql, [$user_id, $user['subscription_tier']], 'ss');

// Обработка активации/деактивации предметов
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $action = $_POST['action'];
    $item_id = (int)($_POST['item_id'] ?? 0);
    
    if ($action === 'activate') {
        // Активируем предмет
        $activate_sql = "UPDATE user_items SET is_active = 1 WHERE user_id = ? AND item_id = ?";
        $stmt = db_query($activate_sql, [$user_id, $item_id], 'ii');
        
        if ($stmt) {
            // Деактивируем другие предметы того же типа
            $type_sql = "SELECT type FROM shop_items WHERE id = ?";
            $item_type = db_fetch_one($type_sql, [$item_id], 'i')['type'];
            
            if ($item_type) {
                $deactivate_sql = "UPDATE user_items ui
                                   JOIN shop_items si ON ui.item_id = si.id
                                   SET ui.is_active = 0
                                   WHERE ui.user_id = ? 
                                   AND si.type = ? 
                                   AND ui.item_id != ?";
                db_query($deactivate_sql, [$user_id, $item_type, $item_id], 'isi');
            }
            
            set_flash_message('success', 'Предмет активирован');
            header('Location: ' . $_SERVER['REQUEST_URI']);
            exit;
        }
    } elseif ($action === 'deactivate') {
        // Деактивируем предмет
        $deactivate_sql = "UPDATE user_items SET is_active = 0 WHERE user_id = ? AND item_id = ?";
        $stmt = db_query($deactivate_sql, [$user_id, $item_id], 'ii');
        
        if ($stmt) {
            set_flash_message('success', 'Предмет деактивирован');
            header('Location: ' . $_SERVER['REQUEST_URI']);
            exit;
        }
    }
}

require_once ROOT_PATH . '/includes/header.php';
?>

<div class="container customization-container">
    <!-- Заголовок -->
    <div class="customization-header">
        <h1>🎨 Оформление профиля</h1>
        <p class="customization-subtitle">
            Настройте внешний вид вашего профиля с помощью уникального оформления
        </p>
        
        <!-- Информация о подписке -->
        <div class="subscription-status">
            <div class="status-card">
                <div class="status-icon">⭐</div>
                <div class="status-info">
                    <h3>Текущая подписка: <?php echo ucfirst($user['subscription_tier']); ?></h3>
                    <p>
                        Доступные функции:
                        <?php 
                        $features_text = [];
                        foreach ($available_features as $feature) {
                            $features_text[] = ITEM_TYPES[$feature] ?? $feature;
                        }
                        echo implode(', ', $features_text) ?: 'Базовые функции';
                        ?>
                    </p>
                    <?php if ($user['subscription_tier'] == 'free'): ?>
                    <a href="<?php echo BASE_URL; ?>/pages/subscription/" class="btn btn-premium btn-sm">
                        Получить подписку
                    </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Активное оформление -->
    <div class="active-customization-section">
        <h2>Активное оформление</h2>
        <p class="section-description">
            Выбранные предметы отображаются в вашем профиле
        </p>
        
        <?php if (empty($active_items)): ?>
        <div class="empty-active">
            <div class="empty-icon">🎁</div>
            <h3>Нет активного оформления</h3>
            <p>Активируйте предметы из вашей коллекции или купите новые в магазине</p>
            <a href="#inventory" class="btn btn-primary">Мои предметы</a>
            <a href="#shop" class="btn btn-outline">Магазин</a>
        </div>
        <?php else: ?>
        <div class="active-items-grid">
            <?php foreach ($active_items as $item): ?>
            <div class="active-item-card">
                <div class="item-preview">
                    <?php if ($item['preview_image']): ?>
                    <img src="<?php echo UPLOADS_URL . '/' . $item['preview_image']; ?>" 
                         alt="<?php echo htmlspecialchars($item['title']); ?>">
                    <?php else: ?>
                    <div class="item-placeholder">
                        <?php 
                        $icons = [
                            'avatar_frame' => '🖼️',
                            'profile_theme' => '🎨',
                            'chat_theme' => '💬',
                            'particles' => '✨',
                            'animated_banner' => '🎬',
                            'animated_avatar' => '👤'
                        ];
                        echo $icons[$item['type']] ?? '🎁';
                        ?>
                    </div>
                    <?php endif; ?>
                </div>
                <div class="item-info">
                    <h4><?php echo htmlspecialchars($item['title']); ?></h4>
                    <span class="item-type"><?php echo ITEM_TYPES[$item['type']]; ?></span>
                    
                    <form method="POST" class="item-form">
                        <input type="hidden" name="action" value="deactivate">
                        <input type="hidden" name="item_id" value="<?php echo $item['id']; ?>">
                        <button type="submit" class="btn btn-outline btn-sm">
                            Отключить
                        </button>
                    </form>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </div>

    <!-- Моя коллекция -->
    <div class="inventory-section" id="inventory">
        <div class="section-header">
            <h2>🎁 Моя коллекция</h2>
            <p class="section-description">
                Все предметы, которые у вас есть
            </p>
        </div>
        
        <?php if (empty($inventory)): ?>
        <div class="empty-inventory">
            <div class="empty-icon">📦</div>
            <h3>Коллекция пуста</h3>
            <p>У вас пока нет предметов оформления</p>
            <a href="<?php echo BASE_URL; ?>/pages/shop/" class="btn btn-primary">
                🛒 Перейти в магазин
            </a>
        </div>
        <?php else: ?>
        <div class="inventory-tabs">
            <?php foreach ($inventory_by_type as $type => $items): ?>
            <div class="inventory-tab">
                <h3><?php echo ITEM_TYPES[$type]; ?></h3>
                <div class="items-grid">
                    <?php foreach ($items as $item): ?>
                    <div class="inventory-item-card <?php echo isset($active_items_by_type[$type]['item_id']) && $active_items_by_type[$type]['item_id'] == $item['item_id'] ? 'active' : ''; ?>">
                        <div class="item-preview">
                            <?php if ($item['preview_image']): ?>
                            <img src="<?php echo UPLOADS_URL . '/' . $item['preview_image']; ?>" 
                                 alt="<?php echo htmlspecialchars($item['title']); ?>">
                            <?php else: ?>
                            <div class="item-placeholder">
                                <?php 
                                $icons = [
                                    'avatar_frame' => '🖼️',
                                    'profile_theme' => '🎨',
                                    'chat_theme' => '💬',
                                    'particles' => '✨',
                                    'animated_banner' => '🎬',
                                    'animated_avatar' => '👤'
                                ];
                                echo $icons[$type] ?? '🎁';
                                ?>
                            </div>
                            <?php endif; ?>
                            
                            <?php if (isset($active_items_by_type[$type]['item_id']) && $active_items_by_type[$type]['item_id'] == $item['item_id']): ?>
                            <div class="active-badge">✓ Активно</div>
                            <?php endif; ?>
                        </div>
                        
                        <div class="item-info">
                            <h4><?php echo htmlspecialchars($item['title']); ?></h4>
                            
                            <div class="item-actions">
                                <?php if (!isset($active_items_by_type[$type]) || $active_items_by_type[$type]['item_id'] != $item['item_id']): ?>
                                <form method="POST" class="item-form">
                                    <input type="hidden" name="action" value="activate">
                                    <input type="hidden" name="item_id" value="<?php echo $item['item_id']; ?>">
                                    <button type="submit" class="btn btn-primary btn-sm">
                                        Активировать
                                    </button>
                                </form>
                                <?php else: ?>
                                <span class="status-active">Активно</span>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </div>

    <!-- Доступные для покупки предметы -->
    <?php if (!empty($available_items)): ?>
    <div class="shop-section" id="shop">
        <div class="section-header">
            <h2>🛒 Магазин оформления</h2>
            <p class="section-description">
                Новые предметы для вашего профиля
            </p>
        </div>
        
        <div class="shop-grid">
            <?php foreach ($available_items as $item): ?>
            <div class="shop-item-card">
                <div class="item-preview">
                    <?php if ($item['preview_image']): ?>
                    <img src="<?php echo UPLOADS_URL . '/' . $item['preview_image']; ?>" 
                         alt="<?php echo htmlspecialchars($item['title']); ?>">
                    <?php else: ?>
                    <div class="item-placeholder">
                        <?php 
                        $icons = [
                            'avatar_frame' => '🖼️',
                            'profile_theme' => '🎨',
                            'chat_theme' => '💬',
                            'particles' => '✨',
                            'animated_banner' => '🎬',
                            'animated_avatar' => '👤'
                        ];
                        echo $icons[$item['type']] ?? '🎁';
                        ?>
                    </div>
                    <?php endif; ?>
                    
                    <?php if ($item['is_premium_only']): ?>
                    <div class="premium-badge">PREMIUM</div>
                    <?php endif; ?>
                </div>
                
                <div class="item-info">
                    <h4><?php echo htmlspecialchars($item['title']); ?></h4>
                    <span class="item-type"><?php echo ITEM_TYPES[$item['type']]; ?></span>
                    
                    <div class="item-price">
                        💰 <?php echo number_format($item['price'], 2); ?> ₽
                    </div>
                    
                    <button class="btn btn-outline btn-sm btn-block buy-btn"
                            data-item-id="<?php echo $item['id']; ?>"
                            data-item-title="<?php echo htmlspecialchars($item['title']); ?>"
                            data-item-price="<?php echo $item['price']; ?>">
                        Купить
                    </button>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endif; ?>

    <!-- Информация о функциях -->
    <div class="features-info">
        <h2>🎯 Возможности оформления</h2>
        
        <div class="features-grid">
            <div class="feature-card">
                <div class="feature-icon">🖼️</div>
                <h3>Рамка аватара</h3>
                <p>Уникальная рамка вокруг вашего аватара. Доступна с Premium подпиской.</p>
            </div>
            
            <div class="feature-card">
                <div class="feature-icon">🎨</div>
                <h3>Тема профиля</h3>
                <p>Изменение цветовой схемы и фона вашего профиля. Доступна с Premium подпиской.</p>
            </div>
            
            <div class="feature-card">
                <div class="feature-icon">💬</div>
                <h3>Тема переписки</h3>
                <p>Стилизация личных сообщений. Только для Pro подписки.</p>
            </div>
            
            <div class="feature-card">
                <div class="feature-icon">✨</div>
                <h3>Эффект частиц</h3>
                <p>Анимированные частицы на странице профиля. Только для Pro подписки.</p>
            </div>
            
            <div class="feature-card">
                <div class="feature-icon">🎬</div>
                <h3>Анимированный баннер</h3>
                <p>GIF или WEBP баннер для профиля. Только для Pro подписки.</p>
            </div>
            
            <div class="feature-card">
                <div class="feature-icon">👤</div>
                <h3>Анимированный аватар</h3>
                <p>GIF или WEBP аватар. Доступен с Premium подписки.</p>
            </div>
        </div>
    </div>
</div>

<!-- Модальное окно покупки -->
<div class="modal" id="buy-modal">
    <div class="modal-content">
        <div class="modal-header">
            <h3>Покупка предмета</h3>
            <button class="modal-close">&times;</button>
        </div>
        <div class="modal-body">
            <p id="buy-text">Вы уверены, что хотите купить предмет "<span id="item-title"></span>" за <span id="item-price"></span> ₽?</p>
            
            <div class="balance-info">
                <?php
                $balance_sql = "SELECT balance FROM users WHERE id = ?";
                $balance = db_fetch_one($balance_sql, [$user_id], 'i')['balance'];
                ?>
                <p>Ваш текущий баланс: <strong><?php echo number_format($balance, 2); ?> ₽</strong></p>
                <p id="balance-after"></p>
            </div>
        </div>
        <div class="modal-footer">
            <button class="btn btn-outline" id="cancel-buy">Отмена</button>
            <button class="btn btn-primary" id="confirm-buy">Купить</button>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Модальное окно покупки
    const buyModal = document.getElementById('buy-modal');
    const buyBtns = document.querySelectorAll('.buy-btn');
    const cancelBuyBtn = document.getElementById('cancel-buy');
    const confirmBuyBtn = document.getElementById('confirm-buy');
    const modalCloseBtn = document.querySelector('.modal-close');
    const itemTitleSpan = document.getElementById('item-title');
    const itemPriceSpan = document.getElementById('item-price');
    const balanceAfterSpan = document.getElementById('balance-after');
    
    let currentItemId = null;
    let currentItemPrice = 0;
    
    // Открытие модального окна покупки
    buyBtns.forEach(btn => {
        btn.addEventListener('click', function() {
            currentItemId = this.dataset.itemId;
            currentItemPrice = parseFloat(this.dataset.itemPrice);
            const itemTitle = this.dataset.itemTitle;
            
            itemTitleSpan.textContent = itemTitle;
            itemPriceSpan.textContent = currentItemPrice.toFixed(2);
            
            // Получаем текущий баланс
            const balance = parseFloat('<?php echo $balance; ?>');
            const newBalance = balance - currentItemPrice;
            
            balanceAfterSpan.textContent = `После покупки: ${newBalance.toFixed(2)} ₽`;
            balanceAfterSpan.style.color = newBalance < 0 ? '#f44336' : '#4caf50';
            
            buyModal.classList.add('show');
        });
    });
    
    // Закрытие модального окна
    function closeModal() {
        buyModal.classList.remove('show');
        currentItemId = null;
        currentItemPrice = 0;
    }
    
    if (cancelBuyBtn) {
        cancelBuyBtn.addEventListener('click', closeModal);
    }
    
    if (modalCloseBtn) {
        modalCloseBtn.addEventListener('click', closeModal);
    }
    
    // Клик вне модального окна
    buyModal.addEventListener('click', function(event) {
        if (event.target === this) {
            closeModal();
        }
    });
    
    // Подтверждение покупки
    if (confirmBuyBtn) {
        confirmBuyBtn.addEventListener('click', async function() {
            API.toggleLoading(this, true);
            
            try {
                const response = await API.request('/artplatform/api/shop.php?action=buy', 'POST', {
                    item_id: currentItemId
                });
                
                if (response.success) {
                    API.showSuccess('Предмет успешно куплен!');
                    closeModal();
                    
                    // Перезагружаем страницу через 1 секунду
                    setTimeout(() => {
                        location.reload();
                    }, 1000);
                }
            } catch (error) {
                API.showError(error.message || 'Ошибка при покупке предмета');
            } finally {
                API.toggleLoading(this, false);
            }
        });
    }
    
    // Предпросмотр предметов при наведении
    const inventoryItems = document.querySelectorAll('.inventory-item-card, .shop-item-card');
    
    inventoryItems.forEach(item => {
        const preview = item.querySelector('.item-preview img');
        if (preview) {
            item.addEventListener('mouseenter', function() {
                // Можно добавить анимацию при наведении
                preview.style.transform = 'scale(1.1)';
            });
            
            item.addEventListener('mouseleave', function() {
                preview.style.transform = 'scale(1)';
            });
        }
    });
});
</script>

<?php require_once ROOT_PATH . '/includes/footer.php'; ?>