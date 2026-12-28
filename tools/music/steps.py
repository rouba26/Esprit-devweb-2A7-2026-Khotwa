"""Footsteps for the 3D opening, made here (numpy only): six different steps of each kind, one every 0.7 second.
python tools/music/steps.py folder        writes step-stone.wav, step-gravel.wav, step-grass.wav"""
import sys, wave
import numpy as np

SR, EACH, LEN = 44100, .7, .6
rng = np.random.default_rng(5); n = int(LEN * SR); t = np.arange(n) / SR


def band(x, lo, hi):
    F = np.fft.rfft(x); f = np.fft.rfftfreq(len(x), 1 / SR)
    return np.fft.irfft(F / (1 + (f / hi) ** 4) * (f / lo) ** 2 / (1 + (f / lo) ** 2), len(x))


def hit(at, f, fall, g):
    """the weight of the foot: a low note that drops as it dies"""
    d = np.clip(t - at, 0, None); return np.where(t >= at, np.sin(2 * np.pi * (f * d + f * .25 * (1 - np.exp(-d * 45)) / 45)) * np.exp(-d / fall) * np.clip(d / .003, 0, 1), 0) * g


def puff(at, rise, fall, lo, hi, g):
    d = np.clip(t - at, 0, None); x = band(rng.standard_normal(n), lo, hi); return x / x.std() * np.where(t >= at, np.clip(d / rise, 0, 1) * np.exp(-d / fall), 0) * g


def grains(count, a, b, lo, hi, g):
    """many tiny stones or blades moving under the sole"""
    out = np.zeros(n)
    for _ in range(count):
        at = rng.triangular(a, a + (b - a) * .3, b); f = np.exp(rng.uniform(np.log(lo), np.log(hi))); d = np.clip(t - at, 0, None)
        out += np.where(t >= at, np.sin(2 * np.pi * f * d + rng.random() * 6) * np.exp(-d / rng.uniform(.0012, .005)), 0) * rng.uniform(.2, 1) ** 2
    return out * g


def stone(toe):
    return hit(.01, rng.uniform(105, 125), .032, .26) + hit(.01, rng.uniform(290, 350), .014, .16) + puff(.01, .002, .014, 500, 2600, .17) + puff(.012, .004, .035, 250, 900, .13) + hit(toe, rng.uniform(150, 180), .02, .09) + puff(toe, .004, .02, 700, 3200, .085) + puff(.03, .05, .06, 1500, 5000, .012)


def gravel(toe):
    return hit(.01, rng.uniform(90, 110), .032, .22) + puff(.01, .004, .03, 250, 900, .06) + grains(95, .008, .15, 900, 6000, .13) + grains(75, toe, toe + .17, 1200, 7000, .10) + puff(.01, .02, .07, 600, 3800, .035) + puff(toe, .03, .06, 900, 4500, .03)


def grass(toe):
    return hit(.01, rng.uniform(85, 105), .036, .17) + puff(.008, .01, .04, 250, 900, .07) + puff(.005, .045, .06, 900, 4200, .10) + puff(toe, .06, .075, 1300, 5200, .08) + grains(26, .02, toe + .2, 1500, 5000, .06)


for name, make in (('stone', stone), ('gravel', gravel), ('grass', grass)):
    x = np.zeros(int(6 * EACH * SR) + SR // 4)
    for i in range(6):
        s = make(rng.uniform(.12, .16)) * rng.uniform(.88, 1); s = s * np.clip((LEN - t) / .1, 0, 1); room = np.zeros(n)
        for d, g in ((.031, .16), (.047, .11), (.071, .07), (.103, .04)): k = int(d * SR); room[k:] += band(s, 150, 2200)[:n - k] * g
        at = int((.05 + i * EACH) * SR); x[at:at + n] += s + room
    x *= .8 / np.abs(x).max()
    with wave.open(f'{sys.argv[1]}/step-{name}.wav', 'wb') as w: w.setnchannels(1); w.setsampwidth(2); w.setframerate(SR); w.writeframes((x * 32767).astype('<i2').tobytes())
    F = np.abs(np.fft.rfft(x)) ** 2; f = np.fft.rfftfreq(len(x), 1 / SR); peaks = [np.abs(x[int((.03 + i * EACH) * SR):int((.65 + i * EACH) * SR)]).max() for i in range(6)]
    print(name, 'peaks', ' '.join('%.2f' % p for p in peaks), '| energy under 250 / 1000 / 3000 / above:', ' '.join('%.0f%%' % (100 * F[(f >= a) & (f < b)].sum() / F.sum()) for a, b in ((0, 250), (250, 1000), (1000, 3000), (3000, 20000))))
