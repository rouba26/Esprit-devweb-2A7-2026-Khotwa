<?php
/* The myth or fact of the day, on a card you turn over. Expects $myth (array|null) and $mythBack ('academy' or 'progress'). */
if (!$myth) { return; }
$answered = $myth['answer'] !== null;
?>
<section class="lb-myth<?= $answered ? ' is-answered' : '' ?>" aria-labelledby="myth-title">
  <?php if (!$answered): ?>
    <h2 id="myth-title">Myth or fact?</h2>
    <p class="lb-say"><?= e($myth['statement']) ?></p>
    <form method="post" action="index.php?action=myth_answer"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $myth['id'] ?>"><input type="hidden" name="back" value="<?= e($mythBack ?? 'academy') ?>">
      <button type="submit" name="answer" value="myth" class="mn-btn-soft">It's a myth</button><button type="submit" name="answer" value="fact" class="mn-btn-soft">It's a fact</button></form>
    <small>Choose to turn the card over.</small>
  <?php else: ?>
    <h2 id="myth-title"><?= (int) $myth['is_fact'] ? 'It is a fact' : 'It is a myth' ?></h2>
    <p><q><?= e($myth['statement']) ?></q></p>
    <p class="lb-why"><?= e($myth['explanation']) ?></p>
    <small><?= (int) $myth['correct'] ? 'You had it right.' : 'Many people think so too.' ?> A new card comes tomorrow.</small>
  <?php endif; ?>
</section>
