<?php
require_once '../config/config.php';
requireModeratorOrAdmin();

$pdo = getDBConnection();
$message = '';
$messageType = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'add') {
        $name = $_POST['name'] ?? '';
        $url = $_POST['url'] ?? '';
        $logoUrl = $_POST['logo_url'] ?? '';
        $description = $_POST['description'] ?? '';
        $isActive = isset($_POST['is_active']) ? 1 : 0;
        
        if ($name && $url) {
            $stmt = $pdo->prepare("
                INSERT INTO stores (name, url, logo_url, description, is_active) 
                VALUES (?, ?, ?, ?, ?)
            ");
            if ($stmt->execute([$name, $url, $logoUrl ?: null, $description ?: null, $isActive])) {
                $message = 'Магазин успешно добавлен';
                $messageType = 'success';
            }
        }
    } elseif ($action === 'edit') {
        $id = $_POST['id'] ?? 0;
        $name = $_POST['name'] ?? '';
        $url = $_POST['url'] ?? '';
        $logoUrl = $_POST['logo_url'] ?? '';
        $description = $_POST['description'] ?? '';
        $isActive = isset($_POST['is_active']) ? 1 : 0;
        
        if ($id && $name && $url) {
            $stmt = $pdo->prepare("
                UPDATE stores 
                SET name = ?, url = ?, logo_url = ?, description = ?, is_active = ?
                WHERE id = ?
            ");
            if ($stmt->execute([$name, $url, $logoUrl ?: null, $description ?: null, $isActive, $id])) {
                $message = 'Магазин успешно обновлен';
                $messageType = 'success';
            }
        }
    } elseif ($action === 'delete') {
        if (!isAdmin()) {
            $message = 'Недостаточно прав для удаления магазинов';
            $messageType = 'danger';
        } else {
            $id = $_POST['id'] ?? 0;
            if ($id) {
                $stmt = $pdo->prepare("DELETE FROM stores WHERE id = ?");
                if ($stmt->execute([$id])) {
                    $message = 'Магазин успешно удален';
                    $messageType = 'success';
                }
            }
        }
    }
}

$stores = $pdo->query("
    SELECT s.*, COUNT(ps.product_id) as product_count
    FROM stores s
    LEFT JOIN product_stores ps ON s.id = ps.store_id
    GROUP BY s.id
    ORDER BY s.name
")->fetchAll();

$editMode = isset($_GET['action']) && ($_GET['action'] === 'add' || $_GET['action'] === 'edit');
$editStore = null;
if (isset($_GET['action']) && $_GET['action'] === 'edit' && isset($_GET['id'])) {
    $stmt = $pdo->prepare("SELECT * FROM stores WHERE id = ?");
    $stmt->execute([$_GET['id']]);
    $editStore = $stmt->fetch();
}

$pageTitle = 'Управление магазинами';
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
        <h1><i class="bi bi-shop"></i> Управление магазинами</h1>
        <?php if (!$editMode): ?>
            <a href="?action=add" class="btn btn-primary">
                <i class="bi bi-plus-circle"></i> Добавить магазин
            </a>
        <?php else: ?>
            <a href="stores.php" class="btn btn-secondary">
                <i class="bi bi-arrow-left"></i> Назад
            </a>
        <?php endif; ?>
    </div>
</div>

<?php if ($editMode): ?>
    <div class="row">
        <div class="col-md-8">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0"><?php echo $editStore ? 'Редактировать магазин' : 'Добавить магазин'; ?></h5>
                </div>
                <div class="card-body">
                    <form method="POST">
                        <input type="hidden" name="action" value="<?php echo $editStore ? 'edit' : 'add'; ?>">
                        <?php if ($editStore): ?>
                            <input type="hidden" name="id" value="<?php echo $editStore['id']; ?>">
                        <?php endif; ?>
                        
                        <div class="mb-3">
                            <label for="name" class="form-label">Название магазина *</label>
                            <input type="text" class="form-control" id="name" name="name" 
                                   value="<?php echo $editStore ? escape($editStore['name']) : ''; ?>" required>
                        </div>
                        
                        <div class="mb-3">
                            <label for="url" class="form-label">URL магазина *</label>
                            <input type="url" class="form-control" id="url" name="url" 
                                   value="<?php echo $editStore ? escape($editStore['url']) : ''; ?>" required>
                        </div>
                        
                        <div class="mb-3">
                            <label for="logo_url" class="form-label">URL логотипа</label>
                            <input type="url" class="form-control" id="logo_url" name="logo_url" 
                                   value="<?php echo $editStore ? escape($editStore['logo_url']) : ''; ?>">
                        </div>
                        
                        <div class="mb-3">
                            <label for="description" class="form-label">Описание</label>
                            <textarea class="form-control" id="description" name="description" rows="3"><?php echo $editStore ? escape($editStore['description']) : ''; ?></textarea>
                        </div>
                        
                        <div class="mb-3 form-check">
                            <input type="checkbox" class="form-check-input" id="is_active" name="is_active" 
                                   <?php echo ($editStore && $editStore['is_active']) || !$editStore ? 'checked' : ''; ?>>
                            <label class="form-check-label" for="is_active">
                                Активен
                            </label>
                        </div>
                        
                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-check"></i> <?php echo $editStore ? 'Сохранить' : 'Добавить'; ?>
                        </button>
                        <a href="stores.php" class="btn btn-secondary">Отмена</a>
                    </form>
                </div>
            </div>
        </div>
    </div>
<?php else: ?>
    <div class="table-responsive">
        <table class="table table-striped table-hover">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Название</th>
                    <th>URL</th>
                    <th>Товаров</th>
                    <th>Статус</th>
                    <th>Действия</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($stores as $store): ?>
                    <tr>
                        <td><?php echo $store['id']; ?></td>
                        <td>
                            <?php if ($store['logo_url']): ?>
                                <img src="<?php echo escape($store['logo_url']); ?>" 
                                     alt="" style="height: 30px; margin-right: 10px;">
                            <?php endif; ?>
                            <strong><?php echo escape($store['name']); ?></strong>
                        </td>
                        <td>
                            <a href="<?php echo escape($store['url']); ?>" target="_blank">
                                <?php echo escape($store['url']); ?>
                            </a>
                        </td>
                        <td><span class="badge" style="background-color: #4E4E50; color: white;"><?php echo $store['product_count']; ?></span></td>
                        <td>
                            <?php if ($store['is_active']): ?>
                                <span class="badge" style="background-color: #950740; color: white;">Активен</span>
                            <?php else: ?>
                                <span class="badge" style="background-color: #4E4E50; color: white;">Неактивен</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <a href="?action=edit&id=<?php echo $store['id']; ?>" class="btn btn-sm btn-warning">
                                <i class="bi bi-pencil"></i>
                            </a>
                            <?php if (isAdmin()): ?>
                            <form method="POST" style="display: inline;" 
                                  onsubmit="return confirm('Удалить магазин?');">
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="id" value="<?php echo $store['id']; ?>">
                                <button type="submit" class="btn btn-sm btn-danger">
                                    <i class="bi bi-trash"></i>
                                </button>
                            </form>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>

<?php include '../includes/footer.php'; ?>

