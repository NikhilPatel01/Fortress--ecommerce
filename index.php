<?php
require_once 'db.php';

$page_title = "Defend Your Style";

// Fetch featured products using PDO
$featured_products = [];
if ($db_connected) {
    try {
        $has_reviews = $pdo->query("SHOW TABLES LIKE 'reviews'")->rowCount() > 0;
        if ($has_reviews) {
            $stmt = $pdo->query("SELECT p.*, (SELECT AVG(rating) FROM reviews WHERE product_id = p.id) as avg_rating FROM products p ORDER BY avg_rating DESC LIMIT 8");
        } else {
            $stmt = $pdo->query("SELECT * FROM products ORDER BY id DESC LIMIT 8");
        }
        $featured_products = $stmt->fetchAll();
    } catch (PDOException $e) {
        $featured_products = [];
    }
}

// Fetch categories
$categories = [];
if ($db_connected) {
    try {
        $stmt = $pdo->query("SELECT * FROM categories LIMIT 4");
        $categories = $stmt->fetchAll();
    } catch (PDOException $e) {
        $categories = [];
    }
}

// Fallback data if DB is empty or not connected
if (empty($featured_products)) {
    $featured_products = [
        ['id' => 1, 'name' => 'Quantum X Pro Smartphone', 'price' => '899.99', 'image_url' => 'https://images.unsplash.com/photo-1616410011236-7a42121dd981?fm=jpg&q=60&w=3000&auto=format&fit=crop&ixlib=rb-4.1.0&ixid=M3wxMjA3fDB8MHxzZWFyY2h8NHx8bW9iaWxlJTIwcGhvbmVzfGVufDB8fDB8fHww'],
        ['id' => 2, 'name' => 'Aura Noise-Canceling Headphones', 'price' => '249.50', 'image_url' => 'https://images.unsplash.com/photo-1505740420928-5e560c06d30e?w=600&q=80', 'description' => 'Immerse yourself in crystal-clear audio.'],
        ['id' => 3, 'name' => 'Urban Explorer Jacket', 'price' => '129.00', 'image_url' => 'https://images.unsplash.com/photo-1551028719-0c1bd4141bd4?w=600&q=80', 'description' => 'Stay warm and stylish in any weather.'],
        ['id' => 8, 'name' => 'Ergonomic Office Chair', 'price' => '299.00', 'image_url' => 'https://images.unsplash.com/photo-1505843490538-5133c6c7d0e1?w=600&q=80', 'description' => 'Support your posture during long work hours.'],
    ];
}

require_once 'header.php';
?>

<main>
    <!-- Hero Section -->
    <section class="relative h-[85vh] overflow-hidden">
        <div class="absolute inset-0">
            <img src="https://images.unsplash.com/photo-1555529669-e69e7aa0ba9a?q=80&w=2070&auto=format&fit=crop"
                class="w-full h-full object-cover" alt="Hero Background">
            <div class="absolute inset-0 bg-gradient-to-r from-surface via-surface/80 to-transparent"></div>
        </div>

        <div class="relative h-full max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 flex flex-col justify-center">
            <div class="max-w-2xl space-y-8">
                <div
                    class="inline-flex items-center gap-2 px-4 py-1 rounded-full bg-primary/10 border border-primary/20 text-primary text-sm font-semibold tracking-wide uppercase animate-pulse">
                    <i data-lucide="sparkles" class="w-4 h-4"></i>
                    New Collection 2026
                </div>
                <h1 class="text-6xl md:text-8xl font-extrabold tracking-tight text-white leading-[1.1]">
                    Defend Your <span class="text-primary italic">Style.</span>
                </h1>
                <p class="text-xl text-gray-400 max-w-lg leading-relaxed">
                    Discover our premium collection of top-tier electronics, fashion, and lifestyle essentials.
                    Unbeatable quality meets striking design.
                </p>
                <div class="flex flex-wrap gap-4 pt-4">
                    <a href="shop.php"
                        class="px-8 py-4 bg-primary text-secondary font-bold rounded-2xl hover:bg-yellow-400 hover:scale-105 transition-all text-lg shadow-xl shadow-primary/20">
                        Shop Now
                    </a>
                    <a href="categories.php"
                        class="px-8 py-4 bg-white/5 text-white font-bold rounded-2xl border border-white/10 hover:bg-white/10 transition-all text-lg">
                        Explore Categories
                    </a>
                </div>
            </div>
        </div>

        <!-- Hero Stats -->
        <div class="absolute bottom-12 right-12 hidden xl:block">
            <div class="flex gap-12">
                <div>
                    <div class="text-4xl font-extrabold text-white">50k+</div>
                    <div class="text-sm text-gray-500 uppercase tracking-widest mt-1">Happy Customers</div>
                </div>
                <div>
                    <div class="text-4xl font-extrabold text-white">100%</div>
                    <div class="text-sm text-gray-500 uppercase tracking-widest mt-1">Secure Shipping</div>
                </div>
            </div>
        </div>
    </section>

    <!-- Categories Grid -->
    <section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-24">
        <div class="flex flex-col md:flex-row justify-between items-end mb-12 gap-6">
            <div class="space-y-4">
                <h2 class="text-4xl md:text-5xl font-bold text-white tracking-tight">Shop by Category</h2>
                <div class="w-20 h-1.5 bg-primary rounded-full"></div>
            </div>
            <a href="categories.php"
                class="group flex items-center gap-2 text-primary font-bold hover:text-yellow-400 transition-colors uppercase tracking-widest text-sm">
                View All Categories
                <i data-lucide="arrow-right" class="w-4 h-4 group-hover:translate-x-2 transition-transform"></i>
            </a>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-8">
            <?php foreach ($categories as $cat): ?>
                <a href="shop.php?category_id=<?= $cat['id'] ?>"
                    class="group block relative aspect-[4/5] rounded-3xl overflow-hidden shadow-2xl transition-all duration-500 hover:-translate-y-2">
                    <img src="<?= get_image_path($cat['image_url']) ?>" alt="<?= xss_clean($cat['name']) ?>"
                        class="w-full h-full object-cover transition-all duration-700 group-hover:scale-110">
                    <div
                        class="absolute inset-0 bg-gradient-to-t from-surface to-transparent transition-opacity group-hover:opacity-60">
                    </div>
                    <div class="absolute bottom-8 left-8 right-8">
                        <h3 class="text-2xl font-bold text-white mb-2">
                            <?= xss_clean($cat['name']) ?>
                        </h3>
                        <p class="text-gray-400 text-sm group-hover:text-primary transition-colors">Explore Collection
                            &rarr;</p>
                    </div>
                </a>
            <?php endforeach; ?>
        </div>
    </section>



    <!-- Why Choose Us -->
    <section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-24">
        <div class="grid grid-cols-1 md:grid-cols-3 gap-12 text-center md:text-left">
            <div class="space-y-4">
                <div
                    class="w-16 h-16 rounded-2xl bg-primary/10 border border-primary/20 flex items-center justify-center text-primary mx-auto md:mx-0">
                    <i data-lucide="truck" class="w-8 h-8"></i>
                </div>
                <h3 class="text-xl font-bold text-white">Free Shipping</h3>
                <p class="text-gray-400 text-sm">Complimentary delivery on all premium orders above ₹50,000.</p>
            </div>
            <div class="space-y-4">
                <div
                    class="w-16 h-16 rounded-2xl bg-primary/10 border border-primary/20 flex items-center justify-center text-primary mx-auto md:mx-0">
                    <i data-lucide="shield-check" class="w-8 h-8"></i>
                </div>
                <h3 class="text-xl font-bold text-white">Safe & Encrypted</h3>
                <p class="text-gray-400 text-sm">Every transaction is fortified with secure industry-standard encryption.</p>
            </div>
            <div class="space-y-4">
                <div
                    class="w-16 h-16 rounded-2xl bg-primary/10 border border-primary/20 flex items-center justify-center text-primary mx-auto md:mx-0">
                    <i data-lucide="headphones" class="w-8 h-8"></i>
                </div>
                <h3 class="text-xl font-bold text-white">Direct Support</h3>
                <p class="text-gray-400 text-sm">Our support team is standing by 24/7 to assist with your order inquiries.
                </p>
            </div>
        </div>
    </section>
</main>

<?php require_once 'footer.php'; ?>