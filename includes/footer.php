<?php
/**
 * Shared JejakSarawak page footer.
 *
 * Optional $pageScripts entries are filenames inside assets/js/.
 */
?>
<footer class="site-footer">
    <p>&copy; <?= date('Y') ?> JejakSarawak. All rights reserved.</p>
</footer>

<?php foreach (($pageScripts ?? []) as $script): ?>
    <?php
    if (!is_string($script) || $script === '' || basename($script) !== $script) {
        continue;
    }
    ?>
    <script src="<?= e(url('/assets/js/' . $script)) ?>" defer></script>
<?php endforeach; ?>

</body>
</html>
