<?php /* Attend : $stats (accounts), $over (OverviewModel) */
ad_open('Dashboard', 'What needs you today, then one line for each module.');
$wait = ad_waiting(); $todo = [];
$say = static function (int $n, string $one, string $many, string $why, string $link, string $do) use (&$todo) { if ($n > 0) { $todo[] = [$n, $n === 1 ? $one : $many, $why, $link, $do]; } };
$say($wait['admin_pros'], 'professional waits for approval', 'professionals wait for approval', 'They cannot receive appointments before that.', ad_url('admin_pros'), 'Check');
$say($wait['admin_support_moderation'], 'message was reported', 'messages were reported', 'Members asked the team to read them.', ad_url('admin_support_moderation', ['statut' => 'signale']), 'Read');
$say($wait['admin_lessons'], 'lesson is a draft', 'lessons are drafts', 'Members see a lesson once you publish it.', ad_url('admin_lessons', ['statut' => 'brouillon']), 'Review');
$say($over['unanswered'], 'appointment request has no answer yet', 'appointment requests have no answer yet', 'The professional answers it; you can cancel it if needed.', ad_url('admin_appointments', ['statut' => 'en_attente']), 'See');
$say((int) $stats['echecs24'], 'failed login since yesterday', 'failed logins since yesterday', 'Many at once can mean someone is guessing passwords.', ad_url('admin_logs', ['type' => 'login_failed']), 'See'); ?>
<div class="two">
  <section class="box"><h2>To do</h2>
    <?php if (!$todo): ?><p class="hint">Nothing is waiting for you.</p><?php else: ?>
    <ul class="todo"><?php foreach ($todo as [$n, $text, $why, $link, $do]): ?><li><b><?= $n ?></b><p><?= e($text) ?><small><?= e($why) ?></small></p><a class="do" href="<?= $link ?>"><?= e($do) ?><span class="sr"> <?= e($text) ?></span></a></li><?php endforeach; ?></ul><?php endif; ?>
  </section>
  <section class="box"><div class="box-h"><h2>Site rating</h2><a class="do" href="<?= ad_url('admin_ratings') ?>">All ratings</a></div>
    <?php if ($over['rating']['avg'] === null): ?><p class="hint">No rating yet. Members can rate the site at the bottom of a page.</p>
    <?php else: ?><p class="rate"><b><?= ad_num($over['rating']['avg']) ?></b> out of 5, from <?= $over['rating']['n'] ?> <?= $over['rating']['n'] === 1 ? 'rating' : 'ratings' ?></p><?php endif; ?>
  </section>
</div>
<section class="box"><h2>Modules</h2>
  <ul class="mods"><?php foreach (ad_nav() as $key => $s): if (!$s[2]) { continue; } $first = array_key_first($s[3]); ?>
    <li><?= ad_icon($s[1]) ?><h3><a href="<?= ad_url($first) ?>"><?= e($s[0]) ?></a></h3>
      <p><?= implode(', ', array_map(static fn($f) => '<b>' . $f[0] . '</b> ' . e($f[0] === 1 ? $f[1] : $f[2]), $over['modules'][$key])) ?></p>
      <div class="acts"><?php foreach ($s[3] as $act => $tab): if ($act === $first) { continue; } ?><a class="do" href="<?= ad_url($act) ?>"><?= e($tab[0]) ?></a><?php endforeach; ?></div></li>
  <?php endforeach; ?></ul>
</section>
<?php ad_nums([['Accounts', (int) $stats['total'], ad_url('admin_users')], ['Members', (int) $stats['byRole']['user'], ad_url('admin_users', ['role' => 'user'])], ['Professionals', (int) $stats['byRole']['professional'], ad_url('admin_users', ['role' => 'professional'])],
    ['Administrators', (int) $stats['byRole']['admin'], ad_url('admin_users', ['role' => 'admin'])], ['Blocked', (int) $stats['bloques'], ad_url('admin_users', ['etat' => 'bloque'])]]); ?>
<div class="two">
  <section class="box"><h2>New accounts, last 6 months</h2><?php ad_cols(ad_months($stats['months']), 'new accounts'); ?></section>
  <section class="box"><h2>Logins, last 7 days</h2><?php $days = []; foreach ($stats['days'] as $d => $c) { $days[date('D j', strtotime($d))] = (int) $c; } ad_cols($days, 'logins'); ?></section>
</div>
<?php ad_close(); ?>
