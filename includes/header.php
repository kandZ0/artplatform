<?php
require_once ROOT_PATH . '/includes/session.php';
require_once ROOT_PATH . '/includes/db.php';

$current_user = null;
if (is_logged_in()) {
    $user_id = get_user_id();
    $sql = "SELECT id, username, avatar, subscription_tier FROM users WHERE id = ?";
    $current_user = db_fetch_one($sql, [$user_id], 'i');
}

$flash_messages = get_flash_messages();
$current_page = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo SITE_NAME . (isset($page_title) ? " | $page_title" : ''); ?></title>
    
    <link rel="stylesheet" href="<?php echo CSS_URL; ?>/main.css">
    <link rel="icon" type="image/x-icon" href="<?php echo IMAGES_URL; ?>/favicon.ico">
    
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Montserrat:wght@700&display=swap" rel="stylesheet">
    
    <script src="<?php echo JS_URL; ?>/js/main.js" defer></script>
</head>
<body class="<?php echo $body_class ?? ''; ?>">
    <?php if (!empty($flash_messages)): ?>
    <div class="flash-messages">
        <?php foreach ($flash_messages as $message): ?>
        <div class="flash-message flash-<?php echo htmlspecialchars($message['type']); ?>">
            <?php echo htmlspecialchars($message['message']); ?>
            <button class="flash-close">&times;</button>
        </div>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>

    <nav class="navbar">
        <div class="container">
            <a href="<?php echo BASE_URL; ?>" class="navbar-brand">
                <span class="logo-icon">🎨</span>
                <span class="logo-text"><?php echo SITE_NAME; ?></span>
            </a>

            <div class="navbar-search">
                <form action="<?php echo BASE_URL; ?>/pages/feed/" method="get">
                    <input type="text" name="q" placeholder="Поиск работ, художников..." class="search-input">
                    <button type="submit" class="search-button">
                        <span class="search-icon">🔍</span>
                    </button>
                </form>
            </div>

            <ul class="navbar-nav">
                <li class="nav-item <?php echo $current_page == 'index.php' ? 'active' : ''; ?>">
                    <a href="<?php echo BASE_URL; ?>" class="nav-link">
                        <span class="nav-icon">🏠</span>
                        <span class="nav-text">Лента</span>
                    </a>
                </li>
                
                <li class="nav-item <?php echo strpos($_SERVER['REQUEST_URI'], '/pages/artwork/') !== false ? 'active' : ''; ?>">
                    <a href="<?php echo BASE_URL; ?>/pages/artwork/upload.php" class="nav-link">
                        <span class="nav-icon">🖼️</span>
                        <span class="nav-text">Загрузить работу</span>
                    </a>
                </li>
                
                <li class="nav-item <?php echo strpos($_SERVER['REQUEST_URI'], '/pages/shop/') !== false ? 'active' : ''; ?>">
                    <a href="<?php echo BASE_URL; ?>/pages/shop/" class="nav-link">
                        <span class="nav-icon">🛒</span>
                        <span class="nav-text">Магазин</span>
                    </a>
                </li>
                
                <?php if (is_logged_in()): ?>
                <li class="nav-item <?php echo strpos($_SERVER['REQUEST_URI'], '/pages/messages/') !== false ? 'active' : ''; ?>">
                    <a href="<?php echo BASE_URL; ?>/pages/messages/chat.php" class="nav-link">
                        <span class="nav-icon">💬</span>
                        <span class="nav-text">Сообщения</span>
                        <?php
                        $unread_sql = "SELECT COUNT(*) as count FROM messages WHERE receiver_id = ? AND is_read = 0";
                        $unread = db_fetch_one($unread_sql, [get_user_id()], 'i');
                        if ($unread && $unread['count'] > 0): ?>
                        <span class="badge"><?php echo $unread['count']; ?></span>
                        <?php endif; ?>
                    </a>
                </li>
                <?php endif; ?>
            </ul>

            <div class="navbar-user">
                <?php if (is_logged_in() && $current_user): ?>
                <div class="user-menu">
                    <a href="<?php echo BASE_URL; ?>/pages/profile/?id=<?php echo $current_user['id']; ?>" class="user-avatar">
                        <img src="<?php echo UPLOADS_URL . '/' . $current_user['avatar']; ?>" 
                             alt="<?php echo htmlspecialchars($current_user['username']); ?>"
                             class="avatar-img">
                        <?php if ($current_user['subscription_tier'] != 'free'): ?>
                        <span class="subscription-badge" title="<?php echo ucfirst($current_user['subscription_tier']); ?> подписка">
                            ⭐
                        </span>
                        <?php endif; ?>
                    </a>
                    
                    <div class="dropdown-menu">
                        <a href="<?php echo BASE_URL; ?>/pages/profile/?id=<?php echo $current_user['id']; ?>" class="dropdown-item">
                            <span class="dropdown-icon">👤</span> Мой профиль
                        </a>
                        <a href="<?php echo BASE_URL; ?>/pages/profile/portfolio.php" class="dropdown-item">
                            <span class="dropdown-icon">📁</span> Мои работы
                        </a>
                        <a href="<?php echo BASE_URL; ?>/pages/profile/customization.php" class="dropdown-item">
                            <span class="dropdown-icon">🎨</span> Оформление
                        </a>
                        <a href="<?php echo BASE_URL; ?>/pages/shop/inventory.php" class="dropdown-item">
                            <span class="dropdown-icon">🎁</span> Инвентарь
                        </a>
                        <a href="<?php echo BASE_URL; ?>/pages/subscription/" class="dropdown-item">
                            <span class="dropdown-icon">⭐</span> Подписка
                        </a>
                        
                        <?php if (is_admin()): ?>
                        <div class="dropdown-divider"></div>
                        <a href="<?php echo BASE_URL; ?>/pages/admin/users.php" class="dropdown-item">
                            <span class="dropdown-icon">⚙️</span> Админ-панель
                        </a>
                        <?php endif; ?>
                        
                        <div class="dropdown-divider"></div>
                        <a href="<?php echo BASE_URL; ?>/pages/auth/logout.php" class="dropdown-item">
                            <span class="dropdown-icon">🚪</span> Выйти
                        </a>
                    </div>
                </div>
                <?php else: ?>
                <div class="auth-buttons">
                    <a href="<?php echo BASE_URL; ?>/pages/auth/login.php" class="btn btn-outline">Войти</a>
                    <a href="<?php echo BASE_URL; ?>/pages/auth/register.php" class="btn btn-primary">Регистрация</a>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </nav>

    <main class="main-content">