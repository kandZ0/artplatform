<?php
$page_title = "Профиль пользователя | ArtPlatform";
require_once __DIR__ . '/../../config/constants.php';
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/session.php';
require_once __DIR__ . '/../../includes/subscription.php';

$profile_id = isset($_GET['id']) ? (int)$_GET['id'] : (is_logged_in() ? get_user_id() : null);

if (!$profile_id) {
    set_flash_message('error', 'Профиль не найден');
    header('Location: ' . BASE_URL);
    exit;
}

$sql = "SELECT u.*, 
               COUNT(DISTINCT a.id) as artworks_count,
               COUNT(DISTINCT l.id) as likes_count,
               COUNT(DISTINCT f.id) as followers_count
        FROM users u
        LEFT JOIN artworks a ON u.id = a.user_id AND a.is_published = 1
        LEFT JOIN likes l ON u.id = l.user_id
        LEFT JOIN follows f ON u.id = f.following_id
        WHERE u.id = ?
        GROUP BY u.id";

$user = db_fetch_one($sql, [$profile_id], 'i');

if (!$user) {
    set_flash_message('error', 'Пользователь не найден');
    header('Location: ' . BASE_URL);
    exit;
}

$active_items_sql = "SELECT si.* 
                     FROM user_items ui
                     JOIN shop_items si ON ui.item_id = si.id
                     WHERE ui.user_id = ? AND ui.is_active = 1";
$active_items = db_fetch_all($active_items_sql, [$profile_id], 'i');

$active_items_by_type = [];
foreach ($active_items as $item) {
    $active_items_by_type[$item['type']] = $item;
}

$artworks_sql = "SELECT a.*, 
                        COUNT(DISTINCT l.id) as likes_count,
                        COUNT(DISTINCT c.id) as comments_count
                 FROM artworks a
                 LEFT JOIN likes l ON a.id = l.artwork_id
                 LEFT JOIN comments c ON a.id = c.artwork_id
                 WHERE a.user_id = ? AND a.is_published = 1
                 GROUP BY a.id
                 ORDER BY a.created_at DESC
                 LIMIT 9";

$artworks = db_fetch_all($artworks_sql, [$profile_id], 'i');
$is_owner = is_logged_in() && get_user_id() == $profile_id;
$has_premium_subscription = has_premium_subscription($user);
$has_pro_subscription = has_pro_subscription($user);

$profile_classes = [];
if ($has_premium_subscription || $has_pro_subscription) {
    if (isset($active_items_by_type['profile_theme'])) {
        $profile_classes[] = 'theme-' . $active_items_by_type['profile_theme']['id'];
    }
    if (isset($active_items_by_type['particles']) && $has_pro_subscription) {
        $profile_classes[] = 'particles-enabled';
    }
}

$body_class = 'page-profile';
if (isset($active_items_by_type['particles']) && $has_pro_subscription) {
    $body_class .= ' has-particles';
}

require_once ROOT_PATH . '/includes/header.php';

if (isset($active_items_by_type['particles']) && $has_pro_subscription) {
    echo '<script src="https://cdn.jsdelivr.net/particles.js/2.0.0/particles.min.js"></script>';
}
?>

<div class="profile-container <?php echo implode(' ', $profile_classes); ?>">
    <div class="profile-banner">
        <?php 
        $banner_ext = pathinfo($user['banner'], PATHINFO_EXTENSION);
        $is_animated_banner = in_array(strtolower($banner_ext), ['gif', 'webp']) && 
                             ($has_premium_subscription || $has_pro_subscription) &&
                             isset($active_items_by_type['animated_banner']);
        ?>
        <img src="<?php echo UPLOADS_URL . '/' . $user['banner']; ?>" 
             alt="Баннер <?php echo htmlspecialchars($user['username']); ?>"
             class="banner-image <?php echo $is_animated_banner ? 'animated' : ''; ?>">
        
        <div class="banner-overlay"></div>
        
        <?php if ($is_owner): ?>
        <div class="profile-actions">
            <a href="<?php echo BASE_URL; ?>/pages/profile/edit.php" class="btn btn-outline">
                <span class="btn-icon">✏️</span> Редактировать
            </a>
            <a href="<?php echo BASE_URL; ?>/pages/profile/customization.php" class="btn btn-premium">
                <span class="btn-icon">🎨</span> Оформление
            </a>
            <a href="<?php echo BASE_URL; ?>/pages/artwork/upload.php" class="btn btn-primary">
                <span class="btn-icon">🖼️</span> Загрузить работу
            </a>
        </div>
        <?php endif; ?>
    </div>

    <div class="container">
        <div class="profile-info">
            <div class="avatar-container">
                <?php 
                $avatar_ext = pathinfo($user['avatar'], PATHINFO_EXTENSION);
                $is_animated_avatar = in_array(strtolower($avatar_ext), ['gif', 'webp']) && 
                                     ($has_premium_subscription || $has_pro_subscription) &&
                                     isset($active_items_by_type['animated_avatar']);
                
                $avatar_frame = isset($active_items_by_type['avatar_frame']) ? 
                    $active_items_by_type['avatar_frame']['preview_image'] : null;
                ?>
                
                <div class="avatar-wrapper">
                    <?php if ($avatar_frame): ?>
                    <img src="<?php echo UPLOADS_URL . '/' . $avatar_frame; ?>" 
                         alt="Рамка аватара" 
                         class="avatar-frame">
                    <?php endif; ?>
                    
                    <img src="<?php echo UPLOADS_URL . '/' . $user['avatar']; ?>" 
                         alt="<?php echo htmlspecialchars($user['username']); ?>"
                         class="profile-avatar <?php echo $is_animated_avatar ? 'animated' : ''; ?>">
                </div>
                
                <?php if ($user['subscription_tier'] != 'free'): ?>
                <div class="subscription-badge tier-<?php echo $user['subscription_tier']; ?>">
                    <?php if ($user['subscription_tier'] == 'pro'): ?>
                    ⭐ PRO
                    <?php elseif ($user['subscription_tier'] == 'premium'): ?>
                    ✨ PREMIUM
                    <?php endif; ?>
                </div>
                <?php endif; ?>
            </div>

            <div class="profile-details">
                <div class="profile-header">
                    <h1 class="profile-username">
                        <?php echo htmlspecialchars($user['username']); ?>
                        <?php if ($user['subscription_tier'] == 'pro'): ?>
                        <span class="verified-badge" title="Проверенный художник">✓</span>
                        <?php endif; ?>
                    </h1>
                    
                    <div class="profile-meta">
                        <?php if ($user['subscription_tier'] != 'free'): ?>
                        <span class="meta-item subscription-info">
                            <span class="meta-icon">⭐</span>
                            <?php echo ucfirst($user['subscription_tier']); ?> подписка
                            <?php if ($user['subscription_ends_at']): ?>
                            · До <?php echo date('d.m.Y', strtotime($user['subscription_ends_at'])); ?>
                            <?php endif; ?>
                        </span>
                        <?php endif; ?>
                        
                        <span class="meta-item">
                            <span class="meta-icon">📅</span>
                            На платформе с <?php echo date('d.m.Y', strtotime($user['created_at'])); ?>
                        </span>
                    </div>
                </div>

                <div class="profile-stats">
                    <div class="stat-item">
                        <span class="stat-number"><?php echo number_format($user['artworks_count']); ?></span>
                        <span class="stat-label">Работ</span>
                    </div>
                    <div class="stat-item">
                        <span class="stat-number"><?php echo number_format($user['likes_count']); ?></span>
                        <span class="stat-label">Лайков</span>
                    </div>
                    <div class="stat-item">
                        <span class="stat-number"><?php echo number_format($user['followers_count']); ?></span>
                        <span class="stat-label">Подписчиков</span>
                    </div>
                    <?php if ($user['balance'] > 0): ?>
                    <div class="stat-item">
                        <span class="stat-number"><?php echo number_format($user['balance'], 2); ?></span>
                        <span class="stat-label">Баланс</span>
                    </div>
                    <?php endif; ?>
                </div>

                <?php if (!empty($user['bio'])): ?>
                <div class="profile-bio">
                    <h3>О художнике</h3>
                    <p><?php echo nl2br(htmlspecialchars($user['bio'])); ?></p>
                </div>
                <?php endif; ?>

                <div class="profile-actions-mobile">
                    <?php if ($is_owner): ?>
                    <a href="<?php echo BASE_URL; ?>/pages/profile/edit.php" class="btn btn-outline btn-sm">
                        ✏️ Редактировать
                    </a>
                    <a href="<?php echo BASE_URL; ?>/pages/profile/customization.php" class="btn btn-premium btn-sm">
                        🎨 Оформление
                    </a>
                    <?php else: ?>
                    <button class="btn btn-primary btn-sm follow-btn" data-user-id="<?php echo $user['id']; ?>">
                        <span class="follow-text">Подписаться</span>
                        <span class="following-text" style="display: none;">✓ Подписки</span>
                    </button>
                    <a href="<?php echo BASE_URL; ?>/pages/messages/chat.php?user_id=<?php echo $user['id']; ?>" 
                       class="btn btn-outline btn-sm">
                        💬 Написать
                    </a>
                    <?php if (is_admin()): ?>
                    <a href="<?php echo BASE_URL; ?>/pages/admin/users.php?action=edit&id=<?php echo $user['id']; ?>" 
                       class="btn btn-danger btn-sm">
                        ⚙️ Админ
                    </a>
                    <?php endif; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <?php if (!empty($active_items)): ?>
        <div class="active-items-section">
            <h2>Активное оформление</h2>
            <div class="active-items-grid">
                <?php foreach ($active_items as $item): ?>
                <div class="active-item-card">
                    <div class="item-icon">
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
                    <div class="item-info">
                        <h4><?php echo htmlspecialchars($item['title']); ?></h4>
                        <span class="item-type"><?php echo ITEM_TYPES[$item['type']]; ?></span>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>

        <div class="profile-works-section">
            <div class="section-header">
                <h2>Последние работы</h2>
                <a href="<?php echo BASE_URL; ?>/pages/profile/portfolio.php?id=<?php echo $user['id']; ?>" 
                   class="section-link">
                    Все работы →
                </a>
            </div>
            
            <?php if (empty($artworks)): ?>
            <div class="empty-state">
                <div class="empty-icon">🖼️</div>
                <h3>Пока нет работ</h3>
                <p><?php echo $is_owner ? 'Загрузите свою первую работу!' : 'У этого пользователя пока нет работ'; ?></p>
                <?php if ($is_owner): ?>
                <a href="<?php echo BASE_URL; ?>/pages/artwork/upload.php" class="btn btn-primary">
                    Загрузить работу
                </a>
                <?php endif; ?>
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
                        </div>
                        <div class="artwork-info">
                            <h3 class="artwork-title"><?php echo htmlspecialchars($artwork['title']); ?></h3>
                            <div class="artwork-meta">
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
                        </div>
                    </a>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </div>

        <?php if ($is_owner): ?>
        <div class="owner-sections">
            <div class="section-row">
                <div class="owner-section">
                    <h3>🛒 Магазин оформления</h3>
                    <p>Купите уникальное оформление для вашего профиля</p>
                    <a href="<?php echo BASE_URL; ?>/pages/shop/" class="btn btn-outline btn-full">
                        Посмотреть товары
                    </a>
                </div>
                
                <div class="owner-section">
                    <h3>⭐ Подписка</h3>
                    <p>Получите доступ к эксклюзивным возможностям</p>
                    <a href="<?php echo BASE_URL; ?>/pages/subscription/" class="btn btn-premium btn-full">
                        <?php echo $user['subscription_tier'] == 'free' ? 'Получить подписку' : 'Управлять подпиской'; ?>
                    </a>
                </div>
                
                <div class="owner-section">
                    <h3>🎁 Инвентарь</h3>
                    <p>Управляйте купленными предметами</p>
                    <a href="<?php echo BASE_URL; ?>/pages/shop/inventory.php" class="btn btn-outline btn-full">
                        Мои предметы
                    </a>
                </div>
            </div>
        </div>
        <?php endif; ?>
    </div>
</div>

<?php if (isset($active_items_by_type['particles']) && $has_pro_subscription): ?>
<script>
document.addEventListener('DOMContentLoaded', function() {
    if (typeof particlesJS !== 'undefined') {
        particlesJS('particles-js', {
            particles: {
                number: { value: 80, density: { enable: true, value_area: 800 } },
                color: { value: "#ffffff" },
                shape: { type: "circle" },
                opacity: { value: 0.5, random: true },
                size: { value: 3, random: true },
                line_linked: {
                    enable: true,
                    distance: 150,
                    color: "#ffffff",
                    opacity: 0.4,
                    width: 1
                },
                move: {
                    enable: true,
                    speed: 2,
                    direction: "none",
                    random: true,
                    straight: false,
                    out_mode: "out",
                    bounce: false
                }
            },
            interactivity: {
                detect_on: "canvas",
                events: {
                    onhover: { enable: true, mode: "repulse" },
                    onclick: { enable: true, mode: "push" }
                }
            },
            retina_detect: true
        });
    }
});
</script>
<?php endif; ?>

<?php require_once ROOT_PATH . '/includes/footer.php'; ?>