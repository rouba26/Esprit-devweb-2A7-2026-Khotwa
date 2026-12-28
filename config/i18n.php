<?php
declare(strict_types=1);

/*
 | Languages of the site: English (written in the pages), French and Arabic (lang/fr.php, lang/ar.php).
 | A finished page goes through i18n_page(): every sentence is looked up in the dictionary of the chosen language.
 | A sentence that is not in the dictionary stays in English, so nothing can break.
 |   key   : the English sentence. Numbers are {1}, {2}; dates {d}; free words {x}; tags inside it <1>…</1>.
 |   value : the translation. Several forms separated by "||" follow the first number:
 |           French one||many, Arabic one||two||3 to 10||11 and more (0 uses the last one).
*/
const LANGS = ['en' => 'English', 'fr' => 'Français', 'ar' => 'العربية'];

function lang(): string
{
    static $l; if ($l !== null) { return $l; }
    $c = $_COOKIE['khotwa_lang'] ?? 'en';
    return $l = is_string($c) && isset(LANGS[$c]) ? $c : 'en';
}

/** ?lang=fr on any address: remembers the choice for a year, then shows the same page. */
function lang_choose(): void
{
    $to = $_GET['lang'] ?? null;
    if (!is_string($to) || !isset(LANGS[$to])) { return; }
    setcookie('khotwa_lang', $to, ['expires' => time() + 31536000, 'path' => '/', 'samesite' => 'Lax', 'httponly' => false]);
    $q = $_GET; unset($q['lang']);
    header('Location: index.php' . ($q ? '?' . http_build_query($q) : '')); exit;
}
function lang_link(string $to): string { $q = $_GET; $q['lang'] = $to; return 'index.php?' . htmlspecialchars(http_build_query($q), ENT_QUOTES); }
/** The three round buttons EN, FR, AR. */
function lang_buttons(string $class = 'langs'): string
{
    $h = '<div class="' . $class . '" role="group" aria-label="Language" translate="no">';
    foreach (LANGS as $k => $n) { $h .= '<a href="' . lang_link($k) . '" hreflang="' . $k . '" lang="' . $k . '" title="' . $n . '" aria-label="' . $n . '"' . ($k === lang() ? ' aria-current="true"' : '') . '>' . strtoupper($k) . '</a>'; }
    return $h . '</div>';
}

final class I18n
{
    /** @var array<string,string> */ private array $dict;
    /** @var array<int,array{0:string,1:string}> */ private array $free = [];
    /** @var array<string,int> sentences without translation (tools/lang_missing.php) */ public array $missing = [];
    public bool $collect = false;   // list whole sentences only
    private const INLINE = ['a' => 1, 'b' => 1, 'strong' => 1, 'em' => 1, 'i' => 1, 'span' => 1, 'small' => 1, 'abbr' => 1, 'time' => 1, 'u' => 1, 'mark' => 1, 'sup' => 1, 'sub' => 1, 'code' => 1, 'q' => 1, 'cite' => 1, 's' => 1];
    private const MONTHS = 'January|February|March|April|May|June|July|August|September|October|November|December|Jan|Feb|Mar|Apr|Jun|Jul|Aug|Sept|Sep|Oct|Nov|Dec';
    private const DAYS = 'Monday|Tuesday|Wednesday|Thursday|Friday|Saturday|Sunday|Mon|Tue|Wed|Thu|Fri|Sat|Sun';
    private const NAMES = [
        'fr' => [['janvier', 'février', 'mars', 'avril', 'mai', 'juin', 'juillet', 'août', 'septembre', 'octobre', 'novembre', 'décembre'], ['janv.', 'févr.', 'mars', 'avr.', 'mai', 'juin', 'juil.', 'août', 'sept.', 'oct.', 'nov.', 'déc.'], ['lundi', 'mardi', 'mercredi', 'jeudi', 'vendredi', 'samedi', 'dimanche'], ['lun.', 'mar.', 'mer.', 'jeu.', 'ven.', 'sam.', 'dim.']],
        'ar' => [['جانفي', 'فيفري', 'مارس', 'أفريل', 'ماي', 'جوان', 'جويلية', 'أوت', 'سبتمبر', 'أكتوبر', 'نوفمبر', 'ديسمبر'], ['جانفي', 'فيفري', 'مارس', 'أفريل', 'ماي', 'جوان', 'جويلية', 'أوت', 'سبتمبر', 'أكتوبر', 'نوفمبر', 'ديسمبر'], ['الاثنين', 'الثلاثاء', 'الأربعاء', 'الخميس', 'الجمعة', 'السبت', 'الأحد'], ['الاثنين', 'الثلاثاء', 'الأربعاء', 'الخميس', 'الجمعة', 'السبت', 'الأحد']],
    ];

    public function __construct(private string $lang, array $dict)
    {
        $this->dict = $dict;
        foreach ($dict as $k => $v) {
            if (!str_contains((string) $k, '{x}')) { continue; }
            $i = 0; $re = str_replace('\{x\}', '(.+?)', preg_quote((string) $k, '~'), $i);
            $re = (string) preg_replace('~\\\\\{(\d+)\\\\\}~', '(?<n$1>\{\d+\})', $re);   // {1} of the sentence can be {2} once a free part holds a number too
            $this->free[] = [-strlen((string) $k), '~^' . $re . '$~us', $v, $i];
        }
        sort($this->free);   // the most precise pattern first
    }

    /** One date in words: "Wed 23 December 2026, 14:00". */
    private function date(string $s): string
    {
        $n = self::NAMES[$this->lang] ?? null; if (!$n) { return $s; }
        $short = array_map(static fn($m) => substr($m, 0, 3), $full = array_slice(explode('|', self::MONTHS), 0, 12));
        $s = (string) preg_replace_callback('~\b(' . self::MONTHS . ')\b~', static fn($m) => in_array($m[1], $full, true) && $m[1] !== 'May' ? $n[0][array_search($m[1], $full, true)] : $n[1][array_search(substr($m[1], 0, 3), $short, true)], $s);
        $dn = array_slice(explode('|', self::DAYS), 0, 7);
        $s = (string) preg_replace_callback('~\b(' . self::DAYS . ')\b~', static fn($m) => strlen($m[1]) > 3 ? $n[2][array_search($m[1], $dn, true)] : $n[3][array_search($m[1], array_map(static fn($d) => substr($d, 0, 3), $dn), true)], $s);
        $s = (string) preg_replace('~\b(\d{1,2})(?:st|nd|rd|th)\b~', '$1', $s);
        // "December 23, 2026" is written day first
        return $this->lang === 'fr' ? (string) preg_replace('~^(\p{L}+\.?) (\d{1,2}), (\d{4})$~u', '$2 $1 $3', $s) : str_replace(', ', '، ', (string) preg_replace('~^(\p{L}+) (\d{1,2}), (\d{4})$~u', '$2 $1 $3', $s));
    }

    /** Translation of one sentence, or null. $s is plain text, tags inside it are <1>…</1>. */
    public function text(string $s): ?string
    {
        if (!preg_match('~\p{L}~u', $s)) { return $s; }
        if (isset($this->dict[$s])) { return explode('||', $this->dict[$s])[0]; }
        $vals = []; $dates = [];
        $D = '(?:(?:' . self::DAYS . '),? )?(?:\d{1,2}(?:st|nd|rd|th)? (?:' . self::MONTHS . ')\b(?:,? \d{4})?|(?:' . self::MONTHS . ') \d{1,2}, \d{4}|(?:' . self::MONTHS . ') \d{4})|\b(?:' . self::DAYS . ') \d{1,2}\b';
        $k = (string) preg_replace_callback('~' . $D . '~u', function ($m) use (&$dates) { $dates[] = $this->date($m[0]); return '{d}'; }, $s);
        if ($k === '{d}') { return $dates[0] ?? $s; }
        if (preg_match('~^(?:' . self::DAYS . '|' . self::MONTHS . ')$~', $k)) { return $this->date($k); }
        $k = (string) preg_replace_callback('~(?<![<{\p{L}/\d])\d+(?:[.,:]\d+)*(?![\d>])~u', static function ($m) use (&$vals) { $vals[] = $m[0]; return '{' . count($vals) . '}'; }, $k);
        if ($k !== $s && !preg_match('~\p{L}~u', str_replace('{d}', '', $k))) { return $this->fill($this->lang === 'ar' ? str_replace(', ', '، ', $k) : $k, $vals, $dates, []); }
        if (isset($this->dict[$k])) { return $this->fill($this->dict[$k], $vals, $dates, []); }
        $joined = preg_match('~[.!?] \p{Lu}~u', $k) ? $this->sentences($s) : null; if ($joined !== null) { return $joined; }
        foreach ($this->free as [, $re, $v, $nx]) {
            if (preg_match($re, $k, $m)) {
                $x = []; $own = [];
                foreach ($m as $g => $w) { if (is_string($g)) { $own[(int) substr($g, 1)] = $vals[(int) trim($w, '{}') - 1] ?? $w; } }
                for ($g = 1; isset($m[$g]); $g++) { if (!preg_match('~^\{\d+\}$~', $m[$g]) || !in_array($m[$g], array_filter($m, 'is_string', ARRAY_FILTER_USE_KEY), true)) { $x[] = $m[$g]; } }
                if (count($x) !== $nx) { continue; }
                if ($own) { ksort($own); $v = $this->fill($v, array_values($own + []), [], []); }
                foreach ($x as &$w) { $w = $this->fill($this->part($this->fill($w, $vals, [], [])), [], $dates, []); } unset($w); return $this->fill($v, $vals, $dates, $x); }
        }
        if (($o = $this->pieces($s, $k)) !== null) { return $o; }
        // "How often do you dri…": a sentence cut by the page
        if (mb_strlen($s) > 24 && str_ends_with($s, '…')) {
            $a = mb_substr($k, 0, -1); foreach ($this->dict as $q => $v) { if (str_starts_with((string) $q, $a)) { $w = $this->fill($v, $vals, $dates, []); return mb_strlen($w) > mb_strlen($a) + 2 ? mb_substr($w, 0, mb_strlen($a)) . '…' : $w; } }
        }
        if (($o = $this->sentences($s)) !== null) { return $o; }
        $this->missing[$k] = ($this->missing[$k] ?? 0) + 1;
        return $this->collect ? $s : null;
    }

    /** Several sentences written one after the other: all of them are known, or nothing. */
    private function sentences(string $s): ?string
    {
        if (!preg_match('~[.!?] \S~', $s) || count($part = (array) preg_split('~(?<=[.!?]) (?=\S)~u', $s)) < 2) { return null; }
        $save = [$this->missing, $this->collect]; $this->collect = false; $o = [];
        foreach ($part as $w) { if (($t = $this->text($w)) === null) { $o = null; break; } $o[] = $t; }
        [$this->missing, $this->collect] = $save; return $o ? implode(' ', $o) : null;
    }

    /** What stands in for {x}: a word, a word written in small letters, or a list of them. */
    private function part(string $w): string
    {
        $save = [$this->missing, $this->collect]; $this->collect = false; $r = null;
        $one = function (string $p): ?string {
            if (($t = $this->text($p)) !== null) { return $t; }
            if (preg_match('~^“(.+)”$~u', $p, $m) && ($t = $this->text($m[1])) !== null) { return $this->lang === 'fr' ? "«\u{a0}$t\u{a0}»" : "«{$t}»"; }
            $up = mb_strtoupper(mb_substr($p, 0, 1)) . mb_substr($p, 1);
            return $up !== $p && ($t = $this->text($up)) !== null ? mb_strtolower(mb_substr($t, 0, 1)) . mb_substr($t, 1) : null;
        };
        foreach (str_contains($w, '; ') ? ['; ', '', ', '] : ['', ', '] as $cut) {
            $o = array_map($one, $cut === '' ? [$w] : explode($cut, $w));
            if (!in_array(null, $o, true)) { $r = implode($this->lang === 'ar' ? strtr($cut, [',' => '،', ';' => '؛']) : strtr($cut, [';' => "\u{a0};"]), $o); break; }
        }
        [$this->missing, $this->collect] = $save; return $r ?? $w;
    }

    /** "Lessons | KHOTWA", "State: open": each piece is looked up alone. */
    private function pieces(string $s, string $k): ?string
    {
        $save = [$this->missing, $this->collect]; $this->collect = false; $out = null;
        foreach ([' | ', ' — ', ' · ', ': ', ', '] as $cut) {
            if (!str_contains($s, $cut) || ($cut === ', ' && !str_contains($k, '{'))) { continue; }
            $o = []; $ok = true;
            foreach (explode($cut, $s) as $w) { $t = $this->text($w); if ($t === null && strcasecmp($w, 'KHOTWA') !== 0) { $ok = false; break; } $o[] = $t ?? $w; }
            if ($ok) { $out = implode($cut === ', ' && $this->lang === 'ar' ? '، ' : ($cut === ': ' && $this->lang === 'fr' ? "\u{a0}: " : ($cut === ' — ' ? ' | ' : $cut)), $o); break; }
        }
        [$this->missing, $this->collect] = $save; return $out;
    }

    private function fill(string $v, array $vals, array $dates, array $x): string
    {
        if (str_contains($v, '||')) {
            $f = explode('||', $v); $n = isset($vals[0]) ? (int) $vals[0] : 1; $r = $n % 100; $last = count($f) - 1;
            $v = $this->lang === 'ar' ? $f[min($last, $n === 1 ? 0 : ($n === 2 ? 1 : ($r >= 3 && $r <= 10 ? 2 : 3)))] : $f[$n < 2 ? 0 : $last];
        }
        $v = (string) preg_replace_callback('~\{(\d+)\}~', static fn($m) => $vals[(int) $m[1] - 1] ?? $m[0], $v);
        foreach ([['{d}', $dates], ['{x}', $x]] as [$mark, $list]) { foreach ($list as $w) { $i = strpos($v, $mark); if ($i !== false) { $v = substr_replace($v, $w, $i, 3); } } }
        return $v;
    }

    public function page(string $html): string
    {
        $re = '~<!--.*?-->|<(script|style|textarea)\b.*?</\1\s*>|<svg\b.*?</svg\s*>|</?[a-zA-Z!](?:"[^"]*"|\'[^\']*\'|[^\'">])*+>|[^<]+|<~is';
        if (!preg_match_all($re, $html, $m)) { return $html; }
        $out = ''; $run = []; $skip = 0; $skipTag = '';
        foreach ($m[0] as $t) {
            if ($t[0] !== '<' || $t === '<') { if ($skip) { $out .= $t; } else { $run[] = ['t', $t]; } continue; }
            $name = preg_match('~^</?([a-zA-Z][a-zA-Z0-9]*)~', $t, $n) ? strtolower($n[1]) : '!'; $close = ($t[1] ?? '') === '/';
            if ($skip) { if ($name === $skipTag) { $skip += $close ? -1 : (str_ends_with($t, '/>') ? 0 : 1); } $out .= $t; continue; }
            if (!$close && str_contains($t, 'translate="no"') && !in_array($name, ['input', 'img', 'br'], true)) { $out .= $this->run($run) . $t; $run = []; $skip = 1; $skipTag = $name; continue; }
            if ($name === 'svg') { $run[] = ['x', $this->svg($t)]; continue; }
            if ($name === 'br' || $name === 'img' || $name === 'wbr') { $run[] = ['x', $this->attrs($t, $name)]; continue; }
            if ($name === 'textarea') { $out .= $this->run($run) . preg_replace_callback('~^<textarea\b(?:"[^"]*"|[^">])*+>~i', fn($a) => $this->attrs($a[0], $name), $t); $run = []; continue; }
            if (isset(self::INLINE[$name])) { $run[] = [$close ? 'c' : 'o', $close ? $t : $this->attrs($t, $name), $name]; continue; }
            $out .= $this->run($run); $run = [];
            $out .= $close || $name === '!' || $name === 'script' || $name === 'style' ? $t : $this->attrs($t, $name);
        }
        return $out . $this->run($run);
    }

    /** A piece of page between two blocks: builds the small tree of its inline tags, then translates it. */
    private function run(array $run): string
    {
        if (!$run) { return ''; }
        $open = []; $pair = [];
        foreach ($run as $i => $t) {
            if ($t[0] === 'o') { $open[] = $i; }
            elseif ($t[0] === 'c' && $open && $run[end($open)][2] === $t[2]) { $j = array_pop($open); $pair[$j] = $i; $pair[$i] = $j; }
        }
        $out = ''; $part = [];   // a tag that opens here and closes after a block is a limit
        for ($i = 0, $n = count($run); $i < $n; $i++) {
            if (in_array($run[$i][0], ['o', 'c'], true) && !isset($pair[$i])) { $out .= $this->nodes($this->tree($part)) . $run[$i][1]; $part = []; } else { $part[] = $run[$i]; }
        }
        return $out . $this->nodes($this->tree($part));
    }
    private function tree(array $part): array
    {
        $root = []; $st = [&$root];
        foreach ($part as $t) {
            $top = &$st[count($st) - 1];
            if ($t[0] === 'o') { $top[] = ['e', $t[1], [], '</' . $t[2] . '>']; $st[] = &$top[count($top) - 1][2]; }
            elseif ($t[0] === 'c') { array_pop($st); }
            else { $top[] = $t; }
            unset($top);
        }
        return $root;
    }
    private static function words(array $l): bool { foreach ($l as $n) { if ($n[0] === 't' ? preg_match('~\p{L}~u', html_entity_decode($n[1], ENT_QUOTES | ENT_HTML5)) : ($n[0] === 'e' && self::words($n[2]))) { return true; } } return false; }

    private function nodes(array $l): string
    {
        if (!self::words($l)) { return self::raw($l); }
        $a = 0; $b = count($l) - 1; $has = static fn($n) => $n[0] === 't' ? trim(html_entity_decode($n[1], ENT_QUOTES | ENT_HTML5), " \t\r\n\u{a0}") !== '' : ($n[0] === 'e' && trim(strip_tags(self::raw([$n]))) !== '');
        while (!$has($l[$a])) { $a++; } while (!$has($l[$b])) { $b--; }
        $head = self::raw(array_slice($l, 0, $a)); $tail = self::raw(array_slice($l, $b + 1)); $mid = array_slice($l, $a, $b - $a + 1);
        $direct = false; foreach ($mid as $n) { if ($n[0] === 't' && preg_match('~[\p{L}\d]~u', html_entity_decode($n[1], ENT_QUOTES | ENT_HTML5))) { $direct = true; } }
        if ($direct) {
            $tags = []; $key = $this->key($mid, $tags); $t = $this->text(trim((string) preg_replace('~\s+~u', ' ', $key)));
            if ($t !== null) {
                preg_match('~^\s*~u', $key, $w1); preg_match('~\s*$~u', $key, $w2);
                $h = htmlspecialchars($t, ENT_NOQUOTES); $h = str_replace(['&lt;br&gt;'], ['<br>'], $h);
                $h = (string) preg_replace_callback('~&lt;(/?)(\d+)(/?)&gt;~', static fn($m) => $m[1] === '/' ? ($tags[(int) $m[2]][1] ?? '') : ($tags[(int) $m[2]][0] ?? ''), $h);
                return $head . $w1[0] . $h . $w2[0] . $tail;
            }
        }
        $o = ''; foreach ($mid as $n) {
            if ($n[0] === 'e') { $o .= $n[1] . $this->nodes($n[2]) . $n[3]; }
            elseif ($n[0] === 't') { $o .= count($mid) === 1 ? $n[1] : $this->bit($n[1]); }
            else { $o .= $n[1]; }
        }
        return $head . $o . $tail;
    }
    private function bit(string $raw): string
    {
        $s = html_entity_decode($raw, ENT_QUOTES | ENT_HTML5); if (!preg_match('~^(\W*\s*|\s*)(.*?)(\s*)$~us', $s, $m) || !preg_match('~\p{L}~u', $s)) { return $raw; }
        $t = $this->text(trim((string) preg_replace('~\s+~u', ' ', $m[2]))); return $t === null ? $raw : htmlspecialchars($m[1] . $t . $m[3], ENT_NOQUOTES);
    }
    private function key(array $l, array &$tags): string
    {
        $k = ''; foreach ($l as $n) {
            if ($n[0] === 't') { $k .= html_entity_decode($n[1], ENT_QUOTES | ENT_HTML5); continue; }
            if ($n[0] === 'x' && preg_match('~^<br~i', $n[1])) { $k .= '<br>'; continue; }
            $i = count($tags) + 1; $tags[$i] = $n[0] === 'x' ? [$n[1], ''] : [$n[1], $n[3]];
            $k .= $n[0] === 'x' ? "<$i/>" : "<$i>" . $this->key($n[2], $tags) . "</$i>";
        }
        return $k;
    }
    private static function raw(array $l): string { $o = ''; foreach ($l as $n) { $o .= $n[0] === 'e' ? $n[1] . self::raw($n[2]) . $n[3] : $n[1]; } return $o; }
    private function svg(string $s): string
    {
        $s = (string) preg_replace_callback('~<svg\b(?:"[^"]*"|[^">])*+>~i', fn($m) => $this->attrs($m[0], 'svg'), $s, 1);
        return str_contains($s, '<t') ? (string) preg_replace_callback('~(<(?:text|tspan|title)\b[^>]*>)([^<]+)(?=<)~', fn($m) => $m[1] . $this->bit($m[2]), $s) : $s;
    }
    private function attrs(string $tag, string $name): string
    {
        if (!str_contains($tag, '=')) { return $tag; }
        $list = 'title|alt|placeholder|aria-label|aria-description|aria-valuetext|aria-roledescription|label|summary|data-(?:confirm|ask|label|title|text|msg|empty|tip|name-t|say|hint|caption|word|on|off)';
        if ($name === 'input' && preg_match('~type="(submit|button|reset)"|type="text"[^>]* disabled~', $tag)) { $list .= '|value'; }
        if ($name === 'meta' && preg_match('~(?:name|property)="(?:description|og:title|og:description)"~', $tag)) { $list .= '|content'; }
        return (string) preg_replace_callback('~(\s(?:' . $list . ')=")([^"]+)(")~', function ($m) {
            $s = html_entity_decode($m[2], ENT_QUOTES | ENT_HTML5); $t = $this->text(trim((string) preg_replace('~\s+~u', ' ', $s)));
            return $t === null ? $m[0] : $m[1] . htmlspecialchars($t, ENT_QUOTES) . $m[3];
        }, $tag);
    }
}

function i18n(): ?I18n
{
    static $i, $done = false; if ($done) { return $i; } $done = true;
    $f = __DIR__ . '/../lang/' . lang() . '.php';
    return $i = lang() !== 'en' && is_file($f) ? new I18n(lang(), require $f) : null;
}
/** Text made in PHP that does not go through a page (files, messages). */
function t(string $s): string { return i18n()?->text($s) ?? $s; }

/** Last step of every page. */
function i18n_page(string $html): string
{
    $i = i18n(); if (!$i || $html === '') { return $html; }
    foreach (headers_list() as $h) { if (stripos($h, 'content-type:') === 0 && stripos($h, 'text/html') === false) { return $html; } }
    if (($html[strspn($html, " \t\r\n")] ?? '') !== '<') { return $html; }
    $l = lang(); $o = $i->page($html);
    $o = (string) preg_replace('~<html lang="en"~', '<html lang="' . $l . '"' . ($l === 'ar' ? ' dir="rtl"' : ''), $o, 1);
    if ($l === 'ar') { $o = str_replace('→', '←', $o); }   // "7 → 4" is read from the right
    if ($l === 'ar') {   // mirrored stylesheets, then the Arabic letters
        $o = (string) preg_replace_callback('~(<link\b[^>]*href=")css/([a-z0-9-]+\.css)(\?v=[\w.]+)?~', static fn($m) => $m[1] . (($t = @filemtime(__DIR__ . '/../css/rtl/' . $m[2])) ? "css/rtl/{$m[2]}?v=$t" : "css/{$m[2]}" . ($m[3] ?? '')), $o);
        $o = (string) preg_replace('~</head>~', '<link rel="stylesheet" href="css/ar.css?v=' . (int) @filemtime(__DIR__ . '/../css/ar.css') . '"></head>', $o, 1);
    }
    $v = is_file($js = __DIR__ . '/../js/lang/' . $l . '.js') ? filemtime($js) : 0;
    return $v ? (string) preg_replace('~<head>~', '<head><script src="js/lang/' . $l . '.js?v=' . $v . '"></script>', $o, 1) : $o;
}
