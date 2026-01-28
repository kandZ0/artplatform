<?php
// Функции для работы с подписками

/**
 * Проверяет, есть ли у пользователя Premium подписка
 */
function has_premium_subscription($user = null) {
    global $mysqli;
    
    if (!$user) {
        $user_id = get_user_id();
        if (!$user_id) return false;
        
        $sql = "SELECT subscription_tier, subscription_ends_at FROM users WHERE id = ?";
        $user = db_fetch_one($sql, [$user_id], 'i');
    }
    
    if (!$user) return false;
    
    // Проверяем уровень подписки
    if ($user['subscription_tier'] == 'premium' || $user['subscription_tier'] == 'pro') {
        // Проверяем срок действия подписки
        if ($user['subscription_ends_at']) {
            $ends_at = strtotime($user['subscription_ends_at']);
            return $ends_at > time();
        }
        return true; // Если срок не указан, считаем что бессрочная
    }
    
    return false;
}

/**
 * Проверяет, есть ли у пользователя Pro подписка
 */
function has_pro_subscription($user = null) {
    global $mysqli;
    
    if (!$user) {
        $user_id = get_user_id();
        if (!$user_id) return false;
        
        $sql = "SELECT subscription_tier, subscription_ends_at FROM users WHERE id = ?";
        $user = db_fetch_one($sql, [$user_id], 'i');
    }
    
    if (!$user) return false;
    
    // Только Pro уровень
    if ($user['subscription_tier'] == 'pro') {
        // Проверяем срок действия подписки
        if ($user['subscription_ends_at']) {
            $ends_at = strtotime($user['subscription_ends_at']);
            return $ends_at > time();
        }
        return true; // Если срок не указан, считаем что бессрочная
    }
    
    return false;
}

/**
 * Получает доступные функции для пользователя
 */
function get_available_features($user_id = null) {
    $user_id = $user_id ?: get_user_id();
    if (!$user_id) return [];
    
    $sql = "SELECT subscription_tier FROM users WHERE id = ?";
    $user = db_fetch_one($sql, [$user_id], 'i');
    
    if (!$user) return [];
    
    $tier = $user['subscription_tier'];
    $features = [];
    
    switch ($tier) {
        case 'pro':
            $features = [
                'animated_avatar',
                'avatar_frame',
                'profile_theme',
                'chat_theme',
                'particles',
                'animated_banner'
            ];
            break;
        case 'premium':
            $features = [
                'animated_avatar',
                'avatar_frame',
                'profile_theme'
            ];
            break;
        case 'free':
        default:
            $features = [];
            break;
    }
    
    return $features;
}

/**
 * Проверяет, доступна ли функция пользователю
 */
function can_use_feature($feature, $user_id = null) {
    $available_features = get_available_features($user_id);
    return in_array($feature, $available_features);
}

/**
 * Получает информацию о подписке пользователя
 */
function get_subscription_info($user_id = null) {
    global $mysqli;
    
    $user_id = $user_id ?: get_user_id();
    if (!$user_id) return null;
    
    $sql = "SELECT subscription_tier, subscription_ends_at, 
                   DATEDIFF(subscription_ends_at, NOW()) as days_left
            FROM users 
            WHERE id = ?";
    
    $info = db_fetch_one($sql, [$user_id], 'i');
    
    if (!$info) return null;
    
    // Добавляем информацию о доступных функциях
    $info['features'] = get_available_features($user_id);
    
    // Определяем статус подписки
    if ($info['subscription_tier'] == 'free') {
        $info['status'] = 'free';
        $info['status_text'] = 'Бесплатный аккаунт';
    } elseif ($info['subscription_ends_at'] && $info['days_left'] < 0) {
        $info['status'] = 'expired';
        $info['status_text'] = 'Подписка истекла';
    } elseif ($info['subscription_ends_at'] && $info['days_left'] <= 7) {
        $info['status'] = 'expiring';
        $info['status_text'] = 'Подписка скоро истекает';
    } else {
        $info['status'] = 'active';
        $info['status_text'] = 'Активная подписка';
    }
    
    return $info;
}

/**
 * Обновляет уровень подписки пользователя
 */
function update_subscription_tier($user_id, $tier, $duration_months = 1) {
    global $mysqli;
    
    $starts_at = date('Y-m-d H:i:s');
    $ends_at = date('Y-m-d H:i:s', strtotime("+{$duration_months} months"));
    
    // Обновляем пользователя
    $sql = "UPDATE users 
            SET subscription_tier = ?, 
                subscription_ends_at = ? 
            WHERE id = ?";
    
    $stmt = db_query($sql, [$tier, $ends_at, $user_id], 'ssi');
    
    if (!$stmt) return false;
    
    // Записываем в историю подписок
    $history_sql = "INSERT INTO subscriptions (user_id, tier, starts_at, ends_at)
                    VALUES (?, ?, ?, ?)";
    
    $history_stmt = db_query($history_sql, [$user_id, $tier, $starts_at, $ends_at], 'isss');
    
    // Записываем транзакцию
    $price = SUBSCRIPTION_TIERS[$tier]['price'] * $duration_months;
    $transaction_sql = "INSERT INTO transactions (user_id, type, amount)
                        VALUES (?, 'subscription', ?)";
    
    $transaction_stmt = db_query($transaction_sql, [$user_id, $price], 'id');
    
    // Обновляем баланс (вычитаем стоимость подписки)
    $balance_sql = "UPDATE users 
                    SET balance = balance - ? 
                    WHERE id = ? AND balance >= ?";
    
    $balance_stmt = db_query($balance_sql, [$price, $user_id, $price], 'did');
    
    return $stmt && $history_stmt && $transaction_stmt && $balance_stmt;
}

/**
 * Получает историю подписок пользователя
 */
function get_subscription_history($user_id = null) {
    global $mysqli;
    
    $user_id = $user_id ?: get_user_id();
    if (!$user_id) return [];
    
    $sql = "SELECT * FROM subscriptions 
            WHERE user_id = ? 
            ORDER BY created_at DESC";
    
    return db_fetch_all($sql, [$user_id], 'i');
}