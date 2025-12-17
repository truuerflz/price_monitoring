<?php
require_once 'config/config.php';

$pdo = getDBConnection();

// Фильтры
$categoryId = $_GET['category'] ?? null;
$search = $_GET['search'] ?? '';
$storeId = $_GET['store'] ?? null;

// Получаем категории для фильтра
$categories = $pdo->query("SELECT * FROM categories ORDER BY name")->fetchAll();

// Получаем магазины для фильтра
$stores = $pdo->query("SELECT * FROM stores WHERE is_active = 1 ORDER BY name")->fetchAll();

// Построение запроса
$sql = "
    SELECT 
        p.id,
        p.name,
        p.description,
        p.image_url,
        c.name as category_name,
        MIN(ps.current_price) as min_price,
        MAX(ps.current_price) as max_price,
        ps.currency,
        COUNT(DISTINCT ps.store_id) as store_count
    FROM products p
    LEFT JOIN categories c ON p.category_id = c.id
    LEFT JOIN product_stores ps ON p.id = ps.product_id AND ps.availability = 1
    WHERE 1=1
";

$params = [];

if ($categoryId) {
    $sql .= " AND p.category_id = ?";
    $params[] = $categoryId;
}

if ($search) {
    $sql .= " AND (p.name LIKE ? OR p.description LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

if ($storeId) {
    $sql .= " AND ps.store_id = ?";
    $params[] = $storeId;
}

$sql .= " GROUP BY p.id, p.name, p.description, p.image_url, c.name, ps.currency";
$sql .= " ORDER BY p.name ASC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$products = $stmt->fetchAll();

$pageTitle = 'Каталог товаров';
include 'includes/header.php';
?>

<div class="row mb-4">
    <div class="col-12">
        <h1><i class="bi bi-box"></i> Каталог товаров</h1>
    </div>
</div>

<!-- Фильтры -->
<div class="card mb-4">
    <div class="card-body">
        <form method="GET" class="row g-3">
            <div class="col-md-4">
                <label for="search" class="form-label">Поиск</label>
                <input type="text" class="form-control" id="search" name="search" 
                       value="<?php echo escape($search); ?>" placeholder="Название товара...">
            </div>
            <div class="col-md-3">
                <label for="category" class="form-label">Категория</label>
                <select class="form-select" id="category" name="category">
                    <option value="">Все категории</option>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?php echo $cat['id']; ?>" 
                                <?php echo $categoryId == $cat['id'] ? 'selected' : ''; ?>>
                            <?php echo escape($cat['name']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3">
                <label for="store" class="form-label">Магазин</label>
                <select class="form-select" id="store" name="store">
                    <option value="">Все магазины</option>
                    <?php foreach ($stores as $store): ?>
                        <option value="<?php echo $store['id']; ?>" 
                                <?php echo $storeId == $store['id'] ? 'selected' : ''; ?>>
                            <?php echo escape($store['name']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2 d-flex align-items-end">
                <button type="submit" class="btn btn-primary w-100">
                    <i class="bi bi-search"></i> Найти
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Список товаров -->
<div class="row">
    <?php if (empty($products)): ?>
        <div class="col-12">
            <div class="alert alert-info">
                <i class="bi bi-info-circle"></i> Товары не найдены
            </div>
        </div>
    <?php else: ?>
        <?php foreach ($products as $product): ?>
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
                        <?php if ($product['min_price']): ?>
                            <p class="mb-0">
                                <strong class="fs-5" style="color: #950740;">
                                    от <?php echo formatPrice($product['min_price'], $product['currency']); ?>
                                </strong>
                                <?php if ($product['min_price'] != $product['max_price']): ?>
                                    <br><small class="text-muted">
                                        до <?php echo formatPrice($product['max_price'], $product['currency']); ?>
                                    </small>
                                <?php endif; ?>
                            </p>
                            <p class="text-muted small mt-2">
                                <i class="bi bi-shop"></i> В <?php echo $product['store_count']; ?> магазинах
                            </p>
                        <?php else: ?>
                            <p class="text-muted">Цена не указана</p>
                        <?php endif; ?>
                    </div>
                    <div class="card-footer">
                        <a href="/price_monitoring/product.php?id=<?php echo $product['id']; ?>" 
                           class="btn btn-primary btn-sm w-100">
                            <i class="bi bi-eye"></i> Подробнее
                        </a>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>

<?php include 'includes/footer.php'; ?>

