</main>
<?php require_once FRONT_INC . 'public_footer.php'; require_once FRONT_INC . 'scripts.php'; ?>
<script src="js/home-template.js?v=58"></script>
<script src="<?= so_asset('js/edu.js') ?>"></script>
<script src="<?= so_asset('js/khotwa-places.js') ?>"></script>
<?php foreach ($eduScripts ?? [] as $src): ?><script src="<?= e($src) ?>"></script><?php endforeach; ?>
</body>
</html>
