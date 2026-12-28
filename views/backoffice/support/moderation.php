<?php /* Attend : $posts, $total, $page, $pages */
ad_open('Moderation', 'Messages members reported, and messages already hidden. You see the real author, even when the message is anonymous: keep it to yourself.'); ?>
<section class="box">
  <?php ad_filter('admin_support_moderation', ['statut' => ['Reported and hidden', ['signale' => 'Reported', 'masque' => 'Hidden']]], (int) $total, 'message', 'messages'); ?>
  <?php if (!$posts): ad_empty('Nothing to read', 'Reported messages appear here.'); else: ?>
  <div class="tw"><table><thead><tr><th>Message</th><th>Author</th><th>Circle</th><th>Date</th><th>Reports</th><th>State</th><th>Actions</th></tr></thead><tbody>
  <?php foreach ($posts as $p): $hid = $p->getStatut() === 'masque'; $id = $p->getId(); $by = (string) $p->getAuthorName(); $o = static fn(string $d, array $m = []) => $m + ['name' => 'decision', 'value' => $d, 'about' => 'message of ' . $by]; ?>
    <tr><td><p class="msg"><?= e((string) $p->getContenu()) ?></p><?php if ($p->isReply()): ?><small>a reply</small><?php endif; ?></td><td><?= e($by) ?><?php if ($p->getAnonyme()): ?><small>posted anonymously</small><?php endif; ?><?php if ($p->getAuthorRole() === 'professional'): ?><small>professional</small><?php endif; ?></td><td><?= e($p->getGroupName() ?? 'none') ?></td><td class="nw"><?= ad_day($p->getCreatedAt(), true) ?></td><td class="num"><?= $p->getNbSignalements() ?></td><td><?= $hid ? ad_tag('Hidden', 'off') : ad_tag('Reported', 'wait') ?></td>
      <td class="acts"><?php if (!$hid): ?><?= ad_do('admin_post_decision', $id, 'Hide', $o('masquer')) ?><?php endif; ?><?= ad_do('admin_post_decision', $id, $hid ? 'Show again' : 'Keep it', $o('retablir')) ?><?= ad_do('admin_post_decision', $id, 'Delete', $o('supprimer', ['danger' => true, 'confirm' => 'Delete this message? This cannot be undone.'])) ?><?= ad_do('admin_post_decision', $id, 'Block the author', $o('bloquer', ['danger' => true, 'confirm' => 'Block ' . $by . '? They will not be able to log in. You can unblock them in Accounts.'])) ?></td></tr>
  <?php endforeach; ?></tbody></table></div><?php ad_pager((int) $page, (int) $pages); endif; ?>
</section>
<p class="hint">Letters to later and My future self are private. The team never sees them.</p>
<?php ad_close(); ?>
