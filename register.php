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
        $first_name = trim($_POST['first_name']);
        $last_name = trim($_POST['last_name']);
        $email = trim($_POST['email']);
        $password = $_POST['password'];
        $confirm_password = $_POST['confirm_password'];

        if (empty($first_name) || empty($last_name) || empty($email) || empty($password)) {
            $error = "All fields are required.";
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = "Please enter a valid email address.";
        } elseif ($password !== $confirm_password) {
            $error = "Passwords do not match.";
        } elseif (strlen($password) < 6) {
            $error = "Password must be at least 6 characters.";
        } else {
            try {
                // Check if email exists
                $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
                $stmt->execute([$email]);
                if ($stmt->fetch()) {
                    $error = "This email is already registered.";
                } else {
                    // Insert new user
                    $hash = password_hash($password, PASSWORD_DEFAULT);
                    $token = bin2hex(random_bytes(32));
                    
                    $stmt = $pdo->prepare("INSERT INTO users (first_name, last_name, email, password_hash, role, verification_token, is_verified) VALUES (?, ?, ?, ?, 'customer', ?, 0)");
                    
                    if ($stmt->execute([$first_name, $last_name, $email, $hash, $token])) {
                        $new_user_id = $pdo->lastInsertId();
                        
                        // Send Verification Email quietly in background
                        Mailer::sendVerification($email, $first_name, $token);
                        
                        // Automatically authenticate new user
                        session_regenerate_id(true);
                        $_SESSION['user_id'] = $new_user_id;
                        $_SESSION['first_name'] = $first_name;
                        $_SESSION['last_name'] = $last_name;
                        $_SESSION['role'] = 'customer';
                        $_SESSION['profile_pic'] = null;
                        
                        header("Location: index.php");
                        exit;
                    } else {
                        $error = "Registration failed. Please try again.";
                    }
                }
            } catch (PDOException $e) {
                $error = "A database error occurred. Please try again later.";
            }
        }
    }
}

$page_title = "Sign Up";
require_once 'header.php';
?>

<main class="min-h-[90vh] flex items-center justify-center px-4 py-20 relative overflow-hidden">
    <!-- Abstract Background -->
    <div class="absolute top-1/4 right-1/4 w-96 h-96 bg-primary/10 rounded-full blur-[120px]"></div>
    <div class="absolute bottom-1/4 left-1/4 w-96 h-96 bg-primary/20 rounded-full blur-[120px]"></div>

    <div class="w-full max-w-xl relative">
        <div class="glass border border-white/5 rounded-[40px] p-10 shadow-2xl backdrop-blur-3xl">
            <div class="text-center space-y-4 mb-10">
                <div class="inline-flex items-center justify-center w-16 h-16 rounded-3xl bg-primary/10 border border-primary/20 text-primary mb-2">
                    <i data-lucide="user-plus" class="w-8 h-8"></i>
                </div>
                <h2 class="text-4xl font-extrabold text-white tracking-tight">Create Account</h2>
                <p class="text-gray-400 text-sm">Join our community today</p>
            </div>

            <?php if ($error): ?>
                <div class="bg-red-500/10 border border-red-500/20 rounded-2xl p-4 mb-8 flex items-center gap-3 text-red-400 text-sm animate-shake">
                    <i data-lucide="alert-circle" class="w-5 h-5 flex-shrink-0"></i>
                    <span><?= xss_clean($error) ?></span>
                </div>
            <?php endif; ?>

            <?php if (isset($success_msg)): ?>
                <div class="bg-green-500/10 border border-green-500/20 rounded-2xl p-4 mb-8 flex items-center gap-3 text-green-400 text-sm animate-fade-in">
                    <i data-lucide="check-circle" class="w-5 h-5 flex-shrink-0"></i>
                    <span><?= xss_clean($success_msg) ?></span>
                </div>
                <!-- Hide form on success -->
                <style>form { display: none; }</style>
                <div class="text-center">
                    <a href="login.php" class="inline-flex items-center gap-3 bg-primary text-secondary px-8 py-4 rounded-2xl font-black uppercase tracking-widest hover:bg-yellow-400 transition-all shadow-xl shadow-primary/20">
                        Go to Login
                        <i data-lucide="arrow-right" class="w-5 h-5"></i>
                    </a>
                </div>
            <?php else: ?>

            <form method="POST" action="" class="space-y-6">
                <!-- CSRF -->
                <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">

                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div class="space-y-2">
                        <label for="first_name" class="text-xs font-bold text-gray-500 uppercase tracking-widest ml-2">First Name</label>
                        <input type="text" id="first_name" name="first_name" required placeholder="First Name"
                               value="<?= isset($_POST['first_name']) ? xss_clean($_POST['first_name']) : '' ?>"
                               class="w-full bg-white/5 border border-white/10 rounded-2xl py-4 px-6 text-white placeholder:text-gray-700 outline-none focus:border-primary/50 transition-all">
                    </div>
                    <div class="space-y-2">
                        <label for="last_name" class="text-xs font-bold text-gray-500 uppercase tracking-widest ml-2">Last Name</label>
                        <input type="text" id="last_name" name="last_name" required placeholder="Last Name"
                               value="<?= isset($_POST['last_name']) ? xss_clean($_POST['last_name']) : '' ?>"
                               class="w-full bg-white/5 border border-white/10 rounded-2xl py-4 px-6 text-white placeholder:text-gray-700 outline-none focus:border-primary/50 transition-all">
                    </div>
                </div>

                <div class="space-y-2">
                    <label for="email" class="text-xs font-bold text-gray-500 uppercase tracking-widest ml-2">Email Address</label>
                    <div class="relative group">
                        <i data-lucide="mail" class="absolute left-4 top-1/2 -translate-y-1/2 w-5 h-5 text-gray-600 transition-colors group-focus-within:text-primary"></i>
                        <input type="email" id="email" name="email" required placeholder="Enter your email"
                               value="<?= isset($_POST['email']) ? xss_clean($_POST['email']) : '' ?>"
                               class="w-full bg-white/5 border border-white/10 rounded-2xl py-4 pl-12 pr-4 text-white placeholder:text-gray-700 outline-none focus:border-primary/50 transition-all">
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div class="space-y-2">
                        <label for="password" class="text-xs font-bold text-gray-500 uppercase tracking-widest ml-2">Password</label>
                        <div class="relative group">
                            <i data-lucide="lock" class="absolute left-4 top-1/2 -translate-y-1/2 w-5 h-5 text-gray-600 transition-colors group-focus-within:text-primary"></i>
                            <input type="password" id="password" name="password" required placeholder="Enter password" minlength="6"
                                   class="w-full bg-white/5 border border-white/10 rounded-2xl py-4 pl-12 pr-4 text-white placeholder:text-gray-700 outline-none focus:border-primary/50 transition-all">
                        </div>
                    </div>
                    <div class="space-y-2">
                        <label for="confirm_password" class="text-xs font-bold text-gray-500 uppercase tracking-widest ml-2">Confirm</label>
                        <div class="relative group">
                            <i data-lucide="shield-check" class="absolute left-4 top-1/2 -translate-y-1/2 w-5 h-5 text-gray-600 transition-colors group-focus-within:text-primary"></i>
                            <input type="password" id="confirm_password" name="confirm_password" required placeholder="Confirm password" minlength="6"
                                   class="w-full bg-white/5 border border-white/10 rounded-2xl py-4 pl-12 pr-4 text-white placeholder:text-gray-700 outline-none focus:border-primary/50 transition-all">
                        </div>
                    </div>
                </div>

                <button type="submit" class="w-full bg-primary text-secondary py-5 rounded-2xl font-black uppercase tracking-widest hover:bg-yellow-400 hover:scale-[1.02] active:scale-[0.98] transition-all shadow-xl shadow-primary/20 mt-4">
                    Create Account
                </button>
            </form>
            <?php endif; ?>

            <div class="mt-8 pt-8 border-t border-white/5 text-center">
                <p class="text-gray-500 text-sm">
                    Already part of the fortress? 
                    <a href="login.php" class="text-primary font-bold hover:underline ml-1">Sign In</a>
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
