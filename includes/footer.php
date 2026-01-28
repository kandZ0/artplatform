<?php
// Подключаем зависимости
require_once ROOT_PATH . '/includes/db.php';
?>
    </main>

    <!-- Подвал -->
    <footer class="footer">
        <div class="container">
            <div class="footer-content">
                <!-- Информация о сайте -->
                <div class="footer-section">
                    <div class="footer-logo">
                        <span class="logo-icon">🎨</span>
                        <span class="logo-text"><?php echo SITE_NAME; ?></span>
                    </div>
                    <p class="footer-description">
                        Платформа для цифровых художников. Показывайте свои работы, находите вдохновение и общайтесь с творческим сообществом.
                    </p>
                    <div class="social-links">
                        <a href="#" class="social-link" title="Twitter">
                            <span class="social-icon">🐦</span>
                        </a>
                        <a href="#" class="social-link" title="Instagram">
                            <span class="social-icon">📷</span>
                        </a>
                        <a href="#" class="social-link" title="Discord">
                            <span class="social-icon">💬</span>
                        </a>
                        <a href="#" class="social-link" title="GitHub">
                            <span class="social-icon">💻</span>
                        </a>
                    </div>
                </div>

                <!-- Быстрые ссылки -->
                <div class="footer-section">
                    <h3 class="footer-title">Платформа</h3>
                    <ul class="footer-links">
                        <li><a href="<?php echo BASE_URL; ?>/pages/feed/">Лента работ</a></li>
                        <li><a href="<?php echo BASE_URL; ?>/pages/shop/">Магазин оформления</a></li>
                        <li><a href="<?php echo BASE_URL; ?>/pages/subscription/">Подписки</a></li>
                        <li><a href="<?php echo BASE_URL; ?>/pages/artwork/upload.php">Загрузить работу</a></li>
                    </ul>
                </div>

                <!-- Полезные ссылки -->
                <div class="footer-section">
                    <h3 class="footer-title">Поддержка</h3>
                    <ul class="footer-links">
                        <li><a href="#">Помощь и FAQ</a></li>
                        <li><a href="#">Правила сообщества</a></li>
                        <li><a href="#">Условия использования</a></li>
                        <li><a href="#">Политика конфиденциальности</a></li>
                        <li><a href="mailto:support@artplatform.com">Обратная связь</a></li>
                    </ul>
                </div>

                <!-- Статистика -->
                <div class="footer-section">
                    <h3 class="footer-title">Сообщество</h3>
                    <div class="footer-stats">
                        <?php
                        // Получаем статистику
                        $users_count = db_fetch_one("SELECT COUNT(*) as count FROM users")['count'];
                        $artworks_count = db_fetch_one("SELECT COUNT(*) as count FROM artworks WHERE is_published = 1")['count'];
                        ?>
                        <div class="stat-item">
                            <span class="stat-number"><?php echo number_format($users_count); ?></span>
                            <span class="stat-label">Художников</span>
                        </div>
                        <div class="stat-item">
                            <span class="stat-number"><?php echo number_format($artworks_count); ?></span>
                            <span class="stat-label">Работ</span>
                        </div>
                    </div>
                    <div class="footer-newsletter">
                        <p>Подпишитесь на новости о новых функциях</p>
                        <form class="newsletter-form">
                            <input type="email" placeholder="Ваш email" class="newsletter-input">
                            <button type="submit" class="newsletter-button">Подписаться</button>
                        </form>
                    </div>
                </div>
            </div>

            <!-- Копирайт -->
            <div class="footer-bottom">
                <p>&copy; <?php echo date('Y'); ?> <?php echo SITE_NAME; ?>. Все права защищены.</p>
                <p class="footer-meta">
                    Создано с ❤️ для художников 
                    <?php 
                    // Показываем время генерации страницы (для отладки)
                    if (isset($_SERVER['REQUEST_TIME_FLOAT'])) {
                        $time = microtime(true) - $_SERVER['REQUEST_TIME_FLOAT'];
                        echo '· Загружено за ' . round($time * 1000) . 'мс';
                    }
                    ?>
                </p>
            </div>
        </div>
    </footer>

    <!-- Скрипты -->
    <script src="<?php echo JS_URL; ?>/main.js"></script>
    
    <!-- Скрипт для флеш-сообщений -->
    <script>
    // Закрытие флеш-сообщений
    document.addEventListener('DOMContentLoaded', function() {
        // Закрытие по клику
        document.querySelectorAll('.flash-close').forEach(function(closeBtn) {
            closeBtn.addEventListener('click', function() {
                this.parentElement.remove();
            });
        });
        
        // Автоматическое скрытие через 5 секунд
        setTimeout(function() {
            document.querySelectorAll('.flash-message').forEach(function(message) {
                message.style.opacity = '0';
                setTimeout(function() {
                    message.remove();
                }, 300);
            });
        }, 5000);
    });
    </script>
</body>
</html>