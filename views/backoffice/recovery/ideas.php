<?php /* Attend : $list, $page, $pages, $total, $themes, $focuses, $use (code => [picked, reached], or null while too few members) */
ad_open('Suggested goals', 'The goals members can choose for their island. Hiding or editing one never changes the goals they already have.', [['Add a goal', ad_url('m3_admin_idea_form'), 'go']]);
$name = static fn(array $l, $c): string => is_array($l[$c] ?? null) ? (string) ($l[$c][0] ?? $l[$c]['name'] ?? $c) : (string) ($l[$c] ?? $c); $th = []; foreach ($themes as $c => $x) { $th[$c] = $name($themes, $c); }
$do = static function (string $act, array $r, string $label, array $o = []): string { return ad_do($act, 0, $label, $o + ['about' => $r['title'], 'fields' => ['code' => $r['code']]]); }; ?>
<section class="box">
  <?php ad_filter('m3_admin_ideas', ['q' => ['Words in the goal', null], 'theme' => ['All subjects', $th], 'state' => ['All goals', ['shown' => 'Suggested', 'hidden' => 'Hidden', 'edited' => 'Edited', 'own' => 'Added by the team']]], $total, 'goal', 'goals'); ?>
  <?php if (!$list): ad_empty('No goal matches'); else: ?>
  <div class="tw"><table><thead><tr><th>Goal</th><th>Subject</th><th>For</th><th>Rhythm</th><?php if ($use !== null): ?><th>Chosen</th><th>Reached</th><?php endif; ?><th>State</th><th>Actions</th></tr></thead><tbody>
  <?php foreach ($list as $r): $u = $use[$r['code']] ?? [0, 0]; ?><tr><td><strong><?= e($r['title']) ?></strong><small><?= e($r['why']) ?></small></td><td><?= e($th[$r['theme']] ?? $r['theme']) ?></td><td><?= $r['focus'] === '' ? 'Everyone' : e($name($focuses, $r['focus'])) ?></td><td class="nw"><?= $r['rhythm'] === 'once' ? 'Once' : (int) $r['times'] . ($r['rhythm'] === 'daily' ? ' days' : ' weeks') ?><small><?= e(ucfirst($r['size'])) ?> goal</small></td>
    <?php if ($use !== null): ?><td class="num"><?= $u[0] ?></td><td class="num"><?= $u[1] ?></td><?php endif; ?>
    <td><?= $r['active'] ? ad_tag('Suggested', 'ok') : ad_tag('Hidden', 'off') ?><?php if ($r['state'] !== 'original'): ?><small><?= $r['state'] === 'own' ? 'added by the team' : 'edited' ?></small><?php endif; ?></td>
    <td class="acts"><?= ad_edit('m3_admin_idea_form', ['code' => $r['code']], $r['title']) ?><?= $do('m3_admin_idea_toggle', $r, $r['active'] ? 'Hide' : 'Suggest again') ?><?php if ($r['state'] === 'edited'): ?><?= $do('m3_admin_idea_delete', $r, 'Restore original', ['confirm' => 'Put back the original text of “' . mb_strimwidth($r['title'], 0, 60, '…') . '”?']) ?><?php elseif ($r['state'] === 'own'): ?><?= $do('m3_admin_idea_delete', $r, 'Delete', ['danger' => true, 'confirm' => 'Delete this goal? Members who already have it keep it.']) ?><?php endif; ?></td></tr><?php endforeach; ?>
  </tbody></table></div><?php ad_pager($page, $pages); endif; ?>
</section>
<?php ad_close(); ?>
