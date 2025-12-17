<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo isset($pageTitle) ? escape($pageTitle) . ' - ' : ''; ?><?php echo SITE_NAME; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <link rel="stylesheet" href="/price_monitoring/assets/css/style.css">
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark" style="background: linear-gradient(135deg, #1A1A1D 0%, #950740 100%);">
        <div class="container">
            <a class="navbar-brand" href="/price_monitoring/index.php">
                <i class="bi bi-graph-up"></i> <?php echo SITE_NAME; ?>
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav me-auto">
                    <li class="nav-item">
                        <a class="nav-link" href="/price_monitoring/index.php">
                            <i class="bi bi-house"></i> Главная
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="/price_monitoring/products.php">
                            <i class="bi bi-box"></i> Товары
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="/price_monitoring/stores.php">
                            <i class="bi bi-shop"></i> Магазины
                        </a>
                    </li>
                </ul>
                <ul class="navbar-nav">
                    <?php if (isLoggedIn()): ?>
                        <?php if ($_SESSION['user_role'] === 'user'): ?>
                            <li class="nav-item">
                                <a class="nav-link" href="/price_monitoring/favorites.php">
                                    <i class="bi bi-heart-fill"></i> Избранное
                                </a>
                            </li>
                        <?php endif; ?>
                        <?php if (isAdmin() || $_SESSION['user_role'] === 'moderator'): ?>
                            <li class="nav-item">
                                <a class="nav-link" href="/price_monitoring/admin/index.php">
                                    <i class="bi bi-speedometer2"></i> Админ-панель
                                </a>
                            </li>
                        <?php endif; ?>
                        <li class="nav-item">
                            <span class="navbar-text me-3">
                                <i class="bi bi-person"></i> <?php echo escape($_SESSION['username']); ?>
                            </span>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="/price_monitoring/logout.php">
                                <i class="bi bi-box-arrow-right"></i> Выход
                            </a>
                        </li>
                    <?php else: ?>
                        <li class="nav-item">
                            <a class="nav-link" href="/price_monitoring/register.php">
                                <i class="bi bi-person-plus"></i> Регистрация
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="/price_monitoring/login.php">
                                <i class="bi bi-box-arrow-in-right"></i> Вход
                            </a>
                        </li>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
    </nav>
    <main class="container my-4">

