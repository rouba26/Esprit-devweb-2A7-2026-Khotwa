<?php
/* Back Office · M4 · Feature 2: Les Échos approval queue. */
ad_open('Les Échos', 'Approve or remove anonymous messages that authors consented to share in Les Échos. Only public, visible messages appear here.');
?>
<?php if (!$rows): ?>
  <?php ad_empty('No messages waiting for Les Échos', 'When a member ticks the consent box on a public circle message, it will appear here for review.'); ?>
<?php else: ?>
  <section class="box">
    <table class="tbl">
      <thead><tr><th>Message</th><th>Circle</th><th>Status</th><th>AI vector</th><th>Helped</th><th>Actions</th></tr></thead>
      <tbody>
        <?php foreach ($rows as $r): ?>
          <tr>
            <td><?= e(mb_strimwidth((string) $r['contenu'], 0, 180, '…')) ?></td>
            <td><?= e((string) $r['group_name']) ?></td>
            <td><?= ad_tag($r['status'] === 'approved' ? 'Approved' : 'Pending', $r['status'] === 'approved' ? 'ok' : 'wait') ?></td>
            <td><?= $r['has_embedding'] ? ad_tag('Ready', 'info') : ad_tag('Keyword fallback', 'off') ?></td>
            <td><?= (int) $r['helpful_count'] ?></td>
            <td>
              <div class="acts">
                <?php if ($r['status'] !== 'approved'): ?>
                  <?= ad_do('admin_echo_decision', (int) $r['id'], 'Approve', ['name' => 'decision', 'value' => 'approve', 'about' => 'echo #' . $r['id']]) ?>
                <?php endif; ?>
                <?= ad_do('admin_echo_decision', (int) $r['id'], 'Withdraw', ['name' => 'decision', 'value' => 'withdraw', 'danger' => true, 'confirm' => 'Remove this message from Les Échos?', 'about' => 'echo #' . $r['id']]) ?>
              </div>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </section>
<?php endif; ?>
<?php ad_close(); ?>
