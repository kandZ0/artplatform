<?php
$page_title = "Регистрация | ArtPlatform";
require_once __DIR__ . '/../../config/constants.php';
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/session.php';

// Если пользователь уже авторизован, перенаправляем на главную
if (is_logged_in()) {
    header('Location: ' . BASE_URL);
    exit;
}

// Обработка формы регистрации
$errors = [];
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $password_confirm = $_POST['password_confirm'] ?? '';
    
    // Валидация
    if (empty($username)) {
        $errors['username'] = 'Введите имя пользователя';
    } elseif (strlen($username) < 3 || strlen($username) > 50) {
        $errors['username'] = 'Имя пользователя должно быть от 3 до 50 символов';
    } elseif (!preg_match('/^[a-zA-Z0-9_]+$/', $username)) {
        $errors['username'] = 'Имя пользователя может содержать только буквы, цифры и подчеркивания';
    }
    
    if (empty($email)) {
        $errors['email'] = 'Введите email';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = 'Введите корректный email';
    }
    
    if (empty($password)) {
        $errors['password'] = 'Введите пароль';
    } elseif (strlen($password) < 8) {
        $errors['password'] = 'Пароль должен быть не менее 8 символов';
    }
    
    if ($password !== $password_confirm) {
        $errors['password_confirm'] = 'Пароли не совпадают';
    }
    
    // Проверка на уникальность
    if (empty($errors)) {
        $check_sql = "SELECT id FROM users WHERE username = ? OR email = ?";
        $existing = db_fetch_one($check_sql, [$username, $email], 'ss');
        
        if ($existing) {
            $errors['general'] = 'Пользователь с таким именем или email уже существует';
        }
    }
    
    // Создание пользователя
    if (empty($errors)) {
        $password_hash = password_hash($password, PASSWORD_DEFAULT);
        $avatar = 'uploads/avatars/static/default.png';
        $banner = 'uploads/banners/static/default.png';
        
        $sql = "INSERT INTO users (username, email, password_hash, avatar, banner) 
                VALUES (?, ?, ?, ?, ?)";
        
        $stmt = db_query($sql, [
            $username, 
            $email, 
            $password_hash, 
            $avatar, 
            $banner
        ], 'sssss');
        
        if ($stmt) {
            $user_id = $stmt->insert_id;
            
            // Автоматически входим
            $_SESSION['user_id'] = $user_id;
            $_SESSION['username'] = $username;
            $_SESSION['user_role'] = 'user';
            $_SESSION['subscription_tier'] = 'free';
            $_SESSION['avatar'] = $avatar;
            
            set_flash_message('success', 'Добро пожаловать на ArtPlatform! Ваш аккаунт успешно создан.');
            header('Location: ' . BASE_URL);
            exit;
        } else {
            $errors['general'] = 'Ошибка при создании аккаунта. Попробуйте еще раз.';
        }
    }
}

require_once ROOT_PATH . '/includes/header.php';
?>

<div class="container">
    <div class="auth-form">
        <h1 class="form-title">Регистрация в ArtPlatform</h1>
        
        <?php if (!empty($errors['general'])): ?>
        <div class="alert alert-error">
            <?php echo htmlspecialchars($errors['general']); ?>
        </div>
        <?php endif; ?>
        
        <form method="POST" action="" class="auth-form-content" data-validate>
            <div class="form-group">
                <label for="username">Имя пользователя *</label>
                <input type="text" 
                       id="username" 
                       name="username" 
                       class="form-control <?php echo isset($errors['username']) ? 'error' : ''; ?>" 
                       value="<?php echo htmlspecialchars($_POST['username'] ?? ''); ?>" 
                       required
                       minlength="3"
                       maxlength="50"
                       pattern="[a-zA-Z0-9_]+">
                <?php if (isset($errors['username'])): ?>
                <div class="form-error show"><?php echo htmlspecialchars($errors['username']); ?></div>
                <?php endif; ?>
                <small class="form-text">Только буквы, цифры и подчеркивания (3-50 символов)</small>
            </div>
            
            <div class="form-group">
                <label for="email">Email *</label>
                <input type="email" 
                       id="email" 
                       name="email" 
                       class="form-control <?php echo isset($errors['email']) ? 'error' : ''; ?>" 
                       value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>" 
                       required>
                <?php if (isset($errors['email'])): ?>
                <div class="form-error show"><?php echo htmlspecialchars($errors['email']); ?></div>
                <?php endif; ?>
            </div>
            
            <div class="form-group">
                <label for="password">Пароль *</label>
                <input type="password" 
                       id="password" 
                       name="password" 
                       class="form-control <?php echo isset($errors['password']) ? 'error' : ''; ?>" 
                       required
                       minlength="8">
                <?php if (isset($errors['password'])): ?>
                <div class="form-error show"><?php echo htmlspecialchars($errors['password']); ?></div>
                <?php endif; ?>
                <div class="password-strength"></div>
                <small class="form-text">Минимум 8 символов</small>
            </div>
            
            <div class="form-group">
                <label for="password_confirm">Подтверждение пароля *</label>
                <input type="password" 
                       id="password_confirm" 
                       name="password_confirm" 
                       class="form-control <?php echo isset($errors['password_confirm']) ? 'error' : ''; ?>" 
                       required
                       data-confirm="password">
                <?php if (isset($errors['password_confirm'])): ?>
                <div class="form-error show"><?php echo htmlspecialchars($errors['password_confirm']); ?></div>
                <?php endif; ?>
            </div>
            
            <div class="form-group form-check">
                <input type="checkbox" 
                       id="terms" 
                       name="terms" 
                       value="1" 
                       required>
                <label for="terms">
                    Я соглашаюсь с <a href="#" target="_blank">Условиями использования</a> 
                    и <a href="#" target="_blank">Политикой конфиденциальности</a>
                </label>
            </div>
            
            <button type="submit" class="btn btn-primary btn-full">Зарегистрироваться</button>
        </form>
        
        <div class="form-footer">
            <p>Уже есть аккаунт? <a href="<?php echo BASE_URL; ?>/pages/auth/login.php">Войдите</a></p>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Password strength indicator
    const passwordInput = document.getElementById('password');
    const strengthIndicator = document.querySelector('.password-strength');
    
    if (passwordInput && strengthIndicator) {
        passwordInput.addEventListener('input', function() {
            const password = this.value;
            let strength = 0;
            
            // Length check
            if (password.length >= 8) strength++;
            // Uppercase check
            if (/[A-Z]/.test(password)) strength++;
            // Lowercase check
            if (/[a-z]/.test(password)) strength++;
            // Number check
            if (/[0-9]/.test(password)) strength++;
            // Special character check
            if (/[^A-Za-z0-9]/.test(password)) strength++;
            
            strength = Math.min(strength, 4);
            
            const colors = ['#f44336', '#ff9800', '#ffeb3b', '#4caf50', '#2e7d32'];
            const texts = ['Очень слабый', 'Слабый', 'Средний', 'Сильный', 'Очень сильный'];
            
            strengthIndicator.textContent = texts[strength];
            strengthIndicator.style.color = colors[strength];
            strengthIndicator.style.fontWeight = 'bold';
        });
    }
});
</script>

<?php require_once ROOT_PATH . '/includes/footer.php'; ?>