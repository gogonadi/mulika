<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
?>
<!-- Header -->
<header class="header">
    <a href="dashboard.php" class="header-brand">Mulika Market</a>
    
    <nav class="header-nav">
        <a href="dashboard.php" class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'dashboard.php' ? 'active' : ''; ?>">
            <i class="fas fa-home"></i>
            Home
        </a>
        <a href="about.php" class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'about.php' ? 'active' : ''; ?>">
            <i class="fas fa-info-circle"></i>
            About
        </a>
        <a href="contact.php" class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'contact.php' ? 'active' : ''; ?>">
            <i class="fas fa-envelope"></i>
            Contact
        </a>
        <a href="products.php" class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'products.php' ? 'active' : ''; ?>">
            <i class="fas fa-store"></i>
            Products
        </a>
    </nav>

    <div class="header-actions">
        <button class="icon-btn wishlist-btn" onclick="window.location.href='wishlist.php'" title="Wishlist">
            <i class="fas fa-heart"></i>
            <span class="icon-badge wishlist-count">0</span>
        </button>
        
        <button class="icon-btn cart-btn" id="cartBtn" title="Cart">
            <i class="fas fa-shopping-cart"></i>
            <span class="icon-badge cart-badge">0</span>
        </button>

        <div class="profile-dropdown">
            <button class="profile-trigger">
                <div class="profile-avatar">
                    <?php echo substr($_SESSION['full_name'], 0, 1); ?>
                </div>
            </button>
            <div class="profile-menu">
                <a href="profile.php" class="profile-menu-item">
                    <i class="fas fa-user"></i>
                    Profile
                </a>
                <a href="orders.php" class="profile-menu-item">
                    <i class="fas fa-shopping-bag"></i>
                    My Orders
                </a>
                <a href="wishlist.php" class="profile-menu-item">
                    <i class="fas fa-heart"></i>
                    Wishlist
                </a>
                <a href="../logout.php" class="profile-menu-item">
                    <i class="fas fa-sign-out-alt"></i>
                    Logout
                </a>
            </div>
        </div>
    </div>
</header>

<!-- Cart Modal -->
<div class="cart-modal" id="cartModal">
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

<script>
// Cart functionality
document.addEventListener('DOMContentLoaded', function() {
    // Load cart count from localStorage
    updateCartBadge();
    
    // Cart modal toggle
    const cartBtn = document.getElementById('cartBtn');
    const cartModal = document.getElementById('cartModal');
    const cartClose = document.querySelector('.cart-close');
    
    if (cartBtn) {
        cartBtn.addEventListener('click', function(e) {
            e.stopPropagation();
            cartModal.classList.toggle('show');
            loadCartItems();
        });
    }
    
    if (cartClose) {
        cartClose.addEventListener('click', function() {
            cartModal.classList.remove('show');
        });
    }
    
    // Close cart when clicking outside
    document.addEventListener('click', function(e) {
        if (!cartModal.contains(e.target) && !cartBtn.contains(e.target)) {
            cartModal.classList.remove('show');
        }
    });
    
    // Profile dropdown toggle
    const profileTrigger = document.querySelector('.profile-trigger');
    const profileMenu = document.querySelector('.profile-menu');
    
    if (profileTrigger) {
        profileTrigger.addEventListener('click', function(e) {
            e.stopPropagation();
            profileMenu.classList.toggle('show');
        });
    }
    
    // Close profile dropdown when clicking outside
    document.addEventListener('click', function(e) {
        if (!profileTrigger.contains(e.target)) {
            profileMenu.classList.remove('show');
        }
    });
    
    // Update wishlist count
    updateWishlistBadge();
});

function updateCartBadge() {
    const cart = JSON.parse(localStorage.getItem('cart') || '[]');
    const totalItems = cart.reduce((sum, item) => sum + item.quantity, 0);
    const badge = document.querySelector('.cart-badge');
    if (badge) {
        badge.textContent = totalItems;
    }
}

function updateWishlistBadge() {
    const wishlist = JSON.parse(localStorage.getItem('wishlist') || '[]');
    const badge = document.querySelector('.wishlist-count');
    if (badge) {
        badge.textContent = wishlist.length;
    }
}

function loadCartItems() {
    const cart = JSON.parse(localStorage.getItem('cart') || '[]');
    const cartItemsContainer = document.querySelector('.cart-items');
    const cartTotal = document.getElementById('cartTotal');
    
    if (cart.length === 0) {
        cartItemsContainer.innerHTML = '<div class="empty-cart"><p>Your cart is empty</p></div>';
        cartTotal.textContent = '0';
        return;
    }
    
    let total = 0;
    let html = '';
    
    cart.forEach((item, index) => {
        const itemTotal = item.quantity * item.price;
        total += itemTotal;
        
        html += `
            <div class="cart-item">
                <div class="cart-item-details">
                    <h4>${item.name}</h4>
                    <div class="cart-item-quantity">
                        <button class="qty-btn" onclick="updateCartQuantity(${index}, -1)">-</button>
                        <input type="number" value="${item.quantity}" min="1" max="${item.maxQty}" 
                               onchange="updateCartQuantity(${index}, this.value - ${item.quantity})" 
                               class="qty-input">
                        <button class="qty-btn" onclick="updateCartQuantity(${index}, 1)">+</button>
                    </div>
                    <p>${item.quantity} x RWF ${numberFormat(item.price)}</p>
                </div>
                <div class="cart-item-actions">
                    <div class="cart-item-total">RWF ${numberFormat(itemTotal)}</div>
                    <button class="remove-btn" onclick="removeFromCart(${index})" title="Remove">
                        <i class="fas fa-trash"></i>
                    </button>
                </div>
            </div>
        `;
    });
    
    cartItemsContainer.innerHTML = html;
    cartTotal.textContent = numberFormat(total);
}

function updateCartQuantity(index, change) {
    const cart = JSON.parse(localStorage.getItem('cart') || '[]');
    if (cart[index]) {
        const newQty = cart[index].quantity + change;
        if (newQty > 0 && newQty <= cart[index].maxQty) {
            cart[index].quantity = newQty;
            localStorage.setItem('cart', JSON.stringify(cart));
            loadCartItems();
            updateCartBadge();
        }
    }
}

function removeFromCart(index) {
    const cart = JSON.parse(localStorage.getItem('cart') || '[]');
    cart.splice(index, 1);
    localStorage.setItem('cart', JSON.stringify(cart));
    loadCartItems();
    updateCartBadge();
}

function numberFormat(number) {
    return number.toString().replace(/\B(?=(\d{3})+(?!\d))/g, ",");
}
</script>
