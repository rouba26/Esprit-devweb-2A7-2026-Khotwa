<?php /* Attend : $rows, $k */
ad_open('Patterns', 'Habits the self-assessment can recognise, such as use linked to stress. You can change the words and how strict the match is.'); ?>
<section class="box"><div class="tw"><table><thead><tr><th>Pattern</th><th>Topic</th><th>Match needed</th><th>Recognised for</th><th>State</th><th>Actions</th></tr></thead><tbody>
  <?php foreach ($rows as $r): ?><tr><td><strong><?= e($r['nom']) ?></strong><small><?= e($r['description']) ?></small></td><td><?= $r['categorie'] ? so_cat($r['categorie']) : 'All' ?></td><td class="num"><?= ad_num($r['seuil']) ?>%</td>
    <td class="nw"><?= (int) $r['seen'] >= $k ? (int) $r['seen'] . ' people' : '<span class="none">fewer than ' . (int) $k . ' people</span>' ?></td><td><?= $r['actif'] ? ad_tag('In use', 'ok') : ad_tag('Off', 'off') ?></td>
    <td class="acts"><?= ad_edit('admin_so_pattern_form', ['id' => $r['id']], $r['nom']) ?><?= ad_do('admin_so_pattern_toggle', (int) $r['id'], $r['actif'] ? 'Turn off' : 'Turn on', ['about' => $r['nom']]) ?></td></tr><?php endforeach; ?>
</tbody></table></div></section>
<p class="hint">A change applies to the next self-assessments. Results already given stay as they were.</p>
<?php ad_close(); ?>
