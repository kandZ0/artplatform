<?php
$page_title = "Магазин оформления | ArtPlatform";
require_once __DIR__ . '/../../config/constants.php';
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/session.php';
require_once __DIR__ . '/../../includes/subscription.php';

$user_id = get_user_id();
$user_tier = 'free';
$balance = 0;

if (is_logged_in()) {
    $sql = "SELECT subscription_tier, balance FROM users WHERE id = ?";
    $user = db_fetch_one($sql, [$user_id], 'i');
    if ($user) {
        $user_tier = $user['subscription_tier'];
        $balance = $user['balance'];
    }
}

$type_filter = isset($_GET['type']) ? $_GET['type'] : '';
$sort = isset($_GET['sort']) ? $_GET['sort'] : 'popular';
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 12;
$offset = ($page - 1) * $limit;

$where_conditions = [];
$params = [];
$types = '';

if ($type_filter && in_array($type_filter, array_keys(ITEM_TYPES))) {
    $where_conditions[] = "type = ?";
    $params[] = $type_filter;
    $types .= 's';
}

if ($user_tier == 'free') {
    $where_conditions[] = "is_premium_only = 0";
}

$where_sql = !empty($where_conditions) ? 'WHERE ' . implode(' AND ', $where_conditions) : '';

switch ($sort) {
    case 'price_asc':
        $order_by = "price ASC";
        break;
    case 'price_desc':
        $order_by = "price DESC";
        break;
    case 'newest':
        $order_by = "id DESC";
        break;
    case 'popular':
    default:
        $order_by = "(SELECT COUNT(*) FROM user_items WHERE item_id = shop_items.id) DESC, price ASC";
        break;
}

$items_sql = "SELECT * FROM shop_items {$where_sql} ORDER BY {$order_by} LIMIT ? OFFSET ?";
$params[] = $limit;
$params[] = $offset;
$types .= 'ii';

$items = db_fetch_all($items_sql, $params, $types);

$count_sql = "SELECT COUNT(*) as total FROM shop_items {$where_sql}";
$count_params = array_slice($params, 0, count($params) - 2);
$count_types = preg_replace('/ii$/', '', $types);

$total_result = db_fetch_one($count_sql, $count_params, $count_types);
$total_items = $total_result['total'];
$total_pages = ceil($total_items / $limit);

$owned_items = [];
if (is_logged_in()) {
    $owned_sql = "SELECT item_id FROM user_items WHERE user_id = ?";
    $owned_result = db_fetch_all($owned_sql, [$user_id], 'i');
    $owned_items = array_column($owned_result, 'item_id');
}

$popular_sql = "SELECT si.*, 
                       COUNT(ui.id) as owners_count
                FROM shop_items si
                LEFT JOIN user_items ui ON si.id = ui.item_id
                GROUP BY si.id
                ORDER BY owners_count DESC
                LIMIT 6";
$popular_items = db_fetch_all($popular_sql);

$body_class = 'page-shop';

require_once ROOT_PATH . '/includes/header.php';
?>

<div class="shop-container">
    <div class="shop-header">
        <div class="shop-title-section">
            <h1>🛒 Магазин оформления</h1>
            <p class="shop-subtitle">
                Уникальные предметы для кастомизации вашего профиля
            </p>
        </div>
        
        <?php if (is_logged_in()): ?>
        <div class="shop-balance">
            <div class="balance-card">
                <div class="balance-icon">💰</div>
                <div class="balance-info">
                    <h3>Ваш баланс</h3>
                    <div class="balance-amount"><?php echo number_format($balance, 2); ?> ₽</div>
                </div>
                <a href="<?php echo BASE_URL; ?>/pages/shop/inventory.php" class="btn btn-outline">
                    🎁 Моя коллекция
                </a>
            </div>
        </div>
        <?php endif; ?>
    </div>

    <div class="shop-filters">
        <div class="filter-group">
            <h3>Категории</h3>
            <div class="filter-tags">
                <a href="?sort=<?php echo $sort; ?>" 
                   class="filter-tag <?php echo empty($type_filter) ? 'active' : ''; ?>">
                    Все товары
                </a>
                <?php foreach (ITEM_TYPES as $type => $name): ?>
                <a href="?type=<?php echo $type; ?>&sort=<?php echo $sort; ?>" 
                   class="filter-tag <?php echo $type_filter == $type ? 'active' : ''; ?>">
                    <?php echo $name; ?>
                </a>
                <?php endforeach; ?>
            </div>
        </div>
        
        <div class="filter-group">
            <h3>Сортировка</h3>
            <div class="sort-options">
                <select class="sort-select" onchange="window.location.href = this.value">
                    <option value="?type=<?php echo $type_filter; ?>&sort=popular" 
                            <?php echo $sort == 'popular' ? 'selected' : ''; ?>>
                        По популярности
                    </option>
                    <option value="?type=<?php echo $type_filter; ?>&sort=price_asc" 
                            <?php echo $sort == 'price_asc' ? 'selected' : ''; ?>>
                        Цена: по возрастанию
                    </option>
                    <option value="?type=<?php echo $type_filter; ?>&sort=price_desc" 
                            <?php echo $sort == 'price_desc' ? 'selected' : ''; ?>>
                        Цена: по убыванию
                    </option>
                    <option value="?type=<?php echo $type_filter; ?>&sort=newest" 
                            <?php echo $sort == 'newest' ? 'selected' : ''; ?>>
                        Сначала новые
                    </option>
                </select>
            </div>
        </div>
    </div>

    <?php if (!empty($popular_items)): ?>
    <div class="featured-section">
        <h2>🔥 Популярные товары</h2>
        <div class="featured-grid">
            <?php foreach ($popular_items as $item): ?>
            <div class="featured-item">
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
                    <span class="item-owners">👤 <?php echo $item['owners_count']; ?> владельцев</span>
                    
                    <div class="item-price">
                        💰 <?php echo number_format($item['price'], 2); ?> ₽
                    </div>
                    
                    <?php if (is_logged_in()): ?>
                        <?php if (in_array($item['id'], $owned_items)): ?>
                        <span class="owned-badge">✓ В вашей коллекции</span>
                        <?php else: ?>
                        <button class="btn btn-primary btn-sm buy-btn"
                                data-item-id="<?php echo $item['id']; ?>"
                                data-item-title="<?php echo htmlspecialchars($item['title']); ?>"
                                data-item-price="<?php echo $item['price']; ?>"
                                <?php echo $item['is_premium_only'] && $user_tier == 'free' ? 'disabled' : ''; ?>>
                            Купить
                        </button>
                        <?php endif; ?>
                    <?php else: ?>
                    <a href="<?php echo BASE_URL; ?>/pages/auth/login.php" class="btn btn-outline btn-sm">
                        Войти для покупки
                    </a>
                    <?php endif; ?>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endif; ?>

    <div class="shop-grid-section">
        <h2>Все товары</h2>
        
        <?php if (empty($items)): ?>
        <div class="empty-shop">
            <div class="empty-icon">🛒</div>
            <h3>Товары не найдены</h3>
            <p>Попробуйте изменить параметры фильтрации</p>
        </div>
        <?php else: ?>
        <div class="shop-grid">
            <?php foreach ($items as $item): ?>
            <div class="shop-item">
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
                    
                    <?php if (is_logged_in()): ?>
                        <?php if (in_array($item['id'], $owned_items)): ?>
                        <span class="owned-badge">✓ В коллекции</span>
                        <?php else: ?>
                        <button class="btn btn-primary btn-sm buy-btn"
                                data-item-id="<?php echo $item['id']; ?>"
                                data-item-title="<?php echo htmlspecialchars($item['title']); ?>"
                                data-item-price="<?php echo $item['price']; ?>"
                                <?php echo $item['is_premium_only'] && $user_tier == 'free' ? 'disabled' : ''; ?>>
                            Купить
                        </button>
                        <?php endif; ?>
                    <?php else: ?>
                    <a href="<?php echo BASE_URL; ?>/pages/auth/login.php" class="btn btn-outline btn-sm">
                        Войти для покупки
                    </a>
                    <?php endif; ?>
                    
                    <?php if ($item['is_premium_only'] && $user_tier == 'free'): ?>
                    <p class="premium-required">
                        Требуется Premium подписка
                    </p>
                    <?php endif; ?>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        
        <?php if ($total_pages > 1): ?>
        <div class="shop-pagination">
            <?php if ($page > 1): ?>
            <a href="?type=<?php echo $type_filter; ?>&sort=<?php echo $sort; ?>&page=<?php echo $page - 1; ?>" 
               class="pagination-link prev">
                ← Назад
            </a>
            <?php endif; ?>
            
            <div class="pagination-numbers">
                <?php 
                $start_page = max(1, $page - 2);
                $end_page = min($total_pages, $page + 2);
                
                if ($start_page > 1): ?>
                <a href="?type=<?php echo $type_filter; ?>&sort=<?php echo $sort; ?>&page=1" 
                   class="pagination-number">1</a>
                <?php if ($start_page > 2): ?><span class="pagination-dots">...</span><?php endif; ?>
                <?php endif; ?>
                
                <?php for ($i = $start_page; $i <= $end_page; $i++): ?>
                    <?php if ($i == $page): ?>
                    <span class="pagination-number active"><?php echo $i; ?></span>
                    <?php else: ?>
                    <a href="?type=<?php echo $type_filter; ?>&sort=<?php echo $sort; ?>&page=<?php echo $i; ?>" 
                       class="pagination-number"><?php echo $i; ?></a>
                    <?php endif; ?>
                <?php endforeach; ?>
                
                <?php if ($end_page < $total_pages): ?>
                <?php if ($end_page < $total_pages - 1): ?><span class="pagination-dots">...</span><?php endif; ?>
                <a href="?type=<?php echo $type_filter; ?>&sort=<?php echo $sort; ?>&page=<?php echo $total_pages; ?>" 
                   class="pagination-number"><?php echo $total_pages; ?></a>
                <?php endif; ?>
            </div>
            
            <?php if ($page < $total_pages): ?>
            <a href="?type=<?php echo $type_filter; ?>&sort=<?php echo $sort; ?>&page=<?php echo $page + 1; ?>" 
               class="pagination-link next">
                Вперед →
            </a>
            <?php endif; ?>
        </div>
        <?php endif; ?>
        <?php endif; ?>
    </div>

    <div class="subscription-promo">
        <div class="promo-content">
            <h2>⭐ Получите больше возможностей с подпиской!</h2>
            <p>Откройте доступ к эксклюзивным предметам оформления и расширенным функциям профиля</p>
            
            <div class="promo-features">
                <div class="feature">
                    <span class="feature-icon">🎨</span>
                    <span class="feature-text">Темы профиля</span>
                </div>
                <div class="feature">
                    <span class="feature-icon">✨</span>
                    <span class="feature-text">Эффекты частиц</span>
                </div>
                <div class="feature">
                    <span class="feature-icon">🎬</span>
                    <span class="feature-text">Анимированные баннеры</span>
                </div>
                <div class="feature">
                    <span class="feature-icon">👤</span>
                    <span class="feature-text">Анимированные аватары</span>
                </div>
            </div>
            
            <a href="<?php echo BASE_URL; ?>/pages/subscription/" class="btn btn-premium btn-lg">
                Смотреть тарифы
            </a>
        </div>
    </div>
</div>

<div class="modal" id="buy-modal">
    <div class="modal-content">
        <div class="modal-header">
            <h3>Покупка предмета</h3>
            <button class="modal-close">&times;</button>
        </div>
        <div class="modal-body">
            <p id="buy-text">Вы уверены, что хотите купить предмет "<span id="item-title"></span>" за <span id="item-price"></span> ₽?</p>
            
            <?php if (is_logged_in()): ?>
            <div class="balance-info">
                <p>Ваш текущий баланс: <strong><?php echo number_format($balance, 2); ?> ₽</strong></p>
                <p id="balance-after"></p>
            </div>
            <?php endif; ?>
        </div>
        <div class="modal-footer">
            <button class="btn btn-outline" id="cancel-buy">Отмена</button>
            <?php if (is_logged_in()): ?>
            <button class="btn btn-primary" id="confirm-buy">Купить</button>
            <?php else: ?>
            <a href="<?php echo BASE_URL; ?>/pages/auth/login.php" class="btn btn-primary">
                Войти для покупки
            </a>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Shop JavaScript will be loaded from modules/shop.js
});
</script>

<?php require_once ROOT_PATH . '/includes/footer.php'; ?>