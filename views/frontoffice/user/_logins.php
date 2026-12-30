<?php /* the visitors' book: $history */ ?>
<section class="hm-book">
  <div><h2>Visitors' book</h2><p>Every time your account was opened. If a line is not you, <a href="index.php?action=profile_edit">change your password</a>.</p></div>
  <?php if (!$history): ?><p>No logins recorded yet.</p><?php else: ?>
  <ol>
    <?php foreach ($history as $k => $h): $t = strtotime($h['created_at']); ?>
      <li><span class="or-hand"><?= e($t ? date('j M Y, H:i', $t) : $h['created_at']) ?></span><span>IP <?= e($h['ip']) ?><?= $k === 0 ? ', this visit' : '' ?></span></li>
    <?php endforeach; ?>
  </ol><?php endif; ?>
</section>
