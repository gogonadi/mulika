<?php
session_start();
require_once '../../includes/config.php';
require_once '../../includes/auth.php';

// Ensure user is logged in and is a buyer
requireRole('Buyer');

// Get statistics
$stats_sql = "SELECT 
    (SELECT COUNT(*) FROM orders WHERE buyer_id = ?) as total_orders,
    (SELECT COUNT(*) FROM orders WHERE buyer_id = ? AND status = 'pending') as pending_orders,
    (SELECT COALESCE(SUM(total_price), 0) FROM orders WHERE buyer_id = ?) as total_spent";
$stats_stmt = mysqli_prepare($conn, $stats_sql);
mysqli_stmt_bind_param($stats_stmt, "iii", $_SESSION['user_id'], $_SESSION['user_id'], $_SESSION['user_id']);
mysqli_stmt_execute($stats_stmt);
$stats = mysqli_fetch_assoc(mysqli_stmt_get_result($stats_stmt));

// Get featured products
$featured_sql = "SELECT s.*, u.full_name as farmer_name 
                FROM stock s 
                JOIN users u ON s.farmer_id = u.id 
                WHERE s.quantity > 0 
                ORDER BY s.created_at DESC 
                LIMIT 8";
$featured_result = mysqli_query($conn, $featured_sql);

// Get products by category
$categories = [
    'Vegetables' => '🥬',
    'Fruits' => '🍎', 
    'Grains' => '🌾',
    'Dairy' => '🥛',
    'Meat' => '🥩',
    'Herbs' => '🌿'
];

$category_counts = [];
foreach ($categories as $category => $icon) {
    $count_sql = "SELECT COUNT(*) as count FROM stock WHERE quantity > 0 AND product_name LIKE ?";
    $count_stmt = mysqli_prepare($conn, $count_sql);
    $search_term = "%$category%";
    mysqli_stmt_bind_param($count_stmt, "s", $search_term);
    mysqli_stmt_execute($count_stmt);
    $count_result = mysqli_fetch_assoc(mysqli_stmt_get_result($count_stmt));
    $category_counts[$category] = $count_result['count'];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Mulika Market</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        :root {
            --primary-black: #000000;
            --dark-blue: #1a237e;
            --pure-white: #ffffff;
            --light-gray: #f8f9fa;
            --border-gray: #e9ecef;
            --text-gray: #6c757d;
            --shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            --shadow-lg: 0 10px 25px rgba(0, 0, 0, 0.15);
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            line-height: 1.6;
            color: var(--primary-black);
            background-color: var(--pure-white);
        }

        /* Header */
        .header {
            background: linear-gradient(135deg, var(--primary-black) 0%, var(--dark-blue) 100%);
            color: var(--pure-white);
            padding: 1rem 0;
            position: fixed;
            width: 100%;
            top: 0;
            z-index: 1000;
            box-shadow: var(--shadow-lg);
        }

        .header-container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 0 2rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .logo {
            font-size: 1.8rem;
            font-weight: 700;
            text-decoration: none;
            color: var(--pure-white);
        }

        .nav-menu {
            display: flex;
            list-style: none;
            gap: 2rem;
        }

        .nav-link {
            color: var(--pure-white);
            text-decoration: none;
            font-weight: 500;
            padding: 0.5rem 1rem;
            border-radius: 0.5rem;
            transition: all 0.3s ease;
        }

        .nav-link:hover, .nav-link.active {
            background-color: rgba(255, 255, 255, 0.1);
        }

        .header-actions {
            display: flex;
            align-items: center;
            gap: 1rem;
        }

        .icon-btn {
            position: relative;
            background: none;
            border: none;
            color: var(--pure-white);
            font-size: 1.2rem;
            cursor: pointer;
            padding: 0.5rem;
            border-radius: 0.5rem;
            transition: all 0.3s ease;
        }

        .icon-btn:hover {
            background-color: rgba(255, 255, 255, 0.1);
        }

        .badge {
            position: absolute;
            top: -5px;
            right: -5px;
            background-color: #dc3545;
            color: var(--pure-white);
            font-size: 0.7rem;
            padding: 0.2rem 0.4rem;
            border-radius: 50%;
            min-width: 18px;
            text-align: center;
        }

        .profile-dropdown {
            position: relative;
        }

        .profile-trigger {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            background: none;
            border: none;
            color: var(--pure-white);
            cursor: pointer;
            padding: 0.5rem;
            border-radius: 0.5rem;
            transition: all 0.3s ease;
        }

        .profile-trigger:hover {
            background-color: rgba(255, 255, 255, 0.1);
        }

        .profile-avatar {
            width: 35px;
            height: 35px;
            background-color: var(--pure-white);
            color: var(--primary-black);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 600;
        }

        /* Hero Section */
        .hero {
            background: linear-gradient(135deg, var(--primary-black) 0%, var(--dark-blue) 100%);
            color: var(--pure-white);
            padding: 8rem 0 4rem;
            text-align: center;
            position: relative;
            overflow: hidden;
        }

        .hero::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100"><defs><pattern id="grain" width="100" height="100" patternUnits="userSpaceOnUse"><circle cx="25" cy="25" r="2" fill="rgba(255,255,255,0.1)"/><circle cx="75" cy="75" r="1.5" fill="rgba(255,255,255,0.05)"/><circle cx="50" cy="10" r="1" fill="rgba(255,255,255,0.08)"/></pattern></defs><rect width="100" height="100" fill="url(%23grain)"/></svg>');
            opacity: 0.3;
        }

        .hero-container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 0 2rem;
            position: relative;
            z-index: 1;
        }

        .hero h1 {
            font-size: 3.5rem;
            font-weight: 700;
            margin-bottom: 1rem;
            line-height: 1.2;
        }

        .hero p {
            font-size: 1.3rem;
            margin-bottom: 2rem;
            opacity: 0.9;
            max-width: 600px;
            margin-left: auto;
            margin-right: auto;
        }

        .hero-buttons {
            display: flex;
            gap: 1rem;
            justify-content: center;
            flex-wrap: wrap;
        }

        .btn {
            padding: 1rem 2rem;
            border: none;
            border-radius: 0.5rem;
            font-weight: 600;
            font-size: 1rem;
            cursor: pointer;
            transition: all 0.3s ease;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
        }

        .btn-primary {
            background-color: var(--pure-white);
            color: var(--primary-black);
        }

        .btn-primary:hover {
            background-color: var(--light-gray);
            transform: translateY(-2px);
        }

        .btn-outline {
            background-color: transparent;
            color: var(--pure-white);
            border: 2px solid var(--pure-white);
        }

        .btn-outline:hover {
            background-color: var(--pure-white);
            color: var(--primary-black);
        }

        /* Statistics Section */
        .stats-section {
            padding: 4rem 0;
            background-color: var(--light-gray);
        }

        .container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 0 2rem;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 2rem;
        }

        .stat-card {
            background: var(--pure-white);
            padding: 2rem;
            border-radius: 1rem;
            box-shadow: var(--shadow);
            text-align: center;
            transition: all 0.3s ease;
        }

        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: var(--shadow-lg);
        }

        .stat-icon {
            width: 4rem;
            height: 4rem;
            background: linear-gradient(135deg, var(--primary-black) 0%, var(--dark-blue) 100%);
            color: var(--pure-white);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            margin: 0 auto 1rem;
        }

        .stat-number {
            font-size: 2.5rem;
            font-weight: 700;
            color: var(--primary-black);
            margin-bottom: 0.5rem;
        }

        .stat-label {
            color: var(--text-gray);
            font-weight: 500;
        }

        /* Categories Section */
        .categories-section {
            padding: 4rem 0;
            background-color: var(--pure-white);
        }

        .section-header {
            text-align: center;
            margin-bottom: 3rem;
        }

        .section-title {
            font-size: 2.5rem;
            font-weight: 700;
            color: var(--primary-black);
            margin-bottom: 1rem;
        }

        .section-subtitle {
            font-size: 1.1rem;
            color: var(--text-gray);
            max-width: 600px;
            margin: 0 auto;
        }

        .categories-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1.5rem;
        }

        .category-card {
            background: var(--pure-white);
            border: 2px solid var(--border-gray);
            padding: 2rem 1rem;
            border-radius: 1rem;
            text-align: center;
            transition: all 0.3s ease;
            cursor: pointer;
        }

        .category-card:hover {
            border-color: var(--dark-blue);
            transform: translateY(-5px);
            box-shadow: var(--shadow-lg);
        }

        .category-icon {
            font-size: 3rem;
            margin-bottom: 1rem;
        }

        .category-name {
            font-size: 1.2rem;
            font-weight: 600;
            color: var(--primary-black);
            margin-bottom: 0.5rem;
        }

        .category-count {
            color: var(--text-gray);
            font-size: 0.9rem;
        }

        /* Featured Products Section */
        .products-section {
            padding: 4rem 0;
            background-color: var(--light-gray);
        }

        .products-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
            gap: 2rem;
        }

        .product-card {
            background: var(--pure-white);
            border-radius: 1rem;
            overflow: hidden;
            box-shadow: var(--shadow);
            transition: all 0.3s ease;
            position: relative;
        }

        .product-card:hover {
            transform: translateY(-5px);
            box-shadow: var(--shadow-lg);
        }

        .product-image {
            height: 200px;
            background: linear-gradient(135deg, var(--light-gray) 0%, var(--border-gray) 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 4rem;
            position: relative;
        }

        .product-badge {
            position: absolute;
            top: 1rem;
            left: 1rem;
            background: linear-gradient(135deg, var(--primary-black) 0%, var(--dark-blue) 100%);
            color: var(--pure-white);
            padding: 0.3rem 0.8rem;
            border-radius: 2rem;
            font-size: 0.8rem;
            font-weight: 600;
        }

        .product-actions {
            position: absolute;
            top: 1rem;
            right: 1rem;
            display: flex;
            flex-direction: column;
            gap: 0.5rem;
            opacity: 0;
            transform: translateX(10px);
            transition: all 0.3s ease;
        }

        .product-card:hover .product-actions {
            opacity: 1;
            transform: translateX(0);
        }

        .action-btn {
            width: 40px;
            height: 40px;
            background: var(--pure-white);
            border: none;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            box-shadow: var(--shadow);
            transition: all 0.3s ease;
        }

        .action-btn:hover {
            background: var(--primary-black);
            color: var(--pure-white);
        }

        .product-info {
            padding: 1.5rem;
        }

        .product-name {
            font-size: 1.2rem;
            font-weight: 600;
            color: var(--primary-black);
            margin-bottom: 0.5rem;
        }

        .product-farmer {
            color: var(--text-gray);
            font-size: 0.9rem;
            margin-bottom: 1rem;
        }

        .product-price {
            font-size: 1.4rem;
            font-weight: 700;
            color: var(--dark-blue);
            margin-bottom: 1rem;
        }

        .product-price-unit {
            font-size: 0.9rem;
            font-weight: 400;
            color: var(--text-gray);
        }

        .product-footer {
            display: flex;
            gap: 0.5rem;
        }

        .btn-small {
            flex: 1;
            padding: 0.7rem 1rem;
            font-size: 0.9rem;
        }

        /* Why Choose Section */
        .why-choose-section {
            padding: 4rem 0;
            background: linear-gradient(135deg, var(--primary-black) 0%, var(--dark-blue) 100%);
            color: var(--pure-white);
        }

        .features-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 2rem;
        }

        .feature-card {
            text-align: center;
            padding: 2rem;
        }

        .feature-icon {
            width: 4rem;
            height: 4rem;
            background: rgba(255, 255, 255, 0.1);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.8rem;
            margin: 0 auto 1.5rem;
        }

        .feature-title {
            font-size: 1.3rem;
            font-weight: 600;
            margin-bottom: 1rem;
        }

        .feature-description {
            opacity: 0.9;
            line-height: 1.6;
        }

        /* Gallery Section */
        .gallery-section {
            padding: 4rem 0;
            background-color: var(--pure-white);
        }

        .gallery-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 1rem;
        }

        .gallery-item {
            height: 250px;
            background: linear-gradient(135deg, var(--light-gray) 0%, var(--border-gray) 100%);
            border-radius: 1rem;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 3rem;
            transition: all 0.3s ease;
            cursor: pointer;
        }

        .gallery-item:hover {
            transform: scale(1.05);
            box-shadow: var(--shadow-lg);
        }

        /* Footer */
        .footer {
            background: linear-gradient(135deg, var(--primary-black) 0%, var(--dark-blue) 100%);
            color: var(--pure-white);
            padding: 3rem 0 1rem;
        }

        .footer-content {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 2rem;
            margin-bottom: 2rem;
        }

        .footer-section h3 {
            font-size: 1.2rem;
            font-weight: 600;
            margin-bottom: 1rem;
        }

        .footer-section ul {
            list-style: none;
        }

        .footer-section ul li {
            margin-bottom: 0.5rem;
        }

        .footer-section ul li a {
            color: rgba(255, 255, 255, 0.8);
            text-decoration: none;
            transition: color 0.3s ease;
        }

        .footer-section ul li a:hover {
            color: var(--pure-white);
        }

        .footer-bottom {
            border-top: 1px solid rgba(255, 255, 255, 0.1);
            padding-top: 1rem;
            text-align: center;
            color: rgba(255, 255, 255, 0.8);
        }

        /* Cart Modal */
        .cart-modal {
            display: none;
            position: fixed;
            top: 80px;
            right: 2rem;
            width: 400px;
            background: var(--pure-white);
            border-radius: 1rem;
            box-shadow: var(--shadow-lg);
            z-index: 1000;
        }

        .cart-modal.show {
            display: block;
        }

        .cart-modal-header {
            padding: 1rem;
            border-bottom: 1px solid var(--border-gray);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .cart-close {
            background: none;
            border: none;
            font-size: 1.5rem;
            cursor: pointer;
        }

        .cart-items {
            max-height: 400px;
            overflow-y: auto;
            padding: 1rem;
        }

        .cart-summary {
            padding: 1rem;
            border-top: 1px solid var(--border-gray);
            background: var(--light-gray);
        }

        /* Responsive Design */
        @media (max-width: 768px) {
            .nav-menu {
                display: none;
            }

            .hero h1 {
                font-size: 2.5rem;
            }

            .hero p {
                font-size: 1.1rem;
            }

            .hero-buttons {
                flex-direction: column;
                align-items: center;
            }

            .section-title {
                font-size: 2rem;
            }

            .cart-modal {
                width: calc(100% - 2rem);
                right: 1rem;
            }
        }

        /* Animations */
        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .animate-fade-in {
            animation: fadeInUp 0.6s ease forwards;
        }
    </style>
</head>
<body>
    <!-- Header -->
    <header class="header">
        <div class="header-container">
            <a href="dashboard.php" class="logo">Mulika Market</a>
            
            <nav>
                <ul class="nav-menu">
                    <li><a href="dashboard.php" class="nav-link active">Home</a></li>
                    <li><a href="products.php" class="nav-link">Products</a></li>
                    <li><a href="orders.php" class="nav-link">Orders</a></li>
                    <li><a href="wishlist.php" class="nav-link">Wishlist</a></li>
                </ul>
            </nav>

            <div class="header-actions">
                <button class="icon-btn" onclick="window.location.href='wishlist.php'">
                    <i class="fas fa-heart"></i>
                    <span class="badge" id="wishlistBadge">0</span>
                </button>
                
                <button class="icon-btn" id="cartBtn">
                    <i class="fas fa-shopping-cart"></i>
                    <span class="badge" id="cartBadge">0</span>
                </button>

                <div class="profile-dropdown">
                    <button class="profile-trigger">
                        <div class="profile-avatar"><?php echo substr($_SESSION['full_name'], 0, 1); ?></div>
                        <span><?php echo htmlspecialchars($_SESSION['full_name']); ?></span>
                        <i class="fas fa-chevron-down"></i>
                    </button>
                </div>
            </div>
        </div>
    </header>

    <!-- Cart Modal -->
    <div class="cart-modal" id="cartModal">
        <div class="cart-modal-header">
            <h3>Shopping Cart</h3>
            <button class="cart-close">&times;</button>
        </div>
        <div class="cart-items" id="cartItems">
            <p style="text-align: center; color: var(--text-gray); padding: 2rem;">Your cart is empty</p>
        </div>
        <div class="cart-summary">
            <div style="font-weight: 600; margin-bottom: 1rem;">
                Total: RWF <span id="cartTotal">0</span>
            </div>
            <button class="btn btn-primary" style="width: 100%;">Proceed to Checkout</button>
        </div>
    </div>

    <!-- Hero Section -->
    <section class="hero">
        <div class="hero-container">
            <h1>Fresh from Farm to Your Table</h1>
            <p>Discover the finest quality agricultural products directly from local farmers. Fresh, organic, and delivered with care.</p>
            <div class="hero-buttons">
                <a href="products.php" class="btn btn-primary">
                    <i class="fas fa-shopping-bag"></i>
                    Shop Now
                </a>
                <a href="#categories" class="btn btn-outline">
                    <i class="fas fa-leaf"></i>
                    Browse Categories
                </a>
            </div>
        </div>
    </section>

    <!-- Statistics Section -->
    <section class="stats-section">
        <div class="container">
            <div class="stats-grid">
                <div class="stat-card animate-fade-in">
                    <div class="stat-icon">
                        <i class="fas fa-shopping-bag"></i>
                    </div>
                    <div class="stat-number"><?php echo $stats['total_orders']; ?></div>
                    <div class="stat-label">Total Orders</div>
                </div>
                
                <div class="stat-card animate-fade-in">
                    <div class="stat-icon">
                        <i class="fas fa-clock"></i>
                    </div>
                    <div class="stat-number"><?php echo $stats['pending_orders']; ?></div>
                    <div class="stat-label">Pending Orders</div>
                </div>
                
                <div class="stat-card animate-fade-in">
                    <div class="stat-icon">
                        <i class="fas fa-wallet"></i>
                    </div>
                    <div class="stat-number">RWF <?php echo number_format($stats['total_spent']); ?></div>
                    <div class="stat-label">Total Spent</div>
                </div>
                
                <div class="stat-card animate-fade-in">
                    <div class="stat-icon">
                        <i class="fas fa-users"></i>
                    </div>
                    <div class="stat-number">50+</div>
                    <div class="stat-label">Local Farmers</div>
                </div>
            </div>
        </div>
    </section>

    <!-- Categories Section -->
    <section class="categories-section" id="categories">
        <div class="container">
            <div class="section-header">
                <h2 class="section-title">Shop by Category</h2>
                <p class="section-subtitle">Explore our wide range of fresh agricultural products organized by category</p>
            </div>
            
            <div class="categories-grid">
                <?php foreach ($categories as $category => $icon): ?>
                <div class="category-card animate-fade-in" onclick="window.location.href='products.php?category=<?php echo urlencode($category); ?>'">
                    <div class="category-icon"><?php echo $icon; ?></div>
                    <div class="category-name"><?php echo $category; ?></div>
                    <div class="category-count"><?php echo $category_counts[$category]; ?> products</div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- Featured Products Section -->
    <section class="products-section">
        <div class="container">
            <div class="section-header">
                <h2 class="section-title">Featured Products</h2>
                <p class="section-subtitle">Handpicked fresh products from our trusted farmers</p>
            </div>
            
            <div class="products-grid">
                <?php while ($product = mysqli_fetch_assoc($featured_result)): ?>
                <div class="product-card animate-fade-in">
                    <div class="product-image">
                        🌾
                        <span class="product-badge">Fresh</span>
                        <div class="product-actions">
                            <button class="action-btn" onclick="toggleWishlist(<?php echo $product['id']; ?>)">
                                <i class="fas fa-heart"></i>
                            </button>
                            <button class="action-btn" onclick="window.location.href='view.php?id=<?php echo $product['id']; ?>'">
                                <i class="fas fa-eye"></i>
                            </button>
                        </div>
                    </div>
                    <div class="product-info">
                        <h3 class="product-name"><?php echo htmlspecialchars($product['product_name']); ?></h3>
                        <p class="product-farmer">By <?php echo htmlspecialchars($product['farmer_name']); ?></p>
                        <div class="product-price">
                            RWF <?php echo number_format($product['price_per_unit']); ?>
                            <span class="product-price-unit">per <?php echo htmlspecialchars($product['unit']); ?></span>
                        </div>
                        <div class="product-footer">
                            <button class="btn btn-primary btn-small" onclick="addToCart(<?php echo $product['id']; ?>, '<?php echo addslashes($product['product_name']); ?>', <?php echo $product['price_per_unit']; ?>, <?php echo $product['quantity']; ?>, '<?php echo addslashes($product['unit']); ?>')">
                                <i class="fas fa-cart-plus"></i>
                                Add to Cart
                            </button>
                        </div>
                    </div>
                </div>
                <?php endwhile; ?>
            </div>
        </div>
    </section>

    <!-- Why Choose Section -->
    <section class="why-choose-section">
        <div class="container">
            <div class="section-header">
                <h2 class="section-title">Why Choose Mulika Market?</h2>
                <p class="section-subtitle">We connect you directly with local farmers for the freshest produce</p>
            </div>
            
            <div class="features-grid">
                <div class="feature-card animate-fade-in">
                    <div class="feature-icon">
                        <i class="fas fa-leaf"></i>
                    </div>
                    <h3 class="feature-title">100% Fresh & Organic</h3>
                    <p class="feature-description">All our products are sourced directly from local farmers, ensuring maximum freshness and quality.</p>
                </div>
                
                <div class="feature-card animate-fade-in">
                    <div class="feature-icon">
                        <i class="fas fa-truck"></i>
                    </div>
                    <h3 class="feature-title">Fast Delivery</h3>
                    <p class="feature-description">Quick and reliable delivery service to get fresh products to your doorstep in no time.</p>
                </div>
                
                <div class="feature-card animate-fade-in">
                    <div class="feature-icon">
                        <i class="fas fa-handshake"></i>
                    </div>
                    <h3 class="feature-title">Support Local Farmers</h3>
                    <p class="feature-description">By shopping with us, you directly support local farmers and contribute to the community.</p>
                </div>
                
                <div class="feature-card animate-fade-in">
                    <div class="feature-icon">
                        <i class="fas fa-shield-alt"></i>
                    </div>
                    <h3 class="feature-title">Quality Guaranteed</h3>
                    <p class="feature-description">We guarantee the quality of all our products with a satisfaction guarantee policy.</p>
                </div>
            </div>
        </div>
    </section>

    <!-- Gallery Section -->
    <section class="gallery-section">
        <div class="container">
            <div class="section-header">
                <h2 class="section-title">Our Fresh Produce Gallery</h2>
                <p class="section-subtitle">A glimpse of the quality products available at Mulika Market</p>
            </div>
            
            <div class="gallery-grid">
                <div class="gallery-item animate-fade-in">🍅</div>
                <div class="gallery-item animate-fade-in">🥕</div>
                <div class="gallery-item animate-fade-in">🥬</div>
                <div class="gallery-item animate-fade-in">🌽</div>
                <div class="gallery-item animate-fade-in">🍎</div>
                <div class="gallery-item animate-fade-in">🥔</div>
                <div class="gallery-item animate-fade-in">🥒</div>
                <div class="gallery-item animate-fade-in">🍊</div>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer class="footer">
        <div class="container">
            <div class="footer-content">
                <div class="footer-section">
                    <h3>Mulika Market</h3>
                    <p>Connecting farmers with consumers for fresh, quality agricultural products.</p>
                </div>
                
                <div class="footer-section">
                    <h3>Quick Links</h3>
                    <ul>
                        <li><a href="dashboard.php">Home</a></li>
                        <li><a href="products.php">Products</a></li>
                        <li><a href="orders.php">My Orders</a></li>
                        <li><a href="wishlist.php">Wishlist</a></li>
                    </ul>
                </div>
                
                <div class="footer-section">
                    <h3>Categories</h3>
                    <ul>
                        <li><a href="products.php?category=Vegetables">Vegetables</a></li>
                        <li><a href="products.php?category=Fruits">Fruits</a></li>
                        <li><a href="products.php?category=Grains">Grains</a></li>
                        <li><a href="products.php?category=Dairy">Dairy</a></li>
                    </ul>
                </div>
                
                <div class="footer-section">
                    <h3>Contact Info</h3>
                    <ul>
                        <li><i class="fas fa-phone"></i> +250 123 456 789</li>
                        <li><i class="fas fa-envelope"></i> info@mulikamarket.com</li>
                        <li><i class="fas fa-map-marker-alt"></i> Kigali, Rwanda</li>
                    </ul>
                </div>
            </div>
            
            <div class="footer-bottom">
                <p>&copy; 2024 Mulika Market. All rights reserved.</p>
            </div>
        </div>
    </footer>

    <script>
        // Cart functionality
        let cart = JSON.parse(localStorage.getItem('cart') || '[]');
        let wishlist = JSON.parse(localStorage.getItem('wishlist') || '[]');

        function updateBadges() {
            document.getElementById('cartBadge').textContent = cart.reduce((sum, item) => sum + item.quantity, 0);
            document.getElementById('wishlistBadge').textContent = wishlist.length;
        }

        function addToCart(id, name, price, maxQty, unit) {
            const existingIndex = cart.findIndex(item => item.id === id);
            
            if (existingIndex >= 0) {
                if (cart[existingIndex].quantity < maxQty) {
                    cart[existingIndex].quantity += 1;
                } else {
                    alert('Maximum available quantity already in cart');
                    return;
                }
            } else {
                cart.push({
                    id: id,
                    name: name,
                    price: price,
                    quantity: 1,
                    maxQty: maxQty,
                    unit: unit
                });
            }
            
            localStorage.setItem('cart', JSON.stringify(cart));
            updateBadges();
            updateCartDisplay();
            
            // Visual feedback
            event.target.innerHTML = '<i class="fas fa-check"></i> Added!';
            event.target.style.backgroundColor = '#28a745';
            setTimeout(() => {
                event.target.innerHTML = '<i class="fas fa-cart-plus"></i> Add to Cart';
                event.target.style.backgroundColor = '';
            }, 1500);
        }

        function toggleWishlist(id) {
            // This would need product data - simplified for demo
            const existingIndex = wishlist.findIndex(item => item.id === id);
            
            if (existingIndex >= 0) {
                wishlist.splice(existingIndex, 1);
            } else {
                wishlist.push({ id: id });
            }
            
            localStorage.setItem('wishlist', JSON.stringify(wishlist));
            updateBadges();
        }

        function updateCartDisplay() {
            const cartItems = document.getElementById('cartItems');
            const cartTotal = document.getElementById('cartTotal');
            
            if (cart.length === 0) {
                cartItems.innerHTML = '<p style="text-align: center; color: var(--text-gray); padding: 2rem;">Your cart is empty</p>';
                cartTotal.textContent = '0';
                return;
            }
            
            let total = 0;
            let html = '';
            
            cart.forEach((item, index) => {
                const itemTotal = item.quantity * item.price;
                total += itemTotal;
                
                html += `
                    <div style="display: flex; justify-content: space-between; align-items: center; padding: 0.5rem 0; border-bottom: 1px solid var(--border-gray);">
                        <div>
                            <div style="font-weight: 600;">${item.name}</div>
                            <div style="color: var(--text-gray); font-size: 0.9rem;">${item.quantity} x RWF ${item.price.toLocaleString()}</div>
                        </div>
                        <div style="font-weight: 600;">RWF ${itemTotal.toLocaleString()}</div>
                    </div>
                `;
            });
            
            cartItems.innerHTML = html;
            cartTotal.textContent = total.toLocaleString();
        }

        // Cart modal toggle
        document.getElementById('cartBtn').addEventListener('click', function(e) {
            e.stopPropagation();
            document.getElementById('cartModal').classList.toggle('show');
            updateCartDisplay();
        });

        document.querySelector('.cart-close').addEventListener('click', function() {
            document.getElementById('cartModal').classList.remove('show');
        });

        // Close cart when clicking outside
        document.addEventListener('click', function(e) {
            const cartModal = document.getElementById('cartModal');
            const cartBtn = document.getElementById('cartBtn');
            if (!cartModal.contains(e.target) && !cartBtn.contains(e.target)) {
                cartModal.classList.remove('show');
            }
        });

        // Initialize badges
        updateBadges();

        // Smooth scrolling for anchor links
        document.querySelectorAll('a[href^="#"]').forEach(anchor => {
            anchor.addEventListener('click', function (e) {
                e.preventDefault();
                document.querySelector(this.getAttribute('href')).scrollIntoView({
                    behavior: 'smooth'
                });
            });
        });

        // Animation on scroll
        const observerOptions = {
            threshold: 0.1,
            rootMargin: '0px 0px -50px 0px'
        };

        const observer = new IntersectionObserver(function(entries) {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    entry.target.classList.add('animate-fade-in');
                }
            });
        }, observerOptions);

        document.querySelectorAll('.stat-card, .category-card, .product-card, .feature-card, .gallery-item').forEach(el => {
            observer.observe(el);
        });
    </script>
</body>
</html>