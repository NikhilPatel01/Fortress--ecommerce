<?php
require_once 'db.php';
$page_title = "About Us";
require_once 'header.php';
?>

<style>
    .about-container {
        max-width: 1000px;
        margin: 80px auto;
        padding: 0 20px;
        min-height: calc(100vh - 200px);
    }
    .about-hero {
        text-align: center;
        margin-bottom: 80px;
    }
    .about-hero h1 {
        font-size: 3.5rem;
        margin-bottom: 20px;
        background: linear-gradient(to right, #eab308, #fbbf24);
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
    }
    .about-hero p {
        font-size: 1.2rem;
        color: var(--text-secondary);
        max-width: 700px;
        margin: 0 auto;
        line-height: 1.8;
    }
    .story-grid {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 60px;
        align-items: center;
        margin-bottom: 80px;
    }
    .story-img {
        width: 100%;
        border-radius: 20px;
        box-shadow: 0 20px 40px rgba(0,0,0,0.5);
    }
    .story-content h2 {
        font-size: 2.5rem;
        margin-bottom: 20px;
    }
    .story-content p {
        color: var(--text-secondary);
        font-size: 1.1rem;
        margin-bottom: 20px;
        line-height: 1.8;
    }
    .values-grid {
        display: grid;
        grid-template-columns: repeat(3, 1fr);
        gap: 30px;
        margin-top: 60px;
    }
    .value-card {
        background: var(--surface-color);
        padding: 40px 30px;
        border-radius: 20px;
        text-align: center;
        border: 1px solid rgba(255,255,255,0.05);
        transition: transform var(--transition-speed);
    }
    .value-card:hover {
        transform: translateY(-10px);
        border-color: rgba(234, 179, 8, 0.3);
    }
    .value-icon {
        width: 60px;
        height: 60px;
        background: rgba(234, 179, 8, 0.1);
        color: var(--primary-color);
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        margin: 0 auto 20px;
    }
    @media (max-width: 768px) {
        .story-grid {
            grid-template-columns: 1fr;
        }
        .values-grid {
            grid-template-columns: 1fr;
        }
    }
</style>

<main class="about-container">
    <div class="about-hero">
        <h1>Defending Premium Quality</h1>
        <p>Fortress was founded on a simple principle: people deserve products that don't compromise. In a world of fast fashion and disposable tech, we build walls of quality around the items that matter.</p>
    </div>

    <div class="story-grid">
        <img src="https://images.unsplash.com/photo-1497215728101-856f4ea42174?w=800&q=80" alt="Our Workspace" class="story-img">
        <div class="story-content">
            <h2>Our Story</h2>
            <p>What started as a small curated collection in 2026 quickly grew into a full-scale premium e-commerce platform. Our founders were tired of navigating through thousands of low-quality items just to find one good product.</p>
            <p>They built Fortress to be a sanctuary for top-tier gear. Every product you see on our shelves has been vetted for durability, design, and functionality. If it's in the Fortress, it's meant to last.</p>
            <a href="shop.php" class="btn-primary" style="margin-top: 20px;">Explore Our Curated Collection</a>
        </div>
    </div>

    <h2 style="text-align: center; font-size: 2.5rem; margin-top: 100px;">Our Core Values</h2>
    <div class="values-grid">
        <div class="value-card">
            <div class="value-icon"><i data-lucide="shield-check" style="width:30px;height:30px;"></i></div>
            <h3 style="margin-bottom: 15px;">Uncompromising Quality</h3>
            <p style="color: var(--text-secondary);">We never cut corners. Every product meets strict standards or it doesn't make the cut.</p>
        </div>
        <div class="value-card">
            <div class="value-icon"><i data-lucide="gem" style="width:30px;height:30px;"></i></div>
            <h3 style="margin-bottom: 15px;">Premium Aesthetics</h3>
            <p style="color: var(--text-secondary);">Function should never sacrifice form. We prioritize items that look beautiful in your daily life.</p>
        </div>
        <div class="value-card">
            <div class="value-icon"><i data-lucide="globe" style="width:30px;height:30px;"></i></div>
            <h3 style="margin-bottom: 15px;">Global Sourcing</h3>
            <p style="color: var(--text-secondary);">We travel the world digitally and physically to find the best manufacturers in their respective categories.</p>
        </div>
    </div>
</main>

<?php require_once 'footer.php'; ?>
