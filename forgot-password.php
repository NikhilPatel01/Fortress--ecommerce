<?php
require_once 'db.php';

$error = '';
$success = '';
$csrf_token = generate_csrf_token();

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    if (!isset($_POST['csrf_token']) || !verify_csrf_token($_POST['csrf_token'])) {
        $error = "Security validation failed.";
    } else {
        $email = trim($_POST['email']);
        
        if (empty($email)) {
            $error = "Please enter your email.";
        } else {
            try {
                $stmt = $pdo->prepare("SELECT id, first_name FROM users WHERE email = ?");
                $stmt->execute([$email]);
                $user = $stmt->fetch();
                
                if ($user) {
                    $token = bin2hex(random_bytes(32));
                    $expires = date('Y-m-d H:i:s', strtotime('+1 hour'));
                    
                    $stmt = $pdo->prepare("UPDATE users SET reset_token = ?, reset_expires = ? WHERE id = ?");
                    $stmt->execute([$token, $expires, $user['id']]);
                    
                    // Send Email
                    Mailer::sendPasswordReset($email, $token);
                }
                
                // Always show success to prevent email enumeration
                $success = "If an account exists with this email, a reset link has been sent.";
            } catch (PDOException $e) {
                $error = "A database error occurred.";
            }
        }
    }
}

$page_title = "Reset Password";
require_once 'header.php';
?>

<main class="min-h-[80vh] flex items-center justify-center px-4 py-20 relative overflow-hidden">
    <div class="absolute top-1/4 left-1/4 w-96 h-96 bg-primary/10 rounded-full blur-[120px]"></div>
    <div class="w-full max-w-md relative">
        <div class="glass border border-white/5 rounded-[40px] p-10 shadow-2xl backdrop-blur-3xl">
            <div class="text-center space-y-4 mb-10">
                <div class="inline-flex items-center justify-center w-16 h-16 rounded-3xl bg-primary/10 border border-primary/20 text-primary mb-2">
                    <i data-lucide="key" class="w-8 h-8"></i>
                </div>
                <h2 class="text-4xl font-extrabold text-white tracking-tight">Reset Password</h2>
                <p class="text-gray-400 text-sm">Request a password reset link</p>
            </div>

            <?php if ($error): ?>
                <div class="bg-red-500/10 border border-red-500/20 rounded-2xl p-4 mb-8 flex items-center gap-3 text-red-400 text-sm animate-shake">
                    <i data-lucide="alert-circle" class="w-5 h-5 flex-shrink-0"></i>
                    <span><?= xss_clean($error) ?></span>
                </div>
            <?php endif; ?>

            <?php if ($success): ?>
                <div class="bg-green-500/10 border border-green-500/20 rounded-2xl p-4 mb-8 flex items-center gap-3 text-green-400 text-sm">
                    <i data-lucide="check-circle" class="w-5 h-5 flex-shrink-0"></i>
                    <span><?= xss_clean($success) ?></span>
                </div>
                <div class="text-center mt-6">
                    <a href="login.php" class="text-primary font-bold hover:underline">Return to Login</a>
                </div>
            <?php else: ?>
                <form method="POST" action="" class="space-y-6">
                    <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">

                    <div class="space-y-2">
                        <label for="email" class="text-xs font-bold text-gray-500 uppercase tracking-widest ml-2">Email Address</label>
                        <div class="relative group">
                            <i data-lucide="mail" class="absolute left-4 top-1/2 -translate-y-1/2 w-5 h-5 text-gray-600 transition-colors group-focus-within:text-primary"></i>
                            <input type="email" id="email" name="email" required placeholder="Enter your email"
                                   class="w-full bg-white/5 border border-white/10 rounded-2xl py-4 pl-12 pr-4 text-white placeholder:text-gray-700 outline-none focus:border-primary/50 transition-all">
                        </div>
                    </div>

                    <button type="submit" class="w-full bg-primary text-secondary py-5 rounded-2xl font-black uppercase tracking-widest hover:bg-yellow-400 transition-all shadow-xl shadow-primary/20 mt-4">
                        Send Recovery Link
                    </button>
                    
                    <div class="text-center">
                        <a href="login.php" class="text-xs text-gray-500 hover:text-primary transition-colors">Back to Authentication</a>
                    </div>
                </form>
            <?php endif; ?>
        </div>
    </div>
</main>

<?php require_once 'footer.php'; ?>
