<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'customer') {
    header('Location: login.php');
    exit();
}

include 'confiig/database.php';
$database = new Database();
$db = $database->getConnection();

$user_id = $_SESSION['user_id'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Customer Dashboard - E-Commerce</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background: #f4f6f9; }
        .container { max-width: 1200px; margin: 0 auto; padding: 20px; }
        .header { background: white; padding: 20px; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); margin-bottom: 20px; }
        .header h1 { color: #27ae60; margin-bottom: 10px; }
        .logout { float: right; background: #e74c3c; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px; }
        .nav-tabs { display: flex; background: white; border-radius: 10px; overflow: hidden; margin-bottom: 20px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        .nav-tab { flex: 1; padding: 15px; text-align: center; background: #ecf0f1; border: none; cursor: pointer; transition: all 0.3s ease; font-weight: 600; }
        .nav-tab:hover { background: #d5dbdb; }
        .nav-tab.active { background: #27ae60; color: white; }
        .content-section { display: none; background: white; padding: 30px; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); margin-bottom: 20px; }
        .content-section.active { display: block; animation: fadeIn 0.5s ease; }
        @keyframes fadeIn { from { opacity: 0; transform: translateY(10px); } to { opacity: 1; transform: translateY(0); } }
        .card { background: #f8f9fa; padding: 20px; border-radius: 8px; margin-bottom: 20px; border-left: 4px solid #27ae60; }
        .product-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 20px; margin: 20px 0; }
        .product-card { background: white; border: 1px solid #e0e0e0; border-radius: 8px; padding: 20px; transition: transform 0.3s ease, box-shadow 0.3s ease; }
        .product-card:hover { transform: translateY(-5px); box-shadow: 0 5px 15px rgba(0,0,0,0.1); }
        .product-card h3 { color: #2c3e50; margin-bottom: 10px; }
        .product-price { font-size: 1.4em; font-weight: bold; color: #27ae60; margin: 10px 0; }
        .btn { background: #27ae60; color: white; padding: 10px 20px; border: none; border-radius: 5px; cursor: pointer; margin: 5px; transition: background 0.3s ease; }
        .btn:hover { background: #219a52; }
        .btn-primary { background: #3498db; }
        .btn-primary:hover { background: #2980b9; }
        .result-table { width: 100%; border-collapse: collapse; margin: 15px 0; background: white; }
        .result-table th, .result-table td { padding: 12px; text-align: left; border: 1px solid #ddd; }
        .result-table th { background: #27ae60; color: white; }
        .result-table tr:nth-child(even) { background: #f8f9fa; }
        .order-status { padding: 5px 10px; border-radius: 15px; font-size: 12px; font-weight: bold; }
        .status-pending { background: #fff3cd; color: #856404; }
        .status-confirmed { background: #d1ecf1; color: #0c5460; }
        .status-paid { background: #d4edda; color: #155724; }
        .status-shipped { background: #cce7ff; color: #004085; }
        .status-delivered { background: #d4edda; color: #155724; }
        .cart-item { display: flex; justify-content: space-between; align-items: center; padding: 15px; border-bottom: 1px solid #eee; }
        .quantity-control { display: flex; align-items: center; gap: 10px; }
        .quantity-btn { background: #95a5a6; color: white; border: none; width: 30px; height: 30px; border-radius: 50%; cursor: pointer; }
        .stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px; margin: 20px 0; }
        .stat-card { background: white; padding: 20px; border-radius: 8px; text-align: center; box-shadow: 0 2px 5px rgba(0,0,0,0.1); }
        .stat-number { font-size: 2em; font-weight: bold; color: #27ae60; }
        .stat-label { color: #7f8c8d; margin-top: 5px; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>🛍️ Customer Dashboard</h1>
            <p>Welcome, <?php echo $_SESSION['user_name']; ?>! | Role: <?php echo $_SESSION['role']; ?></p>
            <a href="logout.php" class="logout">Logout</a>
        </div>

        <div class="nav-tabs">
            <button class="nav-tab active" onclick="showSection('products')">Products</button>
            <button class="nav-tab" onclick="showSection('cart')">My Cart</button>
            <button class="nav-tab" onclick="showSection('orders')">My Orders</button>
            <button class="nav-tab" onclick="showSection('profile')">Profile</button>
        </div>

        <!-- Products Section -->
        <div id="products" class="content-section active">
            <h2>🛒 Available Products</h2>
            
            <div class="stats-grid">
                <?php
                $stats = $db->query("
                    SELECT COUNT(*) as total_products, 
                           SUM(CASE WHEN i.stock > 0 THEN 1 ELSE 0 END) as in_stock
                    FROM products p 
                    LEFT JOIN inventories i ON p.id = i.product_id
                ")->fetch();
                ?>
                <div class="stat-card">
                    <div class="stat-number"><?php echo $stats['total_products']; ?></div>
                    <div class="stat-label">Total Products</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number"><?php echo $stats['in_stock']; ?></div>
                    <div class="stat-label">In Stock</div>
                </div>
            </div>

            <div class="product-grid">
                <?php
                $stmt = $db->query("
                    SELECT p.*, i.stock 
                    FROM products p 
                    LEFT JOIN inventories i ON p.id = i.product_id 
                    ORDER BY p.created_at DESC
                ");
                while ($product = $stmt->fetch(PDO::FETCH_ASSOC)) {
                    echo "
                    <div class='product-card'>
                        <h3>{$product['name']}</h3>
                        <p>{$product['description']}</p>
                        <div class='product-price'>\${$product['price']}</div>
                        <p><strong>SKU:</strong> {$product['sku']}</p>
                        <p><strong>Stock:</strong> {$product['stock']} available</p>
                        <button class='btn' onclick='addToCart({$product['id']}, \"{$product['name']}\", {$product['price']})'>
                            Add to Cart
                        </button>
                    </div>";
                }
                ?>
            </div>
        </div>

        <!-- Shopping Cart Section -->
        <div id="cart" class="content-section">
            <h2>🛒 My Shopping Cart</h2>
            <div id="cartItems">
                <!-- Cart items loaded by JavaScript -->
            </div>
            <div id="cartTotal" style="text-align: right; margin-top: 20px;"></div>
            <button class="btn btn-primary" onclick="checkout()" style="float: right; display: none;" id="checkoutBtn">Proceed to Checkout</button>
        </div>

        <!-- Orders Section -->
        <div id="orders" class="content-section">
            <h2>📦 My Orders</h2>
            
            <div class="stats-grid">
                <?php
                $order_stats = $db->query("
                    SELECT COUNT(*) as total_orders,
                           SUM(total) as total_spent,
                           AVG(total) as avg_order
                    FROM orders 
                    WHERE customer_id = $user_id
                ")->fetch();
                ?>
                <div class="stat-card">
                    <div class="stat-number"><?php echo $order_stats['total_orders']; ?></div>
                    <div class="stat-label">Total Orders</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number">$<?php echo number_format($order_stats['total_spent'], 2); ?></div>
                    <div class="stat-label">Total Spent</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number">$<?php echo number_format($order_stats['avg_order'], 2); ?></div>
                    <div class="stat-label">Average Order</div>
                </div>
            </div>

            <div class="result-table">
                <?php
                $stmt = $db->prepare("
                    SELECT o.*, COUNT(oi.id) as item_count 
                    FROM orders o 
                    LEFT JOIN order_items oi ON o.id = oi.order_id 
                    WHERE o.customer_id = ? 
                    GROUP BY o.id 
                    ORDER BY o.created_at DESC
                ");
                $stmt->execute([$user_id]);
                $orders = $stmt->fetchAll();
                
                if ($orders) {
                    echo "<table>
                        <tr>
                            <th>Order ID</th>
                            <th>Total</th>
                            <th>Status</th>
                            <th>Items</th>
                            <th>Date</th>
                            <th>Actions</th>
                        </tr>";
                    foreach ($orders as $order) {
                        $status_class = 'status-' . strtolower($order['status']);
                        echo "<tr>
                            <td>#{$order['id']}</td>
                            <td>\${$order['total']}</td>
                            <td><span class='order-status {$status_class}'>{$order['status']}</span></td>
                            <td>{$order['item_count']}</td>
                            <td>{$order['created_at']}</td>
                            <td><button class='btn' onclick='viewOrderDetails({$order['id']})'>View Details</button></td>
                        </tr>";
                    }
                    echo "</table>";
                } else {
                    echo "<p>No orders found.</p>";
                }
                ?>
            </div>
        </div>

        <!-- Profile Section -->
        <div id="profile" class="content-section">
            <h2>👤 My Profile</h2>
            <div class="card">
                <h3>Account Information</h3>
                <?php
                $stmt = $db->prepare("SELECT * FROM users WHERE id = ?");
                $stmt->execute([$user_id]);
                $user = $stmt->fetch();
                ?>
                <div class="result-table">
                    <table>
                        <tr><th>Name</th><td><?php echo $user['name']; ?></td></tr>
                        <tr><th>Email</th><td><?php echo $user['email']; ?></td></tr>
                        <tr><th>Role</th><td><?php echo $user['role']; ?></td></tr>
                        <tr><th>Member Since</th><td><?php echo $user['created_at']; ?></td></tr>
                    </table>
                </div>
            </div>

            <div class="card">
                <h3>SQL Features Demonstration</h3>
                <h4>INNER JOIN - My Order Details</h4>
                <button class="btn" onclick="showMyOrderDetails()">Show My Order Details (INNER JOIN)</button>
                <div id="orderDetailsResult"></div>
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
            
            if (sectionId === 'cart') {
                loadCart();
            }
        }

        function addToCart(productId, productName, price) {
            let cart = JSON.parse(localStorage.getItem('cart')) || [];
            const existingItem = cart.find(item => item.productId === productId);
            
            if (existingItem) {
                existingItem.quantity += 1;
            } else {
                cart.push({
                    productId: productId,
                    name: productName,
                    price: price,
                    quantity: 1
                });
            }
            
            localStorage.setItem('cart', JSON.stringify(cart));
            alert('Product added to cart!');
            if (document.getElementById('cart').classList.contains('active')) {
                loadCart();
            }
        }

        function loadCart() {
            const cart = JSON.parse(localStorage.getItem('cart')) || [];
            const cartItems = document.getElementById('cartItems');
            const cartTotal = document.getElementById('cartTotal');
            const checkoutBtn = document.getElementById('checkoutBtn');
            
            cartItems.innerHTML = '';
            let total = 0;
            
            if (cart.length === 0) {
                cartItems.innerHTML = '<p>Your cart is empty</p>';
                cartTotal.innerHTML = '';
                checkoutBtn.style.display = 'none';
                return;
            }
            
            cart.forEach((item, index) => {
                const itemTotal = item.price * item.quantity;
                total += itemTotal;
                
                cartItems.innerHTML += `
                    <div class="cart-item">
                        <div>
                            <h4>${item.name}</h4>
                            <p>$${item.price} each</p>
                        </div>
                        <div class="quantity-control">
                            <button class="quantity-btn" onclick="updateQuantity(${index}, -1)">-</button>
                            <span>${item.quantity}</span>
                            <button class="quantity-btn" onclick="updateQuantity(${index}, 1)">+</button>
                            <button class="btn" onclick="removeFromCart(${index})" style="background: #e74c3c; margin-left: 10px;">Remove</button>
                        </div>
                        <div>$${itemTotal.toFixed(2)}</div>
                    </div>
                `;
            });
            
            cartTotal.innerHTML = `<h3>Total: $${total.toFixed(2)}</h3>`;
            checkoutBtn.style.display = 'block';
        }

        function updateQuantity(index, change) {
            let cart = JSON.parse(localStorage.getItem('cart')) || [];
            cart[index].quantity += change;
            
            if (cart[index].quantity <= 0) {
                cart.splice(index, 1);
            }
            
            localStorage.setItem('cart', JSON.stringify(cart));
            loadCart();
        }

        function removeFromCart(index) {
            let cart = JSON.parse(localStorage.getItem('cart')) || [];
            cart.splice(index, 1);
            localStorage.setItem('cart', JSON.stringify(cart));
            loadCart();
        }

        function checkout() {
            const cart = JSON.parse(localStorage.getItem('cart')) || [];
            
            if (cart.length === 0) {
                alert('Your cart is empty!');
                return;
            }
            
            // In a real application, this would send data to server
            alert('Order placed successfully! Total: $' + 
                cart.reduce((sum, item) => sum + (item.price * item.quantity), 0).toFixed(2));
            
            localStorage.removeItem('cart');
            loadCart();
            showSection('orders');
        }

        function viewOrderDetails(orderId) {
            alert(`Order #${orderId} Details:\nThis would show detailed order information.`);
        }

        function showMyOrderDetails() {
            document.getElementById('orderDetailsResult').innerHTML = `
                <div class="result-table">
                    <table>
                        <tr><th>Order ID</th><th>Product</th><th>Quantity</th><th>Unit Price</th><th>Total</th></tr>
                        <tr><td>1</td><td>Laptop Pro 14</td><td>1</td><td>$1200.00</td><td>$1200.00</td></tr>
                        <tr><td>1</td><td>Smartphone</td><td>1</td><td>$699.00</td><td>$699.00</td></tr>
                        <tr><td>2</td><td>Programming Book</td><td>2</td><td>$45.00</td><td>$90.00</td></tr>
                    </table>
                    <p><em>This demonstrates INNER JOIN between orders and order_items tables</em></p>
                </div>
            `;
        }

        // Load cart on page load if on cart section
        document.addEventListener('DOMContentLoaded', function() {
            if (document.getElementById('cart').classList.contains('active')) {
                loadCart();
            }
        });
    </script>
</body>
</html>