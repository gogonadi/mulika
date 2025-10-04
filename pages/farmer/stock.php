<?php
session_start();
require_once '../../includes/config.php';
require_once '../../includes/auth.php';

// Ensure user is logged in and is a farmer
requireRole('Farmer');

$farmer_id = $_SESSION['user_id'];
$success = $error = '';

// Handle form submissions
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    if (isset($_POST['add_stock']) || isset($_POST['update_stock'])) {
        $product_name = trim($_POST['product_name']);
        $quantity = trim($_POST['quantity']);
        $unit = trim($_POST['unit']);
        $price_per_unit = trim($_POST['price_per_unit']);
        
        if (empty($product_name) || empty($quantity) || empty($unit) || empty($price_per_unit)) {
            $error = "Please fill all fields.";
        } else {
            if (isset($_POST['add_stock'])) {
                $sql = "INSERT INTO stock (farmer_id, product_name, quantity, unit, price_per_unit) 
                        VALUES (?, ?, ?, ?, ?)";
                $stmt = mysqli_prepare($conn, $sql);
                mysqli_stmt_bind_param($stmt, "isdsd", $farmer_id, $product_name, $quantity, $unit, $price_per_unit);
                
                if (mysqli_stmt_execute($stmt)) {
                    $success = "Stock added successfully!";
                } else {
                    $error = "Error adding stock.";
                }
            } else {
                $id = $_POST['stock_id'];
                $sql = "UPDATE stock SET product_name=?, quantity=?, unit=?, price_per_unit=? 
                        WHERE id=? AND farmer_id=?";
                $stmt = mysqli_prepare($conn, $sql);
                mysqli_stmt_bind_param($stmt, "sdsdii", $product_name, $quantity, $unit, $price_per_unit, $id, $farmer_id);
                
                if (mysqli_stmt_execute($stmt)) {
                    $success = "Stock updated successfully!";
                } else {
                    $error = "Error updating stock.";
                }
            }
        }
    }
}

// Get stock data for editing
$edit_data = null;
if (isset($_GET['action']) && $_GET['action'] == 'edit' && isset($_GET['id'])) {
    $id = $_GET['id'];
    $sql = "SELECT * FROM stock WHERE id = ? AND farmer_id = ?";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "ii", $id, $farmer_id);
    mysqli_stmt_execute($stmt);
    $edit_data = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
}

// Get all stock for the farmer
$sql = "SELECT * FROM stock WHERE farmer_id = ? ORDER BY created_at DESC";
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "i", $farmer_id);
mysqli_stmt_execute($stmt);
$stock_result = mysqli_stmt_get_result($stmt);

$page_title = isset($_GET['action']) && $_GET['action'] == 'add' ? 'Add Stock' : 'Stock Management';
require_once 'header.php';
?>
<link rel="stylesheet" href="../../assets/farmer-styles.css">
<script src="../../assets/js/stock.js" defer></script>

<?php require_once '../../assets/stock-scripts.php'; ?>

<div class="page-container">
    <div class="search-filter-section">
        <div class="search-container">
            <span class="search-icon">🔍</span>
            <input type="text" id="stockSearch" class="search-input" placeholder="Search products...">
            <div class="suggestions-container"></div>
        </div>
        
        <div class="filter-section">
            <button class="filter-button active" data-filter="all">All Products</button>
            <button class="filter-button" data-filter="low-stock">Low Stock</button>
            <button class="filter-button" data-filter="out-of-stock">Out of Stock</button>
            <button class="btn-action btn-view" id="addNewStockBtn">+ Add New Stock</button>
        </div>
    </div>

    <?php if (isset($_GET['success'])): ?>
        <div class="message message-success"><?php echo htmlspecialchars($_GET['success']); ?></div>
    <?php endif; ?>

    <div class="content-card" id="stockForm" style="display: <?php echo (isset($_GET['action']) && ($_GET['action'] == 'edit' || $_GET['action'] == 'add')) ? 'block' : 'none'; ?>">
        <div class="card-header">
            <h2 class="card-title"><?php echo isset($_GET['action']) && $_GET['action'] == 'edit' ? 'Edit Stock' : 'Add New Stock'; ?></h2>
            <button type="button" class="btn-action btn-delete" onclick="hideStockForm()">✕ Close</button>
        </div>
        
        <?php if (!empty($error)): ?>
            <div class="message message-error"><?php echo $error; ?></div>
        <?php endif; ?>
        
        <?php if (!empty($success)): ?>
            <div class="message message-success"><?php echo $success; ?></div>
        <?php endif; ?>
        
        <form method="post">
            <?php if ($edit_data): ?>
                <input type="hidden" name="stock_id" value="<?php echo $edit_data['id']; ?>">
            <?php endif; ?>
            
            <div class="form-group">
                <label>Product Name</label>
                <input type="text" name="product_name" class="form-control" required 
                       value="<?php echo $edit_data ? htmlspecialchars($edit_data['product_name']) : ''; ?>">
            </div>
            
            <div class="form-group">
                <label>Quantity</label>
                <input type="number" step="0.01" name="quantity" class="form-control" required 
                       value="<?php echo $edit_data ? $edit_data['quantity'] : ''; ?>">
            </div>
            
            <div class="form-group">
                <label>Unit</label>
                <select name="unit" class="form-control" required>
                    <option value="kg" <?php echo $edit_data && $edit_data['unit'] == 'kg' ? 'selected' : ''; ?>>Kilograms (kg)</option>
                    <option value="liters" <?php echo $edit_data && $edit_data['unit'] == 'liters' ? 'selected' : ''; ?>>Liters</option>
                    <option value="pieces" <?php echo $edit_data && $edit_data['unit'] == 'pieces' ? 'selected' : ''; ?>>Pieces</option>
                </select>
            </div>
            
            <div class="form-group">
                <label>Price per Unit</label>
                <input type="number" step="0.01" name="price_per_unit" class="form-control" required 
                       value="<?php echo $edit_data ? $edit_data['price_per_unit'] : ''; ?>">
            </div>
            
            <button type="submit" name="<?php echo $edit_data ? 'update_stock' : 'add_stock'; ?>" class="btn-action btn-view">
                <?php echo $edit_data ? 'Update Stock' : 'Add Stock'; ?>
            </button>
            
            <?php if ($edit_data): ?>
                <a href="stock.php" class="btn-action btn-delete">Cancel</a>
            <?php endif; ?>
        </form>
    </div>
    
    <div class="content-card">
        <div class="card-header">
            <h2 class="card-title">Current Stock</h2>
        </div>
        <table class="data-table">
            <thead>
                <tr>
                    <th>Product</th>
                    <th>Quantity</th>
                    <th>Unit</th>
                    <th>Price/Unit</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php while ($row = mysqli_fetch_assoc($stock_result)): ?>
                <tr>
                    <td><?php echo htmlspecialchars($row['product_name']); ?></td>
                    <td><?php echo $row['quantity']; ?></td>
                    <td><?php echo htmlspecialchars($row['unit']); ?></td>
                    <td>$<?php echo number_format($row['price_per_unit'], 2); ?></td>
                    <td class="action-buttons">
                        <a href="#" class="btn-action btn-view" onclick="viewStock(<?php echo $row['id']; ?>)">
                            <span>👁️</span> View
                        </a>
                        <a href="stock.php?action=edit&id=<?php echo $row['id']; ?>" class="btn-action btn-edit">
                            <span>✏️</span> Edit
                        </a>
                        <a href="stock.php?action=delete&id=<?php echo $row['id']; ?>" class="btn-action btn-delete delete-btn">
                            <span>🗑️</span> Delete
                        </a>
                    </td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once 'footer.php'; ?>
