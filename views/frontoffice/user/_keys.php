<?php /* the key rack: $keys = [action, name, line written on the tag] */ ?>
<nav class="hm-rack" aria-label="My KHOTWA">
  <?php foreach ($keys as $i => $k): ?>
    <a class="k<?= $i % 4 ?>" href="index.php?action=<?= $k[0] ?>"><img src="assets/orient/key.webp" width="320" height="560" alt=""><span><strong><?= e($k[1]) ?></strong><small><?= e($k[2]) ?></small></span></a>
  <?php endforeach; ?>
</nav>
