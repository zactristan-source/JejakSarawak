<?php
declare(strict_types=1);

require_once __DIR__ . '/products/catalogue.php';

$categories = [];
$featuredProducts = [];
$databaseError = false;

try {
    $pdo = db_connection();
    $categories = fetch_home_categories($pdo);
    $featuredProducts = fetch_featured_products($pdo, 4);
} catch (Throwable $exception) {
    error_log('JejakSarawak homepage error: ' . $exception->getMessage());
    $databaseError = true;
}

$heroImage = $featuredProducts[0]['image_path'] ?? 'assets/images/products/traditional-textiles/pua-kumbu.jpg';
$pageTitle = 'JejakSarawak | Discover Sarawak Craft';
$activePage = 'home';
require_once __DIR__ . '/includes/store-header.php';
?>
<main id="main-content">
    <section class="hero-section">
        <div class="container hero-layout">
            <div class="hero-copy">
                <span class="eyebrow">ROOTED IN SARAWAK <span aria-hidden="true">·</span> MADE BY HAND</span>
                <h1>The spirit of Sarawak, woven into every piece.</h1>
                <p>Discover textiles, beadwork, woven crafts and decorative pieces inspired by Sarawak's rich craft traditions. Every product has its own character and story.</p>
                <div class="hero-actions">
                    <a class="button button-primary" href="<?= e(app_url('products/index.php')) ?>">Explore the collection</a>
                    <a class="button button-outline" href="#our-story">Our story</a>
                </div>
                <p class="hero-note">A COLLECTION OF CRAFTS <span aria-hidden="true">·</span> ONE PLACE TO EXPLORE</p>
            </div>
            <div class="hero-media">
                <img src="<?= e(product_image_url($heroImage)) ?>" alt="Sarawak-inspired handcrafted product from the JejakSarawak collection">
                <div class="hero-image-caption"><span>CRAFTED WITH CHARACTER</span><strong>Discover something meaningful.</strong></div>
            </div>
        </div>
    </section>

    <section class="section section-paper">
        <div class="container">
            <div class="section-heading">
                <div>
                    <p class="section-kicker">EXPLORE THE COLLECTION</p>
                    <h2>Shop by craft</h2>
                    <p>Find a collection that speaks to you.</p>
                </div>
                <a class="text-link" href="<?= e(app_url('products/index.php')) ?>">View all products <span aria-hidden="true">→</span></a>
            </div>
            <?php if ($databaseError): ?>
                <div class="notice notice-error">The product collections are temporarily unavailable. Check your local database setup to load the live catalogue.</div>
            <?php elseif ($categories === []): ?>
                <div class="empty-state compact-empty-state"><h3>Collections are being prepared</h3><p>Import the category and product seed files to display the collections here.</p></div>
            <?php else: ?>
                <div class="category-grid">
                    <?php foreach ($categories as $category): ?>
                        <a class="category-card" href="<?= e(app_url('products/index.php?category=' . (int) $category['category_id'])) ?>">
                            <div class="category-card-image">
                                <img src="<?= e(product_image_url($category['image_path'] ?? null)) ?>" alt="<?= e($category['category_name']) ?>" loading="lazy">
                            </div>
                            <div class="category-card-copy">
                                <h3><?= e($category['category_name']) ?></h3>
                                <p><?= (int) $category['product_count'] ?> products <span aria-hidden="true">→</span></p>
                            </div>
                        </a>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </section>

    <section class="section section-cream">
        <div class="container">
            <div class="section-heading">
                <div><p class="section-kicker">SELECTED FOR YOU</p><h2>Featured collection</h2><p>A few highlights from the current catalogue.</p></div>
                <a class="text-link" href="<?= e(app_url('products/index.php')) ?>">Shop all <span aria-hidden="true">→</span></a>
            </div>
            <?php if (!$databaseError && $featuredProducts !== []): ?>
                <div class="product-grid homepage-product-grid">
                    <?php foreach ($featuredProducts as $product): ?>
                        <?php require __DIR__ . '/includes/product-card.php'; ?>
                    <?php endforeach; ?>
                </div>
            <?php elseif (!$databaseError): ?>
                <div class="empty-state compact-empty-state"><h3>No products available yet</h3><p>Products will appear here after the catalogue has been seeded.</p></div>
            <?php endif; ?>
        </div>
    </section>

    <section class="maker-story-section" id="our-story">
        <div class="container maker-story-layout">
            <div class="maker-story-copy">
                <p class="section-kicker">THE STORY BEHIND THE CRAFT</p>
                <h2>More than an object. A connection to Sarawak.</h2>
                <p>From traditional textile patterns to beadwork, woven pieces and woodcraft, this catalogue brings different craft collections together in one easy place to explore.</p>
                <a class="button button-outline" href="<?= e(app_url('products/index.php')) ?>">Discover the collection</a>
            </div>
            <div class="maker-story-image">
                <img src="<?= e(product_image_url($featuredProducts[1]['image_path'] ?? $heroImage)) ?>" alt="A product from the JejakSarawak craft collection" loading="lazy">
            </div>
        </div>
    </section>
</main>
<?php require_once __DIR__ . '/includes/store-footer.php'; ?>
