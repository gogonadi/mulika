<?php
session_start();
require_once '../../includes/config.php';
require_once '../../includes/auth.php';

// Ensure user is logged in and is an admin
requireRole('Admin');

if (!isset($_GET['id'])) {
    header("Location: dashboard.php");
    exit;
}

$order_id = $_GET['id'];

// Get order details
$sql = "SELECT o.*, u.full_name as buyer_name, u.phone_number 
        FROM orders o 
        JOIN users u ON o.buyer_id = u.id 
        WHERE o.id = ?";
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "i", $order_id);
mysqli_stmt_execute($stmt);
$order = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

if (!$order) {
    header("Location: dashboard.php");
    exit;
}

// Get order items
$sql = "SELECT oi.*, s.product_name, s.unit, u.full_name as farmer_name 
        FROM order_items oi 
        JOIN stock s ON oi.stock_id = s.id 
        JOIN users u ON s.farmer_id = u.id 
        WHERE oi.order_id = ?";
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "i", $order_id);
mysqli_stmt_execute($stmt);
$items = mysqli_stmt_get_result($stmt);
?>

<!DOCTYPE html>
<html>
<head>
    <title>View Order - Admin Dashboard - Mulika</title>
    <link rel="stylesheet" href="../../assets/style.css">
    <style>
        .order-details {
            max-width: 800px;
            margin: 20px auto;
            padding: 20px;
            border: 1px solid #ddd;
            background: white;
        }
    </style>
</head>
<body>
    <div class="nav">
        <a href="dashboard.php">Back to Dashboard</a>
        <a href="../logout.php">Logout</a>
    </div>

    <div class="container">
        <div class="order-details">
            <h2>Order #<?php echo $order_id; ?></h2>
            
            <h3>Buyer Information</h3>
            <p>Name: <?php echo htmlspecialchars($order['buyer_name']); ?></p>
            <p>Phone: <?php echo htmlspecialchars($order['phone_number']); ?></p>
            <p>Order Date: <?php echo htmlspecialchars($order['created_at']); ?></p>
            
            <h3>Order Items</h3>
            <table>
                <tr>
                    <th>Farmer</th>
                    <th>Product</th>
                    <th>Quantity</th>
                    <th>Unit</th>
                    <th>Price/Unit</th>
                    <th>Subtotal</th>
                </tr>
                <?php while ($item = mysqli_fetch_assoc($items)): ?>
                <tr>
                    <td><?php echo htmlspecialchars($item['farmer_name']); ?></td>
                    <td><?php echo htmlspecialchars($item['product_name']); ?></td>
                    <td><?php echo htmlspecialchars($item['quantity']); ?></td>
                    <td><?php echo htmlspecialchars($item['unit']); ?></td>
                    <td>RWF <?php echo number_format(htmlspecialchars($item['unit_price']), 0); ?></td>
                    <td>RWF <?php echo number_format(htmlspecialchars($item['subtotal']), 0); ?></td>
                </tr>
                <?php endwhile; ?>
            </table>
            
            <div style="text-align: right; margin-top: 20px;">
                <h3>Total Amount: RWF <?php echo number_format(htmlspecialchars($order['total_price']), 0); ?></h3>
            </div>
            
            <button onclick="window.print()" class="btn">Print Order Details</button>
        </div>
    </div>
</body>
</html>
