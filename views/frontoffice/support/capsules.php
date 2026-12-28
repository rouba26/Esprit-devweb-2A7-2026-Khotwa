<?php
$pageTitle = 'Letters for later';
$supTab = 'capsules';
require __DIR__ . '/_top.php';
?>
<div class="sup-letter">
  <header><h1>A letter for later</h1>
    <p class="mn-lead">Write to the person you will be. The letter stays sealed until the day you choose, and nobody else can read it, not even the team.</p>
    <img src="assets/world/pen.webp" alt="" aria-hidden="true"></header>
  <form method="post" action="index.php?action=support_capsules" data-sp-validate class="sup-pad sup-sheet">
    <?= csrf_field() ?><?php render_errors($errors ?? []); ?>
    <label for="lettre">Dear me,</label>
    <textarea id="lettre" name="lettre" rows="8" maxlength="2000" data-count><?= e($_POST['lettre'] ?? '') ?></textarea>
    <div class="sup-starts" data-starts="lettre" hidden><button type="button">Today I managed to</button><button type="button">Do not forget that</button><button type="button">When you read this, I hope</button></div>
    <div class="sup-when">
      <label for="date_cible">Open it on</label>
      <input type="date" id="date_cible" name="date_cible" min="<?= e($minDate) ?>" value="<?= e($_POST['date_cible'] ?? '') ?>">
      <div data-dates="date_cible" hidden><?php foreach (['+1 month' => 'In a month', '+3 months' => 'In 3 months', '+6 months' => 'In 6 months', '+1 year' => 'In a year'] as $w => $t): ?><button type="button" data-date="<?= date('Y-m-d', strtotime($w)) ?>"><?= $t ?></button><?php endforeach; ?></div>
    </div>
    <button class="btn btn-primary" type="submit">Seal the letter</button>
  </form>
</div>

<section class="sup-post-box"><h2>My letters</h2>
  <?php if (!$capsules): ?><p>No letter yet. The first one will wait for you here.</p><?php endif; ?>
  <div class="sup-envs">
    <?php foreach ($capsules as $c): $sealed = $c->getContenu() === null; $left = (int) ceil((strtotime((string) $c->getDateCible()) - time()) / 86400); ?>
      <article class="<?= $sealed ? 'sup-env is-big' : 'sup-opened' ?>">
        <?php if ($sealed): ?><img src="assets/world/seal.webp?v=3" alt=""><p><strong><?= e(date('j F Y', strtotime((string) $c->getDateCible()))) ?></strong><?= $left > 0 ? 'opens in ' . $left . ($left === 1 ? ' day' : ' days') : '' ?></p>
        <?php else: ?><span>Written on <?= e(date('j F Y', strtotime($c->getCreatedAt()))) ?></span><p class="or-hand">Dear me,<br><?= nl2br(e($c->getContenu())) ?></p><?php endif; ?>
        <form method="post" action="index.php?action=post_delete" data-confirm="Permanently delete this letter?"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $c->getId() ?>"><input type="hidden" name="back" value="capsules"><button class="or-link" type="submit">Delete</button></form>
      </article>
    <?php endforeach; ?>
  </div>
</section>
<?php require __DIR__ . '/_bottom.php'; ?>
