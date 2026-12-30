<?php /* expects: $c (CampaignModel), $supportFrom ('list' or 'page') */ ?>
<div class="com-support">
  <div class="com-support-head">
    <strong><?= $c->getNbSupports() ?></strong>
    <span>of <?= $c->getSupportGoal() ?> stickers</span>
  </div>
  <div class="com-meter is-gold" role="img" aria-label="<?= $c->getSupportPercent() ?>% of the supporter goal"><i style="width:<?= $c->getSupportPercent() ?>%"></i></div>
  <?php if ($c->getStatut() !== 'terminee' || $c->isSupportedByMe()): ?>
    <form method="post" action="index.php?action=campaign_support">
      <?= csrf_field() ?><input type="hidden" name="id" value="<?= $c->getId() ?>"><input type="hidden" name="from" value="<?= e($supportFrom) ?>">
      <button type="submit" class="com-support-btn" aria-pressed="<?= $c->isSupportedByMe() ? 'true' : 'false' ?>">
        <svg viewBox="0 0 24 24" width="18" height="18" aria-hidden="true"><path d="M12 20s-7-4.4-7-10a4 4 0 0 1 7-2.6A4 4 0 0 1 19 10c0 5.6-7 10-7 10z" fill="<?= $c->isSupportedByMe() ? 'currentColor' : 'none' ?>" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"/></svg>
        <?= $c->isSupportedByMe() ? 'My sticker is on it' : 'Add my sticker' ?>
      </button>
    </form>
  <?php endif; ?>
</div>
