<?php
/* M4 · Feature 1: Mes Mots — read, copy, download or delete a saved letter (author only). */
$pageTitle = 'My letter';
$supTab = 'mes_mots';
$pageStyle = 'css/mes-mots.css';
require __DIR__ . '/_top.php';
?>
<section class="mm-wrap">
  <header class="mm-head">
    <h1>Letter for a <?= e(mb_strtolower($letter->recipientLabel())) ?></h1>
    <p>Saved privately on <?= e(date('j F Y', strtotime($letter->getCreatedAt()))) ?>. Only you can read or delete it. Nothing was sent automatically.</p>
  </header>

  <article class="mm-card">
    <div class="mm-letter-text" data-mm-view-body><?= nl2br(e($letter->getBody())) ?></div>
    <div class="mm-actions">
      <button class="btn btn-primary" type="button" data-mm-view-copy>Copy</button>
      <a class="btn mm-btn-soft" href="index.php?action=mes_mots_download&amp;id=<?= $letter->getId() ?>">Download</a>
      <a class="btn mm-btn-soft" href="index.php?action=mes_mots">Back to My Words</a>
      <form method="post" action="index.php?action=mes_mots_delete" data-confirm="Delete this letter permanently?">
        <?= csrf_field() ?>
        <input type="hidden" name="id" value="<?= $letter->getId() ?>">
        <button class="btn mm-btn-danger" type="submit">Delete</button>
      </form>
    </div>
    <p class="mm-note" data-mm-view-status hidden role="status"></p>
  </article>
</section>
<script defer src="<?= so_asset('js/mes-mots.js') ?>"></script>
<?php require __DIR__ . '/_bottom.php'; ?>
