<?php /* Attend : $e (EventModel), $rows [username, created_at] */
ad_open($e->getTitre(), count($rows) . ' registered, ' . $e->getCapacite() . ' places. Only usernames are shown.', [['Export as CSV', ad_url('event_export', ['id' => $e->getId()])]], ['Events', ad_url('admin_events')]); ?>
<section class="box"><?php if (!$rows): ad_empty('Nobody has registered yet'); else: ?><div class="tw"><table><thead><tr><th>Member</th><th>Registered on</th></tr></thead><tbody><?php foreach ($rows as $r): ?><tr><td><strong><?= e($r['username']) ?></strong></td><td class="nw"><?= ad_day($r['created_at'], true) ?></td></tr><?php endforeach; ?></tbody></table></div><?php endif; ?></section>
<?php ad_close(); ?>
