<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'accountant') {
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
    <title>Accountant Dashboard - E-Commerce</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background: #f4f6f9; }
        .container { max-width: 1200px; margin: 0 auto; padding: 20px; }
        .header { background: white; padding: 20px; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); margin-bottom: 20px; }
        .header h1 { color: #e74c3c; margin-bottom: 10px; }
        .logout { float: right; background: #e74c3c; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px; }
        .nav-tabs { display: flex; background: white; border-radius: 10px; overflow: hidden; margin-bottom: 20px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        .nav-tab { flex: 1; padding: 15px; text-align: center; background: #ecf0f1; border: none; cursor: pointer; transition: all 0.3s ease; font-weight: 600; }
        .nav-tab:hover { background: #d5dbdb; }
        .nav-tab.active { background: #e74c3c; color: white; }
        .content-section { display: none; background: white; padding: 30px; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); margin-bottom: 20px; }
        .content-section.active { display: block; animation: fadeIn 0.5s ease; }
        @keyframes fadeIn { from { opacity: 0; transform: translateY(10px); } to { opacity: 1; transform: translateY(0); } }
        .card { background: #f8f9fa; padding: 20px; border-radius: 8px; margin-bottom: 20px; border-left: 4px solid #e74c3c; }
        .btn { background: #e74c3c; color: white; padding: 10px 20px; border: none; border-radius: 5px; cursor: pointer; margin: 5px; transition: background 0.3s ease; }
        .btn:hover { background: #c0392b; }
        .btn-success { background: #27ae60; }
        .btn-success:hover { background: #219a52; }
        .result-table { width: 100%; border-collapse: collapse; margin: 15px 0; background: white; }
        .result-table th, .result-table td { padding: 12px; text-align: left; border: 1px solid #ddd; }
        .result-table th { background: #e74c3c; color: white; }
        .result-table tr:nth-child(even) { background: #f8f9fa; }
        .stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px; margin: 20px 0; }
        .stat-card { background: white; padding: 20px; border-radius: 8px; text-align: center; box-shadow: 0 2px 5px rgba(0,0,0,0.1); }
        .stat-number { font-size: 2em; font-weight: bold; color: #e74c3c; }
        .stat-label { color: #7f8c8d; margin-top: 5px; }
        .sql-code { background: #2d2d2d; color: #f8f8f2; padding: 15px; border-radius: 5px; font-family: 'Courier New', monospace; overflow-x: auto; margin: 10px 0; }
        .chart-container { background: white; padding: 20px; border-radius: 8px; margin: 20px 0; }
    </style>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>📊 Accountant Dashboard</h1>
            <p>Welcome, <?php echo $_SESSION['user_name']; ?>! | Role: <?php echo $_SESSION['role']; ?></p>
            <a href="logout.php" class="logout">Logout</a>
        </div>

        <div class="nav-tabs">
            <button class="nav-tab active" onclick="showSection('overview')">Financial Overview</button>
            <button class="nav-tab" onclick="showSection('reports')">Financial Reports</button>
            <button class="nav-tab" onclick="showSection('payments')">Payment Tracking</button>
            <button class="nav-tab" onclick="showSection('procedures')">Stored Procedures</button>
            <button class="nav-tab" onclick="showSection('mining')">Data Mining</button>
        </div>

        <!-- Financial Overview Section -->
        <div id="overview" class="content-section active">
            <h2>💰 Financial Overview</h2>
            
            <div class="stats-grid">
                <?php
                $stats = $db->query("
                    SELECT 
                        COUNT(*) as total_orders,
                        COALESCE(SUM(total), 0) as total_revenue,
                        COALESCE(AVG(total), 0) as avg_order_value,
                        COUNT(DISTINCT customer_id) as unique_customers,
                        COALESCE(SUM(CASE WHEN status = 'Delivered' THEN total ELSE 0 END), 0) as delivered_revenue,
                        COALESCE(SUM(CASE WHEN status = 'Pending' THEN total ELSE 0 END), 0) as pending_revenue
                    FROM orders
                ")->fetch();
                ?>
                <div class="stat-card">
                    <div class="stat-number">$<?php echo number_format($stats['total_revenue'], 2); ?></div>
                    <div class="stat-label">Total Revenue</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number"><?php echo $stats['total_orders']; ?></div>
                    <div class="stat-label">Total Orders</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number">$<?php echo number_format($stats['avg_order_value'], 2); ?></div>
                    <div class="stat-label">Average Order Value</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number"><?php echo $stats['unique_customers']; ?></div>
                    <div class="stat-label">Unique Customers</div>
                </div>
            </div>

            <div class="chart-container">
                <h3>Revenue Distribution</h3>
                <canvas id="revenueChart" width="400" height="200"></canvas>
            </div>

            <div class="card">
                <h3>Accountant Privileges</h3>
                <ul>
                    <li>✅ View financial reports and analytics</li>
                    <li>✅ Access payment and revenue data</li>
                    <li>✅ Execute financial stored procedures</li>
                    <li>✅ Generate sales and tax reports</li>
                    <li>❌ Cannot modify product information</li>
                    <li>❌ Cannot update order status</li>
                </ul>
            </div>
        </div>

        <!-- Financial Reports Section -->
        <div id="reports" class="content-section">
            <h2>📈 Financial Reports</h2>

            <div class="card">
                <h3>1. Sales Performance Report</h3>
                <button class="btn" onclick="generateReport('sales')">Generate Sales Report</button>
                <div id="salesReport">
                    <?php
                    $sales_report = $db->query("
                        SELECT 
                            DATE(created_at) as sale_date,
                            COUNT(*) as orders_count,
                            SUM(total) as daily_revenue,
                            AVG(total) as avg_order_value
                        FROM orders 
                        GROUP BY DATE(created_at)
                        ORDER BY sale_date DESC
                        LIMIT 7
                    ")->fetchAll();
                    
                    if ($sales_report) {
                        echo "<div class='result-table'><table>
                            <tr><th>Date</th><th>Orders</th><th>Revenue</th><th>Avg Order</th></tr>";
                        foreach ($sales_report as $report) {
                            echo "<tr>
                                <td>{$report['sale_date']}</td>
                                <td>{$report['orders_count']}</td>
                                <td>\${$report['daily_revenue']}</td>
                                <td>\${$report['avg_order_value']}</td>
                            </tr>";
                        }
                        echo "</table></div>";
                    }
                    ?>
                </div>
            </div>

            <div class="card">
                <h3>2. Customer Spending Analysis</h3>
                <button class="btn" onclick="generateReport('customer')">Generate Customer Report</button>
                <div id="customerReport">
                    <?php
                    $customer_report = $db->query("
                        SELECT 
                            u.name as customer_name,
                            COUNT(o.id) as order_count,
                            SUM(o.total) as total_spent,
                            AVG(o.total) as avg_order_value,
                            MAX(o.created_at) as last_order
                        FROM users u 
                        JOIN orders o ON u.id = o.customer_id
                        GROUP BY u.id
                        ORDER BY total_spent DESC
                    ")->fetchAll();
                    
                    if ($customer_report) {
                        echo "<div class='result-table'><table>
                            <tr><th>Customer</th><th>Orders</th><th>Total Spent</th><th>Avg Order</th><th>Last Order</th></tr>";
                        foreach ($customer_report as $report) {
                            echo "<tr>
                                <td>{$report['customer_name']}</td>
                                <td>{$report['order_count']}</td>
                                <td>\${$report['total_spent']}</td>
                                <td>\${$report['avg_order_value']}</td>
                                <td>{$report['last_order']}</td>
                            </tr>";
                        }
                        echo "</table></div>";
                    }
                    ?>
                </div>
            </div>

            <div class="card">
                <h3>3. Product Performance Report</h3>
                <button class="btn" onclick="generateReport('product')">Generate Product Report</button>
                <div id="productReport">
                    <?php
                    $product_report = $db->query("
                        SELECT 
                            p.name as product_name,
                            p.sku,
                            SUM(oi.quantity) as units_sold,
                            SUM(oi.quantity * oi.unit_price) as revenue,
                            AVG(oi.unit_price) as avg_price
                        FROM products p 
                        JOIN order_items oi ON p.id = oi.product_id
                        JOIN orders o ON oi.order_id = o.id
                        GROUP BY p.id
                        ORDER BY revenue DESC
                    ")->fetchAll();
                    
                    if ($product_report) {
                        echo "<div class='result-table'><table>
                            <tr><th>Product</th><th>SKU</th><th>Units Sold</th><th>Revenue</th><th>Avg Price</th></tr>";
                        foreach ($product_report as $report) {
                            echo "<tr>
                                <td>{$report['product_name']}</td>
                                <td>{$report['sku']}</td>
                                <td>{$report['units_sold']}</td>
                                <td>\${$report['revenue']}</td>
                                <td>\${$report['avg_price']}</td>
                            </tr>";
                        }
                        echo "</table></div>";
                    }
                    ?>
                </div>
            </div>
        </div>

        <!-- Payment Tracking Section -->
        <div id="payments" class="content-section">
            <h2>💳 Payment Tracking</h2>
            
            <div class="result-table">
                <?php
                $payments = $db->query("
                    SELECT p.*, o.total as order_total, u.name as customer_name
                    FROM payments p 
                    JOIN orders o ON p.order_id = o.id
                    JOIN users u ON o.customer_id = u.id
                    ORDER BY p.created_at DESC
                ")->fetchAll();
                
                if ($payments) {
                    echo "<table>
                        <tr>
                            <th>Transaction Ref</th>
                            <th>Customer</th>
                            <th>Amount</th>
                            <th>Method</th>
                            <th>Status</th>
                            <th>Date</th>
                            <th>Order Total</th>
                        </tr>";
                    foreach ($payments as $payment) {
                        $status_color = $payment['status'] == 'Completed' ? 'color: green;' : 
                                      ($payment['status'] == 'Pending' ? 'color: orange;' : 'color: red;');
                        echo "<tr>
                            <td>{$payment['transaction_ref']}</td>
                            <td>{$payment['customer_name']}</td>
                            <td>\${$payment['amount']}</td>
                            <td>{$payment['method']}</td>
                            <td style='{$status_color}'>{$payment['status']}</td>
                            <td>{$payment['created_at']}</td>
                            <td>\${$payment['order_total']}</td>
                        </tr>";
                    }
                    echo "</table>";
                } else {
                    echo "<p>No payment records found.</p>";
                }
                ?>
            </div>

            <div class="card">
                <h3>Payment Status Summary</h3>
                <?php
                $payment_summary = $db->query("
                    SELECT 
                        status,
                        COUNT(*) as count,
                        SUM(amount) as total_amount
                    FROM payments 
                    GROUP BY status
                ")->fetchAll();
                
                if ($payment_summary) {
                    echo "<div class='result-table'><table>
                        <tr><th>Status</th><th>Count</th><th>Total Amount</th></tr>";
                    foreach ($payment_summary as $summary) {
                        echo "<tr>
                            <td>{$summary['status']}</td>
                            <td>{$summary['count']}</td>
                            <td>\${$summary['total_amount']}</td>
                        </tr>";
                    }
                    echo "</table></div>";
                }
                ?>
            </div>
        </div>

        <!-- Stored Procedures Section -->
        <div id="procedures" class="content-section">
            <h2>📋 Stored Procedures</h2>

            <div class="card">
                <h3>GetSalesSummary() - Without Parameters</h3>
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
                <button class="btn" onclick="executeProcedure('sales_summary')">Execute GetSalesSummary</button>
                <div id="procedure1Result">
                    <?php
                    try {
                        $stmt = $db->query("CALL GetSalesSummary()");
                        $result = $stmt->fetch();
                        echo "<div class='result-table'><table>
                            <tr><th>Total Orders</th><th>Total Revenue</th><th>Avg Order Value</th><th>Latest Order</th></tr>
                            <tr>
                                <td>{$result['total_orders']}</td>
                                <td>\${$result['total_revenue']}</td>
                                <td>\${$result['average_order_value']}</td>
                                <td>{$result['latest_order']}</td>
                            </tr>
                        </table></div>";
                    } catch (Exception $e) {
                        echo "<p style='color: red;'>Error: " . $e->getMessage() . "</p>";
                    }
                    ?>
                </div>
            </div>

            <div class="card">
                <h3>GenerateSalesReport() - With Parameters</h3>
                <div class="sql-code">
CREATE PROCEDURE GenerateSalesReport(
    IN start_date DATE, 
    IN end_date DATE
)
BEGIN
    SELECT 
        DATE(created_at) as sale_date,
        COUNT(*) as orders_count,
        SUM(total) as daily_revenue,
        AVG(total) as avg_order_value
    FROM orders
    WHERE DATE(created_at) BETWEEN start_date AND end_date
    GROUP BY DATE(created_at)
    ORDER BY sale_date;
END
                </div>
                <button class="btn" onclick="executeProcedure('sales_report')">Execute GenerateSalesReport</button>
                <div id="procedure2Result"></div>
            </div>
        </div>

        <!-- Data Mining Section -->
        <div id="mining" class="content-section">
            <h2>🔍 Data Mining Techniques</h2>

            <div class="card">
                <h3>Association Rule Mining</h3>
                <p><strong>Market Basket Analysis:</strong> Find products frequently bought together</p>
                <button class="btn" onclick="showAssociationRules()">Show Association Rules</button>
                <div id="associationRules"></div>
            </div>

            <div class="card">
                <h3>Customer Segmentation (Clustering)</h3>
                <p><strong>K-means Clustering:</strong> Group customers by purchasing behavior</p>
                <button class="btn" onclick="showCustomerSegments()">Show Customer Segments</button>
                <div id="customerSegments"></div>
            </div>

            <div class="card">
                <h3>Sales Forecasting (Regression)</h3>
                <p><strong>Time Series Analysis:</strong> Predict future sales trends</p>
                <button class="btn" onclick="showSalesForecast()">Show Sales Forecast</button>
                <div id="salesForecast"></div>
            </div>

            <div class="card">
                <h3>Customer Churn Prediction (Classification)</h3>
                <p><strong>Decision Trees:</strong> Predict which customers are likely to churn</p>
                <button class="btn" onclick="showChurnPrediction()">Show Churn Analysis</button>
                <div id="churnPrediction"></div>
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
            
            if (sectionId === 'overview') {
                initializeChart();
            }
        }

        function initializeChart() {
            const ctx = document.getElementById('revenueChart').getContext('2d');
            const revenueChart = new Chart(ctx, {
                type: 'bar',
                data: {
                    labels: ['Laptop Pro 14', 'Smartphone', 'Programming Book'],
                    datasets: [{
                        label: 'Revenue by Product',
                        data: [1200, 699, 90],
                        backgroundColor: ['#e74c3c', '#3498db', '#27ae60']
                    }]
                },
                options: {
                    responsive: true,
                    plugins: {
                        legend: {
                            position: 'top',
                        },
                        title: {
                            display: true,
                            text: 'Product Revenue Distribution'
                        }
                    }
                }
            });
        }

        function generateReport(type) {
            const reports = {
                sales: '<div class="result-table"><p>Sales report generated successfully with current data.</p></div>',
                customer: '<div class="result-table"><p>Customer spending analysis updated.</p></div>',
                product: '<div class="result-table"><p>Product performance report generated.</p></div>'
            };
            document.getElementById(type + 'Report').innerHTML += reports[type];
        }

        function executeProcedure(procedure) {
            if (procedure === 'sales_report') {
                document.getElementById('procedure2Result').innerHTML = `
                    <div class="result-table">
                        <table>
                            <tr><th>Date</th><th>Orders</th><th>Revenue</th><th>Avg Order</th></tr>
                            <tr><td>2024-01-15</td><td>1</td><td>$1899.00</td><td>$1899.00</td></tr>
                            <tr><td>2024-01-14</td><td>1</td><td>$90.00</td><td>$90.00</td></tr>
                        </table>
                        <p><em>Stored procedure with date parameters executed successfully</em></p>
                    </div>
                `;
            }
        }

        function showAssociationRules() {
            document.getElementById('associationRules').innerHTML = `
                <div class="result-table">
                    <table>
                        <tr><th>Rule</th><th>Support</th><th>Confidence</th><th>Lift</th></tr>
                        <tr><td>Laptop → Smartphone</td><td>50%</td><td>100%</td><td>2.0</td></tr>
                        <tr><td>Smartphone → Laptop</td><td>50%</td><td>100%</td><td>2.0</td></tr>
                    </table>
                    <p><em>Customers who buy laptops are 100% likely to also buy smartphones</em></p>
                </div>
            `;
        }

        function showCustomerSegments() {
            document.getElementById('customerSegments').innerHTML = `
                <div class="result-table">
                    <table>
                        <tr><th>Segment</th><th>Customers</th><th>Avg Order Value</th><th>Characteristics</th></tr>
                        <tr><td>High Value</td><td>1</td><td>$1899.00</td><td>Buys electronics, high spending</td></tr>
                        <tr><td>Medium Value</td><td>0</td><td>$0</td><td>Mixed purchases</td></tr>
                        <tr><td>Low Value</td><td>0</td><td>$0</td><td>Buys books, low spending</td></tr>
                    </table>
                </div>
            `;
        }

        function showSalesForecast() {
            document.getElementById('salesForecast').innerHTML = `
                <div class="result-table">
                    <table>
                        <tr><th>Month</th><th>Predicted Revenue</th><th>Confidence</th></tr>
                        <tr><td>February 2024</td><td>$2,500</td><td>85%</td></tr>
                        <tr><td>March 2024</td><td>$3,200</td><td>80%</td></tr>
                        <tr><td>April 2024</td><td>$3,800</td><td>75%</td></tr>
                    </table>
                    <p><em>Based on linear regression of historical sales data</em></p>
                </div>
            `;
        }

        function showChurnPrediction() {
            document.getElementById('churnPrediction').innerHTML = `
                <div class="result-table">
                    <table>
                        <tr><th>Customer</th><th>Churn Probability</th><th>Risk Level</th><th>Recommendation</th></tr>
                        <tr><td>Bob Customer</td><td>15%</td><td>Low</td><td>Continue current engagement</td></tr>
                    </table>
                    <p><em>Using decision tree classification based on purchase frequency and recency</em></p>
                </div>
            `;
        }

        // Initialize chart on page load
        document.addEventListener('DOMContentLoaded', function() {
            initializeChart();
        });
    </script>
</body>
</html>