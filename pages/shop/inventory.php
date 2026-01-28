<?php
$page_title = "Моя коллекция | ArtPlatform";
require_once __DIR__ . '/../../config/constants.php';
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/session.php';
require_once __DIR__ . '/../../includes/subscription.php';

// Только для авторизованных пользователей
require_login();

$user_id = get_user_id();

// Получаем информацию о пользователе
$sql = "SELECT username, balance, subscription_tier FROM users WHERE id = ?";
$user = db_fetch_one($sql, [$user_id], 'i');

// Получаем все предметы пользователя
$inventory_sql = "SELECT ui.*, si.*, ui.is_active as is_active_item
                  FROM user_items ui
                  JOIN shop_items si ON ui.item_id = si.id
                  WHERE ui.user_id = ?
                  ORDER BY si.type, si.title";
$inventory = db_fetch_all($inventory_sql, [$user_id], 'i');

// Группируем предметы по типам
$inventory_by_type = [];
$active_items_by_type = [];

foreach ($inventory as $item) {
    if (!isset($inventory_by_type[$item['type']])) {
        $inventory_by_type[$item['type']] = [];
    }
    $inventory_by_type[$item['type']][] = $item;
    
    if ($item['is_active_item']) {
        $active_items_by_type[$item['type']] = $item;
    }
}

// Получаем статистику коллекции
$stats = [
    'total' => count($inventory),
    'active' => count($active_items_by_type),
    'by_type' => []
];

foreach ($inventory_by_type as $type => $items) {
    $stats['by_type'][$type] = count($items);
}

require_once ROOT_PATH . '/includes/header.php';
?>

<div class="container inventory-container">
    <!-- Заголовок -->
    <div class="inventory-header">
        <div class="header-content">
            <h1>🎁 Моя коллекция</h1>
            <p class="subtitle">Предметы оформления, которые у вас есть</p>
            
            <!-- Статистика -->
            <div class="inventory-stats">
                <div class="stat-card">
                    <div class="stat-icon">📦</div>
                    <div class="stat-info">
                        <div class="stat-number"><?php echo $stats['total']; ?></div>
                        <div class="stat-label">Всего предметов</div>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon">⭐</div>
                    <div class="stat-info">
                        <div class="stat-number"><?php echo $stats['active']; ?></div>
                        <div class="stat-label">Активных</div>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon">💰</div>
                    <div class="stat-info">
                        <div class="stat-number"><?php echo number_format($user['balance'], 2); ?> ₽</div>
                        <div class="stat-label">Баланс</div>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="header-actions">
            <a href="<?php echo BASE_URL; ?>/pages/shop/" class="btn btn-primary">
                🛒 Магазин
            </a>
            <a href="<?php echo BASE_URL; ?>/pages/profile/customization.php" class="btn btn-outline">
                🎨 Оформление профиля
            </a>
        </div>
    </div>

    <!-- Активные предметы -->
    <?php if (!empty($active_items_by_type)): ?>
    <div class="active-section">
        <h2>✨ Активные предметы</h2>
        <p class="section-description">В данный момент отображаются в вашем профиле</p>
        
        <div class="active-items">
            <?php foreach ($active_items_by_type as $item): ?>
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
                    <div class="active-badge">Активно</div>
                </div>
                
                <div class="item-info">
                    <h4><?php echo htmlspecialchars($item['title']); ?></h4>
                    <span class="item-type"><?php echo ITEM_TYPES[$item['type']]; ?></span>
                    
                    <div class="item-actions">
                        <form method="POST" action="/artplatform/pages/profile/customization.php" class="item-form">
                            <input type="hidden" name="action" value="deactivate">
                            <input type="hidden" name="item_id" value="<?php echo $item['id']; ?>">
                            <button type="submit" class="btn btn-outline btn-sm">
                                Отключить
                            </button>
                        </form>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endif; ?>

    <!-- Вся коллекция -->
    <div class="collection-section">
        <div class="section-header">
            <h2>📦 Вся коллекция</h2>
            
            <div class="type-filter">
                <select class="type-select" id="type-filter">
                    <option value="all">Все типы</option>
                    <?php foreach (ITEM_TYPES as $type => $name): ?>
                    <option value="<?php echo $type; ?>"><?php echo $name; ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
        
        <?php if (empty($inventory)): ?>
        <div class="empty-collection">
            <div class="empty-icon">📦</div>
            <h3>Коллекция пуста</h3>
            <p>У вас пока нет предметов оформления</p>
            <a href="<?php echo BASE_URL; ?>/pages/shop/" class="btn btn-primary">
                🛒 Перейти в магазин
            </a>
        </div>
        <?php else: ?>
        <div class="collection-tabs">
            <?php foreach ($inventory_by_type as $type => $items): ?>
            <div class="collection-tab" data-type="<?php echo $type; ?>">
                <h3><?php echo ITEM_TYPES[$type]; ?> <span class="item-count">(<?php echo count($items); ?>)</span></h3>
                
                <div class="items-grid">
                    <?php foreach ($items as $item): ?>
                    <div class="collection-item <?php echo $item['is_active_item'] ? 'active' : ''; ?>">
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
                            
                            <?php if ($item['is_active_item']): ?>
                            <div class="active-indicator">✓</div>
                            <?php endif; ?>
                        </div>
                        
                        <div class="item-info">
                            <h4><?php echo htmlspecialchars($item['title']); ?></h4>
                            
                            <div class="item-meta">
                                <span class="item-price">💰 <?php echo number_format($item['price'], 2); ?> ₽</span>
                                <span class="item-date">
                                    Куплено: <?php echo date('d.m.Y', strtotime($item['created_at'])); ?>
                                </span>
                            </div>
                            
                            <div class="item-actions">
                                <?php if ($item['is_active_item']): ?>
                                <span class="status-active">Активно</span>
                                <?php else: ?>
                                <form method="POST" action="/artplatform/pages/profile/customization.php" class="item-form">
                                    <input type="hidden" name="action" value="activate">
                                    <input type="hidden" name="item_id" value="<?php echo $item['id']; ?>">
                                    <button type="submit" class="btn btn-primary btn-sm">
                                        Активировать
                                    </button>
                                </form>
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

    <!-- Рекомендации -->
    <?php if (count($inventory) < 10): ?>
    <div class="recommendations">
        <h2>🎯 Рекомендуем для вас</h2>
        <p class="section-description">Популярные предметы, которых нет в вашей коллекции</p>
        
        <?php
        // Получаем рекомендуемые товары (которых нет у пользователя)
        $recommended_sql = "SELECT si.* 
                           FROM shop_items si
                           WHERE si.id NOT IN (
                               SELECT item_id FROM user_items WHERE user_id = ?
                           )
                           AND (si.is_premium_only = 0 OR ? IN ('premium', 'pro'))
                           ORDER BY RAND()
                           LIMIT 3";
        $recommended_items = db_fetch_all($recommended_sql, [$user_id, $user['subscription_tier']], 'ss');
        ?>
        
        <?php if (!empty($recommended_items)): ?>
        <div class="recommended-grid">
            <?php foreach ($recommended_items as $item): ?>
            <div class="recommended-item">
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
                    
                    <div class="item-price">
                        💰 <?php echo number_format($item['price'], 2); ?> ₽
                    </div>
                    
                    <a href="<?php echo BASE_URL; ?>/pages/shop/?type=<?php echo $item['type']; ?>" 
                       class="btn btn-outline btn-sm">
                        Посмотреть
                    </a>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <?php else: ?>
        <div class="no-recommendations">
            <p>Вы уже приобрели все доступные предметы для вашей подписки!</p>
            <a href="<?php echo BASE_URL; ?>/pages/subscription/" class="btn btn-premium">
                ⭐ Получить Pro подписку для большего выбора
            </a>
        </div>
        <?php endif; ?>
    </div>
    <?php endif; ?>
</div>

<style>
.inventory-container {
    padding: 30px 20px;
    max-width: 1400px;
    margin: 0 auto;
}

.inventory-header {
    background: linear-gradient(135deg, #6c63ff, #36d1dc);
    color: white;
    padding: 40px;
    border-radius: 20px;
    margin-bottom: 40px;
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    flex-wrap: wrap;
    gap: 30px;
}

.header-content {
    flex: 1;
}

.inventory-header h1 {
    font-size: 36px;
    margin-bottom: 10px;
    color: white;
}

.subtitle {
    font-size: 18px;
    opacity: 0.9;
    margin-bottom: 30px;
}

.inventory-stats {
    display: flex;
    gap: 20px;
    flex-wrap: wrap;
}

.stat-card {
    display: flex;
    align-items: center;
    gap: 15px;
    background: rgba(255, 255, 255, 0.1);
    padding: 15px 20px;
    border-radius: 12px;
    backdrop-filter: blur(10px);
    min-width: 180px;
}

.stat-icon {
    font-size: 24px;
    width: 50px;
    height: 50px;
    background: rgba(255, 255, 255, 0.2);
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
}

.stat-info {
    flex: 1;
}

.stat-number {
    font-size: 24px;
    font-weight: bold;
    margin-bottom: 5px;
}

.stat-label {
    font-size: 14px;
    opacity: 0.9;
}

.header-actions {
    display: flex;
    flex-direction: column;
    gap: 10px;
}

.active-section,
.collection-section,
.recommendations {
    background: white;
    padding: 30px;
    border-radius: 15px;
    box-shadow: 0 2px 10px rgba(0,0,0,0.05);
    margin-bottom: 30px;
}

.active-section h2,
.collection-section h2,
.recommendations h2 {
    margin-bottom: 10px;
    color: #333;
}

.section-description {
    color: #666;
    margin-bottom: 20px;
}

.active-items {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
    gap: 20px;
}

.active-item-card {
    background: #f8f9fa;
    border-radius: 12px;
    overflow: hidden;
    transition: transform 0.3s ease;
}

.active-item-card:hover {
    transform: translateY(-5px);
}

.active-item-card .item-preview {
    height: 150px;
    background: #e9ecef;
    position: relative;
    overflow: hidden;
}

.active-item-card .item-preview img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}

.active-badge {
    position: absolute;
    top: 10px;
    right: 10px;
    background: #4caf50;
    color: white;
    padding: 5px 10px;
    border-radius: 20px;
    font-size: 12px;
    font-weight: bold;
}

.active-item-card .item-info {
    padding: 20px;
}

.section-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 30px;
    flex-wrap: wrap;
    gap: 20px;
}

.type-filter {
    min-width: 200px;
}

.type-select {
    width: 100%;
    padding: 10px 15px;
    border: 1px solid #ddd;
    border-radius: 8px;
    background: white;
    color: #333;
    font-size: 14px;
    cursor: pointer;
}

.empty-collection,
.no-recommendations {
    text-align: center;
    padding: 40px;
}

.empty-icon {
    font-size: 60px;
    margin-bottom: 20px;
    opacity: 0.3;
}

.empty-collection h3,
.no-recommendations h3 {
    margin-bottom: 10px;
    color: #333;
}

.empty-collection p,
.no-recommendations p {
    color: #666;
    margin-bottom: 20px;
}

.collection-tabs {
    display: flex;
    flex-direction: column;
    gap: 40px;
}

.collection-tab {
    display: block;
}

.collection-tab h3 {
    margin-bottom: 20px;
    color: #333;
    padding-bottom: 10px;
    border-bottom: 2px solid #f0f0f0;
    display: flex;
    align-items: center;
    gap: 10px;
}

.item-count {
    font-size: 14px;
    color: #666;
    font-weight: normal;
}

.items-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
    gap: 20px;
}

.collection-item {
    background: white;
    border: 2px solid #f0f0f0;
    border-radius: 12px;
    overflow: hidden;
    transition: all 0.3s ease;
}

.collection-item:hover {
    border-color: #6c63ff;
    box-shadow: 0 5px 15px rgba(108, 99, 255, 0.1);
}

.collection-item.active {
    border-color: #4caf50;
    box-shadow: 0 5px 15px rgba(76, 175, 80, 0.1);
}

.collection-item .item-preview {
    height: 120px;
    background: #f8f9fa;
    position: relative;
    overflow: hidden;
}

.collection-item .item-preview img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}

.active-indicator {
    position: absolute;
    top: 10px;
    right: 10px;
    width: 24px;
    height: 24px;
    background: #4caf50;
    color: white;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 14px;
    font-weight: bold;
}

.collection-item .item-info {
    padding: 15px;
}

.collection-item h4 {
    margin: 0 0 10px 0;
    color: #333;
    font-size: 14px;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
}

.item-meta {
    display: flex;
    flex-direction: column;
    gap: 5px;
    margin-bottom: 10px;
}

.item-price {
    font-size: 14px;
    font-weight: bold;
    color: #4caf50;
}

.item-date {
    font-size: 11px;
    color: #999;
}

.item-actions {
    margin-top: 10px;
}

.status-active {
    display: inline-block;
    padding: 5px 10px;
    background: #e8f5e9;
    color: #2e7d32;
    border-radius: 15px;
    font-size: 12px;
    font-weight: 500;
}

.recommended-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
    gap: 25px;
}

.recommended-item {
    background: white;
    border: 2px solid #f0f0f0;
    border-radius: 12px;
    overflow: hidden;
    transition: all 0.3s ease;
}

.recommended-item:hover {
    transform: translateY(-5px);
    box-shadow: 0 8px 25px rgba(0,0,0,0.1);
}

.recommended-item .item-preview {
    height: 150px;
    background: #f8f9fa;
    overflow: hidden;
}

.recommended-item .item-preview img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}

.recommended-item .item-info {
    padding: 20px;
}

.recommended-item h4 {
    margin: 0 0 5px 0;
    color: #333;
    font-size: 16px;
}

.recommended-item .item-type {
    display: block;
    font-size: 12px;
    color: #666;
    margin-bottom: 10px;
}

.recommended-item .item-price {
    font-size: 18px;
    font-weight: bold;
    color: #4caf50;
    margin-bottom: 15px;
}
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Фильтр по типам
    const typeFilter = document.getElementById('type-filter');
    const collectionTabs = document.querySelectorAll('.collection-tab');
    
    if (typeFilter) {
        typeFilter.addEventListener('change', function() {
            const selectedType = this.value;
            
            collectionTabs.forEach(tab => {
                if (selectedType === 'all' || tab.dataset.type === selectedType) {
                    tab.style.display = 'block';
                } else {
                    tab.style.display = 'none';
                }
            });
        });
    }
    
    // Анимация при наведении на предметы
    const collectionItems = document.querySelectorAll('.collection-item');
    
    collectionItems.forEach(item => {
        const preview = item.querySelector('.item-preview img');
        if (preview) {
            item.addEventListener('mouseenter', function() {
                preview.style.transform = 'scale(1.1)';
            });
            
            item.addEventListener('mouseleave', function() {
                preview.style.transform = 'scale(1)';
            });
        }
    });
    
    // Обработка форм активации/деактивации
    const itemForms = document.querySelectorAll('.item-form');
    
    itemForms.forEach(form => {
        form.addEventListener('submit', function(e) {
            const button = this.querySelector('button');
            if (button) {
                button.classList.add('btn-loading');
                button.disabled = true;
            }
        });
    });
});
</script>

<?php require_once ROOT_PATH . '/includes/footer.php'; ?>