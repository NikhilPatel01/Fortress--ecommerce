<?php
require_once 'db.php';

require_login(); // Security check

$user_id = $_SESSION['user_id'];
$success = '';
$error = '';
$csrf_token = generate_csrf_token();

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // CSRF Check
    if (!isset($_POST['csrf_token']) || !verify_csrf_token($_POST['csrf_token'])) {
        $error = "Security validation failed.";
    } else {
        $first_name = trim($_POST['first_name']);
        $last_name = trim($_POST['last_name']);
        
        $profile_pic = $_SESSION['profile_pic']; // default to current
        
        // Handle file upload
        if (isset($_FILES['profile_pic_file']) && $_FILES['profile_pic_file']['error'] == 0) {
            $uploaded_path = upload_image($_FILES['profile_pic_file']);
            if ($uploaded_path) {
                $profile_pic = $uploaded_path;
            } else {
                $error = "Failed to upload image. Ensure it's a valid JPG/PNG under 5MB.";
            }
        }
        
        if (empty($error)) {
            try {
                $stmt = $pdo->prepare("UPDATE users SET first_name=?, last_name=?, profile_pic=? WHERE id=?");
                if ($stmt->execute([$first_name, $last_name, $profile_pic, $user_id])) {
                    $_SESSION['first_name'] = $first_name;
                    $_SESSION['last_name'] = $last_name;
                    $_SESSION['profile_pic'] = $profile_pic;
                    $success = "Profile updated successfully!";
                    
                    // Regenerate CSRF for next action
                    $csrf_token = generate_csrf_token();
                } else {
                    $error = "Failed to update profile.";
                }
            } catch (PDOException $e) {
                $error = "Database Error: " . $e->getMessage();
            }
        }
    }
}

// Fetch latest user details
try {
    $stmt = $pdo->prepare("SELECT email, created_at, role FROM users WHERE id = ?");
    $stmt->execute([$user_id]);
    $user_info = $stmt->fetch();
} catch (PDOException $e) {
    // Handle error
}

$page_title = "Account Overview";
require_once 'header.php';
?>

<main class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-20 relative overflow-hidden">
    <!-- Background Accents -->
    <div class="absolute top-0 right-0 w-64 h-64 bg-primary/10 rounded-full blur-[100px] -z-10"></div>
    <div class="absolute bottom-0 left-0 w-64 h-64 bg-primary/5 rounded-full blur-[80px] -z-10"></div>

    <div class="glass border border-white/5 rounded-[40px] overflow-hidden shadow-2xl">
        <!-- Profile Header/Banner -->
        <div class="h-32 bg-gradient-to-r from-primary/20 via-surface to-primary/10 border-b border-white/5 relative">
             <div class="absolute -bottom-16 left-10">
                <div class="relative group">
                    <?php if($_SESSION['profile_pic']): ?>
                        <img src="<?= xss_clean($_SESSION['profile_pic']) ?>" alt="PFP" id="pfp-preview" 
                             class="w-32 h-32 rounded-3xl object-cover border-4 border-surface shadow-2xl bg-surface">
                    <?php else: ?>
                        <div id="pfp-preview" class="w-32 h-32 rounded-3xl bg-primary text-secondary flex items-center justify-center text-5xl font-black border-4 border-surface shadow-2xl">
                            <?= strtoupper(substr($_SESSION['first_name'], 0, 1)) ?>
                        </div>
                    <?php endif; ?>
                    
                    <label for="profile_pic_file" class="absolute inset-0 bg-black/40 rounded-3xl opacity-0 group-hover:opacity-100 transition-opacity flex items-center justify-center cursor-pointer backdrop-blur-[2px]">
                        <i data-lucide="camera" class="w-8 h-8 text-white"></i>
                    </label>
                </div>
             </div>
        </div>

        <div class="p-10 pt-20">
            <div class="flex justify-between items-start mb-10">
                <div>
                    <h2 class="text-3xl font-black text-white tracking-tight uppercase">User Profile</h2>
                    <p class="text-gray-500 text-sm mt-1">Manage your account details and status</p>
                </div>
                <div class="bg-primary/10 border border-primary/20 px-4 py-1.5 rounded-full text-[10px] font-black text-primary uppercase tracking-widest flex items-center gap-2">
                    <span class="w-2 h-2 rounded-full bg-primary animate-pulse"></span>
                    <?= xss_clean($user_info['role']) ?> account
                </div>
            </div>

            <?php if ($success): ?>
                <div class="bg-green-500/10 border border-green-500/20 text-green-400 p-4 rounded-2xl mb-8 flex items-center gap-3">
                    <i data-lucide="check-circle" class="w-5 h-5"></i> <?= xss_clean($success) ?>
                </div>
            <?php endif; ?>

            <?php if ($error): ?>
                <div class="bg-red-500/10 border border-red-500/20 text-red-400 p-4 rounded-2xl mb-8 flex items-center gap-3">
                    <i data-lucide="alert-circle" class="w-5 h-5"></i> <?= xss_clean($error) ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="" enctype="multipart/form-data" class="space-y-8">
                <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">
                <input type="file" id="profile_pic_file" name="profile_pic_file" accept=".jpg,.jpeg,.png,.gif,.webp" class="hidden" onchange="previewImage(this)">

                <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
                    <div class="space-y-2">
                        <label for="first_name" class="text-xs font-black text-gray-500 uppercase tracking-widest ml-2">First Name</label>
                        <input type="text" id="first_name" name="first_name" required value="<?= xss_clean($_SESSION['first_name']) ?>"
                               class="w-full bg-white/5 border border-white/10 rounded-2xl py-4 px-6 text-white outline-none focus:border-primary/50 transition-all">
                    </div>
                    <div class="space-y-2">
                        <label for="last_name" class="text-xs font-black text-gray-500 uppercase tracking-widest ml-2">Last Name</label>
                        <input type="text" id="last_name" name="last_name" required value="<?= xss_clean($_SESSION['last_name']) ?>"
                               class="w-full bg-white/5 border border-white/10 rounded-2xl py-4 px-6 text-white outline-none focus:border-primary/50 transition-all">
                    </div>
                </div>

                <div class="space-y-2">
                    <label class="text-xs font-black text-gray-500 uppercase tracking-widest ml-2">Email Address</label>
                    <div class="relative">
                        <i data-lucide="mail" class="absolute left-4 top-1/2 -translate-y-1/2 w-5 h-5 text-gray-700"></i>
                        <input type="email" value="<?= xss_clean($user_info['email']) ?>" disabled
                               class="w-full bg-white/5 border border-white/5 rounded-2xl py-4 pl-12 pr-4 text-gray-600 cursor-not-allowed">
                    </div>
                    <p class="text-[10px] text-gray-600 ml-4 italic">* Verified email cannot be changed</p>
                </div>

                <div class="flex items-center justify-between pt-6 border-t border-white/5 mt-10">
                    <div class="text-sm text-gray-500">
                        Member since <span class="text-white font-bold tracking-tight"><?= date('M d, Y', strtotime($user_info['created_at'])) ?></span>
                    </div>
                    <button type="submit" class="bg-primary text-secondary px-10 py-4 rounded-2xl font-black uppercase tracking-widest hover:bg-yellow-400 hover:scale-105 transition-all shadow-xl shadow-primary/20">
                        Update Profile
                    </button>
                </div>
            </form>
        </div>
    </div>
</main>

<script>
    function previewImage(input) {
        if (input.files && input.files[0]) {
            const reader = new FileReader();
            reader.onload = function(e) {
                const preview = document.getElementById('pfp-preview');
                if (preview.tagName === 'IMG') {
                    preview.src = e.target.result;
                } else {
                    const img = document.createElement('img');
                    img.src = e.target.result;
                    img.className = 'w-32 h-32 rounded-3xl object-cover border-4 border-surface shadow-2xl bg-surface';
                    img.id = 'pfp-preview';
                    preview.parentNode.replaceChild(img, preview);
                }
            }
            reader.readAsDataURL(input.files[0]);
        }
    }
</script>

<?php require_once 'footer.php'; ?>
