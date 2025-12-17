<?php
require_once '../config/config.php';
requireAdmin(); // Только администратор может управлять пользователями

$pdo = getDBConnection();
$message = '';
$messageType = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'add') {
        $username = $_POST['username'] ?? '';
        $email = $_POST['email'] ?? '';
        $password = $_POST['password'] ?? '';
        $fullName = $_POST['full_name'] ?? '';
        $role = $_POST['role'] ?? 'user';
        
        if ($username && $email && $password) {
            $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("
                INSERT INTO users (username, email, password, full_name, role) 
                VALUES (?, ?, ?, ?, ?)
            ");
            if ($stmt->execute([$username, $email, $hashedPassword, $fullName ?: null, $role])) {
                $message = 'Пользователь успешно добавлен';
                $messageType = 'success';
            } else {
                $message = 'Ошибка: возможно, пользователь с таким именем или email уже существует';
                $messageType = 'danger';
            }
        }
    } elseif ($action === 'edit') {
        $id = $_POST['id'] ?? 0;
        $email = $_POST['email'] ?? '';
        $fullName = $_POST['full_name'] ?? '';
        $role = $_POST['role'] ?? 'user';
        $isActive = isset($_POST['is_active']) ? 1 : 0;
        $password = $_POST['password'] ?? '';
        
        if ($id && $email) {
            if ($password) {
                $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare("
                    UPDATE users 
                    SET email = ?, password = ?, full_name = ?, role = ?, is_active = ?
                    WHERE id = ?
                ");
                $stmt->execute([$email, $hashedPassword, $fullName ?: null, $role, $isActive, $id]);
            } else {
                $stmt = $pdo->prepare("
                    UPDATE users 
                    SET email = ?, full_name = ?, role = ?, is_active = ?
                    WHERE id = ?
                ");
                $stmt->execute([$email, $fullName ?: null, $role, $isActive, $id]);
            }
            $message = 'Пользователь успешно обновлен';
            $messageType = 'success';
        }
    } elseif ($action === 'delete') {
        $id = $_POST['id'] ?? 0;
        if ($id && $id != $_SESSION['user_id']) {
            $stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
            if ($stmt->execute([$id])) {
                $message = 'Пользователь успешно удален';
                $messageType = 'success';
            }
        } else {
            $message = 'Нельзя удалить самого себя';
            $messageType = 'danger';
        }
    }
}

$users = $pdo->query("SELECT * FROM users ORDER BY username")->fetchAll();

$editMode = isset($_GET['action']) && ($_GET['action'] === 'add' || $_GET['action'] === 'edit');
$editUser = null;
if (isset($_GET['action']) && $_GET['action'] === 'edit' && isset($_GET['id'])) {
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$_GET['id']]);
    $editUser = $stmt->fetch();
}

$pageTitle = 'Управление пользователями';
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
        <h1><i class="bi bi-people"></i> Управление пользователями</h1>
        <?php if (!$editMode): ?>
            <a href="?action=add" class="btn btn-primary">
                <i class="bi bi-plus-circle"></i> Добавить пользователя
            </a>
        <?php else: ?>
            <a href="users.php" class="btn btn-secondary">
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
                    <h5 class="mb-0"><?php echo $editUser ? 'Редактировать пользователя' : 'Добавить пользователя'; ?></h5>
                </div>
                <div class="card-body">
                    <form method="POST">
                        <input type="hidden" name="action" value="<?php echo $editUser ? 'edit' : 'add'; ?>">
                        <?php if ($editUser): ?>
                            <input type="hidden" name="id" value="<?php echo $editUser['id']; ?>">
                        <?php endif; ?>
                        
                        <div class="mb-3">
                            <label for="username" class="form-label">Имя пользователя *</label>
                            <input type="text" class="form-control" id="username" name="username" 
                                   value="<?php echo $editUser ? escape($editUser['username']) : ''; ?>" 
                                   <?php echo $editUser ? 'readonly' : 'required'; ?>>
                            <?php if ($editUser): ?>
                                <small class="text-muted">Имя пользователя нельзя изменить</small>
                            <?php endif; ?>
                        </div>
                        
                        <div class="mb-3">
                            <label for="email" class="form-label">Email *</label>
                            <input type="email" class="form-control" id="email" name="email" 
                                   value="<?php echo $editUser ? escape($editUser['email']) : ''; ?>" required>
                        </div>
                        
                        <div class="mb-3">
                            <label for="password" class="form-label">
                                Пароль <?php echo $editUser ? '(оставьте пустым, чтобы не менять)' : '*'; ?>
                            </label>
                            <input type="password" class="form-control" id="password" name="password" 
                                   <?php echo $editUser ? '' : 'required'; ?>>
                        </div>
                        
                        <div class="mb-3">
                            <label for="full_name" class="form-label">Полное имя</label>
                            <input type="text" class="form-control" id="full_name" name="full_name" 
                                   value="<?php echo $editUser ? escape($editUser['full_name']) : ''; ?>">
                        </div>
                        
                        <div class="mb-3">
                            <label for="role" class="form-label">Роль</label>
                            <select class="form-select" id="role" name="role">
                                <option value="user" <?php echo ($editUser && $editUser['role'] === 'user') ? 'selected' : ''; ?>>Обычный пользователь</option>
                                <option value="moderator" <?php echo ($editUser && $editUser['role'] === 'moderator') ? 'selected' : ''; ?>>Модератор</option>
                                <option value="admin" <?php echo ($editUser && $editUser['role'] === 'admin') ? 'selected' : ''; ?>>Администратор</option>
                            </select>
                        </div>
                        
                        <?php if ($editUser): ?>
                            <div class="mb-3 form-check">
                                <input type="checkbox" class="form-check-input" id="is_active" name="is_active" 
                                       <?php echo $editUser['is_active'] ? 'checked' : ''; ?>>
                                <label class="form-check-label" for="is_active">
                                    Активен
                                </label>
                            </div>
                        <?php endif; ?>
                        
                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-check"></i> <?php echo $editUser ? 'Сохранить' : 'Добавить'; ?>
                        </button>
                        <a href="users.php" class="btn btn-secondary">Отмена</a>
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
                    <th>Имя пользователя</th>
                    <th>Email</th>
                    <th>Полное имя</th>
                    <th>Роль</th>
                    <th>Статус</th>
                    <th>Последний вход</th>
                    <th>Действия</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($users as $user): ?>
                    <tr>
                        <td><?php echo $user['id']; ?></td>
                        <td><strong><?php echo escape($user['username']); ?></strong></td>
                        <td><?php echo escape($user['email']); ?></td>
                        <td><?php echo escape($user['full_name'] ?? '-'); ?></td>
                        <td>
                            <?php if ($user['role'] === 'admin'): ?>
                                <span class="badge" style="background-color: #C3073F; color: white;">Администратор</span>
                            <?php elseif ($user['role'] === 'moderator'): ?>
                                <span class="badge" style="background-color: #950740; color: white;">Модератор</span>
                            <?php else: ?>
                                <span class="badge" style="background-color: #4E4E50; color: white;">Обычный пользователь</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if ($user['is_active']): ?>
                                <span class="badge" style="background-color: #950740; color: white;">Активен</span>
                            <?php else: ?>
                                <span class="badge" style="background-color: #4E4E50; color: white;">Неактивен</span>
                            <?php endif; ?>
                        </td>
                        <td><?php echo $user['last_login'] ? formatDate($user['last_login']) : 'Никогда'; ?></td>
                        <td>
                            <a href="?action=edit&id=<?php echo $user['id']; ?>" class="btn btn-sm btn-warning">
                                <i class="bi bi-pencil"></i>
                            </a>
                            <?php if ($user['id'] != $_SESSION['user_id']): ?>
                                <form method="POST" style="display: inline;" 
                                      onsubmit="return confirm('Удалить пользователя?');">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?php echo $user['id']; ?>">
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

