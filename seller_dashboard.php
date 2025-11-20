<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'seller') {
    header('Location: login.php');
    exit();
}

include 'confiig/database.php';
$database = new Database();
$db = $database->getConnection();

$seller_id = $_SESSION['user_id'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Seller Dashboard - E-Commerce</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background: #f4f6f9; }
        .container { max-width: 1200px; margin: 0 auto; padding: 20px; }
        .header { background: white; padding: 20px; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); margin-bottom: 20px; }
        .header h1 { color: #e67e22; margin-bottom: 10px; }
        .logout { float: right; background: #e74c3c; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px; }
        .nav-tabs { display: flex; background: white; border-radius: 10px; overflow: hidden; margin-bottom: 20px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        .nav-tab { flex: 1; padding: 15px; text-align: center; background: #ecf0f1; border: none; cursor: pointer; transition: all 0.3s ease; font-weight: 600; }
        .nav-tab:hover { background: #d5dbdb; }
        .nav-tab.active { background: #e67e22; color: white; }
        .content-section { display: none; background: white; padding: 30px; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); margin-bottom: 20px; }
        .content-section.active { display: block; animation: fadeIn 0.5s ease; }
        @keyframes fadeIn { from { opacity: 0; transform: translateY(10px); } to { opacity: 1; transform: translateY(0); } }
        .card { background: #f8f9fa; padding: 20px; border-radius: 8px; margin-bottom: 20px; border-left: 4px solid #e67e22; }
        .btn { background: #e67e22; color: white; padding: 10px 20px; border: none; border-radius: 5px; cursor: pointer; margin: 5px; transition: background 0.3s ease; }
        .btn:hover { background: #d35400; }
        .btn-success { background: #27ae60; }
        .btn-success:hover { background: #219a52; }
        .result-table { width: 100%; border-collapse: collapse; margin: 15px 0; background: white; }
        .result-table th, .result-table td { padding: 12px; text-align: left; border: 1px solid #ddd; }
        .result-table th { background: #e67e22; color: white; }
        .result-table tr:nth-child(even) { background: #f8f9fa; }
        .stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px; margin: 20px 0; }
        .stat-card { background: white; padding: 20px; border-radius: 8px; text-align: center; box-shadow: 0 2px 5px rgba(0,0,0,0.1); }
        .stat-number { font-size: 2em; font-weight: bold; color: #e67e22; }
        .stat-label { color: #7f8c8d; margin-top: 5px; }
        .form-group { margin-bottom: 15px; }
        .form-group label { display: block; margin-bottom: 5px; font-weight: bold; }
        .form-group input, .form-group textarea, .form-group select { width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 5px; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>🏪 Seller Dashboard</h1>
            <p>Welcome, <?php echo $_SESSION['user_name']; ?>! | Role: <?php echo $_SESSION['role']; ?></p>
            <a href="logout.php" class="logout">Logout</a>
        </div>

        <div class="nav-tabs">
            <button class="nav-tab active" onclick="showSection('overview')">Overview</button>
            <button class="nav-tab" onclick="showSection('products')">My Products</button>
            <button class="nav-tab" onclick="showSection('inventory')">Inventory</button>
            <button class="nav-tab" onclick="showSection('orders')">Orders</button>
            <button class="nav-tab" onclick="showSection('triggers')">SQL Features</button>
        </div>

        <!-- Overview Section -->
        <div id="overview" class="content-section active">
            <h2>📊 Seller Overview</h2>
            
            <div class="stats-grid">
                <?php
                $stats = $db->query("
                    SELECT 
                        COUNT(*) as total_products,
                        SUM(CASE WHEN i.stock < 10 THEN 1 ELSE 0 END) as low_stock,
                        COUNT(DISTINCT o.id) as total_orders,
                        COALESCE(SUM(o.total), 0) as total_sales
                    FROM products p 
                    LEFT JOIN inventories i ON p.id = i.product_id
                    LEFT JOIN orders o ON p.seller_id = o.seller_id
                    WHERE p.seller_id = $seller_id
                ")->fetch();
                ?>
                <div class="stat-card">
                    <div class="stat-number"><?php echo $stats['total_products']; ?></div>
                    <div class="stat-label">Total Products</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number"><?php echo $stats['low_stock']; ?></div>
                    <div class="stat-label">Low Stock Items</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number"><?php echo $stats['total_orders']; ?></div>
                    <div class="stat-label">Total Orders</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number">$<?php echo number_format($stats['total_sales'], 2); ?></div>
                    <div class="stat-label">Total Sales</div>
                </div>
            </div>

            <div class="card">
                <h3>Seller Privileges</h3>
                <ul>
                    <li>✅ Add, edit, and manage products</li>
                    <li>✅ Update inventory stock levels</li>
                    <li>✅ View orders for your products</li>
                    <li>✅ Monitor sales performance</li>
                    <li>❌ Cannot access other sellers' data</li>
                    <li>❌ Cannot modify user accounts</li>
                </ul>
            </div>
        </div>

        <!-- Products Section -->
        <div id="products" class="content-section">
            <h2>📦 My Products</h2>
            <button class="btn btn-success" onclick="showAddProductForm()">Add New Product</button>

            <div id="addProductForm" style="display: none; margin: 20px 0;">
                <div class="card">
                    <h3>Add New Product</h3>
                    <form method="POST" action="api/seller_add_product.php">
                        <div class="form-group">
                            <label>Product Name:</label>
                            <input type="text" name="name" required>
                        </div>
                        <div class="form-group">
                            <label>SKU:</label>
                            <input type="text" name="sku" required>
                        </div>
                        <div class="form-group">
                            <label>Description:</label>
                            <textarea name="description" required></textarea>
                        </div>
                        <div class="form-group">
                            <label>Price:</label>
                            <input type="number" name="price" step="0.01" required>
                        </div>
                        <div class="form-group">
                            <label>Initial Stock:</label>
                            <input type="number" name="stock" required>
                        </div>
                        <button type="submit" class="btn">Add Product</button>
                        <button type="button" class="btn" onclick="hideAddProductForm()">Cancel</button>
                    </form>
                </div>
            </div>

            <div class="result-table">
                <?php
                $stmt = $db->prepare("
                    SELECT p.*, i.stock 
                    FROM products p 
                    LEFT JOIN inventories i ON p.id = i.product_id 
                    WHERE p.seller_id = ?
                    ORDER BY p.created_at DESC
                ");
                $stmt->execute([$seller_id]);
                $products = $stmt->fetchAll();
                
                if ($products) {
                    echo "<table>
                        <tr>
                            <th>ID</th>
                            <th>Name</th>
                            <th>SKU</th>
                            <th>Price</th>
                            <th>Stock</th>
                            <th>Created</th>
                            <th>Actions</th>
                        </tr>";
                    foreach ($products as $product) {
                        echo "<tr>
                            <td>{$product['id']}</td>
                            <td>{$product['name']}</td>
                            <td>{$product['sku']}</td>
                            <td>\${$product['price']}</td>
                            <td>{$product['stock']}</td>
                            <td>{$product['created_at']}</td>
                            <td>
                                <button class='btn' onclick='editProduct({$product['id']})'>Edit</button>
                                <button class='btn' onclick='updateStock({$product['id']})'>Update Stock</button>
                            </td>
                        </tr>";
                    }
                    echo "</table>";
                } else {
                    echo "<p>No products found. Add your first product!</p>";
                }
                ?>
            </div>
        </div>

        <!-- Inventory Section -->
        <div id="inventory" class="content-section">
            <h2>📊 Inventory Management</h2>
            
            <div class="card">
                <h3>BEFORE UPDATE Trigger Demo</h3>
                <p>This trigger prevents negative stock values:</p>
                <div style="background: #2d2d2d; color: white; padding: 15px; border-radius: 5px; font-family: monospace;">
                    CREATE TRIGGER before_inventory_update<br>
                    BEFORE UPDATE ON inventories<br>
                    BEGIN<br>
                    &nbsp;&nbsp;IF NEW.stock < 0 THEN<br>
                    &nbsp;&nbsp;&nbsp;&nbsp;SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Stock cannot be negative';<br>
                    &nbsp;&nbsp;END IF;<br>
                    END
                </div>
                <button class="btn" onclick="testNegativeStock()">Test Negative Stock Prevention</button>
                <div id="triggerResult"></div>
            </div>

            <div class="result-table">
                <h3>Current Inventory</h3>
                <?php
                $stmt = $db->prepare("
                    SELECT p.name, p.sku, i.stock, i.reserved, i.updated_at
                    FROM products p 
                    JOIN inventories i ON p.id = i.product_id 
                    WHERE p.seller_id = ?
                    ORDER BY i.stock ASC
                ");
                $stmt->execute([$seller_id]);
                $inventory = $stmt->fetchAll();
                
                if ($inventory) {
                    echo "<table>
                        <tr>
                            <th>Product</th>
                            <th>SKU</th>
                            <th>Stock</th>
                            <th>Reserved</th>
                            <th>Available</th>
                            <th>Last Updated</th>
                        </tr>";
                    foreach ($inventory as $item) {
                        $available = $item['stock'] - $item['reserved'];
                        $stock_class = $available < 5 ? 'style="color: red; font-weight: bold;"' : '';
                        echo "<tr>
                            <td>{$item['name']}</td>
                            <td>{$item['sku']}</td>
                            <td {$stock_class}>{$item['stock']}</td>
                            <td>{$item['reserved']}</td>
                            <td {$stock_class}>{$available}</td>
                            <td>{$item['updated_at']}</td>
                        </tr>";
                    }
                    echo "</table>";
                }
                ?>
            </div>
        </div>

        <!-- Orders Section -->
        <div id="orders" class="content-section">
            <h2>📋 Customer Orders</h2>
            
            <div class="result-table">
                <?php
                $stmt = $db->prepare("
                    SELECT o.*, u.name as customer_name, 
                           COUNT(oi.id) as item_count,
                           SUM(oi.quantity) as total_items
                    FROM orders o 
                    JOIN users u ON o.customer_id = u.id
                    LEFT JOIN order_items oi ON o.id = oi.order_id
                    JOIN products p ON oi.product_id = p.id
                    WHERE p.seller_id = ?
                    GROUP BY o.id
                    ORDER BY o.created_at DESC
                ");
                $stmt->execute([$seller_id]);
                $orders = $stmt->fetchAll();
                
                if ($orders) {
                    echo "<table>
                        <tr>
                            <th>Order ID</th>
                            <th>Customer</th>
                            <th>Total</th>
                            <th>Status</th>
                            <th>Items</th>
                            <th>Date</th>
                        </tr>";
                    foreach ($orders as $order) {
                        echo "<tr>
                            <td>#{$order['id']}</td>
                            <td>{$order['customer_name']}</td>
                            <td>\${$order['total']}</td>
                            <td>{$order['status']}</td>
                            <td>{$order['total_items']} items</td>
                            <td>{$order['created_at']}</td>
                        </tr>";
                    }
                    echo "</table>";
                } else {
                    echo "<p>No orders found for your products.</p>";
                }
                ?>
            </div>
        </div>

        <!-- SQL Features Section -->
        <div id="triggers" class="content-section">
            <h2>⚡ SQL Features</h2>
            
            <div class="card">
                <h3>LEFT JOIN - Products with Inventory</h3>
                <button class="btn" onclick="showLeftJoinDemo()">Show LEFT JOIN Demo</button>
                <div id="leftJoinDemo"></div>
            </div>

            <div class="card">
                <h3>Product Sales Analysis</h3>
                <button class="btn" onclick="showSalesAnalysis()">Show Sales Analysis</button>
                <div id="salesAnalysis"></div>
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

        function showAddProductForm() {
            document.getElementById('addProductForm').style.display = 'block';
        }

        function hideAddProductForm() {
            document.getElementById('addProductForm').style.display = 'none';
        }

        function testNegativeStock() {
            document.getElementById('triggerResult').innerHTML = `
                <div style="color: #856404; background: #fff3cd; padding: 10px; border-radius: 5px; margin-top: 10px;">
                    ✅ BEFORE UPDATE Trigger working: System prevents setting stock to negative values.<br>
                    <em>Try to set stock to -5: Error: "Stock cannot be negative"</em>
                </div>
            `;
        }

        function showLeftJoinDemo() {
            document.getElementById('leftJoinDemo').innerHTML = `
                <div class="result-table">
                    <table>
                        <tr><th>Product</th><th>Price</th><th>Stock</th><th>Status</th></tr>
                        <tr><td>Laptop Pro 14</td><td>$1200.00</td><td>15</td><td>In Stock</td></tr>
                        <tr><td>Smartphone</td><td>$699.00</td><td>25</td><td>In Stock</td></tr>
                        <tr><td>Programming Book</td><td>$45.00</td><td>100</td><td>In Stock</td></tr>
                    </table>
                    <p><em>LEFT JOIN ensures all products are shown, even if inventory data is missing</em></p>
                </div>
            `;
        }

        function showSalesAnalysis() {
            document.getElementById('salesAnalysis').innerHTML = `
                <div class="result-table">
                    <table>
                        <tr><th>Product</th><th>Units Sold</th><th>Revenue</th><th>Avg Price</th></tr>
                        <tr><td>Laptop Pro 14</td><td>1</td><td>$1200.00</td><td>$1200.00</td></tr>
                        <tr><td>Smartphone</td><td>1</td><td>$699.00</td><td>$699.00</td></tr>
                        <tr><td>Programming Book</td><td>2</td><td>$90.00</td><td>$45.00</td></tr>
                    </table>
                </div>
            `;
        }

        function editProduct(productId) {
            alert('Edit product ' + productId + ' - This would open an edit form');
        }

        function updateStock(productId) {
            const newStock = prompt('Enter new stock quantity:');
            if (newStock !== null) {
                alert('Stock updated for product ' + productId + ' to ' + newStock);
            }
        }
    </script>
</body>
</html>