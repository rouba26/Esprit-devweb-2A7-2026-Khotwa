"""Letters of the PDF report (lib/SimplePdf.php): takes the font of the site, Readex Pro, and writes lib/fonts/.
  l400, l600 = Latin letters; a400, a600 = Arabic letters, normal and bold (.ttf)
  shapes.php = which glyph draws each character. An Arabic letter has up to four forms (alone, start, middle, end) and its marks have their exact place,
  so PHP only has to look them up.
Needs: pip install fonttools brotli uharfbuzz. Run: python tools/pdf_fonts.py"""
import os
import uharfbuzz as hb
from fontTools import subset
from fontTools.ttLib import TTFont
from fontTools.varLib import instancer
R = os.path.join(os.path.dirname(os.path.abspath(__file__)), '..', ''); OUT = R + 'lib/fonts/'; os.makedirs(OUT, exist_ok=True); TMP = OUT + 'tmp.ttf'
MARKS = '\u064b\u064c\u064d\u064e\u064f\u0650\u0652\u0670'; SHADDA = '\u0651'; J = '\u200d'
LETTERS = [chr(c) for c in list(range(0x621, 0x63b)) + list(range(0x640, 0x64b)) + [0x671, 0x67e, 0x686, 0x6a4, 0x6af, 0x6a9, 0x6cc]]; RIGHT = set('آأؤإاةدذرزوىٱ'); ALONE = set('ء')
def cut(font, gids, name):
    o = subset.Options(); o.retain_gids = True; o.notdef_outline = True; o.layout_features = []; o.drop_tables += ['GSUB', 'GPOS', 'GDEF', 'STAT', 'DSIG', 'meta']; o.name_IDs = [1, 2, 6]; o.hinting = False; o.glyph_names = False
    s = subset.Subsetter(o); s.populate(gids=sorted(gids | {0})); s.subset(font); font.save(OUT + name + '.ttf'); print(name, os.path.getsize(OUT + name + '.ttf') // 1024, 'KB')
php = ['<?php', '// Made by tools/pdf_fonts.py. Latin: character => [glyph, width]. Arabic: letters and marks . form => [width, glyph, x, y, glyph, x, y...]. Unit: 1/1000 of the size.', 'return [']
for w in (400, 600):
    f = instancer.instantiateVariableFont(TTFont(R + 'assets/fonts/readex-pro-latin-full-normal.woff2'), {'wght': w, 'HEXP': 0}); f.flavor = None; c = f.getBestCmap(); h = f['hmtx']; k = 1000 / f['head'].unitsPerEm
    m = {ch: (f.getGlyphID(g), round(h[g][0] * k)) for ch, g in c.items() if 32 <= ch < 0x2200}
    php.append(f"'l{w}' => [" + ','.join(f'{ch}=>[{g},{a}]' for ch, (g, a) in m.items()) + '],'); cut(f, {g for g, _ in m.values()}, f'l{w}')
    if w == 400: print('latin has', ''.join(ascii(chr(x)) for x in m if x > 0x17f), ' missing', [ascii(x) for x in "éèàçêôûîœ’“”«»…–·•×→" if ord(x) not in m])
    f = instancer.instantiateVariableFont(TTFont(R + 'assets/fonts/readex-pro-arabic-full-normal.woff2'), {'wght': w, 'HEXP': 0}); f.flavor = None; f.save(TMP); c = f.getBestCmap(); k = 1000 / f['head'].unitsPerEm
    F = hb.Font(hb.Face(hb.Blob(open(TMP, 'rb').read()))); used = set(); A = {}
    def shape(s, form):
        t = (J if form in 'mf' else '') + s + (J if form in 'mi' else ''); b = hb.Buffer(); b.add_str(t); b.direction = 'rtl'; b.script = 'Arab'; b.language = 'ar'; hb.shape(F, b)
        x = 0; o = []
        for i, p in zip(b.glyph_infos, b.glyph_positions):
            if t[i.cluster] == J: continue
            if i.codepoint == 0: return
            o += [i.codepoint, round((x + p.x_offset) * k), round(p.y_offset * k)]; x += p.x_advance; used.add(i.codepoint)
        A[s + form] = [round(x * k)] + o
    tails = [''] + list(MARKS) + [SHADDA] + [SHADDA + x for x in MARKS]
    for l in LETTERS + ['ل' + a for a in 'اأإآ']:
        if ord(l[0]) not in c: print('no letter', ascii(l)); continue
        for form in ('n' if l in ALONE else 'nf' if l in RIGHT or len(l) == 2 else 'nimf'):
            for t in tails: shape(l + t, form)
    for ch in '،؛؟٪«»!:.()/,-…“”·•%؟' + ''.join(map(chr, range(0x660, 0x66a))):
        if ord(ch) in c: shape(ch, 'n')
    php.append(f"'a{w}' => [" + ','.join("'" + s + "'=>[" + ','.join(map(str, v)) + ']' for s, v in A.items()) + '],'); cut(f, used, f'a{w}'); print(len(A), 'forms')
os.remove(TMP); open(OUT + 'shapes.php', 'w', encoding='utf8', newline='\n').write('\n'.join(php) + '\n];\n'); print('shapes', os.path.getsize(OUT + 'shapes.php') // 1024, 'KB')
