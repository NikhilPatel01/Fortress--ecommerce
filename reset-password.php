<?php
require_once 'db.php';

$error = '';
$success = '';
$token = $_GET['token'] ?? '';
$csrf_token = generate_csrf_token();

if (empty($token)) {
    header("Location: login.php");
    exit;
}

// Verify token
try {
    $stmt = $pdo->prepare("SELECT id FROM users WHERE reset_token = ? AND reset_expires > NOW()");
    $stmt->execute([$token]);
    $user = $stmt->fetch();
    
    if (!$user) {
        $error = "Recovery link is invalid or has expired.";
    }
} catch (PDOException $e) {
    $error = "Critical Database Error.";
}

if ($_SERVER["REQUEST_METHOD"] == "POST" && !$error) {
    if (!isset($_POST['csrf_token']) || !verify_csrf_token($_POST['csrf_token'])) {
        $error = "Security validation failed.";
    } else {
        $password = $_POST['password'];
        $confirm_password = $_POST['confirm_password'];
        
        if (strlen($password) < 6) {
            $error = "Password must be at least 6 characters.";
        } elseif ($password !== $confirm_password) {
            $error = "The passwords provided do not match.";
        } else {
            try {
                $hash = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare("UPDATE users SET password_hash = ?, reset_token = NULL, reset_expires = NULL WHERE id = ?");
                if ($stmt->execute([$hash, $user['id']])) {
                    $success = "Your password has been updated successfully. You may now sign in.";
                } else {
                    $error = "Failed to update password. Please try again.";
                }
            } catch (PDOException $e) {
                $error = "A database error occurred.";
            }
        }
    }
}

$page_title = "Set New Password";
require_once 'header.php';
?>

<main class="min-h-[80vh] flex items-center justify-center px-4 py-20 relative overflow-hidden">
    <div class="absolute top-1/4 left-1/4 w-96 h-96 bg-primary/10 rounded-full blur-[120px]"></div>
    <div class="w-full max-w-md relative">
        <div class="glass border border-white/5 rounded-[40px] p-10 shadow-2xl backdrop-blur-3xl">
            <div class="text-center space-y-4 mb-10">
                <div class="inline-flex items-center justify-center w-16 h-16 rounded-3xl bg-primary/10 border border-primary/20 text-primary mb-2">
                    <i data-lucide="lock" class="w-8 h-8"></i>
                </div>
                <h2 class="text-4xl font-extrabold text-white tracking-tight">Set New Password</h2>
                <p class="text-gray-400 text-sm">Please enter your new secure password below</p>
            </div>

            <?php if ($error): ?>
                <div class="bg-red-500/10 border border-red-500/20 rounded-2xl p-4 mb-8 flex items-center gap-3 text-red-400 text-sm animate-shake">
                    <i data-lucide="alert-circle" class="w-5 h-5 flex-shrink-0"></i>
                    <span><?= xss_clean($error) ?></span>
                </div>
                <?php if ($error === "The password reset link is invalid or has expired."): ?>
                    <div class="text-center mt-6">
                        <a href="forgot-password.php" class="text-primary font-bold hover:underline">Request a new link</a>
                    </div>
                <?php endif; ?>
            <?php endif; ?>

            <?php if ($success): ?>
                <div class="bg-green-500/10 border border-green-500/20 rounded-2xl p-4 mb-8 flex items-center gap-3 text-green-400 text-sm">
                    <i data-lucide="check-circle" class="w-5 h-5 flex-shrink-0"></i>
                    <span><?= xss_clean($success) ?></span>
                </div>
                <div class="text-center mt-6">
                    <a href="login.php" class="inline-flex items-center gap-3 bg-primary text-secondary px-10 py-5 rounded-2xl font-black uppercase tracking-widest hover:bg-yellow-400 transition-all shadow-xl shadow-primary/20">
                        Sign In
                        <i data-lucide="arrow-right" class="w-5 h-5"></i>
                    </a>
                </div>
            <?php elseif (!$error): ?>
                <form method="POST" action="" class="space-y-6">
                    <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">

                    <div class="space-y-2">
                        <label for="password" class="text-xs font-bold text-gray-500 uppercase tracking-widest ml-2">New Password</label>
                        <div class="relative group">
                            <i data-lucide="lock" class="absolute left-4 top-1/2 -translate-y-1/2 w-5 h-5 text-gray-600 transition-colors group-focus-within:text-primary"></i>
                            <input type="password" id="password" name="password" required placeholder="Enter new password" minlength="6"
                                   class="w-full bg-white/5 border border-white/10 rounded-2xl py-4 pl-12 pr-4 text-white placeholder:text-gray-700 outline-none focus:border-primary/50 transition-all">
                        </div>
                    </div>

                    <div class="space-y-2">
                        <label for="confirm_password" class="text-xs font-bold text-gray-500 uppercase tracking-widest ml-2">Confirm Password</label>
                        <div class="relative group">
                            <i data-lucide="shield-check" class="absolute left-4 top-1/2 -translate-y-1/2 w-5 h-5 text-gray-600 transition-colors group-focus-within:text-primary"></i>
                            <input type="password" id="confirm_password" name="confirm_password" required placeholder="Confirm password" minlength="6"
                                   class="w-full bg-white/5 border border-white/10 rounded-2xl py-4 pl-12 pr-4 text-white placeholder:text-gray-700 outline-none focus:border-primary/50 transition-all">
                        </div>
                    </div>

                        <button type="submit" class="w-full bg-primary text-secondary py-5 rounded-2xl font-black uppercase tracking-widest hover:bg-yellow-400 transition-all shadow-xl shadow-primary/20 mt-4">
                            Update Password
                        </button>
                </form>
            <?php endif; ?>
        </div>
    </div>
</main>

<?php require_once 'footer.php'; ?>
