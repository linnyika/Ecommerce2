<?php
require_once '../confiig/database.php';

header('Content-Type: application/json');

try {
    $stmt = $pdo->query("
        SELECT p.*, i.stock 
        FROM products p 
        LEFT JOIN inventories i ON p.id = i.product_id 
        WHERE i.stock > 0
    ");
    $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo json_encode($products);
} catch (PDOException $e) {
    echo json_encode(['error' => $e->getMessage()]);
}
?>