"""The music of the island (Recovery Journey): a beach song, no piano. Made here (numpy only), with the helpers of river.py and site.py.
python tools/music/island.py ukulele|marimba|palms|gulls out.wav [music=.. waves=.. wind=.. birds=.. gulls=..]
The one on the site (assets/music/khotwa-island.mp3): ukulele, music=10 waves=15 wind=10 birds=10 gulls=15"""
import sys
from functools import lru_cache
import numpy as np
import importlib.util, os   # python has a module named site too, so ours is loaded by its path
spec = importlib.util.spec_from_file_location('khotwa_site', os.path.join(os.path.dirname(os.path.abspath(__file__)), 'site.py')); M = importlib.util.module_from_spec(spec); spec.loader.exec_module(M)
import river as R
from river import SR, hz, band, held, put, room

SEC = 126; R.N = int(SEC * SR); R.T = np.arange(R.N) / SR
rng = np.random.default_rng(77); near = lambda a: rng.uniform(-a, a)
#        bass  four strings of a ukulele      the chord, higher
G, D, E, C, A = (43, (67, 62, 67, 71), (67, 71, 74)), (38, (69, 62, 66, 69), (66, 69, 74)), (40, (67, 64, 67, 71), (67, 71, 76)), (36, (67, 60, 64, 72), (64, 67, 72)), (45, (69, 60, 64, 69), (64, 69, 72))
ROAD = [G, D, E, C, G, E, C, D]
TUNE = [[(0, 71), (1.5, 74), (2.5, 71)], [(0, 69), (1.5, 66), (3, 69)], [(0, 71), (1.5, 67), (2.5, 64)], [(0, 67)], [(0, 74), (1.5, 76), (2.5, 74)], [(0, 71), (1.5, 74), (2.5, 71)], [(0, 69), (1.5, 67), (2.5, 64)], [(0, 66), (2, 69)]]
REST = [[(1, 67)], [], [(1, 71), (2.5, 67)], [(0, 64)], [(1, 71)], [], [(1, 67), (2.5, 72)], [(0, 69)]]
PLAN = [None] * 4 + TUNE + REST + TUNE + [None] * 4 + TUNE + [None] * 3
uke = lambda n, g=.5: M.string(n, g, .55, .27, 0)


@lru_cache(None)
def bar(n):
    """a wooden bar with its tube: marimba"""
    f = hz(n); t = np.arange(int(1.6 * SR)) / SR; d = .42 * (262 / f) ** .5
    return (np.sin(2 * np.pi * f * t) * np.exp(-t / d) + .22 * np.sin(2 * np.pi * f * 3.93 * t) * np.exp(-t / (d * .16)) + .05 * np.sin(2 * np.pi * f * 9.6 * t) * np.exp(-t / .012)) * (1 - np.exp(-t / .002)) * np.clip((1.6 - t) / .2, 0, 1)


@lru_cache(None)
def pan_(n):
    """a steel drum, played softly"""
    f = hz(n); t = np.arange(int(2 * SR)) / SR; w = 1 + .10 * np.sin(2 * np.pi * 5.2 * t)
    return (np.sin(2 * np.pi * f * t) * np.exp(-t / .55) + .38 * np.sin(2 * np.pi * f * 2.003 * t) * np.exp(-t / .38) * w + .13 * np.sin(2 * np.pi * f * 3.01 * t) * np.exp(-t / .2) + .05 * np.sin(2 * np.pi * f * 4.2 * t) * np.exp(-t / .07)) * (1 - np.exp(-t / .006)) * np.clip((2 - t) / .3, 0, 1)


def shaker(x, t, g):
    k = np.arange(int(.11 * SR)) / SR; put(x, t + near(.006), band(rng.standard_normal(len(k)), 3800, 9000) * np.sin(np.pi * np.clip(k / .11, 0, 1)) ** 2, .35, g)


def ukulele():
    """a ukulele picked with the fingers, a small tune on a second one"""
    x = np.zeros((2, R.N)); beat = .70
    for b, tune in enumerate(PLAN):
        low, s, _h = ROAD[(b - 4) % 8]; t0 = b * 4 * beat + .6; put(x, t0, M.string(low + 12, .25, 1.3, .3, 0), 0, .17); put(x, t0 + 2 * beat, M.string(low + 19, .2, 1.0, .3, 0), 0, .09)
        for i, k in enumerate((1, 0, 2, 3, 1, 2, 3, 0)): put(x, t0 + (i // 2 + (.56 if i % 2 else 0)) * beat + near(.008), uke(s[k]), -.25, .135 * (1 if i % 4 == 0 else .78) + near(.012))
        for at, n in tune or (): put(x, t0 + at * beat + near(.012), uke(n + 12 if n < 70 else n, .62), .3, .20); put(x, t0 + at * beat + near(.012), M.string(n, .5, .8, .24, 0), .3, .10)
        if 4 <= b < 40:
            for i in range(8): shaker(x, t0 + (i // 2 + (.56 if i % 2 else 0)) * beat, .020 if i % 2 else .011)
    return room(x, .9, 4000, .13)


def marimba():
    """wooden bars that rock like a boat, a soft steel drum over them"""
    x = np.zeros((2, R.N)); beat = .74
    for b in range(41):
        low, _s, h = ROAD[(b - 4) % 8]; t0 = b * 4 * beat + .6; put(x, t0, bar(low + 12), 0, .30); put(x, t0 + 2.5 * beat, bar(low + 19), 0, .16)
        for i, k in enumerate((0, 1, 2, 1, 0, 2, 1, 2)):
            if i in (0, 5) and b % 2: continue
            put(x, t0 + i * .5 * beat + near(.008), bar(h[k]), -.4 + .1 * (i % 3), .12 + near(.015))
        for at, n in (PLAN[b] if b < len(PLAN) else None) or (): put(x, t0 + at * beat + near(.01), pan_(n), .28, .15)
        if b >= 4:
            for i in (1, 3, 5, 7): shaker(x, t0 + i * .5 * beat, .013)
    return room(x, 1.0, 3600, .15)


def palms():
    """no tune at all: palm leaves, warm air, and now and then two wooden drops"""
    x = np.zeros((2, R.N))
    for c in (0, 1):
        g = R.slow(4) ** 1.6; rustle = band(rng.standard_normal(R.N), 1700, 6500) * g * (.55 + .45 * R.slow(.22)); x[c] += rustle * .045
    for b in range(9): low, _s, h = ROAD[b % 8]; [put(x, b * 14, held(n - 12, 17, .15, 5), (i - 1) * .4, .010) for i, n in enumerate(h)]
    t = 5.0
    while t < SEC - 8: n = (67, 71, 74, 76, 79)[rng.integers(5)]; put(x, t, bar(n), near(.6), .035); put(x, t + .42, bar(n + (3 if n in (71, 76) else -3 if n in (74, 79) else 4)), near(.6), .025); t += rng.uniform(6, 11)
    return room(x, 1.2, 3600, .2)


def gulls():
    """far away over the water"""
    import pets as P
    x = np.zeros((2, R.N)); t = 4.0
    while t < SEC - 8:
        pan, far, p = near(.85), rng.uniform(.35, 1), rng.uniform(.9, 1.12)
        for k in range(rng.integers(2, 6)):
            s = rng.uniform(.32, .5); put(x, t, P.throat(s, [(0, 950 * p), (.18, 1380 * p), (.6, 1150 * p), (1, 820 * p)], [([(0, 1500), (.3, 2300), (1, 1500)], 480, 1), ([(0, 3600), (1, 3300)], 700, .4)], [(0, 0), (.15, 1), (.6, .6), (1, 0)], .9, .03), pan, far * .3); t += s + rng.uniform(.08, .2)
        t += rng.uniform(7, 15)
    return room(x, 1.6, 2600, .5)


FULL = dict(ukulele=-19, marimba=-19, palms=-24, gulls=-30)
if __name__ == '__main__':
    name = sys.argv[1]; x = globals()[name](); x *= 10 ** ((FULL[name] - R.rms(x)) / 20); peak = np.abs(x).max()
    if peak > .85: x = np.where(np.abs(x) > .55, np.sign(x) * (.55 + .33 * np.tanh((np.abs(x) - .55) / .33)), x)
    end = min(SEC, max(i for i in range(SEC - 1) if R.rms(x[:, i * SR:(i + 1) * SR]) > FULL[name] - 11) + 3) if name in ('ukulele', 'marimba') else SEC; x = x[:, :end * SR]; R.N = x.shape[1]; R.T = R.T[:R.N]
    mix = {k: float(v) / 100 for k, v in (a.split('=') for a in sys.argv[3:])}   # the numbers of the listening page
    if mix:
        x = x * mix.pop('music')
        for k, v in mix.items():
            if v: y = gulls() if k == 'gulls' else R.part(k)[0]; x = x + (y * 10 ** ((FULL[k] - R.rms(y)) / 20) if k == 'gulls' else y) * v
        heard = R.rms(x); g = min(10 ** ((-19 - heard) / 20), .85 / np.abs(x).max()); x = x * g; print('heard on the page %.1f dB, so the player plays it at %.2f' % (heard, 1 / g))
    env = np.clip(R.T / .4, 0, 1) * np.clip((end - R.T) / 3, 0, 1); x = x * np.sin(env * np.pi / 2) ** 2; R.save(sys.argv[2], x); R.report(name, x, ' (was %.2f)' % peak)
    print(name, 'loudness every 14 s:', ' '.join('%.0f' % R.rms(x[:, int(i * SR):int((i + 14) * SR)]) for i in range(0, end - 13, 14)), '| lasts', end, 's')
