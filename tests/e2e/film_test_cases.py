"""Films the 28 test cases frame by frame (smooth 30 fps) with an animated cursor."""
import asyncio, io, json, os, sys, types
from pathlib import Path
from PIL import Image
sys.argv = [sys.argv[0], "http://127.0.0.1:8080", "/tmp/filmrun"]
sys.path.insert(0, str(__import__("pathlib").Path(__file__).parent))
import run_test_cases as rtc
from playwright.async_api import async_playwright

FR = Path("video-frames"); FR.mkdir(parents=True, exist_ok=True)
for f in FR.glob("*.jpg"): f.unlink()
W, H = 1920, 1080
state = {"n": 0, "last": None, "cur": (640, 360), "page": None, "cap": None, "mobile": False}
LOG = []
BG = Image.new("RGB", (W, H), (31, 58, 99))

CURSOR_JS = """([x,y,s]) => { let c=document.getElementById('__cur'); if(!c){ c=document.createElement('div'); c.id='__cur';
c.style.cssText='position:fixed;left:0;top:0;width:28px;height:28px;z-index:100000;pointer-events:none;will-change:transform';
c.innerHTML='<svg width=28 height=28 viewBox=\"0 0 24 24\"><path d=\"M4 2l15 11-6.5 1.2L16 21l-3 1.4-3.4-6.6L4 20z\" fill=\"#1B2230\" stroke=\"#fff\" stroke-width=\"1.6\" stroke-linejoin=\"round\"/></svg>'
+'<div id=__ring style=\"position:absolute;left:-14px;top:-14px;width:28px;height:28px;border-radius:50%;border:3px solid #F2B33D;opacity:0\"></div>';
document.documentElement.appendChild(c);} c.style.transform='translate('+x+'px,'+y+'px)';
const r=document.getElementById('__ring'); r.style.opacity=s>0?String(1-s):'0'; r.style.transform='scale('+(1+s*1.6)+')'; }"""

def save(img):
    state["n"] += 1
    p = FR / f"{state['n']:06d}.jpg"
    img.save(p, quality=92)
    state["last"] = p
    LOG.append({"c": list(state["cur"]), "cap": state["cap"], "m": state["mobile"], "act": state.get("act", 0)})

def hold(frames):
    for _ in range(int(frames)):
        state["n"] += 1
        p = FR / f"{state['n']:06d}.jpg"
        os.link(state["last"], p)
        LOG.append(dict(LOG[-1]))

async def shot(ring=0.0):
    pg = state["page"]
    x, y = state["cur"]
    try:
        await pg.evaluate(CURSOR_JS, [x, y, ring])
    except Exception:
        pass
    b = await pg.screenshot(type="jpeg", quality=92)
    img = Image.open(io.BytesIO(b)).convert("RGB")
    if img.size != (W, H):  # phone viewport: center it in a phone frame on the brand background
        canvas = BG.copy()
        h = H - 80; w = int(img.width * h / img.height)
        img = img.resize((w, h), Image.LANCZOS)
        from PIL import ImageDraw
        d = ImageDraw.Draw(canvas)
        x0 = (W - w) // 2; y0 = 40
        d.rounded_rectangle((x0 - 14, y0 - 14, x0 + w + 14, y0 + h + 14), 36, fill=(27, 34, 48))
        canvas.paste(img, (x0, y0))
        img = canvas
    return img

async def capture(n=1, ring=0.0):
    img = await shot(ring)
    save(img)
    hold(n - 1)
    return img

async def crossfade(prev, frames=0):
    await capture()  # a plain cut, like a screen recording

def ease(t): return t * t * (3 - 2 * t)

async def smooth_scroll_to(y):
    pg = state["page"]
    cur = await pg.evaluate("() => window.scrollY")
    maxy = await pg.evaluate("() => document.documentElement.scrollHeight - window.innerHeight")
    y = max(0, min(y, maxy))
    dist = abs(y - cur)
    if dist < 4: return
    n = max(10, int(dist / 16))
    for i in range(1, n + 1):
        t = ease(i / n)
        await pg.evaluate("v => window.scrollTo(0, v)", cur + (y - cur) * t)
        await capture()
    hold(4)

async def move_to(sel):
    pg = state["page"]
    loc = pg.locator(sel).first
    box = await loc.bounding_box()
    if not box: return
    vh = 720
    if box["y"] < 70 or box["y"] + box["height"] > vh - 110:
        cur = await pg.evaluate("() => window.scrollY")
        await smooth_scroll_to(cur + box["y"] - 260)
        box = await loc.bounding_box()
        if not box: return
    tx, ty = box["x"] + min(box["width"] / 2, 60), box["y"] + box["height"] / 2
    sx, sy = state["cur"]
    dist = ((tx - sx) ** 2 + (ty - sy) ** 2) ** 0.5
    steps = max(8, min(22, int(dist / 40)))
    for i in range(1, steps + 1):
        t = ease(i / steps)
        state["cur"] = (sx + (tx - sx) * t, sy + (ty - sy) * t)
        state["act"] = 1
        await capture()

async def pulse():
    for s in (0.15, 0.35, 0.55, 0.8):
        await capture(ring=s)

class FilmPage:
    def __init__(self, page): self._p = page
    def __getattr__(self, k): return getattr(self._p, k)
    async def _nav_after(self, before_url, prev, old_y=0):
        try: await self._p.wait_for_load_state("networkidle")
        except Exception: pass
        if self._p.url != before_url:
            same_page = self._p.url.split("?")[0] == before_url.split("?")[0]
            await crossfade(prev)
        else:
            await crossfade(prev)  # same address but the page changed (errors, toggles)
    async def click(self, sel, **kw):
        await move_to(sel); await pulse()
        before, prev = self._p.url, state["last"]
        old_y = await self._p.evaluate("() => window.scrollY")
        await self._p.click(sel, **kw)
        await self._nav_after(before, prev, old_y)
    async def fill(self, sel, value, **kw):
        await move_to(sel); await pulse()
        step = max(1, len(value) // 24)
        for i in range(step, len(value) + 1, step):
            await self._p.fill(sel, value[:i]); await capture(2)
        await self._p.fill(sel, value, **kw); await capture(4)
    async def select_option(self, sel, *a, **kw):
        await move_to(sel); await pulse()
        r = await self._p.select_option(sel, *a, **kw); await capture(10); return r
    async def uncheck(self, sel, **kw):
        await move_to(sel); await pulse()
        await self._p.uncheck(sel, **kw); await capture(8)
    async def _direct(self, url, **kw):
        before, prev = self._p.url, state["last"]
        r = await self._p.goto(url, **kw)
        await self._nav_after(before, prev); return r
    async def _visible(self, sel):
        loc = self._p.locator(sel)
        try: return await loc.count() > 0 and await loc.first.is_visible()
        except Exception: return False
    def _path(self):
        from urllib.parse import urlparse
        u = urlparse(self._p.url); base = urlparse(rtc.BASE).path.rstrip("/")
        return (u.path[len(base):] or "/"), u.query
    async def _home(self):
        p, q = self._path()
        if p == "/" and not q: return
        await self.click('a:text-is("Directory")')
    async def _admin_faculty(self):
        if not await self._visible('[data-testid=logout]'): return False
        p, q = self._path()
        if p == "/admin/faculty" and not q: return True
        if not await self._visible('aside a:has-text("Faculty")'):
            await self.click('a:text-is("Administration")')
        await self.click('aside a:has-text("Faculty")')
        return True
    async def goto(self, url, **kw):
        from urllib.parse import urlparse, parse_qsl
        u = urlparse(url); base = urlparse(rtc.BASE).path.rstrip("/")
        path = u.path[len(base):] or "/"; params = dict(parse_qsl(u.query))
        try:
            if path == "/" and not params:
                await self._home(); return
            if path == "/" and params:
                await self._home()
                if "q" in params:
                    await self.fill('[data-testid=search-input]', params.pop("q"))
                    if not params:
                        await self.click('[data-testid=search-submit]'); return
                for k, v in params.items():
                    await self.select_option(f'[data-testid=filter-{k}]', v)
                await self.click('[data-testid=apply-filters]'); return
            if path == "/admin/login" and await self._visible('a:text-is("Administrator sign-in")'):
                await self.click('a:text-is("Administrator sign-in")'); return
            if path == "/admin/faculty" and not params and await self._admin_faculty(): return
            if path == "/admin/faculty/create" and await self._admin_faculty():
                await self.click('[data-testid=add-faculty]'); return
            if path == "/admin/faculty" and list(params) == ["q"] and await self._admin_faculty():
                await self.fill('#admin-q', params["q"])
                await self.click('button:text-is("Filter")'); return
        except Exception as e:
            print("natural navigation fell back:", url, type(e).__name__)
        return await self._direct(url, **kw)
    async def set_viewport_size(self, size):
        prev = state["last"]
        await self._p.set_viewport_size(size)
        state["mobile"] = size["width"] < 800
        await asyncio.sleep(0.3); await crossfade(prev, 18); hold(10)
    @property
    def mouse(self):
        page = self._p
        class M:
            async def wheel(_, dx, dy):
                for i in range(18):
                    await page.evaluate("d => window.scrollBy(0, d)", dy / 18); await capture()
                hold(10)
            def __getattr__(_, k): return getattr(page.mouse, k)
        return M()

class FakeAsyncio(types.SimpleNamespace):
    pass
fa = FakeAsyncio(**{k: getattr(asyncio, k) for k in dir(asyncio) if not k.startswith("__")})
async def film_sleep(s): hold(round(s * 30))
fa.sleep = film_sleep
rtc.asyncio = fa

class FilmRunner(rtc.Runner):
    async def caption(self, step="", status=""):
        await super().caption(step, status)
        state["cap"] = {"id": self.current["id"], "title": self.current["title"], "step": step, "status": status}
        if status: state["act"] = 0
        await capture(1); hold(18 if not status else 40)

async def main():
    async with async_playwright() as p:
        browser = await p.chromium.launch(channel="chrome")
        ctx = await browser.new_context(viewport={"width": 1280, "height": 720}, device_scale_factor=1.5)
        await ctx.add_init_script(rtc.CAPTION_SCRIPT.replace("font:500 15px/1.4", "font:500 17px/1.4").replace("rgba(20,24,32,.92)", "rgba(21,42,74,.95)"))
        await ctx.add_init_script("document.addEventListener('DOMContentLoaded',()=>{const s=document.createElement('style');s.textContent='#__tc{display:none!important}';document.head.appendChild(s)})")
        page = await ctx.new_page()
        state["page"] = page
        fp = FilmPage(page)
        runner = FilmRunner(fp)
        await page.goto(rtc.BASE + "/"); await page.wait_for_load_state("networkidle")
        await capture(15)
        for tc_id, title, fn in rtc.CASES:
            await runner.run(tc_id, title, fn)
        await ctx.close(); await browser.close()
    json.dump(LOG, open("video-frames/log.json", "w"))
    json.dump(rtc.results, open("video-frames/results.json", "w"), indent=2)
    print(sum(r["status"] == "PASS" for r in rtc.results), "/", len(rtc.results), "passed; frames", state["n"])

asyncio.run(main())
