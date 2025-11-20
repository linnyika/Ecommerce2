<?php
// ajax_get_stats.php
header('Content-Type: application/json');
include 'confiig/database.php';

$database = new Database();
$db = $database->getConnection();

$stats = [
    'users' => $db->query("SELECT COUNT(*) FROM users")->fetchColumn(),
    'products' => $db->query("SELECT COUNT(*) FROM products")->fetchColumn(),
    'total_orders' => $db->query("SELECT COUNT(*) FROM orders")->fetchColumn(),
    'pending_orders' => $db->query("SELECT COUNT(*) FROM orders WHERE status = 'Pending'")->fetchColumn(),
    'revenue' => $db->query("SELECT COALESCE(SUM(total), 0) FROM orders")->fetchColumn(),
    'low_stock' => $db->query("SELECT COUNT(*) FROM inventories WHERE stock < 10")->fetchColumn(),
];

echo json_encode($stats);
?>