<?php
// Подключаем конфигурации
require_once ROOT_PATH . '/config/database.php';
require_once ROOT_PATH . '/config/constants.php';

// Создаем подключение к MySQL через mysqli
$mysqli = new mysqli($db_host, $db_user, $db_pass, $db_name);

// Проверяем подключение
if ($mysqli->connect_error) {
    die("Ошибка подключения к базе данных: " . $mysqli->connect_error);
}

// Устанавливаем кодировку
if (!$mysqli->set_charset($db_charset)) {
    die("Ошибка установки кодировки: " . $mysqli->error);
}

/**
 * Выполняет SQL запрос с параметрами
 * 
 * @param string $sql SQL запрос
 * @param array $params Массив параметров
 * @param string $types Типы параметров (i, d, s, b)
 * @return mysqli_stmt|false
 */
function db_query($sql, $params = [], $types = '') {
    global $mysqli;
    
    $stmt = $mysqli->prepare($sql);
    if (!$stmt) {
        error_log("Ошибка подготовки запроса: " . $mysqli->error);
        return false;
    }
    
    if (!empty($params)) {
        $stmt->bind_param($types, ...$params);
    }
    
    if (!$stmt->execute()) {
        error_log("Ошибка выполнения запроса: " . $stmt->error);
        $stmt->close();
        return false;
    }
    
    return $stmt;
}

/**
 * Получает одну запись из БД
 */
function db_fetch_one($sql, $params = [], $types = '') {
    $stmt = db_query($sql, $params, $types);
    if (!$stmt) return false;
    
    $result = $stmt->get_result();
    $row = $result->fetch_assoc();
    $stmt->close();
    
    return $row ?: false;
}

/**
 * Получает все записи из БД
 */
function db_fetch_all($sql, $params = [], $types = '') {
    $stmt = db_query($sql, $params, $types);
    if (!$stmt) return [];
    
    $result = $stmt->get_result();
    $rows = [];
    while ($row = $result->fetch_assoc()) {
        $rows[] = $row;
    }
    $stmt->close();
    
    return $rows;
}

/**
 * Вставляет запись и возвращает ID
 */
function db_insert($sql, $params = [], $types = '') {
    global $mysqli;
    
    $stmt = db_query($sql, $params, $types);
    if (!$stmt) return false;
    
    $insert_id = $mysqli->insert_id;
    $stmt->close();
    
    return $insert_id;
}

/**
 * Экранирует строку для безопасного использования в SQL
 */
function db_escape($value) {
    global $mysqli;
    return $mysqli->real_escape_string($value);
}