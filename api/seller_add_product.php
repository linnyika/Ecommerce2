<?php
session_start();
include '../confiig/database.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'seller') {
    header('HTTP/1.1 403 Forbidden');
    echo json_encode(['error' => 'Access denied']);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $database = new Database();
    $db = $database->getConnection();
    
    try {
        $db->beginTransaction();
        
        // Insert product
        $stmt = $db->prepare("
            INSERT INTO products (seller_id, sku, name, description, price) 
            VALUES (?, ?, ?, ?, ?)
        ");
        $stmt->execute([
            $_SESSION['user_id'],
            $_POST['sku'],
            $_POST['name'],
            $_POST['description'],
            $_POST['price']
        ]);
        
        $product_id = $db->lastInsertId();
        
        // Insert inventory
        $stmt = $db->prepare("
            INSERT INTO inventories (product_id, stock) 
            VALUES (?, ?)
        ");
        $stmt->execute([$product_id, $_POST['stock']]);
        
        $db->commit();
        
        header('Location: ../seller_dashboard.php?section=products&success=1');
        exit();
        
    } catch (Exception $e) {
        $db->rollBack();
        header('Location: ../seller_dashboard.php?section=products&error=1');
        exit();
    }
}
?>