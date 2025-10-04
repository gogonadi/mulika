<?php
session_start();
require_once '../../includes/config.php';
require_once '../../includes/auth.php';

// Ensure user is logged in and is an admin
requireRole('Admin');

// Get all users
$users_sql = "SELECT * FROM users ORDER BY role, created_at DESC";
$users_result = mysqli_query($conn, $users_sql);

// Get all stock
$stock_sql = "SELECT s.*, u.full_name as farmer_name 
              FROM stock s 
              JOIN users u ON s.farmer_id = u.id 
              ORDER BY s.created_at DESC";
$stock_result = mysqli_query($conn, $stock_sql);

// Get all orders
$orders_sql = "SELECT o.*, u.full_name as buyer_name 
               FROM orders o 
               JOIN users u ON o.buyer_id = u.id 
               ORDER BY o.created_at DESC";
$orders_result = mysqli_query($conn, $orders_sql);
?>

<!DOCTYPE html>
<html>
<head>
    <title>Admin Dashboard - Mulika</title>
    <link rel="stylesheet" href="../../assets/style.css">
    <style>
        .dashboard-section {
            margin-bottom: 30px;
        }
    </style>
</head>
<body>
    <div class="nav">
        Welcome Admin: <?php echo htmlspecialchars($_SESSION['full_name']); ?> 
        <a href="../logout.php">Logout</a>
    </div>

    <div class="container">
        <div class="dashboard-section">
            <h2>Users</h2>
            <table>
                <tr>
                    <th>Name</th>
                    <th>Phone</th>
                    <th>Email</th>
                    <th>Role</th>
                    <th>Joined</th>
                </tr>
                <?php while ($user = mysqli_fetch_assoc($users_result)): ?>
                <tr>
                    <td><?php echo htmlspecialchars($user['full_name']); ?></td>
                    <td><?php echo htmlspecialchars($user['phone_number']); ?></td>
                    <td><?php echo htmlspecialchars($user['email'] ?: 'N/A'); ?></td>
                    <td><?php echo htmlspecialchars($user['role']); ?></td>
                    <td><?php echo htmlspecialchars($user['created_at']); ?></td>
                </tr>
                <?php endwhile; ?>
            </table>
        </div>
        
        <div class="dashboard-section">
            <h2>Stock</h2>
            <table>
                <tr>
                    <th>Farmer</th>
                    <th>Product</th>
                    <th>Quantity</th>
                    <th>Unit</th>
                    <th>Price/Unit</th>
                    <th>Added</th>
                </tr>
                <?php while ($stock = mysqli_fetch_assoc($stock_result)): ?>
                <tr>
                    <td><?php echo htmlspecialchars($stock['farmer_name']); ?></td>
                    <td><?php echo htmlspecialchars($stock['product_name']); ?></td>
                    <td><?php echo htmlspecialchars($stock['quantity']); ?></td>
                    <td><?php echo htmlspecialchars($stock['unit']); ?></td>
                    <td>RWF <?php echo number_format(htmlspecialchars($stock['price_per_unit']), 0); ?></td>
                    <td><?php echo htmlspecialchars($stock['created_at']); ?></td>
                </tr>
                <?php endwhile; ?>
            </table>
        </div>
        
        <div class="dashboard-section">
            <h2>Orders</h2>
            <table>
                <tr>
                    <th>Order ID</th>
                    <th>Buyer</th>
                    <th>Total Price</th>
                    <th>Date</th>
                    <th>Action</th>
                </tr>
                <?php while ($order = mysqli_fetch_assoc($orders_result)): ?>
                <tr>
                    <td><?php echo $order['id']; ?></td>
                    <td><?php echo htmlspecialchars($order['buyer_name']); ?></td>
                    <td>RWF <?php echo number_format(htmlspecialchars($order['total_price']), 0); ?></td>
                    <td><?php echo htmlspecialchars($order['created_at']); ?></td>
                    <td>
                        <a href="view_order.php?id=<?php echo $order['id']; ?>" class="btn">View Details</a>
                    </td>
                </tr>
                <?php endwhile; ?>
            </table>
        </div>
    </div>
</body>
</html>
