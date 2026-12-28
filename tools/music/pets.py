"""The voices of the island (Recovery Journey): companions, visitors and the sea. Two or three takes of each, so a second click is not a copy.
Made here (numpy only).      python tools/music/pets.py folder"""
import sys, wave
import numpy as np

SR = 44100
rng = np.random.default_rng(12)
T = lambda sec: np.arange(int(sec * SR)) / SR
line = lambda t, sec, pts: np.interp(t / sec, [p[0] for p in pts], [p[1] for p in pts])


def soft(x, sec=.012):
    n = max(3, int(sec * SR)); w = np.hanning(n); return np.convolve(np.pad(x, n, 'edge'), w / w.sum(), 'same')[n:-n]


def band(x, lo, hi):
    F = np.fft.rfft(x); f = np.fft.rfftfreq(len(x), 1 / SR); return np.fft.irfft(F / (1 + (f / hi) ** 4) * (f / lo) ** 2 / (1 + (f / lo) ** 2), len(x))


hiss = lambda t, lo, hi: (lambda x: x / x.std())(band(rng.standard_normal(len(t)), lo, hi))


def throat(sec, pitch, mouth, loud, tilt=1.0, breath=.02, rough=0.0, shake=(0, 0)):
    """a small animal's voice: pitch over time, up to three moving resonances of the mouth [(start freq.., width, gain)], loudness over time"""
    t = T(sec); f = soft(line(t, sec, pitch)) * (1 + shake[1] * np.sin(2 * np.pi * shake[0] * t)) * (1 + rough * soft(rng.standard_normal(len(t)), .004) * 6)
    P = 2 * np.pi * np.cumsum(f) / SR; x = np.zeros(len(t)); res = [(soft(line(t, sec, m)), w, g) for m, w, g in mouth]
    for k in range(1, 40):
        fk = f * k
        if fk.min() > 11000: break
        x += np.sin(P * k + k * k * .3) / k ** tilt * sum(g / (1 + ((fk - F) / w) ** 2) for F, w, g in res) * (fk < 11000)
    e = soft(line(t, sec, loud), .02); n = hiss(t, 900, 6000) * breath; return (x / (np.abs(x).max() + 1e-9) + n) * e


def tone(f, sec, fall, rise=.004, parts=((1, 1, 1),)):
    t = T(sec); return sum(a * np.sin(2 * np.pi * f * r * t) * np.exp(-t / (fall * d)) for r, a, d in parts) * (1 - np.exp(-t / rise)) * np.clip((sec - t) / .05, 0, 1)


def glide(sec, pts, loud, over=(1, .12, .04)):
    t = T(sec); P = 2 * np.pi * np.cumsum(soft(line(t, sec, pts), .02)) / SR; return sum(a * np.sin(P * (k + 1)) for k, a in enumerate(over)) * soft(line(t, sec, loud), .02)


def lay(sec, *notes):
    out = np.zeros(int(sec * SR))
    for at, x, g in notes: i = int(at * SR); x = x[:max(0, len(out) - i)]; out[i:i + len(x)] += x * g
    return out


u = rng.uniform


def cat(i):
    s, p = (.72, .9, .55)[i], (1, .92, 1.12)[i]
    return lay(s + .05, (0, throat(s, [(0, 560 * p), (.25, 760 * p), (.6, 700 * p), (1, 470 * p)], [([(0, 420), (.3, 950), (.65, 1050), (1, 520)], 260, 1), ([(0, 2500), (.3, 2000), (.65, 1500), (1, 950)], 330, .55), ([(0, 3600), (1, 3300)], 500, .2)], [(0, 0), (.12, .7), (.4, 1), (.75, .6), (1, 0)], .9, .015), 1))


def dog(i):   # not used on the site: the puppy has a real recording, see puppy.py
    def woof(p): return throat(.19, [(0, 330 * p), (.22, 520 * p), (1, 250 * p)], [([(0, 600), (.3, 1000), (1, 550)], 300, 1), ([(0, 1500), (.3, 1900), (1, 1200)], 420, .6), ([(0, 3000), (1, 2700)], 600, .22)], [(0, 0), (.08, 1), (.4, .75), (1, 0)], .75, .07, .05)
    return lay(.75, (0, woof((1, 1.08, .94)[i]), 1), ((.27, .24, .33)[i], woof((1.07, .98, 1.1)[i]), .9))


def fennec(i):
    def yip(p): return throat(.13, [(0, 980 * p), (.35, 1500 * p), (1, 1080 * p)], [([(0, 1200), (.4, 1700), (1, 1200)], 420, 1), ([(0, 3000), (1, 2800)], 600, .4)], [(0, 0), (.15, 1), (.6, .7), (1, 0)], .9, .03)
    return lay(.85, *[(k * (.17 + .015 * i), yip(1 + .07 * (k - 1) + .04 * i), 1 - .12 * k) for k in range((3, 4, 2)[i])])


def rabbit(i):   # rabbits hardly speak: quick nibbling, then a foot on the ground
    bites = [(.03 + k * .085 + u(0, .012), hiss(T(.045), 1800, 5200) * np.exp(-T(.045) / .010) * (1 - np.exp(-T(.045) / .002)) * .35, u(.6, 1)) for k in range((5, 7, 4)[i])]; at = bites[-1][0] + .16
    return lay(at + .4, *bites, (at, tone(150, .25, .045, parts=((1, 1, 1), (2.1, .5, .5))) + band(rng.standard_normal(int(.25 * SR)), 250, 1200) * np.exp(-T(.25) / .02) * .5, 1))


def owl(i):
    hoo = lambda s, p: glide(s, [(0, 385 * p), (.25, 430 * p), (1, 392 * p)], [(0, 0), (.2, 1), (.7, .8), (1, 0)], (1, .16, .05)) + hiss(T(s), 300, 900) * soft(line(T(s), s, [(0, 0), (.3, .035), (1, 0)]))
    p = (1, .95, 1.05)[i]; return lay(1.95, (0, hoo(.42, p), .85), (.62, hoo(.17, p * 1.02), .6), (.85, hoo(.17, p * 1.02), .7), (1.1, hoo(.75, p * .97), 1))


def turtle(i):   # a slow breath, and two flippers on the sand
    sigh = lambda s: hiss(T(s), 350, 1500) * soft(line(T(s), s, [(0, 0), (.3, .5), (.5, .42), (1, 0)]), .05)
    pat = lambda: hiss(T(.3), 300, 2600) * np.exp(-T(.3) / .06) * (1 - np.exp(-T(.3) / .012)) * .4 + tone(120, .3, .05) * .5
    return lay(1.75, (0, sigh(.75 + .1 * i), .8), (.95, pat(), .9), (1.3 + .05 * i, pat(), .7))


def hedgehog(i):   # busy little nose
    sniff = lambda s, f: hiss(T(s), f, f * 2.6) * soft(line(T(s), s, [(0, 0), (.35, 1), (1, 0)])) * .4; out = []; at = 0
    for k in range((6, 8, 5)[i]): d = u(.05, .09); out.append((at, sniff(d, 1100 if k % 2 else 1700), u(.6, 1))); at += d + u(.03, .06)
    return lay(at + .3, *out, (at + .02, throat(.14, [(0, 420), (.5, 520), (1, 400)], [([(0, 800), (1, 700)], 300, 1), ([(0, 2100), (1, 1900)], 400, .3)], [(0, 0), (.3, .7), (1, 0)]), .55))


def deer(i):   # a fawn calling softly
    p = (1, 1.07, .95)[i]; return throat(.55, [(0, 640 * p), (.3, 760 * p), (1, 610 * p)], [([(0, 700), (.4, 1000), (1, 800)], 300, 1), ([(0, 2100), (1, 1900)], 420, .45)], [(0, 0), (.18, 1), (.7, .8), (1, 0)], 1, .02, 0, (17, .028))


def moss(i):   # the ball of moss: leaves, then two round happy pops
    leaf = hiss(T(.32), 2200, 7000) * soft(line(T(.32), .32, [(0, 0), (.3, .22), (.5, .1), (.7, .2), (1, 0)])); pop = lambda f: glide(.13, [(0, f), (1, f * 1.75)], [(0, 0), (.15, 1), (.5, .5), (1, 0)], (1, .1))
    a, b = ((330, 440), (390, 330), (294, 392))[i]; return lay(.95, (0, leaf, .7), (.3, pop(a), .9), (.5, pop(b), 1), *([(.68, pop(b * 1.33), .7)] if i == 2 else []))


BELL = ((1, 1, 1), (2.76, .28, .5), (5.4, .10, .25), (2.0, .16, .8)); glass = lambda n, g=1.0: tone(440 * 2 ** ((n - 69) / 12), 1.8, .5 * g, .003, BELL)
def nour(i): return lay(2.0, *[(k * .13, glass(n), 1 - .12 * k) for k, n in enumerate(((79, 83, 86), (76, 79, 83, 88), (83, 86, 91))[i])])


def robin(i):
    out, at = [], 0
    for _ in range((7, 9, 6)[i]): d = u(.06, .15); f = u(2600, 4600); out.append((at, glide(d, [(0, f), (.5, f * u(.85, 1.25)), (1, f * u(.8, 1.15))], [(0, 0), (.3, 1), (1, 0)], (1, .06)), u(.6, 1))); at += d + u(.02, .07)
    return lay(at + .1, *out)


def ducks(i):
    quack = lambda p: throat(.2, [(0, 250 * p), (.3, 270 * p), (1, 205 * p)], [([(0, 900), (.4, 1250), (1, 950)], 260, 1), ([(0, 2500), (1, 2300)], 420, .7), ([(0, 3700), (1, 3500)], 500, .3)], [(0, 0), (.1, 1), (.6, .8), (1, 0)], .35, .04, .03)
    peep = lambda: glide(.075, [(0, 3100), (.5, 4100), (1, 3600)], [(0, 0), (.3, 1), (1, 0)], (1, .1)); n = (3, 2, 4)[i]
    return lay(1.45, *[(k * .24, quack(1.05 - .05 * k), 1 - .14 * k) for k in range(n)], *[(n * .24 + .05 + k * .13 + u(0, .03), peep(), .28) for k in range(3)])


def stork(i):   # storks clap their bill
    out, at, gap = [], 0, .105
    for k in range((16, 20, 13)[i]): out.append((at, tone(u(850, 1000), .07, .010, .0008, ((1, 1, 1), (2.3, .7, .7), (3.9, .35, .5))), .5 + .5 * min(1, k / 5))); at += gap; gap = max(.052, gap * .93)
    return lay(at + .12, *out)


def snail(i): return lay(.85, (0, hiss(T(.55), 700, 2400) * soft(line(T(.55), .55, [(0, 0), (.4, .10), (.8, .07), (1, 0)]), .05), .8), (.42, glide(.16, [(0, (520, 580, 470)[i]), (1, (760, 700, 820)[i])], [(0, 0), (.25, 1), (1, 0)], (1, .08)), .9))
def butterflies(i):
    t = T(1.1); flap = np.clip(np.sin(2 * np.pi * (13 + i) * t), 0, 1) ** 2 * line(t, 1.1, [(0, 0), (.2, 1), (.7, .6), (1, 0)]); return lay(1.9, (0, hiss(t, 500, 2600) * flap * .22, 1), (.25, glass(91 - 2 * i, .5), .22), (.5, glass(95 - 2 * i, .5), .16))
def fireflies(i): return lay(1.7, *[(k * .11 + u(0, .05), glass([91, 95, 98, 103, 95][(k + i) % 5], .35), u(.4, 1)) for k in range(5)])
def balloon(i):   # the burner
    s = (1.5, 1.2, 1.8)[i]; t = T(s); return hiss(t, 180, 1500) * soft(line(t, s, [(0, 0), (.08, 1), (.7, .85), (1, 0)]), .06) * (1 + .25 * soft(rng.standard_normal(len(t)), .03) * 20) * .3


def whale(i):
    p = (1, .85, 1.15)[i]; x = lay(4.4, (0, glide(1.7, [(0, 210 * p), (.5, 390 * p), (1, 300 * p)], [(0, 0), (.3, 1), (.8, .6), (1, 0)], (1, .3, .12, .05)), .9), (1.75, glide(1.5, [(0, 480 * p), (.3, 350 * p), (1, 175 * p)], [(0, 0), (.2, .9), (.7, .7), (1, 0)], (1, .3, .14, .05)), 1))
    for d, g in ((.19, .34), (.37, .24), (.61, .16), (.93, .10)): k = int(d * SR); x[k:] += band(x, 60, 900)[:-k] * g
    return x


def splash(i):   # a hand in the sea
    drops = [(.05 + u(0, .4), glide(.05, [(0, u(700, 1300)), (1, u(1500, 2400))], [(0, 0), (.2, 1), (1, 0)], (1,)), u(.12, .4)) for _ in range(7)]; t = T(.7)
    return lay(.8, (0, hiss(t, 500, 4200) * (1 - np.exp(-t / .012)) * np.exp(-t / .13) * .4, 1), *drops)


ALL = 'cat rabbit dog fennec owl turtle hedgehog deer moss nour robin ducks stork snail butterflies fireflies balloon whale splash'.split()
if __name__ == '__main__':
    for name in ALL:
        takes = [globals()[name](i) for i in range(3)]; out = []; info = []
        for x in takes:
            t = np.arange(len(x)) / SR; x = band(x, 60, 11000); x *= np.clip(t / .004, 0, 1) * np.clip((t[-1] - t) / .03, 0, 1); loud = max(np.sqrt((x[i:i + 4410] ** 2).mean()) for i in range(0, max(1, len(x) - 4410), 1100)); x *= min(.16 / loud, .8 / np.abs(x).max()); info.append('%.2fs peak %.2f' % (len(x) / SR, np.abs(x).max()))
            out.append(np.concatenate([np.zeros(2205), x, np.zeros(int(.35 * SR))]))
        starts = np.cumsum([0] + [len(x) for x in out[:-1]]) / SR; y = np.concatenate(out)
        with wave.open(f'{sys.argv[1]}/pet-{name}.wav', 'wb') as w: w.setnchannels(1); w.setsampwidth(2); w.setframerate(SR); w.writeframes((y * 32767).astype('<i2').tobytes())
        F = np.abs(np.fft.rfft(y)) ** 2; f = np.fft.rfftfreq(len(y), 1 / SR); print('%-11s %s | centre %.0f Hz | takes at %s, lasts %.2f' % (name, ', '.join(info), (F * f).sum() / F.sum(), ' '.join('%.2f' % s for s in starts), len(y) / SR))
