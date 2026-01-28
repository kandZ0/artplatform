<?php
require_once __DIR__ . '/../../config/constants.php';
require_once __DIR__ . '/../../includes/session.php';

// Уничтожаем сессию
session_destroy();

// Удаляем куки сессии
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}

// Перенаправляем на главную
set_flash_message('success', 'Вы успешно вышли из системы.');
header('Location: ' . BASE_URL);
exit;