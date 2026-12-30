<?php
declare(strict_types=1);

require_once __DIR__ . '/../../config/i18n.php';

/**
 * The PDF report of an assessment, in the language of the site: who it is about, the result, where it comes from,
 * the trends, the advice, what changed since the last time and every answer.
 */
class ReportBuilder
{
    private const NAVY = [0, 35, 69];
    private const INK = [12, 35, 64];
    private const SOFT = [75, 96, 112];
    private const TEAL = [0, 105, 109];
    private const LINE = [213, 224, 228];
    private const PAPER = [241, 246, 247];
    private const LEVEL = ['faible' => [0, 140, 141], 'modere' => [234, 122, 10], 'eleve' => [184, 58, 38]];
    private const SIGNALS = ['amelioration' => 'Improvement', 'stabilite' => 'Stability', 'preoccupant' => 'A change worth watching closely'];
    private const FEEDBACK = ['utile' => 'Useful', 'pas_pour_moi' => 'Not for me', 'deja_fait' => 'Already done'];
    private const M = 42;                    // margin
    private const W = SimplePdf::W - 84;     // width of the text
    private const END = 790;                 // nothing is written lower

    private float $y = 0;

    /** $d: name, patterns, recos, prev, cmp, signal */
    public static function build(AssessmentModel $a, array $d): string
    {
        return (new self($a, $d, new SimplePdf(t('KHOTWA · Indicative result, not a diagnosis · Emergency: 190 (SAMU)'), lang() === 'ar', t('My orientation report'), lang())))->make();
    }

    private function __construct(private AssessmentModel $a, private array $d, private SimplePdf $pdf) {}

    private function make(): string
    {
        $this->top();
        $this->person();
        $this->result();
        $this->notices();
        $this->scores();
        $this->trends();
        $this->advice();
        $this->help();
        $this->changes();
        $this->answers();
        return $this->pdf->output();
    }

    // ----- Parts of the report
    private function top(): void
    {
        $p = $this->pdf; $when = strtotime($this->a->getCreatedAt());
        $p->box(0, 0, SimplePdf::W, 84, self::NAVY);
        $p->mark(self::M, 22, 40, [255, 255, 255]);
        $p->text(self::M + 58, 41, 'KHOTWA', 16, true, [255, 255, 255]);
        $p->text(self::M + 58, 57, t('Smart Orientation'), 9.5, false, [168, 217, 218]);
        $p->text(SimplePdf::W - self::M, 41, t(date('j F Y', $when)), 11, true, [255, 255, 255], 'end');
        $p->text(SimplePdf::W - self::M, 57, t(SO_MODES[$this->a->getCategorie()] ?? $this->a->getCategorie()), 9.5, false, [168, 217, 218], 'end');
        $this->y = 104;
        $this->para(t('My orientation report'), 21, true, self::NAVY);
        $this->y += 3;
        $this->para(t('This document is confidential. It gives an indicative result to help you take stock: it does not replace medical advice.'), 9, false, self::SOFT);
    }

    private function person(): void
    {
        $a = $this->a; $who = $a->getProfil(); $none = t('Not given'); $s = $a->getDureeSecondes(); $stamp = lang() === 'ar' ? 'd/m/Y، H:i' : 'd/m/Y, H:i';
        $cells = [
            ['Name', trim((string) ($this->d['name'] ?? '')) ?: $none],
            ['Sex', isset($who['sexe'], SO_SEXES[$who['sexe']]) ? t(SO_SEXES[$who['sexe']]) : $none],
            ['Age', !empty($who['age']) ? t((int) $who['age'] . ' years') : $none],
            ['Assessment', t(SO_MODES[$a->getCategorie()] ?? $a->getCategorie())],
            ['Date and time', date($stamp, strtotime($a->getCreatedAt()))],
            ['Questions answered', (string) $a->getNbQuestions()],
            ['Time taken', $s ? t(max(1, (int) round($s / 60)) . ' min') : $none],
            ['Report made on', date($stamp)],
        ];
        $w = (self::W - 32) / 4; $this->y += 12; $rows = [];
        foreach (array_chunk($cells, 4) as $r => $row) { $rows[$r] = 1; foreach ($row as [, $v]) { $rows[$r] = max($rows[$r], count($this->pdf->wrap($v, $w - 10, 10.5, true))); } }
        $h = 14 + array_sum(array_map(static fn($n) => 26 + $n * 14, $rows));
        $this->pdf->box(self::M, $this->y, self::W, $h, self::PAPER, 8); $y = $this->y + 20;
        foreach (array_chunk($cells, 4) as $r => $row) {
            foreach ($row as $i => [$label, $v]) {
                $x = self::M + 16 + $i * $w; $this->pdf->text($x, $y, t($label), 8, false, self::SOFT);
                foreach ($this->pdf->wrap($v, $w - 10, 10.5, true) as $k => $l) { $this->pdf->text($x, $y + 15 + 14 * $k, $l, 10.5, true, self::INK); }
            }
            $y += 26 + $rows[$r] * 14;
        }
        $this->y += $h;
    }

    private function result(): void
    {
        $a = $this->a; $p = $this->pdf; $lvl = $a->getNiveau(); $pct = max(0, min(100, $a->getPourcentage()));
        $this->heading('My result');
        $x = self::M + 168; $w = self::W - 168; $top = $this->y; $cx = self::M + 70; $cy = $top + 72; $at = static fn(float $v): float => -120 + 2.4 * $v;
        // the dial: three zones, a point on the score
        foreach ([['faible', 0, $a->getSeuilModere()], ['modere', $a->getSeuilModere(), $a->getSeuilEleve()], ['eleve', $a->getSeuilEleve(), 100]] as [$z, $from, $to]) {
            $c = self::LEVEL[$z]; if ($z !== $lvl) { $c = array_map(static fn($v) => (int) round($v + (255 - $v) * .68), $c); }
            $p->ring($cx, $cy, 58, $at($from) + ($from > 0 ? 1.2 : 0), $at($to) - ($to < 100 ? 1.2 : 0), 12, $c);
        }
        $t = deg2rad($at($pct)); $p->disc($cx + sin($t) * 58, $cy - cos($t) * 58, 10, [255, 255, 255]); $p->disc($cx + sin($t) * 58, $cy - cos($t) * 58, 7, self::NAVY);
        $p->text($cx, $cy + 6, self::n($pct) . '%', 23, true, self::NAVY, 'center');
        $p->text($cx, $cy + 21, t('Overall score'), 8, false, self::SOFT, 'center');

        $this->y = $top + 4;
        $this->para(t('Orientation level'), 9, false, self::SOFT, $x, $w);
        $this->para(t(SO_NIVEAUX[$lvl]), 19, true, self::LEVEL[$lvl], $x, $w); $this->y += 4;
        $this->para(t((string) $a->getRecommandation()), 10, false, self::INK, $x, $w); $this->y += 4;
        $this->para(t('Moderate starts at ' . self::n($a->getSeuilModere()) . '%, high starts at ' . self::n($a->getSeuilEleve()) . '%.'), 8.5, false, self::SOFT, $x, $w);
        $goals = array_values(array_filter(array_map(static fn($m) => SO_MOTIVATIONS[$m] ?? '', $a->getMotivations())));
        if ($goals) { $this->y += 5; $this->para(t('What you want most now'), 8.5, false, self::SOFT, $x, $w); $this->para(implode(lang() === 'ar' ? '، ' : ', ', array_map('t', $goals)), 10, true, self::TEAL, $x, $w); }
        $this->y = max($this->y, $top + 122);
    }

    private function notices(): void
    {
        if ($this->a->getAlerte()) { $this->note([251, 235, 230], self::LEVEL['eleve'], t('You are not alone.'), [t('If you are going through a hard time, you can talk to a health professional. In an emergency, call 190 (SAMU).')]); }
        $s = $this->d['signal'] ?? null;
        if ($s && isset(self::SIGNALS[$s['type_signal']])) { $this->note(self::PAPER, self::TEAL, t(self::SIGNALS[$s['type_signal']]), array_filter([t($s['explication']), $s['action_proposee'] ? t($s['action_proposee']) : ''])); }
    }

    private function scores(): void
    {
        $this->heading('Where the score comes from');
        $cat = $this->a->getCategoryPercents(); $dim = $this->a->getDimensionPercents(); arsort($dim);
        foreach ($cat as $k => $v) { $this->need(20); $this->bar(self::M, self::W, t(SO_CATEGORIES[$k] ?? $k), (float) $v, self::NAVY, true); $this->y += 20; }
        if (!$dim) { return; }
        $this->y += 4; $col = (self::W - 28) / 2;
        foreach (array_chunk($dim, 2, true) as $row) {
            $this->need(20); $i = 0;
            foreach ($row as $k => $v) { $this->bar(self::M + $i++ * ($col + 28), $col, t(SO_DIMENSIONS[$k] ?? $k), (float) $v, [0, 158, 159]); }
            $this->y += 20;
        }
        $this->y += 2;
        $this->para(t('Weighted score: each answer is worth value × coefficient. Percentage = points earned / possible points, counting only the questions actually asked.'), 8, false, self::SOFT);
    }

    private function trends(): void
    {
        $this->heading('Trends identified');
        if (!$this->d['patterns']) { $this->para(t('No particular trend stands out in your answers.')); }
        foreach ($this->d['patterns'] as $i => $q) {
            $text = t((string) ($q['description'] ?? $q['explication'])); $lines = $this->pdf->wrap($text, self::W, 9.5);
            $this->need(18 + 14 * count($lines)); if ($i) { $this->y += 6; }
            $this->pdf->text(SimplePdf::W - self::M, $this->y + 12, self::n((float) $q['score_correspondance']) . '%', 10.5, true, self::TEAL, 'end');
            $this->para(t($q['pattern_nom']), 10.5, true, self::INK, self::M, self::W - 50); $this->para($text, 9.5, false, self::SOFT);
        }
    }

    private function advice(): void
    {
        $list = array_values(array_filter($this->d['recos'], static fn($r) => !$r['est_alternative']));
        $this->heading('Recommendations for you', 90);
        if (!$list) { $this->para(t('No recommendation matches this result for now.')); }
        $w = self::W - 32; $x = self::M + 16;
        foreach ($list as $r) {
            $say = [[t(SO_RECO_TYPES[$r['type']] ?? $r['type']), 8, false, self::TEAL], [t($r['titre']), 11.5, true, self::NAVY]];
            if (!empty($r['description'])) { $say[] = [t($r['description']), 9.5, false, self::INK]; }
            $say[] = [t('Try this:') . ' ' . t($r['action_concrete']), 9.5, true, self::TEAL];
            foreach ($r['raisons'] ?: [] as $why) { $say[] = [t((string) $why), 8.5, false, self::SOFT]; }
            if (!empty($r['feedback'])) { $say[] = [t('Your feedback:') . ' ' . t(self::FEEDBACK[$r['feedback']]), 8.5, false, self::SOFT]; }
            $h = 20 + $this->tall($say, $w); $this->need($h + 8);
            $this->pdf->box(self::M, $this->y, self::W, $h, self::LINE, 8, .8); $top = $this->y; $this->y += 10;
            foreach ($say as $k => [$s, $size, $bold, $rgb]) { $this->para($s, $size, $bold, $rgb, $x, $w); $this->y += 2; }
            $this->y = $top + $h + 8;
        }
    }

    private function changes(): void
    {
        $this->heading('Progress'); $c = $this->d['cmp'] ?? null;
        if (!$c) { $this->para(t('First assessment of this type: no comparison possible yet.')); return; }
        $before = $this->d['prev'];
        $this->para(t('Compared with the assessment of') . ' ' . date('d/m/Y', strtotime($before->getCreatedAt())), 9.5, false, self::SOFT); $this->y += 4;
        $cols = [self::M + 8, self::M + self::W * .52, self::M + self::W * .69, self::M + self::W * .86];
        $row = function (array $v, bool $bold, array $rgb, ?array $last = null) use ($cols): void {
            $this->need(20); foreach ($v as $i => $s) { $this->pdf->text($cols[$i], $this->y + 13, $s, 9.5, $bold, $i === 3 && $last ? $last : $rgb); }
            $this->y += 20; $this->pdf->line(self::M, $this->y, self::M + self::W, self::LINE);
        };
        $tone = static fn(float $x): array => $x <= -.05 ? self::LEVEL['faible'] : ($x >= .05 ? self::LEVEL['eleve'] : self::SOFT);
        $sign = static fn(float $x): string => ($x > 0 ? '+' : ($x < 0 ? '-' : '')) . self::n(abs($x));
        $row(['', t('Before'), t('Now'), t('Change')], false, self::SOFT);
        $row([t('Orientation level'), t(SO_NIVEAUX[$c['niveau'][0]]), t(SO_NIVEAUX[$c['niveau'][1]]), ''], true, self::INK);
        $row([t('Overall score'), self::n($before->getPourcentage()) . '%', self::n($this->a->getPourcentage()) . '%', $sign($c['global'])], true, self::INK, $tone($c['global']));
        foreach ([[$c['categories'], SO_CATEGORIES], [$c['dimensions'] ?? [], SO_DIMENSIONS]] as [$set, $names]) {
            foreach ($set as $k => $v) { if ($v['delta'] !== null) { $row([t($names[$k] ?? $k), self::n($v['avant']) . '%', self::n($v['apres']) . '%', $sign($v['delta'])], false, self::INK, $tone($v['delta'])); } }
        }
        $this->y += 6; $sep = lang() === 'ar' ? '، ' : ', ';
        foreach ([['nouveaux', 'New trends:'], ['disparus', 'Trends that no longer stand out:'], ['persistants', 'Trends still present:']] as [$k, $label]) {
            if (!empty($c['patterns'][$k])) { $this->para(t($label) . ' ' . implode($sep, array_map('t', $c['patterns'][$k])), 9.5); $this->y += 2; }
        }
    }

    private function answers(): void
    {
        $list = $this->a->getAnswers(); if (!$list) { return; }
        $this->heading('My answers'); $q = self::W * .66; $x = self::M + $q + 20; $w = self::W - $q - 20;
        foreach (array_values($list) as $i => $r) {
            $l = $this->pdf->wrap(($i + 1) . '. ' . t($r['question_texte']), $q, 9.5); $m = $this->pdf->wrap(t($r['reponse_label']), $w, 9.5, true);
            $h = 9 + 13 * max(count($l), count($m)); $this->need($h);
            foreach ($l as $k => $s) { $this->pdf->text(self::M, $this->y + 14 + 13 * $k, $s, 9.5, false, self::INK); }
            foreach ($m as $k => $s) { $this->pdf->text($x, $this->y + 14 + 13 * $k, $s, 9.5, true, self::TEAL); }
            $this->y += $h; $this->pdf->line(self::M, $this->y, self::M + self::W, self::LINE);
        }
    }

    private function help(): void
    {
        $this->y += 8;
        $this->note(self::NAVY, [255, 255, 255], t('Need help now?'), [t('In an emergency, call 190 (SAMU). You can also talk to a health professional.')], [214, 232, 236]);
    }

    // ----- Tools
    /** New page when $h does not fit any more. */
    private function need(float $h): void { if ($this->y + $h > self::END) { $this->pdf->addPage(); $this->y = 46; } }

    private function heading(string $s, float $with = 60): void
    {
        $this->y += 18; $this->need(26 + $with);
        $this->pdf->text(self::M, $this->y + 13, t($s), 14, true, self::NAVY); $this->y += 26;
    }

    private function para(string $s, float $size = 10, bool $bold = false, array $rgb = self::INK, float $x = self::M, float $w = self::W): void
    {
        foreach ($this->pdf->wrap($s, $w, $size, $bold) as $l) { $this->need($size * 1.5); $this->pdf->text($x, $this->y + $size * 1.12, $l, $size, $bold, $rgb); $this->y += $size * 1.5; }
    }

    private function tall(array $say, float $w): float { $h = 0; foreach ($say as [$s, $size, $bold]) { $h += 2 + $size * 1.5 * count($this->pdf->wrap($s, $w, $size, $bold)); } return $h; }

    private function note(array $back, array $title, string $head, array $lines, array $rgb = self::INK): void
    {
        $say = [[$head, 11, true, $title]]; foreach ($lines as $l) { $say[] = [$l, 9.5, false, $rgb]; }
        $h = 22 + $this->tall($say, self::W - 32); $this->y += 10; $this->need($h); $this->pdf->box(self::M, $this->y, self::W, $h, $back, 8); $top = $this->y; $this->y += 11;
        foreach ($say as [$s, $size, $bold, $c]) { $this->para($s, $size, $bold, $c, self::M + 16, self::W - 32); $this->y += 2; }
        $this->y = $top + $h;
    }

    private function bar(float $x, float $w, string $label, float $pct, array $rgb, bool $bold = false): void
    {
        $name = $bold ? 150 : 112; $track = $w - $name - 40; $size = 9.5;
        while ($size > 7 && $this->pdf->width($label, $size, $bold) > $name - 6) { $size -= .25; }
        $this->pdf->text($x, $this->y + 12, $label, $size, $bold, self::INK);
        $this->pdf->box($x + $name, $this->y + 5, $track, 7, [226, 235, 238], 3.5);
        if ($pct > 0) { $this->pdf->box($x + $name, $this->y + 5, max(7, $track * min(100, $pct) / 100), 7, $rgb, 3.5); }
        $this->pdf->text($x + $w, $this->y + 12, self::n($pct) . '%', 9.5, true, self::INK, 'end');
    }

    // one decimal at most: 12.0 is written 12
    private static function n(float $v): string { return rtrim(rtrim(number_format($v, 1, '.', ''), '0'), '.'); }
}
