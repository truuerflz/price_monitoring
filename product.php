<?php
require_once 'config/config.php';

$productId = $_GET['id'] ?? null;
if (!$productId) {
    header('Location: /price_monitoring/products.php');
    exit;
}

$pdo = getDBConnection();

// Получаем информацию о товаре
$stmt = $pdo->prepare("
    SELECT p.*, c.name as category_name, c.id as category_id
    FROM products p
    LEFT JOIN categories c ON p.category_id = c.id
    WHERE p.id = ?
");
$stmt->execute([$productId]);
$product = $stmt->fetch();

if (!$product) {
    header('Location: /price_monitoring/products.php');
    exit;
}

// Получаем цены в разных магазинах
$stmt = $pdo->prepare("
    SELECT ps.*, s.name as store_name, s.url as store_url, s.logo_url
    FROM product_stores ps
    JOIN stores s ON ps.store_id = s.id
    WHERE ps.product_id = ? AND ps.availability = 1
    ORDER BY ps.current_price ASC
");
$stmt->execute([$productId]);
$stores = $stmt->fetchAll();

// Проверяем, добавлен ли товар в избранное
$isFavorite = false;
if (isLoggedIn() && $_SESSION['user_role'] === 'user') {
    $isFavorite = isFavorite($_SESSION['user_id'], $productId, $pdo);
}

$pageTitle = $product['name'];
include 'includes/header.php';
?>

<div class="row mb-4">
    <div class="col-md-6">
        <?php if ($product['image_url']): ?>
            <img src="<?php echo escape($product['image_url']); ?>" 
                 class="img-fluid rounded shadow" alt="<?php echo escape($product['name']); ?>">
        <?php else: ?>
            <div class="bg-light d-flex align-items-center justify-content-center rounded shadow" style="height: 400px;">
                <i class="bi bi-image display-1 text-muted"></i>
            </div>
        <?php endif; ?>
    </div>
    <div class="col-md-6">
        <h1><?php echo escape($product['name']); ?></h1>
        
        <?php if ($product['category_name']): ?>
            <?php 
            $catColor = getCategoryColor($product['category_id']);
            $catClass = getCategoryBadgeClass($product['category_id']);
            ?>
            <span class="badge <?php echo $catClass; ?> mb-3" style="background-color: <?php echo $catColor['bg']; ?>; color: <?php echo $catColor['text']; ?>; font-size: 1rem;">
                <?php echo escape($product['category_name']); ?>
            </span>
        <?php endif; ?>
        
        <?php if ($product['description']): ?>
            <p class="lead"><?php echo escape($product['description']); ?></p>
        <?php endif; ?>
        
        <?php if ($product['manufacturer']): ?>
            <p><strong>Производитель:</strong> <?php echo escape($product['manufacturer']); ?></p>
        <?php endif; ?>
        
        <?php if ($product['barcode']): ?>
            <p><strong>Штрих-код:</strong> <code><?php echo escape($product['barcode']); ?></code></p>
        <?php endif; ?>
        
        <?php if (!empty($stores)): ?>
            <?php
            // Находим минимальную цену (первый элемент уже отсортирован по цене ASC)
            $minPrice = $stores[0]['current_price'];
            $minPriceCurrency = $stores[0]['currency'];
            
            // Проверяем, есть ли магазины с более высокой ценой (в той же валюте)
            $hasHigherPrice = false;
            if (count($stores) > 1) {
                foreach ($stores as $store) {
                    if ($store['currency'] == $minPriceCurrency && $store['current_price'] > $minPrice) {
                        $hasHigherPrice = true;
                        break;
                    }
                }
            }
            ?>
            <div class="mt-4">
                <h3>Цены в магазинах:</h3>
                <div class="list-group">
                    <?php foreach ($stores as $store): ?>
                        <?php
                        // Проверяем, является ли это лучшей ценой
                        // Показываем бейдж только если: магазинов > 1, цена минимальная, и есть магазины с более высокой ценой
                        $isBestPrice = (count($stores) > 1 && 
                                       $store['current_price'] == $minPrice && 
                                       $store['currency'] == $minPriceCurrency && 
                                       $hasHigherPrice);
                        ?>
                        <div class="list-group-item <?php echo $isBestPrice ? 'border-success border-3' : ''; ?>" 
                             style="<?php echo $isBestPrice ? 'background-color: rgba(40, 167, 69, 0.1);' : ''; ?>">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <div class="d-flex align-items-center gap-2">
                                        <?php if ($store['logo_url']): ?>
                                            <img src="<?php echo escape($store['logo_url']); ?>" 
                                                 alt="" style="height: 30px;">
                                        <?php endif; ?>
                                        <div>
                                            <strong><?php echo escape($store['store_name']); ?></strong>
                                            <?php if ($isBestPrice): ?>
                                                <span class="badge bg-success ms-2">
                                                    <i class="bi bi-star-fill"></i> Лучшая цена
                                                </span>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                    <?php if ($store['product_url']): ?>
                                        <a href="<?php echo escape($store['product_url']); ?>" 
                                           target="_blank" class="small d-block mt-1">
                                            <i class="bi bi-box-arrow-up-right"></i> Перейти в магазин
                                        </a>
                                    <?php endif; ?>
                                </div>
                                <div class="text-end">
                                    <h4 class="mb-0" style="color: <?php echo $isBestPrice ? '#28a745' : '#950740'; ?>;">
                                        <?php echo formatPrice($store['current_price'], $store['currency']); ?>
                                    </h4>
                                    <a href="/price_monitoring/price_history.php?product_store_id=<?php echo $store['id']; ?>" 
                                       class="btn btn-sm mt-2" style="background-color: #4E4E50; color: white;">
                                        <i class="bi bi-graph-up"></i> История цен
                                    </a>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php else: ?>
            <div class="alert alert-warning mt-4">
                <i class="bi bi-exclamation-triangle"></i> Цены на этот товар пока не указаны
            </div>
        <?php endif; ?>
        
        <?php if (isLoggedIn() && $_SESSION['user_role'] === 'user'): ?>
            <div class="mt-4">
                <button id="favoriteBtn" class="btn btn-lg <?php echo $isFavorite ? 'btn-danger' : 'btn-outline-danger'; ?>" 
                        data-product-id="<?php echo $productId; ?>">
                    <i class="bi bi-heart<?php echo $isFavorite ? '-fill' : ''; ?>"></i> 
                    <?php echo $isFavorite ? 'В избранном' : 'Добавить в избранное'; ?>
                </button>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php if (isLoggedIn() && $_SESSION['user_role'] === 'user'): ?>
<script>
document.addEventListener('DOMContentLoaded', function() {
    const btn = document.getElementById('favoriteBtn');
    if (btn) {
        btn.addEventListener('click', function() {
            const productId = this.dataset.productId;
            const isFavorite = this.classList.contains('btn-danger');
            const action = isFavorite ? 'remove' : 'add';
            
            fetch('/price_monitoring/api/favorite.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    product_id: productId,
                    action: action
                })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    if (data.is_favorite) {
                        btn.classList.remove('btn-outline-danger');
                        btn.classList.add('btn-danger');
                        btn.innerHTML = '<i class="bi bi-heart-fill"></i> В избранном';
                    } else {
                        btn.classList.remove('btn-danger');
                        btn.classList.add('btn-outline-danger');
                        btn.innerHTML = '<i class="bi bi-heart"></i> Добавить в избранное';
                    }
                } else {
                    alert('Ошибка: ' + data.message);
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Произошла ошибка');
            });
        });
    }
});
</script>
<?php endif; ?>

<?php include 'includes/footer.php'; ?>

