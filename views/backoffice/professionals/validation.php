<?php /* Attend : $pending (UserModel[]), $approved (rows) */
ad_open('Professionals', 'Check the registration or diploma number before you approve. Only approved professionals appear in the Medical Network.', [['Add a professional', ad_url('admin_user_create')]]);
$rows = ad_search($approved, ad_get('q'), static fn($r) => $r['username'] . ' ' . $r['ville'] . ' ' . speciality_label($r['specialite'])); $spec = ad_get('spec');
if ($spec !== '') { $rows = array_values(array_filter($rows, static fn($r) => $r['specialite'] === $spec)); }
[$list, $page, $pages, $total] = ad_slice($rows); $specs = []; foreach (array_unique(array_column($approved, 'specialite')) as $s) { if ($s) { $specs[$s] = speciality_label($s); } } ?>
<?php if ($pending): ?>
<div class="pros"><?php foreach ($pending as $p): ?>
  <section class="box"><div class="person"><img src="<?= e(avatar_url($p->getPhoto())) ?>" alt=""><h2><?= e($p->getUsername()) ?></h2></div>
    <dl class="facts"><dt>Number</dt><dd><strong><?= e((string) $p->getNumeroOrdre()) ?></strong></dd><dt>Specialty</dt><dd><?= e(speciality_label($p->getSpecialite())) ?></dd><dt>City</dt><dd><?= e((string) $p->getVille()) ?></dd><dt>Phone</dt><dd><?= e((string) $p->getTelephone()) ?></dd><dt>Email</dt><dd><?= e($p->getEmail()) ?></dd><dt>Asked on</dt><dd><?= ad_day($p->getCreatedAt()) ?></dd><?php if ($p->getDescription()): ?><dt>About</dt><dd><?= nl2br(e($p->getDescription())) ?></dd><?php endif; ?></dl>
    <form method="post" action="<?= ad_url('admin_pro_decision') ?>"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $p->getId() ?>"><button class="btn btn-go" name="decision" value="valider">Approve</button><button class="btn btn-no" name="decision" value="refuser" data-confirm="Decline <?= e($p->getUsername()) ?>? The request and the account are deleted.">Decline</button></form>
  </section><?php endforeach; ?></div>
<?php else: ?><p class="note">No request is waiting. New ones appear here.</p><?php endif; ?>
<section class="box"><h2>Approved professionals</h2>
  <?php ad_filter('admin_pros', ['q' => ['Name or city', null], 'spec' => ['All specialties', $specs]], $total, 'professional', 'professionals'); ?>
  <?php if (!$list): ad_empty('No professional matches'); else: ?>
  <div class="tw"><table><thead><tr><th>Professional</th><th>Specialty</th><th>City</th><th>Number</th><th>Appointments</th><th>State</th><th>Actions</th></tr></thead><tbody>
  <?php foreach ($list as $r): ?><tr>
    <td><span class="person"><img src="<?= e(avatar_url($r['photo'])) ?>" alt=""><span><strong><?= e($r['username']) ?></strong><small><?= e((string) $r['telephone']) ?></small></span></span></td>
    <td><?= e(speciality_label($r['specialite'])) ?></td><td><?= e((string) $r['ville']) ?></td><td><?= e((string) $r['numero_ordre']) ?></td>
    <td class="num"><?= (int) $r['rdv'] ?><?php if ((int) $r['coming']): ?><small><?= (int) $r['coming'] ?> confirmed ahead</small><?php endif; ?></td>
    <td><?= $r['actif'] ? ad_tag('Listed', 'ok') : ad_tag('Blocked', 'off') ?></td>
    <td class="acts"><?= ad_edit('admin_user_edit', ['id' => $r['id']], $r['username']) ?><?= ad_do('admin_user_toggle', (int) $r['id'], $r['actif'] ? 'Block' : 'Unblock', ['about' => $r['username'], 'fields' => ['from' => 'pros']] + ($r['actif'] ? ['confirm' => $r['username'] . ' will not be able to log in and leaves the public list. Appointments already made are kept.'] : [])) ?></td>
  </tr><?php endforeach; ?></tbody></table></div><?php ad_pager($page, $pages); endif; ?>
</section>
<?php ad_close(); ?>
