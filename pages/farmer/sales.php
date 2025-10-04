<?php
require_once '../../includes/config.php';
require_once '../../includes/auth.php';

// Ensure user is logged in and is a farmer
requireRole('Farmer');

$farmer_id = $_SESSION['user_id'];

// Get date range filters
$start_date = isset($_GET['start_date']) ? $_GET['start_date'] : date('Y-m-01');
$end_date = isset($_GET['end_date']) ? $_GET['end_date'] : date('Y-m-d');

// Get sales data
$sql = "SELECT o.id, o.created_at, u.full_name as buyer_name,
               s.product_name, oi.quantity, oi.unit_price, oi.subtotal
        FROM orders o 
        JOIN order_items oi ON o.id = oi.order_id
        JOIN stock s ON oi.stock_id = s.id
        JOIN users u ON o.buyer_id = u.id
        WHERE s.farmer_id = ? 
        AND DATE(o.created_at) BETWEEN ? AND ?
        ORDER BY o.created_at DESC";

$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "iss", $farmer_id, $start_date, $end_date);
mysqli_stmt_execute($stmt);
$sales = mysqli_stmt_get_result($stmt);

// Get summary statistics
$sql = "SELECT 
            COUNT(DISTINCT o.id) as total_orders,
            COUNT(DISTINCT o.buyer_id) as unique_customers,
            SUM(oi.quantity) as total_units_sold,
            SUM(oi.subtotal) as total_revenue
        FROM orders o 
        JOIN order_items oi ON o.id = oi.order_id
        JOIN stock s ON oi.stock_id = s.id
        WHERE s.farmer_id = ?
        AND DATE(o.created_at) BETWEEN ? AND ?";

$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "iss", $farmer_id, $start_date, $end_date);
mysqli_stmt_execute($stmt);
$summary = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

// Get top products
$sql = "SELECT s.product_name,
               SUM(oi.quantity) as total_quantity,
               SUM(oi.subtotal) as total_revenue
        FROM order_items oi
        JOIN stock s ON oi.stock_id = s.id
        JOIN orders o ON oi.order_id = o.id
        WHERE s.farmer_id = ?
        AND DATE(o.created_at) BETWEEN ? AND ?
        GROUP BY s.id
        ORDER BY total_revenue DESC
        LIMIT 5";

$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "iss", $farmer_id, $start_date, $end_date);
mysqli_stmt_execute($stmt);
$top_products = mysqli_stmt_get_result($stmt);

$page_title = 'Sales Report';
require_once 'header.php';
?>
<link rel="stylesheet" href="../../assets/css/sales.css">
<script src="../../assets/js/sales.js" defer></script>

<div class="page-container">
    <!-- Search and Filter Section -->
    <div class="search-filter-section">
        <div class="search-container">
            <span class="search-icon">🔍</span>
            <input type="text" class="search-input" placeholder="Search sales by product, buyer, or order ID...">
        </div>
        
        <form class="date-filter" method="get">
            <input type="date" name="start_date" value="<?php echo $start_date; ?>" required>
            <input type="date" name="end_date" value="<?php echo $end_date; ?>" required>
            <button type="submit" class="btn-primary">Apply Filter</button>
        </form>
    </div>

<div class="summary-cards">
    <div class="summary-card">
        <h3><?php echo $summary['total_orders']; ?></h3>
        <p>Total Orders</p>
    </div>
    <div class="summary-card">
        <h3><?php echo $summary['unique_customers']; ?></h3>
        <p>Unique Customers</p>
    </div>
    <div class="summary-card">
        <h3><?php echo number_format($summary['total_units_sold']); ?></h3>
        <p>Units Sold</p>
    </div>
    <div class="summary-card">
        <h3>RWF <?php echo number_format($summary['total_revenue'], 0); ?></h3>
        <p>Total Revenue</p>
    </div>
</div>

    <div class="content-grid">
        <!-- Sales History -->
        <div class="content-card">
            <div class="card-header">
                <h2>Sales History</h2>
                <button class="btn-primary" onclick="exportSalesReport()">Export Report</button>
            </div>
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Order ID</th>
                        <th>Date</th>
                        <th>Buyer</th>
                        <th>Product</th>
                        <th>Quantity</th>
                        <th>Unit Price</th>
                        <th>Total</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($row = mysqli_fetch_assoc($sales)): ?>
                    <tr>
                        <td>#<?php echo $row['id']; ?></td>
                        <td><?php echo date('M d, Y', strtotime($row['created_at'])); ?></td>
                        <td><?php echo htmlspecialchars($row['buyer_name']); ?></td>
                        <td><?php echo htmlspecialchars($row['product_name']); ?></td>
                        <td><?php echo $row['quantity']; ?> kg</td>
                        <td>RWF <?php echo number_format($row['unit_price'], 0); ?></td>
                        <td>RWF <?php echo number_format($row['subtotal'], 0); ?></td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>

        <!-- Top Products -->
        <div class="content-card">
            <div class="card-header">
                <h2>Top Products</h2>
            </div>
            <?php 
            $rank = 1;
            while ($product = mysqli_fetch_assoc($top_products)): 
            ?>
            <div class="product-rank">
                <div class="rank-number"><?php echo $rank++; ?></div>
                <div class="product-details">
                    <h3><?php echo htmlspecialchars($product['product_name']); ?></h3>
                    <p><?php echo number_format($product['total_quantity']); ?> kg sold • RWF <?php echo number_format($product['total_revenue'], 0); ?> revenue</p>
                </div>
            </div>
            <?php endwhile; ?>
        </div>
    </div>
</div>
