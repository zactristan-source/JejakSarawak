<?php
$pageTitle = $pageTitle ?? 'JejakSarawak | Sarawak Craft Store';
$activePage = $activePage ?? '';
$currentSearch = trim((string) ($_GET['q'] ?? ''));
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#234b3c">
    <meta name="description" content="Explore Sarawak craft-inspired textiles, beadwork, woven crafts and woodcraft at JejakSarawak.">
    <title><?= e($pageTitle) ?></title>
    <link rel="stylesheet" href="<?= e(app_url('assets/css/store.css')) ?>">
</head>
<body>
<a class="skip-link" href="#main-content">Skip to content</a>
<div class="announcement-bar">ROOTED IN SARAWAK <span aria-hidden="true">•</span> MADE BY HAND <span aria-hidden="true">•</span> SUPPORT LOCAL CRAFT</div>

<header class="site-header">
    <div class="container nav-inner">
        <a class="brand" href="<?= e(app_url()) ?>" aria-label="JejakSarawak home">
            <span class="brand-mark" aria-hidden="true">J</span>
            <span class="brand-wordmark"><strong>JEJAKSARAWAK</strong><small>SARAWAK CRAFT STORE</small></span>
        </a>
        <nav class="desktop-nav" aria-label="Main navigation">
            <a href="<?= e(app_url()) ?>" <?= $activePage === 'home' ? 'aria-current="page"' : '' ?>>Home</a>
            <a href="<?= e(app_url('products/index.php')) ?>" <?= $activePage === 'shop' ? 'aria-current="page"' : '' ?>>Shop</a>
            <a href="<?= e(app_url('#our-story')) ?>">Our story</a>
            <a href="<?= e(app_url('cart/index.php')) ?>">Cart</a>

<a href="<?= e(app_url(
    auth_user() ? 'auth/profile.php' : 'auth/login.php'
)) ?>">
    <?= auth_user() ? 'My Account' : 'Login' ?>
</a>
        </nav>
        <form class="header-search" action="<?= e(app_url('products/index.php')) ?>" method="get" role="search">
            <label class="visually-hidden" for="header-search-input">Search crafts</label>
            <span aria-hidden="true">⌕</span>
            <input id="header-search-input" type="search" name="q" value="<?= e($currentSearch) ?>" placeholder="Search crafts...">
            <button type="submit" aria-label="Submit search">Search</button>
        </form>
        <button class="menu-toggle" type="button" aria-expanded="false" aria-controls="mobile-nav">
            <span class="menu-toggle-lines" aria-hidden="true"></span>
            <span class="visually-hidden">Toggle navigation</span>
        </button>
    </div>
    <div class="mobile-nav" id="mobile-nav" hidden>
        <nav aria-label="Mobile navigation">
            <a href="<?= e(app_url()) ?>">Home</a>
            <a href="<?= e(app_url('products/index.php')) ?>">Shop all crafts</a>
            <a href="<?= e(app_url('#our-story')) ?>">Our story</a>
            <a href="<?= e(app_url('cart/index.php')) ?>">Cart</a>

<a href="<?= e(app_url(
    auth_user() ? 'auth/profile.php' : 'auth/login.php'
)) ?>">
    <?= auth_user() ? 'My Account' : 'Login' ?>
</a>
        </nav>
        <form class="mobile-search" action="<?= e(app_url('products/index.php')) ?>" method="get" role="search">
            <label class="visually-hidden" for="mobile-search-input">Search crafts</label>
            <input id="mobile-search-input" type="search" name="q" value="<?= e($currentSearch) ?>" placeholder="Search crafts...">
            <button class="button button-primary" type="submit">Search</button>
        </form>
    </div>
</header>
