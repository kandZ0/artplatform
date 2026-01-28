<?php
$page_title = "Вход в ArtPlatform";
require_once __DIR__ . '/../../config/constants.php';
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/session.php';

// Если пользователь уже авторизован, перенаправляем на главную
if (is_logged_in()) {
    header('Location: ' . BASE_URL);
    exit;
}

// Обработка формы входа
$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    
    // Валидация
    if (empty($username) || empty($password)) {
        $error = 'Заполните все поля';
    } else {
        // Ищем пользователя по username или email
        $sql = "SELECT id, username, email, password_hash, role, subscription_tier, 
                       subscription_ends_at, avatar, banner 
                FROM users 
                WHERE username = ? OR email = ?";
        $user = db_fetch_one($sql, [$username, $username], 'ss');
        
        if ($user && password_verify($password, $user['password_hash'])) {
            // Устанавливаем сессию
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['user_role'] = $user['role'];
            $_SESSION['subscription_tier'] = $user['subscription_tier'];
            $_SESSION['subscription_ends_at'] = $user['subscription_ends_at'];
            $_SESSION['avatar'] = $user['avatar'];
            
            // Перенаправляем на предыдущую страницу или на главную
            $redirect_url = $_SESSION['redirect_url'] ?? BASE_URL;
            unset($_SESSION['redirect_url']);
            
            set_flash_message('success', 'Добро пожаловать, ' . htmlspecialchars($user['username']) . '!');
            header('Location: ' . $redirect_url);
            exit;
        } else {
            $error = 'Неверное имя пользователя или пароль';
        }
    }
}

require_once ROOT_PATH . '/includes/header.php';
?>

<div class="container">
    <div class="auth-form">
        <h1 class="form-title">Вход в ArtPlatform</h1>
        
        <?php if ($error): ?>
        <div class="alert alert-error">
            <?php echo htmlspecialchars($error); ?>
        </div>
        <?php endif; ?>
        
        <?php if ($success): ?>
        <div class="alert alert-success">
            <?php echo htmlspecialchars($success); ?>
        </div>
        <?php endif; ?>
        
        <form method="POST" action="" class="auth-form-content">
            <div class="form-group">
                <label for="username">Имя пользователя или Email</label>
                <input type="text" 
                       id="username" 
                       name="username" 
                       class="form-control" 
                       value="<?php echo htmlspecialchars($_POST['username'] ?? ''); ?>" 
                       required>
            </div>
            
            <div class="form-group">
                <label for="password">Пароль</label>
                <input type="password" 
                       id="password" 
                       name="password" 
                       class="form-control" 
                       required>
            </div>
            
            <div class="form-group form-check">
                <input type="checkbox" id="remember" name="remember" value="1">
                <label for="remember">Запомнить меня</label>
            </div>
            
            <button type="submit" class="btn btn-primary btn-full">Войти</button>
        </form>
        
        <div class="form-footer">
            <p>Нет аккаунта? <a href="<?php echo BASE_URL; ?>/pages/auth/register.php">Зарегистрируйтесь</a></p>
            <p><a href="#">Забыли пароль?</a></p>
        </div>
    </div>
</div>

<?php require_once ROOT_PATH . '/includes/footer.php'; ?>