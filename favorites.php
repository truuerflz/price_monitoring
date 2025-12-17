<?php
require_once 'config/config.php';
requireLogin();

$pdo = getDBConnection();
$userId = $_SESSION['user_id'];

// Обработка удаления из избранного
if (isset($_GET['remove']) && is_numeric($_GET['remove'])) {
    removeFromFavorites($userId, $_GET['remove'], $pdo);
    header('Location: /price_monitoring/favorites.php');
    exit;
}

// Получаем избранные товары
$favorites = getFavorites($userId, $pdo);

$pageTitle = 'Избранное';
include 'includes/header.php';
?>

<div class="row mb-4">
    <div class="col-12">
        <h1><i class="bi bi-heart-fill"></i> Избранное</h1>
        <p class="text-muted">Товары, которые вы добавили в избранное</p>
    </div>
</div>

<?php if (empty($favorites)): ?>
    <div class="alert alert-info">
        <i class="bi bi-info-circle"></i> У вас пока нет товаров в избранном.
        <br>
        <a href="/price_monitoring/products.php" class="btn btn-primary mt-2">
            <i class="bi bi-box"></i> Перейти к каталогу товаров
        </a>
    </div>
<?php else: ?>
    <div class="row">
        <?php foreach ($favorites as $product): ?>
            <div class="col-md-4 mb-4">
                <div class="card h-100 shadow-sm">
                    <?php if ($product['image_url']): ?>
                        <img src="<?php echo escape($product['image_url']); ?>" 
                             class="card-img-top" alt="<?php echo escape($product['name']); ?>" 
                             style="height: 250px; object-fit: cover;">
                    <?php else: ?>
                        <div class="card-img-top bg-light d-flex align-items-center justify-content-center" 
                             style="height: 250px;">
                            <i class="bi bi-image display-4 text-muted"></i>
                        </div>
                    <?php endif; ?>
                    <div class="card-body">
                        <h5 class="card-title"><?php echo escape($product['name']); ?></h5>
                        <?php if ($product['category_name']): ?>
                            <?php 
                            $catColor = getCategoryColor($product['category_id'] ?? 0);
                            $catClass = getCategoryBadgeClass($product['category_id'] ?? 0);
                            ?>
                            <span class="badge <?php echo $catClass; ?> mb-2" style="background-color: <?php echo $catColor['bg']; ?>; color: <?php echo $catColor['text']; ?>;">
                                <?php echo escape($product['category_name']); ?>
                            </span>
                        <?php endif; ?>
                        <?php if ($product['description']): ?>
                            <p class="card-text text-muted small">
                                <?php echo escape(substr($product['description'], 0, 100)); ?>
                                <?php echo strlen($product['description']) > 100 ? '...' : ''; ?>
                            </p>
                        <?php endif; ?>
                        <?php
                        $minPrice = getMinPrice($product['id'], $pdo);
                        $maxPrice = getMaxPrice($product['id'], $pdo);
                        ?>
                        <?php if ($minPrice): ?>
                            <p class="mb-0">
                                <strong class="fs-5" style="color: #950740;">
                                    от <?php echo formatPrice($minPrice, 'BYN'); ?>
                                </strong>
                                <?php if ($minPrice != $maxPrice): ?>
                                    <br><small class="text-muted">
                                        до <?php echo formatPrice($maxPrice, 'BYN'); ?>
                                    </small>
                                <?php endif; ?>
                            </p>
                        <?php else: ?>
                            <p class="text-muted">Цена не указана</p>
                        <?php endif; ?>
                    </div>
                    <div class="card-footer">
                        <div class="d-flex gap-2">
                            <a href="/price_monitoring/product.php?id=<?php echo $product['id']; ?>" 
                               class="btn btn-primary btn-sm flex-fill">
                                <i class="bi bi-eye"></i> Подробнее
                            </a>
                            <a href="?remove=<?php echo $product['id']; ?>" 
                               class="btn btn-outline-danger btn-sm"
                               onclick="return confirm('Удалить из избранного?');">
                                <i class="bi bi-heartbreak"></i>
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php include 'includes/footer.php'; ?>

