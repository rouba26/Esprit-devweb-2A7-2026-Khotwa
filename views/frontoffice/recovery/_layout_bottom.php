</main>
<?php require __DIR__.'/../includes/public_footer.php'; ?><script src="js/m3.js" defer></script><script src="<?= so_asset('js/khotwa-places.js') ?>" defer></script><?php foreach (($journeyJs ?? []) as $js): ?><script src="<?= e($js) ?>" defer></script><?php endforeach; ?><?php require __DIR__.'/../includes/scripts.php'; ?>
<script src="js/home-template.js?v=58"></script>
</body></html>
