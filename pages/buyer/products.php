<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once '../../includes/config.php';
require_once '../../includes/auth.php';

// Ensure user is logged in and is a buyer
requireRole('Buyer');

// Get all available products
$sql = "SELECT s.*, u.full_name as farmer_name 
        FROM stock s 
        JOIN users u ON s.farmer_id = u.id 
        WHERE s.quantity > 0 
        ORDER BY s.created_at DESC";
$result = mysqli_query($conn, $sql);

// Handle order placement
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['place_order'])) {
    $items = $_POST['items'];
    $total_price = 0;
    $valid_order = true;
    
    // Start transaction
    mysqli_begin_transaction($conn);
    
    try {
        // Create order
        $sql = "INSERT INTO orders (buyer_id, total_price) VALUES (?, 0)";
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, "i", $_SESSION['user_id']);
        mysqli_stmt_execute($stmt);
        $order_id = mysqli_insert_id($conn);
        
        // Process each ordered item
        foreach ($items as $stock_id => $quantity) {
            if ($quantity > 0) {
                // Get stock details and check availability
                $sql = "SELECT * FROM stock WHERE id = ? AND quantity >= ? FOR UPDATE";
                $stmt = mysqli_prepare($conn, $sql);
                mysqli_stmt_bind_param($stmt, "id", $stock_id, $quantity);
                mysqli_stmt_execute($stmt);
                $stock = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
                
                if (!$stock) {
                    throw new Exception("Insufficient stock for one or more items.");
                }
                
                // Calculate subtotal
                $subtotal = $quantity * $stock['price_per_unit'];
                $total_price += $subtotal;
                
                // Add order item
                $sql = "INSERT INTO order_items (order_id, stock_id, quantity, unit_price, subtotal) 
                        VALUES (?, ?, ?, ?, ?)";
                $stmt = mysqli_prepare($conn, $sql);
                mysqli_stmt_bind_param($stmt, "iiddd", $order_id, $stock_id, $quantity, 
                                     $stock['price_per_unit'], $subtotal);
                mysqli_stmt_execute($stmt);
                
                // Update stock quantity
                $sql = "UPDATE stock SET quantity = quantity - ? WHERE id = ?";
                $stmt = mysqli_prepare($conn, $sql);
                mysqli_stmt_bind_param($stmt, "di", $quantity, $stock_id);
                mysqli_stmt_execute($stmt);
            }
        }
        
        // Update order total
        $sql = "UPDATE orders SET total_price = ? WHERE id = ?";
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, "di", $total_price, $order_id);
        mysqli_stmt_execute($stmt);
        
        // Commit transaction
        mysqli_commit($conn);
        
        // Redirect to receipt
        header("Location: receipt.php?order_id=" . $order_id);
        exit;
        
    } catch (Exception $e) {
        mysqli_rollback($conn);
        $error = $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Products - Mulika</title>
    <link rel="stylesheet" href="../../assets/css/buyer.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
</head>
<body>
    <div class="layout-wrapper">
        <!-- Sidebar -->
        <aside class="sidebar">
            <div class="sidebar-header">
                <a href="dashboard.php" class="sidebar-brand">Mulika Market</a>
            </div>
            <ul class="sidebar-menu">
                <li class="menu-item">
                    <a href="dashboard.php" class="menu-link">
                        <i class="menu-icon fas fa-home"></i>
                        Dashboard
                    </a>
                </li>
                <li class="menu-item">
                    <a href="products.php" class="menu-link active">
                        <i class="menu-icon fas fa-store"></i>
                        Products
                    </a>
                </li>
                <li class="menu-item">
                    <a href="orders.php" class="menu-link">
                        <i class="menu-icon fas fa-shopping-bag"></i>
                        My Orders
                    </a>
                </li>
            </ul>
        </aside>

        <!-- Header -->
        <header class="header">
            <div class="header-left">
                <button class="menu-trigger">
                    <i class="fas fa-bars"></i>
                </button>
            </div>
            <div class="header-right">
                <button class="cart-btn" id="cartBtn">
                    <i class="fas fa-shopping-cart"></i>
                    <span class="cart-badge">0</span>
                </button>
                <div class="cart-modal">
                    <div class="cart-modal-header">
                        <h3 class="cart-modal-title">Shopping Cart</h3>
                        <button class="cart-close">&times;</button>
                    </div>
                    <div class="cart-items"></div>
                    <div class="cart-summary">
                        <div class="cart-total">Total: RWF <span id="cartTotal">0</span></div>
                        <button class="btn btn-primary" id="checkoutBtn">Proceed to Checkout</button>
                    </div>
                </div>
                <div class="profile-dropdown">
                    <div class="profile-trigger">
                        <div class="profile-avatar">
                            <?php echo substr($_SESSION['full_name'], 0, 1); ?>
                        </div>
                        <span><?php echo htmlspecialchars($_SESSION['full_name']); ?></span>
                        <i class="fas fa-chevron-down"></i>
                    </div>
                    <div class="profile-menu">
                        <a href="profile.php" class="profile-menu-item">
                            <i class="fas fa-user"></i>
                            Profile
                        </a>
                        <a href="../logout.php" class="profile-menu-item">
                            <i class="fas fa-sign-out-alt"></i>
                            Logout
                        </a>
                    </div>
                </div>
            </div>
        </header>

        <!-- Main Content -->
        <main class="main-content">
            <div class="search-filter">
                <input type="text" id="searchProducts" class="search-input" placeholder="Search products...">
                <select class="filter-select" id="sortProducts">
                    <option value="price_asc">Price: Low to High</option>
                    <option value="price_desc">Price: High to Low</option>
                    <option value="name_asc">Name: A to Z</option>
                    <option value="name_desc">Name: Z to A</option>
                </select>
                <select class="filter-select" id="filterUnit">
                    <option value="">All Units</option>
                    <option value="kg">Kilograms</option>
                    <option value="liters">Liters</option>
                    <option value="pieces">Pieces</option>
                </select>
            </div>

            <form method="post" id="orderForm">
                <div class="products-grid">
                    <?php while ($row = mysqli_fetch_assoc($result)): ?>
                    <div class="product-card animate-fade-in" 
                         data-id="<?php echo $row['id']; ?>"
                         data-name="<?php echo htmlspecialchars($row['product_name']); ?>"
                         data-price="<?php echo $row['price_per_unit']; ?>"
                         data-quantity="<?php echo $row['quantity']; ?>"
                         data-unit="<?php echo htmlspecialchars($row['unit']); ?>"
                         data-farmer="<?php echo htmlspecialchars($row['farmer_name']); ?>">
                        <div class="product-image">
                            🌾
                            <div class="product-quick-actions">
                                <button type="button" class="quick-action-btn wishlist-toggle" 
                                        onclick="toggleWishlist(this)" 
                                        title="Add to Wishlist">
                                    <i class="fas fa-heart"></i>
                                </button>
                                <button type="button" class="quick-action-btn" 
                                        onclick="window.location.href='view.php?id=<?php echo $row['id']; ?>'" 
                                        title="View Details">
                                    <i class="fas fa-eye"></i>
                                </button>
                            </div>
                        </div>
                        <div class="product-info">
                            <div class="product-name"><?php echo htmlspecialchars($row['product_name']); ?></div>
                            <div class="product-meta">
                                <span>By <?php echo htmlspecialchars($row['farmer_name']); ?></span>
                                <span><?php echo htmlspecialchars($row['quantity']); ?> <?php echo htmlspecialchars($row['unit']); ?> available</span>
                            </div>
                            <div class="product-price">
                                RWF <?php echo number_format($row['price_per_unit']); ?>
                                <span style="font-size: 0.875rem;">per <?php echo htmlspecialchars($row['unit']); ?></span>
                            </div>
                            <div class="product-actions">
                                <button type="button" class="add-to-cart-btn" onclick="addToCartFromProduct(this)">
                                    <i class="fas fa-cart-plus"></i>
                                    Add to Cart
                                </button>
                            </div>
                        </div>
                    </div>
                    <?php endwhile; ?>
                </div>
            </form>
        </main>
    </div>

    <script>
        $(document).ready(function() {
            // Toggle sidebar on mobile
            $('.menu-trigger').on('click', function() {
                $('.sidebar').toggleClass('show');
            });

            // Toggle profile dropdown
            $('.profile-trigger').on('click', function(e) {
                e.stopPropagation();
                $('.profile-menu').toggleClass('show');
            });

            // Close profile dropdown when clicking outside
            $(document).on('click', function() {
                $('.profile-menu').removeClass('show');
            });

            // Cart functionality
            function updateCart() {
                let itemCount = 0;
                let total = 0;
                let cartItems = [];

                $('.quantity-input').each(function() {
                    const quantity = parseInt($(this).val()) || 0;
                    if (quantity > 0) {
                        const price = parseFloat($(this).data('price'));
                        const productName = $(this).data('product');
                        itemCount += quantity;
                        total += quantity * price;
                        cartItems.push({
                            name: productName,
                            quantity: quantity,
                            price: price,
                            total: quantity * price
                        });
                    }
                });

                // Update badge with animation
                const $badge = $('.cart-badge');
                $badge.text(itemCount);
                $badge.addClass('update');
                setTimeout(() => $badge.removeClass('update'), 300);

                // Update cart items
                const $cartItems = $('.cart-items');
                $cartItems.empty();
                
                if (cartItems.length === 0) {
                    $cartItems.html('<div class="text-center p-4">Your cart is empty</div>');
                } else {
                    cartItems.forEach(item => {
                        $cartItems.append(`
                            <div class="cart-item">
                                <div class="cart-item-details">
                                    <h4>${item.name}</h4>
                                    <p>${item.quantity} x RWF ${numberFormat(item.price)}</p>
                                </div>
                                <div class="cart-item-total">
                                    RWF ${numberFormat(item.total)}
                                </div>
                            </div>
                        `);
                    });
                }

                // Update total
                $('#cartTotal').text(numberFormat(total));
            }

            function numberFormat(number) {
                return number.toString().replace(/\B(?=(\d{3})+(?!\d))/g, ",");
            }

            // Cart modal toggle
            $('#cartBtn').on('click', function() {
                $('.cart-modal').toggleClass('show');
            });

            $('.cart-close').on('click', function() {
                $('.cart-modal').removeClass('show');
            });

            // Close cart when clicking outside
            $(document).on('click', function(e) {
                if (!$(e.target).closest('.cart-modal').length && 
                    !$(e.target).closest('#cartBtn').length) {
                    $('.cart-modal').removeClass('show');
                }
            });

            // Update cart when quantity changes
            $('.quantity-input').on('input', function() {
                updateCart();
            });

            // Search functionality
            $('#searchProducts').on('input', function() {
                let search = $(this).val().toLowerCase();
                $('.product-card').each(function() {
                    let productName = $(this).find('.product-name').text().toLowerCase();
                    let farmerName = $(this).find('.product-meta span:first').text().toLowerCase();
                    let matches = productName.includes(search) || farmerName.includes(search);
                    $(this).toggle(matches);
                });
            });

            // Sorting functionality
            $('#sortProducts').on('change', function() {
                let sort = $(this).val();
                let products = $('.product-card').get();
                
                products.sort(function(a, b) {
                    let valueA, valueB;
                    
                    if (sort === 'price_asc' || sort === 'price_desc') {
                        valueA = parseFloat($(a).find('.product-price').text().replace('RWF ', '').replace(',', ''));
                        valueB = parseFloat($(b).find('.product-price').text().replace('RWF ', '').replace(',', ''));
                    } else {
                        valueA = $(a).find('.product-name').text();
                        valueB = $(b).find('.product-name').text();
                    }
                    
                    if (sort === 'price_desc' || sort === 'name_desc') {
                        return valueA > valueB ? -1 : 1;
                    }
                    return valueA < valueB ? -1 : 1;
                });
                
                $('.products-grid').html(products);
            });

            // Unit filter
            $('#filterUnit').on('change', function() {
                let unit = $(this).val();
                $('.product-card').each(function() {
                    if (unit === '') {
                        $(this).show();
                    } else {
                        let productUnit = $(this).find('.product-meta span:last').text().toLowerCase();
                        $(this).toggle(productUnit.includes(unit));
                    }
                });
            });
            
            // Check wishlist status on load
            checkWishlistStatus();
        });
        
        function addToCartFromProduct(button) {
            const card = $(button).closest('.product-card');
            const productData = {
                id: parseInt(card.data('id')),
                name: card.data('name'),
                price: parseFloat(card.data('price')),
                maxQty: parseInt(card.data('quantity')),
                unit: card.data('unit')
            };
            
            const cart = JSON.parse(localStorage.getItem('cart') || '[]');
            const existingIndex = cart.findIndex(item => item.id === productData.id);
            
            if (existingIndex >= 0) {
                if (cart[existingIndex].quantity < productData.maxQty) {
                    cart[existingIndex].quantity += 1;
                } else {
                    alert('Maximum available quantity already in cart');
                    return;
                }
            } else {
                cart.push({
                    id: productData.id,
                    name: productData.name,
                    price: productData.price,
                    quantity: 1,
                    maxQty: productData.maxQty,
                    unit: productData.unit
                });
            }
            
            localStorage.setItem('cart', JSON.stringify(cart));
            updateCartBadge();
            
            // Visual feedback
            $(button).html('<i class="fas fa-check"></i> Added!');
            setTimeout(() => {
                $(button).html('<i class="fas fa-cart-plus"></i> Add to Cart');
            }, 1500);
        }
        
        function toggleWishlist(button) {
            const card = $(button).closest('.product-card');
            const productData = {
                id: parseInt(card.data('id')),
                name: card.data('name'),
                price: parseFloat(card.data('price')),
                available: parseInt(card.data('quantity')),
                unit: card.data('unit'),
                farmer: card.data('farmer')
            };
            
            const wishlist = JSON.parse(localStorage.getItem('wishlist') || '[]');
            const existingIndex = wishlist.findIndex(item => item.id === productData.id);
            
            if (existingIndex >= 0) {
                wishlist.splice(existingIndex, 1);
                $(button).removeClass('active');
                $(button).find('i').removeClass('fas').addClass('far');
            } else {
                wishlist.push(productData);
                $(button).addClass('active');
                $(button).find('i').removeClass('far').addClass('fas');
            }
            
            localStorage.setItem('wishlist', JSON.stringify(wishlist));
            updateWishlistBadge();
        }
        
        function checkWishlistStatus() {
            const wishlist = JSON.parse(localStorage.getItem('wishlist') || '[]');
            $('.product-card').each(function() {
                const productId = parseInt($(this).data('id'));
                const isInWishlist = wishlist.some(item => item.id === productId);
                const wishlistBtn = $(this).find('.wishlist-toggle');
                
                if (isInWishlist) {
                    wishlistBtn.addClass('active');
                    wishlistBtn.find('i').removeClass('far').addClass('fas');
                }
            });
        }
        
        function numberFormat(number) {
            return number.toString().replace(/\B(?=(\d{3})+(?!\d))/g, ",");
        }
    </script>
</body>
</html>
