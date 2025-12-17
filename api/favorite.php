<?php
require_once '../config/config.php';
header('Content-Type: application/json');

if (!isLoggedIn() || $_SESSION['user_role'] !== 'user') {
    echo json_encode(['success' => false, 'message' => 'Требуется авторизация']);
    exit;
}

$method = $_SERVER['REQUEST_METHOD'];
$userId = $_SESSION['user_id'];
$pdo = getDBConnection();

if ($method === 'POST') {
    $data = json_decode(file_get_contents('php://input'), true);
    $productId = $data['product_id'] ?? null;
    $action = $data['action'] ?? 'add';
    
    if (!$productId || !is_numeric($productId)) {
        echo json_encode(['success' => false, 'message' => 'Неверный ID товара']);
        exit;
    }
    
    if ($action === 'add') {
        if (addToFavorites($userId, $productId, $pdo)) {
            echo json_encode(['success' => true, 'message' => 'Товар добавлен в избранное', 'is_favorite' => true]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Ошибка при добавлении']);
        }
    } elseif ($action === 'remove') {
        if (removeFromFavorites($userId, $productId, $pdo)) {
            echo json_encode(['success' => true, 'message' => 'Товар удален из избранного', 'is_favorite' => false]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Ошибка при удалении']);
        }
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Неверный метод']);
}
?>

