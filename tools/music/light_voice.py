"""The voice of the little light (support space): no words, so it fits every language. Five characters; each has three happy answers and a gentle one for a hard day.
python light_voice.py folder      (moods: the answer when a light of the day is chosen)"""
import os, sys, wave
import numpy as np
sys.path.insert(0, os.path.dirname(os.path.abspath(__file__)))
from pets import SR, T, band, hiss, lay, line, soft, throat, tone
# the mouth: first and second resonance of a very small throat
MOUTH = {'oo': (430, 950), 'ee': (420, 3100), 'ah': (1050, 1750), 'eh': (720, 2500), 'oh': (640, 1150), 'm': (300, 1300)}


def say(sec, pitch, vowels, loud, breath=.035, dark=1.05, shake=(6, .012)):
    """one small sung sound. vowels: [(0..1, name), ...]"""
    a = [(p, MOUTH[v][0]) for p, v in vowels]; b = [(p, MOUTH[v][1]) for p, v in vowels]
    return throat(sec, pitch, [(a, 230, 1), (b, 380, .6), ([(0, 4300), (1, 4300)], 700, .16)], loud, dark, breath, .0015, shake)


SOFT = [(0, 0), (.14, .8), (.45, 1), (.8, .55), (1, 0)]


def coo(i):   # "oo-wee?"
    p, top, s = ((1, 1.62, .52), (1.08, 1.4, .46), (.94, 1.78, .6), (.8, 1.16, .85))[i]; f = 440 * p
    return lay(s + .05, (0, say(s, [(0, f), (.3, f * .94), (.72, f * top), (1, f * top * .96)], [(0, 'oo'), (.4, 'oo'), (.75, 'ee'), (1, 'ee')], SOFT), 1))


def giggle(i):   # "hi hi hi"
    if i == 3: return lay(1.0, (0, say(.42, [(0, 420), (.4, 455), (1, 370)], [(0, 'm'), (.3, 'eh'), (1, 'oo')], SOFT), 1), (.46, say(.42, [(0, 390), (.5, 410), (1, 330)], [(0, 'eh'), (1, 'm')], SOFT), .6))
    notes = ([660, 760, 720, 640], [720, 820, 780, 860, 700], [640, 720, 600])[i]; at, parts = 0., []
    for k, f in enumerate(notes):
        s = .105 + .012 * k; t = T(.05); parts.append((at, band(hiss(t, 1500, 6500), 1200, 7000) * np.hanning(len(t)) * .07, 1))   # the breath of the h
        parts.append((at + .03, say(s, [(0, f * .93), (.35, f * 1.07), (1, f * .86)], [(0, 'eh'), (.5, 'ee'), (1, 'ee')], [(0, 0), (.18, 1), (.55, .8), (1, 0)], .05), 1 - .1 * k)); at += s + .055
    return lay(at + .08, *parts)


def hum(i):   # "mm-hm!"
    a, b, s = ((400, 590, .3), (430, 520, .24), (380, 660, .34), (330, 350, .55))[i]; m = [(0, 'm'), (1, 'm')]
    return lay(s * 2 + .16, (0, say(s * .8, [(0, a), (1, a * .92)], m, SOFT, .015, 1.35), .8), (s * .8 + .06, say(s * 1.1, [(0, a * .97), (.5, b), (1, b * (.98 if i < 3 else .9))], [(0, 'm'), (.6, 'm'), (1, 'oo')], SOFT, .015, 1.3), 1))


def babble(i):   # "ba-bee-doo", a word of its own
    if i == 3: words = [(.3, 400, 380, 'ah'), (.42, 370, 330, 'oo')]
    else: words = ([(.15, 520, 560, 'ah'), (.15, 640, 700, 'ee'), (.27, 590, 480, 'oo')], [(.14, 620, 600, 'eh'), (.3, 560, 790, 'ah')], [(.13, 540, 560, 'oo'), (.13, 600, 620, 'oo'), (.13, 680, 720, 'ee'), (.28, 760, 600, 'ah')])[i]
    at, parts = 0., []
    for s, f, g, v in words:   # the lips open on every syllable
        parts.append((at, say(s, [(0, f * .9), (.25, f), (1, g)], [(0, 'm'), (.22, v), (1, v)], [(0, 0), (.08, .5), (.25, 1), (.7, .75), (1, 0)]), 1)); at += s + .022
    return lay(at + .05, *parts)


def glow(i):   # a small voice with light in it
    n = ((587, 880), (659, 988), (587, 740, 1175), (440, 587))[i]; g = i == 3; step = .2 if g else .13
    bells = [(k * step, tone(f * 2, 1.1, .3 if g else .24, .006, ((1, 1, 1), (2.76, .2, .35), (5.4, .06, .15))), .2) for k, f in enumerate(n)]
    s = .8 if g else .5; f = n[0] * (.75 if g else .8)
    return lay(1.35, (0, say(s, [(0, f), (.3, f), (.7, f * n[-1] / n[0] / (2 if i == 2 else 1)), (1, f * n[-1] / n[0] / (2 if i == 2 else 1))], [(0, 'oo'), (.45, 'oh'), (1, 'ah')], SOFT), .85), *bells)


def room(x):   # a few very short echoes, so it does not sound glued to the ear
    y = np.concatenate([x, np.zeros(int(.12 * SR))])
    for d, g in ((.013, .16), (.023, .12), (.037, .09), (.059, .05)): k = int(d * SR); y[k:k + len(x)] += band(x, 200, 3500) * g
    return y


bell = lambda f, g=.2, far=.24: tone(f, 1.3, far, .006, ((1, 1, 1), (2.76, .2, .35), (5.4, .06, .15))) * g


def moods(i):   # when a light of the day is chosen: very hard, hard, okay, good, great, two versions of each, the same voice as glow
    m, b = divmod(i, 2)
    if m == 0:   # it stays close: low, slow, almost only breath
        if b: return lay(1.7, (0, say(1.15, [(0, 330), (.35, 345), (1, 262)], [(0, 'm'), (.4, 'oo'), (1, 'm')], SOFT, .03, 1.2, (4.5, .008)), .9), (.55, bell(523, .1, .4), 1))
        return lay(1.75, (0, say(.55, [(0, 350), (.4, 360), (1, 310)], [(0, 'm'), (1, 'm')], SOFT, .02, 1.35, (4.5, .008)), .8), (.6, say(.85, [(0, 300), (.45, 335), (1, 294)], [(0, 'm'), (.5, 'oo'), (1, 'm')], SOFT, .025, 1.25, (4.5, .008)), .9))
    if m == 1:   # "oh...", then a small warm step up
        if b: return lay(1.5, (0, say(.95, [(0, 392), (.3, 415), (.7, 349), (1, 370)], [(0, 'oo'), (.4, 'oh'), (1, 'oo')], SOFT, .03, 1.15), .9), (.45, bell(740, .1, .35), 1))
        return lay(1.5, (0, say(.45, [(0, 415), (.3, 430), (1, 349)], [(0, 'oh'), (1, 'oo')], SOFT, .03, 1.15), .9), (.52, say(.5, [(0, 349), (.6, 392), (1, 388)], [(0, 'm'), (1, 'm')], SOFT, .02, 1.3), .75), (.56, bell(784, .08, .3), 1))
    if m == 2:   # "mm-hm", a plain friendly yes
        if b: return lay(1.4, (0, say(.55, [(0, 440), (.4, 494), (1, 470)], [(0, 'oo'), (.6, 'eh'), (1, 'eh')], SOFT), .9), (.2, bell(988, .14), 1))
        return lay(1.4, (0, say(.24, [(0, 440), (1, 415)], [(0, 'm'), (1, 'm')], SOFT, .015, 1.3), .8), (.3, say(.36, [(0, 430), (.5, 523), (1, 515)], [(0, 'm'), (.6, 'm'), (1, 'oo')], SOFT, .015, 1.25), 1), (.36, bell(1047, .14), 1))
    if m == 3:   # "oo-wee"
        if b: return lay(1.5, (0, say(.2, [(0, 494), (1, 523)], [(0, 'oo'), (1, 'oo')], SOFT), .8), (.23, say(.42, [(0, 587), (.5, 740), (1, 700)], [(0, 'oo'), (.4, 'ah'), (1, 'ah')], SOFT), 1), (.02, bell(1175, .15), 1), (.25, bell(1480, .17), 1))
        return lay(1.5, (0, say(.52, [(0, 494), (.3, 480), (.75, 740), (1, 725)], [(0, 'oo'), (.4, 'oo'), (.75, 'ee'), (1, 'ee')], SOFT), 1), (.1, bell(988, .15), 1), (.3, bell(1480, .17), 1))
    run = [(.02 + k * .1, bell(f, .16), 1) for k, f in enumerate((1175, 1480, 1760, 2349))]   # great: it jumps
    if b: return lay(1.7, *[(k * .15, say(.13, [(0, f * .93), (.4, f * 1.06), (1, f * .9)], [(0, 'eh'), (1, 'ee')], SOFT, .05), .8) for k, f in enumerate((640, 740, 700))], (.47, say(.42, [(0, 660), (.4, 960), (1, 880)], [(0, 'oo'), (.4, 'ee'), (1, 'ee')], SOFT), 1), *[(t + .4, x, g) for t, x, g in run])
    return lay(1.6, (0, say(.24, [(0, 587), (.6, 720), (1, 700)], [(0, 'ee'), (.4, 'ah'), (1, 'ah')], SOFT), .95), (.27, say(.5, [(0, 740), (.3, 988), (1, 830)], [(0, 'oo'), (.3, 'oo'), (1, 'oo')], SOFT), 1), *run)


ALL = [coo, giggle, hum, babble, glow, moods]
if __name__ == '__main__':
    for v in ALL:
        out, takes, at, info = [], [], 0., []
        for i in range(10 if v is moods else 4):
            x = room(band(v(i), 120, 9000)); t = np.arange(len(x)) / SR; x *= np.clip(t / .004, 0, 1) * np.clip((t[-1] - t) / .04, 0, 1)
            loud = max(np.sqrt((x[k:k + 4410] ** 2).mean()) for k in range(0, max(1, len(x) - 4410), 1100)); x *= min(((.1, .1, .11, .11, .13, .13, .15, .15, .16, .16)[i] if v is moods else .11 if i == 3 else .15) / loud, .75 / np.abs(x).max()); info.append('%.2f s peak %.2f' % (len(x) / SR, np.abs(x).max()))
            out.append(np.concatenate([np.zeros(2205), x, np.zeros(int(.35 * SR))])); takes.append([round(at + (.02 if at else 0), 2), round(len(x) / SR + .1, 2)]); at += len(out[-1]) / SR
        with wave.open(f'{sys.argv[1]}/light-{v.__name__}.wav', 'wb') as w: w.setnchannels(1); w.setsampwidth(2); w.setframerate(SR); w.writeframes((np.concatenate(out) * 32767).astype('<i2').tobytes())
        print(v.__name__, takes, '|', ', '.join(info))
