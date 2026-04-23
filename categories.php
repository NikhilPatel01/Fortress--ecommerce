<?php
require_once 'db.php';

// Fetch all categories using PDO
try {
    $stmt = $pdo->query("SELECT * FROM categories ORDER BY name ASC");
    $categories = $stmt->fetchAll();
} catch (PDOException $e) {
    $categories = [];
}

$page_title = "Browse Categories";
require_once 'header.php';
?>

<main class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-20">
    <div class="text-center space-y-4 mb-20">
        <div
            class="inline-flex items-center gap-2 px-4 py-1.5 rounded-full bg-primary/10 border border-primary/20 text-primary text-[10px] font-black tracking-widest uppercase mb-4">
            <i data-lucide="layers" class="w-4 h-4"></i>
            Architectural Structure
        </div>
        <h1 class="text-5xl md:text-7xl font-extrabold text-white tracking-tighter uppercase italic">
            Elite <span class="text-primary italic">Collections</span>
        </h1>
        <p class="text-gray-500 max-w-xl mx-auto text-lg">
            Browse our extensive collection of premium items carefully organized for those who demand precision and
            excellence.
        </p>
        <div class="w-24 h-1.5 bg-primary rounded-full mx-auto mt-8"></div>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-2 gap-12">
        <?php foreach ($categories as $cat): ?>
            <a href="shop.php?category_id=<?= $cat['id'] ?>"
                class="group block relative aspect-[16/10] rounded-[40px] overflow-hidden shadow-2xl transition-all duration-700 hover:-translate-y-2 border border-white/5">
                <img src="<?= xss_clean($cat['image_url']) ?>" alt="<?= xss_clean($cat['name']) ?>"
                    class="w-full h-full object-cover transition-all duration-1000 group-hover:scale-110 grayscale group-hover:grayscale-0">

                <div
                    class="absolute inset-0 bg-gradient-to-t from-surface via-surface/40 to-transparent transition-opacity group-hover:opacity-60">
                </div>

                <div class="absolute bottom-10 left-10 right-10 z-10">
                    <div class="flex flex-col gap-4">
                        <div class="space-y-2">
                            <h3 class="text-4xl font-black text-white italic group-hover:text-primary transition-colors">
                                <?= xss_clean($cat['name']) ?></h3>
                            <p
                                class="text-gray-400 text-sm max-w-md line-clamp-2 opacity-0 group-hover:opacity-100 transform translate-y-4 group-hover:translate-y-0 transition-all duration-500">
                                <?= xss_clean($cat['description']) ?>
                            </p>
                        </div>

                        <div
                            class="inline-flex items-center gap-3 text-primary font-black uppercase tracking-[0.2em] text-xs opacity-0 group-hover:opacity-100 transition-opacity duration-700 delay-100">
                            Explore Collection
                            <i data-lucide="arrow-right"
                                class="w-4 h-4 translate-x-0 group-hover:translate-x-2 transition-transform"></i>
                        </div>
                    </div>
                </div>

                <!-- Decorative Element -->
                <div
                    class="absolute top-10 right-10 w-20 h-20 border-r-2 border-t-2 border-white/10 rounded-tr-3xl transition-all group-hover:border-primary group-hover:scale-110">
                </div>
            </a>
        <?php endforeach; ?>
    </div>

    <!-- Contact CTA -->
    <div
        class="mt-32 p-16 rounded-[60px] bg-white/[0.02] border border-white/5 text-center relative overflow-hidden group">
        <div
            class="absolute top-0 left-1/2 -translate-x-1/2 w-[800px] h-[400px] bg-primary/5 rounded-full blur-[120px] -z-10">
        </div>
        <h2 class="text-3xl font-black text-white mb-6 uppercase tracking-tighter italic">Don't see what you're looking
            for?</h2>
        <p class="text-gray-500 mb-10 max-w-lg mx-auto">Our procurement team can source specific high-end items tailored
            to your strategic requirements.</p>
        <a href="contact.php"
            class="inline-flex items-center gap-3 bg-white text-secondary px-10 py-4 rounded-2xl font-black uppercase tracking-widest hover:bg-primary transition-all shadow-2xl">
            Request Custom Sourcing
            <i data-lucide="mail" class="w-5 h-5"></i>
        </a>
    </div>
</main>

<?php require_once 'footer.php'; ?>