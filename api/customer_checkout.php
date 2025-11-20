<?php
session_start();
require_once '../confiig/database.php';

header('Content-Type: application/json');

$user_id = $_SESSION['user_id'];
$input = json_decode(file_get_contents('php://input'), true);
$cart = $input['cart'];

try {
    $pdo->beginTransaction();
    
    // Calculate total
    $total = 0;
    foreach ($cart as $item) {
        $total += $item['price'] * $item['quantity'];
    }
    
    // Create order
    $stmt = $pdo->prepare("
        INSERT INTO orders (customer_id, seller_id, total, status) 
        VALUES (?, 2, ?, 'Pending')
    ");
    $stmt->execute([$user_id, $total]);
    $order_id = $pdo->lastInsertId();
    
    // Add order items
    foreach ($cart as $item) {
        $stmt = $pdo->prepare("
            INSERT INTO order_items (order_id, product_id, quantity, unit_price) 
            VALUES (?, ?, ?, ?)
        ");
        $stmt->execute([$order_id, $item['productId'], $item['quantity'], $item['price']]);
    }
    
    $pdo->commit();
    echo json_encode(['success' => true, 'order_id' => $order_id]);
} catch (Exception $e) {
    $pdo->rollBack();
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>