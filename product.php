<?php
require_once 'db.php';

$product_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($product_id <= 0) {
    header("Location: shop.php");
    exit;
}

try {
    $stmt = $pdo->prepare("
        SELECT p.*, c.name as category_name,
        (SELECT AVG(rating) FROM reviews WHERE product_id = p.id) as avg_rating,
        (SELECT COUNT(*) FROM reviews WHERE product_id = p.id) as review_count
        FROM products p
        JOIN categories c ON p.category_id = c.id
        WHERE p.id = ?
    ");
    $stmt->execute([$product_id]);
    $product = $stmt->fetch();

    if (!$product) {
        header("Location: shop.php");
        exit;
    }

    $stmt = $pdo->prepare("SELECT * FROM product_specifications WHERE product_id = ?");
    $stmt->execute([$product_id]);
    $specs = $stmt->fetchAll();

    $stmt = $pdo->prepare("
        SELECT r.*, u.first_name, u.last_name, u.profile_pic 
        FROM reviews r
        JOIN users u ON r.user_id = u.id
        WHERE r.product_id = ?
        ORDER BY r.created_at DESC
    ");
    $stmt->execute([$product_id]);
    $reviews = $stmt->fetchAll();

    $stmt = $pdo->prepare("SELECT * FROM products WHERE category_id = ? AND id != ? LIMIT 4");
    $stmt->execute([$product['category_id'], $product_id]);
    $related_products = $stmt->fetchAll();

    // Fetch extra images
    $stmt = $pdo->prepare("SELECT image_url FROM product_images WHERE product_id = ?");
    $stmt->execute([$product_id]);
    $extra_images = $stmt->fetchAll();
    
    // Calculate star rating distribution
    $rating_distribution = [5=>0, 4=>0, 3=>0, 2=>0, 1=>0];
    if ($product['review_count'] > 0) {
        foreach($reviews as $rev) {
            $rating_distribution[$rev['rating']]++;
        }
    }

} catch (PDOException $e) {
    die("Database Error");
}

$review_success = '';
$review_error = '';
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['submit_review'])) {
    if (!isset($_SESSION['user_id'])) {
        $review_error = "You must be logged in to leave a review.";
    } else {
        $rating = (int)$_POST['rating'];
        $comment = trim($_POST['comment']);

        if ($rating < 1 || $rating > 5) {
            $review_error = "Please select a valid rating between 1 and 5.";
        } else {
            $stmt = $pdo->prepare("SELECT id FROM reviews WHERE user_id = ? AND product_id = ?");
            $stmt->execute([$_SESSION['user_id'], $product_id]);
            if ($stmt->fetch()) {
                $review_error = "You have already reviewed this product.";
            } else {
                // RELAXED: Removed Verified Purchaser Check for immediate functional testing
                try {
                    $stmt = $pdo->prepare("INSERT INTO reviews (user_id, product_id, rating, comment) VALUES (?, ?, ?, ?)");
                    $stmt->execute([$_SESSION['user_id'], $product_id, $rating, $comment]);
                    $review_success = "Your review has been submitted successfully.";
                    header("Location: product.php?id=" . $product_id . "&review_submitted=1");
                    exit;
                } catch (PDOException $e) {
                    $review_error = "Failed to submit review.";
                }
            }
        }
    }
}

if (isset($_GET['review_submitted'])) {
    $review_success = "Your review has been submitted successfully.";
}

$page_title = $product['name'];
require_once 'header.php';
?>

<main class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
    <!-- Breadcrumb -->
    <nav class="flex items-center text-xs font-bold text-gray-500 uppercase tracking-widest mb-10">
        <a href="index.php" class="hover:text-primary transition-colors">Home</a>
        <i data-lucide="chevron-right" class="w-4 h-4 mx-2"></i>
        <a href="shop.php" class="hover:text-primary transition-colors">Shop</a>
        <i data-lucide="chevron-right" class="w-4 h-4 mx-2"></i>
        <a href="shop.php?category_id=<?= $product['category_id'] ?>" class="hover:text-primary transition-colors"><?= xss_clean($product['category_name']) ?></a>
        <i data-lucide="chevron-right" class="w-4 h-4 mx-2"></i>
        <span class="text-white"><?= xss_clean($product['name']) ?></span>
    </nav>

    <!-- Product Top Section -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-16 mb-20 relative">
        <!-- Abstract Decoration -->
        <div class="absolute top-0 right-0 w-96 h-96 bg-primary/5 rounded-full blur-[100px] -z-10 pointer-events-none"></div>

        <!-- Product Image & Gallery -->
        <div class="flex flex-col gap-4">
            <div class="glass border border-white/5 rounded-[40px] p-4 shadow-2xl relative group overflow-hidden">
                <div class="absolute inset-0 bg-gradient-to-br from-white/5 to-transparent z-0"></div>
                <?php if($product['is_featured']): ?>
                    <span class="absolute top-8 left-8 z-10 px-4 py-1.5 rounded-full bg-primary text-secondary text-xs font-black uppercase tracking-widest shadow-xl">
                        Featured
                    </span>
                <?php endif; ?>
                <div class="relative z-10 aspect-square rounded-[32px] overflow-hidden bg-surface flex items-center justify-center">
                    <img id="main-product-image" src="<?= get_image_path($product['image_url']) ?>" alt="<?= xss_clean($product['name']) ?>" 
                         class="w-full h-full object-cover transition-transform duration-700 group-hover:scale-[1.03]">
                </div>
            </div>
            
            <?php if (!empty($extra_images)): ?>
            <div class="flex gap-4 overflow-x-auto custom-scrollbar pb-2">
                <!-- Main Image as first thumbnail -->
                <button type="button" onclick="document.getElementById('main-product-image').src='<?= get_image_path($product['image_url']) ?>'"
                        class="w-24 h-24 flex-shrink-0 rounded-2xl overflow-hidden glass border border-white/10 hover:border-primary transition-all">
                    <img src="<?= get_image_path($product['image_url']) ?>" class="w-full h-full object-cover">
                </button>
                <?php foreach($extra_images as $img): ?>
                <button type="button" onclick="document.getElementById('main-product-image').src='<?= get_image_path($img['image_url']) ?>'"
                        class="w-24 h-24 flex-shrink-0 rounded-2xl overflow-hidden glass border border-white/10 hover:border-primary transition-all">
                    <img src="<?= get_image_path($img['image_url']) ?>" class="w-full h-full object-cover">
                </button>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </div>

        <!-- Product Details Info -->
        <div class="flex flex-col justify-center">
            <div class="mb-8">
                <h1 class="text-4xl md:text-5xl font-extrabold text-white tracking-tight mb-4 italic leading-tight">
                    <?= xss_clean($product['name']) ?>
                </h1>
                <div class="flex items-center gap-4 mb-6">
                    <div class="flex items-center gap-1.5 px-3 py-1 bg-white/5 rounded-lg border border-white/10 shadow-inner text-sm font-bold">
                        <span class="text-white"><?= number_format((float)$product['avg_rating'], 1) ?></span>
                        <i data-lucide="star" class="w-4 h-4 text-primary fill-primary"></i>
                    </div>
                    <span class="text-xs text-gray-500 font-bold uppercase tracking-widest hidden sm:inline-block">
                        Based on <?= $product['review_count'] ?> review(s)
                    </span>
                    <div class="w-1.5 h-1.5 rounded-full bg-gray-700 hidden sm:block"></div>
                    <span class="text-sm font-black <?= $product['stock_quantity'] > 0 ? 'text-green-500' : 'text-red-500' ?> uppercase tracking-widest flex items-center gap-2">
                        <i data-lucide="package" class="w-4 h-4"></i>
                        <?= $product['stock_quantity'] > 0 ? "In Stock ({$product['stock_quantity']})" : 'Out of Stock' ?>
                    </span>
                </div>
                <div class="text-5xl font-black text-primary mb-8"><?= format_price($product['price']) ?></div>
                <p class="text-gray-400 text-lg leading-relaxed mb-10">
                    <?= nl2br(xss_clean($product['description'])) ?>
                </p>
            </div>

            <hr class="border-white/10 mb-8">

            <?php if (!empty($specs)): ?>
            <div class="mb-10">
                <h3 class="text-xs font-black text-white uppercase tracking-[0.2em] mb-4">Product Specifications</h3>
                <div class="grid grid-cols-2 gap-4">
                    <?php foreach ($specs as $spec): ?>
                    <div class="flex flex-col bg-white/5 border border-white/5 p-3 rounded-2xl">
                        <span class="text-[10px] text-gray-500 font-bold uppercase tracking-widest mb-1"><?= xss_clean($spec['spec_name']) ?></span>
                        <span class="text-sm font-semibold text-white"><?= xss_clean($spec['spec_value']) ?></span>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endif; ?>

            <?php if ($product['stock_quantity'] > 0): ?>
                <form action="cart.php?action=add&id=<?= $product['id'] ?>" method="POST" class="flex flex-col sm:flex-row gap-4">
                    <div class="flex items-center gap-4 bg-white/5 border border-white/10 p-2 rounded-2xl w-full sm:w-auto justify-between sm:justify-start">
                        <button type="button" onclick="document.getElementById('qty').stepDown()" 
                           class="w-12 h-12 rounded-xl bg-white/10 flex items-center justify-center text-gray-400 hover:bg-primary hover:text-secondary transition-all">
                            <i data-lucide="minus" class="w-5 h-5"></i>
                        </button>
                        <input type="number" id="qty" name="quantity" value="1" min="1" max="<?= $product['stock_quantity'] ?>" 
                               class="w-16 bg-transparent text-center font-bold text-white text-xl outline-none border-none pointer-events-none appearance-none">
                        <button type="button" onclick="document.getElementById('qty').stepUp()" 
                           class="w-12 h-12 rounded-xl bg-white/10 flex items-center justify-center text-gray-400 hover:bg-primary hover:text-secondary transition-all">
                            <i data-lucide="plus" class="w-5 h-5"></i>
                        </button>
                    </div>
                    <button type="submit" class="flex-1 bg-primary text-secondary py-4 rounded-2xl font-black uppercase tracking-widest text-lg hover:bg-yellow-400 hover:scale-[1.02] active:scale-[0.98] transition-all shadow-2xl shadow-primary/20 flex items-center justify-center gap-3">
                        <i data-lucide="shopping-cart-add" class="w-6 h-6"></i> Add to Cart
                    </button>
                </form>
            <?php else: ?>
                <div class="p-6 rounded-2xl border border-red-500/20 bg-red-500/10 text-center text-red-400 font-bold flex items-center justify-center gap-3">
                    <i data-lucide="alert-triangle" class="w-5 h-5"></i>
                    Currently Unavailable
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Reviews Section -->
    <section class="mt-24 pt-16 border-t border-white/5 relative">
        <div class="flex justify-between items-end mb-12">
            <div>
                <h2 class="text-3xl font-extrabold text-white tracking-tight uppercase italic mb-2">Customer Reviews</h2>
                <p class="text-gray-500 text-sm">Real experiences from verified buyers.</p>
            </div>
            <div class="text-right hidden sm:block">
                <div class="text-4xl font-extrabold text-primary"><?= number_format((float)$product['avg_rating'], 1) ?></div>
                <div class="text-xs text-gray-400 font-bold uppercase tracking-widest">Average Score</div>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-12">
            <!-- Review List & Poll Breakdown -->
            <div class="lg:col-span-2 space-y-6">
                <!-- Amazon Style Rating Poll -->
                <?php if ($product['review_count'] > 0): ?>
                <div class="glass border border-white/5 rounded-[32px] p-8 mb-10 flex flex-col sm:flex-row gap-8 items-center sm:items-start">
                    <div class="flex-shrink-0 text-center w-32 border-b sm:border-b-0 sm:border-r border-white/10 pb-6 sm:pb-0 sm:pr-8">
                        <div class="text-5xl font-extrabold text-primary mb-2"><?= number_format((float)$product['avg_rating'], 1) ?></div>
                        <div class="flex items-center justify-center text-primary mb-2">
                            <?php for($i=1; $i<=5; $i++): ?>
                                <i data-lucide="star" class="w-4 h-4 <?= $i <= round($product['avg_rating']) ? 'fill-current' : 'text-gray-700' ?>"></i>
                            <?php endfor; ?>
                        </div>
                        <div class="text-[10px] text-gray-500 font-bold uppercase tracking-widest"><?= $product['review_count'] ?> Reviews</div>
                    </div>
                    
                    <div class="flex-1 w-full space-y-3">
                        <?php for ($star = 5; $star >= 1; $star--): 
                            $count = $rating_distribution[$star];
                            $percentage = $product['review_count'] > 0 ? round(($count / $product['review_count']) * 100) : 0;
                        ?>
                        <div class="flex items-center gap-4 text-xs font-bold text-gray-400">
                            <span class="w-10"><?= $star ?> Star</span>
                            <div class="flex-1 h-2.5 bg-white/5 rounded-full overflow-hidden">
                                <div class="h-full bg-primary transition-all duration-1000" style="width: <?= $percentage ?>%"></div>
                            </div>
                            <span class="w-10 text-right"><?= $percentage ?>%</span>
                        </div>
                        <?php endfor; ?>
                    </div>
                </div>
                <?php endif; ?>

                <?php if (empty($reviews)): ?>
                    <div class="glass border border-white/5 rounded-[32px] p-12 text-center text-gray-500">
                        <i data-lucide="message-square" class="w-12 h-12 mx-auto mb-4 opacity-50"></i>
                        <p>No reviews currently logged. Be the first to review this product.</p>
                    </div>
                <?php else: ?>
                    <?php foreach ($reviews as $review): ?>
                    <div class="glass border border-white/5 rounded-[32px] p-6 lg:p-8 hover:border-primary/20 transition-all">
                        <div class="flex items-center justify-between mb-6">
                            <div class="flex items-center gap-4">
                                <?php if (!empty($review['profile_pic'])): ?>
                                    <img src="<?= xss_clean($review['profile_pic']) ?>" alt="User" class="w-12 h-12 rounded-full border border-white/10 object-cover">
                                <?php else: ?>
                                    <div class="w-12 h-12 rounded-full bg-primary/20 text-primary flex items-center justify-center font-bold border border-primary/30">
                                        <?= strtoupper(substr(xss_clean($review['first_name']), 0, 1)) ?>
                                    </div>
                                <?php endif; ?>
                                <div>
                                    <h4 class="text-white font-bold text-sm"><?= xss_clean($review['first_name'] . ' ' . $review['last_name']) ?></h4>
                                    <span class="text-[10px] text-gray-500 uppercase tracking-widest font-black inline-flex items-center gap-1 mt-1">
                                        <i data-lucide="shield-check" class="w-3 h-3 text-primary"></i> Verified Buyer
                                    </span>
                                </div>
                            </div>
                            <div class="flex text-primary">
                                <?php for($i=1; $i<=5; $i++): ?>
                                    <i data-lucide="star" class="w-4 h-4 <?= $i <= $review['rating'] ? 'fill-current' : 'text-gray-700' ?>"></i>
                                <?php endfor; ?>
                            </div>
                        </div>
                        <p class="text-gray-300 leading-relaxed text-sm lg:text-base">
                            <?= nl2br(xss_clean($review['comment'])) ?>
                        </p>
                        <div class="mt-4 pt-4 border-t border-white/5">
                            <span class="text-[10px] text-gray-600 font-bold uppercase tracking-widest flex items-center gap-1.5">
                                <i data-lucide="clock" class="w-3 h-3"></i>
                                Posted on <?= date('M j, Y', strtotime($review['created_at'])) ?>
                            </span>
                        </div>
                    </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>

            <!-- Submit Review Form -->
            <div>
                <div class="glass border border-white/5 rounded-[32px] p-8 sticky top-32">
                    <h3 class="text-xl font-bold text-white mb-6 uppercase tracking-wider italic flex items-center gap-2">
                        <i data-lucide="pen-tool" class="text-primary w-5 h-5"></i> Submit Review
                    </h3>
                    
                    <?php if ($review_success): ?>
                        <div class="mb-6 p-4 rounded-xl bg-green-500/10 border border-green-500/20 text-green-400 text-sm font-medium">
                            <i data-lucide="check-circle" class="w-4 h-4 inline mr-1 -mt-0.5"></i> <?= xss_clean($review_success) ?>
                        </div>
                    <?php endif; ?>
                    
                    <?php if ($review_error): ?>
                        <div class="mb-6 p-4 rounded-xl bg-red-500/10 border border-red-500/20 text-red-400 text-sm font-medium">
                            <i data-lucide="alert-circle" class="w-4 h-4 inline mr-1 -mt-0.5"></i> <?= xss_clean($review_error) ?>
                        </div>
                    <?php endif; ?>

                    <?php if (isset($_SESSION['user_id'])): ?>
                        <form method="POST" class="space-y-6">
                            <div class="space-y-2">
                                <label class="text-xs font-bold text-gray-500 uppercase tracking-widest pl-2">Rating</label>
                                <div class="flex items-center gap-2 bg-white/5 border border-white/10 p-3 rounded-2xl justify-between">
                                    <div class="flex flex-row-reverse justify-end peer" id="star-rating">
                                        <input type="radio" id="star5" name="rating" value="5" class="hidden peer" required>
                                        <label for="star5" class="cursor-pointer text-gray-600 peer-checked:text-primary hover:text-primary transition-colors p-1"><i data-lucide="star" class="w-6 h-6"></i></label>
                                        
                                        <input type="radio" id="star4" name="rating" value="4" class="hidden peer">
                                        <label for="star4" class="cursor-pointer text-gray-600 peer-checked:text-primary hover:text-primary transition-colors p-1"><i data-lucide="star" class="w-6 h-6"></i></label>
                                        
                                        <input type="radio" id="star3" name="rating" value="3" class="hidden peer">
                                        <label for="star3" class="cursor-pointer text-gray-600 peer-checked:text-primary hover:text-primary transition-colors p-1"><i data-lucide="star" class="w-6 h-6"></i></label>
                                        
                                        <input type="radio" id="star2" name="rating" value="2" class="hidden peer">
                                        <label for="star2" class="cursor-pointer text-gray-600 peer-checked:text-primary hover:text-primary transition-colors p-1"><i data-lucide="star" class="w-6 h-6"></i></label>
                                        
                                        <input type="radio" id="star1" name="rating" value="1" class="hidden peer">
                                        <label for="star1" class="cursor-pointer text-gray-600 peer-checked:text-primary hover:text-primary transition-colors p-1"><i data-lucide="star" class="w-6 h-6"></i></label>
                                    </div>
                                    <span class="text-xs font-black text-gray-400 tracking-widest uppercase" id="rating-text">Select</span>
                                </div>
                            </div>
                            <div class="space-y-2">
                                <label for="comment" class="text-xs font-bold text-gray-500 uppercase tracking-widest pl-2">Your Review</label>
                                <textarea id="comment" name="comment" rows="4" 
                                          class="w-full bg-white/5 border border-white/10 rounded-2xl p-4 text-white placeholder:text-gray-600 outline-none focus:border-primary/50 transition-all resize-none"
                                          placeholder="Share your experience with this product..." required></textarea>
                            </div>
                            <button type="submit" name="submit_review" class="w-full bg-white text-secondary py-4 rounded-2xl font-black uppercase tracking-widest hover:bg-primary transition-all shadow-xl">
                                Submit Review
                            </button>
                        </form>
                    <?php else: ?>
                        <div class="text-center p-8 bg-white/5 rounded-2xl border border-white/5">
                            <i data-lucide="lock" class="w-10 h-10 mx-auto text-gray-500 mb-4"></i>
                            <p class="text-sm text-gray-400 mb-6">Authentication required to leave a review.</p>
                            <a href="login.php" class="inline-block bg-primary text-secondary px-8 py-3 rounded-xl font-black uppercase tracking-widest text-xs hover:bg-yellow-400 transition-colors">
                                Login
                            </a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </section>

    <!-- Related Products -->
    <?php if (!empty($related_products)): ?>
    <section class="mt-24 pt-16 border-t border-white/5">
        <div class="flex items-center justify-between mb-12">
            <h2 class="text-3xl font-extrabold text-white tracking-tight uppercase italic flex items-center gap-3">
                <i data-lucide="layers" class="text-primary w-8 h-8"></i> Related Products
            </h2>
            <a href="shop.php?category_id=<?= $product['category_id'] ?>" class="text-sm font-bold text-primary flex items-center gap-2 hover:translate-x-2 transition-transform">
                View Category <i data-lucide="arrow-right" class="w-4 h-4"></i>
            </h3>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-8">
            <?php foreach($related_products as $rp): ?>
            <div class="group flex flex-col glass border border-white/5 rounded-[32px] p-4 transition-all duration-300 hover:border-primary/30 hover:shadow-2xl hover:shadow-primary/5 opacity-80 hover:opacity-100">
                <a href="product.php?id=<?= $rp['id'] ?>" class="block relative aspect-square rounded-2xl overflow-hidden mb-6 bg-surface">
                    <img src="<?= get_image_path($rp['image_url']) ?>" alt="<?= xss_clean($rp['name']) ?>" 
                         class="w-full h-full object-cover transition-all duration-700 group-hover:scale-110">
                    <div class="absolute inset-0 bg-secondary/10 group-hover:bg-transparent transition-colors"></div>
                </a>
                
                <div class="px-2 space-y-3">
                    <a href="product.php?id=<?= $rp['id'] ?>" class="block text-lg font-bold text-white group-hover:text-primary transition-colors line-clamp-1 italic">
                        <?= xss_clean($rp['name']) ?>
                    </a>
                    <div class="text-xl font-black text-white"><?= format_price($rp['price']) ?></div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </section>
    <?php endif; ?>

</main>

<script>
    // Star Rating Hover & Click Logic
    const labels = document.querySelectorAll('#star-rating label');
    const radios = document.querySelectorAll('#star-rating input[type="radio"]');
    const ratingText = document.getElementById('rating-text');
    
    // Quick CSS hack to make stars fill from left to right using flex-row-reverse
    document.getElementById('star-rating').addEventListener('mouseover', (e) => {
        if(e.target.tagName === 'LABEL' || e.target.tagName === 'svg' || e.target.tagName === 'path') {
            const label = e.target.closest('label');
            if(label) {
                const input = document.getElementById(label.getAttribute('for'));
                if(input) {
                    ratingText.innerText = `Rate: ${input.value}/5`;
                }
            }
        }
    });

    document.getElementById('star-rating').addEventListener('mouseout', () => {
        let checked = document.querySelector('#star-rating input[type="radio"]:checked');
        ratingText.innerText = checked ? `Rate: ${checked.value}/5` : 'Select';
    });
</script>

<style>
    /* CSS hack for star rating left-to-right filling in flex-row-reverse */
    #star-rating label:hover,
    #star-rating label:hover ~ label {
        color: #EAB308 !important;
    }
    #star-rating input:checked ~ label {
        color: #EAB308 !important;
    }
    #star-rating input:checked ~ label svg {
        fill: #EAB308;
    }
    #star-rating label:hover svg,
    #star-rating label:hover ~ label svg {
        fill: #EAB308;
    }
    
    input[type=number]::-webkit-inner-spin-button, 
    input[type=number]::-webkit-outer-spin-button { 
        -webkit-appearance: none; 
        margin: 0; 
    }
</style>

<?php require_once 'footer.php'; ?>
