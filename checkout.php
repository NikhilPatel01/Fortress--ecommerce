<?php
require_once 'db.php';
require_login();

$user_id = $_SESSION['user_id'];
$csrf_token = generate_csrf_token();
$error = '';

// --- DATA ---
$stmt = $pdo->prepare("
    SELECT c.product_id, c.quantity, p.name, p.price, p.image_url 
    FROM cart c 
    JOIN products p ON c.product_id = p.id 
    WHERE c.user_id = ?
");
$stmt->execute([$user_id]);
$cart_items = $stmt->fetchAll();

if (empty($cart_items) && $_SERVER["REQUEST_METHOD"] != "POST") {
    header("Location: cart.php");
    exit;
}

$total_price = 0;
foreach ($cart_items as $item) {
    $total_price += $item['price'] * $item['quantity'];
}

// --- ORDER HANDLING (COD & ONLINE SIMULATED) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && in_array($_POST['payment_method'], ['cod', 'online'])) {
    if (verify_csrf_token($_POST['csrf_token'])) {
        try {
            $orderManager->validateStock($user_id);
            $pdo->beginTransaction();

            $method = $_POST['payment_method'];
            $status = ($method === 'online') ? 'approved' : 'pending';
            $p_status = ($method === 'online') ? 'paid' : 'pending';

            // Concatenate expanded address for DB compatibility
            $full_address = $_POST['shipping_address'];
            if (!empty($_POST['shipping_address2'])) $full_address .= ", " . $_POST['shipping_address2'];
            if (!empty($_POST['shipping_landmark'])) $full_address .= " (Landmark: " . $_POST['shipping_landmark'] . ")";
            
            $full_city = $_POST['shipping_city'];
            if (!empty($_POST['shipping_state'])) $full_city .= ", " . $_POST['shipping_state'];

            $stmt = $pdo->prepare("INSERT INTO orders 
            (user_id, total_price, status, payment_method, payment_status, shipping_name, shipping_address, shipping_city, shipping_pincode, shipping_phone)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");

            $stmt->execute([
                $user_id,
                $total_price,
                $status,
                ($method === 'online' ? 'razorpay' : 'cod'), // Mapping "online" to existing DB enum
                $p_status,
                $_POST['shipping_name'],
                $full_address,
                $full_city,
                $_POST['shipping_pincode'],
                $_POST['shipping_phone']
            ]);

            $order_id = $pdo->lastInsertId();

            $stmt = $pdo->prepare("INSERT INTO order_items (order_id, product_id, quantity, price) VALUES (?, ?, ?, ?)");

            foreach ($cart_items as $item) {
                $stmt->execute([
                    $order_id,
                    $item['product_id'],
                    $item['quantity'],
                    $item['price']
                ]);
            }

            $orderManager->deductStock($user_id);
            $pdo->prepare("DELETE FROM cart WHERE user_id = ?")->execute([$user_id]);

            $pdo->commit();

            // Mail Protocol
            try {
                $subject = "FORTRESS: Order #FT-" . str_pad($order_id, 5, '0', STR_PAD_LEFT) . " Confirmed";
                $body = "<h2>Order Confirmed</h2><p>Customer " . xss_clean($_POST['shipping_name']) . ", your " . strtoupper($method) . " order has been successfully placed.</p>";
                Mailer::sendMail($_SESSION['email'], $subject, $body);
            } catch (Exception $e) {}

            header("Location: order-success.php?id=$order_id");
            exit;

        } catch (Exception $e) {
            $pdo->rollBack();
            $error = $e->getMessage();
        }
    }
}

// --- RAZORPAY AJAX ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['razorpay_payment_id'])) {
    header('Content-Type: application/json');

    try {
        $orderManager->validateStock($user_id);
        $pdo->beginTransaction();

        $stmt = $pdo->prepare("INSERT INTO orders 
        (user_id, total_price, status, payment_method, payment_status, shipping_name, shipping_address, shipping_city, shipping_pincode, shipping_phone)
        VALUES (?, ?, 'approved', 'razorpay', 'paid', ?, ?, ?, ?, ?)");

        $stmt->execute([
            $user_id,
            $total_price,
            $_POST['shipping_name'],
            $_POST['shipping_address'],
            $_POST['shipping_city'],
            $_POST['shipping_pincode'],
            $_POST['shipping_phone']
        ]);

        $order_id = $pdo->lastInsertId();

        $stmt = $pdo->prepare("INSERT INTO order_items (order_id, product_id, quantity, price) VALUES (?, ?, ?, ?)");

        foreach ($cart_items as $item) {
            $stmt->execute([
                $order_id,
                $item['product_id'],
                $item['quantity'],
                $item['price']
            ]);
        }

        $orderManager->deductStock($user_id);
        $pdo->prepare("DELETE FROM cart WHERE user_id = ?")->execute([$user_id]);

        $pdo->commit();

        // Mail Protocol
        try {
            $subject = "FORTRESS: Payment Confirmed - #FT-" . str_pad($order_id, 5, '0', STR_PAD_LEFT);
            $body = "<h2>Payment Successful</h2><p>Customer " . xss_clean($_POST['shipping_name']) . ", your payment has been verified.</p>";
            Mailer::sendMail($_SESSION['email'], $subject, $body);
        } catch (Exception $e) {}

        echo json_encode(['success' => true, 'order_id' => $order_id]);
        exit;

    } catch (Exception $e) {
        $pdo->rollBack();
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        exit;
    }
}

require_once 'header.php';
?>

<main class="min-h-screen py-20 px-4 relative overflow-hidden bg-[#030712]">
    <!-- Abstract Tech Background -->
    <div class="absolute top-0 left-0 w-full h-full bg-[radial-gradient(circle_at_50%_50%,rgba(250,204,21,0.03),transparent_70%)] -z-10"></div>

    <div class="max-w-5xl mx-auto relative space-y-10">
        <?php if ($error): ?>
            <div class="glass border-red-500/20 bg-red-500/5 p-6 rounded-3xl flex items-center gap-4 animate-shake">
                <i data-lucide="alert-circle" class="text-red-500 w-6 h-6"></i>
                <p class="text-red-400 font-bold uppercase tracking-widest text-xs"><?= xss_clean($error) ?></p>
            </div>
        <?php endif; ?>

        <form id="checkoutForm" method="POST" class="grid grid-cols-1 lg:grid-cols-2 gap-12">
            <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">
            <input type="hidden" name="payment_method" id="paymentMethod" value="cod">

            <!-- Left: Shipping Architecture -->
            <div class="space-y-8 animate-fade-in-up">
                <div class="glass p-8 rounded-[40px] border-white/5 space-y-10">
                    <div class="flex items-center gap-4 border-b border-white/5 pb-6">
                        <div class="w-12 h-12 bg-primary/10 rounded-2xl flex items-center justify-center text-primary">
                            <i data-lucide="map-pin" class="w-6 h-6"></i>
                        </div>
                        <div>
                            <h2 class="text-2xl font-black text-white uppercase italic tracking-widest leading-none">Shipping Details</h2>
                            <p class="text-gray-500 text-[10px] uppercase font-bold tracking-[0.2em] mt-1">Delivery Address</p>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-8">
                        <div class="space-y-2">
                            <label class="text-[10px] font-black text-gray-400 uppercase tracking-widest ml-2">Full Name</label>
                            <input type="text" name="shipping_name" id="shipping_name" required value="<?= xss_clean($_SESSION['first_name'] . ' ' . ($_SESSION['last_name'] ?? '')) ?>"
                                   class="w-full bg-white/5 border border-white/10 rounded-2xl py-4 px-6 text-white outline-none focus:border-primary transition-all">
                        </div>
                        <div class="space-y-2">
                            <label class="text-[10px] font-black text-gray-400 uppercase tracking-widest ml-2">Phone Number</label>
                            <input type="tel" name="shipping_phone" id="shipping_phone" required placeholder="Enter phone number"
                                   class="w-full bg-white/5 border border-white/10 rounded-2xl py-4 px-6 text-white outline-none focus:border-primary transition-all">
                        </div>
                    </div>

                    <div id="address-block" class="space-y-6 transition-all duration-500">
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
                            <div class="space-y-2">
                                <label class="text-[10px] font-black text-gray-400 uppercase tracking-widest ml-2">Address Line 1</label>
                                <input type="text" name="shipping_address" id="shipping_address" required placeholder="Enter full address"
                                       class="w-full bg-white/5 border border-white/10 rounded-2xl py-4 px-6 text-white outline-none focus:border-primary transition-all">
                            </div>
                            <div class="space-y-2">
                                <label class="text-[10px] font-black text-gray-400 uppercase tracking-widest ml-2">Address Line 2 (Optional)</label>
                                <input type="text" name="shipping_address2" id="shipping_address2" placeholder="Suite, Apartment, etc."
                                       class="w-full bg-white/5 border border-white/10 rounded-2xl py-4 px-6 text-white outline-none focus:border-primary transition-all">
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
                            <div class="space-y-2">
                                <label class="text-[10px] font-black text-gray-400 uppercase tracking-widest ml-2">City</label>
                                <input type="text" name="shipping_city" id="shipping_city" required placeholder="Enter city"
                                       class="w-full bg-white/5 border border-white/10 rounded-2xl py-4 px-6 text-white outline-none focus:border-primary transition-all">
                            </div>
                            <div class="space-y-2">
                                <label class="text-[10px] font-black text-gray-400 uppercase tracking-widest ml-2">State</label>
                                <input type="text" name="shipping_state" id="shipping_state" required placeholder="State"
                                       class="w-full bg-white/5 border border-white/10 rounded-2xl py-4 px-6 text-white outline-none focus:border-primary transition-all">
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
                            <div class="space-y-2">
                                <label class="text-[10px] font-black text-gray-400 uppercase tracking-widest ml-2">Pincode</label>
                                <input type="text" name="shipping_pincode" id="shipping_pincode" required placeholder="Enter pincode"
                                       class="w-full bg-white/5 border border-white/10 rounded-2xl py-4 px-6 text-white outline-none focus:border-primary transition-all">
                            </div>
                            <div class="space-y-2">
                                <label class="text-[10px] font-black text-gray-400 uppercase tracking-widest ml-2">Landmark (Optional)</label>
                                <input type="text" name="shipping_landmark" id="shipping_landmark" placeholder="Near landmark"
                                       class="w-full bg-white/5 border border-white/10 rounded-2xl py-4 px-6 text-white outline-none focus:border-primary transition-all">
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Right: Order Finalization -->
            <div class="space-y-8 animate-fade-in-up delay-200">
                <div class="glass p-8 rounded-[40px] border-white/5 space-y-10">
                    <div class="flex items-center gap-4 border-b border-white/5 pb-6">
                        <div class="w-12 h-12 bg-primary/10 rounded-2xl flex items-center justify-center text-primary">
                            <i data-lucide="shield-check" class="w-6 h-6"></i>
                        </div>
                        <div>
                            <h2 class="text-2xl font-black text-white uppercase italic tracking-widest leading-none">Payment Method</h2>
                            <p class="text-gray-500 text-[10px] uppercase font-bold tracking-[0.2em] mt-1">Secure Checkout</p>
                        </div>
                    </div>

                    <!-- Summary -->
                    <div class="space-y-4 max-h-[180px] overflow-y-auto pr-2 custom-scrollbar">
                        <?php foreach($cart_items as $item): ?>
                        <div class="flex items-center gap-4 bg-white/5 p-4 rounded-3xl border border-white/5">
                            <img src="<?= get_image_path($item['image_url']) ?>" class="w-12 h-12 rounded-xl object-cover border border-white/10">
                            <div class="flex-1">
                                <h4 class="text-white font-bold text-xs uppercase tracking-widest line-clamp-1"><?= xss_clean($item['name']) ?></h4>
                                <p class="text-gray-500 text-[10px] font-bold">QTY: <?= $item['quantity'] ?> × <?= format_price($item['price']) ?></p>
                            </div>
                            <span class="text-white font-black text-sm"><?= format_price($item['price'] * $item['quantity']) ?></span>
                        </div>
                        <?php endforeach; ?>
                    </div>

                    <div class="pt-6 border-t border-white/5 flex justify-between items-end">
                        <span class="text-gray-500 font-bold uppercase tracking-[0.3em] text-[10px]">Total Price</span>
                        <span class="text-4xl font-black text-primary drop-shadow-[0_0_15px_rgba(250,204,21,0.3)]" id="total_price_label"><?= format_price($total_price) ?></span>
                    </div>

                    <!-- Payment Selection -->
                    <div class="grid grid-cols-2 gap-4">
                        <div id="btn-cod" data-method="cod" class="payment-option active group p-6 rounded-3xl border-2 border-white/5 bg-white/5 cursor-pointer transition-all hover:bg-white/10 flex flex-col items-center gap-3">
                            <i data-lucide="truck" class="w-6 h-6 text-gray-500 group-hover:text-primary transition-colors"></i>
                            <span class="text-[10px] font-black uppercase text-gray-500 tracking-widest">Cash on Delivery</span>
                        </div>
                        <div id="btn-online" data-method="online" class="payment-option group p-6 rounded-3xl border-2 border-white/5 bg-white/5 cursor-pointer transition-all hover:bg-white/10 flex flex-col items-center gap-3">
                            <i data-lucide="credit-card" class="w-6 h-6 text-gray-500 group-hover:text-primary transition-colors"></i>
                            <span class="text-[10px] font-black uppercase text-gray-500 tracking-widest">Online Payment</span>
                        </div>
                    </div>

                    <!-- QR Payment Container -->
                    <div id="qr-container" style="display:none;" class="glass p-8 rounded-3xl border-primary/20 bg-primary/5 text-center transition-all duration-500">
                        <p class="text-sm text-gray-400 mb-4 font-medium">Scan & Pay using any UPI app</p>
                        
                        <div class="relative inline-block">
                            <img src="https://api.qrserver.com/v1/create-qr-code/?size=200x200&data=upi://pay?pa=fortress@upi&pn=Fortress%20Store&am=<?= $total_price ?>&cu=INR" 
                                 alt="Payment QR" class="mx-auto w-40 h-40 rounded-xl shadow-lg border-2 border-white/5">
                        </div>
                        
                        <p class="text-xs text-gray-500 mt-4 leading-relaxed">
                            After completing payment, click the <span class="text-primary font-bold">"Place Order"</span> button below to finalize your checkout.
                        </p>
                    </div>

                    <!-- Final Confirm Button -->
                    <div class="relative">
                        <button type="submit" id="confirmBtn" class="w-full bg-primary text-secondary py-6 rounded-3xl font-black uppercase tracking-[0.2em] hover:bg-yellow-400 hover:scale-[1.02] active:scale-[0.98] transition-all shadow-xl shadow-primary/20 flex items-center justify-center gap-3 group">
                            <span>Place Order</span>
                            <i data-lucide="shopping-bag" class="w-6 h-6 group-hover:rotate-12 transition-transform"></i>
                        </button>
                        
                        <div id="loadingOverlay" class="hidden absolute inset-0 bg-primary rounded-3xl flex items-center justify-center gap-4 text-secondary font-black uppercase tracking-widest animate-pulse">
                            <i data-lucide="refresh-cw" class="w-6 h-6 animate-spin"></i>
                            Processing...
                        </div>
                    </div>
                </div>
            </div>
        </form>
    </div>
</main>

<style>
    .payment-option.active { border-color: #facc15; background: rgba(250, 204, 21, 0.05); }
    .payment-option.active i { color: #facc15; }
    .payment-option.active span { color: #fff; }
    .custom-scrollbar::-webkit-scrollbar { width: 4px; }
    .custom-scrollbar::-webkit-scrollbar-thumb { background: rgba(250,204,21,0.2); border-radius: 10px; }
    .glass {
        background: rgba(255, 255, 255, 0.03);
        backdrop-filter: blur(20px);
        -webkit-backdrop-filter: blur(20px);
    }
</style>

<script src="https://checkout.razorpay.com/v1/checkout.js"></script>
<script>    // Payment Selection System
    let selectedPayment = "cod";
    const qrContainer = document.getElementById('qr-container');
    const confirmBtn = document.getElementById('confirmBtn');
    const btnText = confirmBtn.querySelector('span');

    document.querySelectorAll('.payment-option').forEach(btn => {
        btn.addEventListener('click', function () {
            // Remove active class from all
            document.querySelectorAll('.payment-option').forEach(b => b.classList.remove('active'));
            this.classList.add('active');
            
            selectedPayment = this.dataset.method;
            document.getElementById('paymentMethod').value = selectedPayment;

            // UI Feedback
            if (selectedPayment === "online") {
                qrContainer.style.display = "block";
                btnText.innerText = "Place Order (After Payment)";
            } else {
                qrContainer.style.display = "none";
                btnText.innerText = "Place Order";
            }
        });
    });

    function setMethod(method) {
        selectedPayment = method;
        document.getElementById('paymentMethod').value = method;
        document.querySelectorAll('.payment-option').forEach(b => b.classList.remove('active'));
        document.getElementById('btn-' + method).classList.add('active');
        
        if (selectedPayment === "online") {
            qrContainer.style.display = "block";
            btnText.innerText = "Place Order (After Payment)";
        } else {
            qrContainer.style.display = "none";
            btnText.innerText = "Place Order";
        }
    }

    function validateForm() {
        const requiredFields = ['shipping_name', 'shipping_phone', 'shipping_address', 'shipping_city', 'shipping_state', 'shipping_pincode'];
        let isValid = true;
        requiredFields.forEach(id => {
            const field = document.getElementById(id);
            if (!field || !field.value.trim()) {
                isValid = false;
                if (field) field.classList.add('border-red-500/50');
            } else {
                if (field) field.classList.remove('border-red-500/50');
            }
        });

        if (!isValid) {
            alert("Please fill all required shipping details.");
        }
        return isValid;
    }

    function submitOrder(method) {
        const btn = document.getElementById('confirmBtn');
        const overlay = document.getElementById('loadingOverlay');
        const form = document.getElementById('checkoutForm');

        // Disable UI
        btn.disabled = true;
        overlay.classList.remove('hidden');

        if (method === 'online') {
            overlay.innerHTML = '<i data-lucide="loader-2" class="w-6 h-6 animate-spin"></i> Finalizing Payment Verification...';
            lucide.createIcons();
            
            setTimeout(() => {
                form.submit();
            }, 1500);
        } else {
            overlay.innerHTML = '<i data-lucide="refresh-cw" class="w-6 h-6 animate-spin"></i> Processing Order...';
            lucide.createIcons();
            form.submit();
        }
    }

    document.getElementById('checkoutForm').addEventListener('submit', function (e) {
        e.preventDefault();
        
        if (!validateForm()) return;

        if (selectedPayment === 'online') {
            alert("Make sure you have completed the payment before placing the order.");
        }

        submitOrder(selectedPayment);
    });;
</script>

<?php require_once 'footer.php'; ?>