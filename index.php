<?php
require_once 'config/config.php';

$pdo = getDBConnection();

// Получаем статистику
$stats = [
    'total_products' => $pdo->query("SELECT COUNT(*) FROM products")->fetchColumn(),
    'total_stores' => $pdo->query("SELECT COUNT(*) FROM stores WHERE is_active = 1")->fetchColumn(),
    'total_price_checks' => $pdo->query("SELECT COUNT(*) FROM price_history")->fetchColumn(),
];

// Получаем последние обновления цен
$recentUpdates = $pdo->query("
    SELECT 
        p.name as product_name,
        s.name as store_name,
        ps.current_price,
        ps.currency,
        ps.last_checked,
        c.name as category_name
    FROM product_stores ps
    JOIN products p ON ps.product_id = p.id
    JOIN stores s ON ps.store_id = s.id
    LEFT JOIN categories c ON p.category_id = c.id
    WHERE ps.last_checked IS NOT NULL
    ORDER BY ps.last_checked DESC
    LIMIT 10
")->fetchAll();

// Получаем товары с лучшими ценами
$bestPrices = $pdo->query("
    SELECT 
        p.id,
        p.name,
        p.image_url,
        MIN(ps.current_price) as min_price,
        MAX(ps.current_price) as max_price,
        ps.currency,
        COUNT(DISTINCT ps.store_id) as store_count
    FROM products p
    JOIN product_stores ps ON p.id = ps.product_id
    WHERE ps.availability = 1
    GROUP BY p.id, p.name, p.image_url, ps.currency
    ORDER BY store_count DESC, min_price ASC
    LIMIT 6
")->fetchAll();

$pageTitle = 'Главная';
include 'includes/header.php';
?>

<div class="row mb-4">
    <div class="col-12">
        <h1 class="display-4">Добро пожаловать в систему мониторинга цен</h1>
        <p class="lead">Отслеживайте изменения цен на товары в различных онлайн-магазинах</p>
    </div>
</div>

<!-- Статистика -->
<div class="row mb-4">
    <div class="col-md-4 mb-3">
        <div class="card text-center" style="border-color: #C3073F !important; border-width: 3px;">
            <div class="card-body">
                <i class="bi bi-box-seam display-4" style="color: #C3073F;"></i>
                <h3 class="mt-2"><?php echo $stats['total_products']; ?></h3>
                <p class="text-muted mb-0">Товаров в системе</p>
            </div>
        </div>
    </div>
    <div class="col-md-4 mb-3">
        <div class="card text-center" style="border-color: #950740 !important; border-width: 3px;">
            <div class="card-body">
                <i class="bi bi-shop display-4" style="color: #950740;"></i>
                <h3 class="mt-2"><?php echo $stats['total_stores']; ?></h3>
                <p class="text-muted mb-0">Онлайн-магазинов</p>
            </div>
        </div>
    </div>
    <div class="col-md-4 mb-3">
        <div class="card text-center border-warning" style="border-color: #950740 !important;">
            <div class="card-body">
                <i class="bi bi-graph-up display-4" style="color: #C3073F;"></i>
                <h3 class="mt-2" style="color: #C3073F;"><?php echo $stats['total_price_checks']; ?></h3>
                <p class="text-muted mb-0">Записей в истории цен</p>
            </div>
        </div>
    </div>
</div>

<!-- Товары с лучшими ценами -->
<div class="row mb-4">
    <div class="col-12">
        <h2 class="mb-3"><i class="bi bi-star-fill text-warning"></i> Популярные товары</h2>
    </div>
    <?php foreach ($bestPrices as $product): ?>
        <div class="col-md-4 mb-3">
            <div class="card h-100 shadow-sm">
                <?php if ($product['image_url']): ?>
                    <img src="<?php echo escape($product['image_url']); ?>" class="card-img-top" alt="<?php echo escape($product['name']); ?>" style="height: 200px; object-fit: cover;">
                <?php else: ?>
                    <div class="card-img-top bg-light d-flex align-items-center justify-content-center" style="height: 200px;">
                        <i class="bi bi-image display-4 text-muted"></i>
                    </div>
                <?php endif; ?>
                <div class="card-body">
                    <h5 class="card-title"><?php echo escape($product['name']); ?></h5>
                    <p class="card-text">
                        <span class="badge" style="background-color: #950740; color: white;">от <?php echo formatPrice($product['min_price'], $product['currency']); ?></span>
                        <?php if ($product['min_price'] != $product['max_price']): ?>
                            <span class="text-muted">до <?php echo formatPrice($product['max_price'], $product['currency']); ?></span>
                        <?php endif; ?>
                    </p>
                    <p class="text-muted small">
                        <i class="bi bi-shop"></i> В <?php echo $product['store_count']; ?> магазинах
                    </p>
                </div>
                <div class="card-footer">
                    <a href="/price_monitoring/product.php?id=<?php echo $product['id']; ?>" class="btn btn-primary btn-sm w-100">
                        <i class="bi bi-eye"></i> Подробнее
                    </a>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
</div>

<!-- Последние обновления -->
<div class="row">
    <div class="col-12">
        <h2 class="mb-3"><i class="bi bi-clock-history"></i> Последние обновления цен</h2>
        <div class="table-responsive">
            <table class="table table-striped table-hover">
                <thead>
                    <tr>
                        <th>Товар</th>
                        <th>Магазин</th>
                        <th>Категория</th>
                        <th>Цена</th>
                        <th>Обновлено</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($recentUpdates)): ?>
                        <tr>
                            <td colspan="5" class="text-center text-muted">Нет данных</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($recentUpdates as $update): ?>
                            <tr>
                                <td><?php echo escape($update['product_name']); ?></td>
                                <td><?php echo escape($update['store_name']); ?></td>
                                <td><?php echo escape($update['category_name'] ?? 'Без категории'); ?></td>
                                <td><strong><?php echo formatPrice($update['current_price'], $update['currency']); ?></strong></td>
                                <td><?php echo formatDate($update['last_checked']); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>

