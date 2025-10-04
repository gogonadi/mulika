<?php
require_once '../../includes/config.php';
require_once '../../includes/auth.php';

// Ensure user is logged in and is a farmer
requireRole('Farmer');

$success = $error = '';

// Handle adding new stock
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $product_name = trim($_POST['product_name']);
    $quantity = trim($_POST['quantity']);
    $unit = trim($_POST['unit']);
    $price_per_unit = trim($_POST['price_per_unit']);
    
    if (empty($product_name) || empty($quantity) || empty($unit) || empty($price_per_unit)) {
        $error = "Please fill all fields.";
    } else {
        $sql = "INSERT INTO stock (farmer_id, product_name, quantity, unit, price_per_unit) 
                VALUES (?, ?, ?, ?, ?)";
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, "isdsd", $_SESSION['user_id'], $product_name, $quantity, $unit, $price_per_unit);
        
        if (mysqli_stmt_execute($stmt)) {
            $success = "Stock added successfully!";
        } else {
            $error = "Error adding stock.";
        }
    }
}

// Get farmer's current stock
$sql = "SELECT * FROM stock WHERE farmer_id = ? ORDER BY created_at DESC";
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "i", $_SESSION['user_id']);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
?>

<?php
// Get quick statistics
$farmer_id = $_SESSION['user_id'];

// Get total products
$sql = "SELECT COUNT(*) as total_products FROM stock WHERE farmer_id = ?";
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "i", $farmer_id);
mysqli_stmt_execute($stmt);
$total_products = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt))['total_products'];

// Get total sales
$sql = "SELECT COUNT(DISTINCT o.id) as total_orders, 
               SUM(oi.subtotal) as total_sales
        FROM orders o 
        JOIN order_items oi ON o.id = oi.order_id 
        JOIN stock s ON oi.stock_id = s.id 
        WHERE s.farmer_id = ?";
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "i", $farmer_id);
mysqli_stmt_execute($stmt);
$sales_data = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

// Get recent orders
$sql = "SELECT o.id, o.created_at, u.full_name as buyer_name,
               oi.quantity, oi.unit_price, oi.subtotal, s.product_name
        FROM orders o 
        JOIN order_items oi ON o.id = oi.order_id
        JOIN stock s ON oi.stock_id = s.id
        JOIN users u ON o.buyer_id = u.id
        WHERE s.farmer_id = ?
        ORDER BY o.created_at DESC
        LIMIT 5";
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "i", $farmer_id);
mysqli_stmt_execute($stmt);
$recent_orders = mysqli_stmt_get_result($stmt);

// Get low stock products
$sql = "SELECT * FROM stock 
        WHERE farmer_id = ? AND quantity < 100
        ORDER BY quantity ASC
        LIMIT 5";
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "i", $farmer_id);
mysqli_stmt_execute($stmt);
$low_stock = mysqli_stmt_get_result($stmt);

$page_title = 'Dashboard';
require_once 'header.php';
?>

<style>
    .quick-stats {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
        gap: 20px;
        margin-bottom: 30px;
    }

    .stat-card {
        background: white;
        padding: 20px;
        border-radius: 8px;
        box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        display: flex;
        align-items: center;
    }

    .stat-icon {
        font-size: 2.5em;
        margin-right: 15px;
        color: var(--primary-color);
    }

    .stat-info h3 {
        margin: 0;
        font-size: 1.8em;
        color: var(--dark-color);
    }

    .stat-info p {
        margin: 5px 0 0;
        color: #666;
    }

    .dashboard-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(400px, 1fr));
        gap: 20px;
        margin-top: 30px;
    }

    .dashboard-card {
        background: white;
        border-radius: 8px;
        box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        padding: 20px;
    }

    .dashboard-card h2 {
        margin: 0 0 20px;
        color: var(--dark-color);
        font-size: 1.2em;
        padding-bottom: 10px;
        border-bottom: 2px solid var(--primary-color);
    }

    .action-buttons {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
        gap: 15px;
        margin: 30px 0;
    }

    .action-button {
        display: flex;
        align-items: center;
        justify-content: center;
        padding: 15px;
        background: var(--primary-color);
        color: white;
        text-decoration: none;
        border-radius: 8px;
        transition: transform 0.3s ease, background 0.3s ease;
    }

    .action-button:hover {
        transform: translateY(-2px);
        background: var(--dark-color);
    }

    .action-icon {
        margin-right: 10px;
        font-size: 1.2em;
    }

    .recent-orders-table, .low-stock-table {
        width: 100%;
        border-collapse: collapse;
    }

    .recent-orders-table th, .recent-orders-table td,
    .low-stock-table th, .low-stock-table td {
        padding: 12px;
        text-align: left;
        border-bottom: 1px solid #eee;
    }

    .recent-orders-table th, .low-stock-table th {
        background: rgba(0,0,139,0.05);
        color: var(--dark-color);
    }

    @media (max-width: 768px) {
        .dashboard-grid {
            grid-template-columns: 1fr;
        }
    }
</style>
<div class="quick-stats">
    <div class="stat-card">
        <div class="stat-icon">📦</div>
        <div class="stat-info">
            <h3><?php echo $total_products; ?></h3>
            <p>Total Products</p>
        </div>
    </div>
    
    <div class="stat-card">
        <div class="stat-icon">📊</div>
        <div class="stat-info">
            <h3><?php echo $sales_data['total_orders'] ?? 0; ?></h3>
            <p>Total Orders</p>
        </div>
    </div>
    
    <div class="stat-card">
        <div class="stat-icon">💰</div>
        <div class="stat-info">
            <h3>RWF <?php echo number_format($sales_data['total_sales'] ?? 0, 0); ?></h3>
            <p>Total Sales</p>
        </div>
    </div>
</div>

<div class="action-buttons">
    <a href="stock.php?action=add" class="action-button">
        <span class="action-icon">➕</span>
        Add New Product
    </a>
    <a href="stock.php" class="action-button">
        <span class="action-icon">📋</span>
        Manage Stock
    </a>
    <a href="sales.php" class="action-button">
        <span class="action-icon">📈</span>
        View Sales Report
    </a>
</div>

<div class="dashboard-grid">
    <div class="dashboard-card">
        <h2>Recent Orders</h2>
        <table class="recent-orders-table">
            <thead>
                <tr>
                    <th>Order ID</th>
                    <th>Buyer</th>
                    <th>Product</th>
                    <th>Amount</th>
                    <th>Date</th>
                </tr>
            </thead>
            <tbody>
                <?php while ($order = mysqli_fetch_assoc($recent_orders)): ?>
                <tr>
                    <td>#<?php echo $order['id']; ?></td>
                    <td><?php echo htmlspecialchars($order['buyer_name']); ?></td>
                    <td><?php echo htmlspecialchars($order['product_name']); ?></td>
                    <td>RWF <?php echo number_format($order['subtotal'], 0); ?></td>
                    <td><?php echo date('M d, Y', strtotime($order['created_at'])); ?></td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
    
    <div class="dashboard-card">
        <h2>Low Stock Alert</h2>
        <table class="low-stock-table">
            <thead>
                <tr>
                    <th>Product</th>
                    <th>Quantity</th>
                    <th>Unit</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php while ($product = mysqli_fetch_assoc($low_stock)): ?>
                <tr>
                    <td><?php echo htmlspecialchars($product['product_name']); ?></td>
                    <td><?php echo $product['quantity']; ?></td>
                    <td><?php echo htmlspecialchars($product['unit']); ?></td>
                    <td>
                        <a href="stock.php?action=edit&id=<?php echo $product['id']; ?>" 
                           style="color: var(--primary-color);">Update Stock</a>
                    </td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
</div>
        
        
        <h2>My Current Stock</h2>
        <table>
            <tr>
                <th>Product</th>
                <th>Quantity</th>
                <th>Unit</th>
                <th>Price/Unit</th>
                <th>Date Added</th>
            </tr>
            <?php while ($row = mysqli_fetch_assoc($result)): ?>
            <tr>
                <td><?php echo htmlspecialchars($row['product_name']); ?></td>
                <td><?php echo htmlspecialchars($row['quantity']); ?></td>
                <td><?php echo htmlspecialchars($row['unit']); ?></td>
                <td>RWF <?php echo number_format(htmlspecialchars($row['price_per_unit']), 0); ?></td>
                <td><?php echo htmlspecialchars($row['created_at']); ?></td>
            </tr>
            <?php endwhile; ?>
        </table>
<?php require_once 'footer.php'; ?>
