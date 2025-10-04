<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once '../../includes/config.php';
require_once '../../includes/auth.php';

// Ensure user is logged in and is a buyer
requireRole('Buyer');

// Get all orders for the current buyer
$sql = "SELECT o.*, 
               COUNT(oi.id) as item_count,
               GROUP_CONCAT(DISTINCT s.product_name SEPARATOR ', ') as products
        FROM orders o 
        LEFT JOIN order_items oi ON o.id = oi.order_id
        LEFT JOIN stock s ON oi.stock_id = s.id
        WHERE o.buyer_id = ?
        GROUP BY o.id
        ORDER BY o.created_at DESC";

$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "i", $_SESSION['user_id']);
mysqli_stmt_execute($stmt);
$orders = mysqli_stmt_get_result($stmt);
?>

<!DOCTYPE html>
<html>
<head>
    <title>My Orders - Mulika</title>
    <link rel="stylesheet" href="../../assets/style.css">
    <style>
        .order-card {
            background: white;
            padding: 15px;
            margin-bottom: 15px;
            border-radius: 5px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        .order-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 10px;
            padding-bottom: 10px;
            border-bottom: 1px solid #eee;
        }
        .order-products {
            color: #666;
            margin: 10px 0;
        }
        .order-footer {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-top: 10px;
            padding-top: 10px;
            border-top: 1px solid #eee;
        }
        .status-tag {
            background: #4CAF50;
            color: white;
            padding: 3px 8px;
            border-radius: 3px;
            font-size: 0.9em;
        }
    </style>
</head>
<body>
    <div class="nav">
        <a href="dashboard.php">Dashboard</a>
        <a href="orders.php" class="active">My Orders</a>
        <a href="../logout.php">Logout</a>
    </div>

    <div class="container">
        <h2>My Orders</h2>
        
        <?php if (mysqli_num_rows($orders) > 0): ?>
            <?php while ($order = mysqli_fetch_assoc($orders)): ?>
                <div class="order-card">
                    <div class="order-header">
                        <div>
                            <strong>Order #<?php echo $order['id']; ?></strong>
                            <div class="order-date">
                                <?php echo date('F j, Y g:i A', strtotime($order['created_at'])); ?>
                            </div>
                        </div>
                        <div class="status-tag">Completed</div>
                    </div>
                    
                    <div class="order-products">
                        <strong>Products:</strong> 
                        <?php echo htmlspecialchars($order['products']); ?>
                    </div>
                    
                    <div class="order-footer">
                        <div>
                            <strong>Total Items:</strong> <?php echo $order['item_count']; ?>
                            <br>
                            <strong>Total Amount:</strong> RWF <?php echo number_format($order['total_price'], 0); ?>
                        </div>
                        <div>
                            <strong>Total Amount:</strong> 
                            $<?php echo number_format($order['total_price'], 2); ?>
                            <a href="receipt.php?order_id=<?php echo $order['id']; ?>" 
                               class="btn" style="margin-left: 10px;">View Receipt</a>
                        </div>
                    </div>
                </div>
            <?php endwhile; ?>
        <?php else: ?>
            <div class="message">
                <p>You haven't placed any orders yet.</p>
                <a href="dashboard.php" class="btn">Browse Products</a>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>
