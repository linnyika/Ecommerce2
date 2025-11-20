<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    header('Location: login.php');
    exit();
}

require_once 'confiig/database.php';
$database = new Database();
$db = $database->getConnection();

$error_msg = '';
$success_msg = '';

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    die('Invalid user ID.');
}

$user_id = (int)$_GET['id'];

// Fetch existing user data
$stmt = $db->prepare("SELECT id, name, email, role FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user) {
    die('User not found.');
}

// Handle form submission
if (isset($_POST['update'])) {
    $name = trim($_POST['name']);
    $email = trim($_POST['email']);
    $role = $_POST['role'];

    $allowed_roles = ['admin', 'customer', 'seller', 'delivery', 'accountant'];

    if (empty($name) || empty($email) || empty($role)) {
        $error_msg = 'All fields are required.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error_msg = 'Invalid email format.';
    } elseif (!in_array($role, $allowed_roles)) {
        $error_msg = 'Invalid role selected.';
    } else {
        try {
            $stmt = $db->prepare("UPDATE users SET name = ?, email = ?, role = ? WHERE id = ?");
            $stmt->execute([$name, $email, $role, $user_id]);
            $success_msg = 'User updated successfully.';
            // Refresh user data
            $user['name'] = $name;
            $user['email'] = $email;
            $user['role'] = $role;
        } catch (PDOException $e) {
            $error_msg = "Database error: " . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Edit User</title>
<style>
body { font-family: Arial; background: #f4f6f9; }
.container { max-width: 500px; margin: 50px auto; background: white; padding: 20px; border-radius: 8px; box-shadow: 0 2px 8px rgba(0,0,0,0.1); }
input, select, button { width: 100%; padding: 10px; margin: 10px 0; border-radius: 5px; border: 1px solid #ccc; }
button { background: #3498db; color: white; border: none; cursor: pointer; }
button:hover { background: #2980b9; }
.message { margin: 10px 0; padding: 10px; border-radius: 5px; }
.error { background: #f8d7da; color: #721c24; }
.success { background: #d4edda; color: #155724; }
</style>
</head>
<body>
<div class="container">
<h2>Edit User</h2>
<?php if($error_msg) echo "<div class='message error'>$error_msg</div>"; ?>
<?php if($success_msg) echo "<div class='message success'>$success_msg</div>"; ?>
<form method="POST">
    <input type="text" name="name" placeholder="Full Name" value="<?php echo htmlspecialchars($user['name']); ?>" required>
    <input type="email" name="email" placeholder="Email" value="<?php echo htmlspecialchars($user['email']); ?>" required>
    <select name="role" required>
        <option value="">Select Role</option>
        <?php
        $roles = ['admin', 'customer', 'seller', 'delivery', 'accountant'];
        foreach($roles as $r){
            $selected = $user['role'] === $r ? 'selected' : '';
            echo "<option value='$r' $selected>".ucfirst($r)."</option>";
        }
        ?>
    </select>
    <button type="submit" name="update">Update User</button>
</form>
<p><a href="admin_dashboard.php">Back to Dashboard</a></p>
</div>
</body>
</html>
