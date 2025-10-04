<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once '../../includes/config.php';
require_once '../../includes/auth.php';

// Ensure user is logged in and is a buyer
requireRole('Buyer');

// Get product ID from URL
$product_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

// Get product details
$sql = "SELECT s.*, u.full_name as farmer_name, u.phone as farmer_phone 
        FROM stock s 
        JOIN users u ON s.farmer_id = u.id 
        WHERE s.id = ?";
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "i", $product_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$product = mysqli_fetch_assoc($result);

if (!$product) {
    header("Location: products.php");
    exit;
}
?>
<!DOCTYPE html>
<html>
<head>
    <title><?php echo htmlspecialchars($product['product_name']); ?> - Mulika</title>
    <link rel="stylesheet" href="../../assets/css/buyer.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        body {
            padding-top: var(--header-height);
            background-color: var(--background-color);
        }
        
        .product-view-container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 2rem;
        }
        
        .breadcrumb {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            margin-bottom: 2rem;
            font-size: 0.875rem;
            color: var(--text-secondary);
        }
        
        .breadcrumb a {
            color: var(--text-secondary);
            text-decoration: none;
        }
        
        .breadcrumb a:hover {
            color: var(--primary-color);
        }
        
        .product-view-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 3rem;
            background-color: var(--surface-color);
            border-radius: 0.5rem;
            padding: 2rem;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
        }
        
        .product-image-section {
            display: flex;
            align-items: center;
            justify-content: center;
            background-color: var(--background-color);
            border-radius: 0.5rem;
            padding: 3rem;
            font-size: 8rem;
            min-height: 400px;
        }
        
        .product-details-section {
            display: flex;
            flex-direction: column;
        }
        
        .product-title {
            font-size: 2rem;
            font-weight: 600;
            margin-bottom: 1rem;
        }
        
        .product-rating {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            margin-bottom: 1.5rem;
        }
        
        .stars {
            color: #fbbf24;
        }
        
        .product-price-large {
            font-size: 2.5rem;
            font-weight: 700;
            color: var(--primary-color);
            margin-bottom: 0.5rem;
        }
        
        .product-price-unit {
            font-size: 1rem;
            color: var(--text-secondary);
            margin-bottom: 2rem;
        }
        
        .product-info-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 1rem;
            margin-bottom: 2rem;
            padding: 1.5rem;
            background-color: var(--background-color);
            border-radius: 0.5rem;
        }
        
        .info-item {
            display: flex;
            flex-direction: column;
        }
        
        .info-label {
            font-size: 0.875rem;
            color: var(--text-secondary);
            margin-bottom: 0.25rem;
        }
        
        .info-value {
            font-weight: 600;
            font-size: 1.125rem;
        }
        
        .availability-status {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.5rem 1rem;
            border-radius: 0.375rem;
            font-weight: 500;
            margin-bottom: 2rem;
        }
        
        .availability-status.in-stock {
            background-color: #d1fae5;
            color: var(--success-color);
        }
        
        .availability-status.low-stock {
            background-color: #fef3c7;
            color: var(--warning-color);
        }
        
        .availability-status.out-of-stock {
            background-color: #fee2e2;
            color: var(--danger-color);
        }
        
        .quantity-selector {
            margin-bottom: 2rem;
        }
        
        .quantity-selector label {
            display: block;
            font-weight: 600;
            margin-bottom: 0.75rem;
        }
        
        .quantity-controls {
            display: flex;
            align-items: center;
            gap: 1rem;
        }
        
        .quantity-btn {
            width: 40px;
            height: 40px;
            border: 1px solid var(--border-color);
            background-color: var(--surface-color);
            border-radius: 0.375rem;
            cursor: pointer;
            font-size: 1.25rem;
            font-weight: 600;
            transition: all 0.2s ease;
        }
        
        .quantity-btn:hover {
            background-color: var(--primary-color);
            color: var(--surface-color);
            border-color: var(--primary-color);
        }
        
        .quantity-display {
            width: 80px;
            padding: 0.75rem;
            border: 1px solid var(--border-color);
            border-radius: 0.375rem;
            text-align: center;
            font-size: 1.125rem;
            font-weight: 600;
        }
        
        .action-buttons {
            display: flex;
            gap: 1rem;
            margin-bottom: 2rem;
        }
        
        .btn {
            flex: 1;
            padding: 1rem 2rem;
            border: none;
            border-radius: 0.375rem;
            font-weight: 600;
            font-size: 1rem;
            cursor: pointer;
            transition: all 0.2s ease;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
        }
        
        .btn-primary {
            background-color: var(--primary-color);
            color: var(--surface-color);
        }
        
        .btn-primary:hover {
            background-color: var(--secondary-color);
        }
        
        .btn-secondary {
            background-color: var(--background-color);
            color: var(--text-primary);
            border: 2px solid var(--border-color);
        }
        
        .btn-secondary:hover {
            border-color: var(--primary-color);
            color: var(--primary-color);
        }
        
        .btn:disabled {
            opacity: 0.5;
            cursor: not-allowed;
        }
        
        .farmer-info {
            padding: 1.5rem;
            background-color: var(--background-color);
            border-radius: 0.5rem;
            margin-top: auto;
        }
        
        .farmer-info h3 {
            font-size: 1.125rem;
            margin-bottom: 1rem;
        }
        
        .farmer-details {
            display: flex;
            flex-direction: column;
            gap: 0.75rem;
        }
        
        .farmer-detail-item {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            color: var(--text-secondary);
        }
        
        .farmer-detail-item i {
            width: 1.25rem;
            text-align: center;
        }
        
        @media (max-width: 768px) {
            .product-view-grid {
                grid-template-columns: 1fr;
                gap: 2rem;
            }
            
            .product-image-section {
                min-height: 300px;
                font-size: 6rem;
            }
            
            .product-info-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <?php include 'header.php'; ?>
    
    <div class="product-view-container">
        <div class="breadcrumb">
            <a href="dashboard.php">Home</a>
            <i class="fas fa-chevron-right"></i>
            <a href="products.php">Products</a>
            <i class="fas fa-chevron-right"></i>
            <span><?php echo htmlspecialchars($product['product_name']); ?></span>
        </div>
        
        <div class="product-view-grid">
            <div class="product-image-section">
                🌾
            </div>
            
            <div class="product-details-section">
                <h1 class="product-title"><?php echo htmlspecialchars($product['product_name']); ?></h1>
                
                <div class="product-rating">
                    <div class="stars">
                        <i class="fas fa-star"></i>
                        <i class="fas fa-star"></i>
                        <i class="fas fa-star"></i>
                        <i class="fas fa-star"></i>
                        <i class="fas fa-star-half-alt"></i>
                    </div>
                    <span>(4.5 / 5)</span>
                </div>
                
                <div class="product-price-large">
                    RWF <?php echo number_format($product['price_per_unit']); ?>
                </div>
                <div class="product-price-unit">
                    per <?php echo htmlspecialchars($product['unit']); ?>
                </div>
                
                <?php
                $availabilityClass = 'in-stock';
                $availabilityText = 'In Stock';
                $availabilityIcon = 'fa-check-circle';
                
                if ($product['quantity'] <= 0) {
                    $availabilityClass = 'out-of-stock';
                    $availabilityText = 'Out of Stock';
                    $availabilityIcon = 'fa-times-circle';
                } elseif ($product['quantity'] < 10) {
                    $availabilityClass = 'low-stock';
                    $availabilityText = 'Low Stock';
                    $availabilityIcon = 'fa-exclamation-circle';
                }
                ?>
                
                <div class="availability-status <?php echo $availabilityClass; ?>">
                    <i class="fas <?php echo $availabilityIcon; ?>"></i>
                    <?php echo $availabilityText; ?>
                </div>
                
                <div class="product-info-grid">
                    <div class="info-item">
                        <span class="info-label">Available Quantity</span>
                        <span class="info-value"><?php echo htmlspecialchars($product['quantity']); ?> <?php echo htmlspecialchars($product['unit']); ?></span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">Unit Type</span>
                        <span class="info-value"><?php echo htmlspecialchars($product['unit']); ?></span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">Product ID</span>
                        <span class="info-value">#<?php echo $product['id']; ?></span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">Listed Date</span>
                        <span class="info-value"><?php echo date('M d, Y', strtotime($product['created_at'])); ?></span>
                    </div>
                </div>
                
                <?php if ($product['quantity'] > 0): ?>
                <div class="quantity-selector">
                    <label>Quantity</label>
                    <div class="quantity-controls">
                        <button class="quantity-btn" onclick="decreaseQuantity()">-</button>
                        <input type="number" id="quantity" class="quantity-display" value="1" min="1" max="<?php echo $product['quantity']; ?>" readonly>
                        <button class="quantity-btn" onclick="increaseQuantity()">+</button>
                    </div>
                </div>
                
                <div class="action-buttons">
                    <button class="btn btn-primary" onclick="addToCart()">
                        <i class="fas fa-cart-plus"></i>
                        Add to Cart
                    </button>
                    <button class="btn btn-secondary" onclick="toggleWishlist()" id="wishlistBtn">
                        <i class="fas fa-heart"></i>
                        Add to Wishlist
                    </button>
                </div>
                <?php else: ?>
                <div class="action-buttons">
                    <button class="btn btn-primary" disabled>
                        <i class="fas fa-times-circle"></i>
                        Out of Stock
                    </button>
                    <button class="btn btn-secondary" onclick="toggleWishlist()" id="wishlistBtn">
                        <i class="fas fa-heart"></i>
                        Add to Wishlist
                    </button>
                </div>
                <?php endif; ?>
                
                <div class="farmer-info">
                    <h3>Seller Information</h3>
                    <div class="farmer-details">
                        <div class="farmer-detail-item">
                            <i class="fas fa-user"></i>
                            <span><?php echo htmlspecialchars($product['farmer_name']); ?></span>
                        </div>
                        <div class="farmer-detail-item">
                            <i class="fas fa-phone"></i>
                            <span><?php echo htmlspecialchars($product['farmer_phone']); ?></span>
                        </div>
                        <div class="farmer-detail-item">
                            <i class="fas fa-map-marker-alt"></i>
                            <span>Rwanda</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script>
        const productData = {
            id: <?php echo $product['id']; ?>,
            name: '<?php echo addslashes($product['product_name']); ?>',
            price: <?php echo $product['price_per_unit']; ?>,
            maxQty: <?php echo $product['quantity']; ?>,
            unit: '<?php echo addslashes($product['unit']); ?>',
            farmer: '<?php echo addslashes($product['farmer_name']); ?>'
        };
        
        function increaseQuantity() {
            const input = document.getElementById('quantity');
            const currentValue = parseInt(input.value);
            if (currentValue < productData.maxQty) {
                input.value = currentValue + 1;
            }
        }
        
        function decreaseQuantity() {
            const input = document.getElementById('quantity');
            const currentValue = parseInt(input.value);
            if (currentValue > 1) {
                input.value = currentValue - 1;
            }
        }
        
        function addToCart() {
            const quantity = parseInt(document.getElementById('quantity').value);
            const cart = JSON.parse(localStorage.getItem('cart') || '[]');
            const existingIndex = cart.findIndex(item => item.id === productData.id);
            
            if (existingIndex >= 0) {
                const newQty = cart[existingIndex].quantity + quantity;
                if (newQty <= productData.maxQty) {
                    cart[existingIndex].quantity = newQty;
                } else {
                    alert('Cannot add more than available quantity');
                    return;
                }
            } else {
                cart.push({
                    id: productData.id,
                    name: productData.name,
                    price: productData.price,
                    quantity: quantity,
                    maxQty: productData.maxQty,
                    unit: productData.unit
                });
            }
            
            localStorage.setItem('cart', JSON.stringify(cart));
            updateCartBadge();
            alert('Product added to cart!');
        }
        
        function toggleWishlist() {
            const wishlist = JSON.parse(localStorage.getItem('wishlist') || '[]');
            const existingIndex = wishlist.findIndex(item => item.id === productData.id);
            const btn = document.getElementById('wishlistBtn');
            
            if (existingIndex >= 0) {
                wishlist.splice(existingIndex, 1);
                btn.innerHTML = '<i class="fas fa-heart"></i> Add to Wishlist';
                alert('Removed from wishlist');
            } else {
                wishlist.push({
                    id: productData.id,
                    name: productData.name,
                    price: productData.price,
                    available: productData.maxQty,
                    unit: productData.unit,
                    farmer: productData.farmer
                });
                btn.innerHTML = '<i class="fas fa-heart-broken"></i> Remove from Wishlist';
                alert('Added to wishlist!');
            }
            
            localStorage.setItem('wishlist', JSON.stringify(wishlist));
            updateWishlistBadge();
        }
        
        // Check if product is in wishlist on load
        document.addEventListener('DOMContentLoaded', function() {
            const wishlist = JSON.parse(localStorage.getItem('wishlist') || '[]');
            const isInWishlist = wishlist.some(item => item.id === productData.id);
            const btn = document.getElementById('wishlistBtn');
            
            if (isInWishlist) {
                btn.innerHTML = '<i class="fas fa-heart-broken"></i> Remove from Wishlist';
            }
        });
    </script>
</body>
</html>
