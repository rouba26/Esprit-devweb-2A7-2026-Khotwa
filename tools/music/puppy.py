"""The puppy of the island: a real recording, "Puppy Bark" by AntumDeluge, CC0 (free, no credit needed), https://freesound.org/people/AntumDeluge/sounds/583142/
Cuts its three barks into three answers, as loud as the other animals (pets.py).   python puppy.py out.wav"""
import os, sys, wave
import numpy as np
SR = 44100; w = wave.open(os.path.join(os.path.dirname(os.path.abspath(__file__)), 'puppy-583142.wav')); d = np.frombuffer(w.readframes(w.getnframes()), '<i2') / 32768
F = np.fft.rfft(d); f = np.fft.rfftfreq(len(d), 1 / SR); d = np.fft.irfft(F * np.clip((f - 90) / 60, 0, 1), len(d))   # the hum under the recording
out, takes, at = [], [], 0.
for a, b in ((.08, 1.0), (1.03, 1.46), (.57, 1.46)):   # two barks, one bark, two barks
    x = d[int(a * SR):int(b * SR)].copy(); t = np.arange(len(x)) / SR; x *= np.clip(t / .008, 0, 1) * np.clip((t[-1] - t) / .08, 0, 1)
    loud = max(np.sqrt((x[i:i + 4410] ** 2).mean()) for i in range(0, len(x) - 4410, 1100)); x *= min(.16 / loud, .8 / np.abs(x).max()); print('%.2f s, peak %.2f' % (len(x) / SR, np.abs(x).max()))
    out.append(np.concatenate([np.zeros(2205), x, np.zeros(int(.35 * SR))])); takes.append([round(at + (.02 if at else 0), 2), round(len(x) / SR + .14, 2)]); at += len(out[-1]) / SR
with wave.open(sys.argv[1], 'wb') as o: o.setnchannels(1); o.setsampwidth(2); o.setframerate(SR); o.writeframes((np.concatenate(out) * 32767).astype('<i2').tobytes())
print(takes)
