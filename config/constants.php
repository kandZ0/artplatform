<?php
// Пути на сервере
define('ROOT_PATH', dirname(__DIR__));
define('BASE_URL', 'http://' . $_SERVER['HTTP_HOST'] . '/artplatform');

// Пути для загрузок
define('UPLOAD_PATH', ROOT_PATH . '/uploads');
define('AVATARS_PATH', UPLOAD_PATH . '/avatars');
define('BANNERS_PATH', UPLOAD_PATH . '/banners');
define('ARTWORKS_PATH', UPLOAD_PATH . '/artworks');

// URL для доступа к файлам
define('UPLOADS_URL', BASE_URL . '/uploads');

// Пути к статическим файлам
define('ASSETS_URL', BASE_URL . '/assets');
define('CSS_URL', ASSETS_URL . '/css');
define('JS_URL', ASSETS_URL . '/js');
define('IMAGES_URL', ASSETS_URL . '/images');

// Настройки сайта
define('SITE_NAME', 'ArtPlatform');
define('SITE_DESCRIPTION', 'Платформа для цифровых художников');
define('ITEMS_PER_PAGE', 12);

// Настройки загрузки файлов
define('MAX_FILE_SIZE', 10 * 1024 * 1024); // 10MB
define('ALLOWED_IMAGE_TYPES', ['jpg', 'jpeg', 'png', 'gif', 'webp']);
define('ALLOWED_ANIMATED_TYPES', ['gif', 'webp']);

// Подписки
define('SUBSCRIPTION_TIERS', [
    'free' => [
        'name' => 'Free',
        'price' => 0,
        'features' => [
            'Статичный аватар',
            'Статичный баннер',
            'Базовая тема'
        ]
    ],
    'premium' => [
        'name' => 'Premium',
        'price' => 4.99,
        'features' => [
            'Анимированный аватар',
            'Рамка для аватара',
            'Темы профиля',
            'Статичный баннер'
        ]
    ],
    'pro' => [
        'name' => 'Pro',
        'price' => 9.99,
        'features' => [
            'Анимированный аватар',
            'Рамка для аватара',
            'Темы профиля',
            'Темы переписки',
            'Эффекты частиц',
            'Анимированный баннер'
        ]
    ]
]);

// Типы товаров магазина
define('ITEM_TYPES', [
    'avatar_frame' => 'Рамка аватара',
    'profile_theme' => 'Тема профиля',
    'chat_theme' => 'Тема переписки',
    'particles' => 'Эффект частиц',
    'animated_banner' => 'Анимированный баннер',
    'animated_avatar' => 'Анимированный аватар'
]);