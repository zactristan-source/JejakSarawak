<?php
$footerCategories = [];

if (function_exists('fetch_catalogue_categories')) {
    try {
        $footerCategories = fetch_catalogue_categories(db_connection());
    } catch (Throwable $exception) {
        error_log('JejakSarawak footer category error: ' . $exception->getMessage());
    }
}
?>
<footer class="site-footer">
    <div class="container footer-main">
        <div class="footer-brand">
            <a class="footer-wordmark" href="<?= e(app_url()) ?>">JEJAKSARAWAK</a>
            <p>A simple place to explore craft-inspired products from Sarawak.</p>
        </div>
        <div class="footer-links">
            <h2>EXPLORE</h2>
            <a href="<?= e(app_url('products/index.php')) ?>">Shop all crafts</a>
            <a href="<?= e(app_url('#our-story')) ?>">Our story</a>
            <a href="<?= e(app_url('products/index.php?sort=newest')) ?>">New arrivals</a>
        </div>
        <div class="footer-links">
            <h2>COLLECTIONS</h2>
            <?php foreach ($footerCategories as $category): ?>
                <a href="<?= e(app_url('products/index.php?category=' . (int) $category['category_id'])) ?>"><?= e($category['category_name']) ?></a>
            <?php endforeach; ?>
            <?php if ($footerCategories === []): ?>
                <a href="<?= e(app_url('products/index.php')) ?>">Browse all collections</a>
            <?php endif; ?>
        </div>
        <div class="footer-note">
            <h2>MADE TO BE DISCOVERED</h2>
            <p>Browse the catalogue to see product descriptions, prices and current stock availability.</p>
            <a class="footer-cta" href="<?= e(app_url('products/index.php')) ?>">Explore the collection <span aria-hidden="true">→</span></a>
        </div>
    </div>
    <div class="footer-bottom">
        <div class="container footer-bottom-inner">
            <span>© <?= date('Y') ?> JejakSarawak. Student e-commerce project.</span>
            <span>MALAYSIA <span aria-hidden="true">·</span> MYR</span>
        </div>
    </div>
</footer>
<div class="store-toast" id="store-toast" role="status" aria-live="polite"></div>
<script src="<?= e(app_url('assets/js/store.js')) ?>" defer></script>
</body>
</html>
