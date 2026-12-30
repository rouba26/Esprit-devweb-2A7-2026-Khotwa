<?php /* Menu of the back office. The list itself is ad_nav() in config/helpers_admin.php. */
$adLink = static function (string $k, array $s) use ($adKey, $adWait): void {
    $n = 0; foreach ($s[3] as $a => $p) { $n += $adWait[$a] ?? 0; }
    echo '<li><a href="' . ad_url(array_key_first($s[3])) . '"' . ($k === $adKey ? ' aria-current="true"' : '') . '>' . ad_icon($s[1]) . '<span>' . e($s[0]) . '</span>' . ($n ? '<b class="cnt">' . $n . '<span class="sr"> waiting</span></b>' : '') . '</a></li>';
}; ?>
<a class="skip" href="#main">Skip to content</a>
<svg width="0" height="0" style="position:absolute" aria-hidden="true" focusable="false"><defs><linearGradient id="khRing" x1="0" y1="0" x2="1" y2="0"><stop offset="0" stop-color="#01495C"/><stop offset="1" stop-color="#009E9F"/></linearGradient><linearGradient id="khRing2" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#00B7B8"/><stop offset="1" stop-color="#009E9F"/></linearGradient></defs></svg>
<div class="mb"><button type="button" class="mb-btn" data-menu aria-expanded="false" aria-controls="side"><span class="sr">Menu</span><i></i></button>
  <a class="brand" href="<?= ad_url('admin') ?>"><svg viewBox="480 100 590 510" aria-hidden="true" focusable="false"><?php include FRONT_INC . 'khotwa_mark.php'; ?></svg><span>KHOTWA</span></a></div>
<aside class="side" id="side">
  <a class="brand" href="<?= ad_url('admin') ?>"><svg viewBox="480 100 590 510" aria-hidden="true" focusable="false"><?php include FRONT_INC . 'khotwa_mark.php'; ?></svg><span>KHOTWA<small>Back office</small></span></a>
  <nav aria-label="Back office">
    <ul><?php foreach ($adNav as $k => $s) { if (!$s[2]) { $adLink($k, $s); } } ?></ul>
    <h2>Modules</h2>
    <ul><?php foreach ($adNav as $k => $s) { if ($s[2]) { $adLink($k, $s); } } ?></ul>
  </nav>
  <div class="side-end">
    <?= lang_buttons('side-lang') ?>
    <a href="index.php?action=home"><?= ad_icon('out') ?><span>See the site</span></a>
    <a href="index.php?action=logout"><?= ad_icon('leave') ?><span>Log out <small><?= e(get_value($_SESSION, 'username')) ?></small></span></a>
  </div>
</aside>
<div class="veil" data-menu-close></div>
