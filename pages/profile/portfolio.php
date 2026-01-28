<?php
$page_title = "Портфолио | ArtPlatform";
require_once __DIR__ . '/../../config/constants.php';
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/session.php';

// Получаем ID профиля из URL или используем текущего пользователя
$profile_id = isset($_GET['id']) ? (int)$_GET['id'] : (is_logged_in() ? get_user_id() : null);

if (!$profile_id) {
    set_flash_message('error', 'Профиль не найден');
    header('Location: ' . BASE_URL);
    exit;
}

// Получаем информацию о пользователе
$sql = "SELECT username, avatar, subscription_tier FROM users WHERE id = ?";
$user = db_fetch_one($sql, [$profile_id], 'i');

if (!$user) {
    set_flash_message('error', 'Пользователь не найден');
    header('Location: ' . BASE_URL);
    exit;
}

// Проверяем, является ли текущий пользователь владельцем портфолио
$is_owner = is_logged_in() && get_user_id() == $profile_id;

// Параметры фильтрации и сортировки
$category = isset($_GET['category']) ? $_GET['category'] : '';
$sort = isset($_GET['sort']) ? $_GET['sort'] : 'newest';
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 24;
$offset = ($page - 1) * $limit;

// Формируем SQL запрос с фильтрами
$where_conditions = ["a.user_id = ?", "a.is_published = 1"];
$params = [$profile_id];
$types = 'i';

if ($category) {
    $where_conditions[] = "a.category = ?";
    $params[] = $category;
    $types .= 's';
}

$where_sql = implode(' AND ', $where_conditions);

// Сортировка
$order_by = '';
switch ($sort) {
    case 'popular':
        $order_by = "likes_count DESC, a.views DESC";
        break;
    case 'oldest':
        $order_by = "a.created_at ASC";
        break;
    case 'views':
        $order_by = "a.views DESC";
        break;
    case 'price_asc':
        $order_by = "a.price ASC";
        break;
    case 'price_desc':
        $order_by = "a.price DESC";
        break;
    default: // newest
        $order_by = "a.created_at DESC";
        break;
}

// Получаем работы
$artworks_sql = "SELECT a.*, 
                        COUNT(DISTINCT l.id) as likes_count,
                        COUNT(DISTINCT c.id) as comments_count
                 FROM artworks a
                 LEFT JOIN likes l ON a.id = l.artwork_id
                 LEFT JOIN comments c ON a.id = c.artwork_id
                 WHERE {$where_sql}
                 GROUP BY a.id
                 ORDER BY {$order_by}
                 LIMIT ? OFFSET ?";

$params[] = $limit;
$params[] = $offset;
$types .= 'ii';

$artworks = db_fetch_all($artworks_sql, $params, $types);

// Получаем общее количество работ для пагинации
$count_sql = "SELECT COUNT(*) as total FROM artworks a WHERE {$where_sql}";
$count_params = array_slice($params, 0, count($params) - 2);
$count_types = preg_replace('/ii$/', '', $types);

$total_result = db_fetch_one($count_sql, $count_params, $count_types);
$total_artworks = $total_result['total'];
$total_pages = ceil($total_artworks / $limit);

// Получаем все категории пользователя
$categories_sql = "SELECT DISTINCT category 
                   FROM artworks 
                   WHERE user_id = ? AND category IS NOT NULL AND category != '' 
                   ORDER BY category";
$categories = db_fetch_all($categories_sql, [$profile_id], 'i');

// Получаем статистику портфолио
$stats_sql = "SELECT 
                COUNT(*) as total_artworks,
                SUM(views) as total_views,
                SUM(CASE WHEN is_for_sale = 1 THEN 1 ELSE 0 END) as for_sale,
                SUM(CASE WHEN price > 0 THEN price ELSE 0 END) as total_value
              FROM artworks 
              WHERE user_id = ? AND is_published = 1";
$stats = db_fetch_one($stats_sql, [$profile_id], 'i');

require_once ROOT_PATH . '/includes/header.php';
?>

<div class="container portfolio-container">
    <!-- Заголовок портфолио -->
    <div class="portfolio-header">
        <div class="portfolio-user">
            <img src="<?php echo UPLOADS_URL . '/' . $user['avatar']; ?>" 
                 alt="<?php echo htmlspecialchars($user['username']); ?>"
                 class="user-avatar">
            <div class="user-info">
                <h1>Портфолио <?php echo htmlspecialchars($user['username']); ?></h1>
                <p class="portfolio-stats">
                    <span class="stat">🖼️ <?php echo $stats['total_artworks'] ?? 0; ?> работ</span>
                    <span class="stat">👁️ <?php echo number_format($stats['total_views'] ?? 0); ?> просмотров</span>
                    <?php if ($stats['for_sale'] > 0): ?>
                    <span class="stat">💰 <?php echo $stats['for_sale']; ?> на продаже</span>
                    <?php endif; ?>
                </p>
            </div>
        </div>
        
        <?php if ($is_owner): ?>
        <div class="portfolio-actions">
            <a href="<?php echo BASE_URL; ?>/pages/artwork/upload.php" class="btn btn-primary">
                🖼️ Загрузить новую работу
            </a>
            <a href="<?php echo BASE_URL; ?>/pages/profile/?id=<?php echo $profile_id; ?>" 
               class="btn btn-outline">
                👤 Мой профиль
            </a>
        </div>
        <?php endif; ?>
    </div>

    <!-- Фильтры и сортировка -->
    <div class="portfolio-filters">
        <div class="filter-section">
            <h3>Категории</h3>
            <div class="filter-tags">
                <a href="?id=<?php echo $profile_id; ?>&sort=<?php echo $sort; ?>" 
                   class="filter-tag <?php echo empty($category) ? 'active' : ''; ?>">
                    Все работы
                </a>
                <?php foreach ($categories as $cat): ?>
                <a href="?id=<?php echo $profile_id; ?>&category=<?php echo urlencode($cat['category']); ?>&sort=<?php echo $sort; ?>" 
                   class="filter-tag <?php echo $category == $cat['category'] ? 'active' : ''; ?>">
                    <?php echo htmlspecialchars($cat['category']); ?>
                </a>
                <?php endforeach; ?>
            </div>
        </div>
        
        <div class="filter-section">
            <h3>Сортировка</h3>
            <div class="sort-options">
                <select class="sort-select" onchange="window.location.href = this.value">
                    <option value="?id=<?php echo $profile_id; ?>&category=<?php echo urlencode($category); ?>&sort=newest" 
                            <?php echo $sort == 'newest' ? 'selected' : ''; ?>>
                        Сначала новые
                    </option>
                    <option value="?id=<?php echo $profile_id; ?>&category=<?php echo urlencode($category); ?>&sort=oldest" 
                            <?php echo $sort == 'oldest' ? 'selected' : ''; ?>>
                        Сначала старые
                    </option>
                    <option value="?id=<?php echo $profile_id; ?>&category=<?php echo urlencode($category); ?>&sort=popular" 
                            <?php echo $sort == 'popular' ? 'selected' : ''; ?>>
                        По популярности
                    </option>
                    <option value="?id=<?php echo $profile_id; ?>&category=<?php echo urlencode($category); ?>&sort=views" 
                            <?php echo $sort == 'views' ? 'selected' : ''; ?>>
                        По просмотрам
                    </option>
                    <option value="?id=<?php echo $profile_id; ?>&category=<?php echo urlencode($category); ?>&sort=price_asc" 
                            <?php echo $sort == 'price_asc' ? 'selected' : ''; ?>>
                        Цена: по возрастанию
                    </option>
                    <option value="?id=<?php echo $profile_id; ?>&category=<?php echo urlencode($category); ?>&sort=price_desc" 
                            <?php echo $sort == 'price_desc' ? 'selected' : ''; ?>>
                        Цена: по убыванию
                    </option>
                </select>
            </div>
        </div>
        
        <?php if ($is_owner): ?>
        <div class="filter-section">
            <h3>Управление</h3>
            <div class="manage-buttons">
                <button class="btn btn-outline btn-sm" id="select-all">
                    Выбрать все
                </button>
                <button class="btn btn-outline btn-sm" id="deselect-all">
                    Снять выделение
                </button>
                <button class="btn btn-danger btn-sm" id="delete-selected" style="display: none;">
                    🗑️ Удалить выбранные
                </button>
            </div>
        </div>
        <?php endif; ?>
    </div>

    <!-- Сетка работ -->
    <?php if (empty($artworks)): ?>
    <div class="empty-portfolio">
        <div class="empty-icon">🎨</div>
        <h2>Портфолио пусто</h2>
        <p><?php echo $is_owner ? 'Загрузите свою первую работу!' : 'У этого пользователя пока нет работ'; ?></p>
        <?php if ($is_owner): ?>
        <a href="<?php echo BASE_URL; ?>/pages/artwork/upload.php" class="btn btn-primary">
            🖼️ Загрузить первую работу
        </a>
        <?php endif; ?>
    </div>
    <?php else: ?>
    <div class="portfolio-grid">
        <?php foreach ($artworks as $artwork): ?>
        <div class="portfolio-item" data-id="<?php echo $artwork['id']; ?>">
            <?php if ($is_owner): ?>
            <div class="item-checkbox">
                <input type="checkbox" class="artwork-select" id="artwork-<?php echo $artwork['id']; ?>">
                <label for="artwork-<?php echo $artwork['id']; ?>"></label>
            </div>
            <?php endif; ?>
            
            <a href="<?php echo BASE_URL; ?>/pages/artwork/view.php?id=<?php echo $artwork['id']; ?>" 
               class="item-link">
                <div class="item-image">
                    <img src="<?php echo UPLOADS_URL . '/' . $artwork['image_url']; ?>" 
                         alt="<?php echo htmlspecialchars($artwork['title']); ?>"
                         loading="lazy">
                    
                    <!-- Бейджи -->
                    <div class="item-badges">
                        <?php if ($artwork['is_for_sale']): ?>
                        <span class="badge badge-sale" title="На продаже">💰</span>
                        <?php endif; ?>
                        <?php if ($artwork['is_for_exchange']): ?>
                        <span class="badge badge-exchange" title="На обмен">🔄</span>
                        <?php endif; ?>
                        <?php if (!$artwork['is_published']): ?>
                        <span class="badge badge-draft" title="Черновик">📝</span>
                        <?php endif; ?>
                    </div>
                </div>
                
                <div class="item-info">
                    <h3 class="item-title"><?php echo htmlspecialchars($artwork['title']); ?></h3>
                    
                    <?php if ($artwork['category']): ?>
                    <span class="item-category"><?php echo htmlspecialchars($artwork['category']); ?></span>
                    <?php endif; ?>
                    
                    <div class="item-meta">
                        <div class="item-stats">
                            <span class="stat" title="Лайки">
                                ❤️ <?php echo $artwork['likes_count']; ?>
                            </span>
                            <span class="stat" title="Комментарии">
                                💬 <?php echo $artwork['comments_count']; ?>
                            </span>
                            <span class="stat" title="Просмотры">
                                👁️ <?php echo $artwork['views']; ?>
                            </span>
                        </div>
                        
                        <?php if ($artwork['price'] > 0): ?>
                        <div class="item-price">
                            💰 <?php echo number_format($artwork['price'], 2); ?> ₽
                        </div>
                        <?php endif; ?>
                    </div>
                    
                    <div class="item-date">
                        <?php echo date('d.m.Y', strtotime($artwork['created_at'])); ?>
                    </div>
                </div>
            </a>
            
            <?php if ($is_owner): ?>
            <div class="item-actions">
                <a href="<?php echo BASE_URL; ?>/pages/artwork/upload.php?edit=<?php echo $artwork['id']; ?>" 
                   class="action-btn" title="Редактировать">
                    ✏️
                </a>
                <button class="action-btn delete-btn" 
                        title="Удалить"
                        data-id="<?php echo $artwork['id']; ?>"
                        data-title="<?php echo htmlspecialchars($artwork['title']); ?>">
                    🗑️
                </button>
                <?php if (!$artwork['is_published']): ?>
                <button class="action-btn publish-btn" 
                        title="Опубликовать"
                        data-id="<?php echo $artwork['id']; ?>">
                    📤
                </button>
                <?php endif; ?>
            </div>
            <?php endif; ?>
        </div>
        <?php endforeach; ?>
    </div>
    
    <!-- Пагинация -->
    <?php if ($total_pages > 1): ?>
    <div class="portfolio-pagination">
        <?php if ($page > 1): ?>
        <a href="?id=<?php echo $profile_id; ?>&category=<?php echo urlencode($category); ?>&sort=<?php echo $sort; ?>&page=<?php echo $page - 1; ?>" 
           class="pagination-link prev">
            ← Назад
        </a>
        <?php endif; ?>
        
        <div class="pagination-numbers">
            <?php 
            $start_page = max(1, $page - 2);
            $end_page = min($total_pages, $page + 2);
            
            if ($start_page > 1): ?>
            <a href="?id=<?php echo $profile_id; ?>&category=<?php echo urlencode($category); ?>&sort=<?php echo $sort; ?>&page=1" 
               class="pagination-number">1</a>
            <?php if ($start_page > 2): ?><span class="pagination-dots">...</span><?php endif; ?>
            <?php endif; ?>
            
            <?php for ($i = $start_page; $i <= $end_page; $i++): ?>
                <?php if ($i == $page): ?>
                <span class="pagination-number active"><?php echo $i; ?></span>
                <?php else: ?>
                <a href="?id=<?php echo $profile_id; ?>&category=<?php echo urlencode($category); ?>&sort=<?php echo $sort; ?>&page=<?php echo $i; ?>" 
                   class="pagination-number"><?php echo $i; ?></a>
                <?php endif; ?>
            <?php endfor; ?>
            
            <?php if ($end_page < $total_pages): ?>
            <?php if ($end_page < $total_pages - 1): ?><span class="pagination-dots">...</span><?php endif; ?>
            <a href="?id=<?php echo $profile_id; ?>&category=<?php echo urlencode($category); ?>&sort=<?php echo $sort; ?>&page=<?php echo $total_pages; ?>" 
               class="pagination-number"><?php echo $total_pages; ?></a>
            <?php endif; ?>
        </div>
        
        <?php if ($page < $total_pages): ?>
        <a href="?id=<?php echo $profile_id; ?>&category=<?php echo urlencode($category); ?>&sort=<?php echo $sort; ?>&page=<?php echo $page + 1; ?>" 
           class="pagination-link next">
            Вперед →
        </a>
        <?php endif; ?>
    </div>
    <?php endif; ?>
    <?php endif; ?>
    
    <!-- Статистика портфолио (только для владельца) -->
    <?php if ($is_owner && $stats['total_artworks'] > 0): ?>
    <div class="portfolio-statistics">
        <h2>Статистика портфолио</h2>
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon">🖼️</div>
                <div class="stat-content">
                    <div class="stat-number"><?php echo $stats['total_artworks']; ?></div>
                    <div class="stat-label">Всего работ</div>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon">👁️</div>
                <div class="stat-content">
                    <div class="stat-number"><?php echo number_format($stats['total_views']); ?></div>
                    <div class="stat-label">Всего просмотров</div>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon">💰</div>
                <div class="stat-content">
                    <div class="stat-number"><?php echo $stats['for_sale']; ?></div>
                    <div class="stat-label">На продаже</div>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon">💎</div>
                <div class="stat-content">
                    <div class="stat-number"><?php echo number_format($stats['total_value'], 2); ?> ₽</div>
                    <div class="stat-label">Общая стоимость</div>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Выбор работ для удаления
    const selectAllBtn = document.getElementById('select-all');
    const deselectAllBtn = document.getElementById('deselect-all');
    const deleteSelectedBtn = document.getElementById('delete-selected');
    const checkboxes = document.querySelectorAll('.artwork-select');
    
    if (selectAllBtn) {
        selectAllBtn.addEventListener('click', function() {
            checkboxes.forEach(cb => cb.checked = true);
            updateDeleteButton();
        });
    }
    
    if (deselectAllBtn) {
        deselectAllBtn.addEventListener('click', function() {
            checkboxes.forEach(cb => cb.checked = false);
            updateDeleteButton();
        });
    }
    
    if (deleteSelectedBtn) {
        deleteSelectedBtn.addEventListener('click', function() {
            const selectedIds = Array.from(checkboxes)
                .filter(cb => cb.checked)
                .map(cb => cb.id.replace('artwork-', ''));
            
            if (selectedIds.length === 0) return;
            
            if (confirm(`Вы уверены, что хотите удалить ${selectedIds.length} работ?`)) {
                deleteSelected(selectedIds);
            }
        });
    }
    
    // Обновление видимости кнопки удаления
    function updateDeleteButton() {
        const selectedCount = Array.from(checkboxes).filter(cb => cb.checked).length;
        if (deleteSelectedBtn) {
            deleteSelectedBtn.style.display = selectedCount > 0 ? 'inline-block' : 'none';
            deleteSelectedBtn.textContent = `🗑️ Удалить выбранные (${selectedCount})`;
        }
    }
    
    checkboxes.forEach(cb => {
        cb.addEventListener('change', updateDeleteButton);
    });
    
    // Удаление выбранных работ
    async function deleteSelected(ids) {
        try {
            const response = await API.request('/artplatform/api/artwork.php?action=delete_multiple', 'POST', {
                artwork_ids: ids
            });
            
            if (response.success) {
                API.showSuccess(`Удалено ${ids.length} работ`);
                
                // Удаляем элементы из DOM
                ids.forEach(id => {
                    const item = document.querySelector(`.portfolio-item[data-id="${id}"]`);
                    if (item) item.remove();
                });
                
                // Перезагружаем страницу если не осталось работ
                const remainingItems = document.querySelectorAll('.portfolio-item').length;
                if (remainingItems === 0) {
                    setTimeout(() => location.reload(), 1000);
                }
            }
        } catch (error) {
            API.showError('Ошибка при удалении работ');
        }
    }
    
    // Удаление одной работы
    document.querySelectorAll('.delete-btn').forEach(btn => {
        btn.addEventListener('click', function() {
            const id = this.dataset.id;
            const title = this.dataset.title;
            
            if (confirm(`Удалить работу "${title}"?`)) {
                deleteSingleArtwork(id);
            }
        });
    });
    
    async function deleteSingleArtwork(id) {
        try {
            const response = await API.request(`/artplatform/api/artwork.php?action=delete&id=${id}`, 'DELETE');
            
            if (response.success) {
                API.showSuccess('Работа удалена');
                const item = document.querySelector(`.portfolio-item[data-id="${id}"]`);
                if (item) item.remove();
                
                // Перезагружаем страницу если не осталось работ
                const remainingItems = document.querySelectorAll('.portfolio-item').length;
                if (remainingItems === 0) {
                    setTimeout(() => location.reload(), 1000);
                }
            }
        } catch (error) {
            API.showError('Ошибка при удалении работы');
        }
    }
    
    // Публикация работы
    document.querySelectorAll('.publish-btn').forEach(btn => {
        btn.addEventListener('click', function() {
            const id = this.dataset.id;
            publishArtwork(id, this);
        });
    });
    
    async function publishArtwork(id, button) {
        API.toggleLoading(button, true);
        
        try {
            const response = await API.request(`/artplatform/api/artwork.php?action=publish&id=${id}`, 'POST');
            
            if (response.success) {
                API.showSuccess('Работа опубликована');
                const item = button.closest('.portfolio-item');
                if (item) {
                    const draftBadge = item.querySelector('.badge-draft');
                    if (draftBadge) draftBadge.remove();
                    button.remove();
                }
            }
        } catch (error) {
            API.showError('Ошибка при публикации работы');
        } finally {
            API.toggleLoading(button, false);
        }
    }
});
</script>

<?php require_once ROOT_PATH . '/includes/footer.php'; ?>