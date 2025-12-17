<?php
require_once '../config/config.php';
requireModeratorOrAdmin();

$productId = $_GET['product_id'] ?? null;
if (!$productId) {
    header('Location: products.php');
    exit;
}

$pdo = getDBConnection();
$message = '';
$messageType = '';

// Получаем информацию о товаре
$stmt = $pdo->prepare("SELECT * FROM products WHERE id = ?");
$stmt->execute([$productId]);
$product = $stmt->fetch();

if (!$product) {
    header('Location: products.php');
    exit;
}

// Обработка действий
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'add') {
        $storeId = $_POST['store_id'] ?? 0;
        $productUrl = $_POST['product_url'] ?? '';
        $price = $_POST['price'] ?? 0;
        $currency = $_POST['currency'] ?? 'BYN';
        $availability = isset($_POST['availability']) ? 1 : 0;
        
        if ($storeId && $price > 0) {
            try {
                $pdo->beginTransaction();
                
                // Добавляем связь товара с магазином
                $stmt = $pdo->prepare("
                    INSERT INTO product_stores (product_id, store_id, product_url, current_price, currency, availability, last_checked) 
                    VALUES (?, ?, ?, ?, ?, ?, NOW())
                ");
                $stmt->execute([$productId, $storeId, $productUrl ?: null, $price, $currency, $availability]);
                
                // Получаем ID созданной связи
                $productStoreId = $pdo->lastInsertId();
                
                // Сразу добавляем начальную цену в историю
                $stmt = $pdo->prepare("
                    INSERT INTO price_history (product_store_id, price, currency, recorded_at) 
                    VALUES (?, ?, ?, NOW())
                ");
                $stmt->execute([$productStoreId, $price, $currency]);
                
                $pdo->commit();
                
                $message = 'Связь товара с магазином успешно добавлена';
                $messageType = 'success';
            } catch (PDOException $e) {
                $pdo->rollBack();
                $message = 'Ошибка: возможно, связь уже существует. ' . $e->getMessage();
                $messageType = 'danger';
            }
        }
    } elseif ($action === 'edit') {
        $id = $_POST['id'] ?? 0;
        $productUrl = $_POST['product_url'] ?? '';
        $price = floatval($_POST['price'] ?? 0);
        $currency = $_POST['currency'] ?? 'BYN';
        $availability = isset($_POST['availability']) ? 1 : 0;
        
        if ($id && $price > 0) {
            // Получаем старую цену ДО обновления
            $stmt = $pdo->prepare("SELECT current_price, currency FROM product_stores WHERE id = ?");
            $stmt->execute([$id]);
            $oldData = $stmt->fetch();
            $oldPrice = $oldData ? floatval($oldData['current_price']) : 0;
            $oldCurrency = $oldData['currency'] ?? 'BYN';
            
            // Проверяем, есть ли записи в истории для этой связи
            $historyCheck = $pdo->prepare("SELECT COUNT(*) FROM price_history WHERE product_store_id = ?");
            $historyCheck->execute([$id]);
            $hasHistory = $historyCheck->fetchColumn() > 0;
            
            // Если истории нет, создаем начальную запись со старой ценой
            if (!$hasHistory && $oldPrice > 0) {
                // Получаем дату создания связи для начальной записи
                $createdStmt = $pdo->prepare("SELECT created_at FROM product_stores WHERE id = ?");
                $createdStmt->execute([$id]);
                $createdData = $createdStmt->fetch();
                $createdDate = $createdData['created_at'] ?? date('Y-m-d H:i:s');
                
                // Создаем начальную запись в истории
                $stmt = $pdo->prepare("
                    INSERT INTO price_history (product_store_id, price, currency, recorded_at) 
                    VALUES (?, ?, ?, ?)
                ");
                $stmt->execute([$id, $oldPrice, $oldCurrency, $createdDate]);
            }
            
            // Обновляем данные в product_stores
            $stmt = $pdo->prepare("
                UPDATE product_stores 
                SET product_url = ?, current_price = ?, currency = ?, availability = ?, last_checked = NOW()
                WHERE id = ?
            ");
            $stmt->execute([$productUrl ?: null, $price, $currency, $availability, $id]);
            
            // Если цена изменилась, добавляем новую запись в историю
            if (abs($oldPrice - $price) > 0.01) { // Учитываем возможные погрешности float
                $stmt = $pdo->prepare("
                    INSERT INTO price_history (product_store_id, price, currency, recorded_at) 
                    VALUES (?, ?, ?, NOW())
                ");
                $stmt->execute([$id, $price, $currency]);
            }
            
            $message = 'Информация успешно обновлена';
            $messageType = 'success';
        }
    } elseif ($action === 'delete') {
        if (!isAdmin()) {
            $message = 'Недостаточно прав для удаления связей';
            $messageType = 'danger';
        } else {
            $id = $_POST['id'] ?? 0;
            if ($id) {
                $stmt = $pdo->prepare("DELETE FROM product_stores WHERE id = ?");
                $stmt->execute([$id]);
                $message = 'Связь успешно удалена';
                $messageType = 'success';
            }
        }
    }
}

// Получаем связи товара с магазинами
$productStores = $pdo->prepare("
    SELECT ps.*, s.name as store_name, s.url as store_url
    FROM product_stores ps
    JOIN stores s ON ps.store_id = s.id
    WHERE ps.product_id = ?
    ORDER BY ps.current_price ASC
");
$productStores->execute([$productId]);
$stores = $productStores->fetchAll();

// Получаем список всех магазинов
$allStores = $pdo->query("SELECT * FROM stores WHERE is_active = 1 ORDER BY name")->fetchAll();

$editMode = isset($_GET['action']) && ($_GET['action'] === 'add' || $_GET['action'] === 'edit');
$editProductStore = null;
if (isset($_GET['action']) && $_GET['action'] === 'edit' && isset($_GET['id'])) {
    $stmt = $pdo->prepare("SELECT * FROM product_stores WHERE id = ?");
    $stmt->execute([$_GET['id']]);
    $editProductStore = $stmt->fetch();
}

$pageTitle = 'Управление магазинами для товара';
include '../includes/header.php';
?>

<?php if ($message): ?>
    <div class="alert alert-<?php echo $messageType; ?> alert-dismissible fade show">
        <?php echo escape($message); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<div class="row mb-4">
    <div class="col-12">
        <h1><i class="bi bi-link-45deg"></i> Управление магазинами для товара</h1>
        <p class="lead">Товар: <strong><?php echo escape($product['name']); ?></strong></p>
        <a href="products.php" class="btn btn-secondary">
            <i class="bi bi-arrow-left"></i> Назад к товарам
        </a>
    </div>
</div>

<?php if ($editMode): ?>
    <div class="row">
        <div class="col-md-8">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0"><?php echo $editProductStore ? 'Редактировать связь' : 'Добавить магазин'; ?></h5>
                </div>
                <div class="card-body">
                    <form method="POST">
                        <input type="hidden" name="action" value="<?php echo $editProductStore ? 'edit' : 'add'; ?>">
                        <?php if ($editProductStore): ?>
                            <input type="hidden" name="id" value="<?php echo $editProductStore['id']; ?>">
                        <?php endif; ?>
                        
                        <?php if (!$editProductStore): ?>
                            <div class="mb-3">
                                <label for="store_id" class="form-label">Магазин *</label>
                                <select class="form-select" id="store_id" name="store_id" required>
                                    <option value="">Выберите магазин</option>
                                    <?php foreach ($allStores as $store): ?>
                                        <?php
                                        // Проверяем, не добавлен ли уже этот магазин
                                        $exists = false;
                                        foreach ($stores as $ps) {
                                            if ($ps['store_id'] == $store['id']) {
                                                $exists = true;
                                                break;
                                            }
                                        }
                                        ?>
                                        <?php if (!$exists || ($editProductStore && $editProductStore['store_id'] == $store['id'])): ?>
                                            <option value="<?php echo $store['id']; ?>" 
                                                    <?php echo ($editProductStore && $editProductStore['store_id'] == $store['id']) ? 'selected' : ''; ?>>
                                                <?php echo escape($store['name']); ?>
                                            </option>
                                        <?php endif; ?>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        <?php endif; ?>
                        
                        <div class="mb-3">
                            <label for="product_url" class="form-label">URL товара в магазине</label>
                            <input type="url" class="form-control" id="product_url" name="product_url" 
                                   value="<?php echo $editProductStore ? escape($editProductStore['product_url']) : ''; ?>">
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="price" class="form-label">Цена *</label>
                                <input type="number" step="0.01" min="0" class="form-control" id="price" name="price" 
                                       value="<?php echo $editProductStore ? $editProductStore['current_price'] : ''; ?>" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="currency" class="form-label">Валюта</label>
                                <select class="form-select" id="currency" name="currency">
                                    <option value="BYN" <?php echo (!$editProductStore || $editProductStore['currency'] === 'BYN') ? 'selected' : ''; ?>>BYN (Br)</option>
                                    <option value="RUB" <?php echo ($editProductStore && $editProductStore['currency'] === 'RUB') ? 'selected' : ''; ?>>RUB (₽)</option>
                                    <option value="USD" <?php echo ($editProductStore && $editProductStore['currency'] === 'USD') ? 'selected' : ''; ?>>USD ($)</option>
                                    <option value="EUR" <?php echo ($editProductStore && $editProductStore['currency'] === 'EUR') ? 'selected' : ''; ?>>EUR (€)</option>
                                </select>
                            </div>
                        </div>
                        
                        <div class="mb-3 form-check">
                            <input type="checkbox" class="form-check-input" id="availability" name="availability" 
                                   <?php echo ($editProductStore && $editProductStore['availability']) || !$editProductStore ? 'checked' : ''; ?>>
                            <label class="form-check-label" for="availability">
                                Товар доступен
                            </label>
                        </div>
                        
                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-check"></i> <?php echo $editProductStore ? 'Сохранить' : 'Добавить'; ?>
                        </button>
                        <a href="product_stores.php?product_id=<?php echo $productId; ?>" class="btn btn-secondary">Отмена</a>
                    </form>
                </div>
            </div>
        </div>
    </div>
<?php else: ?>
    <div class="row mb-3">
        <div class="col-12">
            <a href="?product_id=<?php echo $productId; ?>&action=add" class="btn btn-primary">
                <i class="bi bi-plus-circle"></i> Добавить магазин
            </a>
        </div>
    </div>
    
    <div class="table-responsive">
        <table class="table table-striped table-hover">
            <thead>
                <tr>
                    <th>Магазин</th>
                    <th>Цена</th>
                    <th>URL товара</th>
                    <th>Доступность</th>
                    <th>Последняя проверка</th>
                    <th>Действия</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($stores)): ?>
                    <tr>
                        <td colspan="6" class="text-center text-muted">Товар не добавлен ни в один магазин</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($stores as $ps): ?>
                        <tr>
                            <td><strong><?php echo escape($ps['store_name']); ?></strong></td>
                            <td>
                                <strong style="color: #950740;"><?php echo formatPrice($ps['current_price'], $ps['currency']); ?></strong>
                            </td>
                            <td>
                                <?php if ($ps['product_url']): ?>
                                    <a href="<?php echo escape($ps['product_url']); ?>" target="_blank">
                                        <i class="bi bi-box-arrow-up-right"></i> Ссылка
                                    </a>
                                <?php else: ?>
                                    <span class="text-muted">Не указана</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($ps['availability']): ?>
                                    <span class="badge" style="background-color: #950740; color: white;">Доступен</span>
                                <?php else: ?>
                                    <span class="badge" style="background-color: #4E4E50; color: white;">Недоступен</span>
                                <?php endif; ?>
                            </td>
                            <td><?php echo $ps['last_checked'] ? formatDate($ps['last_checked']) : 'Никогда'; ?></td>
                            <td>
                                <a href="/price_monitoring/price_history.php?product_store_id=<?php echo $ps['id']; ?>" 
                                   class="btn btn-sm" style="background-color: #4E4E50; color: white;" target="_blank">
                                    <i class="bi bi-graph-up"></i> График
                                </a>
                                <a href="test_price_history.php?id=<?php echo $ps['id']; ?>" 
                                   class="btn btn-sm" style="background-color: #C3073F; color: white;" target="_blank">
                                    <i class="bi bi-list"></i> Тест
                                </a>
                                <a href="?product_id=<?php echo $productId; ?>&action=edit&id=<?php echo $ps['id']; ?>" 
                                   class="btn btn-sm btn-warning">
                                    <i class="bi bi-pencil"></i>
                                </a>
                                <?php if (isAdmin()): ?>
                                <form method="POST" style="display: inline;" 
                                      onsubmit="return confirm('Удалить связь?');">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?php echo $ps['id']; ?>">
                                    <button type="submit" class="btn btn-sm btn-danger">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </form>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>

<?php include '../includes/footer.php'; ?>

