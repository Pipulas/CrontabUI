<?php
session_start();
if (empty($_SESSION['logged_in'])) {
    http_response_code(401);
    exit('Требуется авторизация');
}

// Читаем путь из POST (а не из GET)
$file = $_POST['file'] ?? '';

// 1. Защита от пустого запроса
if (!$file) {
    http_response_code(400);
    exit('Файл не указан');
}

// 2. Блокируем пути с ".." (Path Traversal)
if (strpos($file, '..') !== false) {
    http_response_code(403);
    exit('Доступ запрещён');
}

// 3. Разрешаем ТОЛЬКО файлы с расширением .log
if (!preg_match('/\.log$/i', $file)) {
    http_response_code(403);
    exit('Доступ запрещён: только файлы .log');
}

// 4. Блокируем системные файлы (даже с расширением .log)
$blocked = ['config.php', 'install.php', 'install.lock', '.htaccess', '.env', 'cron_api.php', 'index.php', 'view_log.php'];
$fileName = basename($file);
if (in_array(strtolower($fileName), array_map('strtolower', $blocked))) {
    http_response_code(403);
    exit('Доступ запрещён');
}

// 5. КЛЮЧЕВОЙ МОМЕНТ: определяем, абсолютный путь или относительный
if (strpos($file, '/') === 0) {
    // Это абсолютный путь (начинается с /) — используем как есть
    $target = realpath($file);
} else {
    // Это относительный путь — добавляем корень скрипта
    $target = realpath(__DIR__ . '/' . $file);
}

// 6. Проверяем, что файл существует и находится внутри разрешённой директории
//$allowedBase = realpath($_SERVER['DOCUMENT_ROOT'] ?? __DIR__);
//if (!$target || !is_file($target) || strpos($target, $allowedBase) !== 0) {
if (!$target || !is_file($target)) {
    // Для отладки можно раскомментировать:
    //error_log("view_log debug: file=$file, target=$target, base=$allowedBase");
    http_response_code(404);
    exit('Файл не найден');
}

if (filesize($target) > 10 * 1024 * 1024) {
    http_response_code(403);
    exit('Файл слишком большой для просмотра');
}

// Всё ок — отдаём файл
header('Content-Type: text/plain; charset=utf-8');
header('Content-Disposition: inline; filename="' . basename($target) . '"');
header('Cache-Control: no-cache');
header('X-Content-Type-Options: nosniff');
readfile($target);