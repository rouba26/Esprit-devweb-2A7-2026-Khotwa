<?php
$pageTitle = 'Recovery Lab';
$place = 'world';
$journeyCss = ['css/recovery-lab.css?v=1'];
$journeyJs = [so_asset('js/recovery-lab.js')];
$clientData = [
    'csrf'       => UserController::getCsrfToken(),
    'simulation' => $simulation,
    'graph'      => $graph,
];
require __DIR__ . '/_layout_top.php';
?>
<script type="application/json" id="rl-data"><?= json_encode($clientData, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?></script>

<div class="rl-wrap">
  <section class="rl-intro">
    <div>
      <h2>Recovery Lab</h2>
      <p>
        Advanced personal analytics built strictly on top of your existing goals, progress, moods, and notes.
        Everything runs locally and privately for your account only.
      </p>
    </div>
    <span class="rl-chip">Read-only &middot; Private to you</span>
  </section>

  <!-- 1. DIGITAL TWIN -->
  <section class="rl-card" id="twin">
    <div class="rl-card-head">
      <h2>1. Recovery Digital Twin</h2>
      <span class="rl-sub">Live 5-dimension state vector of your recovery rhythm</span>
    </div>
    <div class="rl-twin-top">
      <div class="rl-score-ring">
        <div class="rl-score-num"><?= (int) $twin['readiness'] ?></div>
        <small class="rl-sub">Readiness / 100</small><br>
        <span class="rl-phase"><?= e($twin['phase']['label']) ?></span>
        <p style="font-size:.78rem;color:#4a6275;margin:8px 0 0;"><?= e($twin['phase']['desc']) ?></p>
      </div>
      <div class="rl-dims">
        <?php foreach ($twin['dimensions'] as $dim): ?>
          <div class="rl-dim-row">
            <div class="rl-dim-meta">
              <span><strong><?= e($dim['label']) ?></strong> <small>&mdash; <?= e($dim['hint']) ?></small></span>
              <strong><?= (int) $dim['score'] ?>%</strong>
            </div>
            <div class="rl-bar" role="progressbar" aria-valuenow="<?= (int) $dim['score'] ?>" aria-valuemin="0" aria-valuemax="100">
              <i style="width:<?= (int) $dim['score'] ?>%"></i>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    </div>

    <?php $maxAct = max(1, max(array_column($twin['sparkline'], 'activity'))); ?>
    <div class="rl-spark" aria-label="Last 14 days activity">
      <?php foreach ($twin['sparkline'] as $sp):
        $hPct = $sp['activity'] > 0 ? max(16, (int) round(($sp['activity'] / $maxAct) * 100)) : ($sp['hard'] > 0 ? 28 : 8);
        $cls = $sp['activity'] > 0 ? '' : ($sp['hard'] > 0 ? ' is-hard' : ' is-empty');
      ?>
        <div class="rl-spark-col" title="<?= e($sp['label']) ?>: <?= (int) $sp['activity'] ?> actions, <?= (int) $sp['hard'] ?> hard days">
          <div class="rl-spark-bar<?= $cls ?>" style="height:<?= $hPct ?>%"></div>
          <small><?= e(substr($sp['label'], 0, 2)) ?></small>
        </div>
      <?php endforeach; ?>
    </div>
  </section>

  <!-- 2. ANOMALY DETECTION + 3. MONTE CARLO SIMULATOR -->
  <div class="rl-grid-2">
    <section class="rl-card" id="anomalies">
      <div class="rl-card-head">
        <h2>2. Behavioral Anomaly Detection</h2>
        <span class="rl-sub">Status: <strong><?= e(ucfirst($anomalies['status'])) ?></strong></span>
      </div>
      <?php if (!$anomalies['signals']): ?>
        <div class="rl-alert is-positive">
          <strong>Steady pattern</strong>
          <p>No sudden mood dips, long gaps, or hard-day clusters were detected against your personal baseline.</p>
        </div>
      <?php else: ?>
        <div class="rl-alerts">
          <?php foreach ($anomalies['signals'] as $sig): ?>
            <div class="rl-alert is-<?= e($sig['severity']) ?>">
              <strong><?= e($sig['title']) ?></strong>
              <div class="rl-alert-metric"><?= e($sig['metric']) ?></div>
              <p><?= e($sig['message']) ?></p>
              <a class="or-link" href="<?= e($sig['action']['href']) ?>"><?= e($sig['action']['label']) ?></a>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
      <p class="rl-sub" style="margin:12px 0 0;">
        Baseline: mood <?= $anomalies['baseline']['mood_mean'] !== null ? e((string) $anomalies['baseline']['mood_mean']) . '/5' : 'building' ?>
        &middot; days since last entry: <?= $anomalies['baseline']['days_since_last'] !== null ? (int) $anomalies['baseline']['days_since_last'] : '—' ?>
        &middot; hard days (7d): <?= (int) $anomalies['baseline']['hard_days_7d'] ?>
      </p>
    </section>

    <section class="rl-card" id="simulator">
      <div class="rl-card-head">
        <h2>3. Intelligent Scenario Simulator</h2>
        <span class="rl-sub">Monte Carlo (250 paths &middot; P10 / P50 / P90)</span>
      </div>
      <?php if (!$goals): ?>
        <p class="rl-sub">Create a goal in <a href="index.php?action=m3_index#my-goals-progress">My world</a> to run trajectory simulations.</p>
      <?php else: ?>
        <form id="rl-sim-form" class="rl-sim-controls">
          <label>
            Goal
            <select name="goal_id">
              <?php foreach ($goals as $g): ?>
                <option value="<?= (int) $g['id'] ?>"<?= (int) $g['id'] === $selectedGoalId ? ' selected' : '' ?>><?= e($g['titre']) ?></option>
              <?php endforeach; ?>
            </select>
          </label>
          <label>
            Horizon
            <select name="horizon">
              <option value="30" selected>30 days</option>
              <option value="60">60 days</option>
              <option value="90">90 days</option>
            </select>
          </label>
          <label>
            Slip risk: <span id="rl-slip-val">14%</span>
            <input type="range" name="slip_prob" min="0" max="0.45" step="0.02" value="0.14">
          </label>
          <label>
            Effort pace: <span id="rl-boost-val">1.0x</span>
            <input type="range" name="boost" min="0.5" max="2.0" step="0.1" value="1.0">
          </label>
        </form>

        <div class="rl-sim-stats">
          <div class="rl-kpi"><small>Completion prob.</small><strong id="rl-kpi-prob"><?= e((string) ($simulation['summary']['success_prob'] ?? 0)) ?>%</strong></div>
          <div class="rl-kpi"><small>Median end (P50)</small><strong id="rl-kpi-median"><?= e((string) ($simulation['summary']['end_p50'] ?? 0)) ?>%</strong></div>
          <div class="rl-kpi"><small>Median target day</small><strong id="rl-kpi-day"><?= !empty($simulation['summary']['median_hit_day']) ? 'Day ' . (int) $simulation['summary']['median_hit_day'] : 'Beyond horizon' ?></strong></div>
          <div class="rl-kpi"><small>P10–P90 band</small><strong id="rl-kpi-band"><?= e((string) ($simulation['summary']['end_p10'] ?? 0)) ?>% – <?= e((string) ($simulation['summary']['end_p90'] ?? 0)) ?>%</strong></div>
        </div>

        <div class="rl-chart-wrap">
          <canvas id="rl-sim-canvas" role="img" aria-label="Monte Carlo projection chart with P10, P50 and P90 bands"></canvas>
        </div>
      <?php endif; ?>
    </section>
  </div>

  <!-- 4. RECOVERY KNOWLEDGE GRAPH -->
  <section class="rl-card" id="graph">
    <div class="rl-card-head">
      <h2>4. Recovery Knowledge Graph</h2>
      <span class="rl-sub"><?= (int) $graph['summary']['nodes'] ?> nodes &middot; <?= (int) $graph['summary']['edges'] ?> connections (click any node)</span>
    </div>
    <div class="rl-graph-box">
      <svg id="rl-graph-svg" viewBox="0 0 720 360" role="img" aria-label="Personal Recovery Knowledge Graph"></svg>
    </div>
    <div class="rl-graph-legend">
      <span><i class="rl-dot" style="background:#0b2b44"></i>Journey center</span>
      <span><i class="rl-dot" style="background:#0ea5a4"></i>Categories</span>
      <span><i class="rl-dot" style="background:#f97316"></i>Goals</span>
      <span><i class="rl-dot" style="background:#6366f1"></i>Mood states</span>
      <span><i class="rl-dot" style="background:#16a34a"></i>NLP themes</span>
    </div>
    <div class="rl-graph-info" id="rl-graph-info">Click any node above to highlight its connections across your journey.</div>
  </section>

  <!-- 5. MULTIMODAL JOURNAL INTELLIGENCE -->
  <section class="rl-card" id="journal">
    <div class="rl-card-head">
      <h2>5. Multimodal Journal Intelligence</h2>
      <span class="rl-sub"><?= (int) $journal['doc_count'] ?> private notes analyzed locally (EN / FR / AR / Darija)</span>
    </div>
    <div class="rl-grid-2">
      <div>
        <p style="margin:0 0 8px;font-size:.9rem;color:#27445c;">
          Sources: <strong><?= (int) $journal['sources']['progress'] ?></strong> progress notes,
          <strong><?= (int) $journal['sources']['hard_day'] ?></strong> hard-day notes,
          <strong><?= (int) $journal['sources']['reflection'] ?></strong> reflections.
          <?php if ($journal['alignment_pct'] !== null): ?>
            Text–mood alignment: <strong><?= (int) $journal['alignment_pct'] ?>%</strong> across <?= (int) $journal['compared'] ?> entries.
          <?php endif; ?>
        </p>
        <?php if ($journal['emotions']): ?>
          <div class="rl-tags">
            <?php foreach ($journal['emotions'] as $em): ?>
              <span class="rl-tag"><?= e($em['label']) ?> &middot; <?= (int) $em['count'] ?></span>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
        <?php if ($journal['keywords']): ?>
          <p class="rl-sub" style="margin:10px 0 4px;">Recurring words:</p>
          <div class="rl-tags">
            <?php foreach ($journal['keywords'] as $kw => $cnt): ?>
              <span class="rl-tag" style="background:#f8fafc;border:1px solid rgba(11,43,68,.12);"><?= e($kw) ?> (<?= (int) $cnt ?>)</span>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
        <div class="rl-alert is-positive" style="margin-top:12px;">
          <strong>Suggested reflection prompt</strong>
          <p><?= e($journal['prompt']) ?></p>
        </div>
      </div>

      <div class="rl-analyzer">
        <form id="rl-note-form">
          <label for="rl-note-text" style="display:block;font-size:.86rem;font-weight:600;color:#0b2b44;margin-bottom:6px;">
            Private in-memory analyzer (nothing is saved)
          </label>
          <textarea id="rl-note-text" name="text" rows="4" maxlength="1200" placeholder="Write a sentence in English, French, Arabic or Darija to test local signal detection…"></textarea>
          <button type="submit" class="btn btn-primary">Analyze note locally</button>
        </form>
        <div id="rl-note-out" class="rl-analyzer-out" hidden role="status"></div>
      </div>
    </div>
  </section>

  <p class="jw-note"><a href="index.php?action=m3_index">&larr; Back to My world</a> &middot; <a href="index.php?action=ri_space">My journey analysis</a></p>
</div>
<?php require __DIR__ . '/_layout_bottom.php'; ?>
