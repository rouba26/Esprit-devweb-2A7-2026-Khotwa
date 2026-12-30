"""River at night, the music of the 3D opening: little echo, with waves, birds and wind. Everything is made here (numpy only).
The one on the site (assets/music/khotwa-intro.mp3): music=55 waves=20 birds=25 wind=20 river=25 crickets=30
python tools/music/river.py parts folder            one file per sound, for the listening page
python tools/music/river.py mix out.wav music=70 waves=50 birds=40 wind=50 river=50 crickets=30     the numbers of the listening page"""
import sys, wave
from functools import lru_cache
import numpy as np

SR = 44100
hz = lambda n: 440 * 2 ** ((n - 69) / 12)
rng = np.random.default_rng(23)


def band(x, lo, hi):
    F = np.fft.rfft(x); f = np.fft.rfftfreq(len(x), 1 / SR)
    return np.fft.irfft(F / (1 + (f / hi) ** 4) * (f / lo) ** 2 / (1 + (f / lo) ** 2), len(x))


@lru_cache(None)
def held(n, sec, bright, rise=3.0):
    """a held note of three voices, the way strings swell"""
    f = hz(n); t = np.arange(int(sec * SR)) / SR; x = np.zeros_like(t); slow = .5 - .5 * np.cos(2 * np.pi * t / sec)
    for cents in (-6, 0, 7):
        g = f * 2 ** (cents / 1200); ph = rng.random() * 6.283; vib = .0016 * np.sin(2 * np.pi * (4.6 + rng.random()) * t + ph) * slow
        P = 2 * np.pi * np.cumsum(g * (1 + vib)) / SR
        for k in range(1, 8):
            if g * k > 5200: break
            x += np.sin(P * k + ph * k) / k ** 1.75 * (1 if k == 1 else bright * (.35 + .65 * slow))
    return x / 3 * np.sin(np.clip(t / rise, 0, 1) * np.pi / 2) ** 2 * np.sin(np.clip((sec - t) / 4, 0, 1) * np.pi / 2) ** 2


BAR = 12; CH = [(38, [57, 61, 64, 66]), (47, [54, 57, 61, 62]), (43, [54, 59, 62, 69]), (40, [55, 59, 62, 66])]
SONG = CH + [(42, [57, 61, 64, 69]), CH[1], CH[2], (45, [55, 59, 62, 64]), CH[2], CH[0]]
N = int((len(SONG) * BAR + 9) * SR); T = np.arange(N) / SR
START = dict(music=70, waves=50, birds=40, wind=50, river=50, crickets=30)   # where the sliders begin
rms = lambda x: 20 * np.log10(np.sqrt((x ** 2).mean()) + 1e-9)
noise = lambda: rng.standard_normal(N)


def put(buf, t, x, pan, g):
    i = max(0, int(t * SR)); x = x[:max(0, N - i)]
    buf[0, i:i + len(x)] += x * g * np.cos((pan + 1) * np.pi / 4); buf[1, i:i + len(x)] += x * g * np.sin((pan + 1) * np.pi / 4)


def room(x, sec, dark, wet):
    n = int(sec * SR); t = np.arange(n) / SR; size = 2 ** int(np.ceil(np.log2(N + n))); out = x.copy()
    for c in (0, 1):
        ir = band(rng.standard_normal(n), 200, dark) * np.exp(-t * 6.2 / sec) * np.clip(t / .01, 0, 1); ir /= np.sqrt((ir ** 2).sum())
        out[c] += np.fft.irfft(np.fft.rfft(x[c], size) * np.fft.rfft(ir, size), size)[:N] * wet
    return out


def slow(step):
    """a value between 0 and 1 that wanders, a new direction about every `step` seconds"""
    k = int(N / SR / step) + 3; p = np.interp(np.arange(k * 8) / 8, np.arange(k), rng.random(k)); w = np.hanning(17); p = np.convolve(p, w / w.sum(), 'same')
    return np.interp(T / step * 8, np.arange(len(p)), p)


def music():
    x = np.zeros((2, N))
    for b, (low, notes) in enumerate(SONG):
        t = b * BAR; put(x, t, held(low, 15.5, .3, 4), 0, .06)
        for i, n in enumerate(notes): put(x, t + i * .6, held(n, 15, .85, 4), (i - 1.5) * .45, .055); put(x, t + i * .6 + .8, held(n + 12, 13.5, .9, 4.5), (1.5 - i) * .5, .026)   # the upper layer is what small speakers play
        if b % 2: put(x, t + 4, held(notes[-1] + 12, 8, .15, 3), .3, .016)
    return room(x, 1.5, 2600, .16)   # it was 5.5 seconds of echo at .95


def waves():
    low, foam = np.zeros(N), np.zeros(N); side = np.zeros(N); t = 1.0
    while t < T[-1]:   # each wave rises, breaks, and its foam runs back
        size = .55 + .45 * rng.random(); up, down = 2.6 + 1.2 * rng.random(), 2.4 + 1.4 * rng.random(); d = T - t
        rise = np.where((d > 0) & (d < up), np.clip(d / up, 0, 1) ** 2.2, 0); fall = np.where(d >= up, np.exp(-np.clip(d - up, 0, 60) / down), 0)
        low += size * (rise + fall); f = d - up * .8; foam += size * np.where(f > 0, np.clip(f / .9, 0, 1) * np.exp(-np.clip(f, 0, 60) / (down * 1.25)), 0); side += (rng.random() - .5) * (rise + fall)
        t += up + down + 1.8 + 3.2 * rng.random()
    x = np.zeros((2, N))
    for c, s in ((0, -1), (1, 1)): x[c] = band(noise(), 110, 620) * (.1 + low) + band(noise(), 1100, 4600) * foam ** 1.3 * .42; x[c] *= 1 + s * .5 * side
    return x


def birds():
    x = np.zeros((2, N))
    def sing(f0, f1, bend, sec, rough=0.0):
        s = np.arange(int(sec * SR)) / (sec * SR); f = f0 + (f1 - f0) * s + bend * np.sin(np.pi * s) + rough * np.sin(2 * np.pi * 38 * s * sec); P = 2 * np.pi * np.cumsum(f) / SR
        return (np.sin(P) + .1 * np.sin(2 * P)) * np.sin(np.pi * s ** .8) ** 1.3
    def blackbird(t, pan, g):   # slow fluted notes, then a small quiet twitter
        for _ in range(rng.integers(3, 6)):
            f = 1750 + 1100 * rng.random(); d = .14 + .16 * rng.random(); put(x, t, sing(f, f * (.86 + .3 * rng.random()), 160 * (rng.random() - .4), d), pan, g); t += d + .05 + .09 * rng.random()
        for _ in range(rng.integers(3, 7)): f = 3400 + 1500 * rng.random(); put(x, t, sing(f, f * .85, 300, .05), pan, g * .22); t += .075
    def warbler(t, pan, g):   # quick light phrase built on two small motifs
        a, b = 3000 + 900 * rng.random(), 3700 + 900 * rng.random()
        for i in range(rng.integers(5, 10)): f = a if i % 2 else b; put(x, t, sing(f, f * (1.12 if i % 2 else .84), 260, .07 + .03 * rng.random()), pan, g * .55 * (1 - .05 * i)); t += .12 + .02 * rng.random()
    def tit(t, pan, g):
        for _ in range(rng.integers(2, 5)): put(x, t, sing(3900, 3820, 40, .11), pan, g * .4); put(x, t + .15, sing(3150, 3100, 40, .14), pan, g * .4); t += .38
    t, places = 3.0, (-.75, -.3, .35, .8)
    while t < N / SR - 5:
        who = rng.integers(10); far = .35 + .65 * rng.random(); (blackbird if who < 5 else warbler if who < 8 else tit)(t, places[rng.integers(4)], far * .5); t += 2.6 + 4.6 * rng.random()
    return room(x, 1.1, 5000, .3)


def wind():
    gust = slow(5) * .65 + slow(2.3) * .35; x = np.zeros((2, N))
    for c in (0, 1):
        for mid, bend, g in ((170, .7, 1.0), (330, 1.4, .8), (620, 2.4, .55), (1100, 3.6, .32)): x[c] += band(noise(), mid * .7, mid * 1.35) * g * (gust * .75 + slow(3.1) * .25) ** bend
        x[c] += band(noise(), 2600, 5200) * gust ** 4 * .12   # leaves
    return x


def river():
    x = np.zeros((2, N))
    for c in (0, 1): x[c] = band(noise(), 380, 1500) * (.6 + .4 * slow(.6)) + band(noise(), 1200, 3000) * slow(.18) ** 3 * .9
    return x


def crickets():
    x = np.zeros((2, N))
    for pan, f, per, ph in ((-.8, 4150, 1.9, 0), (.75, 4420, 2.6, .8), (.2, 3900, 3.7, 1.7)):
        p = (T + ph) % per; pulse = np.where(p < .42, np.sin(np.pi * np.clip(p / .42, 0, 1)) * np.clip(np.sin(2 * np.pi * 19 * p), 0, 1), 0); put(x, 0, np.sin(2 * np.pi * f * T) * pulse, pan, 1)
    return x


# loudness of each sound when its slider is at 100
FULL = dict(music=-16.5, waves=-21, birds=-24, wind=-23, river=-25, crickets=-32)


def part(name):
    x = globals()[name](); x *= 10 ** ((FULL[name] - rms(x)) / 20); peak = np.abs(x).max()
    if peak > .95: x = np.where(np.abs(x) > .65, np.sign(x) * (.65 + .3 * np.tanh((np.abs(x) - .65) / .3)), x)
    fade = 6 if name == 'music' else 2; env = np.clip(T / fade, 0, 1) * np.clip((T[-1] - T) / fade, 0, 1)
    return x * np.sin(env * np.pi / 2) ** 2, peak


def save(path, x):
    with wave.open(path, 'wb') as w: w.setnchannels(2); w.setsampwidth(2); w.setframerate(SR); w.writeframes((x.T * 32767).astype('<i2').tobytes())


def report(name, x, note=''):
    F = np.abs(np.fft.rfft(x.mean(0))) ** 2; f = np.fft.rfftfreq(N, 1 / SR); bands = ' '.join('%.0f%%' % (100 * F[(f >= a) & (f < b)].sum() / F.sum()) for a, b in ((0, 250), (250, 1000), (1000, 2500), (2500, 20000)))
    print('%-9s loudness %.1f dB, peak %.2f%s | under 250 / 1000 / 2500 / above: %s' % (name, rms(x), np.abs(x).max(), note, bands))


if __name__ == '__main__':
    level = dict(START); level.update({k: float(v) for k, v in (a.split('=') for a in sys.argv[3:])}); total = np.zeros((2, N))
    for name in START:
        x, peak = part(name); total += x * level[name] / 100
        if sys.argv[1] == 'parts': save(f'{sys.argv[2]}/{name}.wav', x); report(name, x, ' (was %.2f)' % peak)
    if sys.argv[1] == 'mix': total *= min(10 ** ((-20 - rms(total)) / 20), .85 / np.abs(total).max()); save(sys.argv[2], total)
    report('together', total)
