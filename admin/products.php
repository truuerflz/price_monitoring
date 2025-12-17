<?php
require_once '../config/config.php';
requireModeratorOrAdmin();

$pdo = getDBConnection();
$message = '';
$messageType = '';

// Обработка действий
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'add') {
        $name = $_POST['name'] ?? '';
        $description = $_POST['description'] ?? '';
        $categoryId = $_POST['category_id'] ?: null;
        $imageUrl = $_POST['image_url'] ?? '';
        $barcode = $_POST['barcode'] ?? '';
        $manufacturer = $_POST['manufacturer'] ?? '';
        
        if ($name) {
            $stmt = $pdo->prepare("
                INSERT INTO products (name, description, category_id, image_url, barcode, manufacturer) 
                VALUES (?, ?, ?, ?, ?, ?)
            ");
            if ($stmt->execute([$name, $description ?: null, $categoryId, $imageUrl ?: null, $barcode ?: null, $manufacturer ?: null])) {
                $message = 'Товар успешно добавлен';
                $messageType = 'success';
            } else {
                $message = 'Ошибка при добавлении товара';
                $messageType = 'danger';
            }
        }
    } elseif ($action === 'edit') {
        $id = $_POST['id'] ?? 0;
        $name = $_POST['name'] ?? '';
        $description = $_POST['description'] ?? '';
        $categoryId = $_POST['category_id'] ?: null;
        $imageUrl = $_POST['image_url'] ?? '';
        $barcode = $_POST['barcode'] ?? '';
        $manufacturer = $_POST['manufacturer'] ?? '';
        
        if ($id && $name) {
            $stmt = $pdo->prepare("
                UPDATE products 
                SET name = ?, description = ?, category_id = ?, image_url = ?, barcode = ?, manufacturer = ?
                WHERE id = ?
            ");
            if ($stmt->execute([$name, $description ?: null, $categoryId, $imageUrl ?: null, $barcode ?: null, $manufacturer ?: null, $id])) {
                $message = 'Товар успешно обновлен';
                $messageType = 'success';
            } else {
                $message = 'Ошибка при обновлении товара';
                $messageType = 'danger';
            }
        }
    } elseif ($action === 'delete') {
        // Только администратор может удалять товары
        if (!isAdmin()) {
            $message = 'Недостаточно прав для удаления товаров';
            $messageType = 'danger';
        } else {
            $id = $_POST['id'] ?? 0;
            if ($id) {
                $stmt = $pdo->prepare("DELETE FROM products WHERE id = ?");
                if ($stmt->execute([$id])) {
                    $message = 'Товар успешно удален';
                    $messageType = 'success';
                } else {
                    $message = 'Ошибка при удалении товара';
                    $messageType = 'danger';
                }
            }
        }
    }
}

// Получаем список товаров
$products = $pdo->query("
    SELECT p.*, c.name as category_name,
           COUNT(ps.id) as store_count
    FROM products p
    LEFT JOIN categories c ON p.category_id = c.id
    LEFT JOIN product_stores ps ON p.id = ps.product_id
    GROUP BY p.id
    ORDER BY p.name
")->fetchAll();

// Получаем категории для формы
$categories = $pdo->query("SELECT * FROM categories ORDER BY name")->fetchAll();

// Режим редактирования/добавления
$editMode = isset($_GET['action']) && ($_GET['action'] === 'add' || $_GET['action'] === 'edit');
$editProduct = null;
if (isset($_GET['action']) && $_GET['action'] === 'edit' && isset($_GET['id'])) {
    $stmt = $pdo->prepare("SELECT * FROM products WHERE id = ?");
    $stmt->execute([$_GET['id']]);
    $editProduct = $stmt->fetch();
}

$pageTitle = 'Управление товарами';
include '../includes/header.php';
?>

<?php if ($message): ?>
    <div class="alert alert-<?php echo $messageType; ?> alert-dismissible fade show">
        <?php echo escape($message); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<div class="row mb-4">
    <div class="col-12 d-flex justify-content-between align-items-center">
        <h1><i class="bi bi-box"></i> Управление товарами</h1>
        <?php if (!$editMode): ?>
            <a href="?action=add" class="btn btn-primary">
                <i class="bi bi-plus-circle"></i> Добавить товар
            </a>
        <?php else: ?>
            <a href="products.php" class="btn btn-secondary">
                <i class="bi bi-arrow-left"></i> Назад к списку
            </a>
        <?php endif; ?>
    </div>
</div>

<?php if ($editMode): ?>
    <!-- Форма добавления/редактирования -->
    <div class="row">
        <div class="col-md-8">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0"><?php echo $editProduct ? 'Редактировать товар' : 'Добавить товар'; ?></h5>
                </div>
                <div class="card-body">
                    <form method="POST">
                        <input type="hidden" name="action" value="<?php echo $editProduct ? 'edit' : 'add'; ?>">
                        <?php if ($editProduct): ?>
                            <input type="hidden" name="id" value="<?php echo $editProduct['id']; ?>">
                        <?php endif; ?>
                        
                        <div class="mb-3">
                            <label for="name" class="form-label">Название товара *</label>
                            <input type="text" class="form-control" id="name" name="name" 
                                   value="<?php echo $editProduct ? escape($editProduct['name']) : ''; ?>" required>
                        </div>
                        
                        <div class="mb-3">
                            <label for="description" class="form-label">Описание</label>
                            <textarea class="form-control" id="description" name="description" rows="4"><?php echo $editProduct ? escape($editProduct['description']) : ''; ?></textarea>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="category_id" class="form-label">Категория</label>
                                <select class="form-select" id="category_id" name="category_id">
                                    <option value="">Без категории</option>
                                    <?php foreach ($categories as $cat): ?>
                                        <option value="<?php echo $cat['id']; ?>" 
                                                <?php echo ($editProduct && $editProduct['category_id'] == $cat['id']) ? 'selected' : ''; ?>>
                                            <?php echo escape($cat['name']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="manufacturer" class="form-label">Производитель</label>
                                <input type="text" class="form-control" id="manufacturer" name="manufacturer" 
                                       value="<?php echo $editProduct ? escape($editProduct['manufacturer']) : ''; ?>">
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="barcode" class="form-label">Штрих-код</label>
                                <input type="text" class="form-control" id="barcode" name="barcode" 
                                       value="<?php echo $editProduct ? escape($editProduct['barcode']) : ''; ?>">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="image_url" class="form-label">URL изображения</label>
                                <input type="url" class="form-control" id="image_url" name="image_url" 
                                       value="<?php echo $editProduct ? escape($editProduct['image_url']) : ''; ?>">
                            </div>
                        </div>
                        
                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-check"></i> <?php echo $editProduct ? 'Сохранить' : 'Добавить'; ?>
                        </button>
                        <a href="products.php" class="btn btn-secondary">Отмена</a>
                    </form>
                </div>
            </div>
        </div>
    </div>
<?php else: ?>
    <!-- Список товаров -->
    <div class="table-responsive">
        <table class="table table-striped table-hover">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Название</th>
                    <th>Категория</th>
                    <th>Производитель</th>
                    <th>Магазинов</th>
                    <th>Создан</th>
                    <th>Действия</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($products)): ?>
                    <tr>
                        <td colspan="7" class="text-center text-muted">Товары не найдены</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($products as $product): ?>
                        <tr>
                            <td><?php echo $product['id']; ?></td>
                            <td>
                                <strong><?php echo escape($product['name']); ?></strong>
                                <?php if ($product['image_url']): ?>
                                    <br><img src="<?php echo escape($product['image_url']); ?>" 
                                             alt="" style="height: 40px; margin-top: 5px;">
                                <?php endif; ?>
                            </td>
                            <td><?php echo escape($product['category_name'] ?? 'Без категории'); ?></td>
                            <td><?php echo escape($product['manufacturer'] ?? '-'); ?></td>
                            <td>
                                <span class="badge" style="background-color: #4E4E50; color: white;"><?php echo $product['store_count']; ?></span>
                            </td>
                            <td><?php echo formatDate($product['created_at'], 'd.m.Y'); ?></td>
                            <td>
                                <a href="/price_monitoring/product.php?id=<?php echo $product['id']; ?>" 
                                   class="btn btn-sm" style="background-color: #4E4E50; color: white;" target="_blank">
                                    <i class="bi bi-eye"></i>
                                </a>
                                <a href="?action=edit&id=<?php echo $product['id']; ?>" 
                                   class="btn btn-sm btn-warning">
                                    <i class="bi bi-pencil"></i>
                                </a>
                                <?php if (isAdmin()): ?>
                                <form method="POST" style="display: inline;" 
                                      onsubmit="return confirm('Удалить товар?');">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?php echo $product['id']; ?>">
                                    <button type="submit" class="btn btn-sm btn-danger">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </form>
                                <?php endif; ?>
                                <a href="product_stores.php?product_id=<?php echo $product['id']; ?>" 
                                   class="btn btn-sm" style="background-color: #950740; color: white;">
                                    <i class="bi bi-shop"></i> Магазины
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>

<?php include '../includes/footer.php'; ?>

