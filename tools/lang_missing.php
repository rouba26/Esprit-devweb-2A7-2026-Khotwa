<?php
/* Lists the sentences of saved pages that have no translation.   php tools/lang_missing.php folder fr [prefix] */
if (PHP_SAPI !== 'cli') { exit; }
ini_set('pcre.jit', '1'); require __DIR__ . '/../config/i18n.php';
$f = __DIR__ . "/../lang/{$argv[2]}.php"; $i = new I18n($argv[2], is_file($f) ? require $f : []); $i->collect = true;
foreach (glob($argv[1] . '/' . ($argv[3] ?? '') . '*.html') as $p) { $i->page(file_get_contents($p)); if (preg_last_error()) { fwrite(STDERR, "$p " . preg_last_error_msg() . "\n"); } }
foreach ($i->missing as $k => $n) { echo str_replace("\n", ' ', (string) $k), "\n"; }
