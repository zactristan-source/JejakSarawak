<?php
/**
 * JejakSarawak - Shared Admin Sidebar
 * Owner: Member 5
 */

$adminNavigation = [
    [
        'key' => 'dashboard',
        'label' => 'Dashboard',
        'path' => null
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
        'path' => null
    ],
    [
        'key' => 'orders',
        'label' => 'Orders',
        'path' => null
    ],
    [
        'key' => 'reports',
        'label' => 'Sales Reports',
        'path' => null
    ]
];
?>

<aside class="admin-sidebar">

    <div class="admin-brand">
        JejakSarawak
    </div>

    <nav class="admin-nav" aria-label="Admin navigation">

        <?php foreach ($adminNavigation as $item): ?>

            <?php
            $isActive = $adminActivePage === $item['key'];

            $isAvailable = $item['path'] !== null
                && is_file(
                    dirname(__DIR__) . '/' . $item['path']
                );
            ?>

            <?php if ($isAvailable): ?>

                <a href="<?= $adminEscape(
                    $adminBaseUrl . $item['path']
                ) ?>"
                   class="<?= $isActive ? 'active' : '' ?>"
                   <?= $isActive ? 'aria-current="page"' : '' ?>>

                    <?= $adminEscape($item['label']) ?>

                </a>

            <?php else: ?>

                <span class="admin-nav-disabled"
                      aria-disabled="true">

                    <?= $adminEscape($item['label']) ?>

                </span>

            <?php endif; ?>

        <?php endforeach; ?>

    </nav>

</aside>