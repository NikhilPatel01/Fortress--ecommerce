<?php
require_once 'db.php';

if (isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit;
}

$error = '';
$csrf_token = generate_csrf_token();

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // CSRF Check
    if (!isset($_POST['csrf_token']) || !verify_csrf_token($_POST['csrf_token'])) {
        $error = "Security validation failed. Please refresh and try again.";
    } else {
        $email = trim($_POST['email']);
        $password = $_POST['password'];

        if (empty($email) || empty($password)) {
            $error = "Please enter both email and password.";
        } else {
            try {
                $stmt = $pdo->prepare("SELECT id, first_name, last_name, password_hash, profile_pic, role, is_verified FROM users WHERE email = ?");
                $stmt->execute([$email]);
                $user = $stmt->fetch();

                $isAuthenticated = false;
                
                if ($user) {
                    // Check if password matches hashed password
                    if (password_verify($password, $user['password_hash'])) {
                        $isAuthenticated = true;
                    } 
                    // Fallback: Check if password matches plain text (for old accounts)
                    elseif ($password === $user['password_hash']) {
                        $isAuthenticated = true;
                        
                        // Auto-upgrade string to a secure hash
                        $newHash = password_hash($password, PASSWORD_DEFAULT);
                        $updateStmt = $pdo->prepare("UPDATE users SET password_hash = ? WHERE id = ?");
                        $updateStmt->execute([$newHash, $user['id']]);
                    }
                }

                if ($isAuthenticated) {
                    // Success - Regenerate session ID for security
                    session_regenerate_id(true);
                    
                    $_SESSION['user_id'] = $user['id'];
                    $_SESSION['first_name'] = $user['first_name'];
                    $_SESSION['last_name'] = $user['last_name'];
                    $_SESSION['role'] = $user['role'];
                    $_SESSION['profile_pic'] = $user['profile_pic'];
                    
                    header("Location: index.php");
                    exit;
                } else {
                    $error = "Invalid email or password.";
                }
            } catch (PDOException $e) {
                $error = "A database error occurred. Please try again later.";
            }
        }
    }
}

$page_title = "Login";
require_once 'header.php';
?>

<main class="min-h-[80vh] flex items-center justify-center px-4 py-20 relative overflow-hidden">
    <!-- Abstract Background -->
    <div class="absolute top-1/4 left-1/4 w-96 h-96 bg-primary/10 rounded-full blur-[120px]"></div>
    <div class="absolute bottom-1/4 right-1/4 w-96 h-96 bg-primary/20 rounded-full blur-[120px]"></div>

    <div class="w-full max-w-md relative">
        <div class="glass border border-white/5 rounded-[40px] p-10 shadow-2xl backdrop-blur-3xl">
            <div class="text-center space-y-4 mb-10">
                <div class="inline-flex items-center justify-center w-16 h-16 rounded-3xl bg-primary/10 border border-primary/20 text-primary mb-2">
                    <i data-lucide="shield-check" class="w-8 h-8"></i>
                </div>
                <h2 class="text-4xl font-extrabold text-white tracking-tight">Welcome Back</h2>
                <p class="text-gray-400 text-sm">Access your account at Fortress</p>
            </div>

            <?php if ($error): ?>
                <div class="bg-red-500/10 border border-red-500/20 rounded-2xl p-4 mb-8 flex items-center gap-3 text-red-400 text-sm animate-shake">
                    <i data-lucide="alert-circle" class="w-5 h-5 flex-shrink-0"></i>
                    <span><?= xss_clean($error) ?></span>
                </div>
            <?php endif; ?>

            <form method="POST" action="" class="space-y-6">
                <!-- CSRF -->
                <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">

                <div class="space-y-2">
                    <label for="email" class="text-xs font-bold text-gray-500 uppercase tracking-widest ml-2">Email Address</label>
                    <div class="relative group">
                        <i data-lucide="mail" class="absolute left-4 top-1/2 -translate-y-1/2 w-5 h-5 text-gray-600 transition-colors group-focus-within:text-primary"></i>
                        <input type="email" id="email" name="email" required placeholder="Enter your email"
                               class="w-full bg-white/5 border border-white/10 rounded-2xl py-4 pl-12 pr-4 text-white placeholder:text-gray-700 outline-none focus:border-primary/50 transition-all">
                    </div>
                </div>

                <div class="space-y-2">
                    <div class="flex justify-between items-end px-2">
                        <label for="password" class="text-xs font-bold text-gray-500 uppercase tracking-widest">Password</label>
                        <a href="#" class="text-xs text-primary hover:underline">Forgot?</a>
                    </div>
                    <div class="relative group">
                        <i data-lucide="lock" class="absolute left-4 top-1/2 -translate-y-1/2 w-5 h-5 text-gray-600 transition-colors group-focus-within:text-primary"></i>
                        <input type="password" id="password" name="password" required placeholder="Enter password"
                               class="w-full bg-white/5 border border-white/10 rounded-2xl py-4 pl-12 pr-4 text-white placeholder:text-gray-700 outline-none focus:border-primary/50 transition-all">
                    </div>
                </div>

                <button type="submit" class="w-full bg-primary text-secondary py-5 rounded-2xl font-black uppercase tracking-widest hover:bg-yellow-400 hover:scale-[1.02] active:scale-[0.98] transition-all shadow-xl shadow-primary/20 mt-4">
                    Login
                </button>
            </form>

            <div class="mt-8 pt-8 border-t border-white/5 text-center">
                <p class="text-gray-500 text-sm">
                    Don't have an account yet? 
                    <a href="register.php" class="text-primary font-bold hover:underline ml-1">Sign Up</a>
                </p>
            </div>
        </div>
    </div>
</main>

<style>
    @keyframes shake {
        0%, 100% { transform: translateX(0); }
        25% { transform: translateX(-4px); }
        75% { transform: translateX(4px); }
    }
    .animate-shake { animation: shake 0.4s ease-in-out; }
</style>

<?php require_once 'footer.php'; ?>
