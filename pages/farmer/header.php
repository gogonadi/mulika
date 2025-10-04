<?php
if (!isset($page_title)) {
    $page_title = 'Dashboard';
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Farmer <?php echo $page_title; ?> - Mulika</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="../../assets/style.css">
    <style>
        :root {
            --sidebar-width: 250px;
            --primary-color: #00008B; /* Dark Blue */
            --dark-color: #000000; /* Black */
            --light-color: #ffffff; /* White */
        }

        body {
            margin: 0;
            padding: 0;
            font-family: Arial, sans-serif;
            background-color: #f4f4f4;
        }

        .layout-container {
            display: flex;
            min-height: 100vh;
        }

        /* Sidebar Styles */
        .sidebar {
            width: var(--sidebar-width);
            background: linear-gradient(to bottom, var(--dark-color), var(--primary-color));
            color: var(--light-color);
            position: fixed;
            height: 100vh;
            left: 0;
            top: 0;
            overflow-y: auto;
            transition: all 0.3s ease;
            z-index: 1000;
        }

        .sidebar-header {
            padding: 20px;
            text-align: center;
            background: var(--dark-color);
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
        }

        .farmer-info {
            padding: 20px;
            text-align: center;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
        }

        .farmer-name {
            font-size: 1.2em;
            margin-bottom: 5px;
        }

        .farmer-role {
            font-size: 0.9em;
            opacity: 0.8;
        }

        .sidebar-menu {
            padding: 20px 0;
        }

        .menu-item {
            padding: 12px 20px;
            display: flex;
            align-items: center;
            color: var(--light-color);
            text-decoration: none;
            transition: all 0.3s ease;
            border-left: 4px solid transparent;
        }

        .menu-item:hover, .menu-item.active {
            background: rgba(255, 255, 255, 0.1);
            border-left-color: var(--light-color);
        }

        .menu-icon {
            margin-right: 10px;
            width: 20px;
            text-align: center;
        }

        /* Main Content Styles */
        .main-content {
            flex: 1;
            margin-left: var(--sidebar-width);
            padding: 20px;
            background: var(--light-color);
            min-height: 100vh;
        }

        .top-bar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
            background: var(--light-color);
            padding: 15px 20px;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
        }

        .page-title {
            font-size: 1.5em;
            color: var(--dark-color);
            margin: 0;
        }

        .logout-btn {
            background: var(--primary-color);
            color: var(--light-color);
            padding: 8px 16px;
            border-radius: 4px;
            text-decoration: none;
            transition: background 0.3s ease;
        }

        .logout-btn:hover {
            background: var(--dark-color);
        }

        /* Mobile Responsive */
        @media (max-width: 768px) {
            .sidebar {
                transform: translateX(-100%);
            }

            .sidebar.active {
                transform: translateX(0);
            }

            .main-content {
                margin-left: 0;
            }

            .menu-toggle {
                display: block;
                position: fixed;
                top: 20px;
                left: 20px;
                z-index: 1001;
                background: var(--primary-color);
                color: var(--light-color);
                padding: 10px;
                border-radius: 4px;
                cursor: pointer;
            }
        }
    </style>
</head>
<body>
    <div class="layout-container">
        <!-- Mobile Menu Toggle -->
        <div class="menu-toggle" onclick="toggleSidebar()">☰</div>

        <!-- Sidebar -->
        <div class="sidebar" id="sidebar">
            <div class="sidebar-header">
                <h2>MULIKA</h2>
            </div>
            
            <div class="farmer-info">
                <div class="farmer-name"><?php echo htmlspecialchars($_SESSION['full_name']); ?></div>
                <div class="farmer-role">Farmer</div>
            </div>
            
            <nav class="sidebar-menu">
                <a href="dashboard.php" class="menu-item <?php echo $page_title == 'Dashboard' ? 'active' : ''; ?>">
                    <span class="menu-icon">📊</span>
                    Dashboard
                </a>
                <a href="stock.php" class="menu-item <?php echo $page_title == 'Stock Management' ? 'active' : ''; ?>">
                    <span class="menu-icon">📦</span>
                    Stock Management
                </a>
                <a href="sales.php" class="menu-item <?php echo $page_title == 'Sales History' ? 'active' : ''; ?>">
                    <span class="menu-icon">💰</span>
                    Sales History
                </a>
                <a href="profile.php" class="menu-item <?php echo $page_title == 'Profile' ? 'active' : ''; ?>">
                    <span class="menu-icon">👤</span>
                    Profile
                </a>
            </nav>
        </div>

        <!-- Main Content -->
        <div class="main-content">
            <div class="top-bar">
                <h1 class="page-title"><?php echo $page_title; ?></h1>
                <div class="profile-dropdown">
                    <div class="profile-trigger">
                        <img src="../../assets/images/profile-placeholder.png" alt="Profile" class="profile-image">
                        <span class="profile-name"><?php echo htmlspecialchars($_SESSION['full_name']); ?></span>
                        <span class="dropdown-arrow">▼</span>
                    </div>
                    <div class="dropdown-menu">
                        <a href="profile.php" class="dropdown-item">
                            <span class="item-icon">👤</span> Profile
                        </a>
                        <div class="dropdown-divider"></div>
                        <a href="../logout.php" class="dropdown-item">
                            <span class="item-icon">🚪</span> Logout
                        </a>
                    </div>
                </div>
            </div>

            <style>
                .profile-dropdown {
                    position: relative;
                    display: inline-block;
                }

                .profile-trigger {
                    display: flex;
                    align-items: center;
                    cursor: pointer;
                    padding: 8px 16px;
                    background: var(--primary-color);
                    color: var(--light-color);
                    border-radius: 4px;
                }

                .profile-image {
                    width: 32px;
                    height: 32px;
                    border-radius: 50%;
                    margin-right: 10px;
                }

                .profile-name {
                    margin-right: 8px;
                }

                .dropdown-arrow {
                    font-size: 0.8em;
                    transition: transform 0.3s ease;
                }

                .profile-dropdown:hover .dropdown-arrow {
                    transform: rotate(180deg);
                }

                .dropdown-menu {
                    position: absolute;
                    top: 100%;
                    right: 0;
                    background: white;
                    border-radius: 4px;
                    box-shadow: 0 2px 10px rgba(0,0,0,0.1);
                    min-width: 200px;
                    display: none;
                    z-index: 1000;
                }

                .profile-dropdown:hover .dropdown-menu {
                    display: block;
                }

                .dropdown-item {
                    display: flex;
                    align-items: center;
                    padding: 12px 16px;
                    color: var(--dark-color);
                    text-decoration: none;
                    transition: background 0.3s ease;
                }

                .dropdown-item:hover {
                    background: rgba(0,0,0,0.05);
                }

                .item-icon {
                    margin-right: 10px;
                }

                .dropdown-divider {
                    height: 1px;
                    background: rgba(0,0,0,0.1);
                    margin: 4px 0;
                }
            </style>
            
            <!-- Content from individual pages will go here -->
            <div class="content">
