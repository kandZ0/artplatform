<?php
/**
 * Функции для загрузки файлов
 */

/**
 * Загружает аватар пользователя
 */
function upload_avatar($file, $user_id) {
    return upload_file($file, 'avatars', $user_id, [
        'max_size' => 2 * 1024 * 1024, // 2MB
        'allowed_types' => ALLOWED_IMAGE_TYPES,
        'animated_allowed' => true
    ]);
}

/**
 * Загружает баннер профиля
 */
function upload_banner($file, $user_id) {
    return upload_file($file, 'banners', $user_id, [
        'max_size' => 5 * 1024 * 1024, // 5MB
        'allowed_types' => ALLOWED_IMAGE_TYPES,
        'animated_allowed' => true,
        'width' => 1200,
        'height' => 300
    ]);
}

/**
 * Загружает работу художника
 */
function upload_artwork($file, $user_id) {
    return upload_file($file, 'artworks/original', $user_id, [
        'max_size' => 20 * 1024 * 1024, // 20MB
        'allowed_types' => ALLOWED_IMAGE_TYPES,
        'animated_allowed' => true,
        'create_preview' => true
    ]);
}

/**
 * Основная функция загрузки файла
 */
function upload_file($file, $directory, $user_id, $options = []) {
    $default_options = [
        'max_size' => MAX_FILE_SIZE,
        'allowed_types' => ALLOWED_IMAGE_TYPES,
        'animated_allowed' => false,
        'width' => null,
        'height' => null,
        'create_preview' => false
    ];
    
    $options = array_merge($default_options, $options);
    
    // Проверяем ошибки загрузки
    if ($file['error'] !== UPLOAD_ERR_OK) {
        return [
            'success' => false,
            'error' => get_upload_error($file['error'])
        ];
    }
    
    // Проверяем размер файла
    if ($file['size'] > $options['max_size']) {
        return [
            'success' => false,
            'error' => 'Файл слишком большой. Максимальный размер: ' . format_bytes($options['max_size'])
        ];
    }
    
    // Получаем информацию о файле
    $file_info = pathinfo($file['name']);
    $extension = strtolower($file_info['extension']);
    
    // Проверяем тип файла
    if (!in_array($extension, $options['allowed_types'])) {
        return [
            'success' => false,
            'error' => 'Недопустимый тип файла. Разрешены: ' . implode(', ', $options['allowed_types'])
        ];
    }
    
    // Проверяем анимированные файлы
    if (!$options['animated_allowed'] && in_array($extension, ALLOWED_ANIMATED_TYPES)) {
        return [
            'success' => false,
            'error' => 'Анимированные файлы не разрешены для этой загрузки'
        ];
    }
    
    // Создаем уникальное имя файла
    $filename = uniqid($user_id . '_', true) . '.' . $extension;
    $upload_path = UPLOAD_PATH . '/' . $directory;
    
    // Создаем директорию если не существует
    if (!file_exists($upload_path)) {
        mkdir($upload_path, 0777, true);
    }
    
    $destination = $upload_path . '/' . $filename;
    
    // Загружаем файл
    if (!move_uploaded_file($file['tmp_name'], $destination)) {
        return [
            'success' => false,
            'error' => 'Ошибка при загрузке файла'
        ];
    }
    
    // Создаем превью если нужно
    $preview_path = null;
    if ($options['create_preview']) {
        $preview_path = create_preview($destination, $user_id);
    }
    
    // Изменяем размер если указаны параметры
    if ($options['width'] && $options['height']) {
        resize_image($destination, $options['width'], $options['height']);
    }
    
    // Путь для сохранения в БД
    $db_path = 'uploads/' . $directory . '/' . $filename;
    
    return [
        'success' => true,
        'path' => $db_path,
        'preview' => $preview_path,
        'filename' => $filename,
        'size' => $file['size'],
        'type' => $extension
    ];
}

/**
 * Создает превью изображения
 */
function create_preview($image_path, $user_id) {
    $preview_dir = UPLOAD_PATH . '/artworks/preview';
    
    // Создаем директорию если не существует
    if (!file_exists($preview_dir)) {
        mkdir($preview_dir, 0777, true);
    }
    
    $info = pathinfo($image_path);
    $preview_name = 'preview_' . basename($image_path);
    $preview_path = $preview_dir . '/' . $preview_name;
    
    // Размеры превью
    $preview_width = 400;
    $preview_height = 300;
    
    // Создаем превью
    if (resize_image($image_path, $preview_width, $preview_height, $preview_path)) {
        return 'uploads/artworks/preview/' . $preview_name;
    }
    
    return null;
}

/**
 * Изменяет размер изображения
 */
function resize_image($source_path, $target_width, $target_height, $destination_path = null) {
    if (!$destination_path) {
        $destination_path = $source_path;
    }
    
    // Получаем информацию об изображении
    list($width, $height, $type) = getimagesize($source_path);
    
    // Определяем тип изображения
    switch ($type) {
        case IMAGETYPE_JPEG:
            $source = imagecreatefromjpeg($source_path);
            break;
        case IMAGETYPE_PNG:
            $source = imagecreatefrompng($source_path);
            break;
        case IMAGETYPE_GIF:
            $source = imagecreatefromgif($source_path);
            break;
        case IMAGETYPE_WEBP:
            $source = imagecreatefromwebp($source_path);
            break;
        default:
            return false;
    }
    
    if (!$source) {
        return false;
    }
    
    // Вычисляем новые размеры с сохранением пропорций
    $ratio = $width / $height;
    
    if ($target_width / $target_height > $ratio) {
        $target_width = $target_height * $ratio;
    } else {
        $target_height = $target_width / $ratio;
    }
    
    // Создаем новое изображение
    $destination = imagecreatetruecolor($target_width, $target_height);
    
    // Для PNG и GIF сохраняем прозрачность
    if ($type == IMAGETYPE_PNG || $type == IMAGETYPE_GIF) {
        imagealphablending($destination, false);
        imagesavealpha($destination, true);
        $transparent = imagecolorallocatealpha($destination, 255, 255, 255, 127);
        imagefilledrectangle($destination, 0, 0, $target_width, $target_height, $transparent);
    }
    
    // Изменяем размер
    imagecopyresampled($destination, $source, 0, 0, 0, 0, 
                       $target_width, $target_height, $width, $height);
    
    // Сохраняем изображение
    $result = false;
    switch ($type) {
        case IMAGETYPE_JPEG:
            $result = imagejpeg($destination, $destination_path, 85);
            break;
        case IMAGETYPE_PNG:
            $result = imagepng($destination, $destination_path, 9);
            break;
        case IMAGETYPE_GIF:
            $result = imagegif($destination, $destination_path);
            break;
        case IMAGETYPE_WEBP:
            $result = imagewebp($destination, $destination_path, 85);
            break;
    }
    
    // Освобождаем память
    imagedestroy($source);
    imagedestroy($destination);
    
    return $result;
}

/**
 * Получает сообщение об ошибке загрузки
 */
function get_upload_error($error_code) {
    $errors = [
        UPLOAD_ERR_INI_SIZE => 'Файл превышает максимальный размер, разрешенный сервером',
        UPLOAD_ERR_FORM_SIZE => 'Файл превышает максимальный размер, указанный в форме',
        UPLOAD_ERR_PARTIAL => 'Файл был загружен только частично',
        UPLOAD_ERR_NO_FILE => 'Файл не был загружен',
        UPLOAD_ERR_NO_TMP_DIR => 'Отсутствует временная папка',
        UPLOAD_ERR_CANT_WRITE => 'Не удалось записать файл на диск',
        UPLOAD_ERR_EXTENSION => 'Расширение PHP остановило загрузку файла'
    ];
    
    return $errors[$error_code] ?? 'Неизвестная ошибка загрузки';
}

/**
 * Форматирует размер файла в читаемый вид
 */
function format_bytes($bytes, $precision = 2) {
    $units = ['B', 'KB', 'MB', 'GB', 'TB'];
    
    $bytes = max($bytes, 0);
    $pow = floor(($bytes ? log($bytes) : 0) / log(1024));
    $pow = min($pow, count($units) - 1);
    
    $bytes /= pow(1024, $pow);
    
    return round($bytes, $precision) . ' ' . $units[$pow];
}

/**
 * Удаляет файл
 */
function delete_file($file_path) {
    $full_path = ROOT_PATH . '/' . $file_path;
    
    if (file_exists($full_path)) {
        return unlink($full_path);
    }
    
    return false;
}

/**
 * Получает список файлов в директории
 */
function get_files_in_directory($directory, $extensions = []) {
    $full_path = UPLOAD_PATH . '/' . $directory;
    
    if (!file_exists($full_path)) {
        return [];
    }
    
    $files = scandir($full_path);
    $result = [];
    
    foreach ($files as $file) {
        if ($file === '.' || $file === '..') {
            continue;
        }
        
        if (!empty($extensions)) {
            $ext = strtolower(pathinfo($file, PATHINFO_EXTENSION));
            if (!in_array($ext, $extensions)) {
                continue;
            }
        }
        
        $result[] = [
            'name' => $file,
            'path' => 'uploads/' . $directory . '/' . $file,
            'size' => filesize($full_path . '/' . $file),
            'modified' => filemtime($full_path . '/' . $file)
        ];
    }
    
    return $result;
}