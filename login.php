<?php
session_start();
require_once 'confiig/database.php';


$error_msg = '';

if (isset($_POST['login'])) {
    $email = trim($_POST['email'] ?? '');
    $password = trim($_POST['password'] ?? '');

    if (empty($email) || empty($password)) {
        $error_msg = "Please enter both email and password.";
    } else {
        // Check if user exists in DB
        $stmt = $db->prepare("SELECT * FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($user) {
            // Verify password
            if (password_verify($password, $user['password'])) {
                // Set session variables
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['user_name'] = $user['name'];
                $_SESSION['role'] = $user['role'];

                // Redirect based on role
                switch ($user['role']) {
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
                    default:
                        $error_msg = "Role not recognized.";
                }
            } else {
                $error_msg = "Incorrect password.";
            }
        } else {
            $error_msg = "Email not found. Please sign up.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Login</title>
<style>
body { font-family: Arial; background: #f4f6f9; }
.container { max-width: 400px; margin: 50px auto; background: white; padding: 20px; border-radius: 8px; box-shadow: 0 2px 8px rgba(0,0,0,0.1); }
input { width: 100%; padding: 10px; margin: 10px 0; border-radius: 5px; border: 1px solid #ccc; }
button { width: 100%; padding: 10px; background: #3498db; color: white; border: none; border-radius: 5px; cursor: pointer; }
button:hover { background: #2980b9; }
.message { margin: 10px 0; padding: 10px; border-radius: 5px; }
.error { background: #f8d7da; color: #721c24; }
.signup-link { text-align: center; margin-top: 15px; }
</style>
</head>
<body>
<div class="container">
    <h2>Login</h2>
    <?php if($error_msg) echo "<div class='message error'>$error_msg</div>"; ?>
    <form method="POST">
        <input type="email" name="email" placeholder="Email Address" required>
        <input type="password" name="password" placeholder="Password" required>
        <button type="submit" name="login">Login</button>
    </form>

    <div class="signup-link">
        <p>Don't have an account? <a href="signup.php">Sign up here</a></p>
    </div>
</div>
</body>
</html>
