<?php
// Запускаем сессию если еще не запущена
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/**
 * Проверяет авторизован ли пользователь
 */
function is_logged_in() {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

/**
 * Получает ID текущего пользователя
 */
function get_user_id() {
    return $_SESSION['user_id'] ?? null;
}

/**
 * Проверяет является ли пользователь администратором
 */
function is_admin() {
    return isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'admin';
}

/**
 * Получает уровень подписки пользователя
 */
function get_subscription_tier() {
    return $_SESSION['subscription_tier'] ?? 'free';
}

/**
 * Проверяет есть ли у пользователя активная подписка
 */
function has_active_subscription() {
    if (!isset($_SESSION['subscription_ends_at'])) {
        return false;
    }
    
    $ends_at = strtotime($_SESSION['subscription_ends_at']);
    return $ends_at > time();
}

/**
 * Перенаправляет неавторизованных пользователей
 */
function require_login() {
    if (!is_logged_in()) {
        $_SESSION['redirect_url'] = $_SERVER['REQUEST_URI'];
        header('Location: ' . BASE_URL . '/pages/auth/login.php');
        exit;
    }
}

/**
 * Перенаправляет пользователей без прав администратора
 */
function require_admin() {
    require_login();
    
    if (!is_admin()) {
        $_SESSION['error'] = 'У вас недостаточно прав для доступа к этой странице';
        header('Location: ' . BASE_URL);
        exit;
    }
}

/**
 * Сохраняет сообщение во флеш-сессии
 */
function set_flash_message($type, $message) {
    $_SESSION['flash_messages'][] = [
        'type' => $type,
        'message' => $message
    ];
}

/**
 * Получает и очищает флеш-сообщения
 */
function get_flash_messages() {
    $messages = $_SESSION['flash_messages'] ?? [];
    unset($_SESSION['flash_messages']);
    return $messages;
}