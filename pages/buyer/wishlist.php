<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once '../../includes/config.php';
require_once '../../includes/auth.php';

// Ensure user is logged in and is a buyer
requireRole('Buyer');
?>
<!DOCTYPE html>
<html>
<head>
    <title>My Wishlist - Mulika</title>
    <link rel="stylesheet" href="../../assets/css/buyer.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        body {
            padding-top: var(--header-height);
        }
        
        .wishlist-container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 2rem;
        }
        
        .wishlist-header {
            margin-bottom: 2rem;
        }
        
        .wishlist-header h1 {
            font-size: 2rem;
            font-weight: 600;
            margin-bottom: 0.5rem;
        }
        
        .wishlist-header p {
            color: var(--text-secondary);
        }
        
        .wishlist-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
            gap: 1.5rem;
        }
        
        .wishlist-item {
            background-color: var(--surface-color);
            border-radius: 0.5rem;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
            overflow: hidden;
            transition: transform 0.2s ease, box-shadow 0.2s ease;
        }
        
        .wishlist-item:hover {
            transform: translateY(-4px);
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        }
        
        .wishlist-item-image {
            height: 200px;
            background-color: var(--background-color);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 3rem;
            position: relative;
        }
        
        .wishlist-item-remove {
            position: absolute;
            top: 1rem;
            right: 1rem;
            width: 36px;
            height: 36px;
            border-radius: 50%;
            background-color: var(--surface-color);
            border: none;
            color: var(--danger-color);
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: all 0.2s ease;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
        }
        
        .wishlist-item-remove:hover {
            background-color: var(--danger-color);
            color: var(--surface-color);
            transform: scale(1.1);
        }
        
        .wishlist-item-info {
            padding: 1.25rem;
        }
        
        .wishlist-item-name {
            font-weight: 600;
            font-size: 1.125rem;
            margin-bottom: 0.5rem;
        }
        
        .wishlist-item-meta {
            font-size: 0.875rem;
            color: var(--text-secondary);
            margin-bottom: 0.75rem;
        }
        
        .wishlist-item-price {
            font-size: 1.25rem;
            font-weight: 700;
            color: var(--primary-color);
            margin-bottom: 1rem;
        }
        
        .wishlist-item-actions {
            display: flex;
            gap: 0.5rem;
        }
        
        .btn {
            padding: 0.625rem 1.25rem;
            border: none;
            border-radius: 0.375rem;
            font-weight: 500;
            cursor: pointer;
            transition: all 0.2s ease;
            flex: 1;
            text-align: center;
            text-decoration: none;
            display: inline-block;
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
            border: 1px solid var(--border-color);
        }
        
        .btn-secondary:hover {
            background-color: var(--border-color);
        }
        
        .empty-wishlist {
            text-align: center;
            padding: 4rem 2rem;
        }
        
        .empty-wishlist i {
            font-size: 4rem;
            color: var(--text-secondary);
            margin-bottom: 1rem;
        }
        
        .empty-wishlist h2 {
            font-size: 1.5rem;
            margin-bottom: 0.5rem;
        }
        
        .empty-wishlist p {
            color: var(--text-secondary);
            margin-bottom: 1.5rem;
        }
        
        .availability-badge {
            display: inline-block;
            padding: 0.25rem 0.75rem;
            border-radius: 9999px;
            font-size: 0.75rem;
            font-weight: 500;
            margin-bottom: 0.75rem;
        }
        
        .in-stock {
            background-color: var(--success-color);
            color: white;
        }
        
        .out-of-stock {
            background-color: var(--danger-color);
            color: white;
        }
    </style>
</head>
<body>
    <?php include 'header.php'; ?>
    
    <div class="wishlist-container">
        <div class="wishlist-header">
            <h1>My Wishlist</h1>
            <p>Save your favorite products for later</p>
        </div>
        
        <div id="wishlistContent">
            <div class="empty-wishlist">
                <i class="fas fa-heart"></i>
                <h2>Your wishlist is empty</h2>
                <p>Start adding products you love to your wishlist</p>
                <a href="products.php" class="btn btn-primary">Browse Products</a>
            </div>
        </div>
    </div>
    
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            loadWishlist();
        });
        
        function loadWishlist() {
            const wishlist = JSON.parse(localStorage.getItem('wishlist') || '[]');
            const container = document.getElementById('wishlistContent');
            
            if (wishlist.length === 0) {
                container.innerHTML = `
                    <div class="empty-wishlist">
                        <i class="fas fa-heart"></i>
                        <h2>Your wishlist is empty</h2>
                        <p>Start adding products you love to your wishlist</p>
                        <a href="products.php" class="btn btn-primary">Browse Products</a>
                    </div>
                `;
                return;
            }
            
            let html = '<div class="wishlist-grid">';
            
            wishlist.forEach((item, index) => {
                const availabilityClass = item.available > 0 ? 'in-stock' : 'out-of-stock';
                const availabilityText = item.available > 0 ? 'In Stock' : 'Out of Stock';
                
                html += `
                    <div class="wishlist-item">
                        <div class="wishlist-item-image">
                            🌾
                            <button class="wishlist-item-remove" onclick="removeFromWishlist(${index})" title="Remove from wishlist">
                                <i class="fas fa-times"></i>
                            </button>
                        </div>
                        <div class="wishlist-item-info">
                            <div class="wishlist-item-name">${item.name}</div>
                            <div class="availability-badge ${availabilityClass}">${availabilityText}</div>
                            <div class="wishlist-item-meta">
                                <div>By ${item.farmer}</div>
                                <div>${item.available} ${item.unit} available</div>
                            </div>
                            <div class="wishlist-item-price">
                                RWF ${numberFormat(item.price)}
                                <span style="font-size: 0.875rem;">per ${item.unit}</span>
                            </div>
                            <div class="wishlist-item-actions">
                                <button class="btn btn-primary" onclick="addToCartFromWishlist(${index})" ${item.available <= 0 ? 'disabled' : ''}>
                                    <i class="fas fa-cart-plus"></i> Add to Cart
                                </button>
                                <a href="view.php?id=${item.id}" class="btn btn-secondary">
                                    <i class="fas fa-eye"></i> View
                                </a>
                            </div>
                        </div>
                    </div>
                `;
            });
            
            html += '</div>';
            container.innerHTML = html;
        }
        
        function removeFromWishlist(index) {
            const wishlist = JSON.parse(localStorage.getItem('wishlist') || '[]');
            wishlist.splice(index, 1);
            localStorage.setItem('wishlist', JSON.stringify(wishlist));
            loadWishlist();
            updateWishlistBadge();
        }
        
        function addToCartFromWishlist(index) {
            const wishlist = JSON.parse(localStorage.getItem('wishlist') || '[]');
            const item = wishlist[index];
            
            if (item.available <= 0) {
                alert('This product is currently out of stock');
                return;
            }
            
            const cart = JSON.parse(localStorage.getItem('cart') || '[]');
            const existingIndex = cart.findIndex(cartItem => cartItem.id === item.id);
            
            if (existingIndex >= 0) {
                // Update quantity if already in cart
                if (cart[existingIndex].quantity < item.available) {
                    cart[existingIndex].quantity += 1;
                } else {
                    alert('Maximum available quantity already in cart');
                    return;
                }
            } else {
                // Add new item to cart
                cart.push({
                    id: item.id,
                    name: item.name,
                    price: item.price,
                    quantity: 1,
                    maxQty: item.available,
                    unit: item.unit
                });
            }
            
            localStorage.setItem('cart', JSON.stringify(cart));
            updateCartBadge();
            alert('Product added to cart!');
        }
        
        function numberFormat(number) {
            return number.toString().replace(/\B(?=(\d{3})+(?!\d))/g, ",");
        }
    </script>
</body>
</html>
