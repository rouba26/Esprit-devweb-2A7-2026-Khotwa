<?php /* End of every back office page. $pageJs = extra scripts of the page. */ ?>
  </main>
</div>
<script src="<?= so_asset('js/admin.js') ?>"></script>
<?php foreach ($pageJs ?? [] as $f): ?><script src="<?= so_asset($f) ?>"></script><?php endforeach; ?>
</body>
</html>
