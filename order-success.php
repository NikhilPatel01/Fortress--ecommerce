<?php
require_once 'db.php';
require_login();

if (!isset($_GET['id'])) {
    header("Location: index.php");
    exit;
}

$order_id = (int)$_GET['id'];
$user_id = $_SESSION['user_id'];

// Fetch order details for display
$stmt = $pdo->prepare("SELECT id, total_price, status, payment_status, created_at FROM orders WHERE id = ? AND user_id = ?");
$stmt->execute([$order_id, $user_id]);
$order = $stmt->fetch();

if (!$order) {
    header("Location: index.php");
    exit;
}

$page_title = "Order Confirmed";
require_once 'header.php';
?>

<main class="min-h-screen py-20 px-4 relative flex items-center justify-center bg-[#030712]">
    <div class="absolute top-1/2 left-1/2 -translate-x-1/2 -translate-y-1/2 w-full h-full bg-[radial-gradient(circle_at_50%_50%,rgba(34,197,94,0.05),transparent_70%)] -z-10"></div>

    <div class="max-w-xl w-full translate-z-0">
        <div class="glass border-white/5 rounded-[50px] p-12 text-center shadow-2xl backdrop-blur-3xl animate-fade-in relative overflow-hidden">
            <!-- Scanning Line Effect -->
            <div class="absolute top-0 left-0 w-full h-1 bg-green-500/20 animate-scan shadow-[0_0_15px_rgba(34,197,94,0.5)]"></div>

            <div class="w-24 h-24 bg-green-500/10 border border-green-500/20 text-green-400 rounded-full flex items-center justify-center mx-auto mb-10 shadow-[0_0_50px_rgba(34,197,94,0.1)]">
                <i data-lucide="shield-check" class="w-12 h-12"></i>
            </div>
            
            <div class="space-y-4 mb-10">
                <h1 class="text-5xl font-black text-white tracking-widest uppercase italic leading-none">Confirmed.</h1>
                <div class="w-12 h-1 bg-green-500 mx-auto rounded-full"></div>
                <p class="text-gray-500 text-[10px] font-bold uppercase tracking-[0.4em]">Order #FT-<?= str_pad($order['id'], 5, '0', STR_PAD_LEFT) ?></p>
            </div>

            <!-- Order Summary -->
            <div class="bg-white/5 border border-white/5 rounded-[30px] p-8 mb-10 space-y-4 text-left">
                <div class="flex justify-between items-center py-2 border-b border-white/5">
                    <span class="text-[10px] font-black text-gray-500 uppercase tracking-widest">Order Status</span>
                    <span class="text-xs font-black text-primary uppercase italic"><?= $order['status'] ?></span>
                </div>
                <div class="flex justify-between items-center py-2 border-b border-white/5">
                    <span class="text-[10px] font-black text-gray-500 uppercase tracking-widest">Payment Status</span>
                    <span class="text-xs font-black text-white uppercase"><?= $order['payment_status'] ?></span>
                </div>
                <div class="flex justify-between items-center pt-2">
                    <span class="text-[10px] font-black text-gray-500 uppercase tracking-widest">Total Price</span>
                    <span class="text-xl font-black text-white"><?= format_price($order['total_price']) ?></span>
                </div>
            </div>

            <div class="flex flex-col sm:flex-row gap-4 justify-center">
                <a href="index.php" class="bg-primary text-secondary px-10 py-5 rounded-2xl font-black uppercase tracking-widest hover:bg-yellow-400 transition-all shadow-xl shadow-primary/20 text-sm">Back to Home</a>
                <a href="orders.php" class="bg-white/5 border border-white/10 text-white px-10 py-5 rounded-2xl font-black uppercase tracking-widest hover:bg-white/10 transition-all text-sm">View Orders</a>
            </div>
        </div>
    </div>
</main>

<style>
    @keyframes scan {
        0% { top: 0; }
        100% { top: 100%; }
    }
    .animate-scan { animation: scan 3s linear infinite; }
</style>

<?php require_once 'footer.php'; ?>
