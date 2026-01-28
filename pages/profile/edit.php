<?php
$page_title = "Редактирование профиля | ArtPlatform";
require_once __DIR__ . '/../../config/constants.php';
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/session.php';
require_once __DIR__ . '/../../includes/upload.php';

// Только для авторизованных пользователей
require_login();

$user_id = get_user_id();
$errors = [];
$success = '';

// Получаем текущие данные пользователя
$sql = "SELECT * FROM users WHERE id = ?";
$user = db_fetch_one($sql, [$user_id], 'i');

if (!$user) {
    set_flash_message('error', 'Пользователь не найден');
    header('Location: ' . BASE_URL);
    exit;
}

// Обработка формы
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $bio = trim($_POST['bio'] ?? '');
    $current_password = $_POST['current_password'] ?? '';
    $new_password = $_POST['new_password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    
    // Валидация имени пользователя
    if (empty($username)) {
        $errors['username'] = 'Введите имя пользователя';
    } elseif (strlen($username) < 3 || strlen($username) > 50) {
        $errors['username'] = 'Имя пользователя должно быть от 3 до 50 символов';
    } elseif ($username != $user['username']) {
        // Проверяем уникальность если имя изменилось
        $check_sql = "SELECT id FROM users WHERE username = ? AND id != ?";
        $existing = db_fetch_one($check_sql, [$username, $user_id], 'si');
        if ($existing) {
            $errors['username'] = 'Это имя пользователя уже занято';
        }
    }
    
    // Валидация email
    if (empty($email)) {
        $errors['email'] = 'Введите email';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = 'Введите корректный email';
    } elseif ($email != $user['email']) {
        // Проверяем уникальность если email изменился
        $check_sql = "SELECT id FROM users WHERE email = ? AND id != ?";
        $existing = db_fetch_one($check_sql, [$email, $user_id], 'si');
        if ($existing) {
            $errors['email'] = 'Этот email уже используется';
        }
    }
    
    // Валидация пароля
    if (!empty($new_password)) {
        if (empty($current_password)) {
            $errors['current_password'] = 'Введите текущий пароль';
        } elseif (!password_verify($current_password, $user['password_hash'])) {
            $errors['current_password'] = 'Неверный текущий пароль';
        }
        
        if (strlen($new_password) < 8) {
            $errors['new_password'] = 'Пароль должен быть не менее 8 символов';
        }
        
        if ($new_password !== $confirm_password) {
            $errors['confirm_password'] = 'Пароли не совпадают';
        }
    }
    
    // Обработка загрузки аватара
    $avatar = $user['avatar'];
    if (isset($_FILES['avatar']) && $_FILES['avatar']['error'] == UPLOAD_ERR_OK) {
        $upload_result = upload_avatar($_FILES['avatar'], $user_id);
        if ($upload_result['success']) {
            $avatar = $upload_result['path'];
            $_SESSION['avatar'] = $avatar;
        } else {
            $errors['avatar'] = $upload_result['error'];
        }
    }
    
    // Обработка загрузки баннера
    $banner = $user['banner'];
    if (isset($_FILES['banner']) && $_FILES['banner']['error'] == UPLOAD_ERR_OK) {
        $upload_result = upload_banner($_FILES['banner'], $user_id);
        if ($upload_result['success']) {
            $banner = $upload_result['path'];
        } else {
            $errors['banner'] = $upload_result['error'];
        }
    }
    
    // Обновляем данные если нет ошибок
    if (empty($errors)) {
        // Подготавливаем данные для обновления
        $update_data = [
            'username' => $username,
            'email' => $email,
            'bio' => $bio,
            'avatar' => $avatar,
            'banner' => $banner
        ];
        
        // Обновляем пароль если он был изменен
        if (!empty($new_password)) {
            $update_data['password_hash'] = password_hash($new_password, PASSWORD_DEFAULT);
        }
        
        // Формируем SQL запрос
        $sql = "UPDATE users SET ";
        $params = [];
        $types = '';
        
        foreach ($update_data as $field => $value) {
            $sql .= "$field = ?, ";
            $params[] = $value;
            $types .= 's';
        }
        
        $sql = rtrim($sql, ', ') . " WHERE id = ?";
        $params[] = $user_id;
        $types .= 'i';
        
        // Выполняем обновление
        $stmt = db_query($sql, $params, $types);
        
        if ($stmt) {
            // Обновляем данные в сессии
            $_SESSION['username'] = $username;
            
            set_flash_message('success', 'Профиль успешно обновлен!');
            header('Location: ' . BASE_URL . '/pages/profile/?id=' . $user_id);
            exit;
        } else {
            $errors['general'] = 'Ошибка при обновлении профиля';
        }
    }
}

require_once ROOT_PATH . '/includes/header.php';
?>

<div class="container">
    <div class="edit-profile-container">
        <h1 class="page-title">Редактирование профиля</h1>
        
        <?php if (!empty($errors['general'])): ?>
        <div class="alert alert-error">
            <?php echo htmlspecialchars($errors['general']); ?>
        </div>
        <?php endif; ?>
        
        <div class="edit-profile-grid">
            <!-- Форма редактирования -->
            <div class="edit-form-section">
                <form method="POST" action="" enctype="multipart/form-data" class="edit-form">
                    <!-- Основная информация -->
                    <div class="form-section">
                        <h3>Основная информация</h3>
                        
                        <div class="form-group">
                            <label for="username">Имя пользователя *</label>
                            <input type="text" 
                                   id="username" 
                                   name="username" 
                                   class="form-control <?php echo isset($errors['username']) ? 'error' : ''; ?>" 
                                   value="<?php echo htmlspecialchars($_POST['username'] ?? $user['username']); ?>" 
                                   required>
                            <?php if (isset($errors['username'])): ?>
                            <div class="form-error show"><?php echo htmlspecialchars($errors['username']); ?></div>
                            <?php endif; ?>
                        </div>
                        
                        <div class="form-group">
                            <label for="email">Email *</label>
                            <input type="email" 
                                   id="email" 
                                   name="email" 
                                   class="form-control <?php echo isset($errors['email']) ? 'error' : ''; ?>" 
                                   value="<?php echo htmlspecialchars($_POST['email'] ?? $user['email']); ?>" 
                                   required>
                            <?php if (isset($errors['email'])): ?>
                            <div class="form-error show"><?php echo htmlspecialchars($errors['email']); ?></div>
                            <?php endif; ?>
                        </div>
                        
                        <div class="form-group">
                            <label for="bio">Биография</label>
                            <textarea id="bio" 
                                      name="bio" 
                                      class="form-control" 
                                      rows="4" 
                                      placeholder="Расскажите о себе, своем стиле и интересах..."><?php echo htmlspecialchars($_POST['bio'] ?? $user['bio']); ?></textarea>
                            <small class="form-text">Максимум 500 символов</small>
                        </div>
                    </div>
                    
                    <!-- Аватар и баннер -->
                    <div class="form-section">
                        <h3>Изображения профиля</h3>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label>Аватар</label>
                                <div class="current-avatar">
                                    <img src="<?php echo UPLOADS_URL . '/' . $user['avatar']; ?>" 
                                         alt="Текущий аватар" 
                                         class="avatar-preview">
                                </div>
                                <input type="file" 
                                       id="avatar" 
                                       name="avatar" 
                                       class="form-control" 
                                       accept="image/*">
                                <?php if (isset($errors['avatar'])): ?>
                                <div class="form-error show"><?php echo htmlspecialchars($errors['avatar']); ?></div>
                                <?php endif; ?>
                                <small class="form-text">Рекомендуемый размер: 300×300px. Максимум 2MB.</small>
                            </div>
                            
                            <div class="form-group">
                                <label>Баннер профиля</label>
                                <div class="current-banner">
                                    <img src="<?php echo UPLOADS_URL . '/' . $user['banner']; ?>" 
                                         alt="Текущий баннер" 
                                         class="banner-preview">
                                </div>
                                <input type="file" 
                                       id="banner" 
                                       name="banner" 
                                       class="form-control" 
                                       accept="image/*">
                                <?php if (isset($errors['banner'])): ?>
                                <div class="form-error show"><?php echo htmlspecialchars($errors['banner']); ?></div>
                                <?php endif; ?>
                                <small class="form-text">Рекомендуемый размер: 1200×300px. Максимум 5MB.</small>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Смена пароля -->
                    <div class="form-section">
                        <h3>Смена пароля</h3>
                        <p class="form-help">Заполняйте только если хотите изменить пароль</p>
                        
                        <div class="form-group">
                            <label for="current_password">Текущий пароль</label>
                            <input type="password" 
                                   id="current_password" 
                                   name="current_password" 
                                   class="form-control <?php echo isset($errors['current_password']) ? 'error' : ''; ?>">
                            <?php if (isset($errors['current_password'])): ?>
                            <div class="form-error show"><?php echo htmlspecialchars($errors['current_password']); ?></div>
                            <?php endif; ?>
                        </div>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label for="new_password">Новый пароль</label>
                                <input type="password" 
                                       id="new_password" 
                                       name="new_password" 
                                       class="form-control <?php echo isset($errors['new_password']) ? 'error' : ''; ?>">
                                <?php if (isset($errors['new_password'])): ?>
                                <div class="form-error show"><?php echo htmlspecialchars($errors['new_password']); ?></div>
                                <?php endif; ?>
                            </div>
                            
                            <div class="form-group">
                                <label for="confirm_password">Подтверждение пароля</label>
                                <input type="password" 
                                       id="confirm_password" 
                                       name="confirm_password" 
                                       class="form-control <?php echo isset($errors['confirm_password']) ? 'error' : ''; ?>">
                                <?php if (isset($errors['confirm_password'])): ?>
                                <div class="form-error show"><?php echo htmlspecialchars($errors['confirm_password']); ?></div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Кнопки -->
                    <div class="form-actions">
                        <button type="submit" class="btn btn-primary">Сохранить изменения</button>
                        <a href="<?php echo BASE_URL . '/pages/profile/?id=' . $user_id; ?>" class="btn btn-outline">Отмена</a>
                    </div>
                </form>
            </div>
            
            <!-- Предпросмотр -->
            <div class="preview-section">
                <h3>Предпросмотр профиля</h3>
                <div class="profile-preview">
                    <div class="preview-banner">
                        <img src="<?php echo UPLOADS_URL . '/' . $user['banner']; ?>" 
                             alt="Баннер" 
                             id="banner-preview-img">
                    </div>
                    <div class="preview-info">
                        <div class="preview-avatar">
                            <img src="<?php echo UPLOADS_URL . '/' . $user['avatar']; ?>" 
                                 alt="Аватар" 
                                 id="avatar-preview-img">
                        </div>
                        <div class="preview-details">
                            <h4 id="username-preview"><?php echo htmlspecialchars($user['username']); ?></h4>
                            <p class="preview-bio" id="bio-preview"><?php echo nl2br(htmlspecialchars($user['bio'])); ?></p>
                        </div>
                    </div>
                </div>
                
                <!-- Статистика аккаунта -->
                <div class="account-stats">
                    <h4>Статистика аккаунта</h4>
                    <div class="stats-grid">
                        <?php
                        $artworks_count = db_fetch_one("SELECT COUNT(*) as count FROM artworks WHERE user_id = ?", [$user_id], 'i')['count'];
                        $likes_count = db_fetch_one("SELECT COUNT(*) as count FROM likes WHERE user_id = ?", [$user_id], 'i')['count'];
                        $comments_count = db_fetch_one("SELECT COUNT(*) as count FROM comments WHERE user_id = ?", [$user_id], 'i')['count'];
                        ?>
                        <div class="stat-item">
                            <span class="stat-number"><?php echo $artworks_count; ?></span>
                            <span class="stat-label">Работ</span>
                        </div>
                        <div class="stat-item">
                            <span class="stat-number"><?php echo $likes_count; ?></span>
                            <span class="stat-label">Лайков</span>
                        </div>
                        <div class="stat-item">
                            <span class="stat-number"><?php echo $comments_count; ?></span>
                            <span class="stat-label">Комментариев</span>
                        </div>
                        <div class="stat-item">
                            <span class="stat-number"><?php echo ucfirst($user['subscription_tier']); ?></span>
                            <span class="stat-label">Подписка</span>
                        </div>
                    </div>
                </div>
                
                <!-- Быстрые ссылки -->
                <div class="quick-links">
                    <h4>Быстрые ссылки</h4>
                    <ul class="links-list">
                        <li>
                            <a href="<?php echo BASE_URL; ?>/pages/profile/customization.php">
                                <span class="link-icon">🎨</span>
                                <span>Оформление профиля</span>
                            </a>
                        </li>
                        <li>
                            <a href="<?php echo BASE_URL; ?>/pages/shop/inventory.php">
                                <span class="link-icon">🎁</span>
                                <span>Мои предметы</span>
                            </a>
                        </li>
                        <li>
                            <a href="<?php echo BASE_URL; ?>/pages/subscription/">
                                <span class="link-icon">⭐</span>
                                <span>Управление подпиской</span>
                            </a>
                        </li>
                        <li>
                            <a href="<?php echo BASE_URL; ?>/pages/profile/portfolio.php">
                                <span class="link-icon">📁</span>
                                <span>Мои работы</span>
                            </a>
                        </li>
                        <li>
                            <a href="<?php echo BASE_URL; ?>/pages/messages/chat.php">
                                <span class="link-icon">💬</span>
                                <span>Сообщения</span>
                            </a>
                        </li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
.edit-profile-container {
    max-width: 1200px;
    margin: 0 auto;
    padding: 30px 20px;
}

.page-title {
    margin-bottom: 30px;
    color: #333;
}

.edit-profile-grid {
    display: grid;
    grid-template-columns: 2fr 1fr;
    gap: 40px;
}

@media (max-width: 992px) {
    .edit-profile-grid {
        grid-template-columns: 1fr;
    }
}

.form-section {
    margin-bottom: 40px;
    padding: 25px;
    background: white;
    border-radius: 12px;
    box-shadow: 0 2px 8px rgba(0,0,0,0.1);
}

.form-section h3 {
    margin-bottom: 20px;
    color: #333;
    font-size: 18px;
}

.form-row {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 20px;
}

@media (max-width: 768px) {
    .form-row {
        grid-template-columns: 1fr;
    }
}

.current-avatar, .current-banner {
    margin-bottom: 15px;
}

.avatar-preview {
    width: 100px;
    height: 100px;
    border-radius: 50%;
    object-fit: cover;
    border: 2px solid #eee;
}

.banner-preview {
    width: 100%;
    height: 100px;
    object-fit: cover;
    border-radius: 8px;
    border: 2px solid #eee;
}

.form-help {
    color: #666;
    margin-bottom: 20px;
    font-size: 14px;
}

.form-actions {
    display: flex;
    gap: 15px;
    margin-top: 30px;
}

/* Preview section */
.preview-section {
    position: sticky;
    top: 100px;
}

.profile-preview {
    background: white;
    border-radius: 12px;
    overflow: hidden;
    box-shadow: 0 4px 12px rgba(0,0,0,0.1);
    margin-bottom: 20px;
}

.preview-banner {
    height: 120px;
    overflow: hidden;
}

.preview-banner img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}

.preview-info {
    padding: 20px;
    display: flex;
    gap: 15px;
    align-items: flex-start;
}

.preview-avatar {
    width: 60px;
    height: 60px;
    border-radius: 50%;
    overflow: hidden;
    border: 3px solid white;
    margin-top: -30px;
    background: white;
}

.preview-avatar img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}

.preview-details {
    flex: 1;
}

.preview-details h4 {
    margin: 0 0 10px 0;
    color: #333;
}

.preview-bio {
    color: #666;
    font-size: 14px;
    line-height: 1.4;
    margin: 0;
}

/* Account stats */
.account-stats {
    background: white;
    border-radius: 12px;
    padding: 20px;
    margin-bottom: 20px;
    box-shadow: 0 2px 8px rgba(0,0,0,0.1);
}

.account-stats h4 {
    margin-bottom: 15px;
    color: #333;
}

.stats-grid {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 15px;
}

.stat-item {
    text-align: center;
    padding: 10px;
    background: #f8f9fa;
    border-radius: 8px;
}

.stat-number {
    display: block;
    font-weight: bold;
    color: #6c63ff;
    margin-bottom: 5px;
}

.stat-label {
    font-size: 12px;
    color: #666;
}

/* Quick links */
.quick-links {
    background: white;
    border-radius: 12px;
    padding: 20px;
    box-shadow: 0 2px 8px rgba(0,0,0,0.1);
}

.quick-links h4 {
    margin-bottom: 15px;
    color: #333;
}

.links-list {
    list-style: none;
    padding: 0;
    margin: 0;
}

.links-list li {
    margin-bottom: 10px;
}

.links-list a {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 10px;
    color: #333;
    text-decoration: none;
    border-radius: 6px;
    transition: all 0.3s ease;
}

.links-list a:hover {
    background: #f8f9fa;
    color: #6c63ff;
}

.link-icon {
    font-size: 18px;
    width: 24px;
    text-align: center;
}

.alert {
    padding: 15px;
    border-radius: 8px;
    margin-bottom: 20px;
}

.alert-error {
    background: #fee;
    color: #c33;
    border: 1px solid #fcc;
}

.alert-success {
    background: #efe;
    color: #3c3;
    border: 1px solid #cfc;
}
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Preview for username
    const usernameInput = document.getElementById('username');
    const usernamePreview = document.getElementById('username-preview');
    
    if (usernameInput && usernamePreview) {
        usernameInput.addEventListener('input', function() {
            usernamePreview.textContent = this.value || 'Имя пользователя';
        });
    }
    
    // Preview for bio
    const bioInput = document.getElementById('bio');
    const bioPreview = document.getElementById('bio-preview');
    
    if (bioInput && bioPreview) {
        bioInput.addEventListener('input', function() {
            bioPreview.innerHTML = this.value ? this.value.replace(/\n/g, '<br>') : 'Биография не указана';
        });
    }
    
    // Preview for avatar
    const avatarInput = document.getElementById('avatar');
    const avatarPreview = document.getElementById('avatar-preview-img');
    
    if (avatarInput && avatarPreview) {
        avatarInput.addEventListener('change', function() {
            if (this.files && this.files[0]) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    avatarPreview.src = e.target.result;
                }
                reader.readAsDataURL(this.files[0]);
            }
        });
    }
    
    // Preview for banner
    const bannerInput = document.getElementById('banner');
    const bannerPreview = document.getElementById('banner-preview-img');
    
    if (bannerInput && bannerPreview) {
        bannerInput.addEventListener('change', function() {
            if (this.files && this.files[0]) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    bannerPreview.src = e.target.result;
                }
                reader.readAsDataURL(this.files[0]);
            }
        });
    }
    
    // Password validation
    const newPasswordInput = document.getElementById('new_password');
    const confirmPasswordInput = document.getElementById('confirm_password');
    
    if (newPasswordInput && confirmPasswordInput) {
        function validatePasswords() {
            if (newPasswordInput.value && confirmPasswordInput.value) {
                if (newPasswordInput.value !== confirmPasswordInput.value) {
                    confirmPasswordInput.classList.add('error');
                    return false;
                } else {
                    confirmPasswordInput.classList.remove('error');
                    return true;
                }
            }
            return true;
        }
        
        newPasswordInput.addEventListener('input', validatePasswords);
        confirmPasswordInput.addEventListener('input', validatePasswords);
    }
});
</script>

<?php require_once ROOT_PATH . '/includes/footer.php'; ?>