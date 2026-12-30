<?php /* Attend : $form (from world.php), $smart (null until the migration is run) */
if ($smart): $d = static fn(string $x) => date('j F', strtotime($x)); ?>
<div class="jw-smart" id="my-progress">
  <h3>Where your goals are going</h3>
  <?php if (!$smart['goals']): ?><p>You have no goal right now, and that is fine.</p><?php endif; ?>
  <ul class="jw-now"><?php foreach ($smart['goals'] as $g): ?><li>
    <strong><?= e($g['title']) ?></strong>
    <?php if ($g['status'] === 'resting'): ?><small>Resting.</small>
    <?php elseif ($g['eta']): ?><small>At your pace, you may finish around <?= e($d($g['eta'])) ?>.</small>
    <?php else: ?><small>Too early to guess a date.</small><?php endif; ?>
    <?php if ($g['overdue']): ?><p>The date you hoped for, <?= e($d($g['until'])) ?>, has passed. That is fine. You can give it more time, let it rest or let it go.</p>
    <?php elseif ($g['until'] && $g['eta'] && $g['eta'] > $g['until']): ?><p>This may take a little longer than <?= e($d($g['until'])) ?>. You can give it more time.</p>
    <?php elseif ($g['until']): ?><small>Hoped for by <?= e($d($g['until'])) ?></small><?php endif; ?>
    <details<?= $g['overdue'] ? ' open' : '' ?>><summary>More time, or let it go</summary>
      <?= $form('extend', (int) $g['id']) ?><label>Give it more time <select name="days"><option value="7">7 days</option><option value="14">14 days</option><option value="30">30 days</option><option value="0">No date</option></select></label> <button class="mn-btn-soft">Save</button></form>
      <?= $form('letgo', (int) $g['id']) ?><label>Why, if you like <select name="reason"><option value="">I prefer not to say</option><?php foreach (SmartModel::REASONS as $k => $label): ?><option value="<?= e($k) ?>"><?= e($label) ?></option><?php endforeach; ?></select></label> <button class="mn-btn-soft">Let it go</button></form>
    </details>
  </li><?php endforeach; ?></ul>

  <?php if ($smart['letGo']): ?><details><summary>Goals you let go</summary><ul class="jw-now"><?php foreach ($smart['letGo'] as $g): ?><li><strong><?= e($g['title']) ?></strong> <?= $form('revive', (int) $g['id']) ?><button class="mn-btn-soft">Take it up again</button></form></li><?php endforeach; ?></ul></details><?php endif; ?>

  <h3>Two periods side by side</h3>
  <p><?php foreach ([7, 30, 90] as $n): ?><a class="mn-btn-soft"<?= $n === $smart['days'] ? ' aria-current="true"' : '' ?> href="index.php?action=m3_index&amp;compare=<?= $n ?>#my-progress"><?= $n ?> days</a> <?php endforeach; ?></p>
  <table><thead><tr><th></th><th>Last <?= $smart['days'] ?> days</th><th><?= $smart['days'] ?> days before</th></tr></thead><tbody>
    <?php foreach ($smart['compare']['now'] as $label => $v): ?><tr><th scope="row"><?= e($label) ?></th><td><?= $v ?></td><td><?= $smart['compare']['before'][$label] ?></td></tr><?php endforeach; ?>
  </tbody></table>
</div>
<?php endif; ?>
