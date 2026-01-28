<?php
// Устанавливаем заголовок страницы
$page_title = "Главная | Лента работ";

// Подключаем необходимые файлы
require_once __DIR__ . '/config/constants.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/session.php';

// Получаем параметры пагинации
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = ITEMS_PER_PAGE;
$offset = ($page - 1) * $limit;

// Получаем работы для ленты
$sql = "SELECT 
            a.*, 
            u.username,
            u.avatar,
            u.subscription_tier,
            COUNT(DISTINCT l.id) as likes_count,
            COUNT(DISTINCT c.id) as comments_count
        FROM artworks a
        LEFT JOIN users u ON a.user_id = u.id
        LEFT JOIN likes l ON a.id = l.artwork_id
        LEFT JOIN comments c ON a.id = c.artwork_id AND c.parent_id IS NULL
        WHERE a.is_published = 1
        GROUP BY a.id
        ORDER BY a.created_at DESC
        LIMIT ? OFFSET ?";

$artworks = db_fetch_all($sql, [$limit, $offset], 'ii');

// Получаем общее количество работ для пагинации
$total_sql = "SELECT COUNT(*) as total FROM artworks WHERE is_published = 1";
$total_result = db_fetch_one($total_sql);
$total_artworks = $total_result['total'];
$total_pages = ceil($total_artworks / $limit);

// Получаем популярные работы (по лайкам за последнюю неделю)
$popular_sql = "SELECT 
                    a.*,
                    u.username,
                    u.avatar,
                    COUNT(l.id) as likes_count
                FROM artworks a
                LEFT JOIN users u ON a.user_id = u.id
                LEFT JOIN likes l ON a.id = l.artwork_id AND l.created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)
                WHERE a.is_published = 1
                GROUP BY a.id
                ORDER BY likes_count DESC
                LIMIT 6";

$popular_artworks = db_fetch_all($popular_sql);

// Получаем топ художников по количеству работ
$top_artists_sql = "SELECT 
                        u.id,
                        u.username,
                        u.avatar,
                        u.subscription_tier,
                        u.bio,
                        COUNT(a.id) as artworks_count
                    FROM users u
                    LEFT JOIN artworks a ON u.id = a.user_id AND a.is_published = 1
                    GROUP BY u.id
                    ORDER BY artworks_count DESC
                    LIMIT 8";

$top_artists = db_fetch_all($top_artists_sql);

// Подключаем шапку
require_once ROOT_PATH . '/includes/header.php';
?>

<div class="container">
    <!-- Приветственная секция -->
    <div class="hero-section">
        <div class="hero-content">
            <h1 class="hero-title">Добро пожаловать на ArtPlatform</h1>
            <p class="hero-description">
                Платформа для цифровых художников. Показывайте свои работы, находите вдохновение 
                и общайтесь с творческим сообществом.
            </p>
            <div class="hero-actions">
                <?php if (!is_logged_in()): ?>
                <a href="<?php echo BASE_URL; ?>/pages/auth/register.php" class="btn btn-primary btn-lg">
                    Присоединиться к сообществу
                </a>
                <?php else: ?>
                <a href="<?php echo BASE_URL; ?>/pages/artwork/upload.php" class="btn btn-primary btn-lg">
                    🖼️ Загрузить работу
                </a>
                <?php endif; ?>
                <a href="#trending" class="btn btn-outline btn-lg">
                    🔥 Тренды
                </a>
            </div>
        </div>
        <div class="hero-image">
            <!-- Можно добавить SVG или изображение -->
            <div class="hero-illustration">🎨✨</div>
        </div>
    </div>

    <!-- Популярные работы -->
    <?php if (!empty($popular_artworks)): ?>
    <section class="section trending-section" id="trending">
        <div class="section-header">
            <h2 class="section-title">🔥 Популярные работы</h2>
            <a href="<?php echo BASE_URL; ?>/pages/feed/?sort=popular" class="section-link">
                Все популярные →
            </a>
        </div>
        
        <div class="artworks-grid trending-grid">
            <?php foreach ($popular_artworks as $artwork): ?>
            <div class="artwork-card trending-card">
                <a href="<?php echo BASE_URL; ?>/pages/artwork/view.php?id=<?php echo $artwork['id']; ?>" class="artwork-link">
                    <div class="artwork-image">
                        <img src="<?php echo UPLOADS_URL . '/' . $artwork['image_url']; ?>" 
                             alt="<?php echo htmlspecialchars($artwork['title']); ?>"
                             loading="lazy">
                    </div>
                    <div class="artwork-info">
                        <h3 class="artwork-title"><?php echo htmlspecialchars($artwork['title']); ?></h3>
                        <div class="artwork-meta">
                            <span class="artist">
                                <img src="<?php echo UPLOADS_URL . '/' . $artwork['avatar']; ?>" 
                                     alt="<?php echo htmlspecialchars($artwork['username']); ?>"
                                     class="artist-avatar">
                                <?php echo htmlspecialchars($artwork['username']); ?>
                            </span>
                            <span class="likes">❤️ <?php echo $artwork['likes_count']; ?></span>
                        </div>
                    </div>
                </a>
            </div>
            <?php endforeach; ?>
        </div>
    </section>
    <?php endif; ?>

    <!-- Основная лента работ -->
    <section class="section feed-section">
        <div class="section-header">
            <h2 class="section-title">📝 Последние работы</h2>
            <div class="feed-filters">
                <select class="filter-select" onchange="window.location.href = this.value">
                    <option value="<?php echo BASE_URL; ?>/pages/feed/?sort=newest">Сначала новые</option>
                    <option value="<?php echo BASE_URL; ?>/pages/feed/?sort=popular">По популярности</option>
                    <option value="<?php echo BASE_URL; ?>/pages/feed/?sort=trending">В тренде</option>
                </select>
            </div>
        </div>
        
        <?php if (empty($artworks)): ?>
        <div class="empty-state">
            <div class="empty-icon">🎨</div>
            <h3>Пока нет работ</h3>
            <p>Будьте первым, кто загрузит свою работу!</p>
            <a href="<?php echo BASE_URL; ?>/pages/artwork/upload.php" class="btn btn-primary">
                Загрузить работу
            </a>
        </div>
        <?php else: ?>
        <div class="artworks-grid">
            <?php foreach ($artworks as $artwork): ?>
            <div class="artwork-card">
                <a href="<?php echo BASE_URL; ?>/pages/artwork/view.php?id=<?php echo $artwork['id']; ?>" class="artwork-link">
                    <div class="artwork-image">
                        <img src="<?php echo UPLOADS_URL . '/' . $artwork['image_url']; ?>" 
                             alt="<?php echo htmlspecialchars($artwork['title']); ?>"
                             loading="lazy">
                        <?php if ($artwork['subscription_tier'] != 'free'): ?>
                        <div class="premium-badge" title="Премиум художник">
                            ⭐
                        </div>
                        <?php endif; ?>
                    </div>
                    <div class="artwork-info">
                        <h3 class="artwork-title"><?php echo htmlspecialchars($artwork['title']); ?></h3>
                        <p class="artwork-description"><?php 
                            echo mb_strlen($artwork['description']) > 100 
                                ? mb_substr($artwork['description'], 0, 100) . '...' 
                                : $artwork['description']; 
                        ?></p>
                        <div class="artwork-meta">
                            <div class="artist-info">
                                <img src="<?php echo UPLOADS_URL . '/' . $artwork['avatar']; ?>" 
                                     alt="<?php echo htmlspecialchars($artwork['username']); ?>"
                                     class="artist-avatar">
                                <span class="artist-name"><?php echo htmlspecialchars($artwork['username']); ?></span>
                            </div>
                            <div class="artwork-stats">
                                <span class="stat likes" title="Лайки">
                                    ❤️ <?php echo $artwork['likes_count']; ?>
                                </span>
                                <span class="stat comments" title="Комментарии">
                                    💬 <?php echo $artwork['comments_count']; ?>
                                </span>
                                <span class="stat views" title="Просмотры">
                                    👁️ <?php echo $artwork['views']; ?>
                                </span>
                            </div>
                        </div>
                        <?php if ($artwork['price'] > 0): ?>
                        <div class="artwork-price">
                            💰 <?php echo number_format($artwork['price'], 2); ?> ₽
                        </div>
                        <?php endif; ?>
                    </div>
                </a>
            </div>
            <?php endforeach; ?>
        </div>
        
        <!-- Пагинация -->
        <?php if ($total_pages > 1): ?>
        <div class="pagination">
            <?php if ($page > 1): ?>
            <a href="?page=<?php echo $page - 1; ?>" class="pagination-link prev">
                ← Назад
            </a>
            <?php endif; ?>
            
            <div class="pagination-numbers">
                <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                    <?php if ($i == $page): ?>
                    <span class="pagination-number active"><?php echo $i; ?></span>
                    <?php else: ?>
                    <a href="?page=<?php echo $i; ?>" class="pagination-number"><?php echo $i; ?></a>
                    <?php endif; ?>
                <?php endfor; ?>
            </div>
            
            <?php if ($page < $total_pages): ?>
            <a href="?page=<?php echo $page + 1; ?>" class="pagination-link next">
                Вперед →
            </a>
            <?php endif; ?>
        </div>
        <?php endif; ?>
        <?php endif; ?>
    </section>

    <!-- Топ художников -->
    <?php if (!empty($top_artists)): ?>
    <section class="section artists-section">
        <div class="section-header">
            <h2 class="section-title">👑 Топ художников</h2>
            <a href="#" class="section-link">Все художники →</a>
        </div>
        
        <div class="artists-grid">
            <?php foreach ($top_artists as $artist): ?>
            <div class="artist-card">
                <a href="<?php echo BASE_URL; ?>/pages/profile/?id=<?php echo $artist['id']; ?>" class="artist-link">
                    <div class="artist-avatar-wrapper">
                        <img src="<?php echo UPLOADS_URL . '/' . $artist['avatar']; ?>" 
                             alt="<?php echo htmlspecialchars($artist['username']); ?>"
                             class="artist-avatar-large">
                        <?php if ($artist['subscription_tier'] != 'free'): ?>
                        <div class="artist-badge">⭐</div>
                        <?php endif; ?>
                    </div>
                    <div class="artist-info">
                        <h3 class="artist-name"><?php echo htmlspecialchars($artist['username']); ?></h3>
                        <p class="artist-bio"><?php 
                            echo $artist['bio'] 
                                ? (mb_strlen($artist['bio']) > 60 
                                    ? mb_substr($artist['bio'], 0, 60) . '...' 
                                    : $artist['bio'])
                                : 'Художник на ArtPlatform'; 
                        ?></p>
                        <div class="artist-stats">
                            <span class="stat">🖼️ <?php echo $artist['artworks_count']; ?> работ</span>
                        </div>
                    </div>
                </a>
            </div>
            <?php endforeach; ?>
        </div>
    </section>
    <?php endif; ?>

    <!-- Призыв к действию -->
    <section class="cta-section">
        <div class="cta-content">
            <h2 class="cta-title">Готовы показать свои работы миру?</h2>
            <p class="cta-description">
                Присоединяйтесь к тысячам художников, которые уже делятся своим творчеством на ArtPlatform.
            </p>
            <div class="cta-actions">
                <?php if (!is_logged_in()): ?>
                <a href="<?php echo BASE_URL; ?>/pages/auth/register.php" class="btn btn-primary btn-lg">
                    Создать аккаунт
                </a>
                <?php else: ?>
                <a href="<?php echo BASE_URL; ?>/pages/subscription/" class="btn btn-premium btn-lg">
                    ⭐ Получить Premium
                </a>
                <?php endif; ?>
                <a href="<?php echo BASE_URL; ?>/pages/feed/" class="btn btn-outline btn-lg">
                    Смотреть больше работ
                </a>
            </div>
        </div>
    </section>
</div>

<?php
// Подключаем подвал
require_once ROOT_PATH . '/includes/footer.php';
?>