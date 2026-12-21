<?php
/**
 * JejakSarawak - Shared Administrator Sidebar
 */

$adminNavigation = [
    [
        'key' => 'dashboard',
        'label' => 'Dashboard / Sales Reports',
        'path' => 'orders/admin/analytics.php'
    ],
    [
        'key' => 'products',
        'label' => 'Products',
        'path' => 'admin/products/index.php'
    ],
    [
        'key' => 'categories',
        'label' => 'Categories',
        'path' => 'admin/categories/index.php'
    ],
    [
        'key' => 'members',
        'label' => 'Members',
        'path' => 'admin/members.php'
    ],
   [
    'key' => 'orders',
    'label' => 'Orders',
    'path' => 'orders/admin/index.php'
],
[
    'key' => 'order-history',
    'label' => 'Order Audit History',
    'path' => 'orders/admin/audit-history.php'
]
];
?>

<aside class="admin-sidebar">

    <div class="admin-brand">JejakSarawak</div>

    <nav class="admin-nav" aria-label="Admin navigation">

        <?php foreach ($adminNavigation as $item): ?>

            <?php
            $isActive = $adminActivePage === $item['key'];

            $isAvailable = is_file(
                dirname(__DIR__) . '/' . $item['path']
            );
            ?>

            <?php if ($isAvailable): ?>

                <a href="<?= $adminEscape(url('/' . $item['path'])) ?>"
                   class="<?= $isActive ? 'active' : '' ?>"
                   <?= $isActive ? 'aria-current="page"' : '' ?>>

                    <?= $adminEscape($item['label']) ?>

                </a>

            <?php else: ?>

                <span class="admin-nav-disabled" aria-disabled="true">
                    <?= $adminEscape($item['label']) ?>
                </span>

            <?php endif; ?>

        <?php endforeach; ?>

        <form method="post"
              action="<?= $adminEscape(url('/auth/logout.php')) ?>">

            <?= csrfField() ?>

            <button type="submit" class="admin-logout-btn">
                Logout
            </button>

        </form>

    </nav>

</aside>