<?php
require_once 'db.php';

require_login(); // Security check

$user_id = $_SESSION['user_id'];
$csrf_token = generate_csrf_token();

// Handle Actions (Add, Remove, Clear, Update)
if (isset($_GET['action'])) {
    $action = $_GET['action'];
    $product_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
    
    try {
        if ($action === 'add' && $product_id > 0) {
            $add_qty = isset($_POST['quantity']) ? (int)$_POST['quantity'] : 1;
            if ($add_qty <= 0) $add_qty = 1;

            // Check if item already exists
            $stmt = $pdo->prepare("SELECT id, quantity FROM cart WHERE user_id = ? AND product_id = ?");
            $stmt->execute([$user_id, $product_id]);
            $item = $stmt->fetch();
            
            if ($item) {
                $stmt = $pdo->prepare("UPDATE cart SET quantity = quantity + ? WHERE id = ?");
                $stmt->execute([$add_qty, $item['id']]);
            } else {
                $stmt = $pdo->prepare("INSERT INTO cart (user_id, product_id, quantity) VALUES (?, ?, ?)");
                $stmt->execute([$user_id, $product_id, $add_qty]);
            }

            // Check if AJAX request
            if (isset($_POST['ajax']) || (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && $_SERVER['HTTP_X_REQUESTED_WITH'] === 'XMLHttpRequest')) {
                $stmt = $pdo->prepare("SELECT SUM(quantity) FROM cart WHERE user_id = ?");
                $stmt->execute([$user_id]);
                $new_count = $stmt->fetchColumn() ?: 0;
                
                header('Content-Type: application/json');
                echo json_encode([
                    'success' => true,
                    'message' => 'Product added to cart!',
                    'cart_count' => (int)$new_count
                ]);
                exit;
            }

            header("Location: cart.php");
            exit;
        }
        
        if ($action === 'remove' && $product_id > 0) {
            $stmt = $pdo->prepare("DELETE FROM cart WHERE user_id = ? AND product_id = ?");
            $stmt->execute([$user_id, $product_id]);
            header("Location: cart.php");
            exit;
        }

        if ($action === 'update' && $product_id > 0) {
            $qty = isset($_GET['qty']) ? (int)$_GET['qty'] : 1;
            if ($qty <= 0) {
                // Delete if qty is 0
                $stmt = $pdo->prepare("DELETE FROM cart WHERE user_id = ? AND product_id = ?");
                $stmt->execute([$user_id, $product_id]);
            } else {
                $stmt = $pdo->prepare("UPDATE cart SET quantity = ? WHERE user_id = ? AND product_id = ?");
                $stmt->execute([$qty, $user_id, $product_id]);
            }
            header("Location: cart.php");
            exit;
        }
        
        if ($action === 'clear') {
            $stmt = $pdo->prepare("DELETE FROM cart WHERE user_id = ?");
            $stmt->execute([$user_id]);
            header("Location: cart.php");
            exit;
        }
    } catch (PDOException $e) {
        // Log error
    }
}

// Fetch Cart Items
$cart_items = [];
$total_price = 0;
try {
    $stmt = $pdo->prepare("
        SELECT c.product_id, c.quantity, p.name, p.price, p.image_url, p.stock_quantity 
        FROM cart c 
        JOIN products p ON c.product_id = p.id 
        WHERE c.user_id = ?
    ");
    $stmt->execute([$user_id]);
    $items = $stmt->fetchAll();
    
    foreach ($items as $item) {
        $item['subtotal'] = $item['price'] * $item['quantity'];
        $total_price += $item['subtotal'];
        $cart_items[] = $item;
    }
} catch (PDOException $e) {
    // Log error
}

$page_title = "Your Cart";
require_once 'header.php';
?>

<main class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-16">
    <div class="flex flex-col lg:flex-row gap-12">
        
        <!-- Cart List -->
        <div class="flex-1 lg:w-2/3">
            <div class="flex justify-between items-end mb-10">
                <div>
                    <h2 class="text-4xl font-extrabold text-white tracking-tight uppercase">Your Cart</h2>
                    <p class="text-gray-500 mt-2 italic"><?= count($cart_items) ?> items currently in your cart</p>
                </div>
                <?php if(!empty($cart_items)): ?>
                    <a href="cart.php?action=clear" class="text-xs font-bold text-gray-500 hover:text-red-400 uppercase tracking-widest transition-colors flex items-center gap-2">
                        <i data-lucide="trash-2" class="w-4 h-4"></i>
                        Clear All
                    </a>
                <?php endif; ?>
            </div>

            <?php if (empty($cart_items)): ?>
                <div class="py-24 text-center glass border border-white/5 rounded-[40px] animate-fade-in shadow-2xl">
                    <div class="w-24 h-24 bg-white/5 rounded-full flex items-center justify-center mx-auto mb-8">
                        <i data-lucide="shopping-bag" class="w-12 h-12 text-gray-700"></i>
                    </div>
                    <h3 class="text-3xl font-bold text-white mb-4">Cart is empty</h3>
                    <p class="text-gray-500 mb-10 max-w-sm mx-auto">Your shopping cart is currently empty. Head over to the shop to find your next purchase.</p>
                    <a href="shop.php" class="inline-flex items-center gap-3 bg-primary text-secondary px-10 py-4 rounded-2xl font-black uppercase tracking-widest hover:bg-yellow-400 hover:scale-105 transition-all shadow-xl shadow-primary/20">
                        Continue Shopping
                        <i data-lucide="arrow-right" class="w-5 h-5"></i>
                    </a>
                </div>
            <?php else: ?>
                <div class="space-y-6">
                    <?php foreach($cart_items as $item): ?>
                    <div class="group glass border border-white/5 rounded-[32px] p-6 flex flex-col md:flex-row items-center gap-8 transition-all hover:border-primary/20">
                        <!-- Product Img -->
                        <div class="w-32 h-32 rounded-2xl overflow-hidden bg-surface flex-shrink-0">
                            <img src="<?= get_image_path($item['image_url']) ?>" alt="<?= xss_clean($item['name']) ?>" 
                                 class="w-full h-full object-cover group-hover:scale-110 transition-transform duration-500 text-xs">
                        </div>
                        
                        <!-- Details -->
                        <div class="flex-1 space-y-2 text-center md:text-left">
                            <h3 class="text-xl font-bold text-white group-hover:text-primary transition-colors italic"><?= xss_clean($item['name']) ?></h3>
                            <div class="flex items-center justify-center md:justify-start gap-4 text-sm font-medium">
                                <span class="text-primary"><?= format_price($item['price']) ?></span>
                                <span class="text-gray-600 font-mono text-xs">SKU: #<?= $item['product_id'] ?></span>
                            </div>
                        </div>

                        <!-- Quantity Actions -->
                        <div class="flex items-center gap-4 bg-white/5 border border-white/5 p-2 rounded-2xl">
                            <a href="cart.php?action=update&id=<?= $item['product_id'] ?>&qty=<?= $item['quantity'] - 1 ?>" 
                               class="w-8 h-8 rounded-xl bg-white/10 flex items-center justify-center text-gray-400 hover:bg-primary hover:text-secondary transition-all">
                                <i data-lucide="minus" class="w-4 h-4"></i>
                            </a>
                            <span class="w-10 text-center font-bold text-white"><?= $item['quantity'] ?></span>
                            <a href="cart.php?action=update&id=<?= $item['product_id'] ?>&qty=<?= $item['quantity'] + 1 ?>" 
                               class="w-8 h-8 rounded-xl bg-white/10 flex items-center justify-center text-gray-400 hover:bg-primary hover:text-secondary transition-all">
                                <i data-lucide="plus" class="w-4 h-4"></i>
                            </a>
                        </div>

                        <!-- Subtotal & Remove -->
                        <div class="flex flex-col items-end gap-2">
                            <span class="text-2xl font-black text-white"><?= format_price($item['subtotal']) ?></span>
                            <a href="cart.php?action=remove&id=<?= $item['product_id'] ?>" 
                               class="text-xs font-bold text-gray-600 hover:text-red-400 uppercase tracking-widest flex items-center gap-1 transition-colors">
                                <i data-lucide="trash-2" class="w-3 h-3"></i> Remove
                            </a>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

        <!-- Summary Sidebar -->
        <?php if (!empty($cart_items)): ?>
        <aside class="w-full lg:w-1/3">
            <div class="glass border border-white/10 rounded-[40px] p-8 sticky top-32 shadow-2xl overflow-hidden">
                <div class="absolute top-0 right-0 w-32 h-32 bg-primary/10 rounded-full -translate-y-16 translate-x-16 blur-2xl"></div>
                
                <h3 class="text-2xl font-extrabold text-white mb-8 tracking-tight uppercase italic">Order Summary</h3>
                
                <div class="space-y-6 mb-8">
                    <div class="flex justify-between text-gray-400 font-medium">
                        <span>Items Subtotal</span>
                        <span><?= format_price($total_price) ?></span>
                    </div>
                    <div class="flex justify-between text-gray-400 font-medium pb-6 border-b border-white/5">
                        <span>Estimated Shipping</span>
                        <span class="text-green-400 uppercase text-xs font-black py-1">Free</span>
                    </div>
                    <div class="flex justify-between items-end pt-2">
                        <span class="text-gray-300 font-bold uppercase tracking-widest text-sm">Grand Total</span>
                        <span class="text-4xl font-black text-primary leading-none"><?= format_price($total_price) ?></span>
                    </div>
                </div>

                <div class="space-y-4">
                    <a href="checkout.php" class="block w-full text-center bg-primary text-secondary py-5 rounded-2xl font-black uppercase tracking-widest hover:bg-yellow-400 hover:scale-[1.02] active:scale-[0.98] transition-all shadow-xl shadow-primary/20">
                        Proceed to Checkout
                    </a>
                    <p class="text-[10px] text-center text-gray-600 uppercase tracking-[0.2em] font-black">
                        <i data-lucide="shield-check" class="w-3 h-3 inline-block -mt-1 mr-1"></i>
                        100% Encrypted Payment
                    </p>
                </div>

                <!-- Featured Category Mini-promo -->
                <div class="mt-8 p-6 bg-white/5 rounded-3xl border border-white/5 group hover:border-primary/20 transition-all">
                    <p class="text-xs text-gray-500 font-bold uppercase tracking-widest mb-1">Exclusive</p>
                    <h4 class="text-white font-bold mb-4">Elite Membership Plan</h4>
                    <button class="text-primary text-xs font-black uppercase tracking-widest hover:underline">Learn More &rarr;</button>
                </div>
            </div>
        </aside>
        <?php endif; ?>

    </div>
</main>

<?php require_once 'footer.php'; ?>
