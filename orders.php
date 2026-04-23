<?php
require_once 'db.php';

require_login(); // Security check

$user_id = $_SESSION['user_id'];

// Fetch User Orders with Item Counts
try {
    $stmt = $pdo->prepare("
        SELECT o.*, 
               (SELECT COUNT(*) FROM order_items WHERE order_id = o.id) as item_count 
        FROM orders o 
        WHERE o.user_id = ? 
        ORDER BY o.created_at DESC
    ");
    $stmt->execute([$user_id]);
    $orders = $stmt->fetchAll();

    // Group items for display if needed (but we'll show details on click or below)
    
    // Handle Cancellation
    if (isset($_GET['action']) && $_GET['action'] === 'cancel' && isset($_GET['id'])) {
        $cancelId = (int)$_GET['id'];
        if ($orderManager->cancelOrder($cancelId, $user_id)) {
            $_SESSION['msg'] = "Order #$cancelId Cancelled Successfully.";
        } else {
            $_SESSION['error'] = "Cancellation Failed. Order might already be processed.";
        }
        header("Location: orders.php");
        exit;
    }
} catch (PDOException $e) {
    $orders = [];
}

$page_title = "My Orders";
require_once 'header.php';
?>

<main class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-20">
    <div class="mb-12">
        <h1 class="text-4xl font-extrabold text-white tracking-tight uppercase italic mb-2">Order History</h1>
        <p class="text-gray-500">Tracking your orders and shipments in your account.</p>
        <div class="w-20 h-1.5 bg-primary rounded-full mt-6"></div>
    </div>

    <?php if (empty($orders)): ?>
        <div class="py-24 text-center glass border border-white/5 rounded-[40px]">
            <div class="w-20 h-20 bg-white/5 rounded-full flex items-center justify-center mx-auto mb-6 text-gray-700">
                <i data-lucide="package-search" class="w-10 h-10"></i>
            </div>
            <h3 class="text-2xl font-bold text-white mb-2">No orders yet</h3>
            <p class="text-gray-500 mb-8">You haven't placed any orders yet. Start shopping today.</p>
            <a href="shop.php" class="bg-primary text-secondary px-8 py-3 rounded-xl font-bold uppercase tracking-widest hover:bg-yellow-400 transition-all">
                Shop Collection
            </a>
        </div>
    <?php else: ?>
        <div class="space-y-8">
            <?php foreach($orders as $order): ?>
                <div class="glass border border-white/5 rounded-[32px] overflow-hidden group hover:border-primary/20 transition-all shadow-xl">
                    <!-- Order Header -->
                    <div class="bg-white/[0.02] p-8 flex flex-col md:flex-row justify-between items-start md:items-center gap-6 border-b border-white/5">
                        <div class="flex gap-8">
                            <div>
                                <p class="text-[10px] font-black text-gray-600 uppercase tracking-widest mb-1 italic">Order ID</p>
                                <p class="text-lg font-bold text-white">#FT-<?= str_pad($order['id'], 5, '0', STR_PAD_LEFT) ?></p>
                            </div>
                            <div>
                                <p class="text-[10px] font-black text-gray-600 uppercase tracking-widest mb-1 italic">Order Date</p>
                                <p class="text-sm font-bold text-gray-300"><?= date('M d, Y', strtotime($order['created_at'])) ?></p>
                            </div>
                        </div>
                        
                        <div class="flex items-center gap-6">
                            <div class="text-right">
                                <p class="text-[10px] font-black text-gray-600 uppercase tracking-widest mb-1 italic">Order Total</p>
                                <p class="text-2xl font-black text-primary"><?= format_price($order['total_price']) ?></p>
                            </div>
                            <div class="flex flex-col items-end gap-2">
                                <div class="px-4 py-2 rounded-full text-[10px] font-black uppercase tracking-widest border border-white/10 flex items-center gap-2 
                                    <?php
                                        switch($order['status']) {
                                            case 'pending': echo 'text-yellow-400 bg-yellow-500/10 border-yellow-500/20'; break;
                                            case 'approved': echo 'text-blue-400 bg-blue-500/10 border-blue-500/20'; break;
                                            case 'shipped': echo 'text-purple-400 bg-purple-500/10 border-purple-500/20'; break;
                                            case 'delivered': echo 'text-green-400 bg-green-500/10 border-green-500/20'; break;
                                            case 'cancelled': echo 'text-red-400 bg-red-500/10 border-red-500/20'; break;
                                        }
                                    ?>">
                                    <span class="w-2 h-2 rounded-full animate-pulse <?php
                                        switch($order['status']) {
                                            case 'pending': echo 'bg-yellow-400'; break;
                                            case 'approved': echo 'bg-blue-400'; break;
                                            case 'shipped': echo 'bg-purple-400'; break;
                                            case 'delivered': echo 'bg-green-400'; break;
                                            case 'cancelled': echo 'bg-red-400'; break;
                                        }
                                    ?>"></span>
                                    <?= $order['status'] ?>
                                </div>
                                
                                <?php if ($order['status'] === 'pending'): ?>
                                    <a href="orders.php?action=cancel&id=<?= $order['id'] ?>" 
                                       onclick="return confirm('Cancel Order #<?= $order['id'] ?>?')"
                                       class="text-[9px] font-bold text-gray-600 hover:text-red-400 uppercase tracking-tighter transition-colors">
                                        Cancel Order
                                    </a>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                    </div>

                    <!-- Order Items Details -->
                    <div class="p-8 space-y-6">
                        <?php
                            // Fetch items for this order
                            $item_stmt = $pdo->prepare("
                                SELECT oi.*, p.name, p.image_url 
                                FROM order_items oi 
                                JOIN products p ON oi.product_id = p.id 
                                WHERE oi.order_id = ?
                            ");
                            $item_stmt->execute([$order['id']]);
                            $items = $item_stmt->fetchAll();
                            
                            foreach($items as $item):
                        ?>
                        <div class="flex items-center gap-6 border-b border-white/5 pb-6 last:border-0 last:pb-0">
                            <div class="w-16 h-16 rounded-xl overflow-hidden bg-surface flex-shrink-0 border border-white/5">
                                <img src="<?= xss_clean($item['image_url']) ?>" class="w-full h-full object-cover text-xs">
                            </div>
                            <div class="flex-1">
                                <h4 class="font-bold text-white mb-1 group-hover:text-primary transition-colors"><?= xss_clean($item['name']) ?></h4>
                                <p class="text-xs text-gray-600 font-bold uppercase tracking-widest">Qty: <?= $item['quantity'] ?> × <?= format_price($item['price']) ?></p>
                            </div>
                            <div class="text-right flex flex-col items-end gap-2">
                                <p class="text-sm font-black text-white"><?= format_price($item['price'] * $item['quantity']) ?></p>
                                <?php if($order['status'] === 'delivered'): ?>
                                    <button onclick="openReviewModal(<?= $item['product_id'] ?>, '<?= addslashes($item['name']) ?>')" 
                                            class="text-[9px] font-black text-primary uppercase tracking-widest border border-primary/20 px-2 py-1 rounded-md hover:bg-primary/10 transition-all">
                                        Write Review
                                    </button>
                                <?php endif; ?>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <!-- Review Submission Modal -->
    <div id="review-modal" class="fixed inset-0 bg-secondary/80 backdrop-blur-md z-[100] hidden items-center justify-center p-4">
        <div class="glass border border-white/10 rounded-[40px] w-full max-w-lg p-10 shadow-2xl animate-fade-in relative">
            <button onclick="closeReviewModal()" class="absolute top-6 right-6 text-gray-500 hover:text-white transition-colors">
                <i data-lucide="x" class="w-7 h-7"></i>
            </button>
            <div class="text-center mb-8">
                <i data-lucide="star" class="w-12 h-12 text-primary mx-auto mb-4"></i>
                <h3 class="text-2xl font-black text-white uppercase italic tracking-tighter">Submit Review</h3>
                <p id="review-product-name" class="text-gray-500 text-sm mt-2"></p>
            </div>
            <form action="api/review.php" method="POST" class="space-y-6">
                <input type="hidden" name="product_id" id="review-product-id">
                
                <div class="space-y-2">
                    <label class="text-[10px] font-black text-gray-400 uppercase tracking-widest ml-4">Rating (1-5)</label>
                    <div class="flex justify-center gap-4">
                        <?php for($i=1; $i<=5; $i++): ?>
                            <input type="radio" name="rating" value="<?= $i ?>" id="r-<?= $i ?>" class="peer hidden" required <?= $i==5?'checked':'' ?>>
                            <label for="r-<?= $i ?>" class="w-12 h-12 rounded-xl bg-white/5 border border-white/10 flex items-center justify-center text-gray-500 cursor-pointer transition-all peer-checked:bg-primary peer-checked:text-secondary peer-checked:border-primary">
                                <?= $i ?>
                            </label>
                        <?php endfor; ?>
                    </div>
                </div>

                <div class="space-y-2">
                    <label class="text-[10px] font-black text-gray-400 uppercase tracking-widest ml-4">Review Feedback</label>
                    <textarea name="comment" required rows="4" placeholder="Enter your product review..." 
                              class="w-full bg-white/5 border border-white/10 rounded-2xl p-6 text-white text-sm outline-none focus:border-primary/50 resize-none font-medium"></textarea>
                </div>

                <button type="submit" class="w-full bg-primary text-secondary py-5 rounded-2xl font-black uppercase tracking-widest hover:bg-yellow-400 transition-all shadow-xl shadow-primary/20">
                    Submit Review
                </button>
            </form>
        </div>
    </div>

    <script>
        function openReviewModal(id, name) {
            document.getElementById('review-product-id').value = id;
            document.getElementById('review-product-name').innerText = name;
            const modal = document.getElementById('review-modal');
            modal.classList.remove('hidden');
            modal.classList.add('flex');
        }
        function closeReviewModal() {
            const modal = document.getElementById('review-modal');
            modal.classList.add('hidden');
            modal.classList.remove('flex');
        }
    </script>
</main>

<?php require_once 'footer.php'; ?>
