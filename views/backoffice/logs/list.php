<?php /* Attend : $logs, $types, $action, $total, $page, $pages */
ad_open('Activity log', 'Logins, account changes and actions of the team. This page only shows them: nothing can be changed here.');
$list = []; foreach ($types as $t) { $list[$t] = ad_event($t); } asort($list); ?>
<section class="box">
  <?php ad_filter('admin_logs', ['type' => ['All actions', $list]], (int) $total, 'entry', 'entries'); ?>
  <?php if (!$logs): ad_empty('No entry'); else: ?>
  <div class="tw"><table><thead><tr><th>Action</th><th>Account</th><th>Date</th><th>Details</th><th>IP address</th></tr></thead><tbody>
  <?php foreach ($logs as $l): $bad = str_contains($l['action'], 'failed') || str_contains($l['action'], 'locked') || str_contains($l['action'], 'delete'); ?>
    <tr><td><?= ad_tag(ad_event($l['action']), $bad ? 'off' : (str_contains($l['action'], 'admin_') ? 'wait' : 'info')) ?></td><td><?= $l['username'] ? e($l['username']) : '<span class="none">no account</span>' ?></td><td class="nw"><?= ad_day($l['created_at'], true) ?></td><td><?= e((string) $l['details']) ?></td><td class="num"><?= e((string) $l['ip']) ?></td></tr>
  <?php endforeach; ?></tbody></table></div><?php ad_pager((int) $page, (int) $pages); endif; ?>
</section>
<?php ad_close(); ?>
