<?php
require_once 'config/config.php';

$pdo = getDBConnection();

// Получаем список магазинов
$stores = $pdo->query("
    SELECT s.*, COUNT(DISTINCT ps.product_id) as product_count
    FROM stores s
    LEFT JOIN product_stores ps ON s.id = ps.store_id AND ps.availability = 1
    WHERE s.is_active = 1
    GROUP BY s.id
    ORDER BY s.name
")->fetchAll();

$pageTitle = 'Магазины';
include 'includes/header.php';
?>

<div class="row mb-4">
    <div class="col-12">
        <h1><i class="bi bi-shop"></i> Онлайн-магазины</h1>
        <p class="text-muted">Список магазинов, цены которых отслеживаются в системе</p>
    </div>
</div>

<div class="row">
    <?php if (empty($stores)): ?>
        <div class="col-12">
            <div class="alert alert-info">
                <i class="bi bi-info-circle"></i> Магазины не найдены
            </div>
        </div>
    <?php else: ?>
        <?php foreach ($stores as $store): ?>
            <div class="col-md-6 mb-4">
                <div class="card h-100 shadow-sm">
                    <div class="card-body">
                        <div class="d-flex align-items-start">
                            <?php if ($store['logo_url']): ?>
                                <img src="<?php echo escape($store['logo_url']); ?>" 
                                     alt="<?php echo escape($store['name']); ?>" 
                                     class="me-3" style="height: 60px; width: auto;">
                            <?php else: ?>
                                <div class="bg-light d-flex align-items-center justify-content-center me-3" 
                                     style="height: 60px; width: 60px;">
                                    <i class="bi bi-shop display-6 text-muted"></i>
                                </div>
                            <?php endif; ?>
                            <div class="flex-grow-1">
                                <h5 class="card-title mb-1"><?php echo escape($store['name']); ?></h5>
                                <?php if ($store['description']): ?>
                                    <p class="card-text text-muted small"><?php echo escape($store['description']); ?></p>
                                <?php endif; ?>
                                <p class="mb-0">
                                    <span class="badge" style="background-color: #4E4E50; color: white;">
                                        <?php echo $store['product_count']; ?> товаров
                                    </span>
                                </p>
                            </div>
                        </div>
                    </div>
                    <div class="card-footer">
                        <a href="<?php echo escape($store['url']); ?>" 
                           target="_blank" 
                           class="btn btn-primary btn-sm w-100">
                            <i class="bi bi-box-arrow-up-right"></i> Перейти в магазин
                        </a>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>

<?php include 'includes/footer.php'; ?>

