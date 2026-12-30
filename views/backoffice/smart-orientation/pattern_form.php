<?php /* Attend : $p (saved), $f (shown), $errors */
ad_open('Edit “' . $p['nom'] . '”', '', [], ['Patterns', ad_url('admin_so_patterns')]); $rules = json_decode((string) $p['regles'], true) ?: []; ?>
<div class="two">
<div class="box fm"><?php render_errors($errors); ?>
  <form method="post" data-keep action="<?= ad_url('admin_so_pattern_form', ['id' => $p['id']]) ?>"><?= csrf_field() ?>
    <div><label for="nom">Name</label><input id="nom" name="nom" maxlength="120" required value="<?= e($f['nom']) ?>"></div>
    <div><label for="description">Description <small>shown with the result</small></label><textarea id="description" name="description" rows="3" maxlength="500" required><?= e($f['description']) ?></textarea></div>
    <div><label for="conseil">Advice <small>optional</small></label><textarea id="conseil" name="conseil" rows="3" maxlength="500"><?= e((string) $f['conseil']) ?></textarea></div>
    <div><label for="seuil">Match needed, in % <small>30 to 100, higher is stricter</small></label><input id="seuil" name="seuil" type="number" min="30" max="100" step="1" required value="<?= is_numeric($f['seuil']) ? ad_num($f['seuil']) : e($f['seuil']) ?>"></div>
    <label class="ck"><input type="checkbox" name="actif" value="1"<?= $f['actif'] ? ' checked' : '' ?>> Look for this pattern</label>
    <div class="fm-end"><button class="btn btn-go" type="submit">Save</button><a class="btn" href="<?= ad_url('admin_so_patterns') ?>">Cancel</a></div>
  </form></div>
<section class="box"><h2>What it looks at</h2><ul class="todo"><?php foreach ($rules as $r): ?><li><p><?= e((string) ($r['libelle'] ?? '')) ?><small><?= ($r['type'] ?? '') === 'dimension' ? e(SO_DIMENSIONS[$r['cle']] ?? $r['cle']) . ' from ' . ad_num($r['min'] ?? 0) . '%' : 'One question, score from ' . ad_num($r['min'] ?? 0) ?>, counts <?= ad_num($r['poids'] ?? 1) ?></small></p></li><?php endforeach; ?></ul>
  <p class="hint">These rules are part of how the assessment is calculated, so they are shown but not edited here.</p></section>
</div>
<?php ad_close(); ?>
