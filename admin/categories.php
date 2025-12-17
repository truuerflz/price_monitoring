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
        $description = $_POST['description'] ?? '';
        
        if ($name) {
            $stmt = $pdo->prepare("INSERT INTO categories (name, description) VALUES (?, ?)");
            if ($stmt->execute([$name, $description ?: null])) {
                $message = 'Категория успешно добавлена';
                $messageType = 'success';
            }
        }
    } elseif ($action === 'edit') {
        $id = $_POST['id'] ?? 0;
        $name = $_POST['name'] ?? '';
        $description = $_POST['description'] ?? '';
        
        if ($id && $name) {
            $stmt = $pdo->prepare("UPDATE categories SET name = ?, description = ? WHERE id = ?");
            if ($stmt->execute([$name, $description ?: null, $id])) {
                $message = 'Категория успешно обновлена';
                $messageType = 'success';
            }
        }
    } elseif ($action === 'delete') {
        if (!isAdmin()) {
            $message = 'Недостаточно прав для удаления категорий';
            $messageType = 'danger';
        } else {
            $id = $_POST['id'] ?? 0;
            if ($id) {
                $stmt = $pdo->prepare("DELETE FROM categories WHERE id = ?");
                if ($stmt->execute([$id])) {
                    $message = 'Категория успешно удалена';
                    $messageType = 'success';
                }
            }
        }
    }
}

$categories = $pdo->query("
    SELECT c.*, COUNT(p.id) as product_count
    FROM categories c
    LEFT JOIN products p ON c.id = p.category_id
    GROUP BY c.id
    ORDER BY c.name
")->fetchAll();

$editMode = isset($_GET['action']) && ($_GET['action'] === 'add' || $_GET['action'] === 'edit');
$editCategory = null;
if (isset($_GET['action']) && $_GET['action'] === 'edit' && isset($_GET['id'])) {
    $stmt = $pdo->prepare("SELECT * FROM categories WHERE id = ?");
    $stmt->execute([$_GET['id']]);
    $editCategory = $stmt->fetch();
}

$pageTitle = 'Управление категориями';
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
        <h1><i class="bi bi-tags"></i> Управление категориями</h1>
        <?php if (!$editMode): ?>
            <a href="?action=add" class="btn btn-primary">
                <i class="bi bi-plus-circle"></i> Добавить категорию
            </a>
        <?php else: ?>
            <a href="categories.php" class="btn btn-secondary">
                <i class="bi bi-arrow-left"></i> Назад
            </a>
        <?php endif; ?>
    </div>
</div>

<?php if ($editMode): ?>
    <div class="row">
        <div class="col-md-6">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0"><?php echo $editCategory ? 'Редактировать категорию' : 'Добавить категорию'; ?></h5>
                </div>
                <div class="card-body">
                    <form method="POST">
                        <input type="hidden" name="action" value="<?php echo $editCategory ? 'edit' : 'add'; ?>">
                        <?php if ($editCategory): ?>
                            <input type="hidden" name="id" value="<?php echo $editCategory['id']; ?>">
                        <?php endif; ?>
                        
                        <div class="mb-3">
                            <label for="name" class="form-label">Название категории *</label>
                            <input type="text" class="form-control" id="name" name="name" 
                                   value="<?php echo $editCategory ? escape($editCategory['name']) : ''; ?>" required>
                        </div>
                        
                        <div class="mb-3">
                            <label for="description" class="form-label">Описание</label>
                            <textarea class="form-control" id="description" name="description" rows="3"><?php echo $editCategory ? escape($editCategory['description']) : ''; ?></textarea>
                        </div>
                        
                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-check"></i> <?php echo $editCategory ? 'Сохранить' : 'Добавить'; ?>
                        </button>
                        <a href="categories.php" class="btn btn-secondary">Отмена</a>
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
                    <th>Описание</th>
                    <th>Товаров</th>
                    <th>Действия</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($categories as $category): ?>
                    <tr>
                        <td><?php echo $category['id']; ?></td>
                        <td><strong><?php echo escape($category['name']); ?></strong></td>
                        <td><?php echo escape($category['description'] ?? '-'); ?></td>
                        <td><span class="badge" style="background-color: #4E4E50; color: white;"><?php echo $category['product_count']; ?></span></td>
                        <td>
                            <a href="?action=edit&id=<?php echo $category['id']; ?>" class="btn btn-sm btn-warning">
                                <i class="bi bi-pencil"></i>
                            </a>
                            <?php if (isAdmin()): ?>
                            <form method="POST" style="display: inline;" 
                                  onsubmit="return confirm('Удалить категорию?');">
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="id" value="<?php echo $category['id']; ?>">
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

