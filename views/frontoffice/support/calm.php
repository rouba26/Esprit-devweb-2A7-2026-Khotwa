<?php
/* Calm corner: the ten minute escape. One candle, five minutes for a real thing, five minutes to play (js/khotwa-escape.js, css/place-escape.css). Nothing is saved. */
$pageTitle = 'Calm corner';
$supTab = 'calm';
$pageStyle = 'css/place-escape.css';
require __DIR__ . '/_top.php';
$acts = [   // key => what to do, short name on the table, what helps while doing it
    'water' => ['Drink a glass of water slowly.', 'A glass of water', ['Small sips. Feel the cold going down.', 'Hold the glass with both hands between two sips.', 'There is no hurry. The glass empties at its own pace.']],
    'walk'  => ['Walk to another room or outside.', 'A short walk', ['Leave the screen here and go. The candle keeps your place.', 'On the way, find five things you can see and four you can touch.', 'Then three you can hear, two you can smell, one you can taste.']],
    'call'  => ['Call or message someone you trust.', 'Someone you trust', ['Someone who is easy to talk to. You do not have to explain anything.', 'You can simply write: I had a hard moment, tell me about your day.', 'If nobody answers, leave a message. You reached out, and that is already something.']],
    'wash'  => ['Wash your hands with cold water.', 'Cold water', ['Let the cold water run over your wrists.', 'Stay for ten slow breaths.', 'Dry your hands slowly, one finger after the other.']],
    'air'   => ['Step outside and get some fresh air.', 'Fresh air', ['A door, a balcony or an open window is enough.', 'Look for the farthest thing you can see.', 'Let the air touch your face for a few breaths.']],
];
$toys = [   // key => name, what it is
    'bubbles' => ['Bubble escape', 'Pop them, sweep through them, blow your own'],
    'sand'    => ['Sand garden', 'Rake, trace with a finger, place stones'],
    'studio'  => ['Creative studio', 'Paint, draw, or colour a page'],
    'mind'    => ['Mind challenge', 'Pairs, a missing tile, lanterns to light'],
];
$feels = ['light' => ['A little lighter', 'Good. Keep that with you for a while.'], 'same' => ['About the same', 'That is fine. You took a break, whatever it changed.'],
    'heavy' => ['Still heavy', 'Thank you for saying it. A hard moment or a craving can last longer than a candle, and it does not mean you did something wrong. You can stay longer, or go to someone.'], 'unsure' => ['Hard to say', 'You do not need a word for it.']];
$words = [
    'bubbles' => ['how0' => 'Touch a bubble, or slide through many of them.', 'blow' => 'Press and hold in an empty place: you blow a new one.'],
    'sand' => ['how0' => 'Draw in the sand. You can also move the stones.', 'tool' => 'Tool', 'repeat' => 'Repeat', 'clear' => 'Smooth everything', 'mirror' => 'Try 4 or 8 next to "Repeat": your gesture turns into a pattern.',
        'tools' => ['rake' => 'Rake', 'finger' => 'Finger', 'stone' => 'Stone', 'palm' => 'Smooth with the hand'], 'how' => ['rake' => 'Five lines at once. Try slow curves.', 'finger' => 'One deep line, as with a fingertip.', 'stone' => 'Put a stone down. Circles form around it.', 'palm' => 'Pass your hand to make the sand flat again.']],
    'studio' => ['how0' => 'Choose a colour and start anywhere. There is nothing to get right.', 'tool' => 'Tool', 'colour' => 'Colour', 'size' => 'Size', 'sheet' => 'Sheet', 'undo' => 'Undo', 'keep' => 'Save the picture', 'sizes' => ['Thin', 'Medium', 'Wide'],
        'tools' => ['brush' => 'Wet brush', 'crayon' => 'Crayon', 'fill' => 'Fill', 'rubber' => 'Rubber'], 'how' => ['brush' => 'The colours mix where two strokes meet.', 'crayon' => 'Dry and grainy, good for lines.', 'fill' => 'Choose a colour, then touch a shape to fill it.', 'rubber' => 'Rub out what you do not want.'],
        'sheets' => ['blank' => 'Blank sheet', 'tile' => 'A tile to colour', 'fish' => 'A fish to colour', 'window' => 'A window to colour', 'lantern' => 'A lantern to colour'], 'colours' => ['Red', 'Orange', 'Yellow', 'Green', 'Teal', 'Blue', 'Purple', 'Pink', 'Brown', 'Black']],
    'mind' => ['how0' => 'Turn over two tiles and look for the same pattern.', 'kind' => 'Puzzle', 'another' => 'New one', 'kinds' => ['pairs' => 'Pairs', 'wall' => 'Missing tile', 'lamps' => 'Lanterns'],
        'how' => ['pairs' => 'Turn over two tiles and look for the same pattern.', 'wall' => 'One tile fell from the wall. Which piece completes the pattern?', 'lamps' => 'Touch a lantern: it changes, and its neighbours too. Light them all.'],
        'done' => ['pairs' => 'All the pairs are together.', 'wall' => 'The wall is whole again.', 'lamps' => 'Every lantern is lit.'], 'notyet' => 'Not this one. Look at the lines around the hole.', 'wall' => 'A wall of tiles with one missing', 'pieces' => 'Pieces', 'pieceN' => 'Piece {n}', 'tileN' => 'Tile {n}', 'lampN' => 'Lantern {n}', 'on' => 'lit', 'off' => 'not lit',
        'motifs' => ['white star', 'orange petals', 'blue circles', 'red cross', 'light flower', 'yellow diamond', 'gold petals', 'red sun', 'green leaves', 'blue star']],
];
foreach ($toys as $k => [$name]) { $words[$k]['name'] = $name; }
$tr = static function ($v) use (&$tr) { return is_array($v) ? array_map($tr, $v) : t($v); };
$data = $tr(['act' => array_map(static fn($a) => ['name' => $a[0], 'tips' => $a[2]], $acts), 'play' => $words, 'feel' => array_map(static fn($f) => $f[1], $feels), 'breath' => ['Breathe in', 'Breathe out'],
    'did' => ['One small thing, done.', 'The candle is still burning. Stay with it for a while, or go and play.'], 'over' => ['Five minutes have passed.', 'There is still nothing to decide. The second half of the candle is for playing.'],
    'toast' => 'Five minutes have passed. Stay as long as you like.', 'kept' => 'Your picture is in your downloads.']);
$help = '<ul class="ep-help"><li><a href="index.php?action=support_groups">Talk with people who understand</a></li><li><a href="index.php?action=medical_network">Book with a verified professional</a></li><li><a href="index.php?action=support_space">Go to my little light</a></li><li>In an emergency, call <a href="tel:190">190</a></li></ul>';
?>
<section class="ep" data-ep data-step="off" aria-label="Your ten minute escape">
  <div class="ep-view" data-view>
    <canvas data-canvas aria-hidden="true"></canvas><i class="ep-still" aria-hidden="true"></i>
    <button class="ep-wick" type="button" data-wick tabindex="-1" aria-hidden="true"></button>
    <div class="ep-spots" data-spots></div>
  </div>

  <div class="ep-wall">
    <div class="ep-panel" data-panel="off">
      <h1 data-head tabindex="-1">Ten minutes, just for you</h1>
      <p>For when you feel like using or drinking, or when it is all too much. Light the candle: five minutes for one small real thing, then five minutes to play.</p>
      <div class="ep-acts"><button class="btn btn-primary" type="button" data-light>Light the candle</button><button class="ep-link" type="button" data-play-now>I would rather play now</button></div>
      <p class="ep-quiet">You can leave at any moment. Nothing here is saved.</p>
      <noscript><p class="ep-quiet">The candle and the games need JavaScript. The five small things work without it: drink a glass of water slowly, walk, call someone, wash your hands with cold water, get some fresh air.</p></noscript>
    </div>

    <div class="ep-panel" data-panel="light" hidden>
      <h2 class="ep-say" data-head tabindex="-1">You don't have to decide right now. Give yourself five minutes. Take a breath, slow down, and do one small thing.</h2>
      <ul class="ep-list" aria-label="Choose one small thing">
        <?php foreach ($acts as $k => [$name, $short]): ?><li><button type="button" data-act data-k="<?= $k ?>" data-name="<?= e(t($name)) ?>" data-short="<?= e(t($short)) ?>"><?= e($name) ?></button></li><?php endforeach; ?>
      </ul>
      <p class="ep-breath"><button class="ep-link" type="button" data-breathe aria-pressed="false">Breathe with the flame</button><strong data-breath aria-hidden="true"></strong></p>
    </div>

    <div class="ep-panel" data-panel="act" hidden>
      <h2 data-head tabindex="-1"></h2>
      <p class="ep-tip" data-tip aria-live="polite"></p>
      <div class="ep-acts"><button class="btn btn-primary" type="button" data-did>I did it</button><button class="ep-link" type="button" data-back>Choose something else</button></div>
      <p class="ep-breath"><button class="ep-link" type="button" data-breathe aria-pressed="false">Breathe with the flame</button><strong data-breath aria-hidden="true"></strong></p>
      <p class="ep-quiet" data-support-now hidden>Nobody to call right now? <a href="index.php?action=support_groups">A circle is open</a>.</p>
    </div>

    <div class="ep-panel" data-panel="rest" hidden>
      <h2 data-head tabindex="-1"></h2><p data-line></p>
      <div class="ep-acts"><button class="btn btn-primary" type="button" data-play-now>Go and play</button><button class="ep-link" type="button" data-other>Do another small thing</button><button class="ep-link" type="button" data-more hidden>Five more minutes with the candle</button></div>
    </div>

    <div class="ep-panel" data-panel="toys" hidden>
      <h2 data-head tabindex="-1">Now, five minutes to play</h2>
      <p>Take one thing from the table. No points, no winner.</p>
      <ul class="ep-list" aria-label="Choose one activity">
        <?php foreach ($toys as $k => [$name, $what]): ?><li><button type="button" data-toy data-k="<?= $k ?>" data-name="<?= e(t($name) . '. ' . t($what)) ?>" data-short="<?= e(t($name)) ?>"><?= e($name) ?><small><?= e($what) ?></small></button></li><?php endforeach; ?>
      </ul>
      <button class="ep-link" type="button" data-finish>Finish here</button>
    </div>

    <div class="ep-panel" data-panel="end" hidden>
      <h2 data-head tabindex="-1">How are you feeling now?</h2>
      <p class="ep-quiet">Answer only if you want to. It is not saved.</p>
      <div class="ep-feels" role="group" aria-label="How are you feeling now?"><?php foreach ($feels as $k => [$name]): ?><button type="button" data-feel="<?= $k ?>" aria-pressed="false"><?= e($name) ?></button><?php endforeach; ?></div>
      <p class="ep-reply" data-reply aria-live="polite"></p>
      <div class="ep-acts"><button class="btn btn-primary" type="button" data-blow>Blow out the candle</button><button class="ep-link" type="button" data-replay>Play again</button><button class="ep-link" type="button" data-find aria-expanded="false">Find support</button></div>
      <div data-support hidden><?= $help ?></div>
    </div>

    <div class="ep-panel" data-panel="out" hidden>
      <h2 data-head tabindex="-1">The candle is out</h2>
      <p>Take your time before you go back to your day. You can light it again whenever you need it.</p>
      <div class="ep-acts"><button class="btn btn-primary" type="button" data-again>Light it again</button><a class="ep-link" href="index.php?action=support_space">Go to my little light</a></div>
      <div data-out-support hidden><?= $help ?></div>
    </div>
  </div>

  <div class="ep-play" data-play hidden>
    <header><h2 data-game-name tabindex="-1"></h2><p data-hint aria-live="polite"></p><div class="ep-go"><button class="ep-link ep-bell" type="button" data-sound aria-pressed="true" hidden>Sound</button><button class="ep-link" type="button" data-change>Another activity</button><button class="ep-link" type="button" data-finish>Finish</button></div></header>
    <div class="ep-stage" data-stage></div>
    <div class="ep-tools" data-tools></div>
    <div class="ep-toast" data-toast hidden><p>Five minutes have passed. Stay as long as you like.</p><button class="ep-btn" type="button" data-stay>Stay</button><button class="ep-btn" type="button" data-finish>Finish</button></div>
  </div>

  <p class="ep-clock" data-clock role="timer" hidden><i aria-hidden="true"></i><span data-left>5:00</span></p>
  <p class="sr-only" aria-live="polite" data-said></p>
  <script type="application/json" data-ep-data><?= json_encode($data, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?></script>
</section>

<section class="sup-help" aria-labelledby="help-title"><h2 id="help-title">If you need someone now</h2>
  <div><a href="tel:190"><strong>190</strong>SAMU, medical emergency</a><a href="tel:197"><strong>197</strong>Police</a><a href="tel:198"><strong>198</strong>Civil protection</a></div>
  <p><a class="or-link" href="index.php?action=medical_network">Book with a verified professional</a></p>
</section>
<script defer src="<?= so_asset('js/khotwa-escape.js') ?>"></script>
<?php require __DIR__ . '/_bottom.php'; ?>
