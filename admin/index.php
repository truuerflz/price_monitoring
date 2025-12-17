<?php
require_once '../config/config.php';
requireModeratorOrAdmin();

$pdo = getDBConnection();

// Статистика для админки
$stats = [
    'total_products' => $pdo->query("SELECT COUNT(*) FROM products")->fetchColumn(),
    'total_stores' => $pdo->query("SELECT COUNT(*) FROM stores WHERE is_active = 1")->fetchColumn(),
    'total_categories' => $pdo->query("SELECT COUNT(*) FROM categories")->fetchColumn(),
    'total_users' => $pdo->query("SELECT COUNT(*) FROM users WHERE is_active = 1")->fetchColumn(),
    'total_price_records' => $pdo->query("SELECT COUNT(*) FROM price_history")->fetchColumn(),
    'products_without_prices' => $pdo->query("
        SELECT COUNT(DISTINCT p.id) 
        FROM products p 
        LEFT JOIN product_stores ps ON p.id = ps.product_id 
        WHERE ps.id IS NULL
    ")->fetchColumn(),
];

// Последние добавленные товары
$recentProducts = $pdo->query("
    SELECT p.*, c.name as category_name 
    FROM products p 
    LEFT JOIN categories c ON p.category_id = c.id 
    ORDER BY p.created_at DESC 
    LIMIT 5
")->fetchAll();

// Товары, которые давнее всего не обновлялись (3 самых старых)
$outdatedProducts = $pdo->query("
    SELECT 
        ps.id,
        p.name as product_name,
        s.name as store_name,
        ps.current_price,
        ps.last_checked,
        ps.currency
    FROM product_stores ps
    JOIN products p ON ps.product_id = p.id
    JOIN stores s ON ps.store_id = s.id
    ORDER BY ps.last_checked IS NULL DESC, ps.last_checked ASC
    LIMIT 3
")->fetchAll();

// Функция для форматирования времени назад
function formatTimeAgo($datetime) {
    if (!$datetime) {
        return 'Никогда';
    }
    
    // Убеждаемся, что используем правильный часовой пояс
    $timezone = new DateTimeZone('Europe/Minsk');
    $now = new DateTime('now', $timezone);
    $then = new DateTime($datetime, $timezone);
    $diff = $now->diff($then);
    
    if ($diff->days > 0) {
        $hours = $diff->h;
        if ($hours > 0) {
            return $diff->days . ' ' . getDaysWord($diff->days) . ', ' . $hours . ' ' . getHoursWord($hours) . ' назад';
        }
        return $diff->days . ' ' . getDaysWord($diff->days) . ' назад';
    } elseif ($diff->h > 0) {
        return $diff->h . ' ' . getHoursWord($diff->h) . ' назад';
    } elseif ($diff->i > 0) {
        return $diff->i . ' ' . getMinutesWord($diff->i) . ' назад';
    } else {
        return 'Только что';
    }
}

function getDaysWord($days) {
    $lastDigit = $days % 10;
    $lastTwoDigits = $days % 100;
    
    if ($lastTwoDigits >= 11 && $lastTwoDigits <= 19) {
        return 'дней';
    }
    
    if ($lastDigit == 1) {
        return 'день';
    } elseif ($lastDigit >= 2 && $lastDigit <= 4) {
        return 'дня';
    } else {
        return 'дней';
    }
}

function getHoursWord($hours) {
    $lastDigit = $hours % 10;
    $lastTwoDigits = $hours % 100;
    
    if ($lastTwoDigits >= 11 && $lastTwoDigits <= 19) {
        return 'часов';
    }
    
    if ($lastDigit == 1) {
        return 'час';
    } elseif ($lastDigit >= 2 && $lastDigit <= 4) {
        return 'часа';
    } else {
        return 'часов';
    }
}

function getMinutesWord($minutes) {
    $lastDigit = $minutes % 10;
    $lastTwoDigits = $minutes % 100;
    
    if ($lastTwoDigits >= 11 && $lastTwoDigits <= 19) {
        return 'минут';
    }
    
    if ($lastDigit == 1) {
        return 'минуту';
    } elseif ($lastDigit >= 2 && $lastDigit <= 4) {
        return 'минуты';
    } else {
        return 'минут';
    }
}

$pageTitle = 'Админ-панель';
include '../includes/header.php';
?>

<div class="row mb-4">
    <div class="col-12">
        <h1><i class="bi bi-speedometer2"></i> Админ-панель</h1>
        <p class="text-muted">Добро пожаловать, <?php echo escape($_SESSION['full_name'] ?? $_SESSION['username']); ?>!</p>
    </div>
</div>

<!-- Статистика -->
<div class="row mb-4">
    <div class="col-md-3 mb-3">
        <div class="card border-primary">
            <div class="card-body text-center">
                <i class="bi bi-box-seam display-4" style="color: #C3073F;"></i>
                <h3 class="mt-2"><?php echo $stats['total_products']; ?></h3>
                <p class="text-muted mb-0">Товаров</p>
                <a href="/price_monitoring/admin/products.php" class="btn btn-sm btn-primary mt-2">
                    Управление
                </a>
            </div>
        </div>
    </div>
    <div class="col-md-3 mb-3">
        <div class="card border-success">
            <div class="card-body text-center">
                <i class="bi bi-shop display-4" style="color: #950740;"></i>
                <h3 class="mt-2"><?php echo $stats['total_stores']; ?></h3>
                <p class="text-muted mb-0">Магазинов</p>
                <a href="/price_monitoring/admin/stores.php" class="btn btn-sm mt-2" style="background-color: #950740; color: white;">
                    Управление
                </a>
            </div>
        </div>
    </div>
    <div class="col-md-3 mb-3">
        <div class="card border-info">
            <div class="card-body text-center">
                <i class="bi bi-tags display-4" style="color: #C3073F;"></i>
                <h3 class="mt-2"><?php echo $stats['total_categories']; ?></h3>
                <p class="text-muted mb-0">Категорий</p>
                <a href="/price_monitoring/admin/categories.php" class="btn btn-sm mt-2" style="background-color: #C3073F; color: white;">
                    Управление
                </a>
            </div>
        </div>
    </div>
    <?php if (isAdmin()): ?>
    <div class="col-md-3 mb-3">
        <div class="card border-warning">
            <div class="card-body text-center">
                <i class="bi bi-people display-4" style="color: #950740;"></i>
                <h3 class="mt-2"><?php echo $stats['total_users']; ?></h3>
                <p class="text-muted mb-0">Пользователей</p>
                <a href="/price_monitoring/admin/users.php" class="btn btn-sm btn-warning mt-2">
                    Управление
                </a>
            </div>
        </div>
    </div>
    <?php endif; ?>
</div>

<div class="row">
    <!-- Последние товары -->
    <div class="col-md-6 mb-4">
        <div class="card">
            <div class="card-header" style="background: linear-gradient(135deg, #950740 0%, #C3073F 100%); color: white;">
                <h5 class="mb-0"><i class="bi bi-clock-history"></i> Последние добавленные товары</h5>
            </div>
            <div class="card-body">
                <?php if (empty($recentProducts)): ?>
                    <p class="text-muted">Нет товаров</p>
                <?php else: ?>
                    <div class="list-group list-group-flush">
                        <?php foreach ($recentProducts as $product): ?>
                            <div class="list-group-item">
                                <div class="d-flex justify-content-between align-items-start">
                                    <div>
                                        <h6 class="mb-1"><?php echo escape($product['name']); ?></h6>
                                        <?php if ($product['category_name']): ?>
                                            <small class="text-muted"><?php echo escape($product['category_name']); ?></small>
                                        <?php endif; ?>
                                    </div>
                                    <small class="text-muted"><?php echo formatDate($product['created_at'], 'd.m.Y'); ?></small>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Товары, которые давнее всего не обновлялись -->
    <div class="col-md-6 mb-4">
        <div class="card">
            <div class="card-header" style="background: linear-gradient(135deg, #950740 0%, #C3073F 100%); color: white;">
                <h5 class="mb-0"><i class="bi bi-clock-history"></i> Давно не обновлялись цены</h5>
            </div>
            <div class="card-body">
                <?php if (empty($outdatedProducts)): ?>
                    <p class="text-muted">Нет товаров</p>
                <?php else: ?>
                    <div class="list-group list-group-flush">
                        <?php foreach ($outdatedProducts as $item): ?>
                            <div class="list-group-item">
                                <div class="d-flex justify-content-between align-items-start">
                                    <div>
                                        <h6 class="mb-1"><?php echo escape($item['product_name']); ?></h6>
                                        <small class="text-muted"><?php echo escape($item['store_name']); ?></small>
                                        <?php if ($item['current_price']): ?>
                                            <br><small class="text-muted">Цена: <?php echo formatPrice($item['current_price'], $item['currency'] ?? 'BYN'); ?></small>
                                        <?php endif; ?>
                                    </div>
                                    <div class="text-end">
                                        <small class="text-muted d-block" title="<?php echo $item['last_checked'] ? formatDate($item['last_checked'], 'd.m.Y H:i') : 'Никогда'; ?>">
                                            <?php echo formatTimeAgo($item['last_checked']); ?>
                                        </small>
                                        <?php if ($item['last_checked']): ?>
                                            <small class="text-muted" style="font-size: 0.75rem;">
                                                <?php echo formatDate($item['last_checked'], 'd.m.Y H:i'); ?>
                                            </small>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Быстрые действия -->
<div class="row">
    <div class="col-12">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0"><i class="bi bi-lightning"></i> Быстрые действия</h5>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-3 mb-2">
                        <a href="/price_monitoring/admin/products.php?action=add" class="btn btn-primary w-100">
                            <i class="bi bi-plus-circle"></i> Добавить товар
                        </a>
                    </div>
                    <div class="col-md-3 mb-2">
                        <a href="/price_monitoring/admin/stores.php?action=add" class="btn w-100" style="background-color: #950740; color: white;">
                            <i class="bi bi-plus-circle"></i> Добавить магазин
                        </a>
                    </div>
                    <div class="col-md-3 mb-2">
                        <a href="/price_monitoring/admin/categories.php?action=add" class="btn w-100" style="background-color: #C3073F; color: white;">
                            <i class="bi bi-plus-circle"></i> Добавить категорию
                        </a>
                    </div>
                    <?php if (isAdmin()): ?>
                    <div class="col-md-3 mb-2">
                        <a href="/price_monitoring/admin/users.php?action=add" class="btn btn-warning w-100">
                            <i class="bi bi-plus-circle"></i> Добавить пользователя
                        </a>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>

