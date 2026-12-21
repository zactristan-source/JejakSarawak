<?php
/**
 * JejakSarawak - Shared Admin Header
 * Owner: Member 5
 *
 * Calling pages must perform administrator authorization
 * before including this layout.
 */

if (!isset($adminBaseUrl)) {
    throw new LogicException('Admin base URL is required.');
}

$adminPageTitle = $adminPageTitle ?? 'Administration';
$adminActivePage = $adminActivePage ?? '';
$adminDisplayName = $adminDisplayName ?? 'Administrator';

$adminEscape = static function (string $value): string {
    return htmlspecialchars(
        $value,
        ENT_QUOTES | ENT_SUBSTITUTE,
        'UTF-8'
    );
};
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title><?= $adminEscape($adminPageTitle) ?> |
        JejakSarawak Admin</title>

    <link rel="stylesheet"
          href="<?= $adminEscape($adminBaseUrl) ?>assets/css/admin.css">
</head>

<body class="admin-body">

<div class="admin-shell">

    <?php require __DIR__ . '/admin-sidebar.php'; ?>

    <div class="admin-workspace">

        <header class="admin-topbar">

            <div class="admin-topbar-title">
                <?= $adminEscape($adminPageTitle) ?>
            </div>

            <div class="admin-account">
                <?= $adminEscape($adminDisplayName) ?>
            </div>

        </header>

        <main class="admin-main">
