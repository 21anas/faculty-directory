"""Caption bar + smooth transitions: every sudden cut becomes a short crossfade. No zoom."""
import json, os
import numpy as np
from PIL import Image
import film_post as P  # reuse caption() and fonts
LOG = json.load(open('video-frames/log.json'))
SRC = 'video-frames'; OUT = 'video-final'; os.makedirs(OUT, exist_ok=True)
for f in os.listdir(OUT): os.unlink(os.path.join(OUT, f))
files = sorted(f for f in os.listdir(SRC) if f.endswith('.jpg'))
K, CK, T = 15, 8, 1e9  # cuts are faded at recording time
fade_len = K
FADE_AT = {int(x) for x in os.environ.get('FADE_AT', '').split(',') if x}   # fade frames for cuts, caption fade frames, cut threshold

def small(img):
    return np.asarray(img.convert('L').resize((192, 108), Image.BILINEAR), dtype=np.float32)

def cutdiff(a, b):  # smallest difference allowing a vertical scroll of up to 8 small px
    best = np.abs(a - b).mean()
    for s in range(1, 25):
        best = min(best, np.abs(a[s:] - b[:-s]).mean(), np.abs(a[:-s] - b[s:]).mean())
    return best

def with_cap(base, cap):
    im = base.copy(); P.caption(im, cap); return im

prev_small = None; shown = None; fadeA = None; fade_left = 0
cap_prev = 'start'; cap_old = None; cap_left = 0
cuts = 0; cache = {}
for i, (fn, L) in enumerate(zip(files, LOG)):
    src = os.path.realpath(os.path.join(SRC, fn))
    cap = L['cap']
    if cap != cap_prev:
        if cap_prev != 'start': cap_old, cap_left = cap_prev, CK
        cap_prev = cap
    static = fade_left == 0 and cap_left == 0
    key = (src, json.dumps(cap))
    if static and key in cache and prev_small is not None and cache[key][1] is prev_small:
        os.link(cache[key][0], os.path.join(OUT, fn)); continue
    base = Image.open(src).convert('RGB')
    s = small(base)
    if prev_small is not None and s is not prev_small:
        d = cutdiff(prev_small, s)
        if d > T or i in FADE_AT:
            k = 20 if d > 20 else K
            if fade_left == 0:
                fadeA, fade_len = shown, k; cuts += 1
            else:
                fade_len = fade_len - fade_left + k  # keep the same start picture, just fade for longer
            fade_left = k
    prev_small = s
    frame = with_cap(base, cap)
    if cap_left:
        t = 1 - cap_left / (CK + 1)
        frame = Image.blend(with_cap(base, cap_old), frame, t); cap_left -= 1
    if fade_left:
        t = 1 - fade_left / (fade_len + 1); t = t * t * (3 - 2 * t)
        frame = Image.blend(fadeA, frame, t); fade_left -= 1
    out = os.path.join(OUT, fn)
    frame.save(out, quality=92)
    shown = frame
    cache = {key: (out, prev_small)}
print('frames', len(files), 'cuts smoothed', cuts)
