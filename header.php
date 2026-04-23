<?php
require_once 'db.php';

// Get cart count using PDO
$cart_count = 0;
if (isset($_SESSION['user_id'])) {
    $stmt = $pdo->prepare("SELECT SUM(quantity) FROM cart WHERE user_id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $row = $stmt->fetch(PDO::FETCH_NUM);
    $cart_count = $row[0] ? $row[0] : 0;
}

// Get Search query if exists
$search_query = isset($_GET['search']) ? xss_clean($_GET['search']) : '';
?>
<!DOCTYPE html>
<html lang="en" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= isset($page_title) ? xss_clean($page_title) . ' - Fortress' : 'Fortress | Defend Your Style' ?></title>
    
    <!-- Tailwind CSS -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        primary: '#EAB308', // yellow-500
                        secondary: '#1F2937', // gray-800
                        surface: '#111827', // gray-900
                    },
                    fontFamily: {
                        sans: ['Outfit', 'sans-serif'],
                    },
                }
            }
        }
    </script>

    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    
    <!-- Icons -->
    <script src="https://unpkg.com/lucide@latest"></script>
    
    <style>
        body {
            font-family: 'Outfit', sans-serif;
            background-color: #030712;
            color: #f3f4f6;
        }
        .glass {
            background: rgba(17, 24, 39, 0.7);
            backdrop-filter: blur(12px);
            -webkit-backdrop-filter: blur(12px);
            border-bottom: 1px solid rgba(255, 255, 255, 0.05);
        }
        .nav-link {
            position: relative;
            transition: color 0.3s ease;
        }
        .nav-link::after {
            content: '';
            position: absolute;
            width: 0;
            height: 2px;
            bottom: -4px;
            left: 0;
            background-color: #EAB308;
            transition: width 0.3s ease;
        }
        .nav-link:hover::after {
            width: 100%;
        }
    </style>
</head>
<body class="min-h-screen">

<?php if (isset($db_connected) && !$db_connected): ?>
<div class="bg-red-500/10 border-b border-red-500/20 py-2 px-4 text-center">
    <div class="flex items-center justify-center gap-2 text-red-400 text-sm">
        <i data-lucide="database" class="w-4 h-4"></i>
        <span>Database connection failed! Currently showing demo data.</span>
    </div>
</div>
<?php endif; ?>

<header class="glass sticky top-0 z-50">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex justify-between items-center h-20">
            <!-- Logo -->
            <a href="index.php" class="flex items-center gap-2 text-2xl font-bold tracking-tighter text-white hover:text-primary transition-colors">
                <i data-lucide="shield-check" class="text-primary w-8 h-8"></i>
                FORTRESS
            </a>

            <!-- Desktop Nav -->
            <nav class="hidden md:flex items-center gap-8">
                <a href="index.php" class="nav-link text-sm font-medium text-gray-300 hover:text-white">Home</a>
                <a href="shop.php" class="nav-link text-sm font-medium text-gray-300 hover:text-white">Shop</a>
                <a href="categories.php" class="nav-link text-sm font-medium text-gray-300 hover:text-white">Categories</a>
                <a href="contact.php" class="nav-link text-sm font-medium text-gray-300 hover:text-white">Contact</a>
            </nav>

            <!-- Actions -->
            <div class="flex items-center gap-4">
                <form action="shop.php" method="GET" class="hidden lg:flex items-center bg-white/5 border border-white/10 rounded-full px-4 py-1.5 focus-within:border-primary/50 transition-all">
                    <i data-lucide="search" class="w-4 h-4 text-gray-500 mr-2"></i>
                    <input type="text" name="search" placeholder="Search products..." value="<?= $search_query ?>" 
                           class="bg-transparent border-none outline-none text-sm text-white w-40 focus:w-60 transition-all placeholder:text-gray-600">
                </form>
                
                <!-- Account -->
                <div class="relative group">
                    <button class="flex items-center gap-2 p-2 rounded-full hover:bg-white/5 transition-colors">
                        <?php if(isset($_SESSION['user_id'])): ?>
                            <?php if(!empty($_SESSION['profile_pic'])): ?>
                                <img src="<?= xss_clean($_SESSION['profile_pic']) ?>" alt="Profile" class="w-8 h-8 rounded-full border border-primary/50 object-cover">
                            <?php else: ?>
                                <div class="w-8 h-8 rounded-full bg-primary/20 text-primary flex items-center justify-center font-bold text-sm border border-primary/30">
                                    <?= strtoupper(substr($_SESSION['first_name'], 0, 1)) ?>
                                </div>
                            <?php endif; ?>
                        <?php else: ?>
                            <div class="w-8 h-8 rounded-full bg-white/5 text-gray-400 flex items-center justify-center border border-white/10">
                                <i data-lucide="user" class="w-5 h-5"></i>
                            </div>
                        <?php endif; ?>
                    </button>
                    
                    <!-- Dropdown -->
                    <div class="absolute right-0 top-full mt-2 w-56 glass border border-white/10 rounded-2xl py-2 opacity-0 invisible group-hover:opacity-100 group-hover:visible transition-all duration-300 transform origin-top-right group-hover:translate-y-0 translate-y-2 shadow-2xl">
                        <?php if(isset($_SESSION['user_id'])): ?>
                            <div class="px-4 py-2 border-b border-white/5 mb-2">
                                <p class="text-xs text-gray-500">Logged in as</p>
                                <p class="text-sm font-semibold text-white truncate"><?= xss_clean($_SESSION['first_name']) ?> <?= xss_clean($_SESSION['last_name']) ?></p>
                            </div>
                            <a href="profile.php" class="flex items-center gap-3 px-4 py-2 text-sm text-gray-300 hover:bg-primary/10 hover:text-primary transition-colors">
                                <i data-lucide="user" class="w-4 h-4"></i> Profile
                            </a>
                            <a href="cart.php" class="flex items-center gap-3 px-4 py-2 text-sm text-gray-300 hover:bg-primary/10 hover:text-primary transition-colors">
                                <i data-lucide="shopping-bag" class="w-4 h-4"></i> My Cart
                            </a>
                            <?php if($_SESSION['role'] === 'admin'): ?>
                                <a href="admin.php" class="flex items-center gap-3 px-4 py-2 text-sm text-gray-300 hover:bg-primary/10 hover:text-primary transition-colors">
                                    <i data-lucide="layout-dashboard" class="w-4 h-4 text-primary"></i> Admin Panel
                                </a>
                            <?php endif; ?>
                            <div class="border-t border-white/5 mt-2 pt-2">
                                <a href="logout.php" class="flex items-center gap-3 px-4 py-2 text-sm text-red-400 hover:bg-red-500/10 transition-colors">
                                    <i data-lucide="log-out" class="w-4 h-4"></i> Logout
                                </a>
                            </div>
                        <?php else: ?>
                            <a href="login.php" class="flex items-center gap-3 px-4 py-2 text-sm text-gray-300 hover:bg-primary/10 hover:text-primary transition-colors">
                                <i data-lucide="log-in" class="w-4 h-4"></i> Login
                            </a>
                            <a href="register.php" class="flex items-center gap-3 px-4 py-2 text-sm text-gray-300 hover:bg-primary/10 hover:text-primary transition-colors">
                                <i data-lucide="user-plus" class="w-4 h-4"></i> Create Account
                            </a>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Cart -->
                <a href="cart.php" class="relative p-2 rounded-full hover:bg-white/5 transition-colors text-gray-300 hover:text-primary">
                    <i data-lucide="shopping-cart" class="w-6 h-6"></i>
                    <span id="cart-count" class="absolute top-0 right-0 bg-primary text-secondary text-[10px] font-bold w-5 h-5 flex items-center justify-center rounded-full border-2 border-surface <?= $cart_count > 0 ? '' : 'hidden' ?>">
                        <?= $cart_count ?>
                    </span>
                </a>
                
                <!-- Mobile Menu Button -->
                <button class="md:hidden p-2 text-gray-400 hover:text-white">
                    <i data-lucide="menu" class="w-6 h-6"></i>
                </button>
            </div>
        </div>
    </div>
</header>
