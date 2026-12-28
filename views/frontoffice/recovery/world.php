<?php
$isJourneyHome = true; $place = 'world';
$journeyJs = [so_asset('js/khotwa-world.js')];
$faces = [1 => 'Very hard', 2 => 'Hard', 3 => 'In between', 4 => 'Good', 5 => 'Very good'];
$form = static fn(string $do, int $id = 0, string $extra = '') => '<form method="post" action="index.php?action=jw_do">' . csrf_field() . '<input type="hidden" name="do" value="' . $do . '"><input type="hidden" name="id" value="' . $id . '">' . $extra;
$data = ['state' => $state, 'ideas' => $ideas, 'fresh' => $fresh, 'preview' => $preview, 'appointments' => $appointments, 'csrf' => UserController::getCsrfToken(), 'hard' => isset($_GET['hard']), 'c' => array_intersect_key($c, array_flip(['lands', 'homes', 'roofs', 'doors', 'walls', 'seasons', 'weathers', 'skies', 'companions', 'starters', 'themes', 'focuses']))];
require __DIR__ . '/_layout_top.php'; ?>
<script type="application/json" id="jw-data"><?= json_encode($data, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?></script>
<section class="jw" id="world" aria-labelledby="jw-name" data-guide="<?= account_mark() ?>">
  <div class="jw-stage"><img class="jw-poster" src="assets/world/<?= e($state['land']) ?>.webp" width="1600" height="900" alt=""><canvas id="jw-canvas" tabindex="0" role="img" aria-label="Your island, <?= e($state['name']) ?>. Use the buttons below to look after it. Arrow keys travel, Shift and the arrow keys turn the view."></canvas></div>
  <div class="jw-top"><h1 id="jw-name"><?= e($state['name']) ?></h1><p id="jw-line"></p><button type="button" class="jw-how" hidden>How it works</button><p class="jw-nogl">This browser cannot show your island in 3D, so this is only a picture. Goals, gifts and colours still work and are saved.</p></div>
  <?php if ($preview): ?><p class="jw-flag">Sample world. Nothing is saved. <a href="index.php?action=m3_index">Back to mine</a></p><?php endif; ?>
  <?php if (!$preview && !empty($activeGoal)): ?><p class="jw-flag">Viewing island for: <strong><?= e($activeGoal['titre']) ?></strong> (<?= (int) $activeGoal['pct'] ?>%) &middot; <a href="index.php?action=m3_index">Back to all goals island</a></p><?php endif; ?>
  <div class="jw-says" id="jw-says" hidden></div>
  <nav class="jw-dock" id="jw-dock" aria-label="My world" hidden>
    <button type="button" data-panel="goals"><svg viewBox="0 0 32 32"><path d="M16 29V15M16 21c-5 0-7-3-7-6 4 0 7 2 7 6Zm0-3c4 0 6-3 6-6-4 0-6 3-6 6Z"/><circle cx="16" cy="7" r="4"/></svg><span>My goals</span></button>
    <button type="button" data-panel="arrange"><svg viewBox="0 0 32 32"><path d="M6 14v-3a4 4 0 0 1 4-4h12a4 4 0 0 1 4 4v3M4 16a3 3 0 0 1 6 0v3h12v-3a3 3 0 0 1 6 0v8H4v-8ZM8 24v3M24 24v3"/></svg><span>Arrange</span></button>
    <button type="button" data-panel="map"><svg viewBox="0 0 32 32"><path d="m4 8 8-3 8 3 8-3v19l-8 3-8-3-8 3V8ZM12 5v19M20 8v19"/></svg><span>Travel</span></button>
    <button type="button" data-act="inside"><svg viewBox="0 0 32 32"><path d="M5 28h22M8 28V13l8-8 8 8v15M13 28v-7a3 3 0 0 1 6 0v7"/></svg><span>Go inside</span></button>
    <button type="button" data-act="photo"><svg viewBox="0 0 32 32"><path d="M4 10h6l2-4h8l2 4h6v16H4V10Z"/><circle cx="16" cy="17.500" r="5"/></svg><span>Photo</span></button>
  </nav>
  <button type="button" class="jw-hardbtn" data-panel="hard" hidden><svg viewBox="0 0 32 32" aria-hidden="true"><path d="M26 19A11 11 0 0 1 13 6a11 11 0 1 0 13 13Z"/></svg><span>Today is hard</span></button>
  <div class="jw-zoom" role="group" aria-label="View" hidden><button type="button" data-spin="1" aria-label="Turn the island left" title="Turn. Hold to go all the way around"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 9a8 8 0 1 1-1 6M4 4v5h5"/></svg></button><button type="button" data-zoom=".82" aria-label="Closer" title="Closer">+</button><button type="button" data-spin="-1" aria-label="Turn the island right" title="Turn. Hold to go all the way around"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M19 9a8 8 0 1 0 1 6M20 4v5h-5"/></svg></button><button type="button" data-zoom="1.22" aria-label="Further away" title="Further away">&minus;</button></div>
  <aside class="jw-sheet" id="jw-sheet" aria-live="off" hidden></aside>
  <div class="jw-tools" id="jw-tools" hidden></div>
  <p class="sr-only" id="jw-live" aria-live="polite"></p>
</section>

<?php if (isset($_GET['hard'])): ?><section class="jw-book jw-noscript-hard"><h2>Today is hard</h2><p>You do not have to do more today. If you want someone or something near you:</p><p><a class="mn-btn-soft" href="index.php?action=support_calm">Calm corner</a> <a class="mn-btn-soft" href="index.php?action=support_groups">Circles</a> <a class="mn-btn-soft" href="index.php?action=medical_network">A professional</a> <a class="mn-btn-soft" href="tel:190">Call 190, medical emergency</a></p></section><?php endif; ?>

<section class="jw-book" id="logbook" aria-labelledby="jw-book-title">
  <header><h2 id="jw-book-title">Logbook</h2><p>What you did, in your words. Only you can read it.</p></header>
  <div class="jw-pages">
    <div class="jw-page">
      <h3>Goals in the garden</h3>
      <?php if (!$state['steps']): ?><p><?= $state['stones'] ? 'You have no goal right now, and that is fine. Everything here stays.' : 'Nothing planted yet. Choose one small goal, and a bud will appear next to your door.' ?></p><?php endif; ?>
      <ul class="jw-now" id="jw-now">
        <?php foreach ($state['steps'] as $s): ?><li>
          <strong><?= e($s['title']) ?></strong>
          <?php if ($s['rhythm'] !== 'once'): ?><span class="jw-pips" role="img" aria-label="<?= $s['n'] ?> of <?= $s['times'] ?> <?= $s['rhythm'] === 'weekly' ? 'weeks' : 'days' ?>"><?php for ($i = 0; $i < min(60, $s['times']); $i++): ?><i<?= $i < $s['n'] ? ' class="on"' : '' ?>></i><?php endfor; ?></span><?php endif; ?>
          <?php if ($s['untilText']): ?><small>Hoped for by <?= e($s['untilText']) ?></small><?php endif; ?>
          <div class="jw-nojs"><?php if ($s['rest']): ?><?= $form('resume', $s['id']) ?><button class="mn-btn-soft">Take it up again</button></form><?php else: ?>
            <?php if ($s['rhythm'] !== 'once' && !$s['now']): ?><?= $form('mark', $s['id']) ?><button class="btn btn-primary"><?= $s['rhythm'] === 'weekly' ? 'Done this week' : 'Done today' ?></button></form><?php endif; ?>
            <?php if ($s['ready'] || $s['early']): ?><details><summary>Finish this goal</summary><?= $form('finish', $s['id']) ?><label class="jw-field"><span><?= e($s['question'] ?: 'A few words for later') ?> <em>if you like</em></span><textarea name="words" maxlength="600" rows="3"></textarea></label><button class="btn btn-primary">I did it</button></form></details><?php endif; ?>
            <?= $form('rest', $s['id']) ?><button class="mn-btn-soft">Let it rest</button></form><?= $form('letgo', $s['id']) ?><button class="mn-btn-soft">Let it go</button></form><?php endif; ?></div>
        </li><?php endforeach; ?></ul>
      <div class="jw-nojs"><h3>Ideas for you</h3><?php foreach ($ideas as $i): ?><p><strong><?= e($i['title']) ?></strong><br><?= e($i['why']) ?></p><?= $form('adopt', 0, '<input type="hidden" name="idea" value="' . e($i['idea']) . '">') ?><button class="mn-btn-soft">Plant this goal</button></form><?php endforeach; ?><?= $form('hard') ?><button class="mn-btn-soft">Today is hard</button></form></div>
      <h3>Twelve weeks</h3>
      <?php $weeks = []; foreach ($log['weeks'] as $w) { $weeks[$w['w']] = $w; } ?>
      <ol class="jw-weeks" aria-label="Flowers of the last twelve weeks">
        <?php for ($i = 11; $i >= 0; $i--): $d = strtotime('monday this week -' . $i . ' weeks'); $w = $weeks[date('oW', $d)] ?? null; $n = (int) ($w['done'] ?? 0); $hd = (int) ($w['hard'] ?? 0); ?>
          <li title="Week of <?= date('j F', $d) ?>: <?= $n ?> done, <?= $hd ?> hard"><span><?php for ($k = 0; $k < min(14, $n); $k++): ?><i></i><?php endfor; ?><?php for ($k = 0; $k < min(7, $hd); $k++): ?><i class="h"></i><?php endfor; ?></span><small><?= $i % 3 === 2 || $i === 0 ? date('j M', $d) : '' ?></small></li>
        <?php endfor; ?></ol>
      <p class="jw-key"><i></i> something you did <i class="h"></i> a hard day you noted</p>
      <p><?php $dn = count($log['done']); if (!$dn && !$log['days']) { echo 'Your first flower opens with your first mark.'; } else { echo 'You took care of yourself on ' . (int) $log['days'] . ($log['days'] === 1 ? ' day' : ' different days') . ' since ' . e($state['since']) . '.'; if ($log['themes']) { echo ' Most of your finished goals are about “' . e(mb_strtolower($c['themes'][$log['themes'][0]['theme']] ?? '')) . '”.'; } if ($log['letGo']) { echo ' You also let ' . $log['letGo'] . ' go, which is a decision too.'; } } ?></p>
    </div>
    <div class="jw-page">
      <h3>Finished</h3>
      <?php if (!$log['done']): ?><p>The first goal you finish will be written here, with the words you leave.</p><?php endif; ?>
      <ol class="jw-done"><?php foreach ($log['done'] as $d): ?><li>
        <time datetime="<?= e(substr($d['done_at'], 0, 10)) ?>"><?= e(date('j F Y', strtotime($d['done_at']))) ?></time><strong><?= e($d['title']) ?></strong>
        <?php if ($d['words']): ?><blockquote class="or-hand"><?= nl2br(e($d['words'])) ?></blockquote><?php endif; ?>
        <small><?= $d['rhythm'] === 'once' ? '' : (int) $d['n'] . ' of ' . (int) $d['times'] . ($d['rhythm'] === 'weekly' ? ' weeks. ' : ' days. ') ?><?= $d['feeling'] ? 'It felt: ' . e(mb_strtolower($faces[(int) $d['feeling']])) . '. ' : '' ?><?= $d['proof'] === 'appointment' ? 'Matches a confirmed appointment on KHOTWA.' : 'You said it yourself.' ?></small>
        <?php if ($d['words'] && !$preview): ?><?= $form('dropwords', (int) $d['id']) ?><button class="or-link">Delete my words</button></form><?php endif; ?></li><?php endforeach; ?></ol>
      <?php if ($log['hardNotes']): ?><details><summary>What I wrote on hard days</summary><ul class="jw-hards"><?php foreach ($log['hardNotes'] as $h): ?><li><time><?= e(date('j F', strtotime($h['day']))) ?></time><?= nl2br(e($h['note'])) ?></li><?php endforeach; ?></ul></details><?php endif; ?>
    </div>
  </div>
  <?php require __DIR__ . '/_progress.php'; ?>
  <?php if (!$preview):
    $statusLabels = ['en_cours' => 'In progress', 'en_pause' => 'Resting', 'atteint' => 'Reached', 'abandonne' => 'Let go'];
    $typeLabels = ['arreter' => 'Quit', 'reduire' => 'Reduce', 'maintenir' => 'Build / Maintain'];
    $moodLabels = [1 => 'Very hard', 2 => 'Hard', 3 => 'In between', 4 => 'Good', 5 => 'Very good'];
    $fmtNum = static fn($v) => rtrim(rtrim(number_format((float) $v, 2, '.', ''), '0'), '.');
    $userGoals = $userGoals ?? [];
    $userProgress = $userProgress ?? [];
  ?>
  <div class="jw-smart" id="my-goals-progress" style="margin-top:24px;border-top:1px solid rgba(13,44,68,.12);padding-top:22px;">
    <?php $activeGoalId = !empty($activeGoal) ? (int) $activeGoal['id'] : 0; ?>
    <nav aria-label="Goal islands" style="display:flex;gap:8px;flex-wrap:wrap;align-items:center;margin-bottom:14px;">
      <span style="font-size:.82rem;font-weight:600;color:#526b80;">My goal islands:</span>
      <a href="index.php?action=m3_index#world" style="font-size:.82rem;padding:5px 12px;border-radius:999px;text-decoration:none;border:1px solid <?= $activeGoalId === 0 ? '#0b2b44' : 'rgba(13,44,68,.18)' ?>;background:<?= $activeGoalId === 0 ? '#0b2b44' : '#fff' ?>;color:<?= $activeGoalId === 0 ? '#fff' : '#0b2b44' ?>;">All goals</a>
      <?php foreach ($userGoals as $ug): $ugId = (int) $ug['id']; $isOn = $activeGoalId === $ugId; ?>
        <a href="index.php?action=m3_index&amp;goal=<?= $ugId ?>#world" style="font-size:.82rem;padding:5px 12px;border-radius:999px;text-decoration:none;border:1px solid <?= $isOn ? '#f97316' : 'rgba(13,44,68,.18)' ?>;background:<?= $isOn ? '#f97316' : '#fff' ?>;color:<?= $isOn ? '#fff' : '#0b2b44' ?>;"><?= e($ug['titre']) ?> (<?= (int) $ug['pct'] ?>%)</a>
      <?php endforeach; ?>
    </nav>

    <div style="background:#eef5fa;border-left:4px solid #f97316;border-radius:10px;padding:12px 16px;margin-bottom:18px;">
      <strong style="color:#0b2b44;">Same 3D island, evolving with your real progress</strong>
      <p style="margin:4px 0 0;font-size:.9rem;color:#27445c;">
        Select a goal above to view <strong>its own island</strong> in the 3D scene above.
        At <strong>0%</strong> it is quiet and nearly bare. As your progress grows toward <strong>100%</strong>, flowers, trees, water, decorations, lights and visitors appear.
        If your progress goes down, the island adjusts back proportionally.
      </p>
    </div>

    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(300px,1fr));gap:18px;align-items:start;">
      <!-- ENTITY 1: GOALS -->
      <section aria-labelledby="jw-goals-heading" style="background:#fff;border:1px solid rgba(13,44,68,.14);border-radius:14px;padding:18px;">
        <div style="display:flex;justify-content:space-between;align-items:baseline;gap:8px;margin-bottom:10px;">
          <h3 id="jw-goals-heading" style="margin:0;color:#0b2b44;">1. My Goals</h3>
          <span style="font-size:.8rem;color:#526b80;">Your destination</span>
        </div>

        <details style="margin-bottom:14px;background:#f7fafc;border:1px dashed rgba(13,44,68,.2);border-radius:10px;padding:10px 12px;">
          <summary style="cursor:pointer;font-weight:600;color:#c2410c;font-size:.9rem;">+ Create a new goal</summary>
          <?= $form('create_goal', 0) ?>
            <div style="display:grid;gap:8px;margin-top:10px;">
              <label style="display:grid;gap:3px;font-size:.82rem;">
                <span>Goal title</span>
                <input type="text" name="titre" maxlength="120" required placeholder="e.g. Quit smoking" style="padding:7px 9px;border:1px solid rgba(13,44,68,.2);border-radius:8px;">
              </label>
              <div style="display:grid;grid-template-columns:1fr 1fr;gap:8px;">
                <label style="display:grid;gap:3px;font-size:.82rem;">
                  <span>Goal type</span>
                  <select name="type" style="padding:7px 9px;border:1px solid rgba(13,44,68,.2);border-radius:8px;">
                    <option value="arreter">Quit (to 0)</option>
                    <option value="reduire">Reduce</option>
                    <option value="maintenir">Build / Maintain</option>
                  </select>
                </label>
                <label style="display:grid;gap:3px;font-size:.82rem;">
                  <span>Category</span>
                  <select name="categorie" style="padding:7px 9px;border:1px solid rgba(13,44,68,.2);border-radius:8px;">
                    <option value="tabac">Tobacco</option>
                    <option value="alcool">Alcohol</option>
                    <option value="drogues">Substances</option>
                    <option value="autre">Other</option>
                  </select>
                </label>
              </div>
              <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:8px;">
                <label style="display:grid;gap:3px;font-size:.82rem;">
                  <span>Start</span>
                  <input type="number" name="valeur_depart" step="any" min="0" required value="10" style="padding:7px 9px;border:1px solid rgba(13,44,68,.2);border-radius:8px;">
                </label>
                <label style="display:grid;gap:3px;font-size:.82rem;">
                  <span>Target</span>
                  <input type="number" name="valeur_cible" step="any" min="0" required value="0" style="padding:7px 9px;border:1px solid rgba(13,44,68,.2);border-radius:8px;">
                </label>
                <label style="display:grid;gap:3px;font-size:.82rem;">
                  <span>Unit</span>
                  <input type="text" name="unite" maxlength="30" required placeholder="cigarettes/day" value="cigarettes/day" style="padding:7px 9px;border:1px solid rgba(13,44,68,.2);border-radius:8px;">
                </label>
              </div>
              <button type="submit" class="btn btn-primary" style="justify-self:start;padding:7px 16px;">Save goal</button>
            </div>
          </form>
        </details>

        <?php if (!$userGoals): ?>
          <p style="font-size:.88rem;opacity:.78;margin:0;">No goals yet. Create your first goal above, like <em>Quit smoking</em>.</p>
        <?php else: ?>
          <div style="display:grid;gap:10px;">
            <?php foreach ($userGoals as $g):
              $pct = (int) $g['pct'];
              $stLabel = $statusLabels[$g['statut']] ?? $g['statut'];
              $tLabel = $typeLabels[$g['type']] ?? $g['type'];
              $badgeBg = match ($g['statut']) {
                'atteint'   => 'rgba(34,139,94,.14)',
                'en_pause'  => 'rgba(220,160,40,.18)',
                'abandonne' => 'rgba(100,116,139,.15)',
                default     => 'rgba(249,115,22,.14)',
              };
              $badgeColor = match ($g['statut']) {
                'atteint'   => '#166534',
                'en_pause'  => '#92400e',
                'abandonne' => '#475569',
                default     => '#c2410c',
              };
            ?>
            <article style="border:1px solid rgba(13,44,68,.1);border-radius:10px;padding:12px;background:#fcfdff;">
              <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:8px;flex-wrap:wrap;">
                <strong style="color:#0b2b44;font-size:.96rem;"><?= e($g['titre']) ?></strong>
                <span style="background:<?= $badgeBg ?>;color:<?= $badgeColor ?>;font-size:.75rem;font-weight:600;padding:3px 9px;border-radius:999px;"><?= e($stLabel) ?> &middot; <?= $pct ?>%</span>
              </div>
              <div style="font-size:.82rem;color:#4a6275;margin-top:3px;">
                <?= e($tLabel) ?>: <strong><?= e($fmtNum($g['valeur_depart'])) ?></strong> &rarr; <strong><?= e($fmtNum($g['valeur_cible'])) ?></strong> <?= e($g['unite']) ?>
                <?php if ($g['latest_value'] !== null): ?>
                  &middot; Latest: <strong><?= e($fmtNum($g['latest_value'])) ?></strong>
                  <?php if ($g['is_reducing'] && $g['delta'] < 0): ?>
                    <span style="color:#166534;">(down <?= e($fmtNum(abs($g['delta']))) ?>)</span>
                  <?php elseif (!$g['is_reducing'] && $g['delta'] > 0): ?>
                    <span style="color:#166534;">(+<?= e($fmtNum($g['delta'])) ?>)</span>
                  <?php endif; ?>
                <?php endif; ?>
              </div>
              <div role="progressbar" aria-valuenow="<?= $pct ?>" aria-valuemin="0" aria-valuemax="100" aria-label="<?= e($g['titre']) ?> progress" style="height:7px;border-radius:999px;background:rgba(13,44,68,.09);overflow:hidden;margin-top:8px;">
                <div style="height:100%;width:<?= $pct ?>%;background:<?= $pct >= 100 ? '#16a34a' : '#f97316' ?>;border-radius:999px;"></div>
              </div>
              <div style="margin-top:6px;font-size:.78rem;color:#526b80;display:flex;justify-content:space-between;align-items:center;gap:8px;flex-wrap:wrap;">
                <span>
                  <?php $ec = (int) $g['entry_count']; ?>
                  Island: <strong><?= $ec ?></strong> <?= $ec === 1 ? 'flower' : 'flowers' ?> added
                  <?php if ($g['statut'] === 'atteint'): ?>
                    &middot; <span style="color:#166534;font-weight:600;">Stepping stone laid!</span>
                  <?php else: ?>
                    &middot; Target lays a <strong>stone &amp; gift</strong>
                  <?php endif; ?>
                </span>
                <a href="index.php?action=m3_index&amp;goal=<?= (int) $g['id'] ?>#world" style="color:#c2410c;font-weight:600;text-decoration:none;"><?= $activeGoalId === (int) $g['id'] ? 'Currently viewing' : 'Visit this island &rarr;' ?></a>
              </div>
            </article>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </section>

      <!-- ENTITY 2: DAILY PROGRESS -->
      <section aria-labelledby="jw-progress-heading" style="background:#fff;border:1px solid rgba(13,44,68,.14);border-radius:14px;padding:18px;">
        <div style="display:flex;justify-content:space-between;align-items:baseline;gap:8px;margin-bottom:10px;">
          <h3 id="jw-progress-heading" style="margin:0;color:#0b2b44;">2. Daily Progress</h3>
          <span style="font-size:.8rem;color:#526b80;">Every step you take</span>
        </div>

        <?php if ($userGoals): ?>
          <?= $form('log_progress', 0, $activeGoalId > 0 ? '<input type="hidden" name="back_goal" value="' . $activeGoalId . '">' : '') ?>
            <div style="background:#f4f8fb;border-radius:10px;padding:12px;display:grid;gap:8px;margin-bottom:14px;">
              <label style="display:grid;gap:3px;font-size:.82rem;">
                <span>For which goal?</span>
                <select name="goal_id" required style="padding:7px 9px;border:1px solid rgba(13,44,68,.2);border-radius:8px;background:#fff;">
                  <?php foreach ($userGoals as $g): ?>
                    <option value="<?= (int) $g['id'] ?>"<?= $activeGoalId === (int) $g['id'] ? ' selected' : '' ?>><?= e($g['titre']) ?> (<?= e($fmtNum($g['valeur_depart'])) ?> &rarr; <?= e($fmtNum($g['valeur_cible'])) ?> <?= e($g['unite']) ?>)</option>
                  <?php endforeach; ?>
                </select>
              </label>
              <div style="display:grid;grid-template-columns:1fr 1fr;gap:8px;">
                <label style="display:grid;gap:3px;font-size:.82rem;">
                  <span>Today's count / value</span>
                  <input type="number" name="valeur" step="any" min="0" required placeholder="e.g. 8" style="padding:7px 9px;border:1px solid rgba(13,44,68,.2);border-radius:8px;background:#fff;">
                </label>
                <label style="display:grid;gap:3px;font-size:.82rem;">
                  <span>Mood</span>
                  <select name="humeur" style="padding:7px 9px;border:1px solid rgba(13,44,68,.2);border-radius:8px;background:#fff;">
                    <?php foreach ($moodLabels as $mv => $ml): ?>
                      <option value="<?= $mv ?>"<?= $mv === 3 ? ' selected' : '' ?>><?= e($ml) ?></option>
                    <?php endforeach; ?>
                  </select>
                </label>
              </div>
              <label style="display:grid;gap:3px;font-size:.82rem;">
                <span>Private note (optional)</span>
                <input type="text" name="note" maxlength="500" placeholder="e.g. Smoked 2 fewer today after a walk" style="padding:7px 9px;border:1px solid rgba(13,44,68,.2);border-radius:8px;background:#fff;">
              </label>
              <button type="submit" class="btn btn-primary" style="justify-self:start;padding:7px 16px;">Log today's progress</button>
            </div>
          </form>
        <?php else: ?>
          <p style="font-size:.88rem;opacity:.78;margin:0 0 12px;">Create a goal on the left first, then log your daily progress here.</p>
        <?php endif; ?>

        <h4 style="margin:6px 0 8px;font-size:.9rem;color:#0b2b44;">Recent progress entries</h4>
        <?php if (!$userProgress): ?>
          <p style="font-size:.86rem;opacity:.75;margin:0;">No daily progress entries yet.</p>
        <?php else: ?>
          <ul style="list-style:none;padding:0;margin:0;display:grid;gap:8px;">
            <?php foreach ($userProgress as $entry):
              $start = (float) $entry['valeur_depart'];
              $target = (float) $entry['valeur_cible'];
              $val = (float) $entry['valeur'];
              $reducing = $target < $start;
              $diff = $val - $start;
            ?>
            <li style="font-size:.85rem;padding:8px 10px;background:#f8fafc;border:1px solid rgba(13,44,68,.08);border-radius:8px;">
              <div style="display:flex;justify-content:space-between;gap:8px;flex-wrap:wrap;">
                <strong style="color:#0b2b44;"><?= e($entry['goal_titre']) ?></strong>
                <span style="opacity:.7;"><?= e(date('j M Y', strtotime($entry['date_saisie']))) ?></span>
              </div>
              <div style="margin-top:2px;color:#27445c;">
                Recorded <strong><?= e($fmtNum($val)) ?> <?= e($entry['unite']) ?></strong>
                <?php if ($reducing && $diff < 0): ?>
                  &middot; <span style="color:#166534;font-weight:600;"><?= e($fmtNum(abs($diff))) ?> fewer than start</span>
                <?php elseif (!$reducing && $diff > 0): ?>
                  &middot; <span style="color:#166534;font-weight:600;">+<?= e($fmtNum($diff)) ?> from start</span>
                <?php endif; ?>
                &middot; Mood: <?= e($moodLabels[(int) $entry['humeur']] ?? ($entry['humeur'] . '/5')) ?>
              </div>
              <?php if (!empty($entry['note'])): ?>
                <div style="margin-top:3px;font-style:italic;color:#4a6275;">&ldquo;<?= e($entry['note']) ?>&rdquo;</div>
              <?php endif; ?>
            </li>
            <?php endforeach; ?>
          </ul>
        <?php endif; ?>
      </section>
    </div>
  </div>
  <?php endif; ?>
  <p class="jw-note"><a href="index.php?action=ri_space">My journey analysis</a> &middot; <a href="index.php?action=m3_lab">Recovery Lab (Digital Twin, Simulator &amp; Knowledge Graph)</a></p>
  <p class="jw-note">My world helps you keep going. It does not replace a doctor or a psychologist. In an emergency, call <a href="tel:190">190</a>.</p>
  <?php if (in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true)): ?><p class="jw-note">Only on this computer, never saved: see a sample world after <a href="index.php?action=m3_index&amp;world_preview=1">4 goals</a>, <a href="index.php?action=m3_index&amp;world_preview=2">12 goals</a>, <a href="index.php?action=m3_index&amp;world_preview=3">24 goals</a>.</p><?php endif; ?>
</section>
<?php require __DIR__ . '/_layout_bottom.php'; ?>
