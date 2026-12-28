"""The music after the 3D opening, for the rest of the website. Same key as the intro (D), so one can melt into the other.
Made here (numpy only), with the helpers of river.py.
python tools/music/site.py piano|harp|oud|glow out.wav
The one on the site (assets/music/khotwa-site.mp3): python tools/music/site.py piano out.wav music=25 birds=15 wind=10 river=5 waves=5"""
import sys
from functools import lru_cache
import numpy as np
import river as R
from river import SR, hz, band, held, put, room

SEC = 196; R.N = int(SEC * SR); R.T = np.arange(R.N) / SR
rng = np.random.default_rng(41)
near = lambda a: rng.uniform(-a, a)   # no player is exactly on time


@lru_cache(None)
def felt(n, force):
    """a piano with a cloth between hammer and strings: round, few high notes, two strings a hair apart"""
    f = hz(n); sec = min(9, 2.2 + 620 / f); t = np.arange(int(sec * SR)) / SR; x = np.zeros_like(t); fall = 5.2 * (220 / f) ** .55
    for k in range(1, 13):
        g = f * k * np.sqrt(1 + .00035 * k * k)
        if g > 5000: break
        a = np.exp(-k * (.80 - .34 * force)) * (1 if k > 1 else 1.1); d = fall / (1 + .55 * (k - 1))
        for c in (-.5, .6): x += a / 2 * np.sin(2 * np.pi * g * 2 ** (c / 1200) * t + k) * (.62 * np.exp(-t / (d * .22)) + .38 * np.exp(-t / d))
    x *= 1 - np.exp(-t / .007); felt_ = band(np.random.default_rng(n).standard_normal(len(t)), 120, 900) * np.exp(-t / .018) * .05
    return (x + felt_ * force) * np.clip((sec - t) / .8, 0, 1)


@lru_cache(None)
def string(n, bright, ring, pluck, pair):
    """one plucked string (harp, or the double string of an oud)"""
    f = hz(n); sec = min(6, ring * 2.6); t = np.arange(int(sec * SR)) / SR; x = np.zeros_like(t)
    for k in range(1, 26):
        if f * k > 7500: break
        a = abs(np.sin(np.pi * k * pluck)) / k ** (2.05 - bright); d = ring * (220 / f) ** .35 / (1 + .32 * (k - 1))
        for c in ((-pair, pair) if pair else (0,)): x += a * np.sin(2 * np.pi * f * k * 2 ** (c / 1200) * t + .2 * k) * np.exp(-t / d) / (2 if pair else 1)
    return x * (1 - np.exp(-t / .0025)) * np.clip((sec - t) / .5, 0, 1)


#        root  middle of the chord
ROAD = [(38, (57, 62, 66)), (37, (57, 61, 64)), (35, (54, 57, 62)), (42, (57, 61, 64)), (43, (55, 59, 62)), (42, (57, 62, 66)), (40, (55, 59, 62)), (45, (57, 61, 64))]


def piano():
    """a slow song: one note a second, with bars where nothing happens"""
    A = [[(0, 78), (2, 76)], [(0, 73), (2, 76)], [(0, 74), (2.5, 71), (3.2, 69)], [(0, 69), (2, 73)], [(0, 71), (1.5, 74), (3, 78)], [(0, 78), (2, 76), (3, 74)], [(0, 76), (2.5, 71)], [(0, 69)]]
    B = [[(1, 69), (2.5, 74)], [(0, 73)], [(1, 66), (2.5, 71)], [(0, 69)], [(1, 67), (2, 71), (3, 74)], [(0, 74)], [(1, 71), (2.5, 67)], [(0, 64), (2, 69)]]
    x = np.zeros((2, R.N)); beat = 1.0; plan = [None] * 4 + A + B + [None] * 2 + A + B + [None] * 4
    for b, tune in enumerate(plan):
        root, mid = ROAD[(b - 4) % 8 if b < 22 else (b - 22) % 8] if 4 <= b < 38 else ROAD[(0, 4, 0, 7)[b % 4]]
        t = b * 4 * beat + 1; put(x, t + near(.01), felt(root, .3), -.15, .15)
        for i, n in enumerate(mid): put(x, t + (1 + i * .5 if b % 2 else 1 + i) * beat + near(.02), felt(n, .15), -.1 + .1 * i, .10 + near(.012))
        for at, n in tune or (): put(x, t + at * beat + near(.025), felt(n, .5), .18, .19 + near(.02))
    for t in range(0, 180, 24): put(x, t, held(50, 26, .12, 7), 0, .018)
    return room(x, 1.7, 3000, .20)


def harp():
    """drops of a harp over warm air, never the same order"""
    x = np.zeros((2, R.N)); bar = 9.6
    for b in range(19):
        root, mid = ROAD[(0, 4, 2, 6, 0, 5, 4, 7)[b % 8]]; t = b * bar + 1
        put(x, t - 1, held(root + 12, bar + 4, .14, 4), 0, .040); [put(x, t - 1, held(n, bar + 4, .2, 4), (i - 1) * .4, .016) for i, n in enumerate(mid)]
        put(x, t, string(root + 12, .3, 2.2, .3, 0), -.2, .11); run = [mid[0], mid[1], mid[2], mid[0] + 12, mid[1] + 12]; at = .6
        for i in range(rng.integers(6, 10)):
            n = run[i] if i < 4 else run[rng.integers(1, 5)] + (12 if rng.random() < .18 else 0); put(x, t + at + near(.02), string(n, .5, 1.9, .31, 0), rng.uniform(-.5, .5), .15 * rng.uniform(.6, 1)); at += (.6, .6, 1.2)[rng.integers(3)]
            if at > bar - 1: break
    return room(x, 1.6, 3600, .20)


def oud():
    """short sentences of an oud, with a breath between them"""
    S = [[(0, 57), (.7, 59), (1.4, 62), (2.8, 61), (3.5, 59), (4.2, 57)], [(0, 62), (.7, 64), (1.05, 66), (2.1, 64), (2.8, 62), (4.2, 59)], [(0, 66), (1.4, 64), (2.1, 62), (2.45, 61), (2.8, 59), (4.2, 62)],
         [(0, 54), (.7, 57), (1.4, 59), (2.8, 57)], [(0, 59), (.35, 61), (.7, 62), (2.1, 57), (2.8, 59), (4.2, 54)], [(0, 64), (.7, 62), (1.4, 59), (2.1, 57), (3.5, 62)]]
    low = [38, 38, 43, 47, 43, 45, 38, 43, 40, 38]; x = np.zeros((2, R.N)); bar = 9.4
    for b in range(20):
        t = b * bar + 1; r = low[b % 10]; put(x, t, string(r, .6, 2.0, .21, 3), -.12, .15); put(x, t + 4.9 + near(.02), string(r + (7 if r != 40 else 12), .2, 1.6, .24, 3), -.12, .13)
        put(x, t - 1, held(50, bar + 4, .12, 4), 0, .028); put(x, t - 1, held(57, bar + 4, .12, 4), .3, .014)
        if b % 5 == 4: continue
        for i, (at, n) in enumerate(S[(b * 5 + b // 5) % 6]): put(x, t + 1.4 + at + near(.03), string(n, .72, 1.15, .19, 4), .12, .25 * (1 - .05 * i) * rng.uniform(.85, 1))
    return room(x, 1.2, 2800, .15)


def glow():
    """the closest to the intro: only warm held notes, and sometimes one clear drop"""
    x = np.zeros((2, R.N)); bar = 14
    for b in range(13):
        root, mid = ROAD[(0, 4, 2, 5, 6, 0, 4, 7)[b % 8]]; t = b * bar
        put(x, t, held(root + 12, bar + 4.5, .22, 5), 0, .055)
        for i, n in enumerate(mid): put(x, t + i * .7, held(n, bar + 3.6, .5, 5), (i - 1) * .5, .046); put(x, t + 1.5 + i * .7, held(n + 12, bar + 2, .6, 5.5), (1 - i) * .5, .024)
        for k in range(2): put(x, t + 4 + k * 5 + near(1), string(mid[rng.integers(3)] + 12, .3, 2.4, .42, 0), near(.6), .07)
    return room(x, 1.7, 3000, .18)


if __name__ == '__main__':
    name = sys.argv[1]; x = {'piano': piano, 'harp': harp, 'oud': oud, 'glow': glow}[name](); x *= 10 ** ((-19 - R.rms(x)) / 20); peak = np.abs(x).max()
    if peak > .85: x = np.where(np.abs(x) > .55, np.sign(x) * (.55 + .33 * np.tanh((np.abs(x) - .55) / .33)), x)
    end = max(i for i in range(SEC - 1) if R.rms(x[:, i * SR:(i + 1) * SR]) > -30) + 4; x = x[:, :end * SR]; R.N = x.shape[1]; R.T = R.T[:R.N]   # no long silence before it starts again
    mix = {k: float(v) / 100 for k, v in (a.split('=') for a in sys.argv[3:])}   # the numbers of the listening page
    if mix:
        x = x * mix.pop('music')
        for k, v in mix.items(): x = x + R.part(k)[0] * v
        heard = R.rms(x); g = min(10 ** ((-19 - heard) / 20), .85 / np.abs(x).max()); x = x * g; print('heard on the page %.1f dB, so the player plays it at %.2f' % (heard, 1 / g))
    env = np.clip(R.T / 1.5, 0, 1) * np.clip((end - R.T) / 5, 0, 1); x = x * np.sin(env * np.pi / 2) ** 2
    R.save(sys.argv[2], x); R.report(name, x, ' (was %.2f)' % peak)
    w = R.rms; print(name, 'loudness every 14 s:', ' '.join('%.0f' % w(x[:, int(i * SR):int((i + 14) * SR)]) for i in range(0, end - 13, 14)), '| lasts', end, 's | left/right %.1f dB' % (w(x[0]) - w(x[1])))
