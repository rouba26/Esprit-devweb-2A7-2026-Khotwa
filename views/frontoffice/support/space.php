<?php
/* My little light: a companion that lives on the window sill and reacts to the mood (js/khotwa-companion.js, css/place-companion.css). */
$pageTitle = 'My little light';
$supTab = 'space';
$pageStyle = 'css/place-companion.css';
require __DIR__ . '/_top.php';
$hour = (int) date('G');
$hello = $hour < 12 ? 'Good morning' : ($hour < 18 ? 'Good afternoon' : 'Good evening');
$sky = $hour < 6 || $hour >= 19 ? 'night' : ($hour < 12 ? 'morning' : ($hour < 17 ? 'day' : 'sunset'));   // the window shows the same time of day
$current = $today ? (int) $today['mood'] : 0;
$checked = count($history);
$notes = array_filter($history, static fn($h) => trim((string) ($h['note'] ?? '')) !== '');
krsort($notes);
$pet = $companion ?? ['name' => '', 'color' => 'honey', 'form' => 'flame', 'wear' => 'none'];
$feels = [   // small words about the day: they change how the companion stays, nothing is saved
    'anxious' => ['Anxious', 'low'], 'sad' => ['Sad', 'low'], 'angry' => ['Angry', 'low'], 'lonely' => ['Lonely', 'low'], 'tired' => ['Tired', 'low mid'], 'craving' => ['Craving', 'low mid'],
    'calm' => ['Calm', 'mid high'], 'hopeful' => ['Hopeful', 'mid high'], 'proud' => ['Proud', 'high'], 'grateful' => ['Grateful', 'mid high'],
];
$acts = [
    'breathe' => ['Breathe together', 'About two minutes'], 'worry' => ['Hand over a worry', 'It turns into a small light'], 'five' => ['Quiet a busy head', 'Look for five things around you'],
    'crave' => ['Wait ten minutes together', 'When you feel like using or drinking'], 'good' => ['Keep one good thing', 'Even a tiny one'], 'dance' => ['Dance a little', 'Eight seconds, nobody is watching'],
];
$say = [   // what the companion says
    'arrive' => ['Oh. Hello.'], 'ask' => ['I am small, but I am warm. What will you call me?'], 'named' => ['{x}. I like that.'], 'look' => ['Which one feels like me?'],
    'back' => ['There you are.', 'I kept the window open.', 'Tell me about today, or just sit here.'], 'night' => ['You are up late. I am too.', 'The street is quiet. We can be quiet too.'],
    'm1' => ['That sounds heavy. I am staying close.', 'You do not have to explain anything.'], 'm2' => ['Then we go slowly today.', 'I moved a little closer.'], 'm3' => ['Okay is a real answer.', 'An ordinary day. I like those.'],
    'm4' => ['I can feel it from here.', 'That is a good light.'], 'm5' => ['Look, we light up the whole street!', 'I cannot stay still!'],
    'anxious' => ['It goes fast in there. We can slow down together.'], 'sad' => ['You can be sad here. I am not going anywhere.'], 'angry' => ['Anger is allowed here. It does not scare me.'], 'lonely' => ['Come closer. A few small lights came too.'], 'tired' => ['Then we do nothing. Nothing is fine.'], 'craving' => ['You do not have to decide now. I will wait with you.'],
    'calm' => ['Let us keep it quiet a little longer.'], 'hopeful' => ['I see it too, over there.'], 'proud' => ['You can be. Stand tall with me.'], 'grateful' => ['Hold on to that warm thing.'],
    'kept' => ['Kept. Thank you for telling me.'], 'keptlow' => ['Kept. You are not alone at this window.'],
    'pat' => ['That tickles.', 'Again?', 'Your hands are warm.', 'Mmm.'], 'patlow' => ['Thank you. That helps me too.', 'I am here.', 'We can stay like this.'],
    'worry' => ['Write it down and give it to me.'], 'gotit' => ['I have it. Look up.'], 'gone' => ['It is only a small light now. You can leave it there tonight.'],
    'good' => ['Tell me one good thing.'], 'goodkept' => ['This one stays in our sky.'],
    'breathe' => ['Follow my light.'], 'breathed' => ['That was good. How is it now?'],
    'five' => ['Look around you, slowly.'], 'five1' => ['One. I see it too.'], 'five2' => ['Two. Take your time.'], 'five3' => ['Three. Look at its edges.'], 'five4' => ['Four. One more.'], 'five5' => ['Five. You are here, right now.'],
    'crave' => ['We only have to do ten minutes.'], 'craved' => ['Ten minutes, and you are still here.'], 'danced' => ['Again tomorrow?'], 'sleep' => ['...'], 'wake' => ['I was only resting my eyes.'],
];
$words = ['in' => 'Breathe in', 'hold' => 'Hold', 'out' => 'Breathe out', 'left' => '{1} minute left', 'lost' => 'This could not be saved. Check your connection and try again.'];
$tips = ['Drink a large glass of water, slowly.', 'Walk to another room, or outside.', 'Call or write to one person.', 'Wash your hands with cold water.'];
$data = ['pet' => $pet, 'met' => (bool) $companion, 'mood' => $current, 'sky' => $sky, 'say' => array_map(static fn($l) => array_map('t', $l), $say), 'words' => array_map('t', $words), 'tips' => array_map('t', $tips),
    'minutes' => array_map(static fn($n) => t($n === 1 ? '1 minute left' : $n . ' minutes left'), range(0, 10))];
$shape = ['flame' => '<path d="M22 3c1 8 13 14 13 24a15 12 0 0 1-30 0C5 17 18 14 22 3z"/>', 'fennec' => '<path d="M7 4c6 2 9 7 10 11h6c1-4 4-9 10-11 1 7-1 12-3 15 4 3 5 6 5 9a15 11 0 0 1-30 0c0-3 1-6 5-9C8 16 6 11 7 4z"/>', 'sprout' => '<path d="M20 15c9 3 15 8 15 14a15 10 0 0 1-30 0c0-6 6-11 15-14z"/><path d="M20 15V9M20 10C14 11 11 8 10 3c6 0 10 2 10 7zM20 10c6 1 9-2 10-7-6 0-10 2-10 7z" fill="#8CC152" stroke="#8CC152"/>', 'moon' => '<path d="M29 10c-4-5-9-4-11 2C14 17 5 18 5 28a15 11 0 0 0 30 0c0-7-8-9-10-14 0-3 2-4 4-4z"/><circle cx="32" cy="14" r="3" fill="#FFF1BF" stroke="none"/>'];
$cloth = ['none' => '<path d="M9 31 31 9" fill="none" stroke="currentColor" stroke-width="2.5"/><circle cx="20" cy="20" r="14" fill="none" stroke="currentColor" stroke-width="2.5"/>', 'chechia' => '<path d="M9 29 11 14c1-3 17-3 18 0l2 15c-3 3-19 3-22 0z" fill="#C4293A"/><path d="M20 12h9l1 12" fill="none" stroke="#7C97E8" stroke-width="2.5"/>', 'jasmine' => '<g fill="#FFF8EA"><circle cx="20" cy="11" r="5"/><circle cx="29" cy="17" r="5"/><circle cx="26" cy="27" r="5"/><circle cx="14" cy="27" r="5"/><circle cx="11" cy="17" r="5"/></g><circle cx="20" cy="20" r="4" fill="#F2B84B"/>', 'scarf' => '<path d="M6 13c8 6 20 6 28 0v7c-3 2-6 3-8 4v12h-7V25C14 25 9 23 6 20z" fill="#12818F"/><path d="M12 17v7M19 29h7M19 33h7" stroke="#F6E7C8" stroke-width="2.4"/>'];
?>
<section class="lc is-<?= $sky ?><?= $companion ? '' : ' is-new' ?>" data-lc aria-label="My little light">
  <div class="lc-view" data-view>
    <canvas data-canvas aria-hidden="true"></canvas>
    <img class="lc-still" src="assets/companion/<?= $sky ?>-<?= $current ?>.webp" width="1000" height="735" alt="" loading="lazy" data-still>
    <p class="lc-say" data-say aria-hidden="true"></p><p class="sr-only" aria-live="polite" data-said></p>
    <button class="lc-pet" type="button" data-pet aria-label="Stroke your companion"></button>
  </div>

  <div class="lc-wall">
    <div class="lc-panel" data-panel="home">
      <h1><?= $hello ?>, <?= e($_SESSION['username'] ?? '') ?></h1>
      <form method="post" action="index.php?action=support_mood" data-mood>
        <?= csrf_field() ?>
        <fieldset class="lc-lights">
          <legend>Which light is yours today?</legend>
          <?php foreach ($moods as $v => $label): ?><label class="l<?= $v ?>"><input type="radio" name="mood" value="<?= $v ?>" <?= $current === $v ? 'checked' : '' ?> required><i aria-hidden="true"></i><span><?= e($label) ?></span></label><?php endforeach; ?>
        </fieldset>
        <p class="lc-quiet" data-today><?php if ($today): ?>Today is <?= e(mb_strtolower($moods[$current])) ?>. You can change it.<?php else: ?>Only you can see it. There is no wrong answer.<?php endif; ?></p>
        <div class="lc-more" data-more>
          <fieldset class="lc-feels" data-feels hidden><legend>A word for it, if you have one</legend>
            <?php foreach ($feels as $k => [$label, $when]): ?><label data-when="<?= $when ?>"><input type="radio" name="lcfeel" form="lc-off" value="<?= $k ?>" data-feel><span><?= $label ?></span></label><?php endforeach; ?>
            <small>The word stays on this screen. It is not saved.</small>
          </fieldset>
          <label for="mood-note">A line about today, if you want</label>
          <textarea id="mood-note" name="note" rows="2" maxlength="280" data-count placeholder="I went for a walk, I called my sister"><?= e($today['note'] ?? '') ?></textarea>
          <button class="btn btn-primary" type="submit">Keep this light</button>
        </div>
      </form>
      <p class="lc-error" role="alert" data-error hidden></p>
      <div class="lc-together" data-together hidden>
        <h2>We can also</h2>
        <ul><?php foreach ($acts as $k => [$label, $hint]): ?><li data-act="<?= $k ?>"><button type="button"><strong><?= $label ?></strong><span><?= $hint ?></span></button><?php if ($k === 'dance'): ?><label class="lc-music"><input type="checkbox" data-music checked>With music</label><?php endif; ?></li><?php endforeach; ?></ul>
      </div>
      <div class="lc-people" data-people<?= $current && $current <= 2 ? '' : ' hidden' ?>>
        <p>You can also be with people. <a href="index.php?action=support_groups">Sit in a circle</a>, <a href="index.php?action=medical_network">book with a verified professional</a>, or call <a href="tel:190">190</a> in an emergency.</p>
      </div>
      <button class="lc-link" type="button" data-lcopen="look" hidden>Change its look or its name</button>
    </div>

    <form class="lc-panel" data-panel="look" method="post" action="index.php?action=support_companion" hidden>
      <?= csrf_field() ?>
      <h2 data-on="A light has come to your window" data-off="Its look and its name"></h2>
      <label for="pet-name">Its name</label>
      <input id="pet-name" name="name" maxlength="<?= CompanionStore::NAME_MAX ?>" autocomplete="off" spellcheck="false" value="<?= e($pet['name']) ?>" required>
      <?php foreach (['form' => ['Shape', CompanionStore::FORMS], 'color' => ['Light', CompanionStore::COLORS], 'wear' => ['To wear', CompanionStore::WEARS]] as $key => [$title, $list]): ?>
        <fieldset class="lc-pick is-<?= $key ?>"><legend><?= $title ?></legend>
          <?php foreach ($list as $k => $label): ?><label><input type="radio" name="<?= $key ?>" value="<?= $k ?>" <?= $pet[$key] === $k ? 'checked' : '' ?>><i aria-hidden="true"<?= $key === 'color' ? ' class="c-' . $k . '"' : '' ?>><?php if ($key !== 'color'): ?><svg viewBox="0 0 40 40"><?= $key === 'form' ? $shape[$k] : $cloth[$k] ?></svg><?php endif; ?></i><span><?= $label ?></span></label><?php endforeach; ?>
        </fieldset>
      <?php endforeach; ?>
      <p class="lc-error" role="alert" data-error hidden></p>
      <div class="lc-acts"><button class="btn btn-primary" type="submit" data-on="Welcome it" data-off="Keep it like this"></button><button class="lc-link" type="button" data-close>Later</button></div>
    </form>

    <div class="lc-panel" data-panel="breathe" hidden>
      <h2>Breathe together</h2><p>In while I grow, out while I get smaller.</p>
      <fieldset class="lc-pace"><legend>Rhythm</legend><label><input type="radio" name="lcpace" value="4,0,6,0" checked><span>4, 6<small>longer out</small></span></label><label><input type="radio" name="lcpace" value="5,0,5,0"><span>5, 5<small>no holding</small></span></label><label><input type="radio" name="lcpace" value="4,4,4,4"><span>4, 4, 4, 4<small>square</small></span></label></fieldset>
      <p class="lc-big" data-breath aria-hidden="true"></p><p class="lc-quiet">If you feel dizzy, stop and breathe normally.</p>
      <div class="lc-acts"><button class="btn btn-primary" type="button" data-start>Start</button><button class="lc-link" type="button" data-close>Stop here</button></div>
    </div>

    <form class="lc-panel" data-panel="worry" hidden>
      <h2>Hand over a worry</h2><label for="lc-worry">What is on your mind?</label>
      <textarea id="lc-worry" rows="3" maxlength="280"></textarea><p class="lc-quiet">Nobody reads it and it is not saved. It only becomes a light.</p>
      <div class="lc-acts"><button class="btn btn-primary" type="submit">Give it</button><button class="lc-link" type="button" data-close>Go back</button></div>
    </form>

    <form class="lc-panel" data-panel="good" hidden>
      <h2>Keep one good thing</h2><label for="lc-good">What was good, even for a second?</label>
      <textarea id="lc-good" rows="3" maxlength="280"></textarea><p class="lc-quiet">It is not saved. To keep it in words, write it in your line about today.</p>
      <div class="lc-acts"><button class="btn btn-primary" type="submit">Put it in the sky</button><button class="lc-link" type="button" data-close>Go back</button></div>
    </form>

    <div class="lc-panel" data-panel="five" hidden>
      <h2>Quiet a busy head</h2><p>When worries go round and round, looking at real things around you can give your mind a rest. I name one, you look for it. Take your time.</p>
      <ol class="lc-finds" data-finds aria-live="polite"><li>Something blue</li><li hidden>Something round</li><li hidden>Something soft</li><li hidden>Something that gives light</li><li hidden>Something you like to look at</li><li hidden>That was the last one. Breathe out slowly.</li></ol>
      <ol class="lc-five" aria-hidden="true"><li></li><li></li><li></li><li></li><li></li></ol>
      <div class="lc-acts"><button class="btn btn-primary" type="button" data-found>I see it</button><button class="lc-link" type="button" data-close>Go back</button></div>
    </div>

    <div class="lc-panel" data-panel="crave" hidden>
      <h2>Wait ten minutes together</h2><p>When you feel like using or drinking, you do not have to decide now. Stay with me, do one small thing, and look at how you feel afterwards.</p>
      <p class="lc-big" data-left>10:00</p><p class="lc-tip" data-tip aria-live="polite"><?= $tips[0] ?></p>
      <div class="lc-acts"><button class="btn btn-primary" type="button" data-start>Start</button><button class="lc-link" type="button" data-close>Stop here</button></div>
      <p class="lc-quiet">If it gets too strong, <a href="index.php?action=medical_network">talk to a verified professional</a> or call <a href="tel:190">190</a> in an emergency.</p>
    </div>
  </div>
  <script type="application/json" data-lc-data><?= json_encode($data, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?></script>
</section>

<section class="lc-month" id="lights">
  <header><h2>My last 30 lights</h2><p><?php if ($checked): ?><?= $checked ?> of 30 are lit<?php else: ?>Your first light will hang here.<?php endif; ?></p></header>
  <div class="lc-strings"><?php for ($row = 0; $row < 3; $row++): ?>
    <ol class="lc-string" aria-label="Mood per day"><?php for ($k = 0; $k < 10; $k++): $i = 29 - $row * 10 - $k; $d = date('Y-m-d', strtotime("-$i days")); $m = (int) ($history[$d]['mood'] ?? 0); ?>
      <li<?= $m ? ' class="on m' . $m . '"' : '' ?> style="--k:<?= $k ?>" title="<?= e(date('j M', strtotime($d)) . ($m ? ', ' . $moods[$m] : ', nothing')) ?>"><i></i><?php if ($k === 0 || $i === 0): ?><small aria-hidden="true"><?= e(date('j M', strtotime($d))) ?></small><?php endif; ?><span class="sr-only"><?= e(date('j F', strtotime($d))) ?>: <?= $m ? e($moods[$m]) : 'nothing' ?></span></li>
    <?php endfor; ?></ol><?php endfor; ?>
  </div>
  <p class="lc-quiet">A soft light is a harder day, a bright one a lighter day. An unlit lamp is only a day without a note.</p>
  <?php if ($notes): ?>
    <details class="lc-lines"><summary>Read the lines I wrote</summary><ul><?php foreach ($notes as $d => $h): ?><li><span><?= e(date('j F', strtotime((string) $d))) ?></span><p><?= e($h['note']) ?></p></li><?php endforeach; ?></ul></details>
  <?php endif; ?>
  <?php if ($checked): ?>
    <form method="post" action="index.php?action=support_mood_clear" data-confirm="Delete your whole mood history? This cannot be undone."><?= csrf_field() ?><button class="lc-link" type="submit">Delete my mood history</button></form>
  <?php endif; ?>
</section>

<section class="sup-around" aria-label="Around the room">
  <a href="index.php?action=support_groups"><span><img src="assets/places/chair-teal.webp" alt=""></span><strong>Sit in a circle</strong><small><?= (int) $counts['groups_count'] ?> groups to talk or just read</small></a>
  <a href="index.php?action=support_capsules"><span><b class="sup-env"><img src="assets/world/seal.webp?v=3" alt=""></b></span><strong>Write to later</strong><small><?= (int) $counts['capsules'] ?> <?= (int) $counts['capsules'] === 1 ? 'letter' : 'letters' ?> to my future self</small></a>
  <a href="index.php?action=support_futur"><span><svg viewBox="0 0 150 110" aria-hidden="true"><path d="M5 108V84h35V60h35V36h35V12h35v96z" fill="#0A6F78"/><path d="M5 84h35M40 60h35M75 36h35M110 12h35" stroke="#F0A64B" stroke-width="7"/></svg></span><strong>My staircase</strong><small><?= (int) $counts['futur'] ? 'My vision and its steps' : 'Who do I want to become?' ?></small></a>
</section>
<script defer src="<?= so_asset('js/khotwa-companion.js') ?>"></script>
<?php require __DIR__ . '/_bottom.php'; ?>
