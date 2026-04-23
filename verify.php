<?php
require_once 'db.php';

$message = '';
$type = 'error';

if (isset($_GET['token'])) {
    $token = $_GET['token'];
    
    try {
        $stmt = $pdo->prepare("SELECT id FROM users WHERE verification_token = ? AND is_verified = 0");
        $stmt->execute([$token]);
        $user = $stmt->fetch();
        
        if ($user) {
            $stmt = $pdo->prepare("UPDATE users SET is_verified = 1, verification_token = NULL WHERE id = ?");
            if ($stmt->execute([$user['id']])) {
                $message = "Secure Access Granted. Your account has been verified.";
                $type = 'success';
            } else {
                $message = "Authentication Protocol Failed. Please try again later.";
            }
        } else {
            $message = "Invalid or expired verification token.";
        }
    } catch (PDOException $e) {
        $message = "Secure Database Error. Protocol aborted.";
    }
} else {
    header("Location: index.php");
    exit;
}

$page_title = "Account Verification";
require_once 'header.php';
?>

<main class="min-h-[85vh] flex items-center justify-center px-4 py-20 relative overflow-hidden">
    <div class="absolute top-1/4 right-1/4 w-[500px] h-[500px] bg-primary/5 rounded-full blur-[120px] -z-10 animate-pulse"></div>
    
    <div class="w-full max-w-xl relative">
        <div class="glass border border-white/5 rounded-[50px] p-12 text-center shadow-2xl backdrop-blur-3xl">
            
            <?php if($type === 'success'): ?>
                <div class="w-24 h-24 bg-green-500/10 border border-green-500/20 text-green-400 rounded-full flex items-center justify-center mx-auto mb-10 shadow-2xl">
                    <i data-lucide="shield-check" class="w-12 h-12"></i>
                </div>
                <h1 class="text-4xl font-black text-white tracking-widest uppercase italic mb-6">Verified.</h1>
                <p class="text-gray-400 text-lg leading-relaxed mb-10"><?= $message ?></p>
                <a href="login.php" class="inline-flex items-center gap-3 bg-primary text-secondary px-10 py-5 rounded-2xl font-black uppercase tracking-widest hover:bg-yellow-400 transition-all shadow-xl shadow-primary/20">
                    Access Portal
                    <i data-lucide="arrow-right" class="w-5 h-5"></i>
                </a>
            <?php else: ?>
                <div class="w-24 h-24 bg-red-500/10 border border-red-500/20 text-red-500 rounded-full flex items-center justify-center mx-auto mb-10 shadow-2xl">
                    <i data-lucide="shield-alert" class="w-12 h-12"></i>
                </div>
                <h1 class="text-4xl font-black text-white tracking-widest uppercase italic mb-6">Error.</h1>
                <p class="text-gray-400 text-lg leading-relaxed mb-10"><?= $message ?></p>
                <a href="register.php" class="inline-flex items-center gap-3 bg-white/5 border border-white/10 text-white px-10 py-5 rounded-2xl font-black uppercase tracking-widest hover:bg-white/10 transition-all">
                    Retry Protocol
                </a>
            <?php endif; ?>

        </div>
    </div>
</main>

<?php require_once 'footer.php'; ?>
