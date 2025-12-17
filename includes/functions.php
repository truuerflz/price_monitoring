<?php
// Вспомогательные функции

// Подключаем цвета категорий
require_once __DIR__ . '/category_colors.php';

// Проверка авторизации
function isLoggedIn() {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

// Проверка роли администратора
function isAdmin() {
    return isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'admin';
}

// Редирект если не авторизован
function requireLogin() {
    if (!isLoggedIn()) {
        header('Location: /price_monitoring/login.php');
        exit;
    }
}

// Редирект если не админ
function requireAdmin() {
    requireLogin();
    if (!isAdmin()) {
        header('Location: /price_monitoring/index.php');
        exit;
    }
}

// Редирект если не админ или модератор
function requireModeratorOrAdmin() {
    requireLogin();
    $role = $_SESSION['user_role'] ?? '';
    if ($role !== 'admin' && $role !== 'moderator') {
        header('Location: /price_monitoring/index.php');
        exit;
    }
}

// Проверка роли модератора
function isModerator() {
    return isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'moderator';
}

// Форматирование цены
function formatPrice($price, $currency = 'BYN') {
    $symbols = [
        'BYN' => 'Br',
        'RUB' => '₽',
        'USD' => '$',
        'EUR' => '€'
    ];
    $symbol = $symbols[$currency] ?? $currency;
    return number_format($price, 2, ',', ' ') . ' ' . $symbol;
}

// Форматирование даты
function formatDate($date, $format = 'd.m.Y H:i') {
    if (!$date) {
        return '';
    }
    
    $timezone = new DateTimeZone('Europe/Minsk');
    if (is_string($date)) {
        // Если дата из MySQL, она может быть в UTC, поэтому явно указываем часовой пояс
        $date = new DateTime($date, $timezone);
    } elseif ($date instanceof DateTime) {
        // Если уже DateTime, устанавливаем часовой пояс
        $date->setTimezone($timezone);
    }
    return $date->format($format);
}

// Безопасный вывод
function escape($string) {
    return htmlspecialchars($string, ENT_QUOTES, 'UTF-8');
}

// Получить минимальную цену товара
function getMinPrice($productId, $pdo) {
    $stmt = $pdo->prepare("
        SELECT MIN(current_price) as min_price 
        FROM product_stores 
        WHERE product_id = ? AND availability = 1
    ");
    $stmt->execute([$productId]);
    $result = $stmt->fetch();
    return $result['min_price'] ?? null;
}

// Получить максимальную цену товара
function getMaxPrice($productId, $pdo) {
    $stmt = $pdo->prepare("
        SELECT MAX(current_price) as max_price 
        FROM product_stores 
        WHERE product_id = ? AND availability = 1
    ");
    $stmt->execute([$productId]);
    $result = $stmt->fetch();
    return $result['max_price'] ?? null;
}

// Получить историю цен для графика
function getPriceHistory($productStoreId, $days = 30, $pdo) {
    $stmt = $pdo->prepare("
        SELECT price, recorded_at, currency
        FROM price_history 
        WHERE product_store_id = ? 
        AND recorded_at >= DATE_SUB(NOW(), INTERVAL ? DAY)
        ORDER BY recorded_at ASC
    ");
    $stmt->execute([$productStoreId, $days]);
    $result = $stmt->fetchAll();
    
    // Если нет данных за указанный период, получаем все данные
    if (empty($result)) {
        $stmt = $pdo->prepare("
            SELECT price, recorded_at, currency
            FROM price_history 
            WHERE product_store_id = ?
            ORDER BY recorded_at ASC
            LIMIT 100
        ");
        $stmt->execute([$productStoreId]);
        $result = $stmt->fetchAll();
    }
    
    return $result;
}

// Обновить цену товара в магазине
function updateProductPrice($productStoreId, $newPrice, $pdo) {
    $pdo->beginTransaction();
    try {
        // Обновляем текущую цену
        $stmt = $pdo->prepare("
            UPDATE product_stores 
            SET current_price = ?, last_checked = NOW() 
            WHERE id = ?
        ");
        $stmt->execute([$newPrice, $productStoreId]);
        
        // Добавляем в историю
        $stmt = $pdo->prepare("
            INSERT INTO price_history (product_store_id, price, currency) 
            SELECT id, ?, currency FROM product_stores WHERE id = ?
        ");
        $stmt->execute([$newPrice, $productStoreId]);
        
        $pdo->commit();
        return true;
    } catch (Exception $e) {
        $pdo->rollBack();
        return false;
    }
}

// Проверка, добавлен ли товар в избранное
function isFavorite($userId, $productId, $pdo) {
    if (!$userId) return false;
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM favorites WHERE user_id = ? AND product_id = ?");
    $stmt->execute([$userId, $productId]);
    return $stmt->fetchColumn() > 0;
}

// Добавить товар в избранное
function addToFavorites($userId, $productId, $pdo) {
    try {
        $stmt = $pdo->prepare("INSERT INTO favorites (user_id, product_id) VALUES (?, ?)");
        $stmt->execute([$userId, $productId]);
        return true;
    } catch (PDOException $e) {
        return false;
    }
}

// Удалить товар из избранного
function removeFromFavorites($userId, $productId, $pdo) {
    $stmt = $pdo->prepare("DELETE FROM favorites WHERE user_id = ? AND product_id = ?");
    return $stmt->execute([$userId, $productId]);
}

// Получить избранные товары пользователя
function getFavorites($userId, $pdo) {
    $stmt = $pdo->prepare("
        SELECT p.*, c.name as category_name
        FROM favorites f
        JOIN products p ON f.product_id = p.id
        LEFT JOIN categories c ON p.category_id = c.id
        WHERE f.user_id = ?
        ORDER BY f.created_at DESC
    ");
    $stmt->execute([$userId]);
    return $stmt->fetchAll();
}
?>

