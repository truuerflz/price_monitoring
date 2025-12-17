<?php
// Основные настройки приложения
session_start();

// Установка часового пояса для Беларуси
date_default_timezone_set('Europe/Minsk');

// Настройки сайта
define('SITE_NAME', 'Система мониторинга цен');
define('SITE_URL', 'http://localhost/price_monitoring');

// Пути
define('ROOT_PATH', dirname(__DIR__));
define('ADMIN_PATH', ROOT_PATH . '/admin');
define('INCLUDES_PATH', ROOT_PATH . '/includes');

// Подключение к БД
require_once ROOT_PATH . '/config/database.php';

// Вспомогательные функции
require_once ROOT_PATH . '/includes/functions.php';
?>

