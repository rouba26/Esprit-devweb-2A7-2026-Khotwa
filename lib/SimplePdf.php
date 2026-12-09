<?php
declare(strict_types=1);

/**
 * Small PDF generator, without any library (PDF 1.4, Helvetica font).
 * Enough for a text report with progress bars.
 * Positions are in points, from the top left corner (A4 = 595 x 842).
 */
class SimplePdf
{
    public const W = 595.28;   // page width
    public const H = 841.89;   // page height
    private const MARGIN = 50;

    // Width of each Helvetica letter (ASCII 32 to 126), in 1/1000 of the font size
    private const WIDTHS = [278,278,355,556,556,889,667,191,333,333,389,584,278,333,278,278,556,556,556,556,556,556,556,556,556,556,278,278,584,584,584,556,
        1015,667,667,722,722,667,611,778,722,278,500,667,556,833,722,778,667,778,722,667,611,722,667,944,667,667,611,278,278,278,469,556,333,556,556,500,556,556,
        278,556,556,222,222,500,222,833,556,556,556,556,333,500,278,556,500,722,500,500,500,334,260,334,584];

    private array $pages = [];   // finished pages
    private string $buf = '';    // content of the current page
    private float $y = self::MARGIN;
    private bool $bold = false;
    private float $size = 10;
    private string $footer = '';

    public function __construct(string $footer = '')
    {
        $this->footer = $footer;
        $this->addPage();
    }

    // Start a new page
    public function addPage(): void
    {
        if ($this->buf !== '' || count($this->pages) > 0) {
            $this->pages[] = $this->buf;
        }
        $this->buf = '';
        $this->y = self::MARGIN;
    }

    public function getY(): float
    {
        return $this->y;
    }

    // Move down
    public function space(float $h): void
    {
        $this->y = $this->y + $h;
    }

    // New page if there is not enough space left
    public function ensureSpace(float $h): void
    {
        if ($this->y + $h > self::H - self::MARGIN - 20) {
            $this->addPage();
        }
    }

    public function setFont(bool $bold, float $size): void
    {
        $this->bold = $bold;
        $this->size = $size;
    }

    // Write a text at a position
    public function text(float $x, float $y, string $s, array $rgb = [0.13, 0.17, 0.16]): void
    {
        $font = 'F1';
        if ($this->bold) {
            $font = 'F2';
        }
        $text = self::esc(self::enc($s));
        $this->buf .= sprintf("BT %.3F %.3F %.3F rg /%s %.2F Tf %.2F %.2F Td (%s) Tj ET\n", $rgb[0], $rgb[1], $rgb[2], $font, $this->size, $x, self::H - $y, $text);
    }

    // Draw a filled rectangle
    public function rect(float $x, float $y, float $w, float $h, array $rgb): void
    {
        $this->buf .= sprintf("%.3F %.3F %.3F rg %.2F %.2F %.2F %.2F re f\n", $rgb[0], $rgb[1], $rgb[2], $x, self::H - $y - $h, $w, $h);
    }

    // Draw a horizontal line
    public function line(float $x1, float $y, float $x2, array $rgb = [0.85, 0.82, 0.76]): void
    {
        $this->buf .= sprintf("%.3F %.3F %.3F RG 0.8 w %.2F %.2F m %.2F %.2F l S\n", $rgb[0], $rgb[1], $rgb[2], $x1, self::H - $y, $x2, self::H - $y);
    }

    // Paragraph: cut into lines automatically, new page if needed
    public function para(string $s, float $size = 10, bool $bold = false, array $rgb = [0.13, 0.17, 0.16], float $indent = 0): void
    {
        $this->setFont($bold, $size);
        $maxWidth = self::W - 2 * self::MARGIN - $indent;
        $lineHeight = $size * 1.4;

        $lines = $this->wrap($s, $maxWidth);
        foreach ($lines as $line) {
            $this->ensureSpace($lineHeight);
            $this->y = $this->y + $lineHeight;
            $this->text(self::MARGIN + $indent, $this->y, $line, $rgb);
        }
    }

    // Section title with a line under it
    public function heading(string $s): void
    {
        $this->ensureSpace(40);
        $this->space(14);
        $this->para($s, 13, true, [0.09, 0.24, 0.21]);
        $this->space(4);
        $this->line(self::MARGIN, $this->y, self::W - self::MARGIN);
        $this->space(2);
    }

    // Horizontal bar: "label  [#####     ] 42 %"
    public function bar(string $label, float $pct, array $rgb): void
    {
        $this->ensureSpace(22);
        $this->y = $this->y + 18;
        $this->setFont(false, 10);
        $this->text(self::MARGIN, $this->y, $label);

        $x = self::MARGIN + 190;
        $w = 250;

        // keep the percentage between 0 and 100
        $value = $pct;
        if ($value < 0) {
            $value = 0;
        }
        if ($value > 100) {
            $value = 100;
        }
        $filled = $w * $value / 100;
        if ($filled < 1) {
            $filled = 1;
        }

        $this->rect($x, $this->y - 9, $w, 9, [0.93, 0.91, 0.86]);  // grey background
        $this->rect($x, $this->y - 9, $filled, 9, $rgb);            // colored part

        $this->setFont(true, 10);
        $number = rtrim(rtrim(number_format($pct, 1, ',', ''), '0'), ',');
        $this->text($x + $w + 10, $this->y, $number . ' %');
    }

    // Build the final PDF file (as a string)
    public function output(): string
    {
        $pages = $this->pages;
        $pages[] = $this->buf;
        $nbPages = count($pages);

        $objects = [];
        $objects[1] = '<< /Type /Catalog /Pages 2 0 R >>';
        $objects[3] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>';
        $objects[4] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>';
        $kids = [];
        $next = 5;

        foreach ($pages as $i => $content) {
            // footer text and page number
            $content .= sprintf("BT 0.4 0.45 0.43 rg /F1 8 Tf %.2F 30 Td (%s) Tj ET\n", self::MARGIN, self::esc(self::enc($this->footer)));
            $pageNumber = ($i + 1) . " / $nbPages";
            $content .= sprintf("BT 0.4 0.45 0.43 rg /F1 8 Tf %.2F 30 Td (%s) Tj ET\n", self::W - self::MARGIN - 40, self::esc(self::enc($pageNumber)));

            $pageId = $next;
            $contentId = $next + 1;
            $next = $next + 2;

            $objects[$pageId] = sprintf('<< /Type /Page /Parent 2 0 R /MediaBox [0 0 %.2F %.2F] /Resources << /Font << /F1 3 0 R /F2 4 0 R >> >> /Contents %d 0 R >>', self::W, self::H, $contentId);
            $objects[$contentId] = "<< /Length " . strlen($content) . " >>\nstream\n" . $content . "endstream";
            $kids[] = "$pageId 0 R";
        }

        $objects[2] = '<< /Type /Pages /Kids [' . implode(' ', $kids) . "] /Count $nbPages >>";
        ksort($objects);

        $out = "%PDF-1.4\n%\xE2\xE3\xCF\xD3\n";
        $offsets = [];
        foreach ($objects as $id => $body) {
            $offsets[$id] = strlen($out);
            $out .= "$id 0 obj\n$body\nendobj\n";
        }

        $xref = strlen($out);
        $out .= "xref\n0 " . (count($objects) + 1) . "\n0000000000 65535 f \n";
        foreach ($objects as $id => $body) {
            $out .= sprintf("%010d 00000 n \n", $offsets[$id]);
        }
        $out .= "trailer\n<< /Size " . (count($objects) + 1) . " /Root 1 0 R /Info << /Producer (KHOTWA) /Title (" . self::esc(self::enc('Rapport Smart Orientation')) . ") >> >>\nstartxref\n$xref\n%%EOF";
        return $out;
    }

    // Cut a text into lines that fit in $maxWidth
    private function wrap(string $s, float $maxWidth): array
    {
        $lines = [];
        $paragraphs = preg_split('/\R/u', $s);

        foreach ($paragraphs as $paragraph) {
            $line = '';
            $words = preg_split('/\s+/u', trim($paragraph));

            foreach ($words as $word) {
                if ($line === '') {
                    $try = $word;
                } else {
                    $try = $line . ' ' . $word;
                }

                if ($line !== '' && $this->width($try) > $maxWidth) {
                    $lines[] = $line;
                    $line = $word;
                } else {
                    $line = $try;
                }
            }
            $lines[] = $line;
        }
        return $lines;
    }

    // Width of a text with the current font
    private function width(string $s): float
    {
        $w = 0;
        $letters = preg_split('//u', $s, -1, PREG_SPLIT_NO_EMPTY);

        foreach ($letters as $letter) {
            $code = ord($letter);
            if (strlen($letter) === 1 && $code >= 32 && $code <= 126) {
                $w = $w + self::WIDTHS[$code - 32];
            } else {
                $w = $w + 556;
            }
        }

        $result = $w * $this->size / 1000;
        if ($this->bold) {
            $result = $result * 1.06;
        }
        return $result;
    }

    // Convert UTF-8 text to Windows-1252 (the encoding of the PDF fonts)
    private static function enc(string $s): string
    {
        $replace = ['≥' => '>=', '≤' => '<=', '≠' => '!=', '→' => '->', '←' => '<-', '↑' => '+', '↓' => '-', '·' => '·', '✓' => 'v'];
        $s = strtr($s, $replace);

        $result = @iconv('UTF-8', 'CP1252//TRANSLIT//IGNORE', $s);
        if ($result === false) {
            return preg_replace('/[^\x20-\x7E]/', '?', $s);
        }
        return $result;
    }

    // Escape the special characters of PDF text
    private static function esc(string $s): string
    {
        return strtr($s, ['\\' => '\\\\', '(' => '\\(', ')' => '\\)', "\r" => '', "\n" => ' ']);
    }
}
