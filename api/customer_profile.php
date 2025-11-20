<?php
session_start();
require_once '../confiig/database.php';

header('Content-Type: application/json');

$user_id = $_SESSION['user_id'];

try {
    $stmt = $pdo->prepare("SELECT name, email, role, created_at FROM users WHERE id = ?");
    $stmt->execute([$user_id]);
    $profile = $stmt->fetch(PDO::FETCH_ASSOC);
    echo json_encode($profile);
} catch (PDOException $e) {
    echo json_encode(['error' => $e->getMessage()]);
}
?>