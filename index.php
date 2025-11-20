<?php
session_start();
if (isset($_SESSION['user_id'])) {
    switch($_SESSION['user_role']) {
        case 'admin': header("Location: admin_dashboard.php"); break;
        case 'seller': header("Location: seller_dashboard.php"); break;
        case 'customer': header("Location: customer_dashboard.php"); break;
        case 'delivery': header("Location: delivery_dashboard.php"); break;
        case 'accountant': header("Location: accountant_dashboard.php"); break;
        default: header("Location: login.php");
    }
    exit();
} else {
    header("Location: login.php");
    exit();
}
?>