<?php
declare(strict_types=1);

/**
 * Small PDF writer, without any library (PDF 1.4), with the letters of the site (lib/fonts, made by tools/pdf_fonts.py).
 * Positions are in points from the top corner where reading starts: left in English and French, right in Arabic.
 * The same drawing code works for both: with $rtl every shape and text is turned around, letters are joined and lines are ordered.
 */
class SimplePdf
{
    public const W = 595.28;   // A4
    public const H = 841.89;
    private const RIGHT_ONLY = 'آأؤإاةدذرزوىٱء';
    private const MIRROR = ['(' => ')', ')' => '(', '[' => ']', ']' => '[', '«' => '»', '»' => '«', '‹' => '›', '›' => '‹'];

    private static ?array $shapes = null;
    private array $pages = [];
    private string $buf = '';
    private array $used = [];

    public function __construct(private string $footer = '', private bool $rtl = false, private string $title = 'KHOTWA', private string $lang = 'en')
    {
        self::$shapes ??= require __DIR__ . '/fonts/shapes.php';
    }

    public function addPage(): void
    {
        $this->pages[] = $this->buf;
        $this->buf = '';
    }

    // ----- Shapes
    private static function c(array $rgb, string $op): string { return sprintf('%.3F %.3F %.3F %s ', $rgb[0] / 255, $rgb[1] / 255, $rgb[2] / 255, $op); }
    private function x(float $x, float $w = 0): float { return $this->rtl ? self::W - $x - $w : $x; }

    /** Rectangle, with round corners ($r), filled or only drawn ($line = width of the line). */
    public function box(float $x, float $y, float $w, float $h, array $rgb, float $r = 0, float $line = 0): void
    {
        $x = $this->x($x, $w); $b = self::H - $y - $h; $r = min($r, $w / 2, $h / 2); $k = $r * .4477;
        $p = $r <= 0 ? sprintf('%.2F %.2F %.2F %.2F re ', $x, $b, $w, $h) : sprintf('%.2F %.2F m %.2F %.2F l ', $x + $r, $b, $x + $w - $r, $b)
            . sprintf('%.2F %.2F %.2F %.2F %.2F %.2F c %.2F %.2F l ', $x + $w - $k, $b, $x + $w, $b + $k, $x + $w, $b + $r, $x + $w, $b + $h - $r)
            . sprintf('%.2F %.2F %.2F %.2F %.2F %.2F c %.2F %.2F l ', $x + $w, $b + $h - $k, $x + $w - $k, $b + $h, $x + $w - $r, $b + $h, $x + $r, $b + $h)
            . sprintf('%.2F %.2F %.2F %.2F %.2F %.2F c %.2F %.2F l ', $x + $k, $b + $h, $x, $b + $h - $k, $x, $b + $h - $r, $x, $b + $r)
            . sprintf('%.2F %.2F %.2F %.2F %.2F %.2F c h ', $x, $b + $k, $x + $k, $b, $x + $r, $b);
        $this->buf .= $line > 0 ? self::c($rgb, 'RG') . sprintf('%.2F w ', $line) . $p . "S\n" : self::c($rgb, 'rg') . $p . "f\n";
    }

    public function line(float $x1, float $y, float $x2, array $rgb, float $w = .6): void
    {
        $this->buf .= self::c($rgb, 'RG') . sprintf("%.2F w 0 J %.2F %.2F m %.2F %.2F l S\n", $w, $this->x($x1), self::H - $y, $this->x($x2), self::H - $y);
    }

    /** Part of a ring. Angles in degrees, 0 at the top, turning the way the text is read. */
    public function ring(float $cx, float $cy, float $r, float $from, float $to, float $w, array $rgb, bool $round = false): void
    {
        $cx = $this->x($cx); $cy = self::H - $cy; $n = max(1, (int) ceil(abs($to - $from) / 45)); $s = deg2rad(($to - $from) / $n); $k = 4 / 3 * tan($s / 4) * $r; $d = $this->rtl ? -1 : 1;
        $p = ''; $a = deg2rad($from);
        for ($i = 0; $i < $n; $i++, $a += $s) {
            $b = $a + $s; $x0 = sin($a) * $r; $y0 = cos($a) * $r; $x1 = sin($b) * $r; $y1 = cos($b) * $r;
            if ($i === 0) { $p = sprintf('%.2F %.2F m ', $cx + $d * $x0, $cy + $y0); }
            $p .= sprintf('%.2F %.2F %.2F %.2F %.2F %.2F c ', $cx + $d * ($x0 + cos($a) * $k), $cy + $y0 - sin($a) * $k, $cx + $d * ($x1 - cos($b) * $k), $cy + $y1 + sin($b) * $k, $cx + $d * $x1, $cy + $y1);
        }
        $this->buf .= self::c($rgb, 'RG') . sprintf('%.2F w %d J ', $w, $round ? 1 : 0) . $p . "S 0 J\n";
    }

    public function disc(float $cx, float $cy, float $r, array $rgb): void { $this->box($cx - $r, $cy - $r, 2 * $r, 2 * $r, $rgb, $r); }

    /** The KHOTWA mark (img/khotwa-mark.svg), never turned around. $letter = colour of the K. */
    public function mark(float $x, float $y, float $h, array $letter): void
    {
        $k = $h / 510; $x = $this->x($x, 590 * $k);
        $this->buf .= sprintf("q %.5F 0 0 %.5F %.2F %.2F cm 58 w 1 J 1 j ", $k, -$k, $x - 480 * $k, self::H - $y + 100 * $k);
        // the two arcs share the centre (757.2, 374.6)
        foreach ([[[0, 158, 159], 602.9, 564.2, 910.6, 184.3], [[0, 183, 184], 988.3, 273.8, 954.9, 545.7]] as [$rgb, $x0, $y0, $x1, $y1]) {
            $dx = $x1 - $x0; $dy = $y1 - $y0; $q = hypot($dx, $dy); $m = sqrt(max(0, 245 ** 2 - $q * $q / 4)); $cx = ($x0 + $x1) / 2 - $dy / $q * $m; $cy = ($y0 + $y1) / 2 + $dx / $q * $m;
            $a = atan2($y0 - $cy, $x0 - $cx); $b = atan2($y1 - $cy, $x1 - $cx); if ($b < $a) { $b += 2 * M_PI; } $n = 4; $s = ($b - $a) / $n; $t = 4 / 3 * tan($s / 4) * 245;
            $this->buf .= self::c($rgb, 'RG') . sprintf('%.1F %.1F m ', $x0, $y0);
            for ($i = 0; $i < $n; $i++, $a += $s) { $e = $a + $s; $this->buf .= sprintf('%.1F %.1F %.1F %.1F %.1F %.1F c ', $cx + cos($a) * 245 - sin($a) * $t, $cy + sin($a) * 245 + cos($a) * $t, $cx + cos($e) * 245 + sin($e) * $t, $cy + sin($e) * 245 - cos($e) * $t, $cx + cos($e) * 245, $cy + sin($e) * 245); }
            $this->buf .= 'S ';
        }
        $poly = static function (array $p): string { $o = ''; foreach (array_chunk($p, 2) as $i => $v) { $o .= $v[0] . ' ' . $v[1] . ($i ? ' l ' : ' m '); } return $o . 'h B '; };
        $this->buf .= self::c($letter, 'rg') . self::c($letter, 'RG') . '30 w ' . $poly([655, 280, 700, 280, 700, 585, 655, 585]) . '12 w ' . $poly([728, 430, 812, 430, 988, 600, 890, 600]) . $poly([790, 440, 936, 342, 842, 442]) . $poly([712, 411, 816, 411, 816, 439, 712, 439]);
        foreach ([[[254, 141, 18], [752, 347, 844, 347, 844, 358, 822, 379, 752, 379]], [[254, 141, 18], [842, 285, 934, 285, 934, 296, 912, 317, 842, 317]], [[253, 104, 28], [929, 220, 1007, 220, 1007, 226, 993, 240, 929, 240]]] as [$rgb, $p]) { $this->buf .= self::c($rgb, 'rg') . self::c($rgb, 'RG') . '22 w ' . $poly($p); }
        $this->buf .= "Q\n";
    }

    // ----- Text
    /** One line of text. $align: start, end or center, from $x. */
    public function text(float $x, float $y, string $s, float $size = 10, bool $bold = false, array $rgb = [12, 35, 64], string $align = 'start'): void
    {
        [$items, $w] = $this->glyphs($s, $bold); $w = $w * $size / 1000;
        $x = $align === 'end' ? $x - $w : ($align === 'center' ? $x - $w / 2 : $x);
        $x = $this->x($x, $w); $y = self::H - $y; $k = $size / 1000; $o = ''; $run = ''; $at = 0; $font = '';
        $flush = function () use (&$o, &$run, &$at, $y): void { if ($run !== '') { $o .= sprintf('1 0 0 1 %.2F %.2F Tm <%s> Tj ', $at, $y, $run); $run = ''; } };
        foreach ($items as [$f, $width, $list]) {
            if ($f !== $font) { $flush(); $o .= "/$f " . sprintf('%.2F Tf ', $size); $font = $f; $this->used[$f] = true; }
            if ($f[0] === 'l') { if ($run === '') { $at = $x; } $run .= sprintf('%04X', $list[0]); }
            else { for ($i = 0; $i < count($list); $i += 3) { $o .= sprintf('1 0 0 1 %.2F %.2F Tm <%04X> Tj ', $x + $list[$i + 1] * $k, $y + $list[$i + 2] * $k, $list[$i]); } }
            $x += $width * $k;
        }
        $flush();
        $o = 'BT ' . self::c($rgb, 'rg') . $o . 'ET';
        // the words in their normal order, for copying, searching and reading aloud
        if (preg_match('~\p{Arabic}~u', $s)) { $o = '/Span <</ActualText <FEFF' . strtoupper(bin2hex(mb_convert_encoding($s, 'UTF-16BE', 'UTF-8'))) . '>>> BDC ' . $o . ' EMC'; }
        $this->buf .= $o . "\n";
    }

    public function width(string $s, float $size, bool $bold = false): float { return $this->glyphs($s, $bold)[1] * $size / 1000; }

    /** @return string[] lines that fit in $w */
    public function wrap(string $s, float $w, float $size, bool $bold = false): array
    {
        $lines = []; $line = '';
        foreach (preg_split('~[ \n\r\t]+~', trim($s)) as $word) {
            $try = $line === '' ? $word : "$line $word";
            if ($line !== '' && $this->width($try, $size, $bold) > $w) { $lines[] = $line; $line = $word; } else { $line = $try; }
        }
        $lines[] = $line;
        return $lines;
    }

    /** What to draw, from left to right: [[font, width, glyphs]...] and the whole width (1/1000 of the size). */
    private function glyphs(string $s, bool $bold): array
    {
        $w = $bold ? '600' : '400'; $L = self::$shapes["l$w"]; $A = self::$shapes["a$w"];
        $ch = preg_split('//u', strtr((string) preg_replace('~\p{Cf}~u', '', $s), ["\u{202f}" => ' ', "\u{a0}" => ' ', '→' => '>']), -1, PREG_SPLIT_NO_EMPTY); $n = count($ch);
        $isA = static fn(?string $c): bool => $c !== null && (bool) preg_match('~^[\x{621}-\x{63A}\x{640}-\x{64A}\x{671}]$~u', $c);
        $isM = static fn(?string $c): bool => $c !== null && (bool) preg_match('~^[\x{64B}-\x{652}\x{670}]$~u', $c);
        // 1. letters with their marks, joined to their neighbours
        $cell = []; $joined = false;
        for ($i = 0; $i < $n; $i++) {
            $c = $ch[$i];
            if ($isA($c)) {
                $marks = ''; while ($isM($ch[$i + 1] ?? null)) { $marks .= $ch[++$i]; }
                if (mb_strlen($marks) === 2 && mb_substr($marks, 1) === "\u{651}") { $marks = "\u{651}" . mb_substr($marks, 0, 1); }
                if ($c === 'ل' && $marks === '' && in_array($ch[$i + 1] ?? '', ['ا', 'أ', 'إ', 'آ'], true)) { $c .= $ch[++$i]; while ($isM($ch[$i + 1] ?? null)) { $marks .= $ch[++$i]; } $ends = true; }
                else { $ends = str_contains(self::RIGHT_ONLY, $c); }
                $next = !$ends && $isA($ch[$i + 1] ?? null) && $ch[$i + 1] !== 'ء'; $j = $joined && $c !== 'ء';
                $form = $next ? ($j ? 'm' : 'i') : ($j ? 'f' : 'n'); $g = $A[$c . $marks . $form] ?? $A[$c . $form] ?? null; $joined = $next;
                if ($g) { $cell[] = ['R', "a$w", $g[0], array_slice($g, 1), $c]; }
                continue;
            }
            $joined = false;
            $type = preg_match('~^\d$~', $c) ? 'N' : (preg_match('~^\p{L}$~u', $c) ? 'L' : (preg_match('~^[.,:/]$~', $c) && preg_match('~^\d$~', $ch[$i - 1] ?? '') && preg_match('~^\d$~', $ch[$i + 1] ?? '') ? 'N' : 'O'));
            // the sign of a number and its % stay with it
            if (($c === '%' && preg_match('~^\d$~', $ch[$i - 1] ?? '')) || (($c === '-' || $c === '+') && preg_match('~^\d$~', $ch[$i + 1] ?? '') && ($i === 0 || $ch[$i - 1] === ' ' || $ch[$i - 1] === '('))) { $type = 'N'; }
            $cell[] = [$type, '', 0, [], $c];
        }
        // 2. direction of each piece: numbers and Latin words from the left, Arabic from the right
        $base = $this->rtl ? 'R' : 'L'; $last = $base; $n = count($cell); $lev = [];
        foreach ($cell as &$q) { if ($q[0] === 'N' && $last === 'L') { $q[0] = 'L'; } elseif ($q[0] === 'L' || $q[0] === 'R') { $last = $q[0]; } } unset($q);
        for ($i = 0; $i < $n; $i++) {
            if ($cell[$i][0] !== 'O') { continue; }
            $e = $i; while ($e < $n && $cell[$e][0] === 'O') { $e++; }
            $a = $i ? strtr($cell[$i - 1][0], 'N', 'R') : $base; $b = $e < $n ? strtr($cell[$e][0], 'N', 'R') : $base; $d = $a === $b ? $a : $base;
            for (; $i < $e; $i++) { $cell[$i][0] = $d; } $i--;
        }
        $o = []; $sum = 0;
        foreach ($cell as $q) {
            $lev[] = $q[0] === 'R' ? 1 : ($q[0] === 'N' ? 2 : ($this->rtl ? 2 : 0));
            if ($q[1] === '') {
                $c = $q[4];
                if ($q[0] === 'R' && $c !== ' ' && isset($A[$c . 'n'])) { $g = $A[$c . 'n']; $q = [0, "a$w", $g[0], array_slice($g, 1)]; }
                else { $g = $L[mb_ord($q[0] === 'R' ? self::MIRROR[$c] ?? $c : $c)] ?? $L[63]; $q = [0, "l$w", $g[1], [$g[0]]]; }
            }
            $o[] = [$q[1], $q[2], $q[3]]; $sum += $q[2];
        }
        // 3. order on the line
        for ($l = 2; $l > 0; $l--) { for ($i = 0; $i < $n; $i++) { if ($lev[$i] < $l) { continue; } $e = $i; while ($e < $n && $lev[$e] >= $l) { $e++; } array_splice($o, $i, $e - $i, array_reverse(array_slice($o, $i, $e - $i))); array_splice($lev, $i, $e - $i, array_reverse(array_slice($lev, $i, $e - $i))); $i = $e; } }
        return [$o, $sum];
    }

    // ----- The file
    public function output(): string
    {
        $this->addPage(); $all = $this->pages; $n = count($all);
        foreach ($all as $i => $body) {   // footer and page number
            $this->buf = $body; $this->line(42, 806, self::W - 42, [213, 224, 228]);
            $this->text(42, 820, $this->footer, 7.5, false, [75, 96, 112]); $this->text(self::W - 42, 820, ($i + 1) . '/' . $n, 7.5, true, [75, 96, 112], 'end');
            $all[$i] = $this->buf;
        }
        $hex = static fn(string $s): string => '<FEFF' . strtoupper(bin2hex(mb_convert_encoding($s, 'UTF-16BE', 'UTF-8'))) . '>';
        $stream = static function (string $s, string $more = ''): string { $z = (string) gzcompress($s, 9); return '<< /Length ' . strlen($z) . " /Filter /FlateDecode$more >>\nstream\n$z\nendstream"; };
        $obj = [1 => '<< /Type /Catalog /Pages 2 0 R /Lang (' . $this->lang . ')' . ($this->rtl ? ' /ViewerPreferences << /Direction /R2L >>' : '') . ' >>', 2 => '', 3 => '<< /Producer (KHOTWA) /Title ' . $hex($this->title) . ' >>'];
        $id = 4; $fonts = ''; $kids = '';
        foreach (array_keys($this->used) as $f) {
            $file = (string) file_get_contents(__DIR__ . "/fonts/$f.ttf"); $w = ''; $map = '';
            if ($f[0] === 'l') {
                $by = []; foreach (self::$shapes[$f] as $c => [$g, $a]) { $by[$g] ??= [$c, $a]; } ksort($by); $rows = [];
                foreach ($by as $g => [$c, $a]) { $w .= "$g [$a] "; $rows[] = sprintf('<%04X> <%04X>', $g, $c); }
                foreach (array_chunk($rows, 100) as $r) { $map .= count($r) . " beginbfchar\n" . implode("\n", $r) . "\nendbfchar\n"; }
                $map = "/CIDInit /ProcSet findresource begin 12 dict begin begincmap /CMapName /U def /CMapType 2 def 1 begincodespacerange <0000> <FFFF> endcodespacerange\n{$map}endcmap CMapName currentdict /CMap defineresource pop end end";
            }
            $name = 'ReadexPro-' . $f; $fonts .= "/$f $id 0 R ";
            $obj[$id] = "<< /Type /Font /Subtype /Type0 /BaseFont /$name /Encoding /Identity-H /DescendantFonts [" . ($id + 1) . ' 0 R]' . ($map ? ' /ToUnicode ' . ($id + 4) . ' 0 R' : '') . ' >>';
            $obj[$id + 1] = "<< /Type /Font /Subtype /CIDFontType2 /BaseFont /$name /CIDSystemInfo << /Registry (Adobe) /Ordering (Identity) /Supplement 0 >> /CIDToGIDMap /Identity /DW 500 /W [$w] /FontDescriptor " . ($id + 2) . ' 0 R >>';
            $obj[$id + 2] = "<< /Type /FontDescriptor /FontName /$name /Flags 4 /FontBBox [-500 -400 1500 1200] /ItalicAngle 0 /Ascent 1000 /Descent -250 /CapHeight 700 /StemV 80 /FontFile2 " . ($id + 3) . ' 0 R >>';
            $obj[$id + 3] = $stream($file, ' /Length1 ' . strlen($file)); $id += 4;
            if ($map) { $obj[$id++] = $stream($map); }
        }
        foreach ($all as $body) {
            $obj[$id] = sprintf('<< /Type /Page /Parent 2 0 R /MediaBox [0 0 %.2F %.2F] /Resources << /Font << %s>> >> /Contents %d 0 R >>', self::W, self::H, $fonts, $id + 1);
            $obj[$id + 1] = $stream($body); $kids .= "$id 0 R "; $id += 2;
        }
        $obj[2] = "<< /Type /Pages /Kids [$kids] /Count $n >>";
        $out = "%PDF-1.4\n%\xE2\xE3\xCF\xD3\n"; $at = [];
        foreach ($obj as $i => $body) { $at[$i] = strlen($out); $out .= "$i 0 obj\n$body\nendobj\n"; }
        $x = strlen($out); $out .= "xref\n0 $id\n0000000000 65535 f \n";
        foreach ($at as $a) { $out .= sprintf("%010d 00000 n \n", $a); }
        return $out . "trailer\n<< /Size $id /Root 1 0 R /Info 3 0 R >>\nstartxref\n$x\n%%EOF";
    }
}
