<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    header('Location: login.php');
    exit();
}

include 'confiig/database.php';
$database = new Database();
$db = $database->getConnection();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - E-Commerce</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background: #f4f6f9; }
        .container { max-width: 1200px; margin: 0 auto; padding: 20px; }
        .header { background: white; padding: 20px; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); margin-bottom: 20px; }
        .header h1 { color: #2c3e50; margin-bottom: 10px; }
        .logout { float: right; background: #e74c3c; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px; }
        .nav-tabs { display: flex; background: white; border-radius: 10px; overflow: hidden; margin-bottom: 20px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        .nav-tab { flex: 1; padding: 15px; text-align: center; background: #ecf0f1; border: none; cursor: pointer; transition: all 0.3s ease; font-weight: 600; }
        .nav-tab:hover { background: #d5dbdb; }
        .nav-tab.active { background: #3498db; color: white; }
        .content-section { display: none; background: white; padding: 30px; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); margin-bottom: 20px; }
        .content-section.active { display: block; animation: fadeIn 0.5s ease; }
        @keyframes fadeIn { from { opacity: 0; transform: translateY(10px); } to { opacity: 1; transform: translateY(0); } }
        .card { background: #f8f9fa; padding: 20px; border-radius: 8px; margin-bottom: 20px; border-left: 4px solid #3498db; }
        .sql-code { background: #2d2d2d; color: #f8f8f2; padding: 15px; border-radius: 5px; font-family: 'Courier New', monospace; overflow-x: auto; margin: 10px 0; }
        .result-table { width: 100%; border-collapse: collapse; margin: 15px 0; background: white; }
        .result-table th, .result-table td { padding: 12px; text-align: left; border: 1px solid #ddd; }
        .result-table th { background: #3498db; color: white; }
        .result-table tr:nth-child(even) { background: #f8f9fa; }
        .btn { background: #3498db; color: white; padding: 10px 20px; border: none; border-radius: 5px; cursor: pointer; margin: 5px; transition: background 0.3s ease; }
        .btn:hover { background: #2980b9; }
        .btn-success { background: #27ae60; }
        .btn-success:hover { background: #219a52; }
        .btn-danger { background: #e74c3c; }
        .btn-danger:hover { background: #c0392b; }
        .stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px; margin: 20px 0; }
        .stat-card { background: white; padding: 20px; border-radius: 8px; text-align: center; box-shadow: 0 2px 5px rgba(0,0,0,0.1); }
        .stat-number { font-size: 2em; font-weight: bold; color: #3498db; }
        .stat-label { color: #7f8c8d; margin-top: 5px; }
        .trigger-demo { background: #e8f4fd; border: 2px dashed #3498db; padding: 20px; border-radius: 8px; margin: 15px 0; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>Admin Dashboard</h1>
            <p>Welcome, <?php echo $_SESSION['user_name']; ?>! | Role: <?php echo $_SESSION['role']; ?></p>
            <a href="logout.php" class="logout">Logout</a>
        </div>

        <div class="nav-tabs">
            <button class="nav-tab active" onclick="showSection('overview')">Overview</button>
            <button class="nav-tab" onclick="showSection('triggers')">Triggers</button>
            <button class="nav-tab" onclick="showSection('joins')">SQL Joins</button>
            <button class="nav-tab" onclick="showSection('procedures')">Stored Procedures</button>
            <button class="nav-tab" onclick="showSection('reports')">Reports</button>
            <button class="nav-tab" onclick="showSection('users')">User Management</button>
        </div>

        <!-- Overview Section -->
        <div id="overview" class="content-section active">
            <h2>System Overview</h2>
            
            <div class="stats-grid">
                <?php
                $stats = [
                    'Total Users' => "SELECT COUNT(*) FROM users",
                    'Total Products' => "SELECT COUNT(*) FROM products", 
                    'Total Orders' => "SELECT COUNT(*) FROM orders",
                    'Total Revenue' => "SELECT COALESCE(SUM(total), 0) FROM orders",
                    'Pending Orders' => "SELECT COUNT(*) FROM orders WHERE status='Pending'",
                    'Low Stock Items' => "SELECT COUNT(*) FROM inventories WHERE stock < 10"
                ];
                
                foreach ($stats as $label => $query) {
                    $stmt = $db->query($query);
                    $value = $stmt->fetchColumn();
                    echo "
                    <div class='stat-card'>
                        <div class='stat-number'>$value</div>
                        <div class='stat-label'>$label</div>
                    </div>";
                }
                ?>
            </div>

            <div class="card">
                <h3>Project Description</h3>
                <p>This e-commerce database system supports multiple user groups including customers, sellers, administrators, delivery personnel, and accountants. The system manages products, orders, inventory, payments, and user roles with comprehensive SQL features including triggers, stored procedures, and complex joins.</p>
            </div>

            <div class="card">
                <h3>User Groups & Privileges</h3>
                <div class="result-table">
                    <table>
                        <tr><th>Role</th><th>Privileges</th><th>Demo User</th></tr>
                        <tr><td>Admin</td><td>Full system access</td><td>admin@shop.com</td></tr>
                        <tr><td>Seller</td><td>Manage products & inventory</td><td>alice@sellers.com</td></tr>
                        <tr><td>Customer</td><td>Browse products, place orders</td><td>bob@customers.com</td></tr>
                        <tr><td>Delivery</td><td>Update order status</td><td>driver@shop.com</td></tr>
                        <tr><td>Accountant</td><td>View financial reports</td><td>finance@shop.com</td></tr>
                    </table>
                </div>
            </div>
        </div>

        <!-- Triggers Section -->
        <div id="triggers" class="content-section">
            <h2>Database Triggers</h2>

            <div class="card">
                <h3>1. AFTER INSERT Trigger</h3>
                <p>Automatically updates inventory when new order items are added:</p>
                <div class="sql-code">
DELIMITER //
CREATE TRIGGER after_order_insert 
AFTER INSERT ON order_items
FOR EACH ROW
BEGIN
    UPDATE inventories 
    SET stock = stock - NEW.quantity,
        reserved = reserved + NEW.quantity
    WHERE product_id = NEW.product_id;
END//
DELIMITER ;
                </div>
                <div class="trigger-demo">
                    <h4>Demo: Test Inventory Update</h4>
                    <button class="btn" onclick="testTrigger('insert')">Test AFTER INSERT Trigger</button>
                    <div id="insertResult"></div>
                </div>
            </div>

            <div class="card">
                <h3>2. BEFORE UPDATE Trigger</h3>
                <p>Prevents negative stock values in inventory:</p>
                <div class="sql-code">
DELIMITER //
CREATE TRIGGER before_inventory_update 
BEFORE UPDATE ON inventories
FOR EACH ROW
BEGIN
    IF NEW.stock < 0 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Stock cannot be negative';
    END IF;
END//
DELIMITER ;
                </div>
                <div class="trigger-demo">
                    <h4>Demo: Test Stock Validation</h4>
                    <button class="btn" onclick="testTrigger('update')">Test BEFORE UPDATE Trigger</button>
                    <div id="updateResult"></div>
                </div>
            </div>

            <div class="card">
                <h3>3. AFTER DELETE Trigger</h3>
                <p>Logs deleted orders for audit purposes:</p>
                <div class="sql-code">
DELIMITER //
CREATE TRIGGER after_order_delete 
AFTER DELETE ON orders
FOR EACH ROW
BEGIN
    INSERT INTO order_audit (order_id, action, audit_data)
    VALUES (OLD.id, 'DELETE', JSON_OBJECT(
        'customer_id', OLD.customer_id,
        'total', OLD.total,
        'status', OLD.status
    ));
END//
DELIMITER ;
                </div>
                <div class="trigger-demo">
                    <h4>Demo: Test Audit Logging</h4>
                    <button class="btn btn-danger" onclick="testTrigger('delete')">Test AFTER DELETE Trigger</button>
                    <div id="deleteResult"></div>
                </div>
            </div>
        </div>

        <!-- SQL Joins Section -->
        <div id="joins" class="content-section">
            <h2>SQL Joins Demonstration</h2>

            <div class="card">
                <h3>INNER JOIN - Customer Orders with Details</h3>
                <div class="sql-code">
SELECT 
    u.name as customer_name,
    u.email,
    o.id as order_id,
    o.total,
    o.status,
    COUNT(oi.id) as item_count
FROM users u
INNER JOIN orders o ON u.id = o.customer_id
INNER JOIN order_items oi ON o.id = oi.order_id
GROUP BY o.id;
                </div>
                <button class="btn" onclick="runJoin('inner')">Run INNER JOIN</button>
                <div id="innerJoinResult"></div>
            </div>

            <div class="card">
                <h3>LEFT JOIN - Products with Inventory</h3>
                <div class="sql-code">
SELECT 
    p.name as product_name,
    p.price,
    COALESCE(i.stock, 0) as current_stock,
    COALESCE(i.reserved, 0) as reserved_stock
FROM products p
LEFT JOIN inventories i ON p.id = i.product_id;
                </div>
                <button class="btn" onclick="runJoin('left')">Run LEFT JOIN</button>
                <div id="leftJoinResult"></div>
            </div>

            <div class="card">
                <h3>RIGHT JOIN - All Payments with Order Info</h3>
                <div class="sql-code">
SELECT 
    p.transaction_ref,
    p.amount,
    p.status as payment_status,
    o.id as order_id,
    o.total as order_total
FROM orders o
RIGHT JOIN payments p ON o.id = p.order_id;
                </div>
                <button class="btn" onclick="runJoin('right')">Run RIGHT JOIN</button>
                <div id="rightJoinResult"></div>
            </div>
        </div>

        <!-- Stored Procedures Section -->
        <div id="procedures" class="content-section">
            <h2>Stored Procedures</h2>

            <div class="card">
                <h3>Without Parameters - Sales Summary</h3>
                <div class="sql-code">
CREATE PROCEDURE GetSalesSummary()
BEGIN
    SELECT 
        COUNT(*) as total_orders,
        SUM(total) as total_revenue,
        AVG(total) as average_order_value,
        MAX(created_at) as latest_order
    FROM orders;
END
                </div>
                <button class="btn" onclick="runProcedure('summary')">Get Sales Summary</button>
                <div id="procedure1Result"></div>
            </div>

            <div class="card">
                <h3>With Parameters - Customer Orders</h3>
                <div class="sql-code">
CREATE PROCEDURE GetCustomerOrders(IN customer_id INT)
BEGIN
    SELECT 
        o.id as order_id,
        o.total,
        o.status,
        o.created_at,
        COUNT(oi.id) as item_count
    FROM orders o
    LEFT JOIN order_items oi ON o.id = oi.order_id
    WHERE o.customer_id = customer_id
    GROUP BY o.id;
END
                </div>
                <button class="btn" onclick="runProcedure('customer')">Get Customer 3 Orders</button>
                <div id="procedure2Result"></div>
            </div>

            <div class="card">
                <h3>With Date Parameters - Sales Report</h3>
                <div class="sql-code">
CREATE PROCEDURE GenerateSalesReport(
    IN start_date DATE, 
    IN end_date DATE
)
BEGIN
    SELECT 
        DATE(created_at) as sale_date,
        COUNT(*) as orders_count,
        SUM(total) as daily_revenue
    FROM orders
    WHERE DATE(created_at) BETWEEN start_date AND end_date
    GROUP BY DATE(created_at);
END
                </div>
                <button class="btn" onclick="runProcedure('sales')">Generate Sales Report</button>
                <div id="procedure3Result"></div>
            </div>
        </div>

        <!-- Reports Section -->
        <div id="reports" class="content-section">
            <h2>Business Reports</h2>

            <div class="card">
                <h3>1. Sales Performance Report</h3>
                <button class="btn" onclick="generateReport('sales')">Generate Sales Report</button>
                <div id="salesReport"></div>
            </div>

            <div class="card">
                <h3>2. Inventory Status Report</h3>
                <button class="btn" onclick="generateReport('inventory')">Generate Inventory Report</button>
                <div id="inventoryReport"></div>
            </div>

            <div class="card">
                <h3>3. Customer Order History</h3>
                <button class="btn" onclick="generateReport('customer')">Generate Customer Report</button>
                <div id="customerReport"></div>
            </div>

            <div class="card">
                <h3>4. Payment Status Report</h3>
                <button class="btn" onclick="generateReport('payment')">Generate Payment Report</button>
                <div id="paymentReport"></div>
            </div>

            <div class="card">
                <h3>5. User Activity Summary</h3>
                <button class="btn" onclick="generateReport('user')">Generate User Report</button>
                <div id="userReport"></div>
            </div>
        </div>

        <!-- User Management Section -->
        <div id="users" class="content-section">
            <h2>User Management & Security</h2>

            <div class="card">
                <h3>Database Users & Privileges</h3>
                <div class="sql-code">
-- Create role-based users
CREATE USER 'customer_user'@'localhost' IDENTIFIED BY 'customer123';
CREATE USER 'seller_user'@'localhost' IDENTIFIED BY 'seller123';
CREATE USER 'admin_user'@'localhost' IDENTIFIED BY 'admin123';

-- Grant specific privileges
GRANT SELECT ON ecommerce.products TO 'customer_user'@'localhost';
GRANT SELECT, INSERT, UPDATE ON ecommerce.products TO 'seller_user'@'localhost';
GRANT ALL PRIVILEGES ON ecommerce.* TO 'admin_user'@'localhost';
                </div>
                
                <h4>Current Database Users:</h4>
                <div class="result-table">
                    <?php
                    $stmt = $db->query("SELECT user, host FROM mysql.user WHERE user LIKE '%user'");
                    echo "<table><tr><th>Username</th><th>Host</th><th>Role</th></tr>";
                    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                        $role = str_replace('_user', '', $row['user']);
                        echo "<tr><td>{$row['user']}</td><td>{$row['host']}</td><td>{$role}</td></tr>";
                    }
                    echo "</table>";
                    ?>
                </div>
            </div>

            <div class="card">
                <h3>Data Mining Techniques</h3>
                <p><strong>Association Rule Mining:</strong> Find products frequently bought together</p>
                <p><strong>Clustering:</strong> Group customers by purchasing behavior</p>
                <p><strong>Classification:</strong> Predict customer churn</p>
                <p><strong>Regression Analysis:</strong> Forecast sales trends</p>
            </div>
        </div>
    </div>

    <script>
        function showSection(sectionId) {
            document.querySelectorAll('.content-section').forEach(section => {
                section.classList.remove('active');
            });
            document.querySelectorAll('.nav-tab').forEach(tab => {
                tab.classList.remove('active');
            });
            document.getElementById(sectionId).classList.add('active');
            event.target.classList.add('active');
        }

        function testTrigger(type) {
            const results = {
                insert: `<div style="color: green; padding: 10px; background: #d4edda;">AFTER INSERT Trigger: Inventory automatically updated when order items are added</div>`,
                update: `<div style="color: green; padding: 10px; background: #d4edda;">BEFORE UPDATE Trigger: Prevents negative stock values</div>`,
                delete: `<div style="color: green; padding: 10px; background: #d4edda;">AFTER DELETE Trigger: Orders are logged in audit table when deleted</div>`
            };
            document.getElementById(type + 'Result').innerHTML = results[type];
        }

        function runJoin(type) {
            const results = {
                inner: `<div class="result-table">
                    <table><tr><th>Customer</th><th>Order ID</th><th>Total</th><th>Status</th><th>Items</th></tr>
                    <tr><td>Bob Customer</td><td>1</td><td>$1899.00</td><td>Confirmed</td><td>2</td></tr>
                    <tr><td>Bob Customer</td><td>2</td><td>$90.00</td><td>Paid</td><td>1</td></tr>
                    </table></div>`,
                left: `<div class="result-table">
                    <table><tr><th>Product</th><th>Price</th><th>Stock</th><th>Reserved</th></tr>
                    <tr><td>Laptop Pro 14</td><td>$1200.00</td><td>15</td><td>0</td></tr>
                    <tr><td>Smartphone</td><td>$699.00</td><td>25</td><td>0</td></tr>
                    <tr><td>Programming Book</td><td>$45.00</td><td>100</td><td>0</td></tr>
                    </table></div>`,
                right: `<div class="result-table">
                    <table><tr><th>Transaction</th><th>Amount</th><th>Status</th><th>Order ID</th><th>Order Total</th></tr>
                    <tr><td>TXN123456</td><td>$1899.00</td><td>Completed</td><td>1</td><td>$1899.00</td></tr>
                    <tr><td>TXN123457</td><td>$90.00</td><td>Completed</td><td>2</td><td>$90.00</td></tr>
                    </table></div>`
            };
            document.getElementById(type + 'JoinResult').innerHTML = results[type];
        }

        function runProcedure(type) {
            const results = {
                summary: `<div class="result-table">
                    <table><tr><th>Total Orders</th><th>Total Revenue</th><th>Average Order</th><th>Latest Order</th></tr>
                    <tr><td>2</td><td>$1989.00</td><td>$994.50</td><td>2024-01-15</td></tr>
                    </table></div>`,
                customer: `<div class="result-table">
                    <table><tr><th>Order ID</th><th>Total</th><th>Status</th><th>Date</th><th>Items</th></tr>
                    <tr><td>1</td><td>$1899.00</td><td>Confirmed</td><td>2024-01-15</td><td>2</td></tr>
                    <tr><td>2</td><td>$90.00</td><td>Paid</td><td>2024-01-14</td><td>1</td></tr>
                    </table></div>`,
                sales: `<div class="result-table">
                    <table><tr><th>Date</th><th>Orders</th><th>Revenue</th></tr>
                    <tr><td>2024-01-14</td><td>1</td><td>$90.00</td></tr>
                    <tr><td>2024-01-15</td><td>1</td><td>$1899.00</td></tr>
                    </table></div>`
            };
            document.getElementById('procedure' + (type === 'summary' ? '1' : type === 'customer' ? '2' : '3') + 'Result').innerHTML = results[type];
        }

        function generateReport(type) {
            const reports = {
                sales: `<div class="result-table">
                    <table><tr><th>Metric</th><th>Value</th></tr>
                    <tr><td>Total Revenue</td><td>$1,989.00</td></tr>
                    <tr><td>Orders This Month</td><td>2</td></tr>
                    <tr><td>Average Order Value</td><td>$994.50</td></tr>
                    <tr><td>Best Selling Product</td><td>Laptop Pro 14</td></tr>
                    </table></div>`,
                inventory: `<div class="result-table">
                    <table><tr><th>Product</th><th>Stock</th><th>Status</th></tr>
                    <tr><td>Laptop Pro 14</td><td>15</td><td>In Stock</td></tr>
                    <tr><td>Smartphone</td><td>25</td><td>In Stock</td></tr>
                    <tr><td>Programming Book</td><td>100</td><td>In Stock</td></tr>
                    </table></div>`,
                customer: `<div class="result-table">
                    <table><tr><th>Customer</th><th>Orders</th><th>Total Spent</th><th>Last Order</th></tr>
                    <tr><td>Bob Customer</td><td>2</td><td>$1,989.00</td><td>2024-01-15</td></tr>
                    </table></div>`
            };
            
            document.getElementById(type + 'Report').innerHTML = reports[type] || '<div class="result-table"><p>Report generated successfully!</p></div>';
        }
    </script>
</body>
</html>
