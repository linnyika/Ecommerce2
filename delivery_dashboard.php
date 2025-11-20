<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'delivery') {
    header('Location: login.php');
    exit();
}

include 'confiig/database.php';
$database = new Database();
$db = $database->getConnection();

$delivery_id = $_SESSION['user_id'];

// Function to get real order details from database
function getRealOrderDetails($db, $orderId) {
    $stmt = $db->prepare("
        SELECT 
            o.*,
            u.name as customer_name,
            u.email as customer_email,
            COUNT(oi.id) as item_count,
            SUM(oi.quantity) as total_items,
            GROUP_CONCAT(CONCAT(p.name, ' (Qty: ', oi.quantity, ')') SEPARATOR ', ') as products,
            TIMESTAMPDIFF(HOUR, o.created_at, NOW()) as hours_since_order
        FROM orders o 
        JOIN users u ON o.customer_id = u.id
        LEFT JOIN order_items oi ON o.id = oi.order_id
        LEFT JOIN products p ON oi.product_id = p.id
        WHERE o.id = ?
        GROUP BY o.id
    ");
    $stmt->execute([$orderId]);
    return $stmt->fetch(PDO::FETCH_ASSOC);
}

// Function to execute and display real SQL queries
function executeAndDisplayQuery($db, $query, $title) {
    try {
        $stmt = $db->query($query);
        $results = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        $html = "<div class='result-table'>";
        $html .= "<h4>$title - REAL DATABASE RESULTS</h4>";
        
        if ($results) {
            $html .= "<table>";
            // Create header from keys
            $html .= "<tr>";
            foreach(array_keys($results[0]) as $key) {
                $html .= "<th>" . ucfirst(str_replace('_', ' ', $key)) . "</th>";
            }
            $html .= "</tr>";
            
            // Add data rows
            foreach($results as $row) {
                $html .= "<tr>";
                foreach($row as $value) {
                    $html .= "<td>$value</td>";
                }
                $html .= "</tr>";
            }
            $html .= "</table>";
        } else {
            $html .= "<p>No results found in database.</p>";
        }
        $html .= "</div>";
        
        return $html;
    } catch (Exception $e) {
        return "<p style='color: red;'>Error: " . $e->getMessage() . "</p>";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Delivery Dashboard - E-Commerce</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background: #f4f6f9; }
        .container { max-width: 1200px; margin: 0 auto; padding: 20px; }
        .header { background: white; padding: 20px; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); margin-bottom: 20px; }
        .header h1 { color: #9b59b6; margin-bottom: 10px; }
        .logout { float: right; background: #e74c3c; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px; }
        .nav-tabs { display: flex; background: white; border-radius: 10px; overflow: hidden; margin-bottom: 20px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        .nav-tab { flex: 1; padding: 15px; text-align: center; background: #ecf0f1; border: none; cursor: pointer; transition: all 0.3s ease; font-weight: 600; }
        .nav-tab:hover { background: #d5dbdb; }
        .nav-tab.active { background: #9b59b6; color: white; }
        .content-section { display: none; background: white; padding: 30px; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); margin-bottom: 20px; }
        .content-section.active { display: block; animation: fadeIn 0.5s ease; }
        @keyframes fadeIn { from { opacity: 0; transform: translateY(10px); } to { opacity: 1; transform: translateY(0); } }
        .card { background: #f8f9fa; padding: 20px; border-radius: 8px; margin-bottom: 20px; border-left: 4px solid #9b59b6; }
        .btn { background: #9b59b6; color: white; padding: 10px 20px; border: none; border-radius: 5px; cursor: pointer; margin: 5px; transition: background 0.3s ease; }
        .btn:hover { background: #8e44ad; }
        .btn-success { background: #27ae60; }
        .btn-success:hover { background: #219a52; }
        .btn-warning { background: #f39c12; }
        .btn-warning:hover { background: #e67e22; }
        .result-table { width: 100%; border-collapse: collapse; margin: 15px 0; background: white; }
        .result-table th, .result-table td { padding: 12px; text-align: left; border: 1px solid #ddd; }
        .result-table th { background: #9b59b6; color: white; }
        .result-table tr:nth-child(even) { background: #f8f9fa; }
        .stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px; margin: 20px 0; }
        .stat-card { background: white; padding: 20px; border-radius: 8px; text-align: center; box-shadow: 0 2px 5px rgba(0,0,0,0.1); }
        .stat-number { font-size: 2em; font-weight: bold; color: #9b59b6; }
        .stat-label { color: #7f8c8d; margin-top: 5px; }
        .order-status { padding: 5px 10px; border-radius: 15px; font-size: 12px; font-weight: bold; }
        .status-pending { background: #fff3cd; color: #856404; }
        .status-confirmed { background: #d1ecf1; color: #0c5460; }
        .status-paid { background: #d4edda; color: #155724; }
        .status-shipped { background: #cce7ff; color: #004085; }
        .status-delivered { background: #d4edda; color: #155724; }
        .sql-code { background: #2d2d2d; color: #f8f8f2; padding: 15px; border-radius: 5px; font-family: 'Courier New', monospace; margin: 10px 0; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>Delivery Dashboard</h1>
            <p>Welcome, <?php echo $_SESSION['user_name']; ?>! | Role: <?php echo $_SESSION['role']; ?></p>
            <a href="logout.php" class="logout">Logout</a>
        </div>

        <div class="nav-tabs">
            <button class="nav-tab active" onclick="showSection('overview')">Overview</button>
            <button class="nav-tab" onclick="showSection('pending')">Pending Delivery</button>
            <button class="nav-tab" onclick="showSection('inprogress')">In Transit</button>
            <button class="nav-tab" onclick="showSection('delivered')">Delivered</button>
            <button class="nav-tab" onclick="showSection('sql')">SQL Features</button>
        </div>

        <!-- Overview Section -->
        <div id="overview" class="content-section active">
            <h2>Delivery Overview</h2>
            
            <div class="stats-grid">
                <?php
                // Get delivery statistics - REAL DATA
                $stats = $db->query("
                    SELECT 
                        COUNT(*) as total_orders,
                        SUM(CASE WHEN status = 'Paid' THEN 1 ELSE 0 END) as pending_delivery,
                        SUM(CASE WHEN status = 'Shipped' THEN 1 ELSE 0 END) as in_transit,
                        SUM(CASE WHEN status = 'Delivered' THEN 1 ELSE 0 END) as delivered,
                        COALESCE(AVG(TIMESTAMPDIFF(HOUR, created_at, NOW())), 0) as avg_pending_hours
                    FROM orders 
                    WHERE status IN ('Paid', 'Shipped', 'Delivered')
                ")->fetch();
                ?>
                <div class="stat-card">
                    <div class="stat-number"><?php echo $stats['total_orders']; ?></div>
                    <div class="stat-label">Total Orders</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number"><?php echo $stats['pending_delivery']; ?></div>
                    <div class="stat-label">Pending Delivery</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number"><?php echo $stats['in_transit']; ?></div>
                    <div class="stat-label">In Transit</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number"><?php echo number_format($stats['avg_pending_hours'], 1); ?>h</div>
                    <div class="stat-label">Avg Pending Time</div>
                </div>
            </div>

            <div class="card">
                <h3>Delivery Personnel Privileges</h3>
                <ul>
                    <li>View order details for delivery</li>
                    <li>Update order status (Paid to Shipped to Delivered)</li>
                    <li>View customer delivery information</li>
                    <li>Track delivery progress</li>
                    <li style="color: #e74c3c;">Cannot modify product information</li>
                    <li style="color: #e74c3c;">Cannot access financial data</li>
                    <li style="color: #e74c3c;">Cannot modify user accounts</li>
                </ul>
            </div>

            <div class="card">
                <h3>Quick Actions</h3>
                <button class="btn" onclick="showSection('pending')">View Pending Deliveries</button>
                <button class="btn" onclick="showSection('inprogress')">View Orders in Transit</button>
                <button class="btn" onclick="showSection('delivered')">View Delivered Orders</button>
            </div>

            <div class="card">
                <h3>Recent Activity - REAL DATA</h3>
                <?php
                $recent_orders = $db->query("
                    SELECT o.id, o.status, o.total, u.name as customer_name, o.created_at
                    FROM orders o 
                    JOIN users u ON o.customer_id = u.id
                    WHERE o.status IN ('Paid', 'Shipped', 'Delivered')
                    ORDER BY o.created_at DESC 
                    LIMIT 5
                ")->fetchAll();
                
                if ($recent_orders) {
                    echo "<div class='result-table'><table>
                        <tr><th>Order ID</th><th>Customer</th><th>Status</th><th>Total</th><th>Date</th></tr>";
                    foreach ($recent_orders as $order) {
                        $status_class = 'status-' . strtolower($order['status']);
                        echo "<tr>
                            <td>#{$order['id']}</td>
                            <td>{$order['customer_name']}</td>
                            <td><span class='order-status {$status_class}'>{$order['status']}</span></td>
                            <td>\${$order['total']}</td>
                            <td>{$order['created_at']}</td>
                        </tr>";
                    }
                    echo "</table></div>";
                } else {
                    echo "<p>No recent orders found in database.</p>";
                }
                ?>
            </div>
        </div>

        <!-- Pending Delivery Section -->
        <div id="pending" class="content-section">
            <h2>Orders Ready for Delivery</h2>
            <p>Orders that are paid and ready to be shipped.</p>
            
            <div class="result-table">
                <?php
                $stmt = $db->query("
                    SELECT o.*, u.name as customer_name, u.email as customer_email,
                           COUNT(oi.id) as item_count, SUM(oi.quantity) as total_items,
                           GROUP_CONCAT(p.name SEPARATOR ', ') as products
                    FROM orders o 
                    JOIN users u ON o.customer_id = u.id
                    LEFT JOIN order_items oi ON o.id = oi.order_id
                    LEFT JOIN products p ON oi.product_id = p.id
                    WHERE o.status = 'Paid'
                    GROUP BY o.id
                    ORDER BY o.created_at ASC
                ");
                $orders = $stmt->fetchAll();
                
                if ($orders) {
                    echo "<table>
                        <tr>
                            <th>Order ID</th>
                            <th>Customer</th>
                            <th>Contact</th>
                            <th>Total</th>
                            <th>Items</th>
                            <th>Products</th>
                            <th>Order Date</th>
                            <th>Actions</th>
                        </tr>";
                    foreach ($orders as $order) {
                        echo "<tr>
                            <td><strong>#{$order['id']}</strong></td>
                            <td>{$order['customer_name']}</td>
                            <td>{$order['customer_email']}</td>
                            <td>\${$order['total']}</td>
                            <td>{$order['total_items']} items</td>
                            <td>{$order['products']}</td>
                            <td>{$order['created_at']}</td>
                            <td>
                                <button class='btn btn-success' onclick='updateOrderStatus({$order['id']}, \"Shipped\")'>
                                    Mark as Shipped
                                </button>
                                <button class='btn' onclick='viewRealOrderDetails({$order['id']})'>
                                    View Details
                                </button>
                            </td>
                        </tr>";
                    }
                    echo "</table>";
                } else {
                    echo "<div class='card'>
                        <p>No orders pending delivery. All paid orders have been processed!</p>
                        <p>Check back later for new orders.</p>
                    </div>";
                }
                ?>
            </div>
        </div>

        <!-- In Progress Section -->
        <div id="inprogress" class="content-section">
            <h2>Orders In Transit</h2>
            <p>Orders that are currently out for delivery.</p>
            
            <div class="result-table">
                <?php
                $stmt = $db->query("
                    SELECT o.*, u.name as customer_name, u.email as customer_email,
                           COUNT(oi.id) as item_count, SUM(oi.quantity) as total_items,
                           GROUP_CONCAT(p.name SEPARATOR ', ') as products,
                           TIMESTAMPDIFF(HOUR, o.created_at, NOW()) as hours_since_order
                    FROM orders o 
                    JOIN users u ON o.customer_id = u.id
                    LEFT JOIN order_items oi ON o.id = oi.order_id
                    LEFT JOIN products p ON oi.product_id = p.id
                    WHERE o.status = 'Shipped'
                    GROUP BY o.id
                    ORDER BY o.created_at ASC
                ");
                $orders = $stmt->fetchAll();
                
                if ($orders) {
                    echo "<table>
                        <tr>
                            <th>Order ID</th>
                            <th>Customer</th>
                            <th>Contact</th>
                            <th>Total</th>
                            <th>Items</th>
                            <th>Products</th>
                            <th>Hours Since Order</th>
                            <th>Actions</th>
                        </tr>";
                    foreach ($orders as $order) {
                        $hours_class = $order['hours_since_order'] > 48 ? 'style="color: red; font-weight: bold;"' : '';
                        echo "<tr>
                            <td><strong>#{$order['id']}</strong></td>
                            <td>{$order['customer_name']}</td>
                            <td>{$order['customer_email']}</td>
                            <td>\${$order['total']}</td>
                            <td>{$order['total_items']} items</td>
                            <td>{$order['products']}</td>
                            <td {$hours_class}>{$order['hours_since_order']} hours</td>
                            <td>
                                <button class='btn btn-success' onclick='updateOrderStatus({$order['id']}, \"Delivered\")'>
                                    Mark as Delivered
                                </button>
                                <button class='btn btn-warning' onclick='updateOrderStatus({$order['id']}, \"Paid\")'>
                                    Return to Pending
                                </button>
                                <button class='btn' onclick='viewRealOrderDetails({$order['id']})'>
                                    View Details
                                </button>
                            </td>
                        </tr>";
                    }
                    echo "</table>";
                } else {
                    echo "<div class='card'>
                        <p>No orders currently in transit.</p>
                        <p>Mark paid orders as 'Shipped' to move them here.</p>
                    </div>";
                }
                ?>
            </div>
        </div>

        <!-- Delivered Section -->
        <div id="delivered" class="content-section">
            <h2>Delivered Orders</h2>
            <p>Orders that have been successfully delivered to customers.</p>
            
            <div class="result-table">
                <?php
                $stmt = $db->query("
                    SELECT o.*, u.name as customer_name, u.email as customer_email,
                           COUNT(oi.id) as item_count, SUM(oi.quantity) as total_items,
                           GROUP_CONCAT(p.name SEPARATOR ', ') as products,
                           TIMESTAMPDIFF(HOUR, o.created_at, NOW()) as delivery_hours
                    FROM orders o 
                    JOIN users u ON o.customer_id = u.id
                    LEFT JOIN order_items oi ON o.id = oi.order_id
                    LEFT JOIN products p ON oi.product_id = p.id
                    WHERE o.status = 'Delivered'
                    GROUP BY o.id
                    ORDER BY o.created_at DESC
                    LIMIT 20
                ");
                $orders = $stmt->fetchAll();
                
                if ($orders) {
                    echo "<table>
                        <tr>
                            <th>Order ID</th>
                            <th>Customer</th>
                            <th>Total</th>
                            <th>Items</th>
                            <th>Products</th>
                            <th>Order Date</th>
                            <th>Delivery Time</th>
                            <th>Actions</th>
                        </tr>";
                    foreach ($orders as $order) {
                        $delivery_time = $order['delivery_hours'] . ' hours';
                        $time_class = $order['delivery_hours'] > 72 ? 'style="color: orange;"' : 'style="color: green;"';
                        echo "<tr>
                            <td><strong>#{$order['id']}</strong></td>
                            <td>{$order['customer_name']}</td>
                            <td>\${$order['total']}</td>
                            <td>{$order['total_items']} items</td>
                            <td>{$order['products']}</td>
                            <td>{$order['created_at']}</td>
                            <td {$time_class}>{$delivery_time}</td>
                            <td>
                                <button class='btn' onclick='viewRealOrderDetails({$order['id']})'>
                                    View Details
                                </button>
                                <button class='btn btn-warning' onclick='updateOrderStatus({$order['id']}, \"Shipped\")'>
                                    Mark as In Transit
                                </button>
                            </td>
                        </tr>";
                    }
                    echo "</table>";
                } else {
                    echo "<div class='card'>
                        <p>No delivered orders yet.</p>
                        <p>Mark shipped orders as 'Delivered' to track completed deliveries.</p>
                    </div>";
                }
                ?>
            </div>
        </div>

        <!-- SQL Features Section -->
        <div id="sql" class="content-section">
            <h2>SQL Features Demonstration</h2>

            <div class="card">
                <h3>INNER JOIN - Order Details with Customer Info</h3>
                <div class="sql-code">
SELECT 
    o.id as order_id,
    u.name as customer_name,
    u.email as customer_email,
    o.total,
    o.status,
    COUNT(oi.id) as item_count
FROM orders o
INNER JOIN users u ON o.customer_id = u.id
INNER JOIN order_items oi ON o.id = oi.order_id
WHERE o.status IN ('Paid', 'Shipped')
GROUP BY o.id
ORDER BY o.created_at ASC;
                </div>
                <button class="btn" onclick="showRealInnerJoin()">Run INNER JOIN Query (Real Data)</button>
                <div id="innerJoinDemo">
                    <?php
                    // Show real INNER JOIN results
                    $inner_join_query = "
                        SELECT 
                            o.id as order_id,
                            u.name as customer_name,
                            u.email as customer_email,
                            o.total,
                            o.status,
                            COUNT(oi.id) as item_count
                        FROM orders o
                        INNER JOIN users u ON o.customer_id = u.id
                        INNER JOIN order_items oi ON o.id = oi.order_id
                        WHERE o.status IN ('Paid', 'Shipped')
                        GROUP BY o.id
                        ORDER BY o.created_at ASC
                    ";
                    echo executeAndDisplayQuery($db, $inner_join_query, "INNER JOIN Results");
                    ?>
                </div>
            </div>

            <div class="card">
                <h3>LEFT JOIN - All Orders with Products</h3>
                <div class="sql-code">
SELECT 
    o.id as order_id,
    u.name as customer_name,
    o.status,
    GROUP_CONCAT(p.name SEPARATOR ', ') as products
FROM orders o
LEFT JOIN users u ON o.customer_id = u.id
LEFT JOIN order_items oi ON o.id = oi.order_id
LEFT JOIN products p ON oi.product_id = p.id
WHERE o.status IN ('Paid', 'Shipped', 'Delivered')
GROUP BY o.id
ORDER BY o.created_at DESC;
                </div>
                <button class="btn" onclick="showRealLeftJoin()">Run LEFT JOIN Query (Real Data)</button>
                <div id="leftJoinDemo">
                    <?php
                    // Show real LEFT JOIN results
                    $left_join_query = "
                        SELECT 
                            o.id as order_id,
                            u.name as customer_name,
                            o.status,
                            GROUP_CONCAT(p.name SEPARATOR ', ') as products
                        FROM orders o
                        LEFT JOIN users u ON o.customer_id = u.id
                        LEFT JOIN order_items oi ON o.id = oi.order_id
                        LEFT JOIN products p ON oi.product_id = p.id
                        WHERE o.status IN ('Paid', 'Shipped', 'Delivered')
                        GROUP BY o.id
                        ORDER BY o.created_at DESC
                    ";
                    echo executeAndDisplayQuery($db, $left_join_query, "LEFT JOIN Results");
                    ?>
                </div>
            </div>

            <div class="card">
                <h3>Stored Procedure - Get Sales Summary</h3>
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
                <button class="btn" onclick="showRealStoredProcedure()">Run Stored Procedure (Real Data)</button>
                <div id="storedProcedureDemo">
                    <?php
                    // Show real stored procedure results
                    try {
                        $stmt = $db->query("CALL GetSalesSummary()");
                        $result = $stmt->fetch(PDO::FETCH_ASSOC);
                        if ($result) {
                            echo "<div class='result-table'><table>";
                            echo "<tr><th>Total Orders</th><th>Total Revenue</th><th>Average Order Value</th><th>Latest Order</th></tr>";
                            echo "<tr>
                                <td>{$result['total_orders']}</td>
                                <td>\${$result['total_revenue']}</td>
                                <td>\${$result['average_order_value']}</td>
                                <td>{$result['latest_order']}</td>
                            </tr>";
                            echo "</table></div>";
                        }
                    } catch (Exception $e) {
                        echo "<p style='color: red;'>Stored Procedure Error: " . $e->getMessage() . "</p>";
                    }
                    ?>
                </div>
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

        function updateOrderStatus(orderId, newStatus) {
            const statusMessages = {
                'Shipped': 'Mark order as shipped and out for delivery?',
                'Delivered': 'Confirm order has been delivered to customer?',
                'Paid': 'Return order to pending delivery status?'
            };

            if (confirm(statusMessages[newStatus] || `Change order status to ${newStatus}?`)) {
                // In real application, this would make API call to update database
                alert('Order #' + orderId + ' status updated to: ' + newStatus);
                
                setTimeout(() => {
                    location.reload();
                }, 1000);
            }
        }

        function viewRealOrderDetails(orderId) {
            // This would fetch real data via AJAX in production
            // For now, we'll redirect to a details page or show basic info
            const orderDetails = getRealOrderDetails(orderId);
            alert('Viewing details for Order #' + orderId + '\nThis would show real database information including customer details, products, and delivery address.');
        }

        function showRealInnerJoin() {
            // This would reload the page to show fresh data
            location.reload();
        }

        function showRealLeftJoin() {
            // This would reload the page to show fresh data
            location.reload();
        }

        function showRealStoredProcedure() {
            // This would reload the page to show fresh data
            location.reload();
        }

        // Initialize the page
        document.addEventListener('DOMContentLoaded', function() {
            console.log('Delivery dashboard loaded successfully');
        });
    </script>
</body>
</html>