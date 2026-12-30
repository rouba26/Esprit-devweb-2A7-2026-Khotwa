<?php // visitors get the general idea, members the whole page
$member = !empty($_SESSION['user_id']); $places = $member ? (require __DIR__ . '/../../../config/journey_world.php')['places'] : []; ?>
<main id="main" class="or-out">
  <section class="or-street">
    <div class="container or-street-in">
      <div class="or-say">
        <h1>Your island grows with every goal.</h1>
        <p>Choose a small goal and take the time you need. Each one you finish adds something to a little world that is yours. A hard day never takes anything away.</p>
        <div class="or-acts"><a class="btn btn-primary" href="index.php?action=m3_index">Start my journey</a><?php if ($member): ?><a class="or-link" href="index.php?action=info&amp;page=smart-orientation">Help me find where to start</a><?php endif; ?></div>
      </div>
      <div class="or-way" data-d="recovery" data-see aria-hidden="true"><img src="assets/world/door-recovery.webp" width="1000" height="1029" alt=""><span><i></i><i></i></span></div>
    </div>
  </section>
  <section class="is-grow">
    <div class="container">
      <h2>From a quiet shore to a whole world</h2>
      <p class="is-lead"><?= $member ? 'This is the same island on the first day, and after 85 goals in our sample world.' : 'The same island on its first day, and much later. Slide to compare.' ?></p>
      <figure class="is-compare" data-compare>
        <img src="assets/world/islands/<?= $member ? 'done' : 'visitor-later' ?>.webp" srcset="assets/world/islands/<?= $member ? 'done' : 'visitor-later' ?>-small.webp 900w, assets/world/islands/<?= $member ? 'done' : 'visitor-later' ?>.webp 1800w" sizes="(max-width:1300px) 100vw, 1240px" width="1800" height="940" alt="The finished island: a house with a tower, a garden full of flowers, animals, and <?= $member ? 'four open islands around it' : 'other islands around it, one still under the clouds' ?>." loading="lazy">
        <img class="is-first" src="assets/world/islands/<?= $member ? 'first' : 'visitor-first' ?>.webp" srcset="assets/world/islands/<?= $member ? 'first' : 'visitor-first' ?>-small.webp 900w, assets/world/islands/<?= $member ? 'first' : 'visitor-first' ?>.webp 1800w" sizes="(max-width:1300px) 100vw, 1240px" width="1800" height="940" alt="The island on the first day: a small house, a bench, some grass. The other islands are under the clouds." loading="lazy">
        <span class="is-tag">First day</span><span class="is-tag is-tag-end"><?= $member ? '85 goals later' : 'Much later' ?></span>
        <span class="is-bar" aria-hidden="true"><svg viewBox="0 0 40 40"><path d="M15 12l-8 8 8 8M25 12l8 8-8 8"/></svg></span>
        <input type="range" min="0" max="100" value="50" aria-label="Slide between the first day and the finished island">
      </figure>
      <?php if ($member): ?><ol class="is-steps">
        <li><img src="assets/world/items/thing-signpost.webp" width="220" height="220" alt="" loading="lazy"><h3>Choose a goal</h3><p>Pick one that suits you or write your own. Small and clear works best.</p></li>
        <li><img src="assets/world/items/thing-sunflowers.webp" width="220" height="220" alt="" loading="lazy"><h3>Mark the days you do it</h3><p>One tap is enough. A day you miss takes nothing away.</p></li>
        <li><img src="assets/world/items/thing-turret.webp" width="220" height="220" alt="" loading="lazy"><h3>See your island change</h3><p>A finished goal lays a stone in the water, and often brings an object or a new friend.</p></li>
      </ol><?php endif; ?>
    </div>
  </section>
  <?php if ($member): ?><section class="is-four">
    <div class="container">
      <h2>Four more islands are waiting</h2>
      <p class="is-lead">Your stones make a path to each one. You choose which way to go first.</p>
      <ul><?php foreach ($places as $k => [$need, $name, $text]): ?><li><img src="assets/world/islands/<?= e($k) ?>.webp" width="720" height="544" alt="" loading="lazy"><h3><?= e($name) ?></h3><p><?= e($text) ?></p><small><?= (int) $need ?> goals to reach it</small></li><?php endforeach; ?></ul>
    </div>
  </section><?php else: ?><section class="is-join">
    <div class="container">
      <h2>The rest is yours to discover</h2>
      <p>Create an account, choose your first small goal and see where your island takes you.</p>
      <div class="or-acts"><a class="btn btn-primary" href="index.php?action=register">Sign up</a><a class="or-link" href="index.php?action=m3_index">I already have an account</a></div>
    </div>
  </section><?php endif; ?>
  <section class="or-trust">
    <div class="container">
      <div class="or-key" aria-hidden="true"><img src="assets/orient/key.webp" width="320" height="560" alt="" loading="lazy"><b>Only yours</b></div>
      <div class="or-private"><h2>Your notes stay yours</h2><p>The words you leave on your island are only shown to you, in your own logbook.</p></div>
      <div class="or-nojudge"><h3>Rest is allowed</h3><p>You can let a goal rest, take it up again later or let it go.</p></div>
      <div class="or-sos"><h3>If a day is too heavy</h3><p>Talk to someone you trust or a professional. In danger, call 190.</p></div>
    </div>
  </section>
</main>
