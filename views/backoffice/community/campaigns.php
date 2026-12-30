<?php /* Attend : $campaigns (CampaignModel[]) */
ad_open('Campaigns', 'A campaign gathers events around one subject. Its state follows its dates.', [['Add a campaign', ad_url('admin_campaign_create'), 'go']]); $states = ['en_cours' => 'Ongoing', 'planifiee' => 'Planned', 'terminee' => 'Finished']; $tone = ['en_cours' => 'ok', 'planifiee' => 'wait', 'terminee' => 'info'];
$st = ad_get('state', array_keys($states)); $rows = array_values(array_filter($campaigns, static fn($c) => $st === '' || $c->getStatut() === $st)); $rows = ad_search($rows, ad_get('q'), static fn($c) => $c->getTitre()); [$list, $page, $pages, $total] = ad_slice($rows); ?>
<section class="box">
  <?php ad_filter('admin_campaigns', ['q' => ['Title', null], 'state' => ['All states', $states]], $total, 'campaign', 'campaigns'); ?>
  <?php if (!$list): ad_empty('No campaign matches'); else: ?>
  <div class="tw"><table><thead><tr><th>Campaign</th><th>Dates</th><th>State</th><th>Events</th><th>Support</th><th>Actions</th></tr></thead><tbody>
  <?php foreach ($list as $c): $id = $c->getId(); $n = $c->getTitre(); ?><tr><td><strong><?= e($n) ?></strong></td><td><?= ad_day($c->getDateDebut()) ?> to <?= ad_day($c->getDateFin()) ?></td><td><?= ad_tag($states[$c->getStatut()], $tone[$c->getStatut()]) ?></td><td><a href="<?= ad_url('admin_events', ['campaign' => $id]) ?>"><?= $c->getNbEvents() ?> <?= $c->getNbEvents() === 1 ? 'event' : 'events' ?></a></td><td class="num"><?= $c->getNbSupports() ?> of <?= $c->getSupportGoal() ?><span class="meter"><b style="width:<?= $c->getSupportPercent() ?>%"></b></span></td>
    <td class="acts"><?= ad_edit('campaign', ['id' => $id], $n, 'Open') ?><?= ad_edit('admin_campaign_edit', ['id' => $id], $n) ?><?= ad_do('admin_campaign_delete', $id, 'Delete', ['about' => $n, 'danger' => true, 'confirm' => 'Delete the campaign “' . $n . '”? This cannot be undone.']) ?></td></tr><?php endforeach; ?>
  </tbody></table></div><?php ad_pager($page, $pages); endif; ?>
</section>
<?php ad_close(); ?>
