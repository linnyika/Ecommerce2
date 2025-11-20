<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    header('Location: login.php');
    exit();
}

require_once 'confiig/database.php';
$database = new Database();
$db = $database->getConnection();

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    die('Invalid user ID.');
}

$user_id = (int)$_GET['id'];

// Prevent admin from deleting themselves
if ($user_id == $_SESSION['user_id']) {
    die('You cannot delete your own account.');
}

// Delete user
$stmt = $db->prepare("DELETE FROM users WHERE id = ?");
$stmt->execute([$user_id]);

header('Location: admin_dashboard.php');
exit();
