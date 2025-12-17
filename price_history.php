<?php
require_once 'config/config.php';

$productStoreId = $_GET['product_store_id'] ?? null;
if (!$productStoreId) {
    header('Location: /price_monitoring/index.php');
    exit;
}

$pdo = getDBConnection();

// Получаем информацию о связи товара с магазином
$stmt = $pdo->prepare("
    SELECT ps.*, p.name as product_name, s.name as store_name
    FROM product_stores ps
    JOIN products p ON ps.product_id = p.id
    JOIN stores s ON ps.store_id = s.id
    WHERE ps.id = ?
");
$stmt->execute([$productStoreId]);
$productStore = $stmt->fetch();

if (!$productStore) {
    header('Location: /price_monitoring/index.php');
    exit;
}

// Получаем историю цен
$history = getPriceHistory($productStoreId, 30, $pdo);

$pageTitle = 'История цен';
include 'includes/header.php';
?>

<div class="row mb-4">
    <div class="col-12">
        <h1><i class="bi bi-graph-up"></i> История изменения цен</h1>
        <p class="lead">
            Товар: <strong><?php echo escape($productStore['product_name']); ?></strong><br>
            Магазин: <strong><?php echo escape($productStore['store_name']); ?></strong>
        </p>
    </div>
</div>

<?php if (empty($history)): ?>
    <div class="alert alert-info">
        <i class="bi bi-info-circle"></i> История цен отсутствует
        <?php if (isAdmin() || isModerator()): ?>
            <br><small class="text-muted">
                ID связи товара с магазином: <?php echo $productStoreId; ?><br>
                Текущая цена: <?php echo formatPrice($productStore['current_price'], $productStore['currency']); ?><br>
                Для создания истории измените цену товара в админ-панели.
            </small>
        <?php endif; ?>
    </div>
<?php else: ?>
    <div class="card mb-4">
        <div class="card-header">
            <h5 class="mb-0">График изменения цены</h5>
        </div>
        <div class="card-body">
            <div style="height: 400px; position: relative;">
                <canvas id="priceChart"></canvas>
            </div>
        </div>
    </div>
    
    <div class="card">
        <div class="card-header">
            <h5 class="mb-0">Таблица истории цен</h5>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-striped">
                    <thead>
                        <tr>
                            <th>Дата</th>
                            <th>Цена</th>
                            <th>Валюта</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($history as $record): ?>
                            <tr>
                                <td><?php echo formatDate($record['recorded_at']); ?></td>
                                <td><strong><?php echo formatPrice($record['price'], $record['currency']); ?></strong></td>
                                <td><?php echo escape($record['currency']); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        const ctx = document.getElementById('priceChart');
        if (!ctx) return;
        
        const historyData = <?php echo json_encode($history); ?>;
        
        const labels = historyData.map(item => {
            const date = new Date(item.recorded_at);
            return date.toLocaleDateString('ru-RU', { day: '2-digit', month: '2-digit', year: 'numeric' });
        });
        
        const prices = historyData.map(item => parseFloat(item.price));
        const currency = historyData[0]?.currency || 'BYN';
        
        new Chart(ctx, {
            type: 'line',
            data: {
                labels: labels,
                datasets: [{
                    label: 'Цена (' + currency + ')',
                    data: prices,
                    borderColor: '#C3073F',
                    backgroundColor: 'rgba(195, 7, 63, 0.1)',
                    borderWidth: 2,
                    fill: true,
                    tension: 0.4
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        display: true,
                        position: 'top'
                    },
                    tooltip: {
                        mode: 'index',
                        intersect: false
                    }
                },
                scales: {
                    y: {
                        beginAtZero: false,
                        ticks: {
                            callback: function(value) {
                                return value.toLocaleString('ru-RU', {
                                    minimumFractionDigits: 2,
                                    maximumFractionDigits: 2
                                }) + ' Br';
                            }
                        }
                    }
                }
            }
        });
    });
    </script>
<?php endif; ?>

<div class="mt-4">
    <a href="/price_monitoring/product.php?id=<?php echo $productStore['product_id']; ?>" class="btn btn-secondary">
        <i class="bi bi-arrow-left"></i> Назад к товару
    </a>
</div>

<?php include 'includes/footer.php'; ?>

