<?php
require_once 'db.php';
require_once 'functions.php';
require_admin(); // Security check (Admin only)

$error = '';
$success = '';
$csrf_token = generate_csrf_token();

// Handle All Admin Actions (POST)
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    if (!isset($_POST['csrf_token']) || !verify_csrf_token($_POST['csrf_token'])) {
        $error = "Security validation failed.";
    } else {
        $action = $_POST['action'] ?? '';

        // PRODUCT ACTIONS
        if ($action === 'add' || $action === 'edit') {
            $name = trim($_POST['name']);
            $category_id = (int)$_POST['category_id'];
            $price = (float)$_POST['price'];
            $stock = (int)$_POST['stock'];
            $description = trim($_POST['description']);
            $image_url = trim($_POST['image_url']);

            if ($action === 'add') {
                $stmt = $pdo->prepare("INSERT INTO products (name, category_id, price, stock_quantity, description, image_url) VALUES (?, ?, ?, ?, ?, ?)");
                if ($stmt->execute([$name, $category_id, $price, $stock, $description, $image_url])) {
                    $new_id = $pdo->lastInsertId();
                    
                    for($i=1; $i<=3; $i++) {
                        $extra = trim($_POST['additional_image_'.$i] ?? '');
                        if(!empty($extra)) {
                            $stmt_extra = $pdo->prepare("INSERT INTO product_images (product_id, image_url) VALUES (?, ?)");
                            $stmt_extra->execute([$new_id, $extra]);
                        }
                    }
                    
                    $success = "Product added successfully.";
                }
            } else {
                $id = (int)$_POST['id'];
                $stmt = $pdo->prepare("UPDATE products SET name = ?, category_id = ?, price = ?, stock_quantity = ?, description = ?, image_url = ? WHERE id = ?");
                if ($stmt->execute([$name, $category_id, $price, $stock, $description, $image_url, $id])) {
                    $stmt_del = $pdo->prepare("DELETE FROM product_images WHERE product_id = ?");
                    $stmt_del->execute([$id]);

                    for($i=1; $i<=3; $i++) {
                        $extra = trim($_POST['additional_image_'.$i] ?? '');
                        if(!empty($extra)) {
                            $stmt_extra = $pdo->prepare("INSERT INTO product_images (product_id, image_url) VALUES (?, ?)");
                            $stmt_extra->execute([$id, $extra]);
                        }
                    }
                    $success = "Product updated successfully.";
                }
            }
        } elseif ($action === 'delete') {
            $id = (int)$_POST['id'];
            $stmt = $pdo->prepare("DELETE FROM products WHERE id = ?");
            if ($stmt->execute([$id])) {
                $success = "Product removed successfully.";
            }
        } 
        
        // ORDER ACTIONS
        elseif ($action === 'update_order_status') {
            $order_id = (int)$_POST['order_id'];
            $status = $_POST['status'];
            $stmt = $pdo->prepare("UPDATE orders SET status = ? WHERE id = ?");
            if ($stmt->execute([$status, $order_id])) {
                $success = "Order #$order_id status updated to $status.";
            }
        } 
elseif ($action === 'verify_payment') {
            $order_id = (int)$_POST['order_id'];
            $txn_id = trim($_POST['transaction_id']);
            $stmt = $pdo->prepare("UPDATE orders SET payment_status = 'paid', transaction_id = ? WHERE id = ?");
            if ($stmt->execute([$txn_id, $order_id])) {
                $success = "Payment Verified for Order #$order_id. Transaction secured.";
            }
        }
    }
}

// Fetch Comprehensive Admin Data
try {
    // 1. Correct Stats
    $stats = [
        'users' => $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn(),
        'products' => $pdo->query("SELECT COUNT(*) FROM products")->fetchColumn(),
        'orders' => $pdo->query("SELECT COUNT(*) FROM orders")->fetchColumn(),
        'revenue' => $pdo->query("SELECT SUM(total_price) FROM orders WHERE status = 'delivered'")->fetchColumn() ?: 0,
    ];

    // 2. Fetch Products
    $stmt = $pdo->query("SELECT p.*, c.name as category_name FROM products p JOIN categories c ON p.category_id = c.id ORDER BY p.id DESC");
    $products = $stmt->fetchAll();
    
    // Stitch in existing additional images so JS can easily parse it
    foreach($products as &$p) {
        $stmt_img = $pdo->prepare("SELECT image_url FROM product_images WHERE product_id = ?");
        $stmt_img->execute([$p['id']]);
        $p['extra_images'] = $stmt_img->fetchAll(PDO::FETCH_COLUMN);
    }
    unset($p); // Break the reference to avoid last item overwrite bug in layout loop

    // 3. Fetch Orders (JOIN with Users)
    $stmt = $pdo->query("
        SELECT o.*, u.first_name, u.last_name, u.email 
        FROM orders o 
        JOIN users u ON o.user_id = u.id 
        ORDER BY o.created_at DESC
    ");
    $orders = $stmt->fetchAll();

    // 4. Fetch Users
    $stmt = $pdo->query("SELECT id, first_name, last_name, email, role, created_at FROM users ORDER BY created_at DESC");
    $users_list = $stmt->fetchAll();

    // 5. Fetch Categories for forms
    $categories = $pdo->query("SELECT * FROM categories")->fetchAll();
    
} catch (PDOException $e) {
    $error = "Dashboard report failed: " . $e->getMessage();
}

$page_title = "Admin Dashboard";
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $page_title ?> - Fortress</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: { primary: '#EAB308', secondary: '#030712', surface: '#1F2937' },
                    fontFamily: { sans: ['Outfit', 'sans-serif'] },
                }
            }
        }
    </script>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <script src="https://unpkg.com/lucide@latest"></script>
    <style>
        body { background-color: #030712; color: #f3f4f6; overflow-x: hidden; }
        .glass { background: rgba(31, 41, 55, 0.4); backdrop-filter: blur(20px); border: 1px solid rgba(255, 255, 255, 0.05); }
        .tab-content { display: none; }
        .tab-content.active { display: block; }
    </style>
</head>
<body class="flex min-h-screen">

    <!-- Sidebar -->
    <aside class="w-72 bg-surface/30 border-r border-white/5 flex flex-col p-8 fixed h-full z-50 backdrop-blur-xl">
        <a href="index.php" class="flex items-center gap-4 text-2xl font-black text-white mb-12 uppercase tracking-tighter italic">
            <div class="p-2 bg-primary rounded-xl shadow-lg shadow-primary/20">
                <i data-lucide="shield-check" class="text-secondary w-6 h-6"></i>
            </div>
            Admin Panel
        </a>

        <nav class="space-y-2 flex-grow">
            <button onclick="switchTab('dashboard', this)" class="tab-btn w-full flex items-center gap-4 px-5 py-4 rounded-2xl bg-primary text-secondary font-black transition-all active-tab shadow-xl shadow-primary/10">
                <i data-lucide="layout-dashboard" class="w-5 h-5"></i> Dashboard
            </button>
            <button onclick="switchTab('products', this)" class="tab-btn w-full flex items-center gap-4 px-5 py-4 rounded-2xl text-gray-400 hover:bg-white/5 hover:text-primary transition-all font-bold">
                <i data-lucide="package" class="w-5 h-5"></i> Products
            </button>
            <button onclick="switchTab('orders', this)" class="tab-btn w-full flex items-center gap-4 px-5 py-4 rounded-2xl text-gray-400 hover:bg-white/5 hover:text-primary transition-all font-bold">
                <i data-lucide="shopping-bag" class="w-5 h-5"></i> Orders
            </button>
            <button onclick="switchTab('users', this)" class="tab-btn w-full flex items-center gap-4 px-5 py-4 rounded-2xl text-gray-400 hover:bg-white/5 hover:text-primary transition-all font-bold">
                <i data-lucide="users" class="w-5 h-5"></i> Users
            </button>
        </nav>

        <div class="mt-auto pt-8 border-t border-white/5">
            <a href="index.php" class="flex items-center gap-4 px-5 py-3 rounded-2xl text-gray-500 hover:text-white transition-all text-sm font-bold">
                <i data-lucide="external-link" class="w-4 h-4"></i> View Website
            </a>
            <a href="logout.php" class="flex items-center gap-4 px-5 py-3 rounded-2xl text-red-500/80 hover:bg-red-500/10 transition-all font-black uppercase text-xs tracking-widest mt-2">
                <i data-lucide="log-out" class="w-4 h-4"></i> Logout
            </a>
        </div>
    </aside>

    <!-- Main Content -->
    <main class="flex-1 ml-72 p-12">
        
        <!-- Tab: Dashboard -->
        <div id="dashboard-tab" class="tab-content active animate-fade-in">
            <header class="flex justify-between items-end mb-12">
                <div>
                    <h1 class="text-5xl font-black text-white tracking-tighter uppercase italic">Dashboard Overview</h1>
                    <p class="text-gray-500 mt-2 font-medium">System status for User <?= xss_clean($_SESSION['first_name']) ?>.</p>
                </div>
                <div class="flex gap-4">
                    <div class="bg-primary/10 border border-primary/20 px-6 py-3 rounded-2xl text-primary font-black uppercase tracking-widest text-xs flex items-center gap-3">
                        <span class="relative flex h-2 w-2">
                          <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-primary opacity-75"></span>
                          <span class="relative inline-flex rounded-full h-2 w-2 bg-primary"></span>
                        </span>
                        System Online
                    </div>
                </div>
            </header>

            <!-- Stats Grid -->
            <div class="grid grid-cols-1 md:grid-cols-4 gap-8 mb-12">
                <div class="glass p-8 rounded-[40px] flex items-center gap-6 group hover:border-primary/30 transition-all">
                    <div class="w-16 h-16 rounded-3xl bg-blue-500/10 flex items-center justify-center text-blue-400 group-hover:scale-110 transition-transform">
                        <i data-lucide="users" class="w-8 h-8"></i>
                    </div>
                    <div>
                        <p class="text-gray-600 text-[10px] font-black uppercase tracking-[0.2em]">Total Users</p>
                        <p class="text-3xl font-black text-white"><?= $stats['users'] ?></p>
                    </div>
                </div>
                <div class="glass p-8 rounded-[40px] flex items-center gap-6 group hover:border-primary/30 transition-all">
                    <div class="w-16 h-16 rounded-3xl bg-primary/10 flex items-center justify-center text-primary group-hover:scale-110 transition-transform">
                        <i data-lucide="package" class="w-8 h-8"></i>
                    </div>
                    <div>
                        <p class="text-gray-600 text-[10px] font-black uppercase tracking-[0.2em]">Products</p>
                        <p class="text-3xl font-black text-white"><?= $stats['products'] ?></p>
                    </div>
                </div>
                <div class="glass p-8 rounded-[40px] flex items-center gap-6 group hover:border-primary/30 transition-all">
                    <div class="w-16 h-16 rounded-3xl bg-green-500/10 flex items-center justify-center text-green-400 group-hover:scale-110 transition-transform">
                        <i data-lucide="target" class="w-8 h-8"></i>
                    </div>
                    <div>
                        <p class="text-gray-600 text-[10px] font-black uppercase tracking-[0.2em]">Orders</p>
                        <p class="text-3xl font-black text-white"><?= $stats['orders'] ?></p>
                    </div>
                </div>
                <div class="glass p-8 rounded-[40px] flex items-center gap-6 group hover:border-primary/30 transition-all">
                    <div class="w-16 h-16 rounded-3xl bg-primary flex items-center justify-center text-secondary group-hover:scale-110 transition-transform shadow-lg shadow-primary/20">
                        <i data-lucide="indian-rupee" class="w-8 h-8"></i>
                    </div>
                    <div>
                        <p class="text-gray-600 text-[10px] font-black uppercase tracking-[0.2em]">Total Revenue</p>
                        <p class="text-2xl font-black text-white"><?= format_price($stats['revenue']) ?></p>
                    </div>
                </div>
            </div>

            <!-- Dashboard Notifications -->
            <?php if($success): ?>
                <div class="glass border-green-500/20 text-green-400 p-6 rounded-[32px] mb-8 flex items-center gap-4 animate-bounce">
                    <i data-lucide="check-circle" class="w-6 h-6"></i> <span class="font-bold tracking-tight"><?= xss_clean($success) ?></span>
                </div>
            <?php endif; ?>
            <?php if($error): ?>
                <div class="glass border-red-500/20 text-red-400 p-6 rounded-[32px] mb-8 flex items-center gap-4">
                    <i data-lucide="alert-triangle" class="w-6 h-6"></i> <span class="font-bold tracking-tight"><?= xss_clean($error) ?></span>
                </div>
            <?php endif; ?>

            <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
                <div class="glass rounded-[40px] p-10">
                    <h3 class="text-xl font-bold text-white mb-8 border-b border-white/5 pb-4 italic">Recent Users</h3>
                    <div class="space-y-6">
                        <?php foreach(array_slice($users_list, 0, 5) as $u): ?>
                        <div class="flex items-center justify-between group">
                            <div class="flex items-center gap-4">
                                <div class="w-12 h-12 rounded-xl bg-white/5 flex items-center justify-center text-primary font-black">
                                    <?= strtoupper(substr($u['first_name'], 0, 1)) ?>
                                </div>
                                <div>
                                    <p class="text-sm font-bold text-white"><?= xss_clean($u['first_name'].' '.$u['last_name']) ?></p>
                                    <p class="text-[10px] text-gray-600 font-mono italic"><?= xss_clean($u['email']) ?></p>
                                </div>
                            </div>
                            <span class="text-[10px] font-black text-gray-700 uppercase"><?= date('M d', strtotime($u['created_at'])) ?></span>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <div class="glass rounded-[40px] p-10">
                    <h3 class="text-xl font-bold text-white mb-8 border-b border-white/5 pb-4 italic">Recent Orders</h3>
                    <div class="space-y-6">
                        <?php foreach(array_slice($orders, 0, 5) as $o): ?>
                        <div class="flex items-center justify-between">
                            <div class="flex items-center gap-4">
                                <div class="w-2 h-2 rounded-full animate-pulse <?= get_status_class($o['status']) ?>"></div>
                                <div>
                                    <p class="text-sm font-bold text-white">#FT-<?= $o['id'] ?></p>
                                    <p class="text-[10px] text-gray-600 font-mono italic"><?= xss_clean($o['first_name']) ?> — <?= format_price($o['total_price']) ?></p>
                                </div>
                            </div>
                            <button onclick="switchTab('orders')" class="text-[10px] font-black text-primary uppercase border-b border-primary/20 hover:border-primary transition-all">Inspect</button>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- Tab: Products -->
        <div id="products-tab" class="tab-content animate-fade-in">
             <header class="flex justify-between items-end mb-12">
                <div>
                    <h1 class="text-5xl font-black text-white tracking-tighter uppercase italic">Product Management</h1>
                    <p class="text-gray-500 mt-2 font-medium">Manage store products and inventory.</p>
                </div>
                <button onclick="toggleModal('productModal')" class="bg-primary text-secondary px-8 py-4 rounded-2xl font-black uppercase tracking-widest text-xs hover:bg-yellow-400 transition-all shadow-xl shadow-primary/20 flex gap-2">
                    <i data-lucide="plus" class="w-4 h-4"></i> Add Product
                </button>
            </header>

            <div class="glass rounded-[40px] overflow-hidden">
                <table class="w-full text-left">
                    <thead class="bg-white/[0.02] text-gray-500 text-[10px] font-black uppercase tracking-[0.2em] border-b border-white/5">
                        <tr>
                            <th class="px-10 py-6">ID</th>
                            <th class="px-10 py-6">Product Name</th>
                            <th class="px-10 py-6">Category</th>
                            <th class="px-10 py-6">Price</th>
                            <th class="px-10 py-6">Stock</th>
                            <th class="px-10 py-6 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-white/5">
                        <?php foreach($products as $p): ?>
                        <tr class="group hover:bg-white/[0.01] transition-all">
                            <td class="px-10 py-6 text-xs text-gray-600 font-mono">#<?= $p['id'] ?></td>
                            <td class="px-10 py-6">
                                <div class="flex items-center gap-4">
                                    <img src="<?= get_image_path($p['image_url']) ?>" class="w-14 h-14 rounded-2xl object-cover border border-white/10 group-hover:scale-110 transition-transform">
                                    <span class="font-bold text-white group-hover:text-primary transition-all italic tracking-tight"><?= xss_clean($p['name']) ?></span>
                                </div>
                            </td>
                            <td class="px-10 py-6"><span class="text-xs text-gray-500 bg-white/5 px-3 py-1 rounded-full font-bold"><?= xss_clean($p['category_name']) ?></span></td>
                            <td class="px-10 py-6 font-black text-white"><?= format_price($p['price']) ?></td>
                            <td class="px-10 py-6">
                                <div class="flex items-center gap-2">
                                    <div class="w-1.5 h-1.5 rounded-full <?= $p['stock_quantity'] > 0 ? 'bg-green-500' : 'bg-red-500 animate-pulse' ?>"></div>
                                    <span class="text-xs font-bold <?= $p['stock_quantity'] <= 5 ? 'text-yellow-500' : 'text-gray-400' ?> tracking-widest"><?= $p['stock_quantity'] ?> UNITS</span>
                                </div>
                            </td>
                            <td class="px-10 py-6 text-right space-x-2">
                                <button onclick='openEditModal(<?= json_encode($p) ?>)' class="p-2.5 rounded-xl text-gray-600 hover:text-primary hover:bg-primary/10 transition-all"><i data-lucide="edit-3" class="w-5 h-5"></i></button>
                                <form method="POST" action="" class="inline" onsubmit="return confirm('Are you sure you want to delete this product?')">
                                    <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?= $p['id'] ?>">
                                    <button class="p-2.5 rounded-xl text-gray-600 hover:text-red-500 hover:bg-red-500/10 transition-all"><i data-lucide="trash-2" class="w-5 h-5"></i></button>
                                </form>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Tab: Orders -->
        <div id="orders-tab" class="tab-content animate-fade-in">
             <header class="flex justify-between items-end mb-12">
                <div>
                    <h1 class="text-5xl font-black text-white tracking-tighter uppercase italic">Order Management</h1>
                    <p class="text-gray-500 mt-2 font-medium">Real-time tracking of customer orders and logistics.</p>
                </div>
            </header>

            <div class="glass rounded-[40px] overflow-hidden">
                <table class="w-full text-left">
                    <thead class="bg-white/[0.02] text-gray-500 text-[10px] font-black uppercase tracking-[0.2em] border-b border-white/5">
                        <tr>
                            <th class="px-10 py-6">ID</th>
                            <th class="px-10 py-6 text-left">Customer</th>
                            <th class="px-10 py-6">Valuation</th>
                            <th class="px-10 py-6">Status</th>
                            <th class="px-10 py-6">Payment</th>
                            <th class="px-10 py-6 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-white/5">
                        <?php foreach($orders as $o): ?>
                        <tr class="group hover:bg-white/[0.01] transition-all">
                            <td class="px-10 py-6 text-xs text-gray-600 font-mono">#FT-<?= $o['id'] ?></td>
                            <td class="px-10 py-6">
                                <div class="flex items-center gap-3">
                                    <div class="w-10 h-10 rounded-lg bg-surface flex items-center justify-center text-[10px] font-black text-primary border border-white/5">
                                        <?= strtoupper(substr($o['first_name'], 0, 1)) ?>
                                    </div>
                                    <div class="space-y-0.5">
                                        <p class="text-sm font-bold text-white tracking-tight"><?= xss_clean($o['first_name'].' '.$o['last_name']) ?></p>
                                        <p class="text-[10px] text-gray-600 italic font-mono"><?= xss_clean($o['email']) ?></p>
                                    </div>
                                </div>
                            </td>
                            <td class="px-10 py-6">
                                <p class="font-black text-primary"><?= format_price($o['total_price']) ?></p>
                                <p class="text-[9px] text-gray-500 mt-1 italic"><?= date('H:i | M d', strtotime($o['created_at'])) ?></p>
                            </td>
                            <td class="px-10 py-6">
                                <form method="POST" action="" class="flex items-center gap-2">
                                    <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">
                                    <input type="hidden" name="action" value="update_order_status">
                                    <input type="hidden" name="order_id" value="<?= $o['id'] ?>">
                                    <select name="status" onchange="this.form.submit()" class="bg-surface/50 border border-white/10 rounded-xl px-3 py-1.5 text-[10px] font-black uppercase tracking-widest outline-none focus:border-primary/50 text-white cursor-pointer <?= get_status_class($o['status']) ?>">
                                        <option value="pending" <?= $o['status'] === 'pending' ? 'selected' : '' ?>>Pending</option>
                                        <option value="approved" <?= $o['status'] === 'approved' ? 'selected' : '' ?>>Approved</option>
                                        <option value="shipped" <?= $o['status'] === 'shipped' ? 'selected' : '' ?>>Shipped</option>
                                        <option value="delivered" <?= $o['status'] === 'delivered' ? 'selected' : '' ?>>Delivered</option>
                                        <option value="cancelled" <?= $o['status'] === 'cancelled' ? 'selected' : '' ?>>Cancelled</option>
                                    </select>
                                </form>
                            </td>
                            <td class="px-10 py-6">
                                <div class="space-y-1">
                                    <p class="text-[10px] font-black text-white uppercase tracking-widest"><?= strtoupper($o['payment_method']) ?></p>
                                    <span class="text-[9px] px-2 py-0.5 rounded-full border border-white/5 <?= $o['payment_status'] === 'paid' ? 'text-green-400 bg-green-500/10' : 'text-gray-500' ?>">
                                        <?= strtoupper($o['payment_status']) ?>
                                    </span>
                                </div>
                            </td>
                            <td class="px-10 py-6 text-right">
                                <button onclick="viewOrderDetails(<?= $o['id'] ?>)" class="bg-white/5 hover:bg-white/10 p-2.5 rounded-xl text-gray-400 hover:text-white transition-all"><i data-lucide="eye" class="w-5 h-5"></i></button>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Tab: Users -->
        <div id="users-tab" class="tab-content animate-fade-in">
             <header class="flex justify-between items-end mb-12">
                <div>
                    <h1 class="text-5xl font-black text-white tracking-tighter uppercase italic">User Management</h1>
                    <p class="text-gray-500 mt-2 font-medium">Registered users within the system.</p>
                </div>
            </header>

            <div class="glass rounded-[40px] overflow-hidden">
                <table class="w-full text-left">
                    <thead class="bg-white/[0.02] text-gray-500 text-[10px] font-black uppercase tracking-[0.2em] border-b border-white/5">
                        <tr>
                            <th class="px-10 py-6">ID</th>
                            <th class="px-10 py-6">Full Name</th>
                            <th class="px-10 py-6">Email Address</th>
                            <th class="px-10 py-6">Access Role</th>
                            <th class="px-10 py-6">Join Date</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-white/5">
                        <?php foreach($users_list as $u): ?>
                        <tr class="group hover:bg-white/[0.01] transition-all">
                            <td class="px-10 py-6 text-xs text-gray-600 font-mono">#U-<?= $u['id'] ?></td>
                            <td class="px-10 py-6 font-bold text-white tracking-tight italic"><?= xss_clean($u['first_name'].' '.$u['last_name']) ?></td>
                            <td class="px-10 py-6 text-sm text-gray-400 font-medium"><?= xss_clean($u['email']) ?></td>
                            <td class="px-10 py-6">
                                <span class="text-[9px] font-black uppercase tracking-[0.2em] px-3 py-1 rounded-full <?= $u['role'] === 'admin' ? 'bg-primary text-secondary shadow-lg shadow-primary/20' : 'bg-white/5 text-gray-500' ?>">
                                    <?= $u['role'] ?>
                                </span>
                            </td>
                            <td class="px-10 py-6 text-xs text-gray-500 italic"><?= date('M d, Y', strtotime($u['created_at'])) ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

    </main>

    <!-- Modals (Inventory Add/Edit) -->
    <div id="productModal" class="fixed inset-0 bg-secondary/80 backdrop-blur-md z-[100] hidden items-center justify-center p-4">
        <div class="bg-surface border border-white/10 rounded-[40px] w-full max-w-2xl shadow-2xl relative overflow-hidden flex flex-col max-h-[90vh]">
             <div class="px-10 py-8 border-b border-white/5 flex justify-between items-center bg-white/[0.02] flex-shrink-0">
               <h3 id="modalTitle" class="text-2xl font-black text-white tracking-tighter uppercase italic">Product Details</h3>
               <button onclick="toggleModal('productModal')" class="p-2 text-gray-500 hover:text-white transition-colors"><i data-lucide="x" class="w-7 h-7"></i></button>
            </div>
            
            <form method="POST" action="" class="p-10 grid grid-cols-2 gap-8 overflow-y-auto custom-scrollbar">
                <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">
                <input type="hidden" name="action" id="modalAction" value="add">
                <input type="hidden" name="id" id="productId">

                <div class="col-span-2 space-y-2">
                    <label class="text-[10px] font-black text-gray-500 uppercase tracking-widest ml-4">Product Name</label>
                    <input type="text" name="name" id="pName" required class="w-full bg-white/5 border border-white/10 rounded-2xl py-4 px-6 text-white outline-none focus:border-primary/50 transition-all font-bold">
                </div>

                <div class="space-y-2">
                    <label class="text-[10px] font-black text-gray-500 uppercase tracking-widest ml-4">Category</label>
                    <select name="category_id" id="pCat" required class="w-full bg-white/5 border border-white/10 rounded-2xl py-4 px-6 text-white outline-none focus:border-primary/50 appearance-none font-bold">
                        <?php foreach($categories as $cat): ?>
                        <option value="<?= $cat['id'] ?>" class="bg-surface text-white"><?= xss_clean($cat['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="space-y-2">
                    <label class="text-[10px] font-black text-gray-500 uppercase tracking-widest ml-4">Product Price (₹)</label>
                    <input type="number" name="price" id="pPrice" step="0.01" required class="w-full bg-white/5 border border-white/10 rounded-2xl py-4 px-6 text-white outline-none focus:border-primary/50 font-bold">
                </div>

                <div class="space-y-2">
                    <label class="text-[10px] font-black text-gray-500 uppercase tracking-widest ml-4">Inventory Stock</label>
                    <input type="number" name="stock" id="pStock" required class="w-full bg-white/5 border border-white/10 rounded-2xl py-4 px-6 text-white outline-none focus:border-primary/50 font-bold">
                </div>

                <div class="space-y-2">
                    <label class="text-[10px] font-black text-gray-500 uppercase tracking-widest ml-4">Product Image (URL)</label>
                    <input type="text" name="image_url" id="pImg" required class="w-full bg-white/5 border border-white/10 rounded-2xl py-4 px-6 text-white outline-none focus:border-primary/50 font-bold">
                </div>

                <div class="space-y-2">
                    <label class="text-[10px] font-black text-gray-500 uppercase tracking-widest ml-4">Additional Image 1</label>
                    <input type="text" name="additional_image_1" id="pImgAdd1" class="w-full bg-white/5 border border-white/10 rounded-2xl py-4 px-6 text-white outline-none focus:border-primary/50 font-bold">
                </div>

                <div class="space-y-2">
                    <label class="text-[10px] font-black text-gray-500 uppercase tracking-widest ml-4">Additional Image 2</label>
                    <input type="text" name="additional_image_2" id="pImgAdd2" class="w-full bg-white/5 border border-white/10 rounded-2xl py-4 px-6 text-white outline-none focus:border-primary/50 font-bold">
                </div>

                <div class="space-y-2">
                    <label class="text-[10px] font-black text-gray-500 uppercase tracking-widest ml-4">Additional Image 3</label>
                    <input type="text" name="additional_image_3" id="pImgAdd3" class="w-full bg-white/5 border border-white/10 rounded-2xl py-4 px-6 text-white outline-none focus:border-primary/50 font-bold">
                </div>

                <div class="col-span-2 space-y-2">
                    <label class="text-[10px] font-black text-gray-500 uppercase tracking-widest ml-4">Product Description</label>
                    <textarea name="description" id="pDesc" rows="4" required class="w-full bg-white/5 border border-white/10 rounded-2xl py-4 px-6 text-white outline-none focus:border-primary/50 resize-none font-medium"></textarea>
                </div>

                <div class="col-span-2 pt-6">
                    <button type="submit" class="w-full bg-primary text-secondary py-5 rounded-[24px] font-black uppercase tracking-[0.2em] hover:bg-yellow-400 shadow-2xl shadow-primary/20 transition-all transform active:scale-95">Update Product</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Script for Tab Switching & Modals -->
    <script>
        lucide.createIcons();

        function switchTab(tabId, element = null) {
            // Hide all tab contents
            document.querySelectorAll('.tab-content').forEach(t => t.classList.remove('active'));
            // Show selected tab content
            document.getElementById(tabId + '-tab').classList.add('active');

            // Update sidebar button styles if element is passed
            if (element) {
                document.querySelectorAll('.tab-btn').forEach(b => {
                    b.classList.remove('bg-primary', 'text-secondary', 'shadow-xl', 'shadow-primary/10', 'font-black');
                    b.classList.add('text-gray-400', 'font-bold', 'hover:bg-white/5');
                });
                element.classList.add('bg-primary', 'text-secondary', 'shadow-xl', 'shadow-primary/10', 'font-black');
                element.classList.remove('text-gray-400', 'font-bold', 'hover:bg-white/5');
            }
        }

        function toggleModal(id) {
            const m = document.getElementById('productModal');
            if (m.classList.contains('hidden')) {
                if(document.getElementById('modalAction').value !== 'edit') {
                    document.getElementById('pImgAdd1').value = '';
                    document.getElementById('pImgAdd2').value = '';
                    document.getElementById('pImgAdd3').value = '';
                }
                m.classList.remove('hidden'); m.classList.add('flex');
            } else {
                m.classList.add('hidden'); m.classList.remove('flex');
                document.getElementById('modalAction').value = 'add'; // Reset to add mode on close
                document.getElementById('modalTitle').innerText = 'Product Details';
                document.getElementById('productId').value = '';
                document.getElementById('pName').value = '';
                document.getElementById('pPrice').value = '';
                document.getElementById('pStock').value = '';
                document.getElementById('pImg').value = '';
                document.getElementById('pDesc').value = '';
            }
        }

        function openEditModal(prod) {
            document.getElementById('modalTitle').innerText = 'Edit Product: #' + prod.id;
            document.getElementById('modalAction').value = 'edit';
            document.getElementById('productId').value = prod.id;
            document.getElementById('pName').value = prod.name;
            document.getElementById('pCat').value = prod.category_id;
            document.getElementById('pPrice').value = prod.price;
            document.getElementById('pStock').value = prod.stock_quantity;
            document.getElementById('pImg').value = prod.image_url;
            document.getElementById('pDesc').value = prod.description;
            
            document.getElementById('pImgAdd1').value = (prod.extra_images && prod.extra_images[0]) ? prod.extra_images[0] : '';
            document.getElementById('pImgAdd2').value = (prod.extra_images && prod.extra_images[1]) ? prod.extra_images[1] : '';
            document.getElementById('pImgAdd3').value = (prod.extra_images && prod.extra_images[2]) ? prod.extra_images[2] : '';
            
            toggleModal('productModal');
        }

        function viewOrderDetails(id) {
            alert("Viewing details for Order #FT-" + id + ". This would open a detailed modal with item sub-tables using AJAX in a production build.");
            // Implementation of Order Details modal would go here.
        }
    </script>
</body>
</html>
