<?php
require_once 'db.php';

$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$category_id = isset($_GET['category_id']) ? (int)$_GET['category_id'] : 0;
$min_price = isset($_GET['min_price']) ? (float)$_GET['min_price'] : 0;
$max_price = isset($_GET['max_price']) ? (float)$_GET['max_price'] : 0;
$min_rating = isset($_GET['min_rating']) ? (int)$_GET['min_rating'] : 0;

$query = "SELECT p.*, c.name as category_name, 
          (SELECT AVG(rating) FROM reviews WHERE product_id = p.id) as avg_rating,
          (SELECT COUNT(*) FROM reviews WHERE product_id = p.id) as review_count
          FROM products p 
          JOIN categories c ON p.category_id = c.id 
          WHERE 1=1";
$params = [];

if ($search !== '') {
    $query .= " AND (p.name LIKE ? OR p.description LIKE ?)";
    $searchParam = "%{$search}%";
    $params[] = $searchParam;
    $params[] = $searchParam;
}

if ($category_id > 0) {
    $query .= " AND p.category_id = ?";
    $params[] = $category_id;
}

if ($min_price > 0) {
    $query .= " AND p.price >= ?";
    $params[] = $min_price;
}

if ($max_price > 0) {
    $query .= " AND p.price <= ?";
    $params[] = $max_price;
}

if ($min_rating > 0) {
    $query .= " HAVING avg_rating >= ?";
    $params[] = $min_rating;
}

$query .= " ORDER BY p.id DESC";

try {
    $stmt = $pdo->prepare($query);
    $stmt->execute($params);
    $products = $stmt->fetchAll();

    // Categories list for sidebar
    $categories = $pdo->query("SELECT * FROM categories ORDER BY name ASC")->fetchAll();
} catch (PDOException $e) {
    $products = [];
    $categories = [];
}

$page_title = "Shop Our Collection";
require_once 'header.php';
?>

<main class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
    <div class="flex flex-col lg:flex-row gap-12">
        
        <!-- Sidebar Filters -->
        <aside class="w-full lg:w-64 space-y-10">
            <div>
                <h3 class="text-sm font-black text-white uppercase tracking-[0.2em] mb-6 flex items-center gap-2">
                    <i data-lucide="layout-grid" class="w-4 h-4 text-primary"></i>
                    Categories
                </h3>
                <div class="space-y-1">
                    <a href="shop.php<?= $search ? '?search='.urlencode($search) : '' ?>" 
                       class="flex items-center justify-between px-4 py-3 rounded-2xl transition-all group <?= ($category_id == 0) ? 'bg-primary text-secondary font-bold' : 'text-gray-400 hover:bg-white/5 hover:text-white' ?>">
                        All Products
                        <i data-lucide="chevron-right" class="w-4 h-4 group-hover:translate-x-1 transition-transform"></i>
                    </a>
                    <?php foreach($categories as $cat): ?>
                        <a href="shop.php?category_id=<?= $cat['id'] ?><?= $search ? '&search='.urlencode($search) : '' ?>" 
                           class="flex items-center justify-between px-4 py-3 rounded-2xl transition-all group <?= ($category_id == $cat['id']) ? 'bg-primary text-secondary font-bold' : 'text-gray-400 hover:bg-white/5 hover:text-white' ?>">
                            <?= xss_clean($cat['name']) ?>
                            <i data-lucide="chevron-right" class="w-4 h-4 group-hover:translate-x-1 transition-transform"></i>
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>

            <div>
                <h3 class="text-sm font-black text-white uppercase tracking-[0.2em] mb-6 flex items-center gap-2">
                    <i data-lucide="sliders" class="w-4 h-4 text-primary"></i>
                    Price Filter
                </h3>
                <form action="shop.php" method="GET" class="space-y-4">
                    <?php if($category_id) echo '<input type="hidden" name="category_id" value="'.$category_id.'">'; ?>
                    <div class="grid grid-cols-2 gap-2">
                        <input type="number" name="min_price" placeholder="Min" value="<?= $min_price ?: '' ?>" class="bg-white/5 border border-white/10 rounded-xl px-3 py-2 text-xs text-white outline-none focus:border-primary/50">
                        <input type="number" name="max_price" placeholder="Max" value="<?= $max_price ?: '' ?>" class="bg-white/5 border border-white/10 rounded-xl px-3 py-2 text-xs text-white outline-none focus:border-primary/50">
                    </div>
                    <button type="submit" class="w-full py-2 bg-white/5 border border-white/10 rounded-xl text-[10px] font-black uppercase tracking-widest text-gray-400 hover:bg-primary hover:text-secondary transition-all">Apply Filter</button>
                </form>
            </div>

            <div>
                <h3 class="text-sm font-black text-white uppercase tracking-[0.2em] mb-6 flex items-center gap-2">
                    <i data-lucide="star" class="w-4 h-4 text-primary"></i>
                    Min. Rating
                </h3>
                <div class="space-y-1">
                    <?php for($i=5; $i>=1; $i--): ?>
                        <a href="shop.php?min_rating=<?= $i ?><?= $category_id ? '&category_id='.$category_id : '' ?><?= $search ? '&search='.urlencode($search) : '' ?>" 
                           class="flex items-center gap-2 px-4 py-2 rounded-xl text-xs transition-all <?= ($min_rating == $i) ? 'bg-primary text-secondary font-bold' : 'text-gray-400 hover:bg-white/5 hover:text-white' ?>">
                            <div class="flex text-primary">
                                <?php for($j=0; $j<$i; $j++) echo '<i data-lucide="star" class="w-3 h-3 fill-current"></i>'; ?>
                            </div>
                            & Up
                        </a>
                    <?php endfor; ?>
                </div>
            </div>

            <div class="p-8 rounded-[32px] bg-gradient-to-br from-primary/20 to-transparent border border-primary/10 relative overflow-hidden group">
                <div class="absolute top-0 right-0 w-24 h-24 bg-primary/10 rounded-full -translate-y-12 translate-x-12 blur-2xl group-hover:scale-150 transition-transform duration-700"></div>
                <h4 class="text-lg font-bold text-white mb-2 relative z-10">Limited Offer</h4>
                <p class="text-xs text-gray-400 mb-6 relative z-10">Get 20% off on your first premium purchase.</p>
                <button class="w-full py-3 bg-white text-secondary text-xs font-black uppercase tracking-widest rounded-xl hover:bg-primary transition-colors relative z-10">
                    Claim Discount
                </button>
            </div>
        </aside>

        <!-- Main Product Grid -->
        <div class="flex-1">
            <div class="flex flex-col md:flex-row justify-between items-center mb-8 gap-4">
                <h2 class="text-2xl font-bold text-white tracking-tight">
                    <?php if($search): ?>
                        Results for "<span class="text-primary"><?= xss_clean($search) ?></span>"
                    <?php elseif($category_id > 0): ?>
                        <?php
                            $catName = "Collection";
                            foreach($categories as $c) { if ($c['id'] == $category_id) { $catName = $c['name']; break; } }
                            echo xss_clean($catName);
                        ?>
                    <?php else: ?>
                        Premium Collection
                    <?php endif; ?>
                </h2>
                <div class="flex items-center gap-4 text-sm font-medium text-gray-500 bg-white/5 px-4 py-2 rounded-full border border-white/5">
                    <span class="text-white"><?= count($products) ?></span> products found
                </div>
            </div>

            <?php if(empty($products)): ?>
                <div class="py-24 text-center glass border border-white/5 rounded-[40px] animate-fade-in">
                    <div class="w-20 h-20 bg-white/5 rounded-full flex items-center justify-center mx-auto mb-6">
                        <i data-lucide="search-x" class="w-10 h-10 text-gray-600"></i>
                    </div>
                    <h3 class="text-2xl font-bold text-white mb-2">No matches found</h3>
                    <p class="text-gray-500 mb-8">Try adjusting your search or category filters.</p>
                    <a href="shop.php" class="inline-flex items-center gap-2 bg-primary text-secondary px-8 py-3 rounded-xl font-bold hover:bg-yellow-400 transition-all">
                        Reset Filters
                        <i data-lucide="refresh-cw" class="w-4 h-4"></i>
                    </a>
                </div>
            <?php else: ?>
                <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-3 gap-8">
                    <?php foreach($products as $product): ?>
                    <div class="group flex flex-col glass border border-white/5 rounded-[32px] p-4 transition-all duration-300 hover:border-primary/30 hover:shadow-2xl hover:shadow-primary/5">
                        <div class="relative aspect-square rounded-2xl overflow-hidden mb-6 bg-surface">
                            <?php if($product['is_featured']): ?>
                                <span class="absolute top-4 left-4 z-10 px-3 py-1 rounded-full bg-primary text-secondary text-[10px] font-black uppercase tracking-widest">
                                    Featured
                                </span>
                            <?php endif; ?>
                            <img src="<?= get_image_path($product['image_url']) ?>" alt="<?= xss_clean($product['name']) ?>" 
                                 class="w-full h-full object-cover transition-all duration-700 group-hover:scale-110">
                            
                            <div class="absolute inset-0 bg-secondary/20 group-hover:bg-transparent transition-colors"></div>
                            
                            <!-- Quick View Overlay -->
                            <div class="absolute inset-0 flex items-center justify-center gap-2 opacity-0 group-hover:opacity-100 transition-opacity bg-secondary/40 backdrop-blur-[2px]">
                                <a href="product.php?id=<?= $product['id'] ?>" class="bg-white text-secondary px-6 py-3 rounded-xl font-bold flex items-center gap-2 hover:bg-primary transition-all shadow-2xl scale-90 group-hover:scale-100 duration-300">
                                    <i data-lucide="eye" class="w-4 h-4"></i> View Details
                                </a>
                                <a href="cart.php?action=add&id=<?= $product['id'] ?>" class="bg-primary text-secondary p-3 rounded-xl font-bold hover:bg-yellow-400 transition-all shadow-2xl scale-90 group-hover:scale-100 duration-300">
                                    <i data-lucide="shopping-cart" class="w-5 h-5"></i>
                                </a>
                            </div>
                        </div>
                        
                        <div class="px-2 space-y-4">
                            <div class="space-y-1">
                                <span class="text-[10px] font-black text-primary uppercase tracking-[0.2em]"><?= xss_clean($product['category_name']) ?></span>
                                <div class="flex items-center gap-2">
                                    <div class="flex text-primary">
                                        <?php 
                                            $stars = round($product['avg_rating'] ?: 0);
                                            for($i=1; $i<=5; $i++) {
                                                echo '<i data-lucide="star" class="w-3 h-3 '.($i<=$stars ? 'fill-current' : 'text-gray-600').'"></i>';
                                            }
                                        ?>
                                    </div>
                                    <span class="text-[10px] text-gray-500 font-bold">(<?= $product['review_count'] ?>)</span>
                                </div>
                                <a href="product.php?id=<?= $product['id'] ?>" class="block text-lg font-bold text-white group-hover:text-primary transition-colors line-clamp-1 italic">
                                    <?= xss_clean($product['name']) ?>
                                </a>
                            </div>
                            <div class="flex items-center justify-between pt-2">
                                <span class="text-2xl font-black text-white"><?= format_price($product['price']) ?></span>
                                <div class="flex items-center gap-1.5 px-3 py-1 bg-white/5 rounded-lg border border-white/5 shadow-inner">
                                    <i data-lucide="package" class="w-3.5 h-3.5 text-gray-500"></i>
                                    <span class="text-xs text-gray-400 font-bold"><?= $product['stock_quantity'] ?></span>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

    </div>
</main>

<?php require_once 'footer.php'; ?>
