<?php
session_start();
require_once 'confiig/database.php';
$database = new Database(); // make sure Database class exists in database.php
$db = $database->getConnection(); // this initializes $db



// Initialize messages
$success_msg = '';
$error_msg = '';

if (isset($_POST['signup'])) {
    // Get and sanitize inputs
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = trim($_POST['password'] ?? '');
    $role = $_POST['role'] ?? '';

    // Allowed roles (must match your SQL ENUM)
    $allowed_roles = ['admin', 'customer', 'seller', 'delivery', 'accountant'];

    if (empty($name) || empty($email) || empty($password) || empty($role)) {
        $error_msg = "All fields are required.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error_msg = "Invalid email format.";
    } elseif (!in_array($role, $allowed_roles)) {
        $error_msg = "Invalid role selected.";
    } else {
        // Hash password
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);

        // Insert user into database
        $stmt = $db->prepare("INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, ?)");
        try {
            $stmt->execute([$name, $email, $hashed_password, $role]);
            $user_id = $db->lastInsertId();

            // Set session variables
            $_SESSION['user_id'] = $user_id;
            $_SESSION['user_name'] = $name;
            $_SESSION['role'] = $role;

            // Redirect based on role
            switch ($role) {
                case 'admin':
                    header("Location: admin_dashboard.php");
                    exit();
                case 'customer':
                    header("Location: customer_dashboard.php");
                    exit();
                case 'seller':
                    header("Location: seller_dashboard.php");
                    exit();
                case 'delivery':
                    header("Location: delivery_dashboard.php");
                    exit();
                case 'accountant':
                    header("Location: accountant_dashboard.php");
                    exit();
            }
        } catch (PDOException $e) {
            if ($e->getCode() == 23000) { // duplicate email
                $error_msg = "Email already exists. Please login.";
            } else {
                $error_msg = "Database error: " . $e->getMessage();
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Sign Up</title>
<style>
    body { font-family: Arial; background: #f4f6f9; }
    .container { max-width: 400px; margin: 50px auto; background: white; padding: 20px; border-radius: 8px; box-shadow: 0 2px 8px rgba(0,0,0,0.1); }
    input, select { width: 100%; padding: 10px; margin: 10px 0; border-radius: 5px; border: 1px solid #ccc; }
    button { width: 100%; padding: 10px; background: #3498db; color: white; border: none; border-radius: 5px; cursor: pointer; }
    button:hover { background: #2980b9; }
    .message { margin: 10px 0; padding: 10px; border-radius: 5px; }
    .error { background: #f8d7da; color: #721c24; }
    .success { background: #d4edda; color: #155724; }
</style>
</head>
<body>
<div class="container">
    <h2>Sign Up</h2>
    <?php if($error_msg) echo "<div class='message error'>$error_msg</div>"; ?>
    <?php if($success_msg) echo "<div class='message success'>$success_msg</div>"; ?>
    <form method="POST">
        <input type="text" name="name" placeholder="Full Name" required>
        <input type="email" name="email" placeholder="Email Address" required>
        <input type="password" name="password" placeholder="Password" required>
        <select name="role" required>
            <option value="">Select Role</option>
            <option value="admin">Admin</option>
            <option value="customer">Customer</option>
            <option value="seller">Seller</option>
            <option value="delivery">Delivery</option>
            <option value="accountant">Accountant</option>
        </select>
        <button type="submit" name="signup">Sign Up</button>
    </form>
    <p>Already have an account? <a href="login.php">Login here</a></p>
</div>
</body>
</html>
