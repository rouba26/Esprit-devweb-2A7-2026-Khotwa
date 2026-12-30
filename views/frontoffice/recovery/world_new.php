<?php
$isJourneyHome = true; $place = 'world';
$journeyJs = [so_asset('js/khotwa-world.js')];
require __DIR__ . '/_layout_top.php'; ?>
<section class="jw jw-new" id="world" aria-labelledby="jw-new-title">
  <div class="jw-stage"><img class="jw-poster" src="assets/world/meadow.webp" width="1600" height="900" alt=""><canvas id="jw-canvas" role="img" aria-label="A preview of your island. It changes with your choices."></canvas></div>
  <form class="jw-sheet is-open jw-make" method="post" action="index.php?action=jw_new" id="jw-make">
    <?= csrf_field() ?>
    <header><h1 id="jw-new-title">Make a place of your own</h1><p class="jw-first">An island at sea, and it is yours. It will grow with what you do, at your pace. You can change everything later.</p></header>
    <div class="jw-scroll">
      <fieldset data-step><legend>Where is it?</legend><div class="jw-choices">
        <?php foreach ($c['lands'] as $k => [$n, $t]): ?><label><input type="radio" name="land" value="<?= $k ?>" <?= $k === 'meadow' ? 'checked' : '' ?>><span><strong><?= e($n) ?></strong><small><?= e($t) ?></small></span></label><?php endforeach; ?></div></fieldset>
      <fieldset data-step><legend>Where will you live?</legend><div class="jw-choices is-pics">
        <?php foreach ($c['homes'] as $k => $n): ?><label><input type="radio" name="home" value="<?= $k ?>" <?= $k === 'cottage' ? 'checked' : '' ?>><span><img src="assets/world/items/home-<?= $k ?>.webp" width="220" height="220" alt=""><strong><?= e($n) ?></strong></span></label><?php endforeach; ?></div>
        <?php foreach (['roof' => ['roofs', 'Roof'], 'door' => ['doors', 'Door']] as $f => [$list, $lab]): ?><p class="jw-lab" id="lab-<?= $f ?>"><?= $lab ?></p><div class="jw-dots" role="radiogroup" aria-labelledby="lab-<?= $f ?>"><?php foreach ($c[$list] as $k => $n): ?><label title="<?= e($n) ?>"><input type="radio" name="<?= $f ?>" value="<?= $k ?>" <?= $k === array_key_first($c[$list]) ? 'checked' : '' ?>><span class="c-<?= $f ?>-<?= $k ?>"><b class="sr-only"><?= e($n) ?></b></span></label><?php endforeach; ?></div><?php endforeach; ?></fieldset>
      <fieldset data-step><legend>Who comes with you?</legend><div class="jw-choices is-pics">
        <?php foreach ($c['starters'] as $k): ?><label><input type="radio" name="companion" value="<?= $k ?>" <?= $k === 'cat' ? 'checked' : '' ?>><span><img src="assets/world/items/pal-<?= $k ?>.webp" width="220" height="220" alt=""><strong><?= e($c['companions'][$k]) ?></strong></span></label><?php endforeach; ?></div>
        <label class="jw-field"><span>Its name <em>if you like</em></span><input type="text" name="companion_name" maxlength="24" autocomplete="off"></label></fieldset>
      <fieldset data-step><legend>What are you working on?</legend><p class="jw-help">This only helps to suggest goals that fit you. Nobody else sees it, and you can change it.</p><div class="jw-choices is-rows">
        <?php foreach ($c['focuses'] as $k => $n): ?><label><input type="radio" name="focus" value="<?= $k ?>" <?= $k === 'none' ? 'checked' : '' ?>><span><strong><?= e($n) ?></strong></span></label><?php endforeach; ?></div>
        <p class="jw-lab">Where would help be welcome? <em>up to three</em></p><div class="jw-chips"><?php foreach ($c['themes'] as $k => $n): ?><label><input type="checkbox" name="needs[]" value="<?= $k ?>"><span><?= e($n) ?></span></label><?php endforeach; ?></div>
        <p class="jw-lab">Do you see a professional about it?</p><div class="jw-chips"><?php foreach (['yes' => 'Yes', 'no' => 'Not yet', 'unsaid' => 'I would rather not say'] as $k => $n): ?><label><input type="radio" name="care" value="<?= $k ?>" <?= $k === 'unsaid' ? 'checked' : '' ?>><span><?= $n ?></span></label><?php endforeach; ?></div>
        <p class="jw-care">If you drink alcohol or use a substance every day, please do not stop suddenly on your own. It can be dangerous. A <a href="index.php?action=medical_network">doctor</a> can plan it safely with you.</p></fieldset>
      <fieldset data-step><legend>What is its name?</legend><label class="jw-field"><span>Name of your island</span><input type="text" name="name" maxlength="40" value="My island" autocomplete="off"></label>
        <p class="jw-help">Each goal you finish will lay a stone in the water, towards islands you cannot see yet. A missed day never takes anything away. On hard days a blue flower opens and gives light at night.</p></fieldset>
    </div>
    <footer><button type="button" class="mn-btn-soft" data-back hidden>Back</button><button type="button" class="btn btn-primary" data-next hidden>Next</button><button type="submit" class="btn btn-primary" data-last>Step onto my island</button></footer>
  </form>
</section>
<?php require __DIR__ . '/_layout_bottom.php'; ?>
